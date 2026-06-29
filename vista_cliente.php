<?php
include 'conexion.php';
session_start();

if(!isset($_SESSION['usuario'])) { header("Location: index.php"); exit(); }
if (!isset($_SESSION['carrito'])) { $_SESSION['carrito'] = array(); }

$mensaje_carrito = "";

// 🛒 LÓGICA DEL CARRITO: AGREGAR PRODUCTOS
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_al_carrito'])) {
    $id_prod = $_POST['id_producto']; 
    $nombre_prod = $_POST['nombre_producto']; 
    $precio_prod = $_POST['precio_producto'];
    $amount = intval($_POST['amount_producto']); if($amount < 1) $amount = 1;

    if (isset($_SESSION['carrito'][$id_prod])) {
        $_SESSION['carrito'][$id_prod]['cantidad'] += $amount;
    } else {
        $_SESSION['carrito'][$id_prod] = array('nombre' => $nombre_prod, 'precio' => $precio_prod, 'cantidad' => $amount);
    }
    $mensaje_carrito = "🛒 ¡Agregado(s) " . $amount . "x " . $nombre_prod . " al carrito!";
}

// 📊 LÓGICA DE LAS ENCUESTAS
$mensaje = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enviar_encuesta'])) {
    $cliente = $_SESSION['usuario']; 
    $calificacion = $_POST['calificacion']; 
    $comentarios = $_POST['comentarios'];
    $sql = "INSERT INTO encuestas (cliente, calificacion, comentarios) VALUES ('$cliente', '$calificacion', '$comentarios')";
    if($conn->query($sql)) { $mensaje = "¡Gracias por tu opinión!"; }
}

// TRAER PRODUCTOS EN ORDEN ALEATORIO PARA EL MENÚ
$productos = $conn->query("SELECT * FROM productos ORDER BY RAND() LIMIT 10");

// 📜 HISTORIAL: TRAER LOS PEDIDOS DEL USUARIO CON SU ESTADO EN VIVO
$mi_usuario = $_SESSION['usuario'];
$historial_pedidos = $conn->query("SELECT * FROM pedidos WHERE cliente = '$mi_usuario' ORDER BY fecha DESC");

// CONTAR ARTÍCULOS EN EL CARRITO PARA LA ALERTA DE LA BARRA
$total_items_carrito = 0;
foreach ($_SESSION['carrito'] as $item) { $total_items_carrito += $item['cantidad']; }

// ⏰ SALUDO INTELIGENTE POR HORARIO
date_default_timezone_set('America/Mexico_City'); 
$hora = date('H');
if ($hora >= 6 && $hora < 12) { 
    $saludo = "🌅 ¡Buenos días"; 
    $frase_cafetera = "El aroma del café por la mañana hace que todo sea posible."; 
} elseif ($hora >= 12 && $hora < 19) { 
    $saludo = "☀️ ¡Buenas tardes"; 
    $frase_cafetera = "Un buen café para mantener la energía a tope en la tarde."; 
} else { 
    $saludo = "🌌 ¡Buenas noches"; 
    $frase_cafetera = "Hora de relajarse con una bebida calientita antes de terminar el día."; 
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Menú Cliente - Cafetería Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .navbar-custom { background-color: #6f4e37; }
        .product-card { border: none; border-radius: 12px; transition: transform 0.3s; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .product-card:hover { transform: translateY(-5px); }
        .product-img { border-top-left-radius: 12px; border-top-right-radius: 12px; height: 180px; object-fit: cover; }
        .historial-box { background: white; border-radius: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 20px; }
        .welcome-banner { background: linear-gradient(135deg, #e6d5c3 0%, #c3a689 100%); border-radius: 16px; border: none; }
    </style>
</head>
<body class="bg-light">

    <nav class="navbar navbar-dark navbar-custom shadow-sm mb-4 sticky-top">
        <div class="container">
            <span class="navbar-brand mb-0 h1 fw-bold">☕ Cafetería Digital (Vista Cliente)</span>
            <div class="d-flex gap-2 align-items-center">
                <a href="carrito.php" class="btn btn-warning btn-sm rounded-pill fw-bold px-3 text-dark position-relative me-3">
                    🛒 Ver Mi Carrito
                    <?php if($total_items_carrito > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?php echo $total_items_carrito; ?></span>
                    <?php endif; ?>
                </a>
                <?php if($_SESSION['rol'] == 'servidor'): ?>
                    <a href="vista_servidor.php" class="btn btn-success btn-sm rounded-pill fw-bold px-3">🔙 Panel Servidor</a>
                <?php endif; ?>
                <a href="logout.php" class="btn btn-outline-light btn-sm rounded-pill">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container">
        
        <?php if($mensaje_carrito != ""): ?>
            <div class="alert alert-success alert-dismissible fade show text-center fw-bold shadow-sm">
                <?php echo $mensaje_carrito; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="card welcome-banner p-4 mb-4 text-dark shadow-sm">
            <div class="row align-items-center">
                <div class="col-md-9">
                    <h2 class="fw-bold mb-1"><?php echo $saludo . ", @" . htmlspecialchars($_SESSION['usuario']); ?>! ✨</h2>
                    <p class="mb-0 fs-5 text-secondary"><em>"<?php echo $frase_cafetera; ?>"</em></p>
                </div>
                <div class="col-md-3 text-end d-none d-md-block"><span style="font-size: 4rem;">🧁</span></div>
            </div>
        </div>

        <h3 class="mb-4 fw-bold text-secondary">Nuestro Menú del Día</h3>
        <div class="row g-4 mb-5">
            <?php while($prod = $productos->fetch_assoc()): ?>
                <div class="col-md-4 col-sm-6">
                    <div class="card product-card h-100">
                        <img src="<?php echo $prod['imagen']; ?>" class="card-img-top product-img" onerror="this.src='https://placehold.co/300x180?text=Menu'">
                        <div class="card-body d-flex flex-column">
                            <h5 class="card-title fw-bold"><?php echo $prod['nombre']; ?></h5>
                            <p class="card-text text-muted small flex-grow-1"><?php echo $prod['descripcion']; ?></p>
                            
                            <?php if ($prod['cantidad'] > 0): ?>
                                <div class="mt-3">
                                    <span class="fs-5 fw-bold text-success d-block mb-1">$<?php echo number_format($prod['precio'], 2); ?></span>
                                    <small class="text-muted d-block mb-2">Disponibles: <?php echo $prod['cantidad']; ?></small>
                                    <form action="" method="POST" class="d-flex gap-2 align-items-center m-0">
                                        <input type="hidden" name="id_producto" value="<?php echo $prod['id']; ?>">
                                        <input type="hidden" name="nombre_producto" value="<?php echo $prod['nombre']; ?>">
                                        <input type="hidden" name="precio_producto" value="<?php echo $prod['precio']; ?>">
                                        <div style="max-width: 75px;">
                                            <input type="number" name="amount_producto" class="form-control form-control-sm text-center fw-bold" value="1" min="1" max="<?php echo $prod['cantidad']; ?>">
                                        </div>
                                        <button type="submit" name="agregar_al_carrito" class="btn btn-sm btn-dark rounded-pill flex-grow-1 fw-bold">Pedir ➕</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <button class="btn btn-sm btn-danger rounded-pill fw-bold mt-3" disabled>❌ Agotado</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <hr class="my-5">

        <div class="row justify-content-center mb-5">
            <div class="col-md-10">
                <div class="historial-box">
                    <h4 class="fw-bold text-dark mb-3">📜 Mis Pedidos Anteriores</h4>
                    <?php if($historial_pedidos->num_rows == 0): ?>
                        <p class="text-muted small text-center my-3">Aún no has realizado ninguna compra.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Ticket ID</th>
                                        <th>Productos Solicitados</th>
                                        <th>Total Pagado</th>
                                        <th>Fecha de Compra</th>
                                        <th>Estado actual</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while($ped = $historial_pedidos->fetch_assoc()): ?>
                                    <tr>
                                        <td><span class="badge bg-secondary">#00<?php echo $ped['id']; ?></span></td>
                                        <td class="small text-dark fw-semibold"><?php echo nl2br(htmlspecialchars($ped['productos'])); ?></td>
                                        <td class="text-success fw-bold">$<?php echo number_format($ped['total'], 2); ?></td>
                                        <td class="text-muted small"><?php echo date("d/m/Y g:i a", strtotime($ped['fecha'])); ?></td>
                                        <td>
                                            <?php if(isset($ped['estado']) && $ped['estado'] == 'Entregado'): ?>
                                                <span class="badge bg-success">✅ ¡Listo para Recoger!</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark">⏳ En Barra (Preparando)</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <hr class="my-5">

        <div class="row justify-content-center mb-5">
            <div class="col-md-8">
                <div class="card p-4 shadow-sm border-0 bg-white" style="border-radius: 15px;">
                    <h4 class="fw-bold mb-3 text-center text-dark">📊 Encuesta de Satisfacción</h4>
                    <?php if($mensaje != ""): ?><div class="alert alert-success text-center"><?php echo $mensaje; ?></div><?php endif; ?>
                    <form action="" method="POST">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">¿Cómo calificarías nuestro servicio?</label>
                            <select name="calificacion" class="form-select" required>
                                <option value="5">⭐⭐⭐⭐⭐ Excelente</option>
                                <option value="4">⭐⭐⭐⭐ Muy Bueno</option>
                                <option value="3">⭐⭐⭐ Bueno</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold">¿Qué podríamos mejorar?</label>
                            <textarea name="comentarios" class="form-control" rows="3" required></textarea>
                        </div>
                        <button type="submit" name="enviar_encuesta" class="btn btn-warning w-100 fw-bold text-dark rounded-pill shadow-sm">Enviar Comentarios</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>