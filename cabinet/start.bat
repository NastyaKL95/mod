@echo off
chcp 65001 >nul
cd /d "%~dp0"

where node >nul 2>nul
if errorlevel 1 (
  echo.
  echo [Ошибка] Node.js не найден.
  echo Установите Node.js LTS с https://nodejs.org/ и снова запустите start.bat
  echo.
  pause
  exit /b 1
)

if not exist "node_modules\" (
  echo Устанавливаю зависимости npm...
  call npm install
  if errorlevel 1 (
    echo Не удалось выполнить npm install
    pause
    exit /b 1
  )
)

echo.
echo Запускаю кабинет: http://127.0.0.1:3000
echo Окно не закрывайте, пока работаете с сайтом.
echo.
call npm run dev -- -p 3000 -H 127.0.0.1
pause
