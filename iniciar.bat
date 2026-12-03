@echo off
cd /d "%~dp0public"
echo Programa de Microlotes en http://localhost:8000
echo Cierre esta ventana para detener el sistema.
start "" http://localhost:8000
rem Limites amplios para subir fotografias desde el celular
php -d upload_max_filesize=12M -d post_max_size=110M -S localhost:8000 "%~dp0vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
pause
