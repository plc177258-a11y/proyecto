<?php
require_once 'config/conexion.php';
require_once 'layout.php';

$message = '';
$messageType = '';

// Validate ID parameter
function validateId($id) {
    return is_numeric($id) && $id > 0;
}

// Handle Delete
if (isset($_GET['eliminar'])) {
    $cve = $_GET['eliminar'];
    
    if (!validateId($cve)) {
        $message = 'ID de evento inválido';
        $messageType = 'danger';
    } else {
        $stmt = $conn->prepare("DELETE FROM EVENTOS WHERE CVE_EVENTOS = ?");
        if ($stmt) {
            $stmt->bind_param("i", $cve);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $message = 'Evento eliminado exitosamente';
                    $messageType = 'success';
                } else {
                    $message = 'No se encontró el evento a eliminar';
                    $messageType = 'warning';
                }
            } else {
                $message = 'Error al eliminar: ' . $stmt->error;
                $messageType = 'danger';
            }
            $stmt->close();
        } else {
            $message = 'Error en la preparación de consulta: ' . $conn->error;
            $messageType = 'danger';
        }
    }
}

// Handle Edit
$editando = false;
$datos_edit = null;

if (isset($_GET['editar'])) {
    $cve_edit = $_GET['editar'];
    
    if (!validateId($cve_edit)) {
        $message = 'ID de evento inválido';
        $messageType = 'danger';
    } else {
        $stmt = $conn->prepare("SELECT * FROM EVENTOS WHERE CVE_EVENTOS = ?");
        if ($stmt) {
            $stmt->bind_param("i", $cve_edit);
            
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $datos_edit = $result->fetch_assoc();
                    $editando = true;
                } else {
                    $message = 'Evento no encontrado';
                    $messageType = 'warning';
                }
            } else {
                $message = 'Error al cargar evento: ' . $stmt->error;
                $messageType = 'danger';
            }
            $stmt->close();
        } else {
            $message = 'Error en la preparación de consulta: ' . $conn->error;
            $messageType = 'danger';
        }
    }
}

// Handle Create/Update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Validate required fields
    $required_fields = ['tipo', 'precio', 'fecha_evento', 'ubicacion', 'descripcion', 'hora_inicio', 'hora_fin'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
            $missing_fields[] = $field;
        }
    }
    
    if (!empty($missing_fields)) {
        $message = 'Campos requeridos faltantes: ' . implode(', ', $missing_fields);
        $messageType = 'danger';
    } else {
        // Sanitize and validate inputs
        $cve = isset($_POST['cve_eventos']) ? intval($_POST['cve_eventos']) : null;
        $id_facturas = (!empty($_POST['id_facturas']) && $_POST['id_facturas'] !== '') ? intval($_POST['id_facturas']) : null;
        $tipo = trim($_POST['tipo']);
        $precio = floatval($_POST['precio']);
        $fecha = $_POST['fecha_evento'];
        $ubicacion = trim($_POST['ubicacion']);
        $descripcion = trim($_POST['descripcion']);
        $hora_inicio = $_POST['hora_inicio'];
        $hora_fin = $_POST['hora_fin'];
        
        // Validate foreign key if provided
        if ($id_facturas !== null) {
            $check_stmt = $conn->prepare("SELECT ID_FACTURAS FROM factura WHERE ID_FACTURAS = ?");
            if ($check_stmt) {
                $check_stmt->bind_param("i", $id_facturas);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                if ($check_result->num_rows === 0) {
                    $message = 'Error: El ID de factura especificado no existe en el sistema';
                    $messageType = 'danger';
                    $id_facturas = null; // Prevent further processing
                }
                $check_stmt->close();
            }
        }
        
        // Additional validations
        if ($id_facturas === null && !empty($_POST['id_facturas'])) {
            // Foreign key validation failed - skip processing
        } elseif ($precio < 0) {
            $message = 'El precio no puede ser negativo';
            $messageType = 'danger';
        } elseif (strtotime($hora_fin) <= strtotime($hora_inicio)) {
            $message = 'La hora de fin debe ser posterior a la hora de inicio';
            $messageType = 'danger';
        } elseif (strlen($tipo) > 100) {
            $message = 'El tipo de evento es demasiado largo';
            $messageType = 'danger';
        } else {
            // Update
            if (isset($_POST['actualizar'])) {
                if (!validateId($cve)) {
                    $message = 'ID de evento inválido';
                    $messageType = 'danger';
                } else {
                    $stmt = $conn->prepare("UPDATE EVENTOS SET 
                            ID_FACTURAS = ?,
                            TIPO = ?,
                            PRECIO = ?,
                            FECHA_EVENTO = ?,
                            UBICACION__EVENTO = ?,
                            DESCRIPCION = ?,
                            HORA_INICIO = ?,
                            HORA_FIN = ?
                            WHERE CVE_EVENTOS = ?");
                    
                    if ($stmt) {
                        $stmt->bind_param("isdsssssi", $id_facturas, $tipo, $precio, $fecha, 
                                         $ubicacion, $descripcion, $hora_inicio, $hora_fin, $cve);
                        
                        if ($stmt->execute()) {
                            if ($stmt->affected_rows > 0) {
                                $message = 'Evento actualizado exitosamente';
                                $messageType = 'success';
                                echo "<script>setTimeout(function(){ window.location.href='eventos.php'; }, 1000);</script>";
                            } else {
                                $message = 'No se realizaron cambios en el evento';
                                $messageType = 'info';
                            }
                        } else {
                            $message = 'Error al actualizar: ' . $stmt->error;
                            $messageType = 'danger';
                        }
                        $stmt->close();
                    } else {
                        $message = 'Error en la preparación de consulta: ' . $conn->error;
                        $messageType = 'danger';
                    }
                }
            } 
            // Insert
            else {
                $stmt = $conn->prepare("INSERT INTO EVENTOS (ID_FACTURAS, TIPO, PRECIO, FECHA_EVENTO, 
                                       UBICACION__EVENTO, DESCRIPCION, HORA_INICIO, HORA_FIN) 
                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                
                if ($stmt) {
                    $stmt->bind_param("isdsssss", $id_facturas, $tipo, $precio, $fecha, 
                                     $ubicacion, $descripcion, $hora_inicio, $hora_fin);
                    
                    if ($stmt->execute()) {
                        $message = 'Evento registrado exitosamente';
                        $messageType = 'success';
                    } else {
                        // Check for specific errors
                        if (strpos($stmt->error, 'foreign key') !== false) {
                            $message = 'Error: El ID de factura especificado no existe';
                        } else {
                            $message = 'Error al registrar: ' . $stmt->error;
                        }
                        $messageType = 'danger';
                    }
                    $stmt->close();
                } else {
                    $message = 'Error en la preparación de consulta: ' . $conn->error;
                    $messageType = 'danger';
                }
            }
        }
    }
}

// Fetch All Events
$sql = "SELECT * FROM EVENTOS ORDER BY FECHA_EVENTO DESC";
$resultado = $conn->query($sql);

if (!$resultado) {
    $message = 'Error al cargar eventos: ' . $conn->error;
    $messageType = 'danger';
}

// Fetch available facturas for dropdown
$facturas_query = "SELECT ID_FACTURAS FROM factura ORDER BY ID_FACTURAS";
$facturas_result = $conn->query($facturas_query);

ob_start();
?>

<?php if ($message): ?>
    <div class="card" style="background-color: <?php 
        echo $messageType === 'success' ? '#dcfce7' : 
             ($messageType === 'warning' ? '#fef3c7' : 
             ($messageType === 'info' ? '#dbeafe' : '#fee2e2')); 
    ?>; color: <?php 
        echo $messageType === 'success' ? '#166534' : 
             ($messageType === 'warning' ? '#92400e' : 
             ($messageType === 'info' ? '#1e40af' : '#991b1b')); 
    ?>; padding: 1rem; margin-bottom: 1rem;">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title"><?php echo $editando ? "Editar Evento" : "Nuevo Evento"; ?></h2>
    </div>
    <form method="POST" onsubmit="return validarFormulario();">
        <div class="form-grid">
            <?php if ($editando): ?>
            <div class="form-group">
                <label class="form-label">Clave Evento</label>
                <input type="text" name="cve_eventos" class="form-control"
                       value="<?php echo htmlspecialchars($datos_edit['CVE_EVENTOS']); ?>" readonly>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label class="form-label">ID Factura (Opcional)</label>
                <select name="id_facturas" class="form-control">
                    <option value="">-- Sin Factura --</option>
                    <?php 
                    if ($facturas_result && $facturas_result->num_rows > 0):
                        while ($factura = $facturas_result->fetch_assoc()): 
                            $selected = ($editando && $datos_edit['ID_FACTURAS'] == $factura['ID_FACTURAS']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $factura['ID_FACTURAS']; ?>" <?php echo $selected; ?>>
                            Factura #<?php echo $factura['ID_FACTURAS']; ?>
                        </option>
                    <?php 
                        endwhile;
                        $facturas_result->data_seek(0); // Reset pointer
                    else: 
                    ?>
                        <option value="" disabled>No hay facturas disponibles</option>
                    <?php endif; ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Tipo *</label>
                <input type="text" name="tipo" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['TIPO']) : ''; ?>" 
                       required maxlength="100">
            </div>
            <div class="form-group">
                <label class="form-label">Precio *</label>
                <input type="number" step="0.01" name="precio" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['PRECIO']) : ''; ?>" 
                       required min="0">
            </div>
            <div class="form-group">
                <label class="form-label">Fecha Evento *</label>
                <input type="date" name="fecha_evento" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['FECHA_EVENTO']) : ''; ?>" 
                       required>
            </div>
            <div class="form-group">
                <label class="form-label">Hora Inicio *</label>
                <input type="datetime-local" name="hora_inicio" id="hora_inicio" class="form-control"
                       value="<?php echo $editando ? date('Y-m-d\TH:i', strtotime($datos_edit['HORA_INICIO'])) : ''; ?>"
                       required>
            </div>
            <div class="form-group">
                <label class="form-label">Hora Fin *</label>
                <input type="datetime-local" name="hora_fin" id="hora_fin" class="form-control"
                       value="<?php echo $editando ? date('Y-m-d\TH:i', strtotime($datos_edit['HORA_FIN'])) : ''; ?>"
                       required>
            </div>
            <div class="form-group">
                <label class="form-label">Ubicación *</label>
                <input type="text" name="ubicacion" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['UBICACION__EVENTO']) : ''; ?>" 
                       required maxlength="200">
            </div>
        </div>
        <div class="form-group" style="margin-top: 1rem;">
            <label class="form-label">Descripción *</label>
            <textarea name="descripcion" class="form-control" rows="3" required maxlength="500"><?php echo $editando ? htmlspecialchars($datos_edit['DESCRIPCION']) : ''; ?></textarea>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <?php if ($editando): ?>
                <button type="submit" name="actualizar" class="btn btn-primary">Actualizar Evento</button>
                <a href="eventos.php" class="btn btn-danger">Cancelar</a>
            <?php else: ?>
                <button type="submit" class="btn btn-primary">Registrar Evento</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Lista de Eventos</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Clave</th>
                    <th>Tipo</th>
                    <th>Fecha</th>
                    <th>Hora Inicio</th>
                    <th>Ubicación</th>
                    <th>Precio</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado && $resultado->num_rows > 0): ?>
                    <?php while ($fila = $resultado->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($fila['CVE_EVENTOS']); ?></td>
                            <td><?php echo htmlspecialchars($fila['TIPO']); ?></td>
                            <td><?php echo date('d/m/Y', strtotime($fila['FECHA_EVENTO'])); ?></td>
                            <td><?php echo date('H:i', strtotime($fila['HORA_INICIO'])); ?></td>
                            <td><?php echo htmlspecialchars($fila['UBICACION__EVENTO']); ?></td>
                            <td>$<?php echo number_format($fila['PRECIO'], 2); ?></td>
                            <td>
                                <a href="?editar=<?php echo urlencode($fila['CVE_EVENTOS']); ?>" 
                                   class="btn btn-primary btn-sm">Editar</a>
                                <a href="?eliminar=<?php echo urlencode($fila['CVE_EVENTOS']); ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('¿Está seguro de eliminar este evento?')">Eliminar</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 2rem;">
                            No hay eventos registrados
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function validarFormulario() {
    const horaInicio = document.getElementById('hora_inicio').value;
    const horaFin = document.getElementById('hora_fin').value;
    
    if (horaInicio && horaFin) {
        const inicio = new Date(horaInicio);
        const fin = new Date(horaFin);
        
        if (fin <= inicio) {
            alert('La hora de fin debe ser posterior a la hora de inicio');
            return false;
        }
    }
    
    return true;
}
</script>

<?php
$content = ob_get_clean();
renderLayout($content, 'Gestión de Eventos', 'eventos');
?>