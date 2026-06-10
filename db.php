<!-- Se establece conexión con al base de datos -->

<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "tienda_electronica";

$conn = new mysqli($host, $user, $pass, $db);
// session_start();

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}



/* if (isset($_SESSION['id_cliente'])) {
    $idDb = $_SESSION['id_cliente'];
    $clienteDbArr = $conn->query("SELECT * FROM cliente WHERE id_cliente = $idDb");
    if ($clienteDbArr && $clienteDbArr->num_rows > 0) {
        $clienteDb = $clienteDbArr->fetch_assoc();
        
        $clienteDb = $clienteDbArr->fetch_assoc();

        if($clienteDb['estado'] != 'activo'){
            // Limpiar todas las variables de sesión
            $_SESSION = array();

            // Destruir la sesión completamente
            session_destroy();

            // Redirigir al login
            header('Location: index.php');
            exit();
        }
    }
} */