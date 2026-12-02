/**
 * Archivo: js/validaciones.js
 * Propósito: Validaciones inmediatas en el navegador y confirmaciones de usuario.
 * Nota: Todas estas reglas se refuerzan también en el servidor con PHP.
 */

document.addEventListener('DOMContentLoaded', () => {
    /**
     * Marca visualmente un campo de formulario como válido o inválido (clases de Bootstrap).
     */
    function marcarCampo(campo, esValido) {
        campo.classList.remove('is-valid', 'is-invalid');
        campo.classList.add(esValido ? 'is-valid' : 'is-invalid');
        return esValido;
    }

    // ------------------------------------------------------------------------
    // 1. Validación de Inicio de Sesión
    // ------------------------------------------------------------------------
    const formLogin = document.getElementById('formLogin');
    if (formLogin) {
        formLogin.addEventListener('submit', (e) => {
            const correo = document.getElementById('correo');
            const clave  = document.getElementById('clave');

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            const okCorreo = marcarCampo(correo, emailRegex.test(correo.value.trim()));
            const okClave  = marcarCampo(clave, clave.value.trim() !== '');

            if (!okCorreo || !okClave) {
                e.preventDefault();
            }
        });
    }

    // ------------------------------------------------------------------------
    // 2. Validación de Formulario de Producto
    // ------------------------------------------------------------------------
    const formProducto = document.getElementById('formProducto');
    if (formProducto) {
        formProducto.addEventListener('submit', (e) => {
            const codigo       = document.getElementById('codigo');
            const nombre       = document.getElementById('nombre');
            const categoria    = document.getElementById('id_categoria');
            const precio       = document.getElementById('precio');
            const stockActual  = document.getElementById('stock_actual');
            const stockMinimo  = document.getElementById('stock_minimo');

            const okCodigo    = marcarCampo(codigo, codigo.value.trim() !== '');
            const okNombre    = marcarCampo(nombre, nombre.value.trim() !== '');
            const okCategoria = marcarCampo(categoria, categoria.value !== '');
            const okPrecio    = marcarCampo(precio, precio.value !== '' && parseFloat(precio.value) >= 0);
            const okStockAct  = marcarCampo(stockActual, stockActual.value !== '' && Number.isInteger(Number(stockActual.value)) && Number(stockActual.value) >= 0);
            const okStockMin  = marcarCampo(stockMinimo, stockMinimo.value !== '' && Number.isInteger(Number(stockMinimo.value)) && Number(stockMinimo.value) >= 0);

            if (!(okCodigo && okNombre && okCategoria && okPrecio && okStockAct && okStockMin)) {
                e.preventDefault();
            }
        });
    }

    // ------------------------------------------------------------------------
    // 3. Validación de Formulario de Categoría
    // ------------------------------------------------------------------------
    const formCategoria = document.getElementById('formCategoria');
    if (formCategoria) {
        formCategoria.addEventListener('submit', (e) => {
            const nombre = document.getElementById('cat_nombre');
            if (!marcarCampo(nombre, nombre.value.trim() !== '')) {
                e.preventDefault();
            }
        });
    }

    // ------------------------------------------------------------------------
    // 4. Validación de Movimientos (incluye verificación de stock en salidas)
    // ------------------------------------------------------------------------
    const formMovimiento = document.getElementById('formMovimiento');
    if (formMovimiento) {
        const selectProducto = document.getElementById('mov_producto');
        const selectTipo     = document.getElementById('mov_tipo');
        const inputCantidad  = document.getElementById('mov_cantidad');
        const infoStock      = document.getElementById('infoStockDisponible');
        const errorCantidad  = document.getElementById('errorCantidad');

        // Mostrar stock disponible dinámicamente al seleccionar producto
        function actualizarInfoStock() {
            const opcion = selectProducto.options[selectProducto.selectedIndex];
            const stock  = opcion ? opcion.getAttribute('data-stock') : '';

            if (stock !== '' && stock !== null) {
                infoStock.textContent = `Stock actual disponible: ${stock} unidad(es)`;
                infoStock.classList.remove('d-none');
            } else {
                infoStock.classList.add('d-none');
            }
        }

        selectProducto.addEventListener('change', actualizarInfoStock);
        actualizarInfoStock();

        formMovimiento.addEventListener('submit', (e) => {
            const opcion      = selectProducto.options[selectProducto.selectedIndex];
            const stockActual = parseInt(opcion?.getAttribute('data-stock'), 10);
            const cantidad    = Number(inputCantidad.value);
            const tipo        = selectTipo.value;

            const okProducto = marcarCampo(selectProducto, selectProducto.value !== '');
            let okCantidad   = Number.isInteger(cantidad) && cantidad > 0;

            if (!okCantidad) {
                errorCantidad.textContent = 'La cantidad debe ser un entero mayor a 0.';
            } else if (tipo === 'salida' && okProducto && cantidad > stockActual) {
                okCantidad = false;
                errorCantidad.textContent = `Stock insuficiente. Máximo disponible para salida: ${stockActual}.`;
            }

            marcarCampo(inputCantidad, okCantidad);

            if (!okProducto || !okCantidad) {
                e.preventDefault();
            }
        });
    }

    // ------------------------------------------------------------------------
    // 5. Diálogo de confirmación para desactivar / reactivar registros
    // ------------------------------------------------------------------------
    document.querySelectorAll('.form-confirmar').forEach((form) => {
        form.addEventListener('submit', (e) => {
            const mensaje = form.getAttribute('data-mensaje') || '¿Confirmas esta acción?';
            if (!confirm(mensaje)) {
                e.preventDefault();
            }
        });
    });
});