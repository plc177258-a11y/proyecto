<?php
require_once 'config/conexion.php';
require_once 'layout.php';

$message = '';
$messageType = '';

// Handle Delete
if (isset($_GET['eliminar'])) {
    $cve = $conn->real_escape_string($_GET['eliminar']);
    $sql = "DELETE FROM CLIENTES WHERE CVE_CLIENTES = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $cve);
    
    if ($stmt->execute()) {
        $message = 'Cliente eliminado exitosamente';
        $messageType = 'success';
    } else {
        $message = 'Error al eliminar: ' . $conn->error;
        $messageType = 'danger';
    }
    $stmt->close();
}

// Handle Create/Update
$editando = false;
$datos_edit = null;

if (isset($_GET['editar'])) {
    $editando = true;
    $cve_edit = $conn->real_escape_string($_GET['editar']);
    $sql = "SELECT * FROM CLIENTES WHERE CVE_CLIENTES = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $cve_edit);
    $stmt->execute();
    $result = $stmt->get_result();
    $datos_edit = $result->fetch_assoc();
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cve = isset($_POST['cve_clientes']) ? $conn->real_escape_string($_POST['cve_clientes']) : null;
    $cve_direccion = !empty($_POST['cve_direccion']) ? $conn->real_escape_string($_POST['cve_direccion']) : NULL;
    $nombre = $conn->real_escape_string($_POST['nombre']);
    $apellidom = $conn->real_escape_string($_POST['apellidom']);
    $apellidop = $conn->real_escape_string($_POST['apellidop']);
    $curp = $conn->real_escape_string($_POST['curp']);
    $precio = floatval($_POST['precio']);
    $telefono = intval($_POST['telefono']);
    
    if (isset($_POST['actualizar'])) {
        $sql = "UPDATE CLIENTES SET 
                CVE_DIRECCION_EVENTO = ?,
                NOMBRE = ?,
                APELLIDOM = ?,
                APELLIDOP = ?,
                CURP = ?,
                PRECIO = ?,
                NUMERO_TELEFONICO = ?
                WHERE CVE_CLIENTES = ?";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssdis", $cve_direccion, $nombre, $apellidom, $apellidop, $curp, $precio, $telefono, $cve);
        
        if ($stmt->execute()) {
            $message = 'Cliente actualizado exitosamente';
            $messageType = 'success';
            $editando = false;
            $datos_edit = null;
            header("Location: clientes.php");
            exit;
        } else {
            $message = 'Error al actualizar: ' . $conn->error;
            $messageType = 'danger';
        }
        $stmt->close();
    } else {

            // Check removed as ID is auto-increment
            $sql = "INSERT INTO CLIENTES (CVE_DIRECCION_EVENTO, NOMBRE, APELLIDOM, APELLIDOP, CURP, PRECIO, NUMERO_TELEFONICO) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("sssssdi", $cve_direccion, $nombre, $apellidom, $apellidop, $curp, $precio, $telefono);
            
            if ($stmt->execute()) {
                $message = 'Cliente registrado exitosamente';
                $messageType = 'success';
            } else {
                $message = 'Error al registrar: ' . $conn->error;
                $messageType = 'danger';
            }
            $stmt->close();

        // $check_stmt->close();
    }
}

// Fetch available COLONIA for dropdown
$sql_colonias = "SELECT CVE_COLONIA, CALLE, CP FROM COLONIAS ORDER BY CVE_COLONIA";
$result_colonias = $conn->query($sql_colonias);

// Fetch All Clients with JOIN to get address info
$sql = "SELECT c.*, col.CALLE, col.CP 
        FROM CLIENTES c
        LEFT JOIN COLONIAS col ON c.CVE_DIRECCION_EVENTO = col.CVE_COLONIA
        ORDER BY c.CVE_CLIENTES";
$resultado = $conn->query($sql);

ob_start();
?>

<?php if ($message): ?>
    <div class="card" style="background-color: <?php echo $messageType === 'success' ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo $messageType === 'success' ? '#166534' : '#991b1b'; ?>; padding: 1rem; margin-bottom: 1rem;">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?php echo $editando ? "Editar Cliente" : "Nuevo Cliente"; ?></h2>
    </div>
    <form method="POST">
        <div class="form-grid">
            <?php if ($editando): ?>
            <div class="form-group">
                <label class="form-label">Clave Cliente</label>
                <input type="text" name="cve_clientes" class="form-control"
                       value="<?php echo $datos_edit['CVE_CLIENTES']; ?>" readonly>
            </div>
            <?php endif; ?>
            
            <div class="form-group">
                <label class="form-label">Dirección (Colonia)</label>
                <select name="cve_direccion" class="form-control">
                    <option value="">-- Seleccionar Colonia --</option>
                    <?php 
                    $result_colonias->data_seek(0); // Reset pointer
                    while($colonia = $result_colonias->fetch_assoc()): 
                    ?>
                        <option value="<?php echo htmlspecialchars($colonia['CVE_COLONIA']); ?>"
                                <?php echo ($editando && $datos_edit['CVE_DIRECCION_EVENTO'] == $colonia['CVE_COLONIA']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($colonia['CVE_COLONIA'] . ' - ' . $colonia['CALLE'] . ' (CP: ' . $colonia['CP'] . ')'); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="form-label">Nombre * (max 20 caracteres)</label>
                <input type="text" name="nombre" class="form-control" maxlength="20"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['NOMBRE']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Apellido Paterno * (max 20 caracteres)</label>
                <input type="text" name="apellidop" class="form-control" maxlength="20"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['APELLIDOP']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Apellido Materno * (max 20 caracteres)</label>
                <input type="text" name="apellidom" class="form-control" maxlength="20"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['APELLIDOM']) : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">CURP * (18 caracteres)</label>
                <input type="text" name="curp" class="form-control" maxlength="20" pattern="[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['CURP']) : ''; ?>" 
                       placeholder="AAAA000000HAAAAA00" required>
                <small style="color: #6b7280; font-size: 0.875rem;">Formato: 4 letras, 6 números, H/M, 5 letras, 2 dígitos</small>
            </div>
            
            <div class="form-group">
                <label class="form-label">Precio * (8 dígitos, 2 decimales)</label>
                <input type="number" step="0.01" name="precio" class="form-control" min="0" max="999999.99"
                       value="<?php echo $editando ? $datos_edit['PRECIO'] : ''; ?>" required>
            </div>
            
            <div class="form-group">
                <label class="form-label">Teléfono * (10 dígitos)</label>
                <input type="tel" name="telefono" class="form-control" pattern="[0-9]{10}" maxlength="10"
                       value="<?php echo $editando ? $datos_edit['NUMERO_TELEFONICO'] : ''; ?>" 
                       placeholder="9931234567" required>
            </div>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <?php if ($editando): ?>
                <button type="submit" name="actualizar" class="btn btn-primary">Actualizar Cliente</button>
                <a href="clientes.php" class="btn btn-danger">Cancelar</a>
            <?php else: ?>
                <button type="submit" class="btn btn-primary">Registrar Cliente</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Lista de Clientes</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Clave</th>
                    <th>Nombre Completo</th>
                    <th>CURP</th>
                    <th>Teléfono</th>
                    <th>Dirección</th>
                    <th>Precio</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado->num_rows > 0): ?>
                    <?php while($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($fila['CVE_CLIENTES']); ?></td>
                        <td><?php echo htmlspecialchars($fila['NOMBRE'] . ' ' . $fila['APELLIDOP'] . ' ' . $fila['APELLIDOM']); ?></td>
                        <td><?php echo htmlspecialchars($fila['CURP']); ?></td>
                        <td><?php echo htmlspecialchars($fila['NUMERO_TELEFONICO']); ?></td>
                        <td>
                            <?php 
                            if ($fila['CALLE']) {
                                echo htmlspecialchars($fila['CALLE'] . ' (CP: ' . $fila['CP'] . ')');
                            } else {
                                echo '<span style="color: #9ca3af;">Sin dirección</span>';
                            }
                            ?>
                        </td>
                        <td>$<?php echo number_format($fila['PRECIO'], 2); ?></td>
                        <td>
                            <a href="?editar=<?php echo urlencode($fila['CVE_CLIENTES']); ?>" class="btn btn-primary btn-sm">Editar</a>
                            <a href="?eliminar=<?php echo urlencode($fila['CVE_CLIENTES']); ?>" 
                               class="btn btn-danger btn-sm" 
                               onclick="return confirm('¿Estás seguro de eliminar este cliente?')">Eliminar</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem; color: #6b7280;">
                            No hay clientes registrados
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderLayout($content, 'Gestión de Clientes', 'clientes');
?>