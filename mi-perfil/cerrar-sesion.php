<?php
    include('../db.php');
    session_start();
    // Limpiar todas las variables de sesión
    $_SESSION = array();

    // Destruir la sesión completamente
    session_destroy();

    // Redirigir al login
    header('Location: ../index.php');
    exit();
?>