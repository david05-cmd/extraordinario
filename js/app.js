/**
 * app.js
 * ------
 * JavaScript puro (sin librerías):
 *  1. menú móvil,
 *  2. confirmación antes de borrar,
 *  3. explorador que consume api.php con fetch.
 */

(function () {
    'use strict';

    /* ---------------------------------------------------------------
     * 1. Menú de navegación en celular
     * --------------------------------------------------------------- */
    const botonMenu = document.querySelector('[data-menu-boton]');
    const nav = document.getElementById('nav-principal');

    if (botonMenu && nav) {
        botonMenu.addEventListener('click', function () {
            const abierto = nav.classList.toggle('nav--abierto');
            botonMenu.setAttribute('aria-expanded', abierto ? 'true' : 'false');
        });
    }

    /* ---------------------------------------------------------------
     * 2. Confirmación para formularios de borrado
     * --------------------------------------------------------------- */
    document.querySelectorAll('form[data-confirmar]').forEach(function (formulario) {
        formulario.addEventListener('submit', function (evento) {
            const mensaje = formulario.getAttribute('data-confirmar') || '¿Seguro que quieres borrar este registro?';
            if (!window.confirm(mensaje)) {
                evento.preventDefault();
            }
        });
    });

    /* ---------------------------------------------------------------
     * 3. Explorador con fetch
     * --------------------------------------------------------------- */
    const formulario = document.getElementById('form-ajax');
    if (!formulario) {
        return;
    }

    const campoTexto = document.getElementById('q-ajax');
    const campoCategoria = document.getElementById('categoria-ajax');
    const campoEstado = document.getElementById('estado-ajax');
    const botonLimpiar = document.getElementById('limpiar-ajax');
    const cuerpo = document.getElementById('cuerpo-ajax');
    const contenedorTabla = document.getElementById('contenedor-tabla-ajax');
    const cajaVacia = document.getElementById('vacio-ajax');
    const tituloVacio = cajaVacia.querySelector('[data-vacio-titulo]');
    const textoVacio = cajaVacia.querySelector('[data-vacio-texto]');
    const estadoTexto = document.getElementById('estado-ajax');

    const formatoMoneda = new Intl.NumberFormat('es-MX', {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2
    });

    let temporizador = null;
    let controlador = null;

    function cargarResumen() {
        fetch('api.php?accion=resumen', { headers: { Accept: 'application/json' } })
            .then(function (respuesta) {
                if (respuesta.status === 401) {
                    window.location.href = 'login.php';
                    return null;
                }
                return respuesta.json();
            })
            .then(function (datos) {
                if (!datos || !datos.ok) {
                    return;
                }
                document.querySelectorAll('[data-resumen]').forEach(function (nodo) {
                    const clave = nodo.getAttribute('data-resumen');
                    const valor = datos.totales[clave];
                    nodo.textContent = clave === 'valor'
                        ? formatoMoneda.format(valor)
                        : new Intl.NumberFormat('es-MX').format(valor);
                });
            })
            .catch(function () {
                /* El resumen es informativo; si falla, no rompemos la búsqueda. */
            });
    }

    function crearCelda(contenido, clase) {
        const celda = document.createElement('td');
        if (clase) {
            celda.className = clase;
        }
        if (contenido instanceof Node) {
            celda.appendChild(contenido);
        } else {
            celda.textContent = contenido;
        }
        return celda;
    }

    function insigniaStock(producto) {
        const span = document.createElement('span');
        if (producto.estado === 'agotado') {
            span.className = 'insignia insignia--peligro';
        } else if (producto.estado === 'bajo') {
            span.className = 'insignia insignia--alerta';
        } else {
            span.className = 'insignia insignia--exito';
        }
        span.textContent = String(producto.stock);
        return span;
    }

    function pintarTabla(productos) {
        cuerpo.textContent = '';

        if (productos.length === 0) {
            contenedorTabla.hidden = true;
            cajaVacia.hidden = false;
            return;
        }

        contenedorTabla.hidden = false;
        cajaVacia.hidden = true;

        productos.forEach(function (producto) {
            const fila = document.createElement('tr');

            const celdaProducto = document.createElement('td');
            const enlace = document.createElement('a');
            enlace.className = 'tabla__principal';
            enlace.href = 'producto_form.php?id=' + encodeURIComponent(producto.id);
            enlace.textContent = producto.nombre;
            celdaProducto.appendChild(enlace);
            if (producto.sku) {
                const sku = document.createElement('span');
                sku.className = 'texto-suave texto-chico';
                sku.textContent = 'SKU ' + producto.sku;
                celdaProducto.appendChild(sku);
            }
            fila.appendChild(celdaProducto);

            fila.appendChild(crearCelda(producto.categoria));
            fila.appendChild(crearCelda(formatoMoneda.format(producto.precio), 'num'));
            fila.appendChild(crearCelda(insigniaStock(producto), 'num'));
            fila.appendChild(crearCelda(String(producto.stock_minimo), 'num'));

            cuerpo.appendChild(fila);
        });
    }

    function buscar() {
        const parametros = new URLSearchParams({
            accion: 'productos',
            q: campoTexto.value.trim(),
            categoria: campoCategoria.value,
            estado: campoEstado.value
        });

        if (controlador) {
            controlador.abort();
        }
        controlador = new AbortController();
        estadoTexto.textContent = 'Buscando…';

        fetch('api.php?' + parametros.toString(), {
            headers: { Accept: 'application/json' },
            signal: controlador.signal
        })
            .then(function (respuesta) {
                if (respuesta.status === 401) {
                    window.location.href = 'login.php';
                    return null;
                }
                if (!respuesta.ok) {
                    throw new Error('Respuesta ' + respuesta.status);
                }
                return respuesta.json();
            })
            .then(function (datos) {
                if (!datos || !datos.ok) {
                    return;
                }

                pintarTabla(datos.items);

                if (datos.meta.totalProductos === 0) {
                    tituloVacio.textContent = 'Tu inventario está vacío';
                    textoVacio.textContent = 'Da de alta tu primer producto para verlo aquí.';
                } else {
                    tituloVacio.textContent = 'Sin resultados';
                    textoVacio.textContent = 'No hay productos que coincidan con la búsqueda o los filtros.';
                }

                if (datos.meta.total === 0) {
                    estadoTexto.textContent = 'Mostrando 0 de ' + datos.meta.totalProductos + ' productos.';
                } else {
                    estadoTexto.textContent = 'Mostrando ' + datos.meta.total +
                        ' de ' + datos.meta.totalProductos + ' productos.';
                }
            })
            .catch(function (error) {
                if (error.name === 'AbortError') {
                    return;
                }
                contenedorTabla.hidden = true;
                cajaVacia.hidden = false;
                tituloVacio.textContent = 'No se pudo cargar';
                textoVacio.textContent = 'Revisa tu conexión e inténtalo de nuevo.';
                estadoTexto.textContent = 'Error al consultar la API.';
            });
    }

    campoTexto.addEventListener('input', function () {
        clearTimeout(temporizador);
        temporizador = setTimeout(buscar, 300);
    });
    campoCategoria.addEventListener('change', buscar);
    campoEstado.addEventListener('change', buscar);
    formulario.addEventListener('submit', function (evento) {
        evento.preventDefault();
        buscar();
    });
    botonLimpiar.addEventListener('click', function () {
        campoTexto.value = '';
        campoCategoria.value = '0';
        campoEstado.value = '';
        buscar();
        campoTexto.focus();
    });

    cargarResumen();
    buscar();
})();
