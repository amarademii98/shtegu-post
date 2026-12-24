@echo off
chcp 65001 >nul
cd /d "%~dp0"
set PHP=C:\xampp\php\php.exe
if not exist "%PHP%" set PHP=php
echo Po shtohen te dhena per testim. Te dhenat ekzistuese nuk fshihen.
echo Mund te zgjase disa minuta, mos e mbyll dritaren.
"%PHP%" artisan migrate --force
"%PHP%" artisan db:seed --class=MoreDataSeeder --force
echo.
echo Perfundoi. Mund ta mbyllesh kete dritare.
pause
