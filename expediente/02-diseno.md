# 2. Diseño

## 2.1 Modelo entidad-relación

```mermaid
erDiagram
    USUARIOS ||--o{ CATEGORIAS : "es dueño de"
    USUARIOS ||--o{ PRODUCTOS : "es dueño de"
    USUARIOS ||--o{ MOVIMIENTOS : "registra"
    CATEGORIAS ||--o{ PRODUCTOS : "clasifica"
    PRODUCTOS ||--o{ MOVIMIENTOS : "tiene"

    USUARIOS {
        int id PK
        varchar nombre
        varchar correo UK
        varchar password_hash
        datetime creado_en
    }

    CATEGORIAS {
        int id PK
        int usuario_id FK
        varchar nombre
    }

    PRODUCTOS {
        int id PK
        int usuario_id FK
        int categoria_id FK
        varchar sku
        varchar nombre
        varchar descripcion
        decimal precio
        int stock
        int stock_minimo
        tinyint activo
        datetime creado_en
    }

    MOVIMIENTOS {
        int id PK
        int usuario_id FK
        int producto_id FK
        enum tipo
        int cantidad
        varchar motivo
        int stock_resultante
        datetime fecha
    }
```

**Relaciones**

| Relación | Tipo | Llave foránea | Al borrar |
| --- | --- | --- | --- |
| Usuario → Categorías | 1:N | `categorias.usuario_id` | `CASCADE` |
| Usuario → Productos | 1:N | `productos.usuario_id` | `CASCADE` |
| Usuario → Movimientos | 1:N | `movimientos.usuario_id` | `CASCADE` |
| Categoría → Productos | 1:N | `productos.categoria_id` | `RESTRICT` |
| Producto → Movimientos | 1:N | `movimientos.producto_id` | `CASCADE` |

**Por qué esos comportamientos**

- **CASCADE desde usuarios:** si se elimina una cuenta, sus datos privados no deben quedar huérfanos.
- **RESTRICT en categorías:** evita que un producto quede sin categoría; el usuario debe mover o
  borrar primero sus productos. La interfaz lo explica y desactiva el botón cuando hay productos.
- **CASCADE en movimientos:** el historial de un producto no tiene sentido sin el producto; al
  borrarlo, se borra su historial (la interfaz lo advierte en la confirmación).

## 2.2 Diccionario de datos

### usuarios

| Campo | Tipo | Nulo | Por qué |
| --- | --- | --- | --- |
| `id` | INT UNSIGNED AUTO_INCREMENT | No | Llave primaria |
| `nombre` | VARCHAR(80) | No | Se muestra en la cabecera |
| `correo` | VARCHAR(120) | No | Identifica la cuenta; índice UNIQUE |
| `password_hash` | VARCHAR(255) | No | Guarda el hash de `password_hash()` |
| `creado_en` | DATETIME | No | Auditoría básica |

### categorias

| Campo | Tipo | Nulo | Por qué |
| --- | --- | --- | --- |
| `id` | INT UNSIGNED AUTO_INCREMENT | No | Llave primaria |
| `usuario_id` | INT UNSIGNED | No | Aísla el catálogo por cuenta |
| `nombre` | VARCHAR(60) | No | Único por usuario (`usuario_id`, `nombre`) |

### productos

| Campo | Tipo | Nulo | Por qué |
| --- | --- | --- | --- |
| `id` | INT UNSIGNED AUTO_INCREMENT | No | Llave primaria |
| `usuario_id` | INT UNSIGNED | No | Dueño del producto |
| `categoria_id` | INT UNSIGNED | No | Clasificación obligatoria |
| `sku` | VARCHAR(40) | Sí | Opcional; si existe, único por usuario |
| `nombre` | VARCHAR(120) | No | Nombre comercial |
| `descripcion` | VARCHAR(500) | Sí | Detalle opcional |
| `precio` | DECIMAL(10,2) | No | Dinero exacto, sin errores de flotante |
| `stock` | INT | No | Existencias actuales; `CHECK >= 0` |
| `stock_minimo` | INT | No | Dispara la alerta de resurtido |
| `activo` | TINYINT(1) | No | Permite ocultar sin borrar (preparado para futuro) |
| `creado_en` | DATETIME | No | Orden y auditoría |

> El stock **no** se edita desde el formulario de producto: solo cambia con movimientos.
> Así el historial siempre explica las existencias actuales.

### movimientos

| Campo | Tipo | Nulo | Por qué |
| --- | --- | --- | --- |
| `id` | INT UNSIGNED AUTO_INCREMENT | No | Llave primaria |
| `usuario_id` | INT UNSIGNED | No | Refuerza el aislamiento en el historial |
| `producto_id` | INT UNSIGNED | No | Producto afectado |
| `tipo` | ENUM('entrada','salida') | No | Solo dos operaciones válidas |
| `cantidad` | INT UNSIGNED | No | `CHECK > 0` |
| `motivo` | VARCHAR(150) | Sí | Texto libre: compra, venta, merma… |
| `stock_resultante` | INT | No | Foto del stock después del movimiento |
| `fecha` | DATETIME | No | Orden cronológico |

**Índices**

- `uq_usuarios_correo`, `uq_categorias_usuario_nombre`, `uq_productos_usuario_sku`: evitan duplicados.
- `idx_productos_usuario`, `idx_productos_categoria`, `idx_movimientos_usuario_fecha`: aceleran
  listados y reportes filtrados por usuario y fecha.

## 2.3 Script de base de datos

El archivo `db.sql` crea las 4 tablas con `CREATE TABLE IF NOT EXISTS`, `utf8mb4_unicode_ci`,
llaves foráneas, `CHECK` y datos de ejemplo. Incluye:

- Cuenta demo `demo@elroble.mx` / `roble1234`.
- 6 categorías, 14 productos y 10 movimientos.
- Al inicio, las sentencias `DROP TABLE` comentadas para reiniciar desde cero.

Para probarlo: crear la base `ferreteria_roble` e importar el script. Si falla en MySQL 5.7
por los `CHECK`, actualizar a MySQL 8 (DomCloud trabaja con 8+).

## 2.4 Mapa de pantallas

| Página | Acceso | Qué muestra | A dónde lleva |
| --- | --- | --- | --- |
| `login.php` | Público | Formulario de acceso + cuenta demo | `index.php`, `registrar.php` |
| `registrar.php` | Público | Formulario de alta de cuenta | `index.php`, `login.php` |
| `index.php` | Privado | Totales, alertas de stock y últimos movimientos | Productos, movimientos, categorías |
| `productos.php` | Privado | Tabla con búsqueda, filtros y acciones | Alta, edición, borrado, panel |
| `producto_form.php` | Privado | Alta/edición de producto | Lista de productos |
| `categorias.php` | Privado | Lista editable de categorías | Productos |
| `movimientos.php` | Privado | Formulario de entrada/salida + historial | Panel, productos |
| `resumen.php` | Privado | Valor por categoría, ranking y salud del stock | Productos filtrados |
| `explorador.php` | Privado | Buscador en vivo con `fetch` | Ficha de producto, JSON |
| `api.php` | Privado (JSON) | Datos para el explorador | — |
| `logout.php` | Privado (POST) | Cierra sesión | `login.php` |

**Navegación:** cabecera fija con marca a la izquierda y menú (Panel, Productos, Movimientos,
Categorías, Resumen, Explorador). En celular se colapsa en un botón de menú. El pie repite la
marca y el crédito del proyecto.

## 2.5 Guía de estilo

### Colores

| Uso | Código |
| --- | --- |
| Fondo general | `#FBF8F3` (crema) |
| Superficie / tarjetas | `#FFFFFF` |
| Superficie secundaria | `#F5EFE6` |
| Texto principal | `#1C1917` |
| Texto suave | `#6B6259` |
| Bordes | `#E7E0D6` |
| Acento (óxido) | `#C2410C` |
| Acento oscuro (hover) | `#9A3412` |
| Acento suave | `#FFEDD5` |
| Éxito | `#15803D` sobre `#DCFCE7` |
| Alerta | `#B45309` sobre `#FEF3C7` |
| Peligro | `#B91C1C` sobre `#FEE2E2` |

### Tipografía

- **Títulos:** Bricolage Grotesque (500 y 700), con `letter-spacing: -0.01em`.
- **Texto:** Inter (400, 500, 600), 16 px base, interlineado 1.55.
- **Números:** `font-variant-numeric: tabular-nums` en tablas y métricas.
- **Escala:** H1 `clamp(1.75rem, 1.2rem + 2vw, 2.6rem)`, H2 `1.2–1.45rem`, texto chico `0.82rem`.

### Componentes

- **Botón primario:** fondo óxido, texto blanco, radio completo (`999px`), padding `0.62rem 1.1rem`.
- **Botón fantasma:** fondo transparente, borde `#D6CBBB`.
- **Botón peligro:** fondo rojo claro, texto rojo; al pasar el mouse se invierte.
- **Tarjeta:** fondo blanco, borde 1 px, radio 14 px, sombra suave.
- **Insignias de stock:** verde (OK), ámbar (por resurtir), rojo (agotado).
- **Avisos:** banner con icono circular; verde para éxito, rojo para error, ámbar para advertencia.
- **Tablas:** encabezado en mayúsculas pequeñas, filas con hover crema, scroll horizontal en móvil.

### Espaciado y rejilla

- Contenedor máximo: `1120px`, márgenes laterales de `1.25rem` (móvil `0.75rem`).
- Rejillas de 2, 3, 4 y 5 columnas que colapsan a 1–2 columnas en pantallas menores a 860 px.
- Puntos de quiebre: `980px` (métricas), `860px` (menú y rejillas), `620px` (formularios y filtros).

### Accesibilidad

- Enlace “Saltar al contenido”, `aria-live` en el contador del explorador, `aria-expanded` en el menú.
- Foco visible con contorno óxido de 3 px.
- Contraste de texto ≥ 4.5:1 en fondos claros.
- Respeto a `prefers-reduced-motion`.
