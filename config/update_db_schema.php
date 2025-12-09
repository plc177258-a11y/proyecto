<?php
require_once 'config/conexion.php';

// Add PASSWORD column to EMPLEADOS if it doesn't exist
$sql = "SHOW COLUMNS FROM EMPLEADOS LIKE 'PASSWORD'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE EMPLEADOS ADD COLUMN PASSWORD VARCHAR(255) NULL";
    if ($conn->query($sql) === TRUE) {
        echo "Column PASSWORD added to EMPLEADOS successfully\n";
    } else {
        echo "Error adding column PASSWORD: " . $conn->error . "\n";
    }
} else {
    echo "Column PASSWORD already exists in EMPLEADOS\n";
}

// Create ESTADO table
$sql = "CREATE TABLE IF NOT EXISTS ESTADO (
    CVE_ESTADO INT AUTO_INCREMENT PRIMARY KEY,
    NOMBRE VARCHAR(100) NOT NULL
)";
if ($conn->query($sql) === TRUE) {
    echo "Table ESTADO created successfully\n";
} else {
    echo "Error creating table ESTADO: " . $conn->error . "\n";
}

// Create MUNICIPIO table
$sql = "CREATE TABLE IF NOT EXISTS MUNICIPIO (
    CVE_MUNICIPIO INT AUTO_INCREMENT PRIMARY KEY,
    NOMBRE VARCHAR(100) NOT NULL,
    CVE_ESTADO INT,
    FOREIGN KEY (CVE_ESTADO) REFERENCES ESTADO(CVE_ESTADO) ON DELETE CASCADE
)";
if ($conn->query($sql) === TRUE) {
    echo "Table MUNICIPIO created successfully\n";
} else {
    echo "Error creating table MUNICIPIO: " . $conn->error . "\n";
}

// Create COLONIAS table
$sql = "CREATE TABLE IF NOT EXISTS COLONIAS (
    CVE_COLONIA INT AUTO_INCREMENT PRIMARY KEY,
    NOMBRE VARCHAR(100) NOT NULL,
    CVE_MUNICIPIO INT,
    FOREIGN KEY (CVE_MUNICIPIO) REFERENCES MUNICIPIO(CVE_MUNICIPIO) ON DELETE CASCADE
)";
if ($conn->query($sql) === TRUE) {
    echo "Table COLONIAS created successfully\n";
} else {
    echo "Error creating table COLONIAS: " . $conn->error . "\n";
}

// Add CVE_COLONIA to EMPLEADOS
$sql = "SHOW COLUMNS FROM EMPLEADOS LIKE 'CVE_COLONIA'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE EMPLEADOS ADD COLUMN CVE_COLONIA INT NULL,
            ADD CONSTRAINT fk_empleados_colonia FOREIGN KEY (CVE_COLONIA) REFERENCES COLONIAS(CVE_COLONIA) ON DELETE SET NULL";
    if ($conn->query($sql) === TRUE) {
        echo "Column CVE_COLONIA added to EMPLEADOS successfully\n";
    } else {
        echo "Error adding column CVE_COLONIA: " . $conn->error . "\n";
    }
}

// Add BAILARIN to EMPLEADOS
$sql = "SHOW COLUMNS FROM EMPLEADOS LIKE 'BAILARIN'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE EMPLEADOS ADD COLUMN BAILARIN TINYINT(1) DEFAULT 0";
    if ($conn->query($sql) === TRUE) {
        echo "Column BAILARIN added to EMPLEADOS successfully\n";
    } else {
        echo "Error adding column BAILARIN: " . $conn->error . "\n";
    }
}

// Add MUSICO to EMPLEADOS
$sql = "SHOW COLUMNS FROM EMPLEADOS LIKE 'MUSICO'";
$result = $conn->query($sql);
if ($result->num_rows == 0) {
    $sql = "ALTER TABLE EMPLEADOS ADD COLUMN MUSICO TINYINT(1) DEFAULT 0";
    if ($conn->query($sql) === TRUE) {
        echo "Column MUSICO added to EMPLEADOS successfully\n";
    } else {
        echo "Error adding column MUSICO: " . $conn->error . "\n";
    }
}

$conn->close();
?>
