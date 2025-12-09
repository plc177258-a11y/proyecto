<?php
require_once 'config/conexion.php';
require_once 'layout.php';

// Fetch summary data
$stats = [
    'clientes' => 0,
    'empleados' => 0,
    'eventos' => 0,
    'contratos' => 0,
    'facturas' => 0,
    'viajes' => 0
];

try {
    $result = $conn->query("SELECT COUNT(*) as count FROM CLIENTES");
    if ($result) $stats['clientes'] = $result->fetch_assoc()['count'];

    $result = $conn->query("SELECT COUNT(*) as count FROM EMPLEADOS");
    if ($result) $stats['empleados'] = $result->fetch_assoc()['count'];

    $result = $conn->query("SELECT COUNT(*) as count FROM EVENTOS");
    if ($result) $stats['eventos'] = $result->fetch_assoc()['count'];

    $result = $conn->query("SELECT COUNT(*) as count FROM CONTRATO");
    if ($result) $stats['contratos'] = $result->fetch_assoc()['count'];

    $result = $conn->query("SELECT COUNT(*) as count FROM FACTURA");
    if ($result) $stats['facturas'] = $result->fetch_assoc()['count'];

    $result = $conn->query("SELECT COUNT(*) as count FROM VIAJE");
    if ($result) $stats['viajes'] = $result->fetch_assoc()['count'];

} catch (Exception $e) {
    // Handle error silently or log it
}

// Start buffering content
ob_start();
?>

<div class="dashboard-grid">
    <div class="stat-card">
        <div class="stat-icon">
            <i class="fa-solid fa-users"></i>
        </div>
        <div class="stat-info">
            <h3>Clientes</h3>
            <p><?php echo $stats['clientes']; ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fa-solid fa-user-tie"></i>
        </div>
        <div class="stat-info">
            <h3>Empleados</h3>
            <p><?php echo $stats['empleados']; ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fa-solid fa-calendar-days"></i>
        </div>
        <div class="stat-info">
            <h3>Eventos</h3>
            <p><?php echo $stats['eventos']; ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fa-solid fa-file-contract"></i>
        </div>
        <div class="stat-info">
            <h3>Contratos</h3>
            <p><?php echo $stats['contratos']; ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fa-solid fa-file-invoice-dollar"></i>
        </div>
        <div class="stat-info">
            <h3>Facturas</h3>
            <p><?php echo $stats['facturas']; ?></p>
        </div>
    </div>

    <div class="stat-card">
        <div class="stat-icon">
            <i class="fa-solid fa-plane"></i>
        </div>
        <div class="stat-info">
            <h3>Viajes</h3>
            <p><?php echo $stats['viajes']; ?></p>
        </div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Bienvenido al Sistema de Gestión de Eventos</h2>
    </div>
    <div class="card-body">
        <p>Utiliza el menú lateral para navegar entre las diferentes secciones del sistema.</p>
    </div>
</div>

<?php
$content = ob_get_clean();
renderLayout($content, 'Dashboard', 'dashboard');
?>
