<?php
// Function to render the layout
function renderLayout($content, $pageTitle = 'Dashboard', $activePage = 'dashboard') {
    // Ensure session is started and user is logged in
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['user_id'])) {
        header("Location: login.php");
        exit();
    }

    $userRole = $_SESSION['user_role'] ?? 'general';
    $userName = $_SESSION['user_name'] ?? 'Usuario';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Event Agenda</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar">
        <div class="sidebar-header">
            <i class="fa-solid fa-calendar-check"></i>
            <span>EventAgenda</span>
        </div>
        <ul class="nav-links">
            <li class="nav-item">
                <a href="index.php" class="nav-link <?php echo $activePage === 'dashboard' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-house"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="clientes.php" class="nav-link <?php echo $activePage === 'clientes' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-users"></i>
                    <span>Clientes</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="empleados.php" class="nav-link <?php echo $activePage === 'empleados' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-user-tie"></i>
                    <span>Empleados</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="eventos.php" class="nav-link <?php echo $activePage === 'eventos' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-calendar-days"></i>
                    <span>Eventos</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="contratos.php" class="nav-link <?php echo $activePage === 'contratos' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-file-contract"></i>
                    <span>Contratos</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="facturas.php" class="nav-link <?php echo $activePage === 'facturas' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                    <span>Facturas</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="viajes.php" class="nav-link <?php echo $activePage === 'viajes' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-plane"></i>
                    <span>Viajes</span>
                </a>
            </li>
            
            <?php if ($userRole === 'admin'): ?>
            <li class="nav-item">
                <a href="settings.php" class="nav-link <?php echo $activePage === 'settings' ? 'active' : ''; ?>">
                    <i class="fa-solid fa-gear"></i>
                    <span>Configuración</span>
                </a>
            </li>
            <?php endif; ?>
        </ul>
        
        <div class="sidebar-footer" style="padding: 1rem; border-top: 1px solid #e5e7eb; margin-top: auto;">
            <a href="logout.php" class="nav-link" style="color: #ef4444;">
                <i class="fa-solid fa-right-from-bracket"></i>
                <span>Cerrar Sesión</span>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <main class="main-content">
        <header class="header">
            <h1 class="page-title"><?php echo $pageTitle; ?></h1>
            <div class="user-profile">
                <span style="font-weight: 500; color: #374151;"><?php echo $userName; ?></span>
                <span class="badge" style="margin-left: 0.5rem; background-color: #e5e7eb; color: #374151;"><?php echo ucfirst($userRole); ?></span>
            </div>
        </header>

        <div class="content-wrapper">
            <?php echo $content; ?>
        </div>
    </main>
</body>
</html>
<?php
}
?>
