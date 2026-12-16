// js/app.js - Gestión del carrito del cliente

let carrito = [];

function agregarAlCarrito(id, nombre, precio, maxStock) {
    const limite = parseInt(maxStock, 10) || 0;
    if (limite <= 0) {
        return;
    }

    const itemExistente = carrito.find(item => item.id === id);

    if (itemExistente) {
        if (itemExistente.cantidad < itemExistente.maxStock) {
            itemExistente.cantidad++;
        } else {
            alert("Has alcanzado el límite de existencias disponibles para este producto.");
            return;
        }
    } else {
        carrito.push({
            id: id,
            nombre: nombre,
            precio: parseFloat(precio),
            cantidad: 1,
            maxStock: limite
        });
    }

    actualizarVistaCarrito();

    const offcanvasEl = document.getElementById('offcanvasCart');
    if (offcanvasEl && typeof bootstrap !== 'undefined') {
        bootstrap.Offcanvas.getOrCreateInstance(offcanvasEl).show();
    }
}

function eliminarDelCarrito(id) {
    carrito = carrito.filter(item => item.id !== id);
    actualizarVistaCarrito();
}

function actualizarVistaCarrito() {
    const contenedor = document.getElementById('items-carrito');
    const badgeContador = document.getElementById('cart-count');
    const totalElemento = document.getElementById('cart-total');
    const inputHidden = document.getElementById('datos_carrito');
    const btnConfirmar = document.getElementById('btn-confirmar-pedido');

    let total = 0;
    let itemsTotales = 0;

    if (contenedor) {
        contenedor.innerHTML = '';
    }

    if (carrito.length === 0) {
        if (contenedor) {
            contenedor.innerHTML = '<p class="text-secondary text-center my-4">Tu pedido está vacío.</p>';
        }
        if (btnConfirmar) {
            btnConfirmar.disabled = true;
        }
    } else {
        if (btnConfirmar) {
            btnConfirmar.disabled = false;
        }
        carrito.forEach(item => {
            const subtotal = item.precio * item.cantidad;
            total += subtotal;
            itemsTotales += item.cantidad;

            if (contenedor) {
                contenedor.innerHTML += `
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom border-dark pb-2">
                        <div>
                            <h6 class="mb-0 text-white">${item.nombre}</h6>
                            <small class="text-secondary">$${item.precio.toLocaleString('es-AR')} x ${item.cantidad} u.</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <span class="text-danger fw-bold">$${subtotal.toLocaleString('es-AR')}</span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" onclick="eliminarDelCarrito(${item.id})">&times;</button>
                        </div>
                    </div>
                `;
            }
        });
    }

    if (badgeContador) {
        badgeContador.textContent = itemsTotales;
    }
    if (totalElemento) {
        totalElemento.textContent = `$${total.toLocaleString('es-AR')}`;
    }
    if (inputHidden) {
        inputHidden.value = JSON.stringify(carrito);
    }
}

// Filtrado interactivo por categoría en el catálogo
function filtrarCategoria(catId, btnElement) {
    // 1. Alternar estilo visual de los botones
    const botones = document.querySelectorAll('.btn-filter');
    botones.forEach(btn => {
        btn.classList.remove('btn-danger');
        btn.classList.add('btn-outline-secondary');
    });
    if (btnElement) {
        btnElement.classList.remove('btn-outline-secondary');
        btnElement.classList.add('btn-danger');
    }

    // 2. Mostrar u ocultar las tarjetas según el id_categoria
    const items = document.querySelectorAll('.producto-item');
    items.forEach(item => {
        const itemCat = item.getAttribute('data-categoria');
        if (catId === 'todas' || itemCat === String(catId)) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });
}