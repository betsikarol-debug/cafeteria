<?php
include 'conexion.php';
$mensaje = "";
$tipo_alerta = "danger";

// AQUÍ DEFINE LA CONTRASEÑA SECRETA QUE SÓLO TU EQUIPO SABRÁ
define('CLAVE_ADMIN_SECRETA', 'CAFETERIA2026');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nuevo_usuario = trim($_POST['usuario']);
    $nuevo_password = $_POST['password'];
    $rol = $_POST['rol'];
    $clave_admin_ingresada = $_POST['clave_admin'];

    if (!empty($nuevo_usuario) && !empty($nuevo_password)) {
        
        // VALIDACIÓN: Si elige ser Servidor, checar que la clave secreta sea correcta
        if ($rol == 'servidor' && $clave_admin_ingresada !== CLAVE_ADMIN_SECRETA) {
            $mensaje = "❌ Clave de seguridad de Administrador incorrecta. No tienes permiso para crear esta cuenta.";
            $tipo_alerta = "danger";
        } else {
            // Verificar si el usuario ya existe
            $buscar_user = "SELECT * FROM usuarios WHERE usuario = '$nuevo_usuario'";
            $resultado = $conn->query($buscar_user);

            if ($resultado && $resultado->num_rows > 0) {
                $mensaje = "⚠️ El nombre de usuario ya está ocupado. Intenta con otro.";
                $tipo_alerta = "warning";
            } else {
                // Insertar el nuevo usuario si pasó todos los filtros
                $sql = "INSERT INTO usuarios (usuario, password, rol) VALUES ('$nuevo_usuario', '$nuevo_password', '$rol')";
                if ($conn->query($sql)) {
                    $mensaje = "✅ ¡Usuario creado con éxito! Ya puedes iniciar sesión.";
                    $tipo_alerta = "success";
                } else {
                    $mensaje = "❌ Error al registrar el usuario.";
                }
            }
        }
    } else {
        $mensaje = "⚠️ Por favor, llena todos los campos.";
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Registro - Cafetería Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; }
        .card { border: none; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); }
        .btn-custom { background-color: #28a745; color: white; border-radius: 25px; }
        .btn-custom:hover { background-color: #218838; color: white; }
        /* Ocultar el campo de la clave por defecto */
        #campo_admin { display: none; }
    </style>
    <script>
        // Función en JavaScript para mostrar el campo secreto SÓLO si eligen "Servidor"
        function mostrarCampoAdmin() {
            var rol = document.getElementById("rolSelect").value;
            var campoAdmin = document.getElementById("campo_admin");
            var inputAdmin = document.getElementById("clave_admin_input");
            
            if (rol === "servidor") {
                campoAdmin.style.display = "block";
                inputAdmin.required = true;
            } else {
                campoAdmin.style.display = "none";
                inputAdmin.required = false;
                inputAdmin.value = ""; // Limpiar si cambian de opinión
            }
        }
    </script>
</head>
<body>
    <div class="container" style="max-width: 450px;">
        <div class="card p-4">
            <div class="text-center mb-4">
                <h2 class="fw-bold text-dark">Crear Cuenta</h2>
                <p class="text-muted">Regístrate en la Cafetería Digital</p>
            </div>
            
            <?php if($mensaje != ""): ?>
                <div class="alert alert-<?php echo $tipo_alerta; ?> py-2 text-center"><?php echo $mensaje; ?></div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Elige tu Usuario</label>
                    <input type="text" name="usuario" class="form-control" placeholder="Ej: karol123" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Contraseña</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Tipo de Cuenta (Rol)</label>
                    <select name="rol" id="rolSelect" class="form-select" onchange="mostrarCampoAdmin()" required>
                        <option value="cliente">Cliente (Ver Menú y Encuestas)</option>
                        <option value="servidor">Servidor (Administrador de Inventario)</option>
                    </select>
                </div>

                <div class="mb-4 bg-light p-3 rounded border border-warning" id="campo_admin">
                    <label class="form-label fw-semibold text-dark">🔑 Clave Secreta de Servidor</label>
                    <input type="password" name="clave_admin" id="clave_admin_input" class="form-control" placeholder="Contraseña de seguridad escolar">
                    <div class="form-text text-muted small">Requerida sólo para cuentas de tipo administrador.</div>
                </div>

                <button type="submit" class="btn btn-custom w-100 py-2 fw-bold shadow-sm mb-3">Registrarme</button>
                <div class="text-center">
                    <a href="index.php" class="text-decoration-none text-secondary small">¿Ya tienes cuenta? Inicia sesión aquí</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>