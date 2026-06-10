<?php
    include("db.php");
    session_start();

    // Obtener todos los servicios disponibles
    $query = "SELECT id_tipo_servicio, nombre_servicio, descripcion_servicio, costo 
              FROM tipo_servicio 
              WHERE estado = 'activo' 
              ORDER BY nombre_servicio";
    $result = mysqli_query($conn, $query);
    
    // Verificar si hay servicios disponibles
    $hay_servicios = mysqli_num_rows($result) > 0;
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Servicios Técnicos | ElectroShop</title>
    <link href="img/assets/ICONO.png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
    <link href="stylesFooter.css" rel="stylesheet">
    <link href="stylesServicios.css" rel="stylesheet">
</head>
<body>

    <header>
        <!-- Barra superior con logo, búsqueda e iconos -->
        <div class="header-top">
            <div class="container">
                <div class="row align-items-center">
                    <!-- Logo a la izquierda -->
                    <div class="col-md-3 d-flex align-items-center">
                        <a href="index.php" class="logo-container">
                            <img src="img/assets/LOGO_BLANCO.png" alt="ElectroShop" class="logo-image">
                        </a>
                    </div>

                    <!-- Barra de búsqueda en el centro -->
                    <div class="col-md-5">
                        <form class="d-flex mx-auto search-bar" action="index.php" method="GET">
                            <input class="form-control me-2" type="search" name="q" placeholder="Buscar productos..." aria-label="Search"
                                value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                            <button class="btn btn-outline-light" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <!-- Iconos a la derecha -->
                    <div class="col-md-4 d-flex justify-content-end header-icons">
                        <a href="<?php echo isset($_SESSION['id_cliente']) ? 'mi-perfil' : 'iniciar-sesion.php'; ?>" title="Mi Perfil">
                            <i class="fas fa-user"></i>
                        </a>
                        <a href="carrito.php" title="Carrito de Compras">
                            <i class="fas fa-shopping-cart"></i>
                            <span class="badge bg-danger">0</span>
                        </a>
                        <a href="servicios.php" class="btn services-btn">
                            Servicios
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Barra de categorías -->
        <nav class="categories-nav">
            <div class="container">
                <ul class="nav justify-content-center">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=1&nombre_categoria=Computadoras<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Computadoras</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=2&nombre_categoria=Laptops<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Laptops</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=3&nombre_categoria=Tablets<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Tablets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=4&nombre_categoria=Smartphones<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Smartphones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=5&nombre_categoria=Monitores<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Monitores</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=6&nombre_categoria=Audio<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Audio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=7&nombre_categoria=Periféricos<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Periféricos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=8&nombre_categoria=Componentes<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Componentes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=9&nombre_categoria=Accesorios<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Accesorios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="index.php?id_categoria=10&nombre_categoria=Otros<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Otros</a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    <div class="services-container">
        <div class="services-header">
            <h1 class="services-title">Servicios Técnicos</h1>
            <p class="services-subtitle">Ofrecemos una amplia gama de servicios técnicos para mantener tus dispositivos funcionando de manera óptima. Nuestros técnicos certificados están listos para ayudarte.</p>
        </div>
        
        <?php if ($hay_servicios): ?>
            <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-5">
                <?php while ($servicio = mysqli_fetch_assoc($result)): 
                    // Determinar el icono según el tipo de servicio
                    $icono = '';
                    $iconoClass = '';
                    
                    if (stripos($servicio['nombre_servicio'], 'instalación') !== false) {
                        $icono = 'fa-solid fa-screwdriver-wrench';
                        $iconoClass = 'icon-instalacion';
                    } elseif (stripos($servicio['nombre_servicio'], 'reparación') !== false) {
                        $icono = 'fa-solid fa-tools';
                        $iconoClass = 'icon-reparacion';
                    } elseif (stripos($servicio['nombre_servicio'], 'mantenimiento') !== false) {
                        $icono = 'fa-solid fa-broom';
                        $iconoClass = 'icon-mantenimiento';
                    } elseif (stripos($servicio['nombre_servicio'], 'soporte') !== false) {
                        $icono = 'fa-solid fa-headset';
                        $iconoClass = 'icon-soporte';
                    } elseif (stripos($servicio['nombre_servicio'], 'actualización') !== false) {
                        $icono = 'fa-solid fa-arrow-up';
                        $iconoClass = 'icon-actualizacion';
                    } elseif (stripos($servicio['nombre_servicio'], 'respaldo') !== false) {
                        $icono = 'fa-solid fa-database';
                        $iconoClass = 'icon-respaldo';
                    } elseif (stripos($servicio['nombre_servicio'], 'asesoría') !== false) {
                        $icono = 'fa-solid fa-comments';
                        $iconoClass = 'icon-asesoria';
                    } elseif (stripos($servicio['nombre_servicio'], 'optimización') !== false) {
                        $icono = 'fa-solid fa-tachometer-alt';
                        $iconoClass = 'icon-optimizacion';
                    } elseif (stripos($servicio['nombre_servicio'], 'virus') !== false || stripos($servicio['nombre_servicio'], 'malware') !== false) {
                        $icono = 'fa-solid fa-virus-slash';
                        $iconoClass = 'icon-virus';
                    } elseif (stripos($servicio['nombre_servicio'], 'diagnóstico') !== false) {
                        $icono = 'fa-solid fa-stethoscope';
                        $iconoClass = 'icon-diagnostico';
                    } elseif (stripos($servicio['nombre_servicio'], 'armado') !== false) {
                        $icono = 'fa-solid fa-microchip';
                        $iconoClass = 'icon-armado';
                    } else {
                        $icono = 'fa-solid fa-laptop-code';
                    }
                ?>
                <div class="col">
                    <div class="service-card">
                        <div class="service-icon">
                            <i class="<?php echo $icono; ?> <?php echo $iconoClass; ?>"></i>
                        </div>
                        <div class="service-content">
                            <h3 class="service-title"><?php echo htmlspecialchars($servicio['nombre_servicio']); ?></h3>
                            <p class="service-description"><?php echo htmlspecialchars($servicio['descripcion_servicio']); ?></p>
                            <div class="service-price">
                                <?php if ($servicio['costo'] > 0): ?>
                                    <span class="currency">$</span><?php echo number_format($servicio['costo'], 2); ?>
                                <?php else: ?>
                                    <span class="free">Gratis</span>
                                <?php endif; ?>
                            </div>
                            <a href="contratar-servicio.php?id=<?php echo $servicio['id_tipo_servicio']; ?>" class="btn btn-primary service-button">Contratar Servicio</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <div class="no-services">
                <div class="no-services-icon">
                    <i class="fas fa-tools"></i>
                </div>
                <h2 class="no-services-text">No hay servicios disponibles en este momento</h2>
                <a href="index.php" class="btn btn-primary">Volver al inicio</a>
            </div>
        <?php endif; ?>
    </div>
    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="footer-content">
                <div class="footer-copyright">
                    <p>ElectroShop © <?php echo date('Y'); ?></p>
                    <p>Desarrollado por Equipo 4</p>
                </div>
                
                <div class="footer-social">
                    <a href="https://www.instagram.com" target="_blank" title="Instagram">
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="https://www.facebook.com" target="_blank" title="Facebook">
                        <i class="fab fa-facebook"></i>
                    </a>
                    <a href="https://www.tiktok.com" target="_blank" title="TikTok">
                        <i class="fab fa-tiktok"></i>
                    </a>
                    <a href="https://www.twitter.com" target="_blank" title="Twitter">
                        <i class="fab fa-twitter"></i>
                    </a>
                    <a href="https://www.youtube.com" target="_blank" title="YouTube">
                        <i class="fab fa-youtube"></i>
                    </a>
                </div>
                
                <div class="footer-contact">
                    <p><i class="fas fa-phone"></i> (81) 1234 5678</p>
                    <p><i class="fas fa-envelope"></i> contacto@electroshop.com</p>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
