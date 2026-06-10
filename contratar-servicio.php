<?php
    include("db.php");
    session_start();

    // Verificar si se recibió un ID de servicio
    if (!isset($_GET['id'])) {
        header("Location: servicios.php");
        exit();
    }

    $id_servicio = mysqli_real_escape_string($conn, $_GET['id']);
    
    // Obtener información del servicio seleccionado
    $query = "SELECT id_tipo_servicio, nombre_servicio, descripcion_servicio, costo 
              FROM tipo_servicio 
              WHERE id_tipo_servicio = '$id_servicio' AND estado = 'activo'";
    $result = mysqli_query($conn, $query);
    
    // Verificar si el servicio existe
    if (mysqli_num_rows($result) == 0) {
        header("Location: servicios.php");
        exit();
    }
    
    $servicio = mysqli_fetch_assoc($result);
    
    // Procesar el formulario de contratación
    $mensaje = '';
    $tipo_mensaje = '';
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Verificar si el usuario está autenticado
        if (!isset($_SESSION['id_cliente'])) {
            // Guardar el ID del servicio en la sesión para redirigir después del login
            $_SESSION['servicio_pendiente'] = $id_servicio;
            header("Location: iniciar-sesion.php?redirect=contratar-servicio.php?id=" . $id_servicio);
            exit();
        }
        
        $id_cliente = $_SESSION['id_cliente'];
        $descripcion = mysqli_real_escape_string($conn, $_POST['descripcion']);
        
        // Insertar el servicio en la base de datos
        // El trigger trg_servicio_before_insert_assign asignará automáticamente un empleado
        $query = "INSERT INTO servicio (id_cliente, id_tipo_servicio, descripcion, fecha_inicio, estado_servicio) 
                  VALUES ('$id_cliente', '$id_servicio', '$descripcion', CURRENT_DATE, 'pendiente')";
        
        if (mysqli_query($conn, $query)) {
            $id_servicio_creado = mysqli_insert_id($conn);
            $mensaje = "¡Servicio contratado con éxito! Tu número de servicio es: #" . str_pad($id_servicio_creado, 6, '0', STR_PAD_LEFT);
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al contratar el servicio: " . mysqli_error($conn);
            $tipo_mensaje = "danger";
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contratar Servicio | ElectroShop</title>
    <link href="img/assets/ICONO.png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="styles.css" rel="stylesheet">
    <link href="stylesFooter.css" rel="stylesheet">
    <link href="stylesServicios.css" rel="stylesheet">
</head>
<body>
        <!-- Header Principal -->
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
                            <?php
                            // Obtener el número de productos en el carrito
                            $num_productos = 0;
                            if (isset($_SESSION['id_cliente'])) {
                                $id_cliente = $_SESSION['id_cliente'];

                                // Primero obtenemos el ID del carrito del cliente
                                $query = "SELECT id_carrito FROM carrito WHERE id_cliente = ?";
                                $stmt = $conn->prepare($query);
                                $stmt->bind_param("i", $id_cliente);
                                $stmt->execute();
                                $result = $stmt->get_result();

                                if ($result->num_rows > 0) {
                                    $row = $result->fetch_assoc();
                                    $id_carrito = $row['id_carrito'];

                                    // Ahora obtenemos la cantidad total de productos en el carrito
                                    $query = "SELECT SUM(cantidad) as total FROM carrito_producto WHERE id_carrito = ?";
                                    $stmt = $conn->prepare($query);
                                    $stmt->bind_param("i", $id_carrito);
                                    $stmt->execute();
                                    $result = $stmt->get_result();

                                    if ($result->num_rows > 0) {
                                        $row = $result->fetch_assoc();
                                        $num_productos = $row['total'] ?: 0; // Si es NULL, asignar 0
                                    }
                                }
                            }
                            ?>
                            <span class="badge bg-danger"><?php echo $num_productos; ?></span>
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
    <div class="contract-container">
        <?php if (!empty($mensaje) && $tipo_mensaje === "success"): ?>
            <div class="success-message">
                <div class="success-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <h2 class="success-title">¡Servicio contratado con éxito!</h2>
                <p class="success-text"><?php echo $mensaje; ?></p>
                <p>Uno de nuestros técnicos se pondrá en contacto contigo a la brevedad para coordinar los detalles.</p>
                <div class="mt-4">
                    <a href="servicios.php" class="btn btn-primary">Ver más servicios</a>
                    <a href="mi-perfil/servicios-contratados.php" class="btn btn-outline-secondary ms-2">Ver servicios contratados</a>
                </div>
            </div>
        <?php else: ?>
            <div class="contract-header">
                <h1 class="contract-title">Contratar Servicio</h1>
                <p class="contract-subtitle">Completa el formulario para solicitar el servicio seleccionado</p>
            </div>
            
            <?php if (!empty($mensaje)): ?>
                <div class="alert alert-<?php echo $tipo_mensaje; ?>" role="alert">
                    <?php echo $mensaje; ?>
                </div>
            <?php endif; ?>
            
            <div class="service-details">
                <h2 class="service-name"><?php echo htmlspecialchars($servicio['nombre_servicio']); ?></h2>
                <p class="service-description"><?php echo htmlspecialchars($servicio['descripcion_servicio']); ?></p>
                <div class="service-price">
                    <?php if ($servicio['costo'] > 0): ?>
                        <span class="currency">$</span><?php echo number_format($servicio['costo'], 2); ?>
                    <?php else: ?>
                        <span class="free">Gratis</span>
                    <?php endif; ?>
                </div>

            </div>
            
            <div class="contract-form">
                <h3 class="form-title">Información del servicio</h3>
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="descripcion" class="form-label">Describe tu necesidad o problema</label>
                        <textarea class="form-control" id="descripcion" name="descripcion" rows="5" placeholder="Por favor, describe detalladamente el problema que estás experimentando o el servicio que necesitas..."></textarea>
                        <div class="form-text">Cuanta más información proporciones, mejor podremos ayudarte.</div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary submit-button">Contratar Servicio</button>
                </form>
            </div>
            
            <a href="servicios.php" class="back-link">
                <i class="fas fa-arrow-left me-2"></i> Volver a la lista de servicios
            </a>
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
