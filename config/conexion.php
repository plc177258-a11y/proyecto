<?php
// Configuración de la base de datos
$host = "localhost";
$usuario = "root";
$password = "root";
$base_datos = "pablo";

// Crear conexión
$conn = new mysqli($host, $usuario, $password, $base_datos);

// Verificar conexión
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Establecer charset utf8 para caracteres especiales
$conn->set_charset("utf8");
?>