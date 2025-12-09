<?php
require_once 'config/conexion.php';

session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Generate a simple ID or let DB handle it if auto_increment (schema says CVE_EMPLEADO is likely not auto_increment based on empleados.php logic where it asks for it, but let's see. 
    // In empleados.php user inputs CVE_EMPLEADO. For register, we should probably ask for it or generate it.
    // Let's ask for it for now to be consistent with empleados.php
    
    // $cve = $_POST['cve_empleado']; // Auto-increment
    $nombre = $_POST['nombre'];
    $apellidop = $_POST['apellidop'];
    $apellidom = $_POST['apellidom'];
    $email = $_POST['email'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $telefono = $_POST['telefono'];
    
    // Default values for other fields
    $rol = 'general';
    $salario = 0;
    $disponibilidad = 'Disponible';
    $curp = ''; // Optional in register? Or required? empleados.php says required. Let's add it.
    
    if ($password !== $confirm_password) {
        $message = 'Las contraseñas no coinciden';
        $messageType = 'danger';
    } else {
        // Check if email or cve already exists
        $check = $conn->query("SELECT * FROM EMPLEADOS WHERE EMAIL = '$email'");
        if ($check->num_rows > 0) {
            $message = 'El usuario o email ya existe';
            $messageType = 'danger';
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // We need to handle CURP as it is required in DB usually
            // For simplicity in this register form, I'll add a field for CURP
            $curp = $_POST['curp'];

            $sql = "INSERT INTO EMPLEADOS (NOMBRE, APELLIDOP, APELLIDOM, EMAIL, PASSWORD, TELEFONO, ROL, SALARIO, DISPONIBILIDAD, CURP) 
                    VALUES ('$nombre', '$apellidop', '$apellidom', '$email', '$hashed_password', '$telefono', '$rol', $salario, '$disponibilidad', '$curp')";
            
            if ($conn->query($sql)) {
                $message = 'Registro exitoso. Por favor inicia sesión.';
                $messageType = 'success';
                // Optional: redirect after few seconds
                header("refresh:2;url=login.php");
            } else {
                $message = 'Error al registrar: ' . $conn->error;
                $messageType = 'danger';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registro - Event Agenda</title>
    <link rel="stylesheet" href="style.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background-color: #f3f4f6;
            margin: 0;
            padding: 2rem 0;
        }
        .register-card {
            background: white;
            padding: 2rem;
            border-radius: 0.5rem;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            width: 100%;
            max-width: 600px;
        }
        .register-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        .register-header h1 {
            font-size: 1.5rem;
            color: #1f2937;
            margin-bottom: 0.5rem;
        }
        .message {
            padding: 0.75rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
            font-size: 0.875rem;
        }
        .message.danger { background-color: #fee2e2; color: #991b1b; }
        .message.success { background-color: #dcfce7; color: #166534; }
    </style>
</head>
<body>
    <div class="register-card">
        <div class="register-header">
            <h1>Crear Cuenta</h1>
            <p>Únete al equipo</p>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $messageType; ?>"><?php echo $message; ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-grid">
                <!-- CVE is auto-increment -->
                <div class="form-group">
                    <label class="form-label">CURP *</label>
                    <input type="text" name="curp" class="form-control" maxlength="18" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Nombre *</label>
                    <input type="text" name="nombre" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Apellido Paterno *</label>
                    <input type="text" name="apellidop" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Apellido Materno *</label>
                    <input type="text" name="apellidom" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Teléfono *</label>
                    <input type="text" name="telefono" class="form-control" required>
                </div>
                <div class="form-group" style="grid-column: span 2;">
                    <label class="form-label">Email *</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Contraseña *</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Confirmar Contraseña *</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
            </div>
            
            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 1.5rem;">Registrarse</button>
        </form>
        <div style="text-align: center; margin-top: 1rem;">
            <a href="login.php" style="color: #2563eb; text-decoration: none; font-size: 0.875rem;">¿Ya tienes cuenta? Inicia sesión</a>
        </div>
    </div>
</body>
</html>
