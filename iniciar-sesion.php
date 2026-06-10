<?php
// login.php
// --------------------------
// Permite a los usuarios iniciar sesión.
// --------------------------

include('db.php');
session_start();

$error = '';

// Si se envía el formulario, procesar inicio de sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Se sacan las variables
    $correo_electronico = trim($_POST['correo_electronico']);
    $contrasenia = $_POST['contrasenia'];

    // Validar que los campos no estén vacíos
    if (empty($correo_electronico) || empty($contrasenia)) {
        $error = 'Por favor, complete todos los campos';
    } else {
        $stmt = $conn->prepare('SELECT id_cliente, correo_electronico, contrasenia, estado FROM cliente WHERE correo_electronico = ?');
        $stmt->bind_param('s', $correo_electronico);
        
        if ($stmt->execute()) {
            $result = $stmt->get_result();
            
            // Verificar si el usuario existe
            if ($result->num_rows === 1) {
                $row = $result->fetch_assoc();
                
                // Verificar la contraseña
                if (password_verify($contrasenia, $row['contrasenia'])) {
                  if ($row['estado'] === 'activo') {
                    // Iniciar sesión
                    $_SESSION['id_cliente'] = $row['id_cliente'];
                    $_SESSION['correo_electronico'] = $row['correo_electronico'];
                    
                    // Redirigir al usuario
                    header('Location: index.php');
                    exit();
                  } else {
                    $error = 'Usuario deshabilitado';
                  }
                } else {
                    $error = 'Contraseña incorrecta';
                }
            } else {
                $error = 'Usuario no encontrado';
            }
        } else {
            $error = 'Error en la consulta: ' . $stmt->error;
        }
        $stmt->close();
    }
    $conn->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <title>Iniciar Sesión | ElectroMundoGamer</title>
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
            <h2 class="text-center mb-4">Iniciar Sesión</h2>
            
            <?php if (!empty($error)) { ?>
              <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
            <?php } ?>
            
            <form method="post" action="">
              <div class="mb-3">
                <input type="email" name="correo_electronico" placeholder="Correo electrónico" maxlength="50" class="form-control" required 
                       value="<?php echo isset($_POST['correo_electronico']) ? htmlspecialchars($_POST['correo_electronico']) : ''; ?>">
              </div>
              
              <div class="mb-3">
                <input type="password" name="contrasenia" placeholder="Contraseña" maxlength="50" class="form-control" required>
              </div>
              
              <div class="d-grid mb-3">
                <button type="submit" class="btn btn-primary btn-lg">Iniciar sesión</button>
              </div>
              
              <div class="text-center">
                <a href="registrarse.php" class="text-decoration-none">¿No tienes cuenta? Click aquí para registrarte</a>
              </div>
            </form>
          </div>
        </div>
        
        <div class="text-center mt-3">
          <a href="index.php" class="btn btn-outline-secondary btn-sm">Volver al inicio</a>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
