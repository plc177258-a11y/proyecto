<?php
require_once 'config/conexion.php';
require_once 'layout.php';

$message = '';
$messageType = '';

// Handle Delete
if (isset($_GET['eliminar'])) {
    $id = $_GET['eliminar'];
    $sql = "DELETE FROM FACTURA WHERE ID_FACTURAS = $id";
    if ($conn->query($sql)) {
        $message = 'Factura eliminada exitosamente';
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
    $id_edit = $_GET['editar'];
    $sql = "SELECT * FROM FACTURA WHERE ID_FACTURAS = $id_edit";
    $result = $conn->query($sql);
    $datos_edit = $result->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id = $_POST['id_facturas'];
    $folio = !empty($_POST['folio']) ? $_POST['folio'] : "NULL";
    $fecha = $_POST['fecha_emision'];
    $hora = $_POST['hora_emision'];
    $total = $_POST['total'];
    $subtotal = $_POST['subtotal'];
    $iva = $_POST['iva'];
    $metodo = $_POST['metodo_pago'];
    $estatus = $_POST['estatus'];
    $observaciones = $_POST['observaciones'];

    if (isset($_POST['actualizar'])) {
        $sql = "UPDATE FACTURA SET 
                FOLIO = $folio,
                FECHA_EMISION = '$fecha',
                HORA__EMISION = '$hora',
                TOTAL = $total,
                SUBTOTAL = $subtotal,
                IVA = $iva,
                METODO_DE_PAGO = '$metodo',
                ESTATUS = '$estatus',
                OBSERVACIONES = '$observaciones'
                WHERE ID_FACTURAS = $id";

        if ($conn->query($sql)) {
            $message = 'Factura actualizada exitosamente';
            $messageType = 'success';
            echo "<script>window.location.href='facturas.php';</script>";
            exit;
        } else {
            $message = 'Error: ' . $conn->error;
            $messageType = 'danger';
        }
    } else {

        // Check if ID_FACTURAS already exists
        $check = $conn->query("SELECT ID_FACTURAS FROM FACTURA WHERE ID_FACTURAS = $id");
        if ($check->num_rows > 0) {
            $message = 'Error: El ID de Factura ya existe';
            $messageType = 'danger';
        } else {
            $sql = "INSERT INTO FACTURA (ID_FACTURAS, FOLIO, FECHA_EMISION, HORA__EMISION, TOTAL, SUBTOTAL, IVA, METODO_DE_PAGO, ESTATUS, OBSERVACIONES) 
                    VALUES ($id, $folio, '$fecha', '$hora', $total, $subtotal, $iva, '$metodo', '$estatus', '$observaciones')";

            if ($conn->query($sql)) {
                $message = 'Factura registrada exitosamente';
                $messageType = 'success';
            } else {
                $message = 'Error: ' . $conn->error;
                $messageType = 'danger';
            }
        }
    }
}

// Fetch All
$sql = "SELECT * FROM FACTURA ORDER BY ID_FACTURAS DESC";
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
        <h2 class="card-title"><?php echo $editando ? "Editar Factura" : "Nueva Factura"; ?></h2>
    </div>
    <form method="POST">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">ID Factura *</label>
                <input type="number" name="id_facturas" class="form-control"
                       value="<?php echo $editando ? $datos_edit['ID_FACTURAS'] : ''; ?>" 
                       <?php echo $editando ? 'readonly' : ''; ?> required>
            </div>
            <div class="form-group">
                <label class="form-label">Folio Contrato</label>
                <input type="number" name="folio" class="form-control"
                       value="<?php echo $editando ? $datos_edit['FOLIO'] : ''; ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Fecha Emisión *</label>
                <input type="date" name="fecha_emision" class="form-control"
                       value="<?php echo $editando ? $datos_edit['FECHA_EMISION'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Hora Emisión *</label>
                <input type="datetime-local" name="hora_emision" class="form-control"
                       value="<?php echo $editando ? date('Y-m-d\TH:i', strtotime($datos_edit['HORA__EMISION'])) : ''; ?>"
                       required>
            </div>
            <div class="form-group">
                <label class="form-label">Subtotal *</label>
                <input type="number" step="0.01" name="subtotal" class="form-control"
                       value="<?php echo $editando ? $datos_edit['SUBTOTAL'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">IVA *</label>
                <input type="number" step="0.01" name="iva" class="form-control"
                       value="<?php echo $editando ? $datos_edit['IVA'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Total *</label>
                <input type="number" step="0.01" name="total" class="form-control"
                       value="<?php echo $editando ? $datos_edit['TOTAL'] : ''; ?>" required>
            </div>
            <div class="form-group">
                <label class="form-label">Método Pago *</label>
                <select name="metodo_pago" class="form-control" required>
                    <option value="">Seleccione...</option>
                    <option value="Efectivo" <?php echo ($editando && $datos_edit['METODO_DE_PAGO'] == 'Efectivo') ? 'selected' : ''; ?>>Efectivo</option>
                    <option value="Tarjeta" <?php echo ($editando && $datos_edit['METODO_DE_PAGO'] == 'Tarjeta') ? 'selected' : ''; ?>>Tarjeta</option>
                    <option value="Transferencia" <?php echo ($editando && $datos_edit['METODO_DE_PAGO'] == 'Transferencia') ? 'selected' : ''; ?>>Transferencia</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Estatus *</label>
                <select name="estatus" class="form-control" required>
                    <option value="">Seleccione...</option>
                    <option value="Pagada" <?php echo ($editando && $datos_edit['ESTATUS'] == 'Pagada') ? 'selected' : ''; ?>>Pagada</option>
                    <option value="Pendiente" <?php echo ($editando && $datos_edit['ESTATUS'] == 'Pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                    <option value="Cancelada" <?php echo ($editando && $datos_edit['ESTATUS'] == 'Cancelada') ? 'selected' : ''; ?>>Cancelada</option>
                </select>
            </div>
        </div>
        <div class="form-group" style="margin-top: 1rem;">
            <label class="form-label">Observaciones</label>
            <textarea name="observaciones" class="form-control" rows="3"><?php echo $editando ? $datos_edit['OBSERVACIONES'] : ''; ?></textarea>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <?php if ($editando): ?>
                <button type="submit" name="actualizar" class="btn btn-primary">Actualizar Factura</button>
                <a href="facturas.php" class="btn btn-danger">Cancelar</a>
            <?php else: ?>
                <button type="submit" class="btn btn-primary">Registrar Factura</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Lista de Facturas</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Folio</th>
                    <th>Fecha</th>
                    <th>Subtotal</th>
                    <th>IVA</th>
                    <th>Total</th>
                    <th>Método</th>
                    <th>Estatus</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $fila['ID_FACTURAS']; ?></td>
                        <td><?php echo $fila['FOLIO'] ?: 'N/A'; ?></td>
                        <td><?php echo date('d/m/Y', strtotime($fila['FECHA_EMISION'])); ?></td>
                        <td>$<?php echo number_format($fila['SUBTOTAL'], 2); ?></td>
                        <td>$<?php echo number_format($fila['IVA'], 2); ?></td>
                        <td>$<?php echo number_format($fila['TOTAL'], 2); ?></td>
                        <td><?php echo $fila['METODO_DE_PAGO']; ?></td>
                        <td>
                            <span class="badge <?php echo $fila['ESTATUS'] == 'Pagada' ? 'badge-success' : ($fila['ESTATUS'] == 'Cancelada' ? 'badge-danger' : 'badge-warning'); ?>">
                                <?php echo $fila['ESTATUS']; ?>
                            </span>
                        </td>
                        <td>
                            <a href="?editar=<?php echo $fila['ID_FACTURAS']; ?>" class="btn btn-primary btn-sm">Editar</a>
                            <a href="?eliminar=<?php echo $fila['ID_FACTURAS']; ?>" class="btn btn-danger btn-sm"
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
renderLayout($content, 'Gestión de Facturas', 'facturas');
?>
