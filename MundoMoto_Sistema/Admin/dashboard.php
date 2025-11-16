<?php
// admin/dashboard.php (CON CONEXIÓN REAL A LA BASE DE DATOS)

// **PASO CRÍTICO: Incluir el chequeo de seguridad**
require_once 'security_check.php';

// Incluir configuración de la base de datos
require_once '../includes/db_config.php';
$page_title = "Panel de Administración";

$valor_inventario_total = 0;
try {
    // Calcular (precio_venta * stock) de todos los productos
    $sql_inventario = "SELECT SUM(precio_venta * stock) AS valor_total FROM productos";
    $stmt_inventario = $pdo->query($sql_inventario);
    $valor_inventario_total = $stmt_inventario->fetchColumn();
} catch (\PDOException $e) {
    // Manejar error silenciosamente o registrar
}

// --- LÓGICA: Productos Más Vendidos (Últimos 3 meses) ---
$datos_grafico = ['labels' => [], 'data' => []];
$fecha_limite = date('Y-m-d H:i:s', strtotime('-3 months'));

try {
    // Consulta: Sumar la cantidad vendida por producto en detalle_orden
    // Filtrar por fecha de orden en los últimos 3 meses
    // Unir con la tabla productos para obtener el nombre
    $sql_ventas = "
        SELECT 
            p.nombre, 
            SUM(do.cantidad) AS cantidad_vendida
        FROM detalle_orden do
        JOIN productos p ON do.id_producto = p.id_producto
        JOIN ordenes o ON do.id_order = o.id_order
        WHERE o.fecha_orden >= :fecha_limite
        GROUP BY p.nombre
        ORDER BY cantidad_vendida DESC
        LIMIT 10
    ";
    
    $stmt_ventas = $pdo->prepare($sql_ventas);
    $stmt_ventas->execute([':fecha_limite' => $fecha_limite]);
    $ventas_data = $stmt_ventas->fetchAll(PDO::FETCH_ASSOC);

    // Formatear datos para el gráfico
    foreach ($ventas_data as $row) {
        $datos_grafico['labels'][] = htmlspecialchars($row['nombre']);
        $datos_grafico['data'][] = (int)$row['cantidad_vendida'];
    }

} catch (\PDOException $e) {
    // Manejar error silenciosamente
}

$ganancias_ult_mes = 0;
$fecha_hace_30_dias = date('Y-m-d H:i:s', strtotime('-30 days'));

try {
    // Sumar el total de las órdenes CERRADAS (Completado/Entregado) en los últimos 30 días
    $sql_ganancias = "
        SELECT SUM(total) AS ganancias 
        FROM ordenes 
        WHERE fecha_orden >= :fecha_limite 
        AND estado IN ('Completado', 'Entregado')
    ";
    
    $stmt_ganancias = $pdo->prepare($sql_ganancias);
    $stmt_ganancias->execute([':fecha_limite' => $fecha_hace_30_dias]);
    $ganancias_ult_mes = $stmt_ganancias->fetchColumn();
    
} catch (\PDOException $e) {
    // Manejo de errores
}

// --- NUEVA LÓGICA: Ganancias Totales (Últimos 12 Meses) ---
$ganancias_ult_anho = 0;
$fecha_hace_365_dias = date('Y-m-d H:i:s', strtotime('-12 months'));

try {
    // Sumar el total de las órdenes CERRADAS (Completado/Entregado) en los últimos 12 meses
    $sql_ganancias_anho = "
        SELECT SUM(total) AS ganancias 
        FROM ordenes 
        WHERE fecha_orden >= :fecha_limite 
        AND estado IN ('Completado', 'Entregado')
    ";
    
    $stmt_ganancias_anho = $pdo->prepare($sql_ganancias_anho);
    $stmt_ganancias_anho->execute([':fecha_limite' => $fecha_hace_365_dias]);
    $ganancias_ult_anho = $stmt_ganancias_anho->fetchColumn();
    
} catch (\PDOException $e) {
    // Manejo de errores
}

// --- LÓGICA: Tendencia de Ganancias Mensuales (Últimos 12 Meses) ---
$datos_tendencia = ['labels' => [], 'data' => []];
$meses = []; // Array para almacenar las etiquetas de los últimos 12 meses

try {
    // 1. Obtener los totales de ganancias agrupados por mes/año
    $sql_tendencia = "
        SELECT 
            DATE_FORMAT(fecha_orden, '%Y-%m') AS mes_orden,
            SUM(total) AS total_ganado
        FROM ordenes 
        WHERE estado IN ('Completado', 'Entregado') 
        AND fecha_orden >= DATE_SUB(NOW(), INTERVAL 12 MONTH)
        GROUP BY mes_orden
        ORDER BY mes_orden ASC
    ";
    
    $stmt_tendencia = $pdo->query($sql_tendencia);
    $resultados_db = $stmt_tendencia->fetchAll(PDO::FETCH_KEY_PAIR); // ['YYYY-MM' => total_ganado]

    // 2. Generar los últimos 12 meses y rellenar con datos de la DB
    for ($i = 11; $i >= 0; $i--) {
        $fecha = strtotime("-$i months");
        $etiqueta = date('M Y', $fecha); // Ej: Oct 2025
        $clave_db = date('Y-m', $fecha); // Ej: 2025-10
        
        $ganancia = $resultados_db[$clave_db] ?? 0.00;
        
        $datos_tendencia['labels'][] = $etiqueta;
        $datos_tendencia['data'][] = round($ganancia, 2);
    }

} catch (\PDOException $e) {
    // Manejo de errores
}

$stats = [
    'total_pedidos' => 0,
    'pedidos_pendientes' => 0,
    'ganancias_totales' => 0.00,
    'usuarios_registrados' => 0,
];

try {
    // 1. Total de Pedidos y Ganancias Totales (de la tabla ORDENES)
    $sql_orders = "SELECT 
                        COUNT(id_order) AS total_pedidos, 
                        COALESCE(SUM(CASE WHEN estado = 'Completado' THEN total ELSE 0 END), 0.00) AS ganancias_totales
                    FROM ordenes";
        $stmt_orders = $pdo->query($sql_orders);
        $order_stats = $stmt_orders->fetch(PDO::FETCH_ASSOC);

        // 2. Asignación Robusta en PHP
        if ($order_stats) {
            // Usamos la función floatval() para convertir de manera segura a un número de punto flotante.
            $stats['total_pedidos'] = intval($order_stats['total_pedidos']);
            $stats['ganancias_totales'] = floatval($order_stats['ganancias_totales']);
        }

        // 3. Pedidos Pendientes (estado que no es Completado ni Cancelado)
        $sql_pending = "SELECT COUNT(id_order) AS pedidos_pendientes
                        FROM ordenes
                        WHERE estado NOT IN ('Completado', 'Cancelado')";
        $stmt_pending = $pdo->query($sql_pending);
        $stats['pedidos_pendientes'] = intval($stmt_pending->fetchColumn()); // intval() garantiza un entero

        // 4. Usuarios Registrados (de la tabla USUARIOS)
        $sql_users = "SELECT COUNT(id_usuario) FROM usuarios";
        $stmt_users = $pdo->query($sql_users);
        $stats['usuarios_registrados'] = intval($stmt_users->fetchColumn());

    } catch (\PDOException $e) {
        // Manejo de error de conexión o consulta
        $error_db = "Error al obtener estadísticas de la base de datos: " . $e->getMessage();
    }

// Incluir el header específico del administrador
require_once '../includes/admin_header.php'; 
?>

<div class="admin-main-content container">
    <h1 class="page-header"><?php echo $page_title; ?></h1>
    <p>Bienvenido al panel de control, <?php echo htmlspecialchars($_SESSION['user_name']); ?>.</p>
    
    <?php if (isset($error_db)): ?>
        <div class="alert alert-danger"><?php echo $error_db; ?></div>
    <?php endif; ?>

    <div class="admin-stats-grid">
        
        

        <div class="stat-card">
            <h2>💸 Ganancias (Últimos 12 Meses)</h2>
            <p style="color: green;">$<?php echo number_format($ganancias_ult_anho, 2, '.', ','); ?></p>
        </div>

        <div class="stat-card">
            <h2>📈 Ganancias (Últimos 30 Días)</h2>
            <p style="color: green;">$<?php echo number_format($ganancias_ult_mes, 2, '.', ','); ?></p>
        </div>
        
        <div class="stat-card">
            <h2>🛒 Total de Pedidos</h2>
            <p><?php echo number_format($stats['total_pedidos']); ?></p>
        </div>
        
        <div class="stat-card">
            <h2>📦 Pedidos Pendientes</h2>
            <p style="color: #ffc107;"><?php echo number_format($stats['pedidos_pendientes']); ?></p>
        </div>
        
        <div class="stat-card">
            <h2>🧑‍🤝‍🧑 Usuarios Registrados</h2>
            <p><?php echo number_format($stats['usuarios_registrados']); ?></p>
        </div>

        <div class="stat-card">
            <h2>💰 Valor Total del Inventario</h2>
            <p>$<?php echo number_format($valor_inventario_total, 2, '.', ','); ?></p>
            
        </div>
    </div>

    <div class="row" style="margin-top: 30px;">
    <div class="card" style="padding: 20px; background-color: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); width: 100%;">
        <h3>Ventas: Top 10 Productos Más Vendidos (Últimos 3 Meses)</h3>
        
        <div style="height: 400px; width: 100%;">
            <canvas id="ventasChart"></canvas>
        </div>
        
    </div>
</div>

<div class="row" style="margin-top: 30px;">
    <div class="card" style="padding: 20px; background-color: white; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); width: 100%;">
        <h3>Tendencia de Ganancias (Últimos 12 Meses)</h3>
        
        <div style="height: 400px; width: 100%;">
            <canvas id="gananciasChart"></canvas>
        </div>
        
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // ... Código del gráfico de Top 10 Productos (ventasChart) ...

    // --- NUEVO GRÁFICO: Tendencia de Ganancias ---
    const ctxGanancias = document.getElementById('gananciasChart');
    const datosGanancias = <?php echo json_encode($datos_tendencia); ?>;

    new Chart(ctxGanancias, {
        type: 'line', // Gráfico de línea para tendencia
        data: {
            labels: datosGanancias.labels,
            datasets: [{
                label: 'Ganancia Mensual ($)',
                data: datosGanancias.data,
                backgroundColor: 'rgba(40, 167, 69, 0.5)', // Color verde
                borderColor: 'rgba(40, 167, 69, 1)',
                borderWidth: 2,
                tension: 0.4, // Curva suave
                fill: true
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    title: {
                        display: true,
                        text: 'Monto en $'
                    }
                }
            }
        }
    });
});
</script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('ventasChart');
    
    const chartData = <?php echo json_encode($datos_grafico); ?>;

    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: chartData.labels,
            datasets: [{
                label: 'Unidades Vendidas',
                data: chartData.data,
                backgroundColor: 'rgba(54, 162, 235, 0.5)',
                borderColor: 'rgba(54, 162, 235, 1)',
                borderWidth: 1
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            indexAxis: 'y', // Convertir a gráfico de barras horizontales
            scales: {
                x: {
                    beginAtZero: true
                }
            }
        }
    });
});



</script>
    
    <hr>
    
    <h3>Acciones Rápidas</h3>
    <div class="admin-quick-links">
        <a href="user_list.php" class="btn btn-primary">Gestionar Usuarios</a>
        <a href="product_form.php" class="btn btn-success">Añadir Nuevo Producto</a>
        <a href="order_list.php" class="btn btn-info">Ver Pedidos</a>
    </div>

</div>



<?php 
require_once '../includes/footer.php'; 
?>