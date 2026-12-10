@echo off
set "PATH=C:\laragon\bin\php\php-8.3.26-Win32-vs16-x64;%PATH%"
echo Menjalankan TokoSembako (Laravel 13) dengan PHP 8.3 Laragon...
"C:\laragon\bin\php\php-8.3.26-Win32-vs16-x64\php.exe" artisan serve --host=127.0.0.1 --port=8000
