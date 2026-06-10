<?php
    include("db.php");
    session_start();

    // Verificar si el usuario está autenticado
    if (!isset($_SESSION['id_cliente'])) {
        header("Location: login.php?redirect=checkout.php");
        exit();
    }

    $id_cliente = $_SESSION['id_cliente'];

    // Obtener información del cliente
    $query = "SELECT * FROM cliente WHERE id_cliente = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();
    $cliente = $result->fetch_assoc();

    // Obtener el ID del carrito del cliente
    $query = "SELECT id_carrito FROM carrito WHERE id_cliente = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_cliente);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 0) {
        // Si no tiene carrito, redirigir a la página del carrito
        header("Location: carrito.php");
        exit();
    } else {
        $row = $result->fetch_assoc();
        $id_carrito = $row['id_carrito'];
    }

    // Verificar si hay productos en el carrito
    $query = "SELECT COUNT(*) as total FROM carrito_producto WHERE id_carrito = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_carrito);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    
    if ($row['total'] == 0) {
        // Si el carrito está vacío, redirigir a la página del carrito
        header("Location: carrito.php");
        exit();
    }

    // Obtener los productos en el carrito
    $query = "SELECT cp.id_producto, cp.cantidad, cp.precio_unitario, p.nombre_producto 
              FROM carrito_producto cp 
              JOIN producto p ON cp.id_producto = p.id_producto 
              WHERE cp.id_carrito = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_carrito);
    $stmt->execute();
    $productos = $stmt->get_result();
    
    // Calcular el total del carrito usando la función MySQL
    $query = "SELECT fn_ObtenerTotalCarritoCliente(?) AS total";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $id_carrito);
    $stmt->execute();
    $result = $stmt->get_result();
    $row = $result->fetch_assoc();
    $total_carrito = $row['total'];

    // Procesar el formulario de pago
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Validar datos de pago (aquí puedes agregar más validaciones)
        $metodo_pago = "Tarjeta de crédito/débito";
        
        // Iniciar transacción para asegurar la integridad de los datos
        $conn->begin_transaction();
        
        try {
            // Crear la compra
            $query = "INSERT INTO compra (id_cliente, fecha_compra, metodo_pago, total) VALUES (?, CURRENT_DATE, ?, ?)";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("isd", $id_cliente, $metodo_pago, $total_carrito);
            $stmt->execute();
            $id_compra = $conn->insert_id;
            
            // Transferir productos del carrito a la compra
            $query = "INSERT INTO compra_producto (id_producto, id_compra, cantidad, precio_unitario) 
                      SELECT id_producto, ?, cantidad, precio_unitario 
                      FROM carrito_producto 
                      WHERE id_carrito = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("ii", $id_compra, $id_carrito);
            $stmt->execute();
            
            // Limpiar el carrito
            $query = "DELETE FROM carrito_producto WHERE id_carrito = ?";
            $stmt = $conn->prepare($query);
            $stmt->bind_param("i", $id_carrito);
            $stmt->execute();
            
            // Generar factura si se solicitó
            if (isset($_POST['usar_info_fiscal']) && $_POST['usar_info_fiscal'] == 'on') {
                // Actualizar información fiscal del cliente
                $rfc = $_POST['rfc'];
                $razon_social = $_POST['razon_social'];
                $domicilio = $_POST['domicilio'];
                
                // Validar que se hayan proporcionado los datos fiscales necesarios
                if (empty($rfc) || empty($razon_social) || empty($domicilio)) {
                    throw new Exception("Para generar factura, debe proporcionar RFC, Razón Social y Domicilio Fiscal.");
                }
                
                // Actualizar información fiscal del cliente
                $query = "UPDATE cliente SET rfc = ?, razon_social = ?, domicilio = ? WHERE id_cliente = ?";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("sssi", $rfc, $razon_social, $domicilio, $id_cliente);
                $stmt->execute();
                
                // Crear la factura
                $query = "INSERT INTO factura (tipo_factura, id_cliente, fecha_factura, metodo_pago, total) 
                          VALUES ('venta', ?, CURRENT_DATE, ?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("isd", $id_cliente, $metodo_pago, $total_carrito);
                $stmt->execute();
                $id_factura = $conn->insert_id;
                
                // Relacionar la factura con la compra
                $query = "INSERT INTO factura_compra (id_factura, id_compra) VALUES (?, ?)";
                $stmt = $conn->prepare($query);
                $stmt->bind_param("ii", $id_factura, $id_compra);
                $stmt->execute();
            }
            
            // Confirmar la transacción
            $conn->commit();
            
            // Redirigir a la página de confirmación
            header("Location: confirmacion.php?id=" . $id_compra);
            exit();
            
        } catch (Exception $e) {
            // Revertir la transacción en caso de error
            $conn->rollback();
            $error_pago = "Error al procesar el pago: " . $e->getMessage();
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - ElectroShop</title>
    <link href="img/assets/ICONO.png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="stylesFooter.css" rel="stylesheet">
    <link href="checkoutStyles.css" rel="stylesheet">
</head>
<body class="bg-light">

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

    <div class="container py-5 checkout-container">
        <div class="row">
            <div class="col-12 checkout-header">
                <h1>Finalizar compra</h1>
            </div>
        </div>

        <?php if (isset($error_pago)): ?>
        <div class="alert alert-danger" role="alert">
            <?php echo $error_pago; ?>
        </div>
        <?php endif; ?>

        <div class="row">
            <div class="col-lg-8">
                <form method="POST" action="">
                    <div class="payment-form">
                        <div class="payment-header">
                            <i class="fas fa-credit-card"></i>
                            <h3 class="mb-0">Tarjeta de Crédito o Débito</h3>
                        </div>
                        
                        <div class="form-group">
                            <label for="email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="email" name="email" value="<?php echo $cliente['correo_electronico']; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="card_number" class="form-label">Número de tarjeta</label>
                            <input type="text" class="form-control" id="card_number" name="card_number" placeholder="1234 5678 9012 3456" required>
                        </div>
                        
                        <div class="card-row">
                            <div class="form-group">
                                <label for="expiry" class="form-label">Fecha de expiración</label>
                                <input type="text" class="form-control" id="expiry" name="expiry" placeholder="MM/AA" required>
                            </div>
                            <div class="form-group">
                                <label for="csc" class="form-label">CSC</label>
                                <input type="text" class="form-control" id="csc" name="csc" placeholder="123" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Dirección de facturación</label>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <input type="text" class="form-control" name="first_name" placeholder="Nombre" value="<?php echo $cliente['nombre_cliente']; ?>" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <input type="text" class="form-control" name="last_name" placeholder="Apellido" value="<?php echo $cliente['apellido_paterno'] . ' ' . $cliente['apellido_materno']; ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <input type="text" class="form-control" name="street" placeholder="Calle y número" value="<?php echo $cliente['domicilio'] ?? ''; ?>" required>
                            </div>
                            
                            <div class="mb-3">
                                <input type="text" class="form-control" name="apt" placeholder="Apartamento, suite, etc. (opcional)">
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <input type="text" class="form-control" name="city" placeholder="Ciudad" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <select class="form-select" name="state" required>
                                        <option value="">Estado</option>
                                        <option value="CDMX">Ciudad de México</option>
                                        <option value="AGS">Aguascalientes</option>
                                        <option value="BC">Baja California</option>
                                        <option value="BCS">Baja California Sur</option>
                                        <option value="CAMP">Campeche</option>
                                        <option value="CHIS">Chiapas</option>
                                        <option value="CHIH">Chihuahua</option>
                                        <option value="COAH">Coahuila</option>
                                        <option value="COL">Colima</option>
                                        <option value="DGO">Durango</option>
                                        <option value="GTO">Guanajuato</option>
                                        <option value="GRO">Guerrero</option>
                                        <option value="HGO">Hidalgo</option>
                                        <option value="JAL">Jalisco</option>
                                        <option value="MEX">Estado de México</option>
                                        <option value="MICH">Michoacán</option>
                                        <option value="MOR">Morelos</option>
                                        <option value="NAY">Nayarit</option>
                                        <option value="NL">Nuevo León</option>
                                        <option value="OAX">Oaxaca</option>
                                        <option value="PUE">Puebla</option>
                                        <option value="QRO">Querétaro</option>
                                        <option value="QROO">Quintana Roo</option>
                                        <option value="SLP">San Luis Potosí</option>
                                        <option value="SIN">Sinaloa</option>
                                        <option value="SON">Sonora</option>
                                        <option value="TAB">Tabasco</option>
                                        <option value="TAMPS">Tamaulipas</option>
                                        <option value="TLAX">Tlaxcala</option>
                                        <option value="VER">Veracruz</option>
                                        <option value="YUC">Yucatán</option>
                                        <option value="ZAC">Zacatecas</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <input type="text" class="form-control" name="zip" placeholder="Código postal" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <div class="input-group">
                                    <span class="input-group-text">+52</span>
                                    <input type="tel" class="form-control" name="phone" placeholder="Teléfono móvil" value="<?php echo $cliente['telefono'] ?? ''; ?>" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="ship_to_billing" name="ship_to_billing" checked>
                            <label class="form-check-label" for="ship_to_billing">
                                Enviar a la dirección de facturación
                            </label>
                        </div>
                        
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="usar_info_fiscal" name="usar_info_fiscal">
                            <label class="form-check-label" for="usar_info_fiscal">
                                Necesito factura (información fiscal)
                            </label>
                        </div>
                        
                        <div class="fiscal-info" id="fiscal_info_section" style="display: none;">
                            <h4 class="mb-3">Información Fiscal</h4>
                            <div class="form-group">
                                <label for="rfc" class="form-label">RFC</label>
                                <input type="text" class="form-control" id="rfc" name="rfc" value="<?php echo $cliente['rfc'] ?? ''; ?>">
                            </div>
                            <div class="form-group">
                                <label for="razon_social" class="form-label">Razón Social</label>
                                <input type="text" class="form-control" id="razon_social" name="razon_social" value="<?php echo $cliente['razon_social'] ?? ''; ?>">
                            </div>
                            <div class="form-group">
                                <label for="domicilio" class="form-label">Domicilio Fiscal</label>
                                <textarea class="form-control" id="domicilio" name="domicilio" rows="3"><?php echo $cliente['domicilio'] ?? ''; ?></textarea>
                            </div>
                        </div>
                        
                        <div class="mt-4">
                            <p class="text-muted">Al continuar, confirmas que tienes 16 años o más.</p>
                        </div>
                    </div>
                    
                    <button type="submit" class="btn btn-primary pay-button">
                        Pagar $<?php echo number_format($total_carrito, 2); ?>
                    </button>
                </form>
            </div>
            
            <div class="col-lg-4">
                <div class="order-summary">
                    <h3 class="summary-header">Resumen del pedido</h3>
                    
                    <div class="summary-item">
                        <span>Subtotal</span>
                        <span>$<?php echo number_format($total_carrito, 2); ?></span>
                    </div>
                    
                    <div class="summary-item summary-total">
                        <span>Total</span>
                        <span>$<?php echo number_format($total_carrito, 2); ?></span>
                    </div>
                    
                    <hr>
                    
                    <div class="products-list">
                        <?php 
                        // Reiniciar el puntero de resultados
                        $productos->data_seek(0);
                        while ($producto = $productos->fetch_assoc()): 
                        ?>
                        <div class="product-item">
                            <img src="img/productos/<?php echo $producto['id_producto']; ?>/imagen1.png" alt="<?php echo $producto['nombre_producto']; ?>" class="product-image">
                            <div class="product-details">
                                <div class="product-name"><?php echo $producto['nombre_producto']; ?></div>
                                <div class="product-price">
                                    $<?php echo number_format($producto['precio_unitario'], 2); ?> x <?php echo $producto['cantidad']; ?>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                </div>
            </div>
        </div>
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
    
    <script>
        // Mostrar/ocultar sección de información fiscal
        document.getElementById('usar_info_fiscal').addEventListener('change', function() {
            const fiscalInfoSection = document.getElementById('fiscal_info_section');
            if (this.checked) {
                fiscalInfoSection.style.display = 'block';
            } else {
                fiscalInfoSection.style.display = 'none';
            }
        });
        
        // Validación básica de tarjeta de crédito
        document.getElementById('card_number').addEventListener('input', function(e) {
            // Eliminar caracteres no numéricos
            let value = this.value.replace(/\D/g, '');
            
            // Agregar espacios cada 4 dígitos
            let formattedValue = '';
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0) {
                    formattedValue += ' ';
                }
                formattedValue += value[i];
            }
            
            // Limitar a 16 dígitos (19 caracteres con espacios)
            if (value.length > 16) {
                formattedValue = formattedValue.substring(0, 19);
            }
            
            this.value = formattedValue;
        });
        
        // Validación de fecha de expiración
        document.getElementById('expiry').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            
            if (value.length > 0) {
                if (value.length <= 2) {
                    this.value = value;
                } else {
                    let month = value.substring(0, 2);
                    let year = value.substring(2, 4);
                    
                    // Validar mes (01-12)
                    if (parseInt(month) > 12) {
                        month = '12';
                    } else if (parseInt(month) < 1) {
                        month = '01';
                    }
                    
                    this.value = month + '/' + year;
                }
            }
        });
        
        // Validación de CSC (3-4 dígitos)
        document.getElementById('csc').addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            if (value.length > 4) {
                value = value.substring(0, 4);
            }
            this.value = value;
        });
    </script>
</body>
</html>
