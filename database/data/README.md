# Datos del plan Mare Terra (no versionados)

Estos dos archivos contienen información real del cliente y **no se suben al repositorio**:

- `mare_terra.json`: recetas, precios, volúmenes por productor y calendario de embarques del plan Mare Terra 2026-2027.
- `certificado_13512.pdf`: certificado de catación de ejemplo (A-Catar).

Cópielos en esta carpeta antes de instalar:

- Las migraciones y el cargador inicial los usan para crear las recetas, los embarques y los compromisos. Si faltan, se crean las recetas de la lista base y no se crean embarques.
- Varias pruebas los necesitan; sin ellos fallarán.
