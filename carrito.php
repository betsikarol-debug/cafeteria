<?php
include 'conexion.php';
session_start();

if (!isset($_SESSION['usuario'])) { header("Location: index.php"); exit(); }
if (!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = array(); }

// Lógica para vaciar todo el carrito si el usuario quiere limpiar la orden
if (isset($_GET['accion']) && $_GET['accion'] == 'vaciar') {
    $_SESSION['carrito'] = array();
    header("Location: carrito.php");
    exit();
}

// Lógica para eliminar un producto específico del carrito
if (isset($_GET['accion']) && $_GET['accion'] == 'eliminar' && isset($_GET['id'])) {
    $id_eliminar = $_GET['id'];
    if (isset($_SESSION['carrito'][$id_eliminar])) {
        unset($_SESSION['carrito'][$id_eliminar]);
    }
    header("Location: carrito.php");
    exit();
}

$total_carrito = 0;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Mi Carrito de Compras - Cafetería Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .navbar-custom { background-color: #6f4e37; }
        .cart-box { background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 25px; }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark navbar-custom shadow-sm mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1 fw-bold">🛒 Mi Carrito de Compras</span>
            <a href="vista_cliente.php" class="btn btn-outline-light btn-sm rounded-pill fw-bold px-3">🔙 Volver al Menú</a>
        </div>
    </nav>

    <div class="container py-3">
        <div class="row justify-content-center">
            <div class="col-md-9">
                <div class="cart-box">
                    <h3 class="fw-bold text-dark mb-4">📋 Resumen de tu Orden</h3>

                    <?php if (empty($_SESSION['carrito'])): ?>
                        <div class="text-center py-5">
                            <span style="font-size: 4rem;">🛒</span>
                            <h4 class="text-muted mt-3">Tu carrito está totalmente vacío.</h4>
                            <p class="text-secondary small">Regresa al menú para agregar tus alimentos y bebidas favoritas.</p>
                            <a href="vista_cliente.php" class="btn btn-dark rounded-pill fw-bold px-4 mt-2">Explorar el Menú</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Producto</th>
                                        <th class="text-center">Precio Unitario</th>
                                        <th class="text-center">Cantidad</th>
                                        <th class="text-center">Subtotal</th>
                                        <th class="text-center">Acción</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($_SESSION['carrito'] as $id => $item): 
                                        $subtotal = $item['precio'] * $item['cantidad'];
                                        $total_carrito += $subtotal;
                                    ?>
                                    <tr>
                                        <td><strong class="text-dark"><?php echo htmlspecialchars($item['nombre']); ?></strong></td>
                                        <td class="text-center fw-semibold text-secondary">$<?php echo number_format($item['precio'], 2); ?></td>
                                        <td class="text-center">
                                            <span class="badge bg-secondary p-2 fs-6 rounded-pill px-3"><?php echo $item['cantidad']; ?>x</span>
                                        </td>
                                        <td class="text-center fw-bold text-success">$<?php echo number_format($subtotal, 2); ?></td>
                                        <td class="text-center">
                                            <a href="carrito.php?accion=eliminar&id=<?php echo $id; ?>" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2" style="font-size: 0.85rem;">
                                                🗑️ Quitar
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <div class="alert alert-secondary d-flex justify-content-between align-items-center my-4 py-3" style="border-radius: 10px;">
                            <span class="fs-5 fw-bold text-secondary">Total Neto a Pagar:</span>
                            <span class="fs-3 fw-bold text-dark">$<?php echo number_format($total_carrito, 2); ?> MXN</span>
                        </div>

                        <div class="row g-2">
                            <div class="col-sm-4">
                                <a href="carrito.php?accion=vaciar" class="btn btn-outline-danger w-100 fw-bold rounded-pill" onclick="return confirm('¿Seguro que deseas vaciar por completo tu carrito?');">
                                    🗑️ Cancelar Todo
                                </a>
                            </div>
                            <div class="col-sm-8">
                                <a href="pagar.php" class="btn btn-success w-100 fw-bold rounded-pill shadow-sm btn-lg text-center d-block">
                                    Proceder al Pago Seguro 💳
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>