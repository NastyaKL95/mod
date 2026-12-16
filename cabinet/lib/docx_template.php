<?php
declare(strict_types=1);

/*
 * Заполнение DOCX-шаблонов.
 *
 * Метки в тексте документа: ${ключ}. Метка с префиксом списка, например ${l.fio},
 * размножает строку таблицы (или абзац вне таблицы) по числу элементов списка «l».
 * Элемент списка может содержать '_children' => ['i' => [...]]: строки с метками ${i.*},
 * идущие сразу после строки родителя, повторяются для каждого дочернего элемента.
 */

const DOCX_NS_W = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
const DOCX_NS_R = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
const DOCX_NS_REL = 'http://schemas.openxmlformats.org/package/2006/relationships';
const DOCX_NS_CT = 'http://schemas.openxmlformats.org/package/2006/content-types';
const DOCX_PLACEHOLDER_RE = '/\$\{([^{}]+)\}/u';

/**
 * @param array $vars    значения простых меток
 * @param array $lists   списки для размножения строк: префикс => массив элементов
 * @param array $options 'pages' => [vars, ...] — повторить документ постранично для каждого набора;
 *                       'background' => путь к PNG/JPG, подкладываемому под каждую страницу
 */
function docx_render_template(string $templatePath, array $vars, array $lists = [], array $options = []): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'tpl');
    if (!copy($templatePath, $tmp)) {
        throw new RuntimeException('Не удалось прочитать шаблон');
    }
    $zip = new ZipArchive();
    if ($zip->open($tmp) !== true) {
        @unlink($tmp);
        throw new RuntimeException('Файл шаблона не является документом Word (DOCX)');
    }

    $parts = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string)$zip->getNameIndex($i);
        if ($name === 'word/document.xml' || preg_match('#^word/(header|footer)\d*\.xml$#', $name)) {
            $parts[] = $name;
        }
    }

    $out = [];
    foreach ($parts as $name) {
        $dom = docx_load_xml((string)$zip->getFromName($name));
        $xp = docx_xpath($dom);
        foreach ($xp->query('//w:p') as $p) {
            docx_merge_placeholder_runs($p, $xp);
        }
        docx_expand_lists($dom, $xp, $lists);
        if ($name === 'word/document.xml' && !empty($options['pages'])) {
            docx_repeat_pages($dom, $xp, $options['pages'], $vars);
        }
        docx_replace_in_nodes($xp->query('//w:t'), $vars);
        $out[$name] = $dom->saveXML();
    }

    if (!empty($options['background']) && is_file($options['background'])) {
        docx_add_background($zip, $out, $options['background']);
    }
    foreach ($out as $name => $content) {
        $zip->addFromString($name, $content);
    }

    $zip->close();
    $binary = (string)file_get_contents($tmp);
    @unlink($tmp);
    return $binary;
}

/** Все метки, встречающиеся в шаблоне (после склейки разбитых Word-ом фрагментов). */
function docx_template_placeholders(string $templatePath): array
{
    $zip = new ZipArchive();
    if ($zip->open($templatePath) !== true) {
        throw new RuntimeException('Файл не является документом Word (DOCX)');
    }
    $found = [];
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = (string)$zip->getNameIndex($i);
        if ($name !== 'word/document.xml' && !preg_match('#^word/(header|footer)\d*\.xml$#', $name)) {
            continue;
        }
        $dom = docx_load_xml((string)$zip->getFromName($name));
        $xp = docx_xpath($dom);
        foreach ($xp->query('//w:p') as $p) {
            docx_merge_placeholder_runs($p, $xp);
            $text = '';
            foreach ($xp->query('.//w:t', $p) as $t) {
                $text .= $t->textContent;
            }
            if (preg_match_all(DOCX_PLACEHOLDER_RE, $text, $m)) {
                foreach ($m[1] as $key) {
                    $found[trim($key)] = true;
                }
            }
        }
    }
    $zip->close();
    $keys = array_keys($found);
    sort($keys);
    return $keys;
}

function docx_load_xml(string $xml): DOMDocument
{
    $dom = new DOMDocument();
    $dom->preserveWhiteSpace = true;
    if ($xml === '' || !$dom->loadXML($xml, LIBXML_NONET | (defined('LIBXML_PARSEHUGE') ? LIBXML_PARSEHUGE : 0))) {
        throw new RuntimeException('Повреждённый XML в шаблоне');
    }
    return $dom;
}

function docx_xpath(DOMDocument $dom): DOMXPath
{
    $xp = new DOMXPath($dom);
    $xp->registerNamespace('w', DOCX_NS_W);
    $xp->registerNamespace('r', DOCX_NS_R);
    return $xp;
}

/** Word часто разбивает «${fio}» на несколько фрагментов текста — собираем каждую метку в один. */
function docx_merge_placeholder_runs(DOMElement $p, DOMXPath $xp): void
{
    $nodes = [];
    foreach ($xp->query('.//w:t', $p) as $t) {
        $nodes[] = $t;
    }
    if (count($nodes) < 2) {
        return;
    }
    $texts = [];
    $starts = [];
    $full = '';
    foreach ($nodes as $i => $t) {
        $starts[$i] = strlen($full);
        $texts[$i] = $t->textContent;
        $full .= $texts[$i];
    }
    if (strpos($full, '$') === false || !preg_match_all('/\$\{[^{}]*\}/', $full, $m, PREG_OFFSET_CAPTURE)) {
        return;
    }
    $locate = static function (int $offset) use ($starts, $texts): int {
        $idx = 0;
        foreach ($starts as $i => $s) {
            if ($s <= $offset && $offset < $s + strlen($texts[$i])) {
                return $i;
            }
            if ($s <= $offset) {
                $idx = $i;
            }
        }
        return $idx;
    };
    foreach (array_reverse($m[0]) as $match) {
        $offset = $match[1];
        $len = strlen($match[0]);
        $first = $locate($offset);
        $last = $locate($offset + $len - 1);
        if ($first === $last) {
            continue;
        }
        $firstText = (string)$nodes[$first]->textContent;
        $lastText = (string)$nodes[$last]->textContent;
        $headLen = $offset - $starts[$first];
        $tailFrom = $offset + $len - $starts[$last];
        docx_set_text($nodes[$first], substr($firstText, 0, $headLen) . $match[0]);
        for ($i = $first + 1; $i < $last; $i++) {
            docx_set_text($nodes[$i], '');
        }
        docx_set_text($nodes[$last], (string)substr($lastText, $tailFrom));
    }
}

function docx_set_text(DOMElement $t, string $text): void
{
    while ($t->firstChild) {
        $t->removeChild($t->firstChild);
    }
    $t->appendChild($t->ownerDocument->createTextNode($text));
    $t->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
}

function docx_node_text(DOMNode $node, DOMXPath $xp): string
{
    $text = '';
    foreach ($xp->query('.//w:t', $node) as $t) {
        $text .= $t->textContent;
    }
    return $text;
}

/** Префиксы списков, метки которых встречаются в узле. */
function docx_list_prefixes(string $text, array $prefixes): array
{
    $found = [];
    if (preg_match_all('/\$\{\s*([A-Za-z_][A-Za-z0-9_]*)\./', $text, $m)) {
        foreach ($m[1] as $prefix) {
            if (in_array($prefix, $prefixes, true)) {
                $found[$prefix] = true;
            }
        }
    }
    return array_keys($found);
}

function docx_child_prefixes(array $items): array
{
    $children = [];
    foreach ($items as $item) {
        foreach (array_keys($item['_children'] ?? []) as $prefix) {
            $children[$prefix] = true;
        }
    }
    return array_keys($children);
}

function docx_expand_lists(DOMDocument $dom, DOMXPath $xp, array $lists): void
{
    if (!$lists) {
        return;
    }
    $prefixes = array_keys($lists);
    foreach ($lists as $items) {
        $prefixes = array_merge($prefixes, docx_child_prefixes($items));
    }

    $rows = [];
    foreach ($xp->query('//w:tr') as $tr) {
        $rows[] = $tr;
    }
    $handled = [];
    foreach ($rows as $tr) {
        if (isset($handled[spl_object_hash($tr)]) || !$tr->parentNode) {
            continue;
        }
        $found = docx_list_prefixes(docx_node_text($tr, $xp), array_keys($lists));
        if (!$found) {
            continue;
        }
        $prefix = $found[0];
        $items = $lists[$prefix];
        $childPrefixes = docx_child_prefixes($items);

        $childRows = [];
        $next = $tr->nextSibling;
        while ($childPrefixes && $next) {
            if ($next instanceof DOMElement && $next->localName === 'tr') {
                $own = docx_list_prefixes(docx_node_text($next, $xp), $childPrefixes);
                if (!$own) {
                    break;
                }
                $childRows[] = [$next, $own[0]];
                $handled[spl_object_hash($next)] = true;
            }
            $next = $next->nextSibling;
        }

        $parent = $tr->parentNode;
        foreach ($items as $item) {
            $clone = $tr->cloneNode(true);
            docx_replace_in_nodes(docx_xpath($dom)->query('.//w:t', $clone), $item, $prefix);
            $parent->insertBefore($clone, $tr);
            foreach ($childRows as [$childTr, $childPrefix]) {
                foreach ($item['_children'][$childPrefix] ?? [] as $child) {
                    $childClone = $childTr->cloneNode(true);
                    docx_replace_in_nodes(docx_xpath($dom)->query('.//w:t', $childClone), $child, $childPrefix);
                    $parent->insertBefore($childClone, $tr);
                }
            }
        }
        foreach ($childRows as [$childTr]) {
            $parent->removeChild($childTr);
        }
        $parent->removeChild($tr);
    }

    $paras = [];
    foreach ($xp->query('//w:p[not(ancestor::w:tr)]') as $p) {
        $paras[] = $p;
    }
    foreach ($paras as $p) {
        $found = docx_list_prefixes(docx_node_text($p, $xp), array_keys($lists));
        if (!$found || !$p->parentNode) {
            continue;
        }
        $prefix = $found[0];
        foreach ($lists[$prefix] as $item) {
            $clone = $p->cloneNode(true);
            docx_replace_in_nodes(docx_xpath($dom)->query('.//w:t', $clone), $item, $prefix);
            $p->parentNode->insertBefore($clone, $p);
        }
        $p->parentNode->removeChild($p);
    }
}

/** Повторяет содержимое документа для каждого набора значений, каждый набор — с новой страницы. */
function docx_repeat_pages(DOMDocument $dom, DOMXPath $xp, array $pages, array $commonVars): void
{
    $body = $xp->query('/w:document/w:body')->item(0);
    if (!$body) {
        return;
    }
    $template = [];
    $sectPr = null;
    foreach (iterator_to_array($body->childNodes) as $child) {
        if ($child instanceof DOMElement && $child->localName === 'sectPr') {
            $sectPr = $child;
            continue;
        }
        $template[] = $child;
        $body->removeChild($child);
    }
    $pages = array_values($pages);
    $lastIndex = count($pages) - 1;
    foreach ($pages as $index => $pageVars) {
        $clones = [];
        foreach ($template as $node) {
            $clones[] = $node->cloneNode(true);
        }
        if ($index < $lastIndex && $sectPr) {
            // Как при слиянии в Word: каждая копия заканчивается разрывом раздела «со следующей страницы».
            $lastP = null;
            for ($i = count($clones) - 1; $i >= 0; $i--) {
                if ($clones[$i] instanceof DOMElement) {
                    $lastP = $clones[$i]->localName === 'p' ? $clones[$i] : null;
                    break;
                }
            }
            if (!$lastP) {
                $lastP = $dom->createElementNS(DOCX_NS_W, 'w:p');
                $clones[] = $lastP;
            }
            docx_add_section_break($lastP, $sectPr, $xp);
        }
        foreach ($clones as $node) {
            if ($sectPr) {
                $body->insertBefore($node, $sectPr);
            } else {
                $body->appendChild($node);
            }
            if ($node instanceof DOMElement) {
                $nodes = $node->localName === 't' ? [$node] : iterator_to_array(docx_xpath($dom)->query('.//w:t', $node));
                docx_replace_in_nodes($nodes, $pageVars + $commonVars);
            }
        }
    }
}

function docx_add_section_break(DOMElement $p, DOMElement $sectPr, DOMXPath $xp): void
{
    $dom = $p->ownerDocument;
    $pPr = $xp->query('w:pPr', $p)->item(0);
    if (!$pPr) {
        $pPr = $dom->createElementNS(DOCX_NS_W, 'w:pPr');
        $p->insertBefore($pPr, $p->firstChild);
    }
    foreach (iterator_to_array($xp->query('w:sectPr', $pPr)) as $old) {
        $pPr->removeChild($old);
    }
    $copy = $sectPr->cloneNode(true);
    foreach (iterator_to_array($xp->query('w:type', $copy)) as $type) {
        $copy->removeChild($type);
    }
    $type = $dom->createElementNS(DOCX_NS_W, 'w:type');
    $type->setAttributeNS(DOCX_NS_W, 'w:val', 'nextPage');
    $refs = $xp->query('w:headerReference|w:footerReference|w:footnotePr|w:endnotePr', $copy);
    $after = $refs->length ? $refs->item($refs->length - 1)->nextSibling : $copy->firstChild;
    $copy->insertBefore($type, $after);
    $rPr = $xp->query('w:rPr', $pPr)->item(0);
    if ($rPr && $rPr->nextSibling) {
        $pPr->insertBefore($copy, $rPr->nextSibling);
    } elseif ($rPr) {
        $pPr->appendChild($copy);
    } else {
        $change = $xp->query('w:pPrChange', $pPr)->item(0);
        $pPr->insertBefore($copy, $change);
    }
}

/**
 * Подставляет значения в метки. С префиксом заменяются только метки «${prefix.key}»;
 * без префикса — все метки, отсутствующие значения становятся пустой строкой.
 *
 * @param iterable $nodes узлы w:t
 */
function docx_replace_in_nodes($nodes, array $values, ?string $prefix = null): void
{
    $list = [];
    foreach ($nodes as $t) {
        $list[] = $t;
    }
    foreach ($list as $t) {
        $text = $t->textContent;
        if (strpos($text, '${') === false) {
            continue;
        }
        $new = preg_replace_callback(DOCX_PLACEHOLDER_RE, static function ($m) use ($values, $prefix) {
            $key = trim($m[1]);
            if ($prefix !== null) {
                if (strpos($key, $prefix . '.') !== 0) {
                    return $m[0];
                }
                $key = substr($key, strlen($prefix) + 1);
            }
            $value = $values[$key] ?? '';
            return is_scalar($value) ? (string)$value : '';
        }, $text);
        if ($new === $text) {
            continue;
        }
        docx_write_multiline($t, (string)$new);
    }
}

/** Перевод строки в значении превращается в разрыв строки Word. */
function docx_write_multiline(DOMElement $t, string $text): void
{
    $lines = preg_split("/\r\n|\n|\r/", $text) ?: [''];
    docx_set_text($t, array_shift($lines));
    $ref = $t;
    $dom = $t->ownerDocument;
    foreach ($lines as $line) {
        $br = $dom->createElementNS(DOCX_NS_W, 'w:br');
        $nt = $dom->createElementNS(DOCX_NS_W, 'w:t');
        docx_set_text($nt, $line);
        $ref->parentNode->insertBefore($br, $ref->nextSibling);
        $br->parentNode->insertBefore($nt, $br->nextSibling);
        $ref = $nt;
    }
}

/** Содержимое части пакета с учётом уже изменённых, но ещё не записанных частей. */
function docx_part(ZipArchive $zip, array $out, string $name)
{
    return array_key_exists($name, $out) ? $out[$name] : $zip->getFromName($name);
}

/** Подкладывает картинку под каждую страницу: рисунок «за текстом» в верхнем колонтитуле. */
function docx_add_background(ZipArchive $zip, array &$out, string $imagePath): void
{
    $info = @getimagesize($imagePath);
    if (!$info || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
        throw new RuntimeException('Фон должен быть изображением PNG или JPG');
    }
    $ext = $info[2] === IMAGETYPE_PNG ? 'png' : 'jpeg';
    $mediaName = 'media/cabinet_background.' . $ext;
    $out['word/' . $mediaName] = (string)file_get_contents($imagePath);

    $ct = docx_load_xml((string)docx_part($zip, $out, '[Content_Types].xml'));
    $ctx = new DOMXPath($ct);
    $ctx->registerNamespace('ct', DOCX_NS_CT);
    if (!$ctx->query("//ct:Default[translate(@Extension,'PNGJPE','pngjpe')='" . $ext . "']")->length) {
        $def = $ct->createElementNS(DOCX_NS_CT, 'Default');
        $def->setAttribute('Extension', $ext);
        $def->setAttribute('ContentType', $ext === 'png' ? 'image/png' : 'image/jpeg');
        $ct->documentElement->insertBefore($def, $ct->documentElement->firstChild);
    }

    $doc = docx_load_xml((string)docx_part($zip, $out, 'word/document.xml'));
    $xp = docx_xpath($doc);
    $docRels = docx_load_rels($zip, $out, 'word/_rels/document.xml.rels');
    $relTargets = [];
    foreach ($docRels->documentElement->childNodes as $rel) {
        if ($rel instanceof DOMElement) {
            $relTargets[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
        }
    }

    $sections = $xp->query('//w:sectPr');
    $newHeader = null;
    foreach ($sections as $sectPr) {
        $w = 11906;
        $h = 16838;
        $pgSz = $xp->query('w:pgSz', $sectPr)->item(0);
        if ($pgSz) {
            $w = (int)$pgSz->getAttributeNS(DOCX_NS_W, 'w') ?: $w;
            $h = (int)$pgSz->getAttributeNS(DOCX_NS_W, 'h') ?: $h;
        }
        $refs = $xp->query('w:headerReference', $sectPr);
        $types = [];
        foreach ($refs as $ref) {
            $types[$ref->getAttributeNS(DOCX_NS_W, 'type') ?: 'default'] = $ref->getAttributeNS(DOCX_NS_R, 'id');
        }
        if (!isset($types['default'])) {
            if ($newHeader === null) {
                $newHeader = 'header_cabinet_bg.xml';
                $out['word/' . $newHeader] = ('<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                    . '<w:hdr xmlns:w="' . DOCX_NS_W . '" xmlns:r="' . DOCX_NS_R . '"><w:p><w:pPr><w:spacing w:before="0" w:after="0"/></w:pPr></w:p></w:hdr>');
                $rid = docx_add_rel($docRels, 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/header', $newHeader);
                $relTargets[$rid] = $newHeader;
                $over = $ct->createElementNS(DOCX_NS_CT, 'Override');
                $over->setAttribute('PartName', '/word/' . $newHeader);
                $over->setAttribute('ContentType', 'application/vnd.openxmlformats-officedocument.wordprocessingml.header+xml');
                $ct->documentElement->appendChild($over);
            } else {
                $rid = array_search($newHeader, $relTargets, true);
            }
            $ref = $doc->createElementNS(DOCX_NS_W, 'w:headerReference');
            $ref->setAttributeNS(DOCX_NS_W, 'w:type', 'default');
            $ref->setAttributeNS(DOCX_NS_R, 'r:id', (string)$rid);
            $sectPr->insertBefore($ref, $sectPr->firstChild);
            $types['default'] = $rid;
        }
        if (!isset($types['first']) && $xp->query('w:titlePg', $sectPr)->length) {
            $ref = $doc->createElementNS(DOCX_NS_W, 'w:headerReference');
            $ref->setAttributeNS(DOCX_NS_W, 'w:type', 'first');
            $ref->setAttributeNS(DOCX_NS_R, 'r:id', (string)$types['default']);
            $sectPr->insertBefore($ref, $sectPr->firstChild);
        }
        foreach (array_unique(array_values($types)) as $rid) {
            $target = $relTargets[$rid] ?? null;
            if ($target) {
                docx_put_background_in_header($zip, $out, 'word/' . ltrim($target, '/'), $mediaName, $w * 635, $h * 635);
            }
        }
    }

    $out['word/document.xml'] = $doc->saveXML();
    $out['word/_rels/document.xml.rels'] = $docRels->saveXML();
    $out['[Content_Types].xml'] = $ct->saveXML();
}

function docx_load_rels(ZipArchive $zip, array $out, string $path): DOMDocument
{
    $xml = docx_part($zip, $out, $path);
    if ($xml === false || $xml === '') {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="' . DOCX_NS_REL . '"/>';
    }
    return docx_load_xml((string)$xml);
}

function docx_add_rel(DOMDocument $rels, string $type, string $target): string
{
    $ids = [];
    foreach ($rels->documentElement->childNodes as $rel) {
        if ($rel instanceof DOMElement) {
            $ids[$rel->getAttribute('Id')] = true;
        }
    }
    $n = 900;
    while (isset($ids['rIdCab' . $n])) {
        $n++;
    }
    $id = 'rIdCab' . $n;
    $el = $rels->createElementNS(DOCX_NS_REL, 'Relationship');
    $el->setAttribute('Id', $id);
    $el->setAttribute('Type', $type);
    $el->setAttribute('Target', $target);
    $rels->documentElement->appendChild($el);
    return $id;
}

function docx_put_background_in_header(ZipArchive $zip, array &$out, string $headerPath, string $mediaName, int $cx, int $cy): void
{
    $xml = docx_part($zip, $out, $headerPath);
    if ($xml === false) {
        return;
    }
    $dom = docx_load_xml((string)$xml);
    $relsPath = dirname($headerPath) . '/_rels/' . basename($headerPath) . '.rels';
    $rels = docx_load_rels($zip, $out, $relsPath);
    $rid = docx_add_rel($rels, 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image', $mediaName);

    $fragment = '<w:p xmlns:w="' . DOCX_NS_W . '" xmlns:r="' . DOCX_NS_R . '"'
        . ' xmlns:wp="http://schemas.openxmlformats.org/drawingml/2006/wordprocessingDrawing"'
        . ' xmlns:a="http://schemas.openxmlformats.org/drawingml/2006/main"'
        . ' xmlns:pic="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<w:pPr><w:spacing w:before="0" w:after="0" w:line="20" w:lineRule="exact"/></w:pPr>'
        . '<w:r><w:drawing><wp:anchor distT="0" distB="0" distL="0" distR="0" simplePos="0" relativeHeight="0" behindDoc="1" locked="1" layoutInCell="1" allowOverlap="1">'
        . '<wp:simplePos x="0" y="0"/>'
        . '<wp:positionH relativeFrom="page"><wp:posOffset>0</wp:posOffset></wp:positionH>'
        . '<wp:positionV relativeFrom="page"><wp:posOffset>0</wp:posOffset></wp:positionV>'
        . '<wp:extent cx="' . $cx . '" cy="' . $cy . '"/><wp:effectExtent l="0" t="0" r="0" b="0"/><wp:wrapNone/>'
        . '<wp:docPr id="' . random_int(10000, 99999) . '" name="Фон"/><wp:cNvGraphicFramePr/>'
        . '<a:graphic><a:graphicData uri="http://schemas.openxmlformats.org/drawingml/2006/picture">'
        . '<pic:pic><pic:nvPicPr><pic:cNvPr id="0" name="background"/><pic:cNvPicPr/></pic:nvPicPr>'
        . '<pic:blipFill><a:blip r:embed="' . $rid . '"/><a:stretch><a:fillRect/></a:stretch></pic:blipFill>'
        . '<pic:spPr><a:xfrm><a:off x="0" y="0"/><a:ext cx="' . $cx . '" cy="' . $cy . '"/></a:xfrm><a:prstGeom prst="rect"><a:avLst/></a:prstGeom></pic:spPr>'
        . '</pic:pic></a:graphicData></a:graphic></wp:anchor></w:drawing></w:r></w:p>';
    $frag = docx_load_xml($fragment);
    $node = $dom->importNode($frag->documentElement, true);
    $dom->documentElement->insertBefore($node, $dom->documentElement->firstChild);

    $out[$headerPath] = $dom->saveXML();
    $out[$relsPath] = $rels->saveXML();
}
