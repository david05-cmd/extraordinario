-- =====================================================================
--  Ferretería El Roble · Control de inventario
--  Script de creación de la base de datos (MySQL 8 / MariaDB 10.4+)
--
--  Cómo usarlo:
--    1. Crea una base de datos llamada ferreteria_roble (utf8mb4).
--    2. Importa este archivo desde phpMyAdmin / Workbench / consola:
--         mysql -u root -p ferreteria_roble < db.sql
--
--  Si quieres reiniciar la base desde cero, descomenta las 4 líneas DROP.
-- =====================================================================

-- CREATE DATABASE IF NOT EXISTS ferreteria_roble
--   CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
-- USE ferreteria_roble;

-- DROP TABLE IF EXISTS movimientos;
-- DROP TABLE IF EXISTS productos;
-- DROP TABLE IF EXISTS categorias;
-- DROP TABLE IF EXISTS usuarios;

-- ---------------------------------------------------------------------
-- 1. Usuarios: cada cuenta administra su propio inventario.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    nombre        VARCHAR(80)  NOT NULL,
    correo        VARCHAR(120) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    creado_en     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_usuarios_correo (correo)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 2. Categorías: catálogo propio de cada usuario.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorias (
    id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id INT UNSIGNED NOT NULL,
    nombre     VARCHAR(60)  NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_categorias_usuario_nombre (usuario_id, nombre),
    KEY idx_categorias_usuario (usuario_id),
    CONSTRAINT fk_categorias_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 3. Productos: entidad principal del sistema.
--    El stock NO se edita a mano: cambia solo con movimientos.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS productos (
    id           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    usuario_id   INT UNSIGNED   NOT NULL,
    categoria_id INT UNSIGNED   NOT NULL,
    sku          VARCHAR(40)    NULL,
    nombre       VARCHAR(120)   NOT NULL,
    descripcion  VARCHAR(500)   NULL,
    precio       DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    stock        INT            NOT NULL DEFAULT 0,
    stock_minimo INT            NOT NULL DEFAULT 0,
    activo       TINYINT(1)     NOT NULL DEFAULT 1,
    creado_en    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_productos_usuario_sku (usuario_id, sku),
    KEY idx_productos_usuario (usuario_id),
    KEY idx_productos_categoria (categoria_id),
    CONSTRAINT fk_productos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias (id)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT chk_productos_precio CHECK (precio >= 0),
    CONSTRAINT chk_productos_stock CHECK (stock >= 0),
    CONSTRAINT chk_productos_stock_minimo CHECK (stock_minimo >= 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- 4. Movimientos: entradas y salidas de almacén.
--    stock_resultante guarda una "foto" del stock después del movimiento.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movimientos (
    id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id       INT UNSIGNED NOT NULL,
    producto_id      INT UNSIGNED NOT NULL,
    tipo             ENUM('entrada', 'salida') NOT NULL,
    cantidad         INT UNSIGNED NOT NULL,
    motivo           VARCHAR(150) NULL,
    stock_resultante INT          NOT NULL,
    fecha            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_movimientos_usuario_fecha (usuario_id, fecha),
    KEY idx_movimientos_producto (producto_id),
    CONSTRAINT fk_movimientos_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_movimientos_producto
        FOREIGN KEY (producto_id) REFERENCES productos (id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_movimientos_cantidad CHECK (cantidad > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- =====================================================================
--  Datos de ejemplo
--  Cuenta demo:  demo@elroble.mx  /  roble1234
-- =====================================================================

INSERT IGNORE INTO usuarios (id, nombre, correo, password_hash) VALUES
(1, 'Ana Robles', 'demo@elroble.mx',
 '$2y$12$5kDP.Gsq/P9wYrWIl2nTYeSaR.zXAppDeC/ZamiKPB5FA6gnbSybW');

INSERT IGNORE INTO categorias (id, usuario_id, nombre) VALUES
(1, 1, 'Herramientas manuales'),
(2, 1, 'Eléctrico'),
(3, 1, 'Plomería'),
(4, 1, 'Pintura'),
(5, 1, 'Tornillería'),
(6, 1, 'Seguridad');

INSERT IGNORE INTO productos
(id, usuario_id, categoria_id, sku, nombre, descripcion, precio, stock, stock_minimo) VALUES
(1,  1, 1, 'HM-001', 'Martillo de uña 16 oz', 'Mango de fibra de vidrio, cabeza de acero forjado.', 189.00, 24, 5),
(2,  1, 1, 'HM-002', 'Desarmador plano 1/4 x 6"', 'Punta plana, mango ergonómico.', 79.50, 40, 8),
(3,  1, 1, 'HM-003', 'Pinza de presión 10"', 'Acero al cromo vanadio.', 245.00, 12, 4),
(4,  1, 2, 'EL-001', 'Taladro percutor 650 W', 'Velocidad variable, incluye maletín.', 1290.00, 6, 2),
(5,  1, 2, 'EL-002', 'Multímetro digital', 'Medición de voltaje, corriente y continuidad.', 349.00, 3, 4),
(6,  1, 2, 'EL-003', 'Cinta aislante 10 m', 'Vinilo resistente, color negro.', 45.00, 60, 15),
(7,  1, 3, 'PL-001', 'Tubo PVC 1/2" 6 m', 'Tubo hidráulico para agua potable.', 68.00, 30, 10),
(8,  1, 3, 'PL-002', 'Llave de paso 1/2"', 'Latón cromado, maneral de mariposa.', 129.00, 0, 6),
(9,  1, 3, 'PL-003', 'Pegamento PVC 250 ml', 'Adhesivo para uniones de PVC.', 95.00, 14, 5),
(10, 1, 4, 'PI-001', 'Pintura acrílica blanca 4 L', 'Rendimiento aproximado de 35 m² por mano.', 520.00, 8, 3),
(11, 1, 4, 'PI-002', 'Brocha de cerda 4"', 'Mango de madera, cerda natural.', 62.00, 25, 6),
(12, 1, 5, 'TO-001', 'Tornillo pijas 1" (100 pzas)', 'Cabeza plana, punta broca.', 38.00, 50, 12),
(13, 1, 5, 'TO-002', 'Clavo para concreto 2" (1 kg)', 'Acero galvanizado.', 42.00, 35, 10),
(14, 1, 6, 'SE-001', 'Candado de latón 50 mm', 'Incluye tres llaves.', 189.00, 10, 3);

INSERT IGNORE INTO movimientos
(id, usuario_id, producto_id, tipo, cantidad, motivo, stock_resultante, fecha) VALUES
(1, 1, 1,  'entrada', 30, 'Compra a proveedor', 30, NOW() - INTERVAL 20 DAY),
(2, 1, 1,  'salida',   6, 'Venta de mostrador',  24, NOW() - INTERVAL 5 DAY),
(3, 1, 4,  'entrada',  8, 'Compra a proveedor',   8, NOW() - INTERVAL 18 DAY),
(4, 1, 4,  'salida',   2, 'Venta de mostrador',   6, NOW() - INTERVAL 3 DAY),
(5, 1, 5,  'entrada',  6, 'Compra a proveedor',   6, NOW() - INTERVAL 15 DAY),
(6, 1, 5,  'salida',   3, 'Venta de mostrador',   3, NOW() - INTERVAL 2 DAY),
(7, 1, 8,  'entrada',  4, 'Compra a proveedor',   4, NOW() - INTERVAL 12 DAY),
(8, 1, 8,  'salida',   4, 'Venta de mostrador',   0, NOW() - INTERVAL 1 DAY),
(9, 1, 12, 'entrada', 60, 'Compra a proveedor',  60, NOW() - INTERVAL 10 DAY),
(10, 1, 12, 'salida', 10, 'Venta de mostrador',  50, NOW() - INTERVAL 4 DAY);
