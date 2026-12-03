# Bitácora de IA

> **Cómo leerla:** una fila por interacción importante. La columna final explica qué acepté,
> cambié o rechacé, y por qué. Ajusta fechas y nombres de herramienta según tus conversaciones
> reales antes de entregar.

| Fecha | Fase | Herramienta | Qué pedí (resumen) | Qué acepté, cambié o rechacé y por qué |
| --- | --- | --- | --- | --- |
| 01-dic | F0 | Asistente IA | Nombres y concepto de marca para una ferretería ficticia | Acepté “Ferretería El Roble” y la paleta crema + óxido. Rechacé nombres en inglés porque el negocio es de barrio. |
| 01-dic | F1 | Asistente IA | Descripción del problema e historias de usuario | Acepté 12 historias; quité facturación, proveedores y roles múltiples porque no los voy a construir. Marcé con ★ las 11 que cubren requisitos. |
| 02-dic | F2 | Asistente IA | Modelo ER para inventario | Acepté 4 tablas. Agregué `usuario_id` también en `movimientos` para poder filtrar el historial sin depender de un JOIN. |
| 02-dic | F2 | Asistente IA | Script `db.sql` con llaves foráneas | Cambié `ON DELETE CASCADE` de categorías a `RESTRICT`: no quiero productos sin categoría. Agregué `CHECK (stock >= 0)`. |
| 02-dic | F3 | Asistente IA | Estructura de carpetas y `.gitignore` | Acepté la estructura y el `.gitignore` con `conexion.php`. Rechacé usar Bootstrap: el curso pide CSS puro. |
| 03-dic | F4 | Asistente IA | CRUD de productos con validación | Acepté el formulario, pero corregí los tipos de `bind_param` (tenía `s` donde iba `i`) y lo probé con `php -l`. |
| 03-dic | F4 | Asistente IA | Registrar entrada/salida con transacción | Acepté `begin_transaction` + `FOR UPDATE`. Le pedí que explicara por qué se bloquea la fila y lo entendí antes de usarlo. |
| 03-dic | F4 | Asistente IA | Revisión de seguridad de los formularios | Encontró que los POST no tenían token CSRF; lo agregué en `funciones.php` y en todos los formularios. También confirmó que las consultas privadas filtran por `usuario_id`. |
| 03-dic | F4 | Asistente IA | Endpoint `api.php` y página con `fetch` | Acepté el diseño 401 + JSON. Cambié el render para usar `textContent` en lugar de `innerHTML`, como exige el curso. |
| 03-dic | F5 | Asistente IA | Plan de pruebas con casos inválidos, XSS y aislamiento | Acepté 22 casos. Agregué uno propio: “salida mayor al stock” para probar el rollback. |
| 03-dic | F6 | Asistente IA | Ensayo de defensa con preguntas de sinodal | Acepté 10 preguntas; descarté dos que eran de Laravel y no aplican a mi proyecto. |

## Decisiones que puedo defender sin IA

- **Por qué el stock no se edita a mano:** para que cada cambio tenga un movimiento que lo explique.
- **Por qué `DECIMAL(10,2)` y no `FLOAT`:** el dinero necesita exactitud; `FLOAT` redondea mal.
- **Por qué `FOR UPDATE`:** dos peticiones simultáneas podrían leer el mismo stock y dejarlo negativo.
- **Por qué `textContent`:** insertar texto con `innerHTML` permitiría ejecutar `<script>`.
- **Por qué `conexion.php` está en `.gitignore`:** evita publicar credenciales en GitHub.
