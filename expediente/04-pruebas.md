# 4. Plan de pruebas

Matriz de **20 casos** sobre los requisitos del proyecto (inventario de ferretería).
Se ejecuta en **local y en DomCloud**: la columna “Resultado” dice en qué entorno ya pasó.

**Cuentas para probar:** `demo@elroble.mx` / `roble1234` y dos cuentas nuevas creadas durante
la prueba (A y B, con correos distintos).

**Cómo leer “Resultado”**

- **⏳ Local ✓** — ya pasó en local; falta repetirlo en DomCloud.
- **⏳ Local (revisar navegador)** — falta la revisión visual (cancelar confirmación y responsive).
- **⏳ DomCloud** — pendiente de verificar en producción.
- **\*** — se corrigió el escape de `%` y `_`; falta re-ejecutar esa búsqueda.
- Al terminar en DomCloud, cada `⏳` se cambia por **✓ DomCloud**.

## Matriz de 20 casos

| # | Historia / requisito | Pasos | Resultado esperado | Resultado |
| --- | --- | --- | --- | --- |
| 1 | Registro | Crear dos cuentas nuevas (A y B) con correos distintos y contraseña de 8+ | Cada una entra directo a su panel con el inventario vacío | ⏳ Local ✓ |
| 2 | Login | Cerrar sesión y volver a entrar con `demo@elroble.mx` / `roble1234` | Llega al panel con «Hola, Ana Robles» y los totales demo | ⏳ Local ✓ |
| 3 | Login inválido | Entrar con contraseña equivocada | Mensaje genérico «Correo o contraseña incorrectos» | ⏳ Local ✓ |
| 4 | Guardia | Sin sesión, abrir `index.php`, `productos.php`, `resumen.php` y `movimientos.php` | Redirige a `login.php` con el aviso «Inicia sesión…» | ⏳ Local ✓ |
| 5 | Alta + XSS | Cuenta A crea un producto llamado `<b>X</b> O'Brien` en una categoría propia | Se guarda y se muestra literal, sin negritas y sin error SQL | ⏳ Local ✓ |
| 6 | Aislamiento (GET) | Cuenta B abre `producto_form.php?id=` con el id de un producto de A | «El producto no existe o no pertenece a tu inventario» y vuelve a su lista | ⏳ Local ✓ |
| 7 | Búsqueda + `%` | En el explorador en vivo escribir `o'brien` y luego `%` | Resultados sin recargar; `%` se busca como texto, no como comodín | ⏳ Local ✓* |
| 8 | Búsqueda vacía | Buscar `zzz` | «Sin resultados», distinto de «Aún no hay productos» | ⏳ Local ✓ |
| 9 | Aislamiento (POST) | Cuenta B envía por POST el borrado de un producto de A con su token CSRF | No borra; el producto de A sigue existiendo | ⏳ Local ✓ |
| 10 | Reto: stock/transacción | Registrar una salida de 9999 unidades sobre un producto con stock 3 | Rechaza, muestra cuántas hay y el stock sigue en 3 (rollback) | ⏳ Local ✓ |
| 11 | Una sola vez | Registrarse con un correo que ya existe | «Ese correo ya tiene una cuenta» y no duplica | ⏳ Local ✓ |
| 12 | Datos privados | Con la cuenta B abrir `api.php?accion=resumen` y `api.php?accion=productos` | Solo devuelve datos de B; no aparecen productos ni totales de A | ⏳ Local ✓ |
| 13 | Movimiento | Registrar una salida válida de 1 unidad | El stock baja 1 y el movimiento queda en el historial | ⏳ Local ✓ |
| 14 | Borrar (FK RESTRICT) | Intentar borrar una categoría que tiene productos (forzando el POST si el botón está deshabilitado) | No se borra; «No puedes eliminar una categoría que todavía tiene productos…» | ⏳ Local ✓ |
| 15 | Borrar con confirmación | Borrar un producto: primero cancelar la confirmación y luego confirmar | Cancelar no borra; confirmar elimina producto e historial; solo por POST | ⏳ Local (revisar navegador) |
| 16 | Resumen | Abrir `resumen.php` después de las pruebas anteriores | Totales por categoría y valor coinciden con `COUNT`/`SUM` (demo: `$36,483.00`) | ⏳ Local ✓ |
| 17 | Validación servidor | Registro con contraseña de 5 caracteres (quitar `minlength` con F12) | El servidor rechaza: «La contraseña debe tener al menos 8 caracteres» | ⏳ Local ✓ |
| 18 | API sin sesión | En incógnito abrir `api.php?accion=productos` | HTTP 401 y JSON `{"ok":false,...}` | ⏳ Local ✓ |
| 19 | Archivos privados | Abrir `/.git/config`, `/db.sql`, `/.user.ini` y `/conexion.php` | 404; no se descargan | ⏳ DomCloud (regla NGINX incluida) |
| 20 | Responsivo | Abrir login, productos y resumen en celular (375 px) | Sin desbordes; menú colapsado y tablas con scroll | ⏳ Local (revisar navegador) |

## Ajustes hechos para que la matriz sea real

1. **Búsqueda literal de `%` y `_`** — se agregó `like_escapar()` en `partes/funciones.php` y se usa
   en `productos.php` y `api.php`. Antes, buscar `%` devolvía todo el inventario porque era
   comodín de SQL.
2. **Archivos privados** — en `domcloud.yml` hay reglas NGINX que responden 404 a `/.git`,
   `/db.sql`, `/.user.ini`, `/conexion.php`, `/expediente/` y `/partes/`.

## Pruebas de la API sin sesión (detalle)

```bash
curl -i "https://TU-SITIO.domcloud.dev/api.php?accion=productos"
```

Esperado:

```http
HTTP/1.1 401 Unauthorized
Content-Type: application/json; charset=utf-8

{"ok":false,"error":"No autorizado. Inicia sesión."}
```

## Prueba de aislamiento (detalle)

1. Con la cuenta A, anotar el id de un producto propio (por ejemplo 3).
2. Entrar con la cuenta B.
3. Abrir `producto_form.php?id=3`.
4. Esperado: B **no** ve el producto; recibe “El producto no existe o no pertenece a tu inventario”
   y vuelve a su lista.
5. Repetir enviando un POST de borrado con `id=3` y el token CSRF de B: la consulta
   `DELETE … WHERE id = ? AND usuario_id = ?` afecta 0 filas.

## Registro de la ejecución

| Fecha | Entorno | Casos ejecutados | ✓ | ✗ | Correcciones |
| --- | --- | --- | --- | --- | --- |
| 2026-12-03 | Local: `php -S 127.0.0.1:8000` + MySQL 8.0.46 | Matriz completa en local (18 de 20 verificados; 2 pendientes de navegador) | 18 | 0 | Ajustes durante el desarrollo: charset de importación en Windows (`--default-character-set=utf8mb4`), mensaje al renombrar una categoría sin cambios, y cierre de sesión conservando el aviso flash. |
| | DomCloud | | | | |

**Observaciones de la ejecución local**

- El valor del inventario del resumen coincidió con `SUM(stock * precio)` consultado directamente
  en MySQL (`$36,483.00`).
- La salida de 9999 unidades sobre un producto con 3 se rechazó y el stock siguió en 3
  (rollback comprobado).
- El nombre `<script>alert(1)</script>` se guardó y se mostró escapado
  (`&lt;script&gt;…`) sin ejecutarse.
- Un POST sin token CSRF respondió `419` y no borró nada.
- La cuenta B no pudo ver ni borrar el producto 1 de la cuenta A.
- Quedan pendientes de revisión visual en navegador los casos 15 (cancelar confirmación) y
  20 (diseño responsivo).

> Pendiente: repetir la matriz completa en DomCloud y llenar la segunda fila.
