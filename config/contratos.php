<?php
require_once 'config/conexion.php';
require_once 'layout.php';

$message = '';
$messageType = '';

// Handle Delete
if (isset($_GET['eliminar'])) {
    $folio = $_GET['eliminar'];
    $sql = "DELETE FROM CONTRATO WHERE FOLIO = $folio";
    if ($conn->query($sql)) {
        $message = 'Contrato eliminado exitosamente';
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
    $folio_edit = $_GET['editar'];
    $sql = "SELECT * FROM CONTRATO WHERE FOLIO = $folio_edit";
    $result = $conn->query($sql);
    $datos_edit = $result->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $folio = $_POST['folio'];
    $cve_cliente = !empty($_POST['cve_clientes']) ? "'" . $_POST['cve_clientes'] . "'" : "NULL";
    $fecha = $_POST['fecha'];
    $precio_total = $_POST['precio_total'];
    $pagado = $_POST['pagado'];
    $anticipo = $_POST['anticipo'];

    if (isset($_POST['actualizar'])) {
        $sql = "UPDATE CONTRATO SET 
                CVE_CLIENTES = $cve_cliente,
                FECHA = '$fecha',
                PRECIO_TOTAL = $precio_total,
                PAGADO = $pagado,
                ANTICIPO = $anticipo
                WHERE FOLIO = $folio";

        if ($conn->query($sql)) {
            $message = 'Contrato actualizado exitosamente';
            $messageType = 'success';
            echo "<script>window.location.href='contratos.php';</script>";
            exit;
        } else {
            $message = 'Error al actualizar: ' . $conn->error;
            $messageType = 'danger';
        }
    } else {

        // Check if FOLIO already exists
        $check = $conn->query("SELECT FOLIO FROM CONTRATO WHERE FOLIO = $folio");
        if ($check->num_rows > 0) {
            $message = 'Error: El Folio ya existe';
            $messageType = 'danger';
        } else {
            $sql = "INSERT INTO CONTRATO (FOLIO, CVE_CLIENTES, FECHA, PRECIO_TOTAL, PAGADO, ANTICIPO) 
                    VALUES ($folio, $cve_cliente, '$fecha', $precio_total, $pagado, $anticipo)";

            if ($conn->query($sql)) {
                $message = 'Contrato registrado exitosamente';
                $messageType = 'success';
            } else {
                $message = 'Error al registrar: ' . $conn->error;
                $messageType = 'danger';
            }
        }
    }
}

// Fetch All
$sql = "SELECT C.*, CL.NOMBRE, CL.APELLIDOP FROM CONTRATO C 
        LEFT JOIN CLIENTES CL ON C.CVE_CLIENTES = CL.CVE_CLIENTES 
        ORDER BY C.FOLIO DESC";
$resultado = $conn->query($sql);

// Fetch Clients for Dropdown
$clientes_sql = "SELECT CVE_CLIENTES, NOMBRE, APELLIDOP, APELLIDOM FROM CLIENTES ORDER BY NOMBRE, APELLIDOP";
$clientes_result = $conn->query($clientes_sql);

ob_start();
?>

<?php if ($message): ?>
    <div class="card" style="background-color: <?php echo $messageType === 'success' ? '#dcfce7' : '#fee2e2'; ?>; color: <?php echo $messageType === 'success' ? '#166534' : '#991b1b'; ?>; padding: 1rem; margin-bottom: 1rem;">
        <?php echo $message; ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?php echo $editando ? "Editar Contrato" : "Nuevo Contrato"; ?></h2>
    </div>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Folio *</label>
                <input type="number" name="folio" class="form-control"
                       value="<?php echo $editando ? $datos_edit['FOLIO'] : ''; ?>"
                       <?php echo $editando ? 'readonly' : ''; ?> required>
            </div>
            <div class="form-group">
                <label class="form-label">Cliente</label>
                <select name="cve_clientes" class="form-control">
                    <option value="">-- Seleccione un Cliente --</option>
                    <?php 
                    if ($clientes_result && $clientes_result->num_rows > 0) {
                        while ($cliente = $clientes_result->fetch_assoc()) {
                            $selected = ($editando && $datos_edit['CVE_CLIENTES'] == $cliente['CVE_CLIENTES']) ? 'selected' : '';
                            echo "<option value='" . $cliente['CVE_CLIENTES'] . "' $selected>" . 
                                 htmlspecialchars($cliente['NOMBRE'] . ' ' . $cliente['APELLIDOP'] . ' ' . $cliente['APELLIDOM']) . 
                                 "</option>";
                        }
                        $clientes_result->data_seek(0); // Reset pointer for potential reuse
                    }
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Fecha *</label>
                <input type="date" name="fecha" class="form-control"
                       value="<?php echo $editando ? $datos_edit['FECHA'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Precio Total *</label>
                <input type="number" step="0.01" name="precio_total" class="form-control"
                       value="<?php echo $editando ? $datos_edit['PRECIO_TOTAL'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Pagado *</label>
                <input type="number" step="0.01" name="pagado" class="form-control"
                       value="<?php echo $editando ? $datos_edit['PAGADO'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Anticipo *</label>
                <input type="number" step="0.01" name="anticipo" class="form-control"
                       value="<?php echo $editando ? $datos_edit['ANTICIPO'] : ''; ?>" required>
            </div>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <?php if ($editando): ?>
                <button type="submit" name="actualizar" class="btn btn-primary">Actualizar Contrato</button>
                <a href="contratos.php" class="btn btn-danger">Cancelar</a>
            <?php else: ?>
                <button type="submit" class="btn btn-primary">Registrar Contrato</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Lista de Contratos</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Folio</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Precio Total</th>
                    <th>Pagado</th>
                    <th>Anticipo</th>
                    <th>Saldo</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $resultado->fetch_assoc()):
                    $saldo = $fila['PRECIO_TOTAL'] - $fila['PAGADO'];
                    ?>
                    <tr>
                        <td><?php echo $fila['FOLIO']; ?></td>
                        <td><?php echo $fila['NOMBRE'] ? $fila['NOMBRE'] . ' ' . $fila['APELLIDOP'] : 'N/A'; ?></td>
                        <td><?php echo $fila['FECHA']; ?></td>
                        <td>$<?php echo number_format($fila['PRECIO_TOTAL'], 2); ?></td>
                        <td>$<?php echo number_format($fila['PAGADO'], 2); ?></td>
                        <td>$<?php echo number_format($fila['ANTICIPO'], 2); ?></td>
                        <td>$<?php echo number_format($saldo, 2); ?></td>
                        <td>
                            <a href="?editar=<?php echo $fila['FOLIO']; ?>" class="btn btn-primary btn-sm">Editar</a>
                            <a href="?eliminar=<?php echo $fila['FOLIO']; ?>" class="btn btn-danger btn-sm"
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
renderLayout($content, 'Gestión de Contratos', 'contratos');
?>
