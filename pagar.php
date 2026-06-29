<?php
include 'conexion.php';
session_start();

if (!isset($_SESSION['usuario'])) { $_SESSION['usuario'] = 'cliente_prueba'; }
if (!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = array(); }

$total_pagar = 0;
$detalles_productos = "";

if (empty($_SESSION['carrito'])) {
    $total_pagar = 12.00;
    $detalles_productos = "1x jugo de naranja\n";
} else {
    foreach ($_SESSION['carrito'] as $id => $item) {
        $total_pagar += $item['precio'] * $item['cantidad'];
        $detalles_productos .= $item['cantidad'] . "x " . $item['nombre'] . "\n";
    }
}

$mostrar_exito_tarjeta = false;
$mostrar_exito_efectivo = false;
$referencia_generada = "";

// ⚡ PROCESAMIENTO EN LA MISMA PÁGINA
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $cliente = $_SESSION['usuario'];
    $detalles_productos_db = $conn->real_escape_string($detalles_productos);
    
  // 💳 CLIC EN TARJETA
    if (isset($_POST['procesar_pago_tarjeta'])) {
        // Modificamos el INSERT para incluir 'metodo_pago' y 'codigo_referencia'
        $sql = "INSERT INTO pedidos (cliente, productos, total, estado, metodo_pago, codigo_referencia) 
                VALUES ('$cliente', '$detalles_productos_db', '$total_pagar', 'En preparación', 'Tarjeta', 'PAGADO-CARD')";
        if ($conn->query($sql)) {
            $_SESSION['carrito'] = array();
            $mostrar_exito_tarjeta = true;
        }
    }
    
    // 💵 CLIC EN EFECTIVO
    if (isset($_POST['procesar_pago_efectivo'])) {
        $referencia_generada = rand(1000, 9999) . " " . rand(1000, 9999) . " " . rand(1000, 9999);
        // Modificamos el INSERT para incluir 'metodo_pago' y la '$referencia_generada'
        $sql = "INSERT INTO pedidos (cliente, productos, total, estado, metodo_pago, codigo_referencia) 
                VALUES ('$cliente', '$detalles_productos_db', '$total_pagar', 'Pendiente de Pago', 'Efectivo', '$referencia_generada')";
        if ($conn->query($sql)) {
            $_SESSION['carrito'] = array();
            $mostrar_exito_efectivo = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Pasarela de Pago Segura - Cafetería</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .credit-card-box {
            background: linear-gradient(135deg, #1e1e24 0%, #434343 100%);
            color: white; border-radius: 15px; padding: 20px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.15); margin-bottom: 25px;
        }
        .barcode-box {
            background: #ffffff; border: 2px dashed #6c757d;
            border-radius: 10px; padding: 20px; font-family: monospace;
        }
        .nav-pills .nav-link.active { background-color: #198754; }
        .nav-pills .nav-link { color: #495057; font-weight: bold; }
    </style>
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-md-6">
                
                <?php if ($mostrar_exito_tarjeta): ?>
                    <div class="card p-5 text-center shadow border-0" style="border-radius: 20px;">
                        <span style="font-size: 5rem;">🎉</span>
                        <h2 class="fw-bold text-success mt-3">¡Pago con Tarjeta Aprobado!</h2>
                        <p class="text-muted fs-5">Tu pago fue procesado de forma electrónica. La orden ya está mandada a la barra de preparación.</p>
                        <hr class="my-4">
                        <p class="fw-semibold fs-5">Total cobrado: <span class="text-success">$<?php echo number_format($total_pagar, 2); ?> MXN</span></p>
                        <a href="vista_cliente.php" class="btn btn-warning fw-bold rounded-pill px-5 mt-3 text-dark shadow-sm">Ver Mi Historial y Estado</a>
                    </div>
                
                <?php elseif ($mostrar_exito_efectivo): ?>
                    <div class="card p-5 text-center shadow border-0" style="border-radius: 20px;">
                        <span style="font-size: 5rem;">💵</span>
                        <h2 class="fw-bold text-primary mt-3">Orden Registrada</h2>
                        <p class="text-muted small">Muestra este código único en la caja física o ventanilla de la cafetería para pagar en efectivo.</p>
                        
                        <div class="barcode-box my-4 bg-light">
                            <span class="text-muted d-block small mb-2">CÓDIGO DE REFERENCIA DE PAGO</span>
                            <h3 class="fw-bold text-dark tracking-widest mb-3"><?php echo htmlspecialchars($referencia_generada); ?></h3>
                            <div class="fs-4 text-muted opacity-50" style="letter-spacing: 5px;">TU COMIDA ESTA EN PROCESO</div>
                        </div>

                        <p class="fw-semibold">Total a liquidar en barra: <span class="text-primary fs-5">$<?php echo number_format($total_pagar, 2); ?> MXN</span></p>
                        <p class="text-danger small fw-bold">⚠️ Tienes un dia para pagar tu orden o se cancelará.</p>
                        <hr class="my-3">
                        <a href="vista_cliente.php" class="btn btn-dark fw-bold rounded-pill px-5 text-white shadow-sm">Entendido, ir al Menú</a>
                    </div>

                <?php else: ?>
                    <div class="card p-4 shadow-sm border-0" style="border-radius: 15px;">
                        <h3 class="fw-bold text-dark mb-1">💳 Caja / Checkout</h3>
                        <p class="text-muted small mb-4">Selecciona cómo deseas realizar el pago de tu pedido.</p>

                        <ul class="nav nav-pills nav-justified mb-4 bg-white p-1 border rounded-pill shadow-sm" id="pills-tab" role="tablist">
                            <li class="nav-item">
                                <button class="nav-link active rounded-pill py-2" id="tab-tarjeta" data-bs-toggle="pill" data-bs-target="#panel-tarjeta" type="button" role="tab">💳 Tarjeta Bancaria</button>
                            </li>
                            <li class="nav-item">
                                <button class="nav-link rounded-pill py-2" id="tab-efectivo" data-bs-toggle="pill" data-bs-target="#panel-efectivo" type="button" role="tab">💵 Pago en Efectivo</button>
                            </li>
                        </ul>

                        <div class="alert alert-secondary py-2 mb-4 text-center">
                            <span class="small text-muted text-uppercase d-block fw-bold">Total Neto a Pagar</span>
                            <span class="fs-3 fw-bold text-dark">$<?php echo number_format($total_pagar, 2); ?> MXN</span>
                        </div>

                        <div class="tab-content">
                            <div class="tab-pane fade show active" id="panel-tarjeta" role="tabpanel">
                                <div class="credit-card-box">
                                    <div class="d-flex justify-content-between mb-4">
                                        <span class="fw-bold tracking-widest fs-5">BANK CARD</span><span class="fs-4">☕</span>
                                    </div>
                                    <div class="mb-3">
                                        <label class="small text-uppercase opacity-75 d-block mb-1">Número de Tarjeta</label>
                                        <span id="card-num-display" class="fs-4 fw-bold font-monospace">•••• •••• •••• ••••</span>
                                    </div>
                                    <div class="row">
                                        <div class="col-8">
                                            <label class="small text-uppercase opacity-75 d-block mb-1">Titular</label>
                                            <span id="card-name-display" class="fw-semibold text-truncate d-block small">NOMBRE COMPLETO</span>
                                        </div>
                                        <div class="col-4 text-end">
                                            <label class="small text-uppercase opacity-75 d-block mb-1">Vence</label>
                                            <span id="card-exp-display" class="fw-semibold font-monospace small">MM/AA</span>
                                        </div>
                                    </div>
                                </div>

                                <form action="" method="POST">
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Nombre en la Tarjeta</label>
                                        <input type="text" id="input-name" class="form-control text-uppercase" placeholder="JUAN PÉREZ" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label small fw-bold">Número de Tarjeta</label>
                                        <input type="text" name="n_tarjeta" id="input-card" class="form-control font-monospace" maxlength="19" placeholder="4152 0012 3456 7890" required>
                                    </div>
                                    <div class="row mb-4">
                                        <div class="col-6"><label class="form-label small fw-bold">Expiración</label><input type="text" id="input-exp" class="form-control font-monospace" maxlength="5" placeholder="MM/AA" required></div>
                                        <div class="col-6"><label class="form-label small fw-bold">CVV</label><input type="password" class="form-control font-monospace" maxlength="3" placeholder="123" required></div>
                                    </div>
                                    <button type="submit" name="procesar_pago_tarjeta" class="btn btn-success w-100 fw-bold py-2 rounded-pill shadow-sm fs-5">Confirmar Pago con Tarjeta</button>
                                </form>
                            </div>

                            <div class="tab-pane fade" id="panel-efectivo" role="tabpanel">
                                <div class="p-3 bg-white border rounded mb-4" style="border-radius: 12px;">
                                    <h5>¿Cómo funciona?</h5>
                                    <p class="text-muted small mb-0">Al confirmar, el sistema te dará un **código único de referencia**. Puedes guardarlo y dictárselo al encargado en la barra para pagar en efectivo en lo que preparan tu orden.</p>
                                </div>
                                <form action="" method="POST">
                                    <button type="submit" name="procesar_pago_efectivo" class="btn btn-primary w-100 fw-bold py-3 rounded-pill shadow-sm fs-5">
                                        Generar Código de Pago 💵
                                    </button>
                                </form>
                            </div>
                        </div>

                    </div>
                    <div class="text-center mt-3">
                        <a href="carrito.php" class="text-decoration-none text-muted small">🔙 Cancelar y volver al carrito</a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const inputCard = document.getElementById('input-card');
        const inputName = document.getElementById('input-name');
        const inputExp = document.getElementById('input-exp');

        if(inputCard) {
            inputCard.addEventListener('input', (e) => {
                let val = e.target.value.replace(/\D/g, '');
                let formatted = val.match(/.{1,4}/g)?.join(' ') || '';
                e.target.value = formatted;
                document.getElementById('card-num-display').innerText = formatted || '•••• •••• •••• ••••';
            });
            inputName.addEventListener('input', (e) => {
                document.getElementById('card-name-display').innerText = e.target.value.toUpperCase() || 'NOMBRE COMPLETO';
            });
            inputExp.addEventListener('input', (e) => {
                let val = e.target.value.replace(/\D/g, '');
                if(val.length > 2) val = val.substring(0,2) + '/' + val.substring(2,4);
                e.target.value = val;
                document.getElementById('card-exp-display').innerText = val || 'MM/AA';
            });
        }
    </script>
</body>
</html>