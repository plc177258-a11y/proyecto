<?php
require_once 'config/conexion.php';
require_once 'layout.php';

// Ensure user is admin


$message = '';
$messageType = '';

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add_estado') {
        $nombre = $_POST['nombre'];
        $sql = "INSERT INTO ESTADO (NOMBRE) VALUES ('$nombre')";
        if ($conn->query($sql)) {
            $message = 'Estado agregado exitosamente';
            $messageType = 'success';
        } else {
            $message = 'Error: ' . $conn->error;
            $messageType = 'danger';
        }
    } elseif ($action == 'add_municipio') {
        $nombre = $_POST['nombre'];
        $cve_estado = $_POST['cve_estado'];
        $sql = "INSERT INTO MUNICIPIO (NOMBRE, CVE_ESTADO) VALUES ('$nombre', $cve_estado)";
        if ($conn->query($sql)) {
            $message = 'Municipio agregado exitosamente';
            $messageType = 'success';
        } else {
            $message = 'Error: ' . $conn->error;
            $messageType = 'danger';
        }
    } elseif ($action == 'add_colonia') {
        $nombre = $_POST['nombre'];
        $calle = $_POST['calle'];
        $cp = $_POST['cp'];
        $cve_municipio = $_POST['cve_municipio'];
        $sql = "INSERT INTO COLONIAS (NOMBRE, CALLE, CP, CVE_MUNICIPIO) VALUES ('$nombre', '$calle', '$cp', $cve_municipio)";
        if ($conn->query($sql)) {
            $message = 'Colonia agregada exitosamente';
            $messageType = 'success';
        } else {
            $message = 'Error: ' . $conn->error;
            $messageType = 'danger';
        }
    } elseif ($action == 'delete_estado') {
        $id = $_POST['id'];
        $sql = "DELETE FROM ESTADO WHERE CVE_ESTADO = $id";
        if ($conn->query($sql)) $message = 'Estado eliminado'; else $message = 'Error: ' . $conn->error;
    } elseif ($action == 'delete_municipio') {
        $id = $_POST['id'];
        $sql = "DELETE FROM MUNICIPIO WHERE CVE_MUNICIPIO = $id";
        if ($conn->query($sql)) $message = 'Municipio eliminado'; else $message = 'Error: ' . $conn->error;
    } elseif ($action == 'delete_colonia') {
        $id = $_POST['id'];
        $sql = "DELETE FROM COLONIAS WHERE CVE_COLONIA = $id";
        if ($conn->query($sql)) $message = 'Colonia eliminada'; else $message = 'Error: ' . $conn->error;
    }
}

// Fetch Data
$estados = $conn->query("SELECT * FROM ESTADO ORDER BY NOMBRE");
$municipios = $conn->query("SELECT M.*, E.NOMBRE as ESTADO_NOMBRE FROM MUNICIPIO M JOIN ESTADO E ON M.CVE_ESTADO = E.CVE_ESTADO ORDER BY M.NOMBRE");
$colonias = $conn->query("SELECT C.*, M.NOMBRE as MUNICIPIO_NOMBRE FROM COLONIAS C JOIN MUNICIPIO M ON C.CVE_MUNICIPIO = M.CVE_MUNICIPIO ORDER BY C.NOMBRE");

ob_start();
?>

<?php if ($message): ?>
    <div class="card" style="background-color: <?php echo $messageType === 'success' ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo $messageType === 'success' ? '#166534' : '#991b1b'; ?>; padding: 1rem; margin-bottom: 1rem;">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="dashboard-grid">
    <!-- Estados -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Estados</h2>
        </div>
        <form method="POST" style="margin-bottom: 1rem; display: flex; gap: 0.5rem;">
            <input type="hidden" name="action" value="add_estado">
            <input type="text" name="nombre" class="form-control" placeholder="Nombre del Estado" required>
            <button type="submit" class="btn btn-primary">Agregar</button>
        </form>
        <div class="table-container" style="max-height: 300px; overflow-y: auto;">
            <table>
                <thead><tr><th>ID</th><th>Nombre</th><th>Acción</th></tr></thead>
                <tbody>
                    <?php 
                    $estados->data_seek(0);
                    while($row = $estados->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $row['CVE_ESTADO']; ?></td>
                        <td><?php echo $row['NOMBRE']; ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('¿Eliminar?');">
                                <input type="hidden" name="action" value="delete_estado">
                                <input type="hidden" name="id" value="<?php echo $row['CVE_ESTADO']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">X</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Municipios -->
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Municipios</h2>
        </div>
        <form method="POST" style="margin-bottom: 1rem; display: flex; flex-direction: column; gap: 0.5rem;">
            <input type="hidden" name="action" value="add_municipio">
            <select name="cve_estado" class="form-control" required>
                <option value="">Seleccionar Estado</option>
                <?php 
                $estados->data_seek(0);
                while($row = $estados->fetch_assoc()): 
                ?>
                <option value="<?php echo $row['CVE_ESTADO']; ?>"><?php echo $row['CVE_ESTADO'] . ' - ' . $row['NOMBRE']; ?></option>
                <?php endwhile; ?>
            </select>
            <div style="display: flex; gap: 0.5rem;">
                <input type="text" name="nombre" class="form-control" placeholder="Nombre del Municipio" required>
                <button type="submit" class="btn btn-primary">Agregar</button>
            </div>
        </form>
        <div class="table-container" style="max-height: 300px; overflow-y: auto;">
            <table>
                <thead><tr><th>Nombre</th><th>Estado</th><th>Acción</th></tr></thead>
                <tbody>
                    <?php 
                    $municipios->data_seek(0);
                    while($row = $municipios->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $row['NOMBRE']; ?></td>
                        <td><?php echo $row['ESTADO_NOMBRE']; ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('¿Eliminar?');">
                                <input type="hidden" name="action" value="delete_municipio">
                                <input type="hidden" name="id" value="<?php echo $row['CVE_MUNICIPIO']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">X</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Colonias -->
    <div class="card" style="grid-column: span 2;">
        <div class="card-header">
            <h2 class="card-title">Colonias</h2>
        </div>
        <form method="POST" style="margin-bottom: 1rem; display: flex; flex-direction: column; gap: 0.5rem;">
            <input type="hidden" name="action" value="add_colonia">
            <select name="cve_municipio" class="form-control" required>
                <option value="">Seleccionar Municipio</option>
                <?php 
                $municipios->data_seek(0);
                while($row = $municipios->fetch_assoc()): 
                ?>
                <option value="<?php echo $row['CVE_MUNICIPIO']; ?>"><?php echo $row['CVE_MUNICIPIO'] . ' - ' . $row['NOMBRE'] . ' (' . $row['ESTADO_NOMBRE'] . ')'; ?></option>
                <?php endwhile; ?>
            </select>
            <div style="display: flex; gap: 0.5rem;">
                <input type="text" name="nombre" class="form-control" placeholder="Nombre de la Colonia" required>
                <input type="text" name="calle" class="form-control" placeholder="Calle" required>
                <input type="text" name="cp" class="form-control" placeholder="CP" required>
                <button type="submit" class="btn btn-primary">Agregar</button>
            </div>
        </form>
        <div class="table-container" style="max-height: 300px; overflow-y: auto;">
            <table>
                <thead><tr><th>Nombre</th><th>Municipio</th><th>Acción</th></tr></thead>
                <tbody>
                    <?php 
                    $colonias->data_seek(0);
                    while($row = $colonias->fetch_assoc()): 
                    ?>
                    <tr>
                        <td><?php echo $row['NOMBRE']; ?></td>
                        <td><?php echo $row['MUNICIPIO_NOMBRE']; ?></td>
                        <td>
                            <form method="POST" onsubmit="return confirm('¿Eliminar?');">
                                <input type="hidden" name="action" value="delete_colonia">
                                <input type="hidden" name="id" value="<?php echo $row['CVE_COLONIA']; ?>">
                                <button type="submit" class="btn btn-danger btn-sm">X</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
renderLayout($content, 'Configuración', 'settings');
?>
