#!/usr/bin/env bash
# Instala o actualiza el programa en el servidor (Hostinger por SSH u otro con PHP y Composer).
#
#   bash scripts/desplegar.sh primera      # primera instalación: crea las tablas y carga los datos iniciales
#   bash scripts/desplegar.sh actualizar   # después de un "git pull": actualiza dependencias y tablas
#
# Antes de la primera vez: copie .env.example a .env, llénelo (ver DESPLIEGUE_HOSTINGER.md)
# (opcional: database/data/mare_terra.json con los datos del plan; sin él la instalación queda limpia).
set -euo pipefail
cd "$(dirname "$0")/.."

modo="${1:-}"
if [[ "$modo" != "primera" && "$modo" != "actualizar" ]]; then
    echo "Uso: bash scripts/desplegar.sh primera | actualizar"
    exit 1
fi

fallo() { echo "✗ $1"; exit 1; }
bien() { echo "✓ $1"; }

# --- PHP 8.3 o superior (en Hostinger, a veces hay que indicar la versión: PHP=php8.3 bash scripts/desplegar.sh ...)
PHP="${PHP:-php}"
command -v "$PHP" >/dev/null || fallo "No se encontró $PHP."
"$PHP" -r 'exit(PHP_VERSION_ID >= 80300 ? 0 : 1);' || fallo "Se necesita PHP 8.3 o superior y hay $("$PHP" -r 'echo PHP_VERSION;'). Pruebe: PHP=php8.3 bash scripts/desplegar.sh $modo"
bien "PHP $("$PHP" -r 'echo PHP_VERSION;')"

command -v composer >/dev/null || fallo "No se encontró Composer. En Hostinger suele estar instalado; si no, vea https://getcomposer.org/download/"

# --- Configuración
[[ -f .env ]] || { cp .env.example .env; fallo "Se creó .env a partir de .env.example. Edítelo (nano .env) y vuelva a ejecutar este script."; }
valor() { grep -E "^$1=" .env | head -1 | cut -d= -f2- | tr -d '"' || true; }
[[ "$(valor APP_ENV)" == "production" ]] || fallo "En .env: APP_ENV debe ser production."
[[ "$(valor APP_DEBUG)" == "false" ]] || fallo "En .env: APP_DEBUG debe ser false (con true se muestran claves y rutas internas)."
[[ "$(valor DB_CONNECTION)" == "mysql" ]] || fallo "En .env: DB_CONNECTION debe ser mysql."
[[ -n "$(valor DB_DATABASE)" && -n "$(valor DB_USERNAME)" && -n "$(valor DB_PASSWORD)" ]] || fallo "En .env faltan DB_DATABASE, DB_USERNAME o DB_PASSWORD."
[[ "$(valor APP_URL)" == https://* ]] || fallo "En .env: APP_URL debe empezar por https://"
[[ "$(valor SESSION_SECURE_COOKIE)" == "true" ]] || echo "! Recomendado: SESSION_SECURE_COOKIE=true en .env"
bien "Configuración revisada"

if [[ "$modo" == "primera" && ! -f database/data/mare_terra.json ]]; then
    echo "! No hay database/data/mare_terra.json: la instalación quedará limpia (sin productores, compromisos ni embarques del plan)."
fi

# --- Dependencias y llave
composer install --no-dev --optimize-autoloader --no-interaction
bien "Dependencias instaladas"
if [[ -z "$(valor APP_KEY)" ]]; then
    "$PHP" artisan key:generate --force
    bien "Llave de la aplicación creada (guárdela: cambiarla cierra todas las sesiones)"
fi

# --- Base de datos
"$PHP" artisan migrate --force
bien "Tablas al día"
if [[ "$modo" == "primera" ]]; then
    "$PHP" artisan db:seed --force
    bien "Datos iniciales cargados (si no definió ADMIN_PASSWORD, la contraseña del administrador salió arriba UNA sola vez: anótela)"
fi

# --- Caché y permisos
"$PHP" artisan optimize:clear >/dev/null
"$PHP" artisan config:cache && "$PHP" artisan route:cache && "$PHP" artisan view:cache
chmod -R ug+rwX storage bootstrap/cache
bien "Caché lista y permisos de storage/ y bootstrap/cache/ ajustados"

echo
echo "Listo. Abra $(valor APP_URL) y entre con admin@microlotes.local."
