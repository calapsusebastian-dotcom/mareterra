# Programa de Microlotes · Coocentral

Sistema web (Laravel 13, PHP 8.3+) para administrar la compra, calidad, inventario y venta de café microlotes.

## Arrancar en este equipo

Doble clic en `iniciar.bat` y abra <http://localhost:8000>.

Usuario inicial: `admin@microlotes.local`. La contraseña se muestra al ejecutar el seeder; cámbiela en el menú **Contraseña**.

## Instalar desde cero

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed        # muestra la contraseña del administrador
php artisan serve
```

## Publicar en un servidor (acceso simultáneo y desde celulares)

SQLite sirve para probar. Para varias áreas trabajando a la vez use MySQL:

1. En `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://su-dominio`, `DB_CONNECTION=mysql` y sus credenciales.
2. `composer install --no-dev --optimize-autoloader`
3. `php artisan migrate --force && php artisan db:seed --force && php artisan optimize`
4. El dominio debe apuntar a la carpeta `public/`. Use HTTPS.
5. Copias de seguridad diarias de la base de datos y de `storage/app/private` (fotografías y certificados).

## Orden de trabajo

1. **Gerencia**: en *Tablas y mercado* diligenciar los reconocimientos, marcar la tabla como **Oficial** y registrar la cotización del día.
2. **Campo**: productores → fincas → compromisos. El **administrador** crea el usuario de cada caficultor y lo liga a su productor.
3. **Caficultor**: anuncia en *Mis entregas* qué día lleva el café y cuántos kilos.
4. **Fiel**: confirma el ingreso con el peso real; ahí se crea el lote (código automático `ML-AAAA-0000`). Después se diligencian ficha técnica y fotografías.
5. **Calidad**: análisis físico y resultado de catación con el certificado.
6. **Compras**: simular → **Gerencia** aprueba → liquidar.
7. **Comercial**: reservar para un cliente → confirmar venta → despachar.

## Roles y permisos

En **Administración → Roles y permisos** el administrador define, por cada módulo, si un rol puede **verlo** y qué **acciones** puede hacer. Se pueden crear roles nuevos (por ejemplo, uno para un solo módulo) y asignarlos en **Usuarios y perfiles**.

- **Administrador**: acceso total. Usuarios, roles y configuración son exclusivos suyos.
- **Caficultor**: fijo; solo ve las entregas de su propio productor.
- Los permisos iniciales están en `config/microlotes.php` (`default_roles`); después mandan los guardados en la base de datos.

## Ficha técnica

La diligencia el **caficultor** en *Mis lotes y fichas* (variables del proceso y fotografías), solo en sus propios lotes y hasta que la compra se apruebe. El administrador también puede; para que otro rol lo haga, marque «Diligenciar ficha técnica y fotos» en *Roles y permisos*.

## Reglas de cálculo

| Cálculo | Regla |
|---|---|
| Factor de rendimiento | pergamino de la muestra ÷ almendra exportable × 70 (procedimiento Coocentral, Cenicafé AT 370) |
| Kg exportables | kg pergamino × 70 ÷ factor |
| Rango NY | inferior a 200 · 200 a 400 inclusive · superior a 400 |
| Banda SCA | 85–85,99 · 86–86,99 · 87 o más · menor a 85 no califica |
| Precio (Cnt/lb) | NY + diferencial + reconocimiento SCA + proceso + genética (columna del rango NY) |
| COP por kg excelso | Cnt/lb ÷ 100 × 2,2046226 × TRM |
| Pago | COP por kg excelso × kg exportables |
| Rentabilidad | ingreso de venta − costo de compra proporcional a los kg (margen bruto) |

Una compra solo se aprueba con: tabla oficial sin cambios, ficha y fotografías completas, análisis físico y sensorial, y datos del lote iguales a los simulados.

## Integración (A-Catar y otros sistemas)

Defina `MICROLOTES_API_TOKEN` en `.env` y envíe `Authorization: Bearer <token>` y `Accept: application/json`.

| Método | Ruta | Uso |
|---|---|---|
| GET | `/api/lotes` | Todos los lotes con calidad e inventario |
| GET | `/api/lotes/{codigo}` | Un lote |
| POST | `/api/acatar/cataciones` | Crear o actualizar una catación |

```json
{
  "lot_code": "ML-2026-0001", "sample_number": "13512", "cupped_at": "2026-11-21 11:44",
  "cupper": "Nombre", "score": 87,
  "fragrance": 8.25, "flavor": 8.25, "aftertaste": 8.25, "acidity": 8.25, "body": 8,
  "uniformity": 10, "balance": 8, "clean_cup": 10, "sweetness": 10, "overall": 8, "defects": 0,
  "profile": "Melcocha, miel", "certificate_url": "https://…"
}
```

A-Catar debe enviar los datos a esta API; el sistema no los consulta por su cuenta.

## Pruebas

```bash
php artisan test
```
