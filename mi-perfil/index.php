<?php 
    include('../db.php');
    session_start();

    // Obtener id desde GET; (int) protege contra inyección convirtiendo a entero
    if (isset($_SESSION['id_cliente'])){
        $id = (int)$_SESSION['id_cliente'];
    } else {
        header('Location: index.php');
    }
    // Obtener datos actuales para mostrar en el formulario
    $stmt = $conn->prepare('SELECT * FROM cliente WHERE id_cliente = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $vac = $result->fetch_assoc();
    $stmt->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi Cuenta | ElectroShop</title>
  <link href="../img/assets/ICONO.png" rel="icon">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="stylesHeader.css">
  <link rel="stylesheet" href="styles.css">
</head>
<body class="bg-light">
  <header>
        <!-- Barra superior con logo, búsqueda e iconos -->
        <div class="header-top">
            <div class="container">
                <div class="row align-items-center">
                    <!-- Logo a la izquierda -->
                    <div class="col-md-3 d-flex align-items-center">
                        <a href="../index.php" class="logo-container">
                            <img src="../img/assets/LOGO_BLANCO.png" alt="ElectroShop" class="logo-image">
                        </a>
                    </div>

                    <!-- Barra de búsqueda en el centro -->
                    <div class="col-md-5">
                        <form class="d-flex mx-auto search-bar" action="../index.php" method="GET">
                            <input class="form-control me-2" type="search" name="q" placeholder="Buscar productos..." aria-label="Search"
                                value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
                            <button class="btn btn-outline-light" type="submit">
                                <i class="fas fa-search"></i>
                            </button>
                        </form>
                    </div>
                    <!-- Iconos a la derecha -->
                    <div class="col-md-4 d-flex justify-content-end header-icons">
                        <a href="<?php echo isset($_SESSION['id_cliente']) ? 'index.php' : '../iniciar-sesion.php'; ?>" title="Mi Perfil">
                            <i class="fas fa-user"></i>
                        </a>
                        <a href="../carrito.php" title="Carrito de Compras">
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
                        <a href="../servicios.php" class="btn services-btn">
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
                        <a class="nav-link" href="../index.php?id_categoria=1&nombre_categoria=Computadoras<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Computadoras</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=2&nombre_categoria=Laptops<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Laptops</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=3&nombre_categoria=Tablets<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Tablets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=4&nombre_categoria=Smartphones<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Smartphones</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=5&nombre_categoria=Monitores<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Monitores</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=6&nombre_categoria=Audio<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Audio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=7&nombre_categoria=Periféricos<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Periféricos</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=8&nombre_categoria=Componentes<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Componentes</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=9&nombre_categoria=Accesorios<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Accesorios</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php?id_categoria=10&nombre_categoria=Otros<?php echo isset($_GET['q']) ? '&q=' . urlencode($_GET['q']) : ''; ?>">Otros</a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

  <div class="account-container">
    <div class="account-header">
      <h1 class="mb-0">Mi Cuenta</h1>
    </div>
    
    <div class="row">
      <div class="col-md-9">
        <!-- Información del usuario -->
        <div class="account-section">
          <div class="account-section-header">
            <h2 class="account-section-title">Hola <?php echo $vac['nombre_cliente'] . " " . $vac['apellido_paterno']; ?></h2>
            <a href="editar.php" class="edit-link">Editar datos personales</a>
          </div>
          <div class="row">
            <div class="col-md-4">
              <div class="account-info-item">
                <div class="account-info-label">Nombre Completo</div>
                <div class="account-info-value"><?php echo $vac['nombre_cliente'] . " " . $vac['apellido_paterno'] . " " . $vac['apellido_materno']; ?></div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="account-info-item">
                <div class="account-info-label">Correo electrónico</div>
                <div class="account-info-value"><?php echo $vac['correo_electronico']; ?></div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="account-info-item">
                <div class="account-info-label">Teléfono</div>
                <div class="account-info-value"><?php echo ($vac['telefono'] ?? '-'); ?></div>
              </div>
            </div>
          </div>
        </div>
        
        <!-- Información de facturación -->
        <div class="account-section">
          <div class="account-section-header">
            <h2 class="account-section-title">Información de facturación</h2>
            <a href="editar.php#info_fisc" class="edit-link">Gestionar información fiscal</a>
          </div>
          
          <div class="row">
            <div class="col-md-4">
              <div class="account-info-item">
                <div class="account-info-label">RFC</div>
                <div class="account-info-value"><?php echo ($vac['rfc'] ?? '-'); ?></div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="account-info-item">
                <div class="account-info-label">Razón Social</div>
                <div class="account-info-value"><?php echo ($vac['razon_social'] ?? '-'); ?></div>
              </div>
            </div>
            <div class="col-md-4">
              <div class="account-info-item">
                <div class="account-info-label">Domicilio</div>
                <div class="account-info-value"><?php echo ($vac['domicilio']  ?? '-'); ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>
      
      <div class="col-md-3">
        <div class="account-menu">
          <a href="#" class="account-menu-item active">
            <span class="account-menu-icon"><i class="fas fa-user"></i></span>
            Mi cuenta
          </a>
          <a href="historial-compras.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-history"></i></span>
            Historial de compras
          </a>
          <a href="facturar-compras.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-file-invoice"></i></span>
            Facturar compras
          </a>
          <a href="servicios-contratados.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-tools"></i></span>
            Servicios contratados
          </a>
          <a href="editar.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-user-edit"></i></span>
            Editar perfil
          </a>
          <a href="cerrar-sesion.php" class="account-menu-item">
            <span class="account-menu-icon"><i class="fas fa-sign-out-alt"></i></span>
            Cerrar sesión
          </a>
        </div>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
