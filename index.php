<?php
include 'conexion.php';
session_start();
$error = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $usuario = $_POST['usuario'];
    $password = $_POST['password'];

    $sql = "SELECT * FROM usuarios WHERE usuario = '$usuario' AND password = '$password'";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $row = $result->fetch_assoc();
        $_SESSION['usuario'] = $row['usuario'];
        $_SESSION['rol'] = $row['rol'];

        if ($row['rol'] == 'servidor') {
            header("Location: vista_servidor.php");
        } else {
            header("Location: vista_cliente.php");
        }
    } else {
        $error = "Usuario o contraseña incorrectos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login - Cafetería Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .btn-custom { background-color: #6f4e37; color: white; border-radius: 25px; }
        .btn-custom:hover { background-color: #5a3d2a; color: white; }
    </style>
</head>
<body>
    <div class="container" style="max-width: 450px;">
        <div class="card p-4">
            <div class="text-center mb-4">
                <h2 class="fw-bold text-dark">¡Bienvenido!</h2>
                <p class="text-muted">Inicia sesión en la Cafetería Digital</p>
            </div>
            <?php if($error != ""): ?>
                <div class="alert alert-danger py-2 text-center"><?php echo $error; ?></div>
            <?php endif; ?>
            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Usuario</label>
                    <input type="text" name="usuario" class="form-control" placeholder="Ej: admin o cliente1" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-semibold">Contraseña</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-custom w-100 py-2 fw-bold shadow-sm mb-3">Ingresar</button>
                <div class="text-center">
                    <a href="registro.php" class="text-decoration-none text-dark small fw-semibold">¿No tienes cuenta? Regístrate aquí</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>