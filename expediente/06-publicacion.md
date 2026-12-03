# Publicación: GitHub + DomCloud

## 1. Preparar el repositorio local

Abre una terminal en la carpeta del proyecto y comprueba que `conexion.php` está ignorado:

```bash
git init
git add .
git status
```

`conexion.php` **no** debe aparecer en la lista. Si aparece, revisa `.gitignore` antes de continuar.

```bash
git commit -m "F3: estructura y primer despliegue"
git branch -M main
git remote add origin https://github.com/TU-USUARIO/ferreteria-el-roble.git
git push -u origin main
```

Comprobación extra (no debe mostrar nada):

```bash
git log --all -- conexion.php
```

## 2. Crear el sitio en DomCloud

1. Entra a <https://domcloud.io> y crea un sitio nuevo (PHP 8 + MySQL).
2. Anota los datos de MySQL: host, nombre de la base, usuario y contraseña.
3. En el panel, abre **phpMyAdmin** e importa `db.sql` en la base del sitio.
4. Conecta el sitio al repositorio de GitHub o sube los archivos por SFTP/Git.
5. Crea `conexion.php` en el servidor con los datos reales (nunca lo subas al repo):

   ```php
   define('DB_HOST', 'localhost');
   define('DB_PUERTO', 3306);
   define('DB_USUARIO', 'usuario_de_domcloud');
   define('DB_PASSWORD', 'contraseña_de_domcloud');
   define('DB_NOMBRE', 'nombre_de_la_base');
   ```

6. Activa HTTPS y abre la URL del sitio. Debe cargar `login.php`.

## 3. Verificar en producción

- [ ] La página carga con HTTPS y los estilos se ven bien.
- [ ] El registro crea la cuenta y el login entra.
- [ ] El panel muestra los totales (si importaste los datos demo, hay 14 productos).
- [ ] Crear, editar y borrar un producto funciona.
- [ ] Una salida mayor al stock se rechaza.
- [ ] La búsqueda y los filtros responden.
- [ ] `api.php?accion=productos` sin sesión devuelve 401.
- [ ] El explorador actualiza sin recargar.
- [ ] El resumen coincide con los datos.

## 4. Entregas y commits sugeridos

| Fase | Commit |
| --- | --- |
| F3 | `F3: estructura y primer despliegue` |
| F4 iter. 1 | `F4: CRUD de productos y categorías` |
| F4 iter. 2 | `F4: registro, login y aislamiento por usuario` |
| F4 iter. 3 | `F4: búsqueda, API JSON y resumen` |
| F5 | `F5: plan de pruebas ejecutado y correcciones` |
| F6 | `F6: README, versión final y defensa` |

## 5. Qué entregar en Moodle

- URL pública de DomCloud.
- Enlace al repositorio de GitHub.
- Expediente actualizado (análisis, diseño, bitácora de IA y pruebas).
- Video o fecha de defensa oral.

> **Aviso:** si el docente pide reiniciar la base, `db.sql` crea todo desde cero. Las
> sentencias `DROP TABLE` están comentadas para evitar borrar datos por accidente.
