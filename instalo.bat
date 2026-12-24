@echo off
chcp 65001 >nul
cd /d "%~dp0"
set PHP=C:\xampp\php\php.exe
if not exist "%PHP%" set PHP=php
echo KUJDES: databaza posta_shpejt rikthehet ne gjendjen fillestare.
echo Para se te vazhdosh, nise MySQL ne XAMPP Control Panel.
timeout /t 5
if exist .env goto databaza
copy .env.example .env
"%PHP%" artisan key:generate --force || goto gabim
:databaza
echo Po krijohet databaza. Mund te zgjase disa minuta, mos e mbyll dritaren.
"%PHP%" artisan migrate:fresh --seed --force || goto gabim
echo.
echo Instalimi perfundoi. Hape nis.bat per ta nisur aplikacionin.
pause
exit /b 0
:gabim
echo.
echo Dicka nuk shkoi. Kontrollo qe MySQL eshte i nisur dhe PHP eshte 8.2 ose me i ri.
pause
exit /b 1
