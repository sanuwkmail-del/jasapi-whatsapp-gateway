@echo off
title XoftAPI Launcher
echo Starting XoftAPI Multi-Instance WhatsApp Gateway...

start "XoftAPI - WA Engine (Node.js)" cmd /k "cd /d %~dp0wa-engine && node server.js"
start "XoftAPI - Laravel Web (Port 8000)" cmd /k "cd /d %~dp0xoftapi && php artisan serve --host=127.0.0.1 --port=8000"
start "XoftAPI - Queue Worker (Delay Engine)" cmd /k "cd /d %~dp0xoftapi && php artisan queue:work --sleep=1 --tries=3"

timeout /t 3 /nobreak >nul
start http://127.0.0.1:8000
echo XoftAPI started! Open http://127.0.0.1:8000 in your browser.
