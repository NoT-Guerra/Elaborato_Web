<?php
// Shared security helpers. Include after session_start().

// Private storage for sold PDFs, outside the public web root.
const PDF_STORAGE_DIR = __DIR__ . '/../storage/pdf/';

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// For the JSON endpoints called with fetch(): reads the token from the
// X-CSRF-Token header (or a csrf_token POST field) and stops the request if it is wrong.
function require_csrf_json(): void
{
    $sent = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($sent) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'error' => 'Token CSRF non valido, ricarica la pagina']);
        exit;
    }
}

// Absolute path of a stored PDF. basename() keeps the lookup inside PDF_STORAGE_DIR.
function pdf_storage_path(string $storedPath): string
{
    return PDF_STORAGE_DIR . basename($storedPath);
}
