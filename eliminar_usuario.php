<?php
include 'conexion.php';
session_start();

// Verificar que haya una sesión iniciada
if (!isset($_SESSION['usuario'])) {
    header("Location: index.php");
    exit();
}

// CASO 1: Un Administrador quiere borrar a un usuario desde la tabla
if ($_SESSION['rol'] == 'servidor' && isset($_GET['id'])) {
    $id_borrar = intval($_GET['id']);
    
    // Evitar que el admin se borre a sí mismo por error
    $usuario_actual = $_SESSION['usuario'];
    $sql_verificar = "SELECT usuario FROM usuarios WHERE id = $id_borrar";
    $res = $conn->query($sql_verificar);
    if ($res) {
        $user_data = $res->fetch_assoc();
        if ($user_data['usuario'] == $usuario_actual) {
            header("Location: vista_servidor.php?error=no_te_puedes_borrar");
            exit();
        }
    }

    $sql = "DELETE FROM usuarios WHERE id = $id_borrar";
    if ($conn->query($sql)) {
        header("Location: vista_servidor.php?mensaje=usuario_eliminado");
    } else {
        header("Location: vista_servidor.php?error=error_eliminar");
    }
    exit();
}

// CASO 2: Un Cliente quiere borrar su PROPIA cuenta
if ($_SESSION['rol'] == 'cliente' && isset($_POST['auto_eliminar'])) {
    $usuario_actual = $_SESSION['usuario'];
    
    $sql = "DELETE FROM usuarios WHERE usuario = '$usuario_actual'";
    if ($conn->query($sql)) {
        // Destruir la sesión porque la cuenta ya no existe
        session_destroy();
        header("Location: index.php?mensaje=cuenta_borrada_exito");
    } else {
        header("Location: vista_cliente.php?error=no_se_pudo_borrar");
    }
    exit();
}

// Si entran aquí sin parámetros, regresarlos al inicio
header("Location: index.php");
exit();
?>