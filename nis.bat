@echo off
cd /d "%~dp0"
set PHP=C:\xampp\php\php.exe
if not exist "%PHP%" set PHP=php
"%PHP%" artisan migrate --force
start "" /b cmd /c "timeout /t 3 >nul & start http://127.0.0.1:8000"
"%PHP%" artisan serve
