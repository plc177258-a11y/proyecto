<?php
require_once 'config/conexion.php';
require_once 'layout.php';

$message = '';
$messageType = '';

// Validate ID parameter
function validateId($id) {
    return is_numeric($id) && $id > 0;
}

// Validate CURP format (18 characters alphanumeric)
function validateCURP($curp) {
    return preg_match('/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/', strtoupper($curp));
}

// Validate email format
function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

// Handle Delete
if (isset($_GET['eliminar'])) {
    $cve = $_GET['eliminar'];
    
    if (!validateId($cve)) {
        $message = 'ID de empleado inválido';
        $messageType = 'danger';
    } else {
        $stmt = $conn->prepare("DELETE FROM EMPLEADOS WHERE CVE_EMPLEADO = ?");
        if ($stmt) {
            $stmt->bind_param("i", $cve);
            
            if ($stmt->execute()) {
                if ($stmt->affected_rows > 0) {
                    $message = 'Empleado eliminado exitosamente';
                    $messageType = 'success';
                } else {
                    $message = 'No se encontró el empleado a eliminar';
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
        $message = 'ID de empleado inválido';
        $messageType = 'danger';
    } else {
        $stmt = $conn->prepare("SELECT * FROM EMPLEADOS WHERE CVE_EMPLEADO = ?");
        if ($stmt) {
            $stmt->bind_param("i", $cve_edit);
            
            if ($stmt->execute()) {
                $result = $stmt->get_result();
                if ($result->num_rows > 0) {
                    $datos_edit = $result->fetch_assoc();
                    $editando = true;
                } else {
                    $message = 'Empleado no encontrado';
                    $messageType = 'warning';
                }
            } else {
                $message = 'Error al cargar empleado: ' . $stmt->error;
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
    $required_fields = ['nombre', 'apellidop', 'apellidom', 'curp', 'salario', 'disponibilidad', 'telefono', 'email', 'rol'];
    $missing_fields = [];
    
    foreach ($required_fields as $field) {
        if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
            $missing_fields[] = $field;
        }
    }
    
    // Password is required only for new employees
    if (!isset($_POST['actualizar']) && (!isset($_POST['password']) || trim($_POST['password']) === '')) {
        $missing_fields[] = 'password';
    }
    
    if (!empty($missing_fields)) {
        $message = 'Campos requeridos faltantes: ' . implode(', ', $missing_fields);
        $messageType = 'danger';
    } else {
        // Sanitize and validate inputs
        $cve = isset($_POST['cve_empleado']) ? intval($_POST['cve_empleado']) : null;
        $cve_colonia = (!empty($_POST['cve_colonia']) && $_POST['cve_colonia'] !== '') ? intval($_POST['cve_colonia']) : null;
        $nombre = trim($_POST['nombre']);
        $apellidop = trim($_POST['apellidop']);
        $apellidom = trim($_POST['apellidom']);
        $curp = strtoupper(trim($_POST['curp']));
        $salario = floatval($_POST['salario']);
        $disponibilidad = $_POST['disponibilidad'];
        $telefono = trim($_POST['telefono']);
        $email = trim($_POST['email']);
        $rol = $_POST['rol'];
        $password = !empty($_POST['password']) ? password_hash($_POST['password'], PASSWORD_DEFAULT) : null;
        $bailarin = isset($_POST['bailarin']) ? 1 : 0;
        $musico = isset($_POST['musico']) ? 1 : 0;
        
        // Validate colonia foreign key if provided
        if ($cve_colonia !== null) {
            $check_stmt = $conn->prepare("SELECT CVE_COLONIA FROM COLONIAS WHERE CVE_COLONIA = ?");
            if ($check_stmt) {
                $check_stmt->bind_param("i", $cve_colonia);
                $check_stmt->execute();
                $check_result = $check_stmt->get_result();
                if ($check_result->num_rows === 0) {
                    $message = 'Error: La colonia especificada no existe en el sistema';
                    $messageType = 'danger';
                    $cve_colonia = null; // Prevent further processing
                }
                $check_stmt->close();
            }
        }
        
        // Additional validations
        if ($cve_colonia === null && !empty($_POST['cve_colonia'])) {
            // Foreign key validation failed - skip processing
        } elseif (!validateCURP($curp)) {
            $message = 'El formato del CURP no es válido (debe tener 18 caracteres)';
            $messageType = 'danger';
        } elseif (!validateEmail($email)) {
            $message = 'El formato del email no es válido';
            $messageType = 'danger';
        } elseif ($salario < 0) {
            $message = 'El salario no puede ser negativo';
            $messageType = 'danger';
        } elseif (!in_array($disponibilidad, ['Disponible', 'Ocupado', 'Vacaciones'])) {
            $message = 'Disponibilidad no válida';
            $messageType = 'danger';
        } elseif (!in_array($rol, ['general', 'admin'])) {
            $message = 'Rol no válido';
            $messageType = 'danger';
        } elseif (strlen($telefono) < 10) {
            $message = 'El teléfono debe tener al menos 10 dígitos';
            $messageType = 'danger';
        } else {
            // Update
            if (isset($_POST['actualizar'])) {
                if (!validateId($cve)) {
                    $message = 'ID de empleado inválido';
                    $messageType = 'danger';
                } else {
                    // Check for duplicate CURP (excluding current employee)
                    $check_stmt = $conn->prepare("SELECT CVE_EMPLEADO FROM EMPLEADOS WHERE CURP = ? AND CVE_EMPLEADO != ?");
                    if ($check_stmt) {
                        $check_stmt->bind_param("si", $curp, $cve);
                        $check_stmt->execute();
                        $check_result = $check_stmt->get_result();
                        if ($check_result->num_rows > 0) {
                            $message = 'El CURP ya está registrado con otro empleado';
                            $messageType = 'danger';
                            $check_stmt->close();
                        } else {
                            $check_stmt->close();
                            
                            // Build UPDATE query
                            if ($password) {
                                $stmt = $conn->prepare("UPDATE EMPLEADOS SET 
                                        CVE_COLONIA = ?,
                                        NOMBRE = ?,
                                        APELLIDOP = ?,
                                        APELLIDOM = ?,
                                        CURP = ?,
                                        SALARIO = ?,
                                        DISPONIBILIDAD = ?,
                                        TELEFONO = ?,
                                        EMAIL = ?,
                                        ROL = ?,
                                        PASSWORD = ?
                                        BAILARIN = ?,
                                        MUSICO = ?
                                        WHERE CVE_EMPLEADO = ?");
                                
                                if ($stmt) {
                                    $stmt->bind_param("issssdsssssiii", $cve_colonia, $nombre, $apellidop, 
                                                     $apellidom, $curp, $salario, $disponibilidad, $telefono, 
                                                     $email, $rol, $password, $bailarin, $musico, $cve);
                                }
                            } else {
                                $stmt = $conn->prepare("UPDATE EMPLEADOS SET 
                                        CVE_COLONIA = ?,
                                        NOMBRE = ?,
                                        APELLIDOP = ?,
                                        APELLIDOM = ?,
                                        CURP = ?,
                                        SALARIO = ?,
                                        DISPONIBILIDAD = ?,
                                        TELEFONO = ?,
                                        EMAIL = ?,
                                        ROL = ?
                                        BAILARIN = ?,
                                        MUSICO = ?
                                        WHERE CVE_EMPLEADO = ?");
                                
                                if ($stmt) {
                                    $stmt->bind_param("issssdssssiii", $cve_colonia, $nombre, $apellidop, 
                                                     $apellidom, $curp, $salario, $disponibilidad, $telefono, 
                                                     $email, $rol, $bailarin, $musico, $cve);
                                }
                            }
                            
                            if ($stmt) {
                                if ($stmt->execute()) {
                                    if ($stmt->affected_rows > 0) {
                                        $message = 'Empleado actualizado exitosamente';
                                        $messageType = 'success';
                                        echo "<script>setTimeout(function(){ window.location.href='empleados.php'; }, 1000);</script>";
                                    } else {
                                        $message = 'No se realizaron cambios en el empleado';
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
                }
            } 
            // Insert
            else {
                // Check for duplicate CURP
                $check_stmt = $conn->prepare("SELECT CVE_EMPLEADO FROM EMPLEADOS WHERE CURP = ?");
                if ($check_stmt) {
                    $check_stmt->bind_param("s", $curp);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    if ($check_result->num_rows > 0) {
                        $message = 'El CURP ya está registrado';
                        $messageType = 'danger';
                        $check_stmt->close();
                    } else {
                        $check_stmt->close();
                        
                        // Check for duplicate email
                        $check_stmt = $conn->prepare("SELECT CVE_EMPLEADO FROM EMPLEADOS WHERE EMAIL = ?");
                        if ($check_stmt) {
                            $check_stmt->bind_param("s", $email);
                            $check_stmt->execute();
                            $check_result = $check_stmt->get_result();
                            if ($check_result->num_rows > 0) {
                                $message = 'El email ya está registrado';
                                $messageType = 'danger';
                                $check_stmt->close();
                            } else {
                                $check_stmt->close();
                                
                                $stmt = $conn->prepare("INSERT INTO EMPLEADOS (CVE_COLONIA, NOMBRE, APELLIDOP, APELLIDOM, 
                                                       CURP, SALARIO, DISPONIBILIDAD, TELEFONO, EMAIL, ROL, PASSWORD, BAILARIN, MUSICO) 
                                                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
                                if ($stmt) {
                                    $stmt->bind_param("issssdsssssii", $cve_colonia, $nombre, $apellidop, 
                                                     $apellidom, $curp, $salario, $disponibilidad, $telefono, 
                                                     $email, $rol, $password, $bailarin, $musico);
                                    
                                    if ($stmt->execute()) {
                                        $message = 'Empleado registrado exitosamente';
                                        $messageType = 'success';
                                    } else {
                                        $message = 'Error al registrar: ' . $stmt->error;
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
            }
        }
    }
}

// Fetch All Employees
$sql = "SELECT * FROM EMPLEADOS ORDER BY CVE_EMPLEADO";
$resultado = $conn->query($sql);

if (!$resultado) {
    $message = 'Error al cargar empleados: ' . $conn->error;
    $messageType = 'danger';
}

// Fetch available colonias for dropdown
$colonias_query = "SELECT C.CVE_COLONIA, C.NOMBRE, M.NOMBRE as MUNICIPIO_NOMBRE 
                   FROM COLONIAS C 
                   JOIN MUNICIPIO M ON C.CVE_MUNICIPIO = M.CVE_MUNICIPIO 
                   ORDER BY C.NOMBRE";
$colonias_result = $conn->query($colonias_query);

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
        <h2 class="card-title"><?php echo $editando ? "Editar Empleado" : "Nuevo Empleado"; ?></h2>
    </div>
    <form method="POST" onsubmit="return validarFormulario();">
        <div class="form-grid">
            <?php if ($editando): ?>
            <div class="form-group">
                <label class="form-label">Clave Empleado</label>
                <input type="text" name="cve_empleado" class="form-control"
                       value="<?php echo htmlspecialchars($datos_edit['CVE_EMPLEADO']); ?>" readonly>
            </div>
            <?php endif; ?>
            <div class="form-group">
                <label class="form-label">Colonia (Opcional)</label>
                <select name="cve_colonia" class="form-control">
                    <option value="">-- Seleccionar Colonia --</option>
                    <?php 
                    if ($colonias_result && $colonias_result->num_rows > 0):
                        while ($colonia = $colonias_result->fetch_assoc()): 
                            $selected = ($editando && $datos_edit['CVE_COLONIA'] == $colonia['CVE_COLONIA']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $colonia['CVE_COLONIA']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($colonia['NOMBRE'] . ' (' . $colonia['MUNICIPIO_NOMBRE'] . ')'); ?>
                        </option>
                    <?php 
                        endwhile;
                        $colonias_result->data_seek(0);
                    endif; 
                    ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Nombre *</label>
                <input type="text" name="nombre" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['NOMBRE']) : ''; ?>" 
                       required maxlength="100">
            </div>
            <div class="form-group">
                <label class="form-label">Apellido Paterno *</label>
                <input type="text" name="apellidop" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['APELLIDOP']) : ''; ?>" 
                       required maxlength="100">
            </div>
            <div class="form-group">
                <label class="form-label">Apellido Materno *</label>
                <input type="text" name="apellidom" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['APELLIDOM']) : ''; ?>" 
                       required maxlength="100">
            </div>
            <div class="form-group">
                <label class="form-label">CURP *</label>
                <input type="text" name="curp" id="curp" class="form-control" maxlength="18"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['CURP']) : ''; ?>" 
                       required pattern="[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]"
                       title="Formato de CURP: 4 letras, 6 números, H o M, 5 letras, 1 alfanumérico, 1 número"
                       style="text-transform: uppercase;">
            </div>
            <div class="form-group">
                <label class="form-label">Salario *</label>
                <input type="number" step="0.01" name="salario" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['SALARIO']) : ''; ?>" 
                       required min="0">
            </div>
            <div class="form-group">
                <label class="form-label">Disponibilidad *</label>
                <select name="disponibilidad" class="form-control" required>
                    <option value="">Seleccione...</option>
                    <option value="Disponible" <?php echo ($editando && $datos_edit['DISPONIBILIDAD'] == 'Disponible') ? 'selected' : ''; ?>>Disponible</option>
                    <option value="Ocupado" <?php echo ($editando && $datos_edit['DISPONIBILIDAD'] == 'Ocupado') ? 'selected' : ''; ?>>Ocupado</option>
                    <option value="Vacaciones" <?php echo ($editando && $datos_edit['DISPONIBILIDAD'] == 'Vacaciones') ? 'selected' : ''; ?>>Vacaciones</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Teléfono *</label>
                <input type="tel" name="telefono" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['TELEFONO']) : ''; ?>" 
                       required pattern="[0-9]{10,15}" title="Debe contener entre 10 y 15 dígitos">
            </div>
            <div class="form-group">
                <label class="form-label">Email *</label>
                <input type="email" name="email" class="form-control"
                       value="<?php echo $editando ? htmlspecialchars($datos_edit['EMAIL']) : ''; ?>" 
                       required maxlength="100">
            </div>
            <div class="form-group">
                <label class="form-label">Rol *</label>
                <select name="rol" class="form-control" required>
                    <option value="general" <?php echo ($editando && $datos_edit['ROL'] == 'general') ? 'selected' : ''; ?>>General</option>
                    <option value="admin" <?php echo ($editando && $datos_edit['ROL'] == 'admin') ? 'selected' : ''; ?>>Admin</option>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Contraseña <?php echo $editando ? '(Dejar en blanco para no cambiar)' : '*'; ?></label>
                <input type="password" name="password" class="form-control" 
                       <?php echo $editando ? '' : 'required'; ?> 
                       minlength="6"
                       title="La contraseña debe tener al menos 6 caracteres">
            </div>
            <div class="form-group">
                <label class="form-label">Habilidades</label>
                <div style="display: flex; gap: 1rem; margin-top: 0.5rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" name="bailarin" 
                               <?php echo ($editando && $datos_edit['BAILARIN']) ? 'checked' : ''; ?>>
                        Bailarín
                    </label>
                    <label style="display: flex; align-items: center; gap: 0.5rem;">
                        <input type="checkbox" name="musico" 
                               <?php echo ($editando && $datos_edit['MUSICO']) ? 'checked' : ''; ?>>
                        Músico
                    </label>
                </div>
            </div>
        </div>
        
        <div style="margin-top: 1.5rem;">
            <?php if ($editando): ?>
                <button type="submit" name="actualizar" class="btn btn-primary">Actualizar Empleado</button>
                <a href="empleados.php" class="btn btn-danger">Cancelar</a>
            <?php else: ?>
                <button type="submit" class="btn btn-primary">Registrar Empleado</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Lista de Empleados</h2>
    </div>
    <div class="table-container">
        <table>
            <thead>
                <tr>
                    <th>Clave</th>
                    <th>Nombre Completo</th>
                    <th>Email</th>
                    <th>Teléfono</th>
                    <th>Rol</th>
                    <th>Salario</th>
                    <th>Disponibilidad</th>
                    <th>Bailarín</th>
                    <th>Músico</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($resultado && $resultado->num_rows > 0): ?>
                    <?php while($fila = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($fila['CVE_EMPLEADO']); ?></td>
                        <td><?php echo htmlspecialchars($fila['NOMBRE'] . ' ' . $fila['APELLIDOP'] . ' ' . $fila['APELLIDOM']); ?></td>
                        <td><?php echo htmlspecialchars($fila['EMAIL']); ?></td>
                        <td><?php echo htmlspecialchars($fila['TELEFONO']); ?></td>
                        <td><?php echo htmlspecialchars($fila['ROL']); ?></td>
                        <td>$<?php echo number_format($fila['SALARIO'], 2); ?></td>
                        <td>
                            <span class="badge <?php echo $fila['DISPONIBILIDAD'] == 'Disponible' ? 'badge-success' : 'badge-warning'; ?>">
                                <?php echo htmlspecialchars($fila['DISPONIBILIDAD']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $fila['BAILARIN'] ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo $fila['BAILARIN'] ? 'SÍ' : 'NO'; ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge <?php echo $fila['MUSICO'] ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo $fila['MUSICO'] ? 'SÍ' : 'NO'; ?>
                            </span>
                        </td>
                        <td>
                            <a href="?editar=<?php echo urlencode($fila['CVE_EMPLEADO']); ?>" 
                               class="btn btn-primary btn-sm">Editar</a>
                            <a href="?eliminar=<?php echo urlencode($fila['CVE_EMPLEADO']); ?>" 
                               class="btn btn-danger btn-sm" 
                               onclick="return confirm('¿Está seguro de eliminar este empleado?')">Eliminar</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 2rem;">
                            No hay empleados registrados
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function validarFormulario() {
    const curp = document.getElementById('curp').value.toUpperCase();
    const curpRegex = /^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/;
    
    if (!curpRegex.test(curp)) {
        alert('El formato del CURP no es válido.\nDebe tener: 4 letras, 6 números, H o M, 5 letras, 1 alfanumérico, 1 número');
        return false;
    }
    
    return true;
}

// Auto-uppercase CURP
document.getElementById('curp').addEventListener('input', function() {
    this.value = this.value.toUpperCase();
});
</script>

<?php
$content = ob_get_clean();
renderLayout($content, 'Gestión de Empleados', 'empleados');
?>