<?php
require_once 'config/conexion.php';

$queryCat = $pdo->query("SELECT * FROM categoria ORDER BY nombre ASC");
$categorias = $queryCat->fetchAll();

$sql = "SELECT p.*, c.nombre AS categoria_nombre 
        FROM producto p 
        LEFT JOIN categoria c ON p.id_categoria = c.id_categoria
        ORDER BY p.id_producto DESC";
$queryProd = $pdo->query($sql);
$productos = $queryProd->fetchAll();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POWERFIT LR — Catálogo Oficial</title>
    <link rel="icon" type="image/jpeg" href="img/logopfjpeg.jpeg">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="css/style.css?v=3">
</head>
<body>

    <!-- Botón WhatsApp flotante -->
    <a href="https://wa.me/5493804324283?text=Hola%20POWERFIT!%20Quiero%20hacer%20una%20consulta"
       class="whatsapp-float"
       target="_blank"
       rel="noopener noreferrer"
       aria-label="Consultar por WhatsApp">
        <i class="bi bi-whatsapp"></i>
    </a>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark navbar-powerfit sticky-top">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 logo-power" href="#inicio">
                <img src="img/logopfjpeg.jpeg" alt="POWERFIT" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover;" class="border border-danger">
                <span>POWER<span>FIT</span> <small class="text-secondary fs-6">LR</small></span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="menuNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-center gap-2">
                    <li class="nav-item"><a class="nav-link active" href="#inicio">Inicio</a></li>
                    <li class="nav-item"><a class="nav-link" href="#catalogo">Catálogo</a></li>
                    <li class="nav-item"><a class="nav-link" href="#sucursales">Sucursales</a></li>

                    <li class="nav-item ms-lg-2">
                        <button class="btn btn-outline-light btn-sm d-flex align-items-center gap-2" data-bs-toggle="offcanvas" data-bs-target="#offcanvasCart">
                            <i class="bi bi-cart3"></i> Mi Pedido
                            <span class="badge bg-danger" id="cart-count">0</span>
                        </button>
                    </li>

                    <li class="nav-item">
                        <a href="mis_pedidos.php" class="btn btn-warning btn-sm text-dark fw-bold px-3">Seguir Pedido</a>
                    </li>

                    <li class="nav-item">
                        <a href="registro.php" class="btn btn-outline-light btn-sm px-3">Registrarme</a>
                    </li>

                    <li class="nav-item ms-lg-1">
                        <a href="login.php" class="btn btn-outline-danger btn-sm px-3">Admin</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Alerta de Pedido Exitoso -->
    <?php if (isset($_GET['pedido']) && $_GET['pedido'] === 'exito'): ?>
        <div class="alert alert-success alert-dismissible fade show rounded-0 mb-0 text-center fw-bold" role="alert">
            ¡Pedido N° <?= htmlspecialchars($_GET['nro'] ?? '') ?> registrado correctamente!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Banner Principal -->
    <header id="inicio" class="hero-powerfit text-center d-flex align-items-center py-5">
        <div class="container">
            <img src="img/logopfjpeg.jpeg" alt="POWERFIT" style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover;" class="mb-3 border border-danger shadow">
            <div class="mb-3">
                <span class="badge bg-dark border border-secondary text-light px-3 py-2 rounded-pill">
                    📍 ZONA SUR / ZONA OESTE · LA RIOJA CAPITAL
                </span>
            </div>
            <h1 class="fw-bold mb-2">POWERFIT NUTRITION</h1>
            <p class="fs-5 text-danger fw-bold text-uppercase mb-3">09:00 A 13:00 HS Y 18:00 A 22:00 HS</p>
            <p class="text-light opacity-75 col-lg-6 mx-auto mb-4 small">
                Suplementación deportiva, indumentaria fitness y accesorios. Envíos y delivery en todo el radio urbano.
            </p>
            <a href="#catalogo" class="btn btn-powerfit px-4 py-2">EXPLORAR CATÁLOGO</a>
        </div>
    </header>

    <!-- Catálogo de Productos con Filtros Dinámicos -->
    <main id="catalogo" class="container py-5">
        <div class="text-center mb-4">
            <h2 class="display-5 fw-bold mb-1">CATÁLOGO DE DISPONIBILIDAD</h2>
            <div class="text-light opacity-75 small">CONSULTÁ EN TIEMPO REAL EL STOCK DE NUESTROS LOCALES</div>
        </div>

        <!-- Buscador rápido -->
        <div class="row justify-content-center mb-3">
            <div class="col-12 col-md-6 col-lg-4">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-dark text-secondary border-secondary">
                        <i class="bi bi-search"></i>
                    </span>
                    <input type="text" id="buscador-productos" class="form-control bg-dark text-white border-secondary" placeholder="Buscar proteína, creatina, shaker...">
                </div>
            </div>
        </div>

        <!-- Botones de Filtrado por Categoría -->
        <div class="d-flex justify-content-center flex-wrap gap-2 mb-5 filtros-categorias">
            <button class="btn btn-danger btn-sm px-3 btn-filter fw-bold" onclick="filtrarCategoria('todas', this)">
                TODOS
            </button>
            <?php foreach ($categorias as $cat): ?>
                <button class="btn btn-outline-secondary btn-sm px-3 btn-filter fw-bold" onclick="filtrarCategoria('<?= (int)$cat['id_categoria'] ?>', this)">
                    <?= strtoupper(htmlspecialchars($cat['nombre'])) ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Grilla de Productos -->
        <div class="row g-4 productos-grid" id="contenedor-productos">
            <?php foreach ($productos as $prod): ?>
                <?php
                    $stock = (int)$prod['stock'];
                    $nombreSeguro = htmlspecialchars($prod['nombre'], ENT_QUOTES, 'UTF-8');
                    $descSegura = htmlspecialchars($prod['descripcion'] ?? '', ENT_QUOTES, 'UTF-8');
                    $catNombre = htmlspecialchars($prod['categoria_nombre'] ?? 'POWERFIT', ENT_QUOTES, 'UTF-8');
                    $nombreJs = htmlspecialchars(json_encode($prod['nombre'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                    $textoWpp = urlencode("Hola POWERFIT! Quería consultar por: " . $prod['nombre']);
                ?>
                <div class="col-12 col-md-6 col-lg-3 producto-item"
                     data-categoria="<?= (int)$prod['id_categoria'] ?>"
                     data-nombre="<?= strtolower($nombreSeguro . ' ' . $descSegura . ' ' . $catNombre) ?>">
                    <div class="card h-100 card-product text-white">
                        <div class="card-img-container d-flex align-items-center justify-content-center p-3" style="height: 220px; background-color: #111;">
                            <?php if (!empty($prod['imagen']) && file_exists('img/' . $prod['imagen'])): ?>
                                <img src="img/<?= htmlspecialchars($prod['imagen']) ?>" alt="<?= $nombreSeguro ?>" style="max-height: 100%; max-width: 100%; object-fit: contain;">
                            <?php else: ?>
                                <span class="text-secondary small fw-bold"><?= strtoupper($nombreSeguro) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="card-body d-flex flex-column">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <span class="badge bg-danger" style="font-size: 0.7rem;">
                                    <?= $catNombre ?>
                                </span>
                                <?php if ($stock > 0 && $stock <= 3): ?>
                                    <span class="badge bg-warning text-dark" style="font-size: 0.7rem;">¡ÚLTIMAS!</span>
                                <?php endif; ?>
                            </div>
                            <h5 class="card-title impact-title fs-4 mb-1"><?= $nombreSeguro ?></h5>
                            <p class="card-text text-light opacity-75 small flex-grow-1">
                                <?= $descSegura ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center my-3">
                                <span class="price-tag">$<?= number_format((float)$prod['precio'], 0, ',', '.') ?></span>
                                <?php if ($stock > 0): ?>
                                    <span class="badge bg-success">STOCK: <?= $stock ?> u.</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">SIN STOCK</span>
                                <?php endif; ?>
                            </div>
                            <?php if ($stock > 0): ?>
                                <button class="btn btn-powerfit w-100"
                                        onclick="agregarAlCarrito(<?= (int)$prod['id_producto'] ?>, <?= $nombreJs ?>, <?= (float)$prod['precio'] ?>, <?= $stock ?>)">
                                    AGREGAR AL PEDIDO
                                </button>
                            <?php else: ?>
                                <a href="https://wa.me/5493804324283?text=<?= $textoWpp ?>"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn btn-outline-success w-100 btn-sm">
                                    <i class="bi bi-whatsapp"></i> CONSULTAR INGRESO
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <!-- Sección Visual de Sucursales -->
    <section id="sucursales" class="container py-5 border-top border-dark">
        <div class="text-center mb-4">
            <h2 class="display-6 fw-bold mb-1">NUESTRAS SUCURSALES</h2>
            <p class="text-light opacity-75 small mb-0">Elegí el local más cercano para retirar tu pedido en La Rioja Capital</p>
        </div>

        <div class="row g-4 justify-content-center">
            <!-- Sucursal Zona Sur -->
            <div class="col-12 col-md-6 col-lg-5">
                <div class="card h-100 bg-dark text-white border border-secondary shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="card-title fw-bold text-danger mb-0">📍 Power fit LR. Zona sur</h5>
                            <span class="badge bg-secondary">Zona Sur</span>
                        </div>
                        <p class="card-text text-light mb-1">Flor del Aire 19, F5300 La Rioja</p>
                        <p class="card-text text-light opacity-75 small mb-3">
                            <i class="bi bi-clock"></i> Lun a Sáb: 09:00 a 14:00 hs y 18:00 a 22:00 hs
                        </p>
                        <div class="mt-auto d-flex gap-2">
                            <a href="https://maps.app.goo.gl/5jbqc9SKq7HCjQTYA"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-outline-warning btn-sm flex-grow-1">
                                <i class="bi bi-geo-alt"></i> Ver en Google Maps
                            </a>
                            <a href="https://wa.me/5493804324283?text=Hola%20POWERFIT!%20Consulta%20por%20sucursal%20Zona%20Sur"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-outline-success btn-sm">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Sucursal Zona Oeste -->
            <div class="col-12 col-md-6 col-lg-5">
                <div class="card h-100 bg-dark text-white border border-secondary shadow-sm">
                    <div class="card-body d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h5 class="card-title fw-bold text-danger mb-0">📍 Power Fit LR</h5>
                            <span class="badge bg-secondary">Zona Oeste</span>
                        </div>
                        <p class="card-text text-light mb-1">8 de Diciembre y C. Barcelona, F5300 La Rioja</p>
                        <p class="card-text text-light opacity-75 small mb-3">
                            <i class="bi bi-clock"></i> Lun a Sáb: 09:00 a 13:00 hs y 18:00 a 22:00 hs
                        </p>
                        <div class="mt-auto d-flex gap-2">
                            <a href="https://maps.app.goo.gl/FRnYAkXjeMEEaKSo9"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-outline-warning btn-sm flex-grow-1">
                                <i class="bi bi-geo-alt"></i> Ver en Google Maps
                            </a>
                            <a href="https://wa.me/5493804324283?text=Hola%20POWERFIT!%20Consulta%20por%20sucursal%20Zona%20Oeste"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="btn btn-outline-success btn-sm">
                                <i class="bi bi-whatsapp"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Panel Lateral: Mi Pedido (Offcanvas Bootstrap) -->
    <div class="offcanvas offcanvas-end bg-dark text-white border-start border-secondary" tabindex="-1" id="offcanvasCart">
        <div class="offcanvas-header border-bottom border-secondary">
            <h5 class="offcanvas-title impact-title fs-3">DETALLE DEL PEDIDO</h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column">

            <!-- Listado dinámico de ítems -->
            <div id="items-carrito" class="flex-grow-1">
                <p class="text-light opacity-75 text-center my-4">Tu pedido está vacío.</p>
            </div>

            <!-- Total acumulado -->
            <div class="border-top border-secondary pt-3 mt-auto">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fs-5">TOTAL:</span>
                    <span class="price-tag text-danger fs-2" id="cart-total">$0</span>
                </div>

                <!-- Formulario de entrega -->
                <form action="procesar_pedido.php" method="POST">
                    <input type="hidden" name="datos_carrito" id="datos_carrito">

                    <h6 class="text-uppercase text-light opacity-75 small mb-2">Datos de Entrega</h6>
                    <div class="mb-2">
                        <input type="text" name="nombre" class="form-control form-control-sm bg-black text-white border-secondary" placeholder="Nombre completo" required>
                    </div>
                    <div class="mb-2">
                        <input type="tel" name="telefono" class="form-control form-control-sm bg-black text-white border-secondary" placeholder="Teléfono de contacto" required>
                    </div>
                    <div class="mb-2">
                        <input type="text" name="direccion" class="form-control form-control-sm bg-black text-white border-secondary" placeholder="Dirección y Barrio (La Rioja)" required>
                    </div>
                    <div class="mb-2">
                        <input type="email" name="email" class="form-control form-control-sm bg-black text-white border-secondary" placeholder="Correo electrónico (opcional)">
                    </div>
                    <div class="mb-2">
                        <select name="modalidad_entrega" class="form-select form-select-sm bg-black text-white border-secondary">
                            <option value="Envío a domicilio (Delivery)" selected>Entrega: Envío a domicilio (Delivery)</option>
                            <option value="Retiro en local">Entrega: Retiro en local</option>
                        </select>
                    </div>

                    <div id="bloque-retiro-sucursal" class="mb-2 p-2 rounded bg-black border border-secondary d-none">
                        <label for="sucursal_retiro" class="form-label small text-light opacity-75 mb-1">
                            Elegí la sucursal para retirar
                        </label>
                        <select name="sucursal_retiro" id="sucursal_retiro" class="form-select form-select-sm bg-dark text-white border-secondary mb-2">
                            <option value="Zona Sur" selected>Zona Sur — Flor del Aire 19</option>
                            <option value="Zona Oeste">Zona Oeste — 8 de Diciembre</option>
                        </select>

                        <div id="info-sucursal-retiro" class="small text-light">
                            <div class="fw-bold text-danger mb-1">📍 Power fit LR. Zona sur</div>
                            <div class="text-light opacity-75 mb-1">Flor del Aire 19, La Rioja Capital<br>Horario: 09:00 a 14:00 hs y 18:00 a 22:00 hs</div>
                            <div class="d-flex flex-wrap gap-2 mt-2">
                                <a id="link-maps-sucursal"
                                   href="https://maps.app.goo.gl/5jbqc9SKq7HCjQTYA"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="btn btn-outline-warning btn-sm py-1 px-2">
                                    <i class="bi bi-geo-alt"></i> Ver en mapa
                                </a>
                                <button type="button" id="btn-copiar-sucursal" class="btn btn-outline-light btn-sm py-1 px-2">
                                    Copiar ubicación
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <select name="metodo_pago" class="form-select form-select-sm bg-black text-white border-secondary">
                            <option value="Efectivo" selected>Pago: Efectivo (contra entrega / en local)</option>
                            <option value="Transferencia">Pago: Transferencia</option>
                        </select>
                    </div>

                    <button type="submit" class="btn btn-powerfit w-100 py-2" id="btn-confirmar-pedido" disabled>
                        CONFIRMAR Y ENVIAR PEDIDO
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-black text-light opacity-75 py-4 text-center border-top border-dark mt-5">
        <div class="container">
            <p class="text-white mb-1 fw-bold">POWERFIT LR — SUPLEMENTOS E INDUMENTARIA</p>
            <p class="small mb-1">Zona Sur: Flor del Aire 19 · Zona Oeste: 8 de Diciembre y C. Barcelona (La Rioja Capital)</p>
            <p class="small mb-2">WhatsApp: +54 9 3804 32-4283</p>
            <small class="text-secondary">&copy; 2026 PowerFit Nutrition — Todos los derechos reservados</small>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const buscador = document.getElementById('buscador-productos');
        if (buscador) {
            buscador.addEventListener('input', function () {
                const texto = this.value.trim().toLowerCase();
                document.querySelectorAll('.producto-item').forEach(item => {
                    const coincide = !texto || (item.dataset.nombre || '').includes(texto);
                    item.style.display = coincide ? '' : 'none';
                });
            });
        }

        const selectModalidad = document.querySelector('select[name="modalidad_entrega"]');
        const bloqueRetiro = document.getElementById('bloque-retiro-sucursal');
        const selectSucursal = document.getElementById('sucursal_retiro');
        const infoSucursal = document.getElementById('info-sucursal-retiro');
        const linkMaps = document.getElementById('link-maps-sucursal');
        const btnCopiar = document.getElementById('btn-copiar-sucursal');
        const inputDireccion = document.querySelector('input[name="direccion"]');

        const sucursales = {
            'Zona Sur': {
                titulo: '📍 Power fit LR. Zona sur',
                texto: 'Flor del Aire 19, La Rioja Capital',
                horario: 'Horario: 09:00 a 14:00 hs y 18:00 a 22:00 hs',
                urlMaps: 'https://maps.app.goo.gl/5jbqc9SKq7HCjQTYA'
            },
            'Zona Oeste': {
                titulo: '📍 Power Fit LR (Zona Oeste)',
                texto: '8 de Diciembre y C. Barcelona, La Rioja Capital',
                horario: 'Horario: 09:00 a 13:00 hs y 18:00 a 22:00 hs',
                urlMaps: 'https://maps.app.goo.gl/FRnYAkXjeMEEaKSo9'
            }
        };

        function actualizarSucursalUI() {
            const esRetiro = selectModalidad && selectModalidad.value === 'Retiro en local';
            if (!bloqueRetiro) return;

            bloqueRetiro.classList.toggle('d-none', !esRetiro);

            if (inputDireccion) {
                inputDireccion.required = !esRetiro;
                if (esRetiro && (!inputDireccion.value.trim() || inputDireccion.value.startsWith('Retiro en '))) {
                    inputDireccion.value = 'Retiro en ' + selectSucursal.value;
                } else if (!esRetiro && inputDireccion.value.startsWith('Retiro en ')) {
                    inputDireccion.value = '';
                }
            }

            const data = sucursales[selectSucursal.value] || sucursales['Zona Sur'];
            infoSucursal.querySelector('.fw-bold').textContent = data.titulo;
            infoSucursal.querySelector('.opacity-75').innerHTML = `${data.texto}<br>${data.horario}`;
            linkMaps.href = data.urlMaps;
        }

        selectModalidad?.addEventListener('change', actualizarSucursalUI);
        selectSucursal?.addEventListener('change', actualizarSucursalUI);

        btnCopiar?.addEventListener('click', () => {
            const data = sucursales[selectSucursal.value];
            navigator.clipboard?.writeText(`${data.titulo} - ${data.texto}`);
            btnCopiar.textContent = '¡Copiado!';
            setTimeout(() => (btnCopiar.textContent = 'Copiar ubicación'), 1500);
        });
    </script>
    <script src="js/app.js"></script>
</body>
</html>