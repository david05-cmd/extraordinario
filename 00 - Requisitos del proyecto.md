# Extraordinario · Proyecto integrador

**De la idea al lanzamiento: tu proyecto web completo, con IA**

Eliges un proyecto del catálogo y lo construyes de cero hasta publicarlo, pasando por todas las fases de un desarrollo real. La IA es tu compañera de equipo; pero el proyecto lo defiendes tú, sin ella.

- Individual
- 2.5 semanas
- 5 entregas parciales
- Defensa oral (puede ser video) **obligatoria**
- 100% de la calificación

---

## Qué vas a entregar

Una aplicación web **PHP + MySQL** funcionando en tu DomCloud, su repositorio en GitHub con historial por fases, un expediente del proyecto (análisis, diseño, pruebas y bitácora de IA) y una defensa oral de 15 minutos.

## Cómo funciona

1. Elige un proyecto del catálogo (o propón uno propio de nivel similar; necesita visto bueno del docente).
2. Hazlo tuyo: ponle nombre de negocio o institución, marca (colores, tipografías) y datos de ejemplo propios. Dos proyectos idénticos se califican como copia.
3. Avanza por fases y sube cada entrega parcial en su fecha. No se recibe todo el último día: el proceso también se evalúa.
4. Usa IA (Gemini, ChatGPT, Claude, Copilot…) en todas las fases y documenta cómo la usaste.
5. Defiende tu proyecto: explicas tu código y haces un cambio en vivo, sin IA.

---

## Requisitos mínimos (para cualquier proyecto)

| Área | Requisito | Lo viste en |
|---|---|---|
| Base de datos | ≥ 3 tablas relacionadas con llaves foráneas, incluida usuarios; al menos una relación 1:N. Script `db.sql` que la crea desde cero | P5, P8 |
| CRUD | Crear, listar, editar y borrar la entidad principal; borrar solo por POST y con confirmación | P3–P6 |
| Usuarios | Registro y login con `password_hash` / `password_verify`, `session_regenerate_id`, cerrar sesión, guardia en páginas privadas | P8 |
| Aislamiento | Cada usuario ve y modifica solo sus datos (o según su rol): `AND usuario_id = ?` en toda consulta | P8 |
| Búsqueda | Buscar por texto + al menos un filtro (categoría, estado, fecha…); "sin resultados" ≠ "sin datos" | P9 |
| API JSON | Un `api.php` privado que responde JSON (401 sin sesión) y una página que lo consume con `fetch` sin recargar | P10, P11 |
| Resumen | Una vista con totales o conteos (`GROUP BY`, `COUNT`, `SUM`) | P5 |
| Seguridad | Consultas preparadas siempre; salida con `htmlspecialchars` o `textContent`; validación en el servidor | P3, P11 |
| Interfaz | Responsiva (celular y escritorio), con tu marca, navegación clara y mensajes de éxito y error | P2 |
| Publicación | En DomCloud funcionando; repo en GitHub con `README.md`; `conexion.php` nunca en el historial (usa `conexion.ejemplo.php`) | P1, P12 |

**Stack obligatorio:** PHP 8 sin frameworks ni Composer, MySQL con `mysqli`, HTML/CSS/JavaScript puro. Nada de Laravel, React, WordPress ni generadores de apps (AI Studio, Lovable, Bolt…): el objetivo es demostrar que dominas lo que vimos en el curso.

---

## Catálogo de proyectos

El nivel indica cuánto trabajo extra tiene respecto a AgendaWeb. Todos se califican con la misma rúbrica; los de nivel Intermedio y Avanzado pueden ganar hasta +5 puntos si completan su Reto (sin pasar de 100).

### 01 · Control de gastos personales — Base
Cada persona registra ingresos y gastos para saber en qué se le va el dinero.

- **Tablas:** usuarios, categorias, movimientos
- **Debe:** CRUD de movimientos (tipo ingreso/gasto, monto `DECIMAL(10,2)`, fecha); filtro por mes y categoría; resumen del mes con `SUM` por categoría y saldo.
- **Reto:** Presupuesto mensual por categoría con aviso al rebasarlo.

### 02 · Recetario con plan semanal — Base
Un recetario personal con un plan de comidas para la semana.

- **Tablas:** usuarios, recetas, plan_semanal
- **Debe:** CRUD de recetas (tiempo, dificultad, ingredientes como texto); búsqueda por nombre o ingrediente; asignar recetas a los días de la semana.
- **Reto:** Ingredientes como tabla aparte (relación N:M) y lista de compras generada del plan.

### 03 · Biblioteca escolar: préstamos — Intermedio
La biblioteca de una escuela presta libros y necesita saber quién los tiene y cuáles están vencidos.

- **Tablas:** usuarios (bibliotecarios), libros, lectores, prestamos
- **Debe:** CRUD de libros y lectores; prestar (no si el libro ya está prestado) y devolver; lista de vencidos (`fecha_limite < CURDATE()`).
- **Reto:** Historial por lector y libro más prestado del mes.

### 04 · Citas para un consultorio o barbería — Intermedio
Un negocio pequeño agenda citas por servicio sin empalmes.

- **Tablas:** usuarios, servicios (duración, precio), clientes, citas
- **Debe:** Agendar cita validando que no se empalme con otra; estados (pendiente, atendida, cancelada); agenda del día; ingresos por servicio.
- **Reto:** Vista de semana con huecos libres calculados en PHP.

### 05 · Inventario de una tienda — Intermedio
Una tienda pequeña controla sus productos y sabe qué resurtir.

- **Tablas:** usuarios, categorias, productos, movimientos (entradas/salidas)
- **Debe:** CRUD de productos; registrar entradas y salidas que actualizan el stock (no permitir stock negativo); alerta de stock mínimo; valor del inventario.
- **Reto:** Usar una transacción (`begin_transaction` / `commit`) al registrar movimientos.

### 06 · Gimnasio: membresías y asistencias — Intermedio
Un gimnasio registra a sus socios, sus pagos y cada vez que asisten.

- **Tablas:** usuarios, socios, planes, pagos, asistencias
- **Debe:** CRUD de socios; registrar pago que extiende la vigencia; registrar asistencia (rechazar si la membresía venció); lista de próximos a vencer.
- **Reto:** Gráfica de asistencias por día de la semana con datos del `api.php`.

### 07 · Tablero de tareas por equipo (kanban) — Avanzado
Equipos pequeños organizan sus tareas en columnas Pendiente / En curso / Hecho.

- **Tablas:** usuarios, proyectos, miembros (N:M), tareas
- **Debe:** Crear proyectos e invitar miembros por correo; solo los miembros ven el proyecto; tareas con responsable, fecha y estado; mover tareas de columna con `fetch` (sin recargar).
- **Reto:** Comentarios por tarea y filtro "mis tareas" entre todos los proyectos.

### 08 · Mesa de ayuda (tickets) — Avanzado
Los usuarios reportan fallas y el personal de soporte las atiende.

- **Tablas:** usuarios (rol cliente/soporte), tickets, comentarios, categorias
- **Debe:** Dos roles: el cliente ve solo sus tickets; soporte ve todos, los asigna y cambia estado; hilo de comentarios por ticket; tablero de tickets abiertos por prioridad.
- **Reto:** Tiempo promedio de resolución por categoría.

### 09 · Tienda en línea con pedidos — Avanzado
Un negocio vende por internet: catálogo, carrito y pedidos (sin cobro real).

- **Tablas:** usuarios (rol cliente/admin), productos, pedidos, detalle_pedido
- **Debe:** Catálogo público con búsqueda; carrito en `$_SESSION`; confirmar pedido (guarda pedido + detalle con precio del momento, descuenta stock en una transacción); el admin cambia estados; el cliente ve su historial.
- **Reto:** Reporte de ventas por día y productos más vendidos.

### 10 · Bolsa de trabajo local — Avanzado
Negocios del municipio publican vacantes y estudiantes se postulan.

- **Tablas:** usuarios (rol empresa/candidato), vacantes, postulaciones
- **Debe:** La empresa publica y gestiona sus vacantes; el candidato busca (texto + filtros de modalidad y área) y se postula una sola vez por vacante; la empresa ve sus postulantes y cambia el estado.
- **Reto:** Subida de CV en PDF validando tipo y tamaño, guardado fuera de la carpeta pública.

### ¿Proyecto propio?
Puedes proponer uno (por ejemplo, para un negocio de tu familia). Envía en la Fase 0: nombre, problema, tablas y funciones mínimas, con el mismo formato que las tarjetas. Debe cumplir los requisitos mínimos y tener al menos el nivel Base.

---

## Reglas para trabajar con IA

| Sí, adelante | No |
|---|---|
| Pedirle ideas, historias de usuario, el modelo de datos, código, pruebas y textos | Pegar contraseñas, tu `conexion.php` o datos personales reales |
| Pedirle que te explique cada archivo "como a alguien que sabe PHP básico" | Entregar código que no puedas explicar línea por línea |
| Pedirle que revise tu código en busca de fallas de seguridad | Usar frameworks o generadores de apps completos |
| Corregir, rechazar y reescribir lo que te propone | Copiar el proyecto de otra persona (o el de la IA de otra persona) |

**Bitácora de IA** (se entrega en cada fase). Una fila por cada interacción importante:

| Fecha | Fase | Herramienta | Qué pedí (resumen) | Qué acepté, cambié o rechacé y por qué |
|---|---|---|---|---|
| 03-dic | F2 | Gemini | Modelo ER para préstamos de biblioteca | Acepté 4 tablas; rechacé autores aparte porque no la necesito |
| 05-dic | F4 | ChatGPT | Código de prestar libro | No validaba si el libro ya estaba prestado; le pedí corregirlo y lo probé |

---

## Kit de prompts

Empieza cada conversación nueva pegando este contexto. Actualízalo cuando cambie tu `db.sql`.

### Prompt 0 · Contexto (siempre primero)

```
CONTEXTO DE MI PROYECTO
Soy estudiante de 5.º semestre de Ingeniería en Informática. Estoy haciendo mi proyecto
de extraordinario de Desarrollo de Aplicaciones Web: [NOMBRE] — [EL PROBLEMA EN UNA FRASE].

Reglas técnicas obligatorias:
- PHP 8 sin frameworks ni Composer. MySQL con mysqli y SIEMPRE consultas preparadas.
- HTML, CSS y JavaScript puro (sin React, sin jQuery, sin Bootstrap).
- Contraseñas con password_hash / password_verify; session_regenerate_id al iniciar sesión.
- Toda salida con htmlspecialchars (PHP) o textContent (JS).
- Cada consulta de datos privados filtra por el usuario de la sesión (AND usuario_id = ?).
- La conexión vive en conexion.php (fuera de Git) y existe conexion.ejemplo.php.
- Lo pruebo con php -S localhost:8000 y lo publico en DomCloud.
- Explícame el código como a alguien que sabe PHP básico. No uses nada que no pueda defender.

Mi base de datos actual:
[PEGA AQUÍ TU db.sql]
```

### Prompt 1 · Análisis (Fase 1)

```
Actúa como analista de software. Para mi proyecto, escribe:
1) Una descripción del problema y de quiénes usan el sistema (máx. 120 palabras).
2) Entre 8 y 12 historias de usuario con el formato "Como [rol], quiero [acción] para [beneficio]",
   cada una con 2 criterios de aceptación verificables.
3) Qué queda FUERA del alcance (al menos 4 cosas).
Marca con ★ las historias que cubren los requisitos mínimos de la lista que te pego: [PEGA LA TABLA DE REQUISITOS].
```

### Prompt 2 · Modelo de datos (Fase 2)

```
Con estas historias de usuario [PÉGALAS], diseña la base de datos en MySQL:
- Tabla de entidades con sus campos, tipos, NULL/NOT NULL y por qué.
- Relaciones (1:N, N:M) con sus llaves foráneas y qué pasa al borrar (CASCADE o RESTRICT) y por qué.
- El script db.sql completo (CREATE TABLE IF NOT EXISTS, utf8mb4, datos de catálogo iniciales).
No agregues tablas que mis historias no necesiten.
```

### Prompt 3 · Construir una historia (Fase 4, repítelo)

```
Implementa SOLO esta historia de usuario: [PÉGALA].
Archivos que puedes crear o modificar: [LISTA]. No toques otros.
Antes del código, dime en 3 líneas qué vas a hacer. Después del código, dame 3 pruebas
manuales para comprobar que funciona y 1 para comprobar que otro usuario NO puede usarlo.
```

### Prompt 4 · Revisión de seguridad (Fases 4 y 5)

```
Revisa este archivo como auditor de seguridad [PÉGALO]. Busca: consultas sin preparar,
salida sin escapar (XSS), datos de otro usuario accesibles cambiando un id en la URL,
borrados por GET y validaciones que solo están en el navegador.
Para cada hallazgo dime línea, riesgo y corrección. Si no hay problemas, dilo.
```

### Prompt 5 · Plan de pruebas (Fase 5)

```
Con mis historias de usuario [PÉGALAS], escribe un plan de pruebas en tabla:
#, historia, pasos, resultado esperado. Incluye pruebas de: datos válidos, datos inválidos,
aislamiento entre dos cuentas, XSS (<script>), comillas en textos (O'Brien), sesión cerrada
y la API sin sesión (debe responder 401).
```

### Prompt 6 · Depurar (cuando algo truene)

```
Error: [PEGA EL MENSAJE EXACTO]
Archivo y línea: [...]. Qué estaba haciendo: [...].
Explícame la causa ANTES de darme la corrección, y corrige solo lo necesario.
```

### Prompt 7 · Ensayo de defensa (Fase 6)

```
Pregúntame como si fueras mi sinodal: hazme 10 preguntas sobre MI código [PEGA 2 o 3 ARCHIVOS],
una por una, esperando mi respuesta antes de la siguiente. Al final dime qué temas debo repasar.
```

---

## Las fases del proyecto

Cada fase termina con una entrega parcial en Moodle (el docente te devuelve comentarios) y un commit con el nombre de la fase. Las fechas exactas las publica el docente al abrir la actividad.

| Fase | Qué produces | Entrega | Cuándo |
|---|---|---|---|
| 0 · Elección | Proyecto elegido + nombre + marca | E0 (en el foro) | Día 1–2 |
| 1 · Análisis | Problema, usuarios, historias de usuario, alcance | E1 | Semana 1 |
| 2 · Diseño | Modelo ER, `db.sql`, mapa de pantallas, guía de estilo | E1 | Semana 1 |
| 3 · Preparación | Repo, estructura, conexión, primer deploy "hola mundo" | E2 | Semana 2 |
| 4 · Construcción | 3 iteraciones: CRUD → usuarios → búsqueda + API + resumen | E3 (iter. 1–2) | Semana 2 |
| 5 · Pruebas | Plan de pruebas ejecutado + correcciones | E4 (iter. 3 + pruebas) | Semana 2 |
| 6 · Lanzamiento y defensa | Versión final publicada, README, video, defensa oral | E5 + defensa | Semana 2 |

### Fase 0 · Elegir y hacerlo tuyo (Día 1–2)
- Lee el catálogo completo y elige pensando en tu tiempo real: un proyecto Base terminado vale más que uno Avanzado a medias.
- Publica en el foro: número y nombre del proyecto, el nombre de tu negocio o institución ficticia y en una frase a quién le sirve.
- Crea tu identidad: 1 color de acento, 2 tipografías y un logotipo de texto (como en P2).

### Fase 1 · Análisis: qué se va a construir (Semana 1)
- Con el Prompt 1, genera la descripción, las historias de usuario y el alcance. Edítalos: quítale lo que no harás y agrega lo que falte.
- Verifica que cada requisito mínimo esté cubierto por al menos una historia (márcalas con ★).
- Guarda todo en tu expediente (documento de Google o Word) en la sección "1. Análisis".

### Fase 2 · Diseño: cómo se va a construir (Semana 1)
- Con el Prompt 2, genera el modelo de datos. Dibújalo como diagrama ER (draw.io, papel con foto o el que te genere la IA en Mermaid) y verifica cada relación.
- Ejecuta tu `db.sql` en tu MySQL local. Si falla, ya tienes tu primera entrada de bitácora.
- Haz el mapa de pantallas: una lista o boceto de cada página (`login.php`, `index.php`, `registrar.php`…), qué muestra y a dónde lleva cada botón.
- Escribe tu guía de estilo: colores con su código, tipografías, cómo se ven botones, tarjetas y mensajes.
- Entrega E1: expediente con análisis + diseño + bitácora de IA. Espera los comentarios del docente antes de programar en serio.

### Fase 3 · Preparación: el esqueleto publicado (Semana 1)
- Crea el repo en GitHub y la estructura de carpetas: `css/`, `js/`, `partes/`, `db.sql`, `conexion.ejemplo.php`, `.gitignore` (con `conexion.php` adentro antes del primer commit).
- Crea la base de datos en DomCloud y publica un `index.php` que se conecte y muestre "Conexión correcta" + el número de tablas.
- Aplica tu guía de estilo en `css/estilos.css` con la cabecera, navegación y pie.
- Entrega E2: URL de DomCloud + enlace al repo. Commit: `F3: estructura y primer despliegue`.

### Fase 4 · Construcción por iteraciones (Semana 2–3)
Construye por historias de usuario, una a la vez, con el Prompt 3. Al terminar cada una: pruébala, haz commit y publícala. Nunca pidas "hazme todo el sistema".

| Iteración | Contenido | Termina cuando… |
|---|---|---|
| 1 · CRUD | Alta, lista, edición y borrado de la entidad principal y sus catálogos | Puedes administrar todos los registros sin tocar phpMyAdmin ni Workbench |
| 2 · Usuarios | Registro, login, guardia, cerrar sesión, `usuario_id` en las tablas y en cada consulta (y roles si tu proyecto los tiene) | Dos cuentas no se ven entre sí ni cambiando el `?id=` de la URL |
| 3 · Datos inteligentes | Búsqueda + filtro, `api.php` + página con `fetch`, vista de resumen, reglas propias de tu proyecto (empalmes, stock, vigencias…) | Todos los requisitos mínimos y las historias ★ funcionan |

Después de cada iteración, pasa tus archivos nuevos por el Prompt 4 (revisión de seguridad) y corrige.

Un commit por historia con mensaje claro: `F4: registrar préstamo valida libro disponible`.

Entrega E3 al terminar la iteración 2: URL + repo + bitácora actualizada.

### Fase 5 · Pruebas: demostrar que funciona (Semana 3)
- Con el Prompt 5, genera tu plan de pruebas (mínimo 15). Ejecútalo en DomCloud, no solo en local.
- Anota el resultado real de cada prueba (✓ / ✗). Por cada ✗: corrige, vuelve a probar y deja la evidencia (captura o commit).
- Pide a un compañero o familiar que use tu sistema 10 minutos sin ayuda. Anota 3 cosas que no entendió y mejora al menos una.
- Entrega E4: iteración 3 terminada + tabla de pruebas ejecutada + mejoras.

### Fase 6 · Lanzamiento y defensa
- Versión final publicada, `README.md`, video y defensa oral de 15 minutos.
