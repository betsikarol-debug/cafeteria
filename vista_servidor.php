<?php
include 'conexion.php';
session_start();
if(!isset($_SESSION['usuario']) || $_SESSION['rol'] != 'servidor') { header("Location: index.php"); exit(); }
// 🔔 CONTADOR DE PEDIDOS PENDIENTES
$pedidos_faltantes = $conn->query("SELECT COUNT(*) as total FROM pedidos WHERE estado != 'Entregado'")->fetch_assoc()['total'] ?? 0;
$mensaje_prod = "";
// ❌ LÓGICA: ELIMINAR PRODUCTO
if (isset($_GET['accion']) && $_GET['accion'] == 'eliminar_producto' && isset($_GET['id_prod'])) {
    $id_prod = intval($_GET['id_prod']);
    $conn->query("DELETE FROM productos WHERE id = $id_prod");
    header("Location: vista_servidor.php?mensaje=prod_eliminado");
    exit();
}

// ➕ LÓGICA: ACTUALIZAR STOCK
if (isset($_POST['actualizar_stock'])) {
    $id_prod = intval($_POST['id']);
    $nueva_cant = intval($_POST['cantidad']);
    $conn->query("UPDATE productos SET cantidad = $nueva_cant WHERE id = $id_prod");
    header("Location: vista_servidor.php");
    exit();
}
// ❌ LÓGICA: ELIMINAR PRODUCTO
if (isset($_GET['accion']) && $_GET['accion'] == 'eliminar_producto' && isset($_GET['id_prod'])) {
    $id_prod = intval($_GET['id_prod']);
    $conn->query("DELETE FROM productos WHERE id = $id_prod");
    header("Location: vista_servidor.php?mensaje=prod_eliminado");
    exit();
}

// ➕ LÓGICA: ACTUALIZAR STOCK
if (isset($_POST['actualizar_stock'])) {
    $id_prod = intval($_POST['id']);
    $nueva_cant = intval($_POST['cantidad']);
    $conn->query("UPDATE productos SET cantidad = $nueva_cant WHERE id = $id_prod");
    header("Location: vista_servidor.php");
    exit();
}
// ❌ LÓGICA NUEVA: ELIMINAR UN PEDIDO DEL SISTEMA PERMANENTEMENTE
if (isset($_GET['accion']) && $_GET['accion'] == 'eliminar' && isset($_GET['id_pedido'])) {
    $id_p = intval($_GET['id_pedido']);
    $sql_delete = "DELETE FROM pedidos WHERE id = $id_p";
    $conn->query($sql_delete);
    header("Location: vista_servidor.php?mensaje=pedido_eliminado");
    exit();
}

// ☕ LÓGICA EXISTENTE: CAMBIAR ESTADO DEL PEDIDO A ENTREGADO
if (isset($_GET['accion']) && $_GET['accion'] == 'entregar' && isset($_GET['id_pedido'])) {
    $id_p = intval($_GET['id_pedido']);
    $sql_update = "UPDATE pedidos SET estado = 'Entregado' WHERE id = $id_p";
    $conn->query($sql_update);
    header("Location: vista_servidor.php");
    exit();
}

// Alertas de eliminación de usuarios y pedidos
$alerta_usuario = "";
if (isset($_GET['mensaje']) && $_GET['mensaje'] == 'usuario_eliminado') {
    $alerta_usuario = "<div class='alert alert-success py-1 small text-center'>🗑️ Usuario eliminado correctamente.</div>";
}
if (isset($_GET['mensaje']) && $_GET['mensaje'] == 'pedido_eliminado') {
    $alerta_usuario = "<div class='alert alert-danger py-1 small text-center'>🗑️ Comanda eliminada correctamente de la base de datos.</div>";
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['agregar_producto'])) {
    $nombre = $_POST['nombre']; $precio = $_POST['precio']; $descripcion = $_POST['descripcion']; $imagen = $_POST['imagen'];
    if(!empty($nombre) && !empty($precio) && !empty($descripcion) && !empty($imagen)) {
        $sql = "INSERT INTO productos (nombre, precio, descripcion, imagen) VALUES ('$nombre', '$precio', '$descripcion', '$imagen')";
        if($conn->query($sql)) { $mensaje_prod = "✅ ¡Producto agregado con éxito al menú!"; }
    }
}

// Contadores de usuarios y caja chica
$cant_clientes = 0; $cant_servidores = 0;
$sql_usuarios = "SELECT rol, COUNT(*) as total FROM usuarios GROUP BY rol";
$res_usuarios = $conn->query($sql_usuarios);
if($res_usuarios) {
    while($row = $res_usuarios->fetch_assoc()) {
        if($row['rol'] == 'cliente') $cant_clientes = $row['total'];
        if($row['rol'] == 'servidor') $cant_servidores = $row['total'];
    }
}

$total_ingresos = 0; $total_pedidos_vividos = 0;
$sql_ventas = "SELECT COUNT(*) as total_pedidos, SUM(total) as gran_total FROM pedidos";
$res_ventas = $conn->query($sql_ventas);
if($res_ventas) {
    $datos_ventas = $res_ventas->fetch_assoc();
    $total_pedidos_vividos = $datos_ventas['total_pedidos'];
    $total_ingresos = $datos_ventas['gran_total'] ?? 0;
}

$lista_usuarios = $conn->query("SELECT id, usuario, rol FROM usuarios ORDER BY rol DESC, usuario ASC");
$productos = $conn->query("SELECT * FROM productos ORDER BY id DESC");
$encuestas = $conn->query("SELECT * FROM encuestas ORDER BY fecha DESC");

// Traer comanda de pedidos (Primero los que están en preparación/pendientes, luego los Entregados)
$todos_los_pedidos = $conn->query("SELECT * FROM pedidos ORDER BY FIELD(estado, 'En preparación', 'Pendiente de Pago', 'Entregado'), fecha DESC");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel de Control - Servidor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>.alerta-pulso { 
    animation: pulso 2s infinite; 
}
@keyframes pulso { 
    0% { transform: scale(1); } 
    50% { transform: scale(1.03); box-shadow: 0 4px 20px rgba(220, 53, 69, 0.4); } 
    100% { transform: scale(1); } 
}
        .navbar-server { background-color: #212529; }
        .card-custom { border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .table-responsive { background: white; border-radius: 12px; padding: 15px; box-shadow: 0 4px 15px rgba(0,0,0,0.05); }
        .card-stats { border: none; border-radius: 12px; color: white; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
    </style>
</head>
<body class="bg-light">
    <nav class="navbar navbar-dark navbar-server shadow-sm mb-4">
        <div class="container">
            <span class="navbar-brand mb-0 h1 fw-bold">⚙️ Panel Servidor (Administrador)</span>
            <div class="d-flex gap-2">
                <a href="vista_cliente.php" class="btn btn-info btn-sm rounded-pill fw-bold text-dark px-3">👁️ Ver Vista Cliente</a>
                <a href="logout.php" class="btn btn-outline-danger btn-sm rounded-pill">Cerrar Sesión</a>
            </div>
        </div>
    </nav>

    <div class="container">
        <?php if($alerta_usuario != "") echo $alerta_usuario; ?>

        <div class="row mb-4">
            <div class="col-md-3 col-sm-6 mb-3"><div class="card card-stats p-3 bg-primary"><div class="d-flex justify-content-between align-items-center"><div><h6 class="text-uppercase fw-semibold small opacity-75">Clientes</h6><h3 class="fw-bold mb-0"><?php echo $cant_clientes; ?></h3></div><div class="fs-2">👥</div></div></div></div>
            <div class="col-md-3 col-sm-6 mb-3"><div class="card card-stats p-3 bg-dark"><div class="d-flex justify-content-between align-items-center"><div><h6 class="text-uppercase fw-semibold small opacity-75">Staff/Admins</h6><h3 class="fw-bold mb-0"><?php echo $cant_servidores; ?></h3></div><div class="fs-2">🛠️</div></div></div></div>
            <div class="col-md-3 col-sm-6 mb-3"><div class="card card-stats p-3 bg-warning text-dark"><div class="d-flex justify-content-between align-items-center"><div><h6 class="text-uppercase fw-semibold small opacity-75">Pedidos Totales</h6><h3 class="fw-bold mb-0"><?php echo $total_pedidos_vividos; ?></h3></div><div class="fs-2">📦</div></div></div></div>
            <div class="col-md-3 col-sm-6 mb-3"><div class="card card-stats p-3 bg-success"><div class="d-flex justify-content-between align-items-center"><div><h6 class="text-uppercase fw-semibold small opacity-75">Caja Total ($)</h6><h3 class="fw-bold mb-0">$<?php echo number_format($total_ingresos, 2); ?></h3></div><div class="fs-2">💵</div></div></div></div>
        </div>
<div class="row mb-4">
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 <?php echo ($pedidos_faltantes > 0) ? 'bg-danger text-white alerta-pulso' : 'bg-light'; ?>">
            <h6 class="mb-0">⚠️ Pedidos Pendientes</h6>
            <h3 class="fw-bold mb-0"><?php echo $pedidos_faltantes; ?></h3>
        </div>
    </div>
</div>
        <h3 class="fw-bold text-dark mb-3">📋 Comandas y Órdenes Recibidas</h3>
        <div class="table-responsive mb-5" style="max-height: 420px; overflow-y: auto;">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead class="table-info sticky-top">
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
                    <?php if($todos_los_pedidos->num_rows == 0): ?>
                        <tr><td colspan="8" class="text-center text-muted py-3">No hay compras registradas en el sistema todavía.</td></tr>
                    <?php endif; ?>
                    <?php while($p_row = $todos_los_pedidos->fetch_assoc()): ?>
                    <tr class="<?php echo ($p_row['estado'] == 'Entregado') ? 'table-light opacity-75' : ''; ?>">
                        <td><span class="badge bg-dark">#00<?php echo $p_row['id']; ?></span></td>
                        <td><strong class="text-secondary">@<?php echo htmlspecialchars($p_row['cliente']); ?></strong></td>
                        <td class="small fw-semibold text-wrap" style="max-width: 250px;"><?php echo nl2br(htmlspecialchars($p_row['productos'])); ?></td>
                        <td class="text-success fw-bold">$<?php echo number_format($p_row['total'], 2); ?></td>
                        
                        <td>
                            <?php if(isset($p_row['metodo_pago']) && $p_row['metodo_pago'] == 'Tarjeta'): ?>
                                <span class="badge bg-light text-success border border-success px-2 py-1">
                                     💳 Tarjeta (Pagado)
                                </span>
                            <?php else: ?>
                                <div class="d-flex flex-column">
                                    <span class="badge bg-light text-danger border border-danger px-2 py-0 mb-1" style="width: fit-content; font-size: 0.7rem;">
                                        💵 Efectivo
                                    </span>
                                    <small class="text-muted font-monospace" style="font-size: 0.75rem; font-weight: bold;">
                                        Ref: <?php echo !empty($p_row['codigo_referencia']) ? htmlspecialchars($p_row['codigo_referencia']) : 'Caja'; ?>
                                    </small>
                                </div>
                            <?php endif; ?>
                        </td>

                        <td>
                            <?php if($p_row['estado'] != 'Entregado'): ?>
                                <span class="badge bg-warning text-dark">⏳ En Preparación</span>
                            <?php else: ?>
                                <span class="badge bg-success">✅ Entregado</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($p_row['estado'] != 'Entregado'): ?>
                                <a href="vista_servidor.php?accion=entregar&id_pedido=<?php echo $p_row['id']; ?>" class="btn btn-xs btn-success fw-bold py-1 px-2 rounded-pill small" style="font-size: 0.8rem;">Despachar Orden ☕</a>
                            <?php else: ?>
                                <span class="text-muted small">Listo </span>
                            <?php endif; ?>
                        </td>

                        <td class="text-center">
                            <a href="vista_servidor.php?accion=eliminar&id_pedido=<?php echo $p_row['id']; ?>" class="btn btn-sm btn-outline-danger border-0 rounded-circle fw-bold py-0 px-2" title="Eliminar comanda" onclick="return confirm('¿Segura que quieres borrar permanentemente esta comanda de la base de datos?');">
                                🗑️
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="row mb-5">
            <div class="col-md-12">
                <h3 class="fw-bold text-dark mb-3">👤 Usuarios Registrados</h3>
                <div class="table-responsive" style="max-height: 180px; overflow-y: auto;">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-secondary sticky-top"><tr><th>ID</th><th>Usuario</th><th>Rol</th><th>Acción</th></tr></thead>
                        <tbody>
                            <?php while($user_row = $lista_usuarios->fetch_assoc()): ?>
                            <tr>
                                <td><span class="text-muted small">#<?php echo $user_row['id']; ?></span></td>
                                <td><strong>@<?php echo htmlspecialchars($user_row['usuario']); ?></strong></td>
                                <td><?php echo ($user_row['rol'] == 'servidor') ? '<span class="badge bg-dark">🛠️ Servidor</span>' : '<span class="badge bg-primary">👥 Cliente</span>'; ?></td>
                                <td><a href="eliminar_usuario.php?id=<?php echo $user_row['id']; ?>" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-pill" onclick="return confirm('¿Borrar usuario?');">🗑️ Borrar</a></td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-md-12">
                <div class="card card-custom p-4 bg-white">
                    <h4 class="fw-bold text-dark mb-3">➕ Registrar Nuevo Producto al Menú</h4>
                    <?php if($mensaje_prod != ""): ?><div class="alert alert-info py-2"><?php echo $mensaje_prod; ?></div><?php endif; ?>
                    <form action="" method="POST" class="row g-3">
                        <div class="col-md-4"><label class="form-label fw-semibold">Nombre</label><input type="text" name="nombre" class="form-control" required></div>
                        <div class="col-md-2"><label class="form-label fw-semibold">Precio ($)</label><input type="number" step="0.01" name="precio" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label fw-semibold">URL Imagen</label><input type="url" name="imagen" class="form-control" required></div>
                        <div class="col-12"><label class="form-label fw-semibold">Descripción</label><textarea name="descripcion" class="form-control" rows="2" required></textarea></div>
                        <div class="col-12 text-end"><button type="submit" name="agregar_producto" class="btn btn-success fw-bold px-4 rounded-pill">Guardar</button></div>
                    </form>
                </div>
            </div>
        </div>

        <h3 class="fw-bold text-dark mb-3">📦 Control de Inventario</h3>
        <div class="table-responsive mb-5">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
    <tr>
        <th>ID</th><th>Imagen</th><th>Nombre</th><th>Precio</th><th>Stock</th><th>Acción</th>
    </tr>
</thead>
               <tbody>
    <?php while($prod = $productos->fetch_assoc()): ?>
    <tr>
        <td><strong>#<?php echo $prod['id']; ?></strong></td>
        <td><img src="<?php echo $prod['imagen']; ?>" style="width: 40px; border-radius: 5px;"></td>
        <td><?php echo $prod['nombre']; ?></td>
        <td class="text-success fw-bold">$<?php echo number_format($prod['precio'], 2); ?></td>

        <td>
            <form action="" method="POST" class="d-flex gap-1">
                <input type="hidden" name="id" value="<?php echo $prod['id']; ?>">
                <input type="number" name="cantidad" value="<?php echo $prod['cantidad']; ?>" class="form-control form-control-sm" style="width: 60px;">
                <button type="submit" name="actualizar_stock" class="btn btn-sm btn-primary">✅</button>
            </form>
        </td>

        <td>
            <a href="vista_servidor.php?accion=eliminar_producto&id_prod=<?php echo $prod['id']; ?>" 
               class="btn btn-sm btn-outline-danger" 
               onclick="return confirm('¿Segura que quieres borrar este producto?');">🗑️</a>
        </td>
    </tr>
    <?php endwhile; ?>
</tbody>
            </table>
        </div>

        <h3 class="fw-bold text-dark mb-3">📈 Resultados de Encuestas</h3>
        <div class="table-responsive mb-5">
            <table class="table table-striped align-middle">
                <thead class="table-warning text-dark"><tr><th>Cliente</th><th>Calificación</th><th>Comentarios</th><th>Fecha</th></tr></thead>
                <tbody>
                    <?php while($enc = $encuestas->fetch_assoc()): ?>
                    <tr>
                        <td class="fw-bold text-secondary">@<?php echo htmlspecialchars($enc['cliente']); ?></td>
                        <td><span class="badge bg-dark px-2 py-1"><?php echo str_repeat("⭐", $enc['calificacion']); ?></span></td>
                        <td>"<?php echo htmlspecialchars($enc['comentarios']); ?>"</td>
                        <td class="text-muted small"><?php echo $enc['fecha']; ?></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    </div>
</body>
</html>