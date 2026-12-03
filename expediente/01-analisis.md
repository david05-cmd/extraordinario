# 1. Análisis

**Proyecto:** 05 · Inventario de una tienda
**Nombre del negocio:** Ferretería El Roble
**Eslogan:** Todo tu inventario, en orden.

---

## 1.1 Fase 0 · Elección

Elegí el proyecto **05 · Inventario de una tienda** (nivel Intermedio) porque se parece al
trabajo real de una ferretería de barrio: hay productos con precios y existencias, entradas
de proveedor, salidas de mostrador y la necesidad constante de saber qué resurtir.

**Ferretería El Roble** es un negocio ficticio de barrio que vende herramientas, material
eléctrico, plomería, pintura, tornillería y artículos de seguridad. Le sirve a la dueña y a
la persona encargada del almacén, que hoy llevan el control en una libreta y descubren los
faltantes cuando el cliente ya está en el mostrador.

**Identidad**

- Color de acento: óxido `#C2410C` (evoca fierro, madera y herramienta).
- Tipografías: *Bricolage Grotesque* (títulos) e *Inter* (texto).
- Logotipo de texto: una hoja de roble dentro de un cuadrado color óxido + “El Roble /
  control de inventario”.

---

## 1.2 Problema y usuarios

La ferretería controla existencias en una libreta: no sabe con certeza cuánto queda de cada
producto, cuánto vale su inventario ni cuándo un artículo está por agotarse. Las salidas se
anotan tarde o se olvidan, y las compras se hacen “de memoria”, lo que provoca ventas
perdidas y dinero detenido en productos que no rotan. Se necesita un sistema sencillo, desde
el celular o la computadora del mostrador, donde una sola persona administre su catálogo,
registre entradas y salidas y consulte alertas y reportes sin depender de otro programa.
*(117 palabras)*

**Usuarios del sistema**

| Rol | Quién es | Qué necesita |
| --- | --- | --- |
| Dueña/encargado | Persona que administra la ferretería | Controlar su inventario privado, precios y reportes |
| Cliente de la ferretería | Persona que compra | No usa el sistema; solo se beneficia de que haya stock |

> El alcance es de **una cuenta por negocio**: cada usuario ve solo su inventario. No hay
> roles múltiples ni empleados con permisos distintos (ver 1.4).

---

## 1.3 Historias de usuario

★ = cubre un requisito mínimo del curso.

### H1 · Registro de cuenta ★
**Como** dueña de la ferretería, **quiero** crear una cuenta con mi nombre, correo y
contraseña **para** tener un inventario privado.

- Criterio 1: si el correo ya existe, el sistema muestra un error y no crea otra cuenta.
- Criterio 2: la contraseña se guarda cifrada; en la base no aparece el texto original.

### H2 · Inicio y cierre de sesión ★
**Como** dueña de la ferretería, **quiero** entrar con mi correo y contraseña y poder salir
cuando termine **para** que nadie más use mi inventario.

- Criterio 1: con credenciales correctas entro al panel; con incorrectas veo un mensaje
  genérico sin decir cuál dato falló.
- Criterio 2: al cerrar sesión, si escribo la URL de una página privada me manda al login.

### H3 · Inventario separado por cuenta ★
**Como** dueña de la ferretería, **quiero** que cada cuenta vea solo sus propios productos y
movimientos **para** que mi información no se mezcle con la de otro negocio.

- Criterio 1: con dos cuentas distintas, la lista de productos de una no muestra los de la otra.
- Criterio 2: si cambio el `?id=` de la URL por el de un producto ajeno, el sistema no lo
  muestra ni permite editarlo o borrarlo.

### H4 · Categorías del catálogo
**Como** dueña de la ferretería, **quiero** crear, renombrar y borrar categorías **para**
agrupar mis productos y leer mejor los reportes.

- Criterio 1: no puedo crear dos categorías con el mismo nombre en mi cuenta.
- Criterio 2: no puedo borrar una categoría que todavía tiene productos; el sistema me explica por qué.

### H5 · Alta de productos ★
**Como** dueña de la ferretería, **quiero** dar de alta un producto con nombre, categoría,
precio, stock mínimo y stock inicial **para** empezar a controlarlo.

- Criterio 1: si falta el nombre, la categoría o el precio es inválido, el formulario muestra
  el error y no guarda nada.
- Criterio 2: si capturo stock inicial, queda registrado como una entrada en el historial.

### H6 · Edición y borrado de productos ★
**Como** dueña de la ferretería, **quiero** corregir los datos de un producto o eliminarlo
**para** mantener el catálogo al día.

- Criterio 1: al editar puedo cambiar nombre, categoría, SKU, descripción, precio y stock
  mínimo, pero no el stock a mano.
- Criterio 2: el borrado solo se ejecuta desde un formulario con confirmación y método POST;
  si intento borrar por URL, no pasa nada.

### H7 · Búsqueda y filtros ★
**Como** dueña de la ferretería, **quiero** buscar por nombre, SKU o descripción y filtrar por
categoría y estado del stock **para** encontrar un producto en segundos.

- Criterio 1: la búsqueda ignora mayúsculas y encuentra coincidencias parciales.
- Criterio 2: el sistema distingue “tu inventario está vacío” de “no hay resultados para
  estos filtros”.

### H8 · Registrar entradas de almacén ★
**Como** dueña de la ferretería, **quiero** registrar la llegada de mercancía **para** que el
stock y el historial queden actualizados.

- Criterio 1: al guardar una entrada de 10 unidades, el stock sube 10 y se crea un movimiento
  con la fecha, el motivo y el stock resultante.
- Criterio 2: la cantidad debe ser un entero mayor que cero; letras o negativos se rechazan.

### H9 · Registrar salidas sin stock negativo ★
**Como** dueña de la ferretería, **quiero** registrar salidas de mostrador **para** saber qué
se vendió, sin permitir vender lo que no tengo.

- Criterio 1: si intento sacar más unidades de las disponibles, el sistema rechaza la
  operación y me dice cuántas hay.
- Criterio 2: el descuento de stock y el registro del movimiento se guardan juntos; si uno
  falla, no se aplica ninguno.

### H10 · Alerta de stock mínimo ★
**Como** dueña de la ferretería, **quiero** ver qué productos llegaron a su stock mínimo
**para** comprar antes de quedarme sin ellos.

- Criterio 1: el panel muestra los productos con `stock <= stock_minimo`, ordenados de menor a mayor.
- Criterio 2: un producto agotado se distingue visualmente de uno “por resurtir”.

### H11 · Resumen y valor del inventario ★
**Como** dueña de la ferretería, **quiero** ver totales por categoría y el valor de mi
inventario **para** tomar decisiones de compra.

- Criterio 1: el resumen muestra productos, unidades y valor (`precio × stock`) por categoría.
- Criterio 2: el valor total coincide con la suma de los valores por categoría.

### H12 · API JSON y explorador ★
**Como** dueña de la ferretería, **quiero** consultar mi inventario en una página que se
actualiza sin recargar **para** revisar existencias rápido desde el mostrador.

- Criterio 1: `api.php` responde `401` si no hay sesión y JSON válido si la hay.
- Criterio 2: al escribir en el buscador del explorador, la tabla se actualiza con `fetch`
  sin recargar la página y sin insertar HTML sin escapar.

---

## 1.4 Fuera del alcance

1. **Facturación / CFDI** y cualquier trámite fiscal.
2. **Punto de venta con cobro** (caja, pagos, tickets, pasarela).
3. **Proveedores y órdenes de compra**; las entradas solo guardan un motivo de texto.
4. **Múltiples sucursales o almacenes**; cada cuenta tiene un solo inventario.
5. **Códigos de barras o lector de código**; el SKU se captura a mano.
6. **Exportar a PDF/Excel** o envío de reportes por correo/WhatsApp.
7. **Roles y permisos avanzados** (admin, empleado, solo lectura).
8. **Aplicación móvil nativa**; la web es responsiva.

---

## 1.5 Cobertura de requisitos mínimos

| Requisito del curso | Dónde se cumple | Historias |
| --- | --- | --- |
| ≥ 3 tablas con llaves foráneas y relación 1:N | `usuarios`, `categorias`, `productos`, `movimientos` | H3, H5, H8 |
| Script `db.sql` desde cero | `db.sql` | H5 |
| CRUD de la entidad principal | Productos | H5, H6, H7 |
| Borrado solo por POST y con confirmación | `productos.php` + `data-confirmar` | H6 |
| Registro y login con `password_hash` / `password_verify` | `registrar.php`, `login.php` | H1, H2 |
| `session_regenerate_id`, logout y guardia | `login.php`, `logout.php`, `partes/auth.php` | H2 |
| Aislamiento con `AND usuario_id = ?` | Todas las consultas privadas | H3 |
| Búsqueda por texto + filtro | `productos.php`, `api.php` | H7 |
| “Sin resultados” ≠ “sin datos” | `productos.php`, `js/app.js` | H7 |
| `api.php` privado (401) + página con `fetch` | `api.php`, `explorador.php` | H12 |
| Resumen con `GROUP BY`, `COUNT`, `SUM` | `resumen.php`, `index.php` | H11 |
| Consultas preparadas y salida escapada | Todo el proyecto | H3, H12 |
| Validación en el servidor | Formularios PHP | H1, H5, H8, H9 |
| Interfaz responsiva con marca y mensajes | `css/estilos.css`, avisos flash | H2, H7 |
| Publicación en DomCloud + GitHub + README | `README.md`, expediente | — |
| `conexion.php` fuera de Git | `.gitignore` | — |

---

## 1.6 Reto (nivel Intermedio)

**Usar una transacción al registrar movimientos.** Se implementa en `movimientos.php`:
`begin_transaction()`, `SELECT … FOR UPDATE` para bloquear la fila del producto, validación
de stock, `UPDATE` + `INSERT`, `commit()` y `rollback()` si algo falla. Esto demuestra
manejo de concurrencia y evita stock negativo aunque dos peticiones lleguen al mismo tiempo.
