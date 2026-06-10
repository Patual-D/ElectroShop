<?php
// update_vacacion.php
// --------------------------
// Permite editar un periodo vacacional existente.
// --------------------------

include('db.php');
session_start();

// Si se envía el formulario, procesar actualización
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Se sacan las variables
    $nombre_cliente = $_POST['nombre_cliente'];
    $apellido_paterno = $_POST['apellido_paterno'];
    $apellido_materno = $_POST['apellido_materno'];
    $telefono = $_POST['telefono'];
    $correo_electronico = $_POST['correo_electronico'];
    $contrasenia = $_POST['contrasenia'];
    $contraseniaConfirmar = $_POST['contraseniaConfirmar'];
    $rfc = $_POST['rfc'];
    $razon_social = $_POST['razon_social'];
    $domicilio = $_POST['domicilio'];

    // Poner valores nulos a campos vacíos no obligatorios
    if (trim($apellido_materno) === '') { // Asignar valores nulos si están vacíos
        $apellido_materno = null;
    }
    if (trim($telefono) === '') { // Asignar valores nulos si están vacíos
        $telefono = null;
    }
    if (trim($rfc) === '') { // Asignar valores nulos si están vacíos
        $rfc = null;
    }
    if (trim($razon_social) === '') { // Asignar valores nulos si están vacíos
        $razon_social = null;
    }
    if (trim($domicilio) === '') { // Asignar valores nulos si están vacíos
        $domicilio = null;
    }

    // Aplicamos trim al correo
    $correo_electronico = trim($correo_electronico);
    if ($correo_electronico === '') {
        $correo_electronico = null;
    }
    // Sistema para encontrar correo ya ingresado
    $correoRepetido = false;
    if ($correo_electronico !== null) {
        $stmtCheck = $conn->prepare("SELECT COUNT(*) AS cnt FROM cliente WHERE correo_electronico = ?");
        $stmtCheck->bind_param('s', $correo_electronico);
        $stmtCheck->execute();
        $resCheck = $stmtCheck->get_result();
        if ($resCheck) {
            $rowCheck = $resCheck->fetch_assoc();
            $correoRepetido = ($rowCheck['cnt'] > 0);
        }
        $stmtCheck->close();
    }

    // Validaciones
    if (trim($nombre_cliente) === '' || trim($apellido_paterno) === '' || trim($correo_electronico) === ''  || trim($contrasenia) === '' || trim($contraseniaConfirmar) === '') {  // Verificar que las lineas no estén vacías
        $error = 'Alguno de los campos obligatorios no contiene datos.';
    } elseif ($correo_electronico != null && !filter_var($correo_electronico, FILTER_VALIDATE_EMAIL)) { // Comprobamos que el correo siga el formato correcto
        $error = 'El correo no cumple con el formato esperado.';
    } elseif ($correoRepetido) { // Comprobamos el que el correo no esté siendo usado ya
        $error = 'Este correo ya está siendo usado.';
    } elseif (strlen($contrasenia) < 8 || !preg_match('/[0-9]/', $contrasenia)) { // Comprobamos que la contraseña tenga al menos 8 caracteres y un número
        $error = 'La contraseña debe tener al menos 8 caracteres y un número.';
    } elseif ($contrasenia != $contraseniaConfirmar) { // Comprobamos que la contraseña y la confirmación sean iguales
        $error = 'La contraseña no es igual a confirmar contraseña.';
    } elseif ($telefono != null && !preg_match("/^[0-9+\-()\s]+$/", $telefono)) { // Comprobamos que el teléfono solo tenga los caractéres permitidos
        $error = 'Caracteres inválidos en telefono.';
    } elseif (strlen($rfc) < 12 && $rfc != null) { // Validación de RFC
        $error = 'RFC con caracteres menores a 12.';
    } else {
        $contraseniaHasheada = password_hash($contrasenia, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO cliente (nombre_cliente, apellido_paterno, apellido_materno, telefono, correo_electronico, contrasenia, rfc, razon_social, domicilio) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssssss', $nombre_cliente, $apellido_paterno, $apellido_materno, $telefono, $correo_electronico, $contraseniaHasheada, $rfc, $razon_social, $domicilio);
        
        if ($stmt->execute()) {
            // Obtener el ID del cliente recién insertado
            $id_cliente = $stmt->insert_id;
            
            // Iniciar sesión automáticamente después del registro
            $_SESSION['id_cliente'] = $id_cliente;
            $_SESSION['correo_electronico'] = $correo_electronico;
            
            header('Location: index.php');
            exit();
        } else {
            $error = 'Error al actualizar: ' . $stmt->error;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="utf-8">
    <title>Regístrate | ElectroShop</title>
    <link href="img/assets/ICONO.png" rel="icon">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="styles.css">
</head>

<body>
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-5">
                <div class="card shadow">
                    <div class="card-body p-4">
                        <h2 class="text-center mb-4">Regístrate</h2>

                        <?php if (isset($error)) { ?>
                            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
                        <?php } ?>

                        <form method="post" action="">
                            <div class="mb-3">
                                <input type="text" name="nombre_cliente" placeholder="Nombres" maxlength="50" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <input type="text" name="apellido_paterno" placeholder="Apellidos" maxlength="50" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <input type="text" name="apellido_materno" placeholder="Nombre de usuario" maxlength="50" class="form-control">
                            </div>

                            <div class="mb-3">
                                <input type="email" name="correo_electronico" placeholder="Correo electrónico" maxlength="50" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <input type="text" name="telefono" placeholder="Numero de teléfono" maxlength="30" class="form-control" pattern="[0-9+\-()\s]">
                            </div>

                            <div class="mb-3">
                                <input type="password" name="contrasenia" placeholder="Contraseña" maxlength="50" class="form-control" required>
                            </div>

                            <div class="mb-3">
                                <input type="password" name="contraseniaConfirmar" placeholder="Confirmar contraseña" maxlength="50" class="form-control" required>
                            </div>

                            <!-- Campos ocultos para datos adicionales -->
                            <input type="hidden" name="rfc" value="">
                            <input type="hidden" name="razon_social" value="">
                            <input type="hidden" name="domicilio" value="">

                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary btn-lg">Registrarse</button>
                                <a href="iniciar-sesion.php" class="text-muted"> ¿Ya tienes cuenta? Click aquí para iniciar sesión</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>