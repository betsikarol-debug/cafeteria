<?php
// (Asegúrate de que este bloque de código se ejecute donde ya incluiste conexion.php y session_start())
$usuario_cliente = $_SESSION['usuario'];
$pedidos_cliente = $conn->query("SELECT * FROM pedidos WHERE cliente = '$usuario_cliente' ORDER BY id DESC LIMIT 5");
?>

<div class="card p-4 shadow-sm border-0 mt-5" style="border-radius: 15px; background: white;">
    <h4 class="fw-bold text-dark mb-3">🛵 Seguimiento de mis Pedidos en Vivo</h4>
    <p class="text-muted small">Revisa aquí si tu bebida ya está lista para que pases por ella a la barra.</p>
    
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Ticket</th>
                    <th>Detalle de Productos</th>
                    <th>Monto</th>
                    <th class="text-center">Estado de Preparación</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($pedidos_cliente->num_rows == 0): ?>
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">Aún no has realizado ningún pedido el día de hoy.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = $pedidos_cliente->fetch_assoc()): 
                        // Configuramos las alertas visuales para el cliente
                        $alerta_tipo = "alert-secondary";
                        $icono = "📥";
                        
                        if ($row['estado'] == 'En preparación') {
                            $alerta_tipo = "alert-warning text-dark";
                            $icono = "☕ El barista está preparando tu orden...";
                        } elseif ($row['estado'] == 'Listo para recoger') {
                            $alerta_tipo = "alert-info text-dark fw-bold animate-pulse";
                            $icono = "🎉 ¡Tu orden está lista! Pasa a recogerla";
                        } elseif ($row['estado'] == 'Entregado') {
                            $alerta_tipo = "alert-success text-white bg-success";
                            $icono = "💖 ¡Pedido entregado! Disfrútalo";
                        } else {
                            $icono = "⏳ " . $row['estado'];
                        }
                    ?>
                    <tr>
                        <td><strong>#<?php echo $row['id']; ?></strong></td>
                        <td class="small font-monospace"><?php echo nl2br(htmlspecialchars($row['productos'])); ?></td>
                        <td class="fw-bold">$<?php echo number_format($row['total'], 2); ?></td>
                        <td>
                            <div class="alert <?php echo $alerta_tipo; ?> text-center m-0 py-1 px-3 small rounded-pill fw-bold">
                                <?php echo $icono; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>