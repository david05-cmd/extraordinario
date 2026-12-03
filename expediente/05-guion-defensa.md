# 6. Lanzamiento y defensa

## 6.1 Guion de 15 minutos

| Minutos | Bloque | Qué dices / muestras |
| --- | --- | --- |
| 0–2 | Negocio y problema | “Ferretería El Roble controla su inventario en libreta. Pierde ventas porque no sabe qué le queda. La aplicación le permite saber existencias, valor y qué resurtir.” |
| 2–4 | Usuarios y alcance | Una cuenta por negocio, inventario privado. Lo que quedó fuera: facturación, punto de venta, proveedores. |
| 4–7 | Demo | Login → panel → buscar “martillo” → filtrar agotados → crear producto → registrar entrada → intentar salida mayor al stock → ver error → resumen. |
| 7–11 | Código | `db.sql` (4 tablas, FKs), `login.php` (hash + `session_regenerate_id`), `productos.php` (preparadas + `usuario_id`), `movimientos.php` (transacción), `api.php` + `explorador.php` (401 y fetch). |
| 11–13 | Cambio en vivo | El docente pide un ajuste pequeño; lo haces sin IA y explicas qué tocaste. |
| 13–15 | Cierre | Qué aprendiste, qué harías con más tiempo, cómo usaste la IA y qué rechazaste. |

**Consejo:** ten abiertas solo las pestañas que vas a usar (panel, productos, `movimientos.php`,
`db.sql` y el editor). Ensaya la demo una vez cronometrada.

## 6.2 Preguntas probables del sinodal

1. **¿Por qué el stock no se edita en el formulario del producto?**
   Porque cada cambio debe tener un movimiento que lo justifique. Si se editara a mano, el
   historial dejaría de explicar las existencias.

2. **¿Cómo evitas que dos salidas simultáneas dejen el stock negativo?**
   Con una transacción y `SELECT … FOR UPDATE`, que bloquea la fila del producto hasta el
   `commit`. La segunda petición espera y lee el stock ya actualizado.

3. **¿Qué pasa si falla el `INSERT` del movimiento después del `UPDATE`?**
   El `catch` hace `rollback()` y la base vuelve al estado anterior. Nunca queda stock
   descontado sin movimiento.

4. **¿Dónde está el `AND usuario_id = ?`?**
   En todas las consultas de productos, categorías, movimientos y reportes. También en los
   `UPDATE` y `DELETE`, no solo en los `SELECT`.

5. **¿Qué devuelve la API sin sesión y por qué?**
   `401` con `{"ok":false,"error":"No autorizado…"}`. La sesión se comprueba antes de leer
   cualquier dato; el `fetch` del explorador redirige al login si recibe 401.

6. **¿Por qué usas `htmlspecialchars` en PHP y `textContent` en JS?**
   Para que el texto del usuario se muestre como texto y no como HTML. Con `innerHTML` un
   producto llamado `<script>` ejecutaría código (XSS).

7. **¿Cómo evitas CSRF en los borrados?**
   Cada formulario POST lleva un token de sesión (`csrf_campo()`); el servidor lo compara con
   `hash_equals` antes de ejecutar. Sin token responde 419.

8. **¿Por qué `DECIMAL(10,2)` para el precio?**
   Porque guarda centavos exactos. `FLOAT` puede producir errores de redondeo al sumar dinero.

9. **¿Qué hace `ON DELETE RESTRICT` en categorías?**
   Impide borrar una categoría con productos. La interfaz desactiva el botón y el servidor
   también lo valida, aunque alguien manipule el HTML.

10. **¿Cómo distingues “sin resultados” de “sin datos”?**
    `productos.php` cuenta el total sin filtros: si es 0 muestra “aún no hay productos”; si hay
    productos pero la consulta filtrada devuelve 0, muestra “sin resultados”. En el explorador
    se usa `meta.totalProductos` de la API.

11. **¿Qué contiene `conexion.ejemplo.php` y por qué existe?**
    La plantilla con datos falsos. `conexion.php` tiene las credenciales reales y está en
    `.gitignore`; el repo solo publica la plantilla.

12. **¿Qué harías con más tiempo?**
    Roles (dueño/empleado), historial de precios, exportar reportes, proveedores y pruebas
    automatizadas. Lo dejé fuera del alcance para terminar bien lo obligatorio.

## 6.3 Cambios en vivo sugeridos (practícalos)

### Opción A · Mostrar el valor por producto en la tabla
1. En `productos.php`, dentro del `<thead>`, agrega `<th class="num">Valor</th>`.
2. En el `<tbody>`, agrega una celda:
   ```php
   <td class="num"><?= dinero((float) $producto['precio'] * (int) $producto['stock']) ?></td>
   ```
3. Explica: se calcula en PHP con los datos ya consultados; no hace falta otra consulta.

### Opción B · Ordenar por precio descendente
1. En `productos.php`, cambia `ORDER BY p.nombre ASC` por `ORDER BY p.precio DESC, p.nombre ASC`.
2. Recarga y muestra el resultado.
3. Explica: el orden lo hace MySQL; no se toca la interfaz.

### Opción C · Validar que el motivo sea obligatorio en salidas
1. En `movimientos.php`, después de validar la cantidad:
   ```php
   if ($tipo === 'salida' && $motivo === '') {
       $errores[] = 'Explica el motivo de la salida.';
   }
   ```
2. Prueba una salida sin motivo y muestra el error.
3. Explica: la validación está en el servidor, no solo en el HTML.

## 6.4 Checklist final antes de entregar

- [ ] `conexion.php` no aparece en el historial de Git.
- [ ] `db.sql` se importa en una base limpia sin errores.
- [ ] Registro, login y logout funcionan en DomCloud.
- [ ] Dos cuentas no se ven entre sí (probado cambiando el `?id=`).
- [ ] Búsqueda, filtros y estados vacíos funcionan.
- [ ] `api.php` responde 401 sin sesión y JSON con sesión.
- [ ] El explorador actualiza la tabla sin recargar.
- [ ] Resumen con totales coherentes.
- [ ] Pruebas ejecutadas y tabla llena.
- [ ] `README.md` con instalación y cuenta demo.
- [ ] Video o defensa ensayada.
