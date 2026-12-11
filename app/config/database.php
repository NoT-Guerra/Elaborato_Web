<?php
// Database connection. The values can be set with environment variables
// (Docker Compose does this); otherwise the XAMPP defaults are used.
$servername = getenv('DB_HOST') ?: 'localhost';
$username = getenv('DB_USER') ?: 'root';
$password = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '';
$database = getenv('DB_NAME') ?: 'marketplace_universitario';

// Crea connessione
$conn = new mysqli($servername, $username, $password, $database);

// Verifica connessione
if ($conn->connect_error) {
    die("Connessione fallita: " . $conn->connect_error);
}

// Imposta il charset, per gestire anche le emoji
$conn->set_charset("utf8mb4");
?>
