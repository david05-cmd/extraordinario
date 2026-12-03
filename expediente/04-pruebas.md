# 4. Plan de pruebas

Se ejecuta en **DomCloud** (no solo en local). La columna “Resultado” se llena con ✓ o ✗ y
una nota breve. Por cada ✗: corregir, volver a probar y guardar evidencia (captura o commit).

**Cuentas para probar:** `demo@elroble.mx` / `roble1234` y una cuenta nueva creada durante la
prueba (por ejemplo `prueba2@correo.com`).

| # | Historia | Pasos | Resultado esperado | Resultado |
| --- | --- | --- | --- | --- |
| 1 | H1 Registro | Crear cuenta con nombre, correo nuevo y contraseña de 8+ | Entra al panel y ve el inventario vacío | ✓ local |
| 2 | H1 Registro | Repetir el mismo correo | Error “Ese correo ya tiene una cuenta” y no duplica | ✓ local |
| 3 | H1 Registro | Contraseñas distintas | Error “Las dos contraseñas no coinciden” | ✓ local |
| 4 | H2 Login | Correo demo + contraseña correcta | Entra al panel con mensaje de bienvenida | ✓ local |
| 5 | H2 Login | Contraseña incorrecta | Mensaje genérico “Correo o contraseña incorrectos” | ✓ local |
| 6 | H2 Guardia | Sin sesión, abrir `index.php` | Redirige a `login.php` | ✓ local |
| 7 | H2 Logout | Cerrar sesión y usar el botón “atrás” | Vuelve al login; no puede entrar a páginas privadas | ✓ local |
| 8 | H3 Aislamiento | Con cuenta A abrir `producto_form.php?id=` de un producto de B | Mensaje “no pertenece a tu inventario” y redirección | ✓ local |
| 9 | H3 Aislamiento | Con cuenta A borrar por POST un id de B | No borra nada; el producto de B sigue existiendo | ✓ local |
| 10 | H5 Alta | Crear producto con nombre, categoría, precio 189.50 y stock inicial 10 | Aparece en la lista con stock 10 y movimiento de entrada | ✓ local |
| 11 | H5 Alta | Precio vacío o negativo | Error de validación y no guarda | ✓ local |
| 12 | H6 Editar | Cambiar precio y stock mínimo | Se guardan; el stock no cambia | ✓ local |
| 13 | H6 Borrar | Borrar producto y confirmar | Desaparece y también su historial | ✓ local |
| 14 | H6 Borrar | Cancelar la confirmación | No se borra | — revisar en navegador |
| 15 | H7 Búsqueda | Buscar “martillo” | Encuentra “Martillo de uña” | ✓ local |
| 16 | H7 Búsqueda | Buscar texto inexistente | “Sin resultados” (no “inventario vacío”) | ✓ local |
| 17 | H7 Filtros | Filtrar por categoría + estado “Agotados” | Solo agotados de esa categoría | ✓ local |
| 18 | H8 Entrada | Entrada de 5 unidades | Stock sube 5 y queda el movimiento | ✓ local |
| 19 | H9 Salida | Salida mayor al stock (por ejemplo 9999) | Rechaza y muestra cuántas hay; stock intacto | ✓ local |
| 20 | H9 Salida | Salida válida de 1 unidad | Stock baja 1 y queda el movimiento | ✓ local |
| 21 | H10 Alerta | Producto con stock = mínimo | Aparece en “Necesitan resurtido” del panel | ✓ local |
| 22 | H11 Resumen | Comparar valor por categoría con la suma manual | Los totales coinciden | ✓ local |
| 23 | H12 API | Abrir `api.php?accion=productos` sin sesión | HTTP 401 y JSON `{"ok":false,...}` | ✓ local |
| 24 | H12 API | Con sesión, abrir `api.php?accion=resumen` | JSON válido con totales | ✓ local |
| 25 | H12 Fetch | Escribir en el buscador del explorador | La tabla cambia sin recargar; el contador se actualiza | — revisar en navegador |
| 26 | Seguridad XSS | Crear producto llamado `<script>alert(1)</script>` | Se muestra el texto literal; no se ejecuta el script | ✓ local |
| 27 | Seguridad XSS | Buscar `<img src=x onerror=alert(1)>` | Se muestra como texto y no rompe la página | ✓ local |
| 28 | Comillas | Crear producto `Llave O'Brien 1/2"` | Se guarda y se muestra completo, sin errores SQL | ✓ local |
| 29 | CSRF | Enviar un POST a `productos.php` sin token | HTTP 419 y no borra nada | ✓ local |
| 30 | Validación servidor | Enviar nombre vacío y categoría ajena | El servidor rechaza la operación | ✓ local |
| 31 | Stock negativo | Intentar salida con stock 0 | Rechaza la operación | ✓ local |
| 32 | Responsivo | Abrir en celular (375 px) | Menú colapsado, tablas con scroll, nada se encima | — revisar en navegador |
| 33 | Categorías | Borrar categoría con productos | Error explicativo y no borra | ✓ local |
| 34 | Categorías | Crear categoría duplicada | Error de nombre repetido | ✓ local |

---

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
| 2026-12-03 | Local: `php -S 127.0.0.1:8000` + MySQL 8.0.46 | 30 de 34 | 30 | 0 | Ajustes durante el desarrollo: charset de importación en Windows (`--default-character-set=utf8mb4`), mensaje al renombrar una categoría sin cambios, y cierre de sesión conservando el aviso flash. |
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
- Quedan pendientes de revisión visual en navegador los casos 14 (cancelar confirmación),
  25 (fetch en el explorador) y 32 (diseño responsivo).

> Pendiente: repetir la ejecución completa en DomCloud y llenar la segunda fila.
