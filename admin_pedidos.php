<?php
include 'conexion.php';
session_start();

// ❌ LÓGICA PARA ELIMINAR UN PEDIDO DEL SISTEMA
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['eliminar_pedido'])) {
    $id_pedido = $conn->real_escape_string($_POST['id_pedido']);
    $sql_delete = "DELETE FROM pedidos WHERE id = '$id_pedido'";
    if ($conn->query($sql_delete)) {
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// 🔄 LÓGICA PARA ACTUALIZAR ESTADO (DESPACHAR ORDEN)
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['actualizar_estado'])) {
    $id_pedido = $conn->real_escape_string($_POST['id_pedido']);
    $nuevo_estado = $conn->real_escape_string($_POST['nuevo_estado']);
    
    $sql_update = "UPDATE pedidos SET estado = '$nuevo_estado' WHERE id = '$id_pedido'";
    $conn->query($sql_update);
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Traer todos los pedidos ordenados del más reciente al más antiguo
$resultado_pedidos = $conn->query("SELECT * FROM pedidos ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel Servidor - Cafetería Digital</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .table-container { background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); padding: 20px; }
        .ticket-badge { font-family: monospace; font-weight: bold; background-color: #212529; color: white; padding: 4px 8px; border-radius: 5px; }
    </style>
</head>
<body class="bg-light py-4">

    <div class="container-fluid px-4">
        <div class="table-container">
            <h4 class="fw-bold text-dark mb-4">📋 Comandas y Órdenes Recibidas</h4>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Ticket</th>
                            <th>Cliente</th>
                            <th>Productos Solicitados</th>
                            <th>Total</th>
                            <th>Pago / Referencia</th>
                            <th>Estado</th>
                            <th>Acción</th>
                            <th class="text-center">Eliminar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if($resultado_pedidos && $resultado_pedidos->num_rows > 0): ?>
                            <?php while($row = $resultado_pedidos->fetch_assoc()): 
                                // Colores de los estados idénticos a tu diseño original
                                $status_badge = "bg-warning text-dark"; 
                                if($row['estado'] == 'Entregado') $status_badge = "bg-success text-white";
                            ?>
                            <tr>
                                <!-- TICKET -->
                                <td><span class="ticket-badge">#00<?php echo $row['id']; ?></span></td>
                                
                                <!-- CLIENTE -->
                                <td><span class="text-secondary fw-semibold">@<?php echo htmlspecialchars($row['cliente']); ?></span></td>
                                
                                <!-- PRODUCTOS -->
                                <td class="small font-monospace"><?php echo nl2br(htmlspecialchars($row['productos'])); ?></td>
                                
                                <!-- TOTAL -->
                                <td class="fw-bold text-success">$<?php echo number_format($row['total'], 2); ?></td>
                                
                                <!-- 💳 MÉTODO DE PAGO / REFERENCIA GENERADA -->
                                <td>
                                    <?php if(isset($row['metodo_pago']) && $row['metodo_pago'] == 'Tarjeta'): ?>
                                        <span class="badge bg-light text-success border border-success px-2 py-1">
                                            💳 Tarjeta (Pagado)
                                        </span>
                                    <?php else: ?>
                                        <div class="d-flex flex-column">
                                            <span class="badge bg-light text-danger border border-danger px-2 py-1 mb-1" style="width: fit-content; font-size: 0.75rem;">
                                                💵 Efectivo (Llevar a Caja)
                                            </span>
                                            <small class="text-muted font-monospace" style="font-size: 0.75rem; font-weight: bold;">
                                                Ref: <?php echo !empty($row['codigo_referencia']) ? htmlspecialchars($row['codigo_referencia']) : 'Sin código'; ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- ESTADO -->
                                <td>
                                    <span class="badge <?php echo $status_badge; ?> px-3 py-1 rounded-pill fw-bold">
                                        <?php echo $row['estado'] == 'Entregado' ? '✅ Entregado' : '⏳ En Preparación'; ?>
                                    </span>
                                </td>

                                <!-- ACCIÓN -->
                                <td>
                                    <?php if($row['estado'] != 'Entregado'): ?>
                                        <form action="" method="POST" class="m-0">
                                            <input type="hidden" name="id_pedido" value="<?php echo $row['id']; ?>">
                                            <input type="hidden" name="nuevo_estado" value="Entregado">
                                            <button type="submit" name="actualizar_estado" class="btn btn-sm btn-success rounded-pill px-3 fw-bold">
                                                Despachar Orden ☕
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <span class="text-muted small">Listo 🏁</span>
                                    <?php endif; ?>
                                </td>

                                <!-- 🗑️ BOTÓN DE ELIMINAR -->
                                <td class="text-center">
                                    <form action="" method="POST" class="m-0" onsubmit="return confirm('¿Segura que quieres borrar permanentemente este pedido?');">
                                        <input type="hidden" name="id_pedido" value="<?php echo $row['id']; ?>">
                                        <button type="submit" name="eliminar_pedido" class="btn btn-sm btn-outline-danger border-0 rounded-circle fw-bold" title="Eliminar comanda">
                                            🗑️
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">No hay comandas registradas.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>