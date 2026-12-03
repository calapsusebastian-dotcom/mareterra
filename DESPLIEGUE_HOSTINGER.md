# Publicar el programa en Hostinger

Requisitos del sistema: **PHP 8.3 o 8.4**, **MySQL**, extensiones `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `ctype`, `xml`, `zlib` (todas vienen activas en Hostinger) y **HTTPS**.

> Lo más cómodo es un plan con **SSH** (Business o Cloud). Sin SSH también se puede: ver la nota al final del paso 4.

## Instalación rápida por la terminal del servidor (SSH)
Haga primero el paso 1 (PHP, límites, base de datos y SSL) y luego:

1. **Datos de conexión:** hPanel → Avanzado → **Acceso SSH** (actívelo). Anote la IP, el puerto (en Hostinger suele ser **65002**) y el usuario (`u123456789`).
2. **Entrar al servidor** (PowerShell en su computador):
   ```
   ssh -p 65002 u123456789@IP-DEL-SERVIDOR
   ```
3. **Descargar el proyecto** (ya dentro del servidor):
   ```
   cd ~ && git clone https://github.com/calapsusebastian-dotcom/mareterra.git microlotes && cd microlotes
   ```
4. **Subir los datos del cliente** (en **otra** ventana de PowerShell de su computador, no en el servidor):
   ```
   scp -P 65002 "C:\Users\cafesp_auxtostadora\Desktop\Proyecto\proyecto emilio\microlotes\database\data\mare_terra.json" u123456789@IP-DEL-SERVIDOR:~/microlotes/database/data/
   scp -P 65002 "C:\Users\cafesp_auxtostadora\Desktop\Proyecto\proyecto emilio\microlotes\database\data\certificado_13512.pdf" u123456789@IP-DEL-SERVIDOR:~/microlotes/database/data/
   ```
5. **Configurar** (en el servidor):
   ```
   cp .env.example .env
   nano .env        # llene lo indicado en el paso 4 de más abajo; guarde con Ctrl+O, salga con Ctrl+X
   ```
6. **Instalar** (en el servidor):
   ```
   bash scripts/desplegar.sh primera
   ```
   El script revisa el `.env`, instala las dependencias, crea las tablas, carga los datos iniciales y deja todo en caché. Si algo está mal, se detiene y dice qué corregir.
7. Continúe con el **paso 5** (apuntar el dominio a `public`) y el **paso 6** (primera revisión).

**Para actualizar después** (cuando haya cambios en GitHub):
```
cd ~/microlotes && git pull && bash scripts/desplegar.sh actualizar
```
Si el servidor tiene otra versión de PHP por defecto, anteponga la versión: `PHP=php8.3 bash scripts/desplegar.sh primera`.

---
## 1. Preparar Hostinger (hPanel)
1. **PHP:** Avanzado → Configuración de PHP → versión **8.3** (o 8.4).
2. **Límites de PHP** (en la misma pantalla), porque se suben fotografías del celular:
   `upload_max_filesize = 12M`, `post_max_size = 110M`, `max_execution_time = 120`, `memory_limit = 256M`.
3. **Base de datos:** Bases de datos → Administración de MySQL → cree una base y un usuario. Anote nombre, usuario y contraseña.
4. **SSL:** actívelo (gratis) y marque «Forzar HTTPS».

## 2. Subir el código
Suba el proyecto **fuera de la carpeta pública**, por ejemplo a `~/microlotes`.
- Con Git (hPanel → Avanzado → Git) o por SSH: `git clone https://github.com/calapsusebastian-dotcom/mareterra.git microlotes`
- O con el Administrador de archivos subiendo un .zip del proyecto y extrayéndolo.

## 3. Subir los datos del cliente (opcional, ¡antes de migrar!)
Si **no** los sube, el sistema se instala limpio: sin productores, compromisos ni embarques, que se registran después desde el sistema. Si quiere cargar el plan Mare Terra, esos dos archivos no están en GitHub; cópielos con el Administrador de archivos a `microlotes/database/data/`:
- `mare_terra.json`
- `certificado_13512.pdf` (solo lo usa el lote de ejemplo)

Sin `mare_terra.json` la instalación queda limpia (opción válida).

## 4. Instalar (a mano)
Si prefiere no usar el script `scripts/desplegar.sh`, por SSH, dentro de `~/microlotes`:
```
composer install --no-dev --optimize-autoloader
cp .env.example .env
php artisan key:generate
```
Edite `.env` (Administrador de archivos o `nano .env`):
```
APP_ENV=production
APP_DEBUG=false
APP_URL=https://su-dominio.com
LOG_LEVEL=warning
DB_DATABASE=...      DB_USERNAME=...      DB_PASSWORD=...
SESSION_SECURE_COOKIE=true
ADMIN_PASSWORD=una-contraseña-larga-con-letras-y-numeros
```
Luego:
```
php artisan migrate --force
php artisan db:seed --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
chmod -R 775 storage bootstrap/cache
```
> **Sin SSH:** ejecute `composer install --no-dev --optimize-autoloader` en su computador, suba también la carpeta `vendor`, y cree las tablas importando una copia de la base de datos local (phpMyAdmin → Importar). Después edite `.env` a mano y cree `APP_KEY` con `php artisan key:generate --show` en su computador.

## 5. Apuntar el dominio a `public`
El sitio debe servirse desde la carpeta `public` del proyecto, no desde la raíz.
- **Subdominio (recomendado):** hPanel → Dominios → Subdominios → cree `microlotes.su-dominio.com` y en «Carpeta» indique `microlotes/public`.
- **Dominio principal:** por SSH, `mv public_html public_html.bak && ln -s ~/microlotes/public ~/public_html`.

## 6. Primera revisión
1. Abra la dirección y entre con el correo `admin@microlotes.local` y la `ADMIN_PASSWORD` (si la dejó vacía, el cargador la mostró una sola vez en pantalla).
2. **Cambie el correo y la contraseña del administrador** (Usuarios y perfiles) y cree un **segundo administrador**.
3. El cargador inicial crea un **lote de ejemplo (ML-2026-0001)** con el certificado de muestra: si no lo necesita, anúlelo desde el lote (Anular ingreso).
4. Cree las **Ubicaciones de compra** y asigne cada fiel a la suya.
5. Registre la **cotización de mercado** y revise la tabla de precios antes de marcarla como oficial.
6. Pruebe subir una fotografía grande desde el celular (límites del paso 1).

## 7. Copias de seguridad
- Active las copias automáticas de hPanel y haga una **exportación de la base de datos** antes de cada actualización.
- Las fotografías y los certificados están en `storage/app/private`: inclúyalos en el respaldo.

## 8. Actualizar después
```
cd ~/microlotes && git pull
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
Si algo falla, el detalle está en `storage/logs/laravel.log`. **No** ponga `APP_DEBUG=true` en el servidor.

## Seguridad en el servidor (lista rápida)
- `APP_ENV=production`, `APP_DEBUG=false`, HTTPS forzado y `SESSION_SECURE_COOKIE=true`.
- El `.env` y la carpeta `storage` quedan **fuera** de la carpeta pública (por eso el paso 5).
- No suba la carpeta `storage/respaldos` ni copias de la base de datos al servidor público.
- Si usa la API de A-Catar, defina `MICROLOTES_API_TOKEN` con un valor largo y aleatorio; vacío la mantiene apagada.