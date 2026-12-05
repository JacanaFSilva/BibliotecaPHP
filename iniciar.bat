@echo off
setlocal
cd /d "%~dp0"

set "PHP_BIN="
if exist "%~dp0.tools\php\php.exe" set "PHP_BIN=%~dp0.tools\php\php.exe"
if not defined PHP_BIN (
    where php >nul 2>nul
    if not errorlevel 1 set "PHP_BIN=php"
)

if not defined PHP_BIN (
    echo PHP nao foi encontrado.
    echo Instale o PHP 8.0 ou superior, com PDO e pdo_sqlite, ou mantenha .tools\php\php.exe junto do projeto.
    pause
    exit /b 1
)

echo Biblioteca Central: http://127.0.0.1:8000
echo Pressione Ctrl+C nesta janela para encerrar o servidor.
start "" http://127.0.0.1:8000/
"%PHP_BIN%" -S 127.0.0.1:8000 -t "%~dp0"
