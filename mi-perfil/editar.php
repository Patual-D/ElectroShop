<?php
include('../db.php');
session_start();

// Obtener id desde GET; (int) protege contra inyección convirtiendo a entero
if (isset($_SESSION['id_cliente'])) {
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

<?php

// Si se envía el formulario, procesar actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $varUpdate = [];

  // Se sacan las variables si existen
  if (isset($_POST['nombre_cliente'])) {
    $varUpdate["nombre_cliente"] = $_POST['nombre_cliente'];
  }
  if (isset($_POST['apellido_paterno'])) {
    $varUpdate["apellido_paterno"] = $_POST['apellido_paterno'];
  }
  if (isset($_POST['apellido_materno'])) {
    $varUpdate["apellido_materno"] = $_POST['apellido_materno'];
  }
  if (isset($_POST['correo_electronico'])) {
    $varUpdate["correo_electronico"] = $_POST['correo_electronico'];
  }
  if (isset($_POST['telefono'])) {
    $varUpdate["telefono"] = $_POST['telefono'];
  }

  if (isset($_POST['rfc'])) {
    $varUpdate["rfc"] = $_POST['rfc'];
  }
  if (isset($_POST['razon_social'])) {
    $varUpdate["razon_social"] = $_POST['razon_social'];
  }
  if (isset($_POST['domicilio'])) {
    $varUpdate["domicilio"] = $_POST['domicilio'];
  }

  if (isset($_POST['contraseniaActual'])) {
    $varUpdate["contraseniaActual"] = $_POST['contraseniaActual'];
  }
  if (isset($_POST['contraseniaNueva'])) {
    $varUpdate["contraseniaNueva"] = $_POST['contraseniaNueva'];
  }
  if (isset($_POST['contraseniaConfirmar'])) {
    $varUpdate["contraseniaConfirmar"] = $_POST['contraseniaConfirmar'];
  }


  // Poner valores nulos a campos vacíos no obligatorios
  foreach ($varUpdate as $key => $value) {
    if (trim($value) === '') {
      $varUpdate[$key] = null;
    }
  }

  /* DATOS DE PERFIL */
  if (isset($varUpdate["nombre_cliente"]) || isset($varUpdate["apellido_paterno"]) || isset($varUpdate["apellido_materno"]) || isset($varUpdate["correo_electronico"]) || isset($varUpdate["telefono"])){

    // Sistema de validacion de correo
    $correoRepetido = false; // Se crea una variable para definir si el correo es repetido o no
    $result = $conn->query("SELECT * FROM cliente"); // Se busca en la base de datos
    while ($row = $result->fetch_assoc()) {
      if (trim($row['correo_electronico'])  === trim($varUpdate['correo_electronico']) && trim($row['correo_electronico']) != null && trim($row['correo_electronico']) != $vac['correo_electronico']) { // Se valida si algún correo de la base de datos coincide con el que se quiere agregar
        $correoRepetido = true; // Se define el correo repetido como true si es que se encuentra en la base de datos
        break;
      }
    }
    
    // Validaciones
    if (trim($varUpdate['nombre_cliente']) == null || trim($varUpdate['apellido_paterno']) == null || trim($varUpdate['correo_electronico']) == null) {  // Verificar que las lineas no estén vacías
      $error = 'Alguno de los campos obligatorios no contiene datos.';
    } elseif ($varUpdate['correo_electronico'] != null && !filter_var($varUpdate['correo_electronico'], FILTER_VALIDATE_EMAIL)) { // Comprobamos que el correo siga el formato correcto
      $error = 'El correo no cumple con el formato esperado.';
    } elseif ($correoRepetido) { // Comprobamos el que el correo no esté siendo usado ya
      $error = 'Este correo ya está siendo usado.';
    } elseif ($varUpdate["telefono"] != null && !preg_match("/^[0-9+\-()\s]+$/", $varUpdate["telefono"])) { // Comprobamos que el teléfono solo tenga los caractéres permitidos
      $error = 'Caracteres inválidos en telefono.';
    } else {
      $stmt = $conn->prepare('UPDATE cliente SET nombre_cliente = ?, apellido_paterno = ?, apellido_materno = ?, telefono = ?, correo_electronico = ? WHERE id_cliente = ?');
      $stmt->bind_param('sssssi', $varUpdate["nombre_cliente"], $varUpdate["apellido_paterno"], $varUpdate["apellido_materno"], $varUpdate['telefono'], $varUpdate['correo_electronico'], $id);
      if ($stmt->execute()) {
        $success = 'Información actualizada correctamente.';
        // header('Location: #');
        // exit();
      } else {
        $error = 'Error al actualizar: ' . $stmt->error;
      }
      $stmt->close();
        // Obtener datos actualizados para mostrar en el formulario
        $stmt = $conn->prepare('SELECT * FROM cliente WHERE id_cliente = ?');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $vac = $result->fetch_assoc();
        $stmt->close();
    }
  } elseif (isset($varUpdate["contraseniaActual"]) || isset($varUpdate["contraseniaNueva"]) || isset($varUpdate["contraseniaConfirmar"])){ /* Cambiar Contraseña */
      
      $contraseniaCorrecta = password_verify($varUpdate["contraseniaActual"], $vac['contrasenia']);

      // Validaciones
      if (trim($varUpdate["contraseniaActual"]) == null || trim($varUpdate["contraseniaNueva"]) == null || trim($varUpdate["contraseniaConfirmar"]) == null) {  // Verificar que las lineas no estén vacías
        $error = 'Alguno de los campos obligatorios no contiene datos.';
      } elseif (strlen($varUpdate["contraseniaNueva"]) < 8 || !preg_match('/[0-9]/', $varUpdate["contraseniaNueva"])) { // Comprobamos que la contraseña tenga al menos 8 caracteres y un número
        $error = 'La contraseña debe tener al menos 8 caracteres y un número.';
      } elseif (!$contraseniaCorrecta) { // Comprobamos que la contraseña sea la correcta
        $error = 'Contraseña incorrecta';
      } elseif ($varUpdate["contraseniaNueva"] != $varUpdate["contraseniaConfirmar"]) { // Comprobamos que la contraseña y la confirmación sean iguales
        $error = 'La contraseña no es igual a confirmar contraseña.';
      } else {
        $contraseniaHasheada = password_hash($varUpdate["contraseniaNueva"], PASSWORD_DEFAULT); // Hasheamos la contraseña para protejerla
        $stmt = $conn->prepare('UPDATE cliente SET contrasenia = ? WHERE id_cliente = ?');
        $stmt->bind_param('si', $contraseniaHasheada , $id);
        if ($stmt->execute()) {
          $success = 'Información actualizada correctamente.';
          // header('Location: #');
          // exit();
        } else {
          $error = 'Error al actualizar: ' . $stmt->error;
        }
        $stmt->close();
      }
  } else{ /* Información Fiscal */
    
      // Validaciones
      if (strlen($varUpdate["rfc"]) < 12 && $varUpdate["rfc"] != null) { // Validación de RFC
        $error = 'RFC con caracteres menores a 12.';
      } else {
        $stmt = $conn->prepare('UPDATE cliente SET rfc = ?, razon_social = ?, domicilio = ? WHERE id_cliente = ?');
        $stmt->bind_param('sssi', $varUpdate["rfc"], $varUpdate["razon_social"], $varUpdate["domicilio"], $id);
        if ($stmt->execute()) {
          $success = 'Información actualizada correctamente.';
          // header('Location: #');
          // exit();
        } else {
          $error = 'Error al actualizar: ' . $stmt->error;
        }
        $stmt->close();
          // Obtener datos actualizados para mostrar en el formulario
          $stmt = $conn->prepare('SELECT * FROM cliente WHERE id_cliente = ?');
          $stmt->bind_param('i', $id);
          $stmt->execute();
          $result = $stmt->get_result();
          $vac = $result->fetch_assoc();
          $stmt->close();
      }
  }

  

  // Validaciones
  /* if (trim($nombre_cliente) === '' || trim($apellido_paterno) === '' || trim($correo_electronico) === '' || trim($contrasenia) === '' || trim($contraseniaConfirmar) === '') {  // Verificar que las lineas no estén vacías
    $error = 'Alguno de los campos obligatorios no contiene datos.';
  } elseif (strlen($contrasenia) < 8 || !preg_match('/[0-9]/', $contrasenia)) { // Comprobamos que la contraseña tenga al menos 8 caracteres y un número
    $error = 'La contraseña debe tener al menos 8 caracteres y un número.';
  } elseif ($contrasenia != $contraseniaConfirmar) { // Comprobamos que la contraseña y la confirmación sean iguales
    $error = 'La contraseña no es igual a confirmar contraseña.';
  } else {
    $contraseniaHasheada = password_hash($contrasenia, PASSWORD_DEFAULT); // Hasheamos la contraseña para protejerla
    $stmt = $conn->prepare('UPDATE cliente SET nombre_cliente = ?, apellido_paterno = ?, apellido_materno = ?, telefono = ?, correo_electronico = ?, contrasenia = ?, rfc = ?, razon_social = ?, domicilio = ? WHERE id_cliente = ?');
    $stmt->bind_param('sssssssssi', $nombre_cliente, $apellido_paterno, $apellido_materno, $telefono, $correo_electronico, $contraseniaHasheada, $rfc, $razon_social, $domicilio,  $id);
    if ($stmt->execute()) {
      header('Location: ../cliente.php?pagina=' . $pagina);
      exit();
    } else {
      $error = 'Error al actualizar: ' . $stmt->error;
    }
    $stmt->close();
  } */
}



?>

<?php
// Obtener id desde GET; (int) protege contra inyección convirtiendo a entero
if (isset($_SESSION['id_cliente'])) {
  $id = (int)$_SESSION['id_cliente'];
} else {
  header('Location: index.php');
}

?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Editar Perfil | ElectroShop</title>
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
      <h1>Editar perfil</h1>
    </div>

    <?php if (isset($error)) { ?>
              <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php } ?>

    <?php if (isset($success)) { ?>
              <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php } ?>

    <div class="row">
      <div class="col-md-9">
        <!-- Sección de datos de perfil -->
        <div class="account-section">
          <div class="account-section-header">
            <h2 class="account-section-title">Cambiar datos de perfil</h2>
          </div>

          <form method="post" action="">
            <div class="row mb-3">
              <div class="col-md-6">
                <label for="nombre_cliente" class="form-label">Nombre</label>
                <input type="text" class="form-control" name="nombre_cliente" maxlength="50" value="<?php echo $vac['nombre_cliente']; ?>">
              </div>
              <div class="col-md-6">
                <label for="apellido_paterno" class="form-label">Apellido Paterno</label>
                <input type="text" class="form-control" name="apellido_paterno" maxlength="50" value="<?php echo $vac['apellido_paterno']; ?>">
              </div>
            </div>

            <div class="row mb-3">
              <div class="col-md-6">
                <label for="apellido_materno" class="form-label">Apellido Materno</label>
                <input type="text" class="form-control" name="apellido_materno" maxlength="50" value="<?php echo $vac['apellido_materno']; ?>">
              </div>
              <div class="col-md-6">
                <label for="correo_electronico" class="form-label">Correo electrónico</label>
                <input type="email" class="form-control" name="correo_electronico" maxlength="50" value="<?php echo $vac['correo_electronico']; ?>">
              </div>
            </div>

            <div class="mb-3">
              <label for="telefono" class="form-label">Teléfono</label>
              <input type="text" class="form-control" name="telefono" placeholder="Ingrese su número telefónico" maxlength="30" value="<?php echo $vac['telefono']; ?>">
            </div>

            <div class="text-end">
              <button type="submit" class="btn btn-primary save-btn">Guardar</button>
            </div>
          </form>
        </div>

        <!-- Sección de información fiscal -->
        <div class="account-section" id="info_fisc">
          <div class="account-section-header">
            <h2 class="account-section-title">Información fiscal</h2>
          </div>

          <form method="post" action="">
            <div class="mb-3">
              <label for="rfc" class="form-label">RFC</label>
              <input type="text" class="form-control" name="rfc" placeholder="Ingrese su RFC" maxlength="13" value="<?php echo $vac['rfc']; ?>">
            </div>

            <div class="mb-3">
              <label for="razon_social" class="form-label">Razón Social</label>
              <input type="text" class="form-control" name="razon_social" placeholder="Ingrese su razón social" maxlength="100" value="<?php echo $vac['razon_social']; ?>">
            </div>

            <div class="mb-3">
              <label for="domicilio" class="form-label">Domicilio</label>
              <textarea class="form-control" name="domicilio" rows="3" placeholder="Ingrese su domicilio" maxlength="200"><?php echo $vac['domicilio']; ?></textarea>
            </div>

            <div class="text-end">
              <button type="submit" class="btn btn-primary save-btn">Guardar</button>
            </div>
          </form>
        </div>

        <!-- Sección de cambio de contraseña -->
        <div class="account-section">
          <div class="account-section-header">
            <h2 class="account-section-title">Cambiar contraseña</h2>
          </div>

          <form method="post" action="">
            <div class="mb-3">
              <label for="current-password" class="form-label">Contraseña actual</label>
              <input type="password" class="form-control" name="contraseniaActual" maxlength="50">
            </div>

            <div class="mb-3">
              <label for="new-password" class="form-label">Nueva contraseña</label>
              <input type="password" class="form-control" name="contraseniaNueva" maxlength="50">
            </div>

            <div class="mb-3">
              <label for="confirm-password" class="form-label">Confirmar nueva contraseña</label>
              <input type="password" class="form-control" name="contraseniaConfirmar" maxlength="50">
            </div>

            <div class="text-end">
              <button type="submit" class="btn btn-primary save-btn">Guardar</button>
            </div>
          </form>
        </div>
      </div>

      <div class="col-md-3">
        <div class="account-menu">
          <a href="index.php" class="account-menu-item">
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
          <a href="#" class="account-menu-item active">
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