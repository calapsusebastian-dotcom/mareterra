# Datos del plan Mare Terra (opcionales, no versionados)

Estos dos archivos contienen información real del cliente y **no se suben al repositorio**:

- `mare_terra.json`: recetas, precios, volúmenes por productor y calendario de embarques del plan Mare Terra 2026-2027.
- `certificado_13512.pdf`: certificado de catación de ejemplo (A-Catar).

**Son opcionales.** Sin ellos el sistema se instala limpio:
- Se crean el administrador, los roles, las variedades, las 12 recetas habituales y un periodo.
- No se crean productores, compromisos, embarques, cliente ni el lote de ejemplo. Todo eso se registra desde el sistema.
- Se oculta el «Simulador cliente».

Con `mare_terra.json` copiado **antes** de migrar, se cargan además los productores, los 88 compromisos, los 4 embarques con sus hitos y los precios del modelo. Varias pruebas automáticas lo necesitan.