# Ferretería El Roble · Control de inventario

Aplicación web para que una ferretería pequeña administre su catálogo de productos,
registre entradas y salidas de almacén y detecte a tiempo lo que necesita resurtirse.

Proyecto integrador de **Desarrollo de Aplicaciones Web** (PHP + MySQL, sin frameworks).

---

## Funcionalidad

- **Cuentas de usuario:** registro, inicio y cierre de sesión con `password_hash` /
  `password_verify`, `session_regenerate_id` y guardia en todas las páginas privadas.
- **Inventario privado:** cada cuenta ve únicamente sus productos, categorías y movimientos
  (`AND usuario_id = ?` en cada consulta).
- **CRUD de productos:** alta, listado, edición y borrado (solo por `POST` y con confirmación).
- **Categorías:** crear, renombrar y borrar solo si están vacías.
- **Movimientos de almacén:** entradas y salidas con transacción
  (`begin_transaction` / `commit` / `rollback`), bloqueo `FOR UPDATE` y regla de
  “nunca stock negativo”.
- **Búsqueda y filtros:** texto (nombre, SKU o descripción) + categoría + estado del stock,
  con mensajes distintos para “sin datos” y “sin resultados”.
- **API JSON privada:** `api.php` responde `401` sin sesión y alimenta el
  **Explorador en vivo** con `fetch` y `textContent`.
- **Reportes:** valor del inventario por categoría, stock por estado, movimientos de los
  últimos 30 días y productos con más salidas (`GROUP BY`, `COUNT`, `SUM`).
- **Interfaz responsiva** con identidad propia (crema + óxido), mensajes de éxito y error.

## Stack

- PHP 8 (sin frameworks ni Composer)
- MySQL 8 / MariaDB 10.4+ con `mysqli` y consultas preparadas
- HTML, CSS y JavaScript puro
- DomCloud para publicación

## Estructura

```
.
├── api.php                 API JSON privada (401 sin sesión)
├── categorias.php          CRUD de categorías
├── conexion.ejemplo.php    Plantilla de conexión (sí va al repo)
├── conexion.php            Datos reales (IGNORADO por Git)
├── db.sql                  Script completo de la base de datos
├── explorador.php          Página que consume api.php con fetch
├── index.php               Panel con totales y alertas
├── login.php               Inicio de sesión
├── logout.php              Cierre de sesión (POST + CSRF)
├── movimientos.php         Entradas y salidas con transacción
├── producto_form.php       Alta y edición de productos
├── productos.php           Listado, búsqueda, filtros y borrado
├── registrar.php           Registro de cuentas
├── resumen.php             Reportes con GROUP BY / COUNT / SUM
├── css/estilos.css         Estilos e identidad visual
├── js/app.js               Menú móvil, confirmaciones y fetch
├── partes/
│   ├── auth.php            Guardia de sesión
│   ├── funciones.php       Utilidades, CSRF y conexión
│   ├── header.php          Cabecera y navegación
│   └── footer.php          Pie de página
├── expediente/             Análisis, diseño, pruebas y bitácora de IA
└── README.md
```

## Instalación local

Requisitos: PHP 8.1 o superior con la extensión `mysqli`, y MySQL 8.

1. Crea la base de datos:

   ```sql
   CREATE DATABASE ferreteria_roble
     CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Importa el script:

   ```bash
   mysql -u root -p --default-character-set=utf8mb4 ferreteria_roble < db.sql
   ```

   En Windows, el parámetro `--default-character-set=utf8mb4` evita que los acentos se
   guarden mal. También puedes importar `db.sql` desde phpMyAdmin o MySQL Workbench.

3. Copia la plantilla de conexión y ajusta tus datos:

   ```bash
   cp conexion.ejemplo.php conexion.php
   ```

4. Levanta el servidor de desarrollo:

   ```bash
   php -S localhost:8000
   ```

5. Abre <http://localhost:8000>.

### Cuenta de demostración

| Correo | Contraseña |
| --- | --- |
| `demo@elroble.mx` | `roble1234` |

La cuenta trae 6 categorías, 14 productos y 10 movimientos de ejemplo.

## Publicación en DomCloud

1. Sube el repositorio a GitHub (verifica que `conexion.php` **no** aparezca en el historial).
2. En DomCloud crea el sitio y la base de datos MySQL; anota host, usuario, contraseña y nombre.
3. Importa `db.sql` desde phpMyAdmin de DomCloud.
4. Crea `conexion.php` en el servidor (o edítalo desde el panel) con los datos de DomCloud.
5. Activa HTTPS y prueba registro, login, CRUD, búsqueda, API y reportes.

## Seguridad implementada

- Consultas preparadas en todas las consultas con datos del usuario.
- Escape de salida con `htmlspecialchars()` en PHP y `textContent` en JavaScript.
- `password_hash()` / `password_verify()` y regeneración del id de sesión al entrar.
- Token CSRF en todos los formularios `POST`.
- Borrados únicamente por `POST` y con confirmación.
- Validación en el servidor (el `required` del navegador es solo una ayuda).
- Cookies de sesión `HttpOnly` y `SameSite=Lax`.
- `conexion.php` fuera de Git y `conexion.ejemplo.php` como plantilla.
- Mensajes de login genéricos para no revelar si un correo existe.
- Aislamiento por `usuario_id` incluso al cambiar un `?id=` en la URL.
- Transacciones y `FOR UPDATE` para que el stock no quede negativo.

## Documentación del proyecto

En `expediente/` están el análisis, el modelo de datos, la guía de estilo, el plan de
pruebas, la bitácora de IA y el guion de defensa.

## Autor

Proyecto académico de 5.º semestre de Ingeniería en Informática.
