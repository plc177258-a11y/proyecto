<?php
require_once 'config/conexion.php';
require_once 'layout.php';

$message = '';
$messageType = '';

// Handle Delete
if (isset($_GET['eliminar'])) {
    $cve = $_GET['eliminar'];
    $sql = "DELETE FROM VIAJE WHERE CVE_VIAJE = $cve";
    if ($conn->query($sql)) {
        $message = 'Viaje eliminado exitosamente';
        $messageType = 'success';
    } else {
        $message = 'Error al eliminar: ' . $conn->error;
        $messageType = 'danger';
    }
}

// Handle Create/Update
$editando = false;
$datos_edit = null;

if (isset($_GET['editar'])) {
    $editando = true;
    $cve_edit = $_GET['editar'];
    $sql = "SELECT * FROM VIAJE WHERE CVE_VIAJE = $cve_edit";
    $result = $conn->query($sql);
    $datos_edit = $result->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $cve_viaje = isset($_POST['cve_viaje']) ? $_POST['cve_viaje'] : null;
    $cve_eventos = !empty($_POST['cve_eventos']) ? "'" . $_POST['cve_eventos'] . "'" : "NULL";
    $costo = $_POST['costo'];
    $distancia = $_POST['distancia'];

    if (isset($_POST['actualizar'])) {
        $sql = "UPDATE VIAJE SET 
                CVE_EVENTOS = $cve_eventos,
                COSTO = $costo,
                DISTANCIA = $distancia
                WHERE CVE_VIAJE = $cve_viaje";

        if ($conn->query($sql)) {
            $message = 'Viaje actualizado exitosamente';
            $messageType = 'success';
            echo "<script>window.location.href='viajes.php';</script>";
            exit;
        } else {
            $message = 'Error: ' . $conn->error;
            $messageType = 'danger';
        }
    } else {
        $sql = "INSERT INTO VIAJE (CVE_EVENTOS, COSTO, DISTANCIA) 
                VALUES ($cve_eventos, $costo, $distancia)";

        if ($conn->query($sql)) {
            $message = 'Viaje registrado exitosamente';
            $messageType = 'success';
        } else {
            $message = 'Error: ' . $conn->error;
            $messageType = 'danger';
        }
    }
}

// Fetch All
$sql = "SELECT V.*, E.TIPO FROM VIAJE V LEFT JOIN EVENTOS E ON V.CVE_EVENTOS = E.CVE_EVENTOS ORDER BY V.CVE_VIAJE DESC";
$resultado = $conn->query($sql);

ob_start();
?>

<?php if ($message): ?>
    <div class="card" style="background-color: <?php echo $messageType === 'success' ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo $messageType === 'success' ? '#166534' : '#991b1b'; ?>; padding: 1rem; margin-bottom: 1rem;">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?php echo $editando ? "Editar Viaje" : "Nuevo Viaje"; ?></h2>
    </div>
    <form method="POST">
        <div class="form-grid">
            <?php if ($editando): ?>
            <div class="form-group">
                <label class="form-label">Clave Viaje</label>
                <input type="number" name="cve_viaje" class="form-control"
                       value="<?php echo $datos_edit['CVE_VIAJE']; ?>" readonly>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label class="form-label">Clave Evento</label>
                <input type="text" name="cve_eventos" class="form-control"
                       value="<?php echo $editando ? $datos_edit['CVE_EVENTOS'] : ''; ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Costo *</label>
                <input type="number" step="0.01" name="costo" class="form-control"
                       value="<?php echo $editando ? $datos_edit['COSTO'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Distancia (km) *</label>
                <input type="number" step="0.01" name="distancia" class="form-control"
                       value="<?php echo $editando ? $datos_edit['DISTANCIA'] : ''; ?>" required>
            </div>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <?php if ($editando): ?>
                <button type="submit" name="actualizar" class="btn btn-primary">Actualizar Viaje</button>
                <a href="viajes.php" class="btn btn-danger">Cancelar</a>
            <?php else: ?>
                <button type="submit" class="btn btn-primary">Registrar Viaje</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Lista de Viajes</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Clave</th>
                    <th>Evento</th>
                    <th>Tipo Evento</th>
                    <th>Distancia (km)</th>
                    <th>Costo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $fila['CVE_VIAJE']; ?></td>
                        <td><?php echo $fila['CVE_EVENTOS'] ?: 'N/A'; ?></td>
                        <td><?php echo $fila['TIPO'] ?: 'N/A'; ?></td>
                        <td><?php echo number_format($fila['DISTANCIA'], 2); ?> km</td>
                        <td>$<?php echo number_format($fila['COSTO'], 2); ?></td>
                        <td>
                            <a href="?editar=<?php echo $fila['CVE_VIAJE']; ?>" class="btn btn-primary btn-sm">Editar</a>
                            <a href="?eliminar=<?php echo $fila['CVE_VIAJE']; ?>" class="btn btn-danger btn-sm"
                                onclick="return confirm('¿Eliminar?')">Eliminar</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
$content = ob_get_clean();
renderLayout($content, 'Gestión de Viajes', 'viajes');
?>
