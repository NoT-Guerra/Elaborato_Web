<?php
session_start();
require_once __DIR__ . '/../../app/config/database.php';
// fetch() calls from the cart page ask for JSON; the plain form still gets a redirect
$wants_json = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');

if (!isset($_SESSION['user_id'])) {
    if ($wants_json) {
        http_response_code(401);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Devi effettuare il login.']);
        exit;
    }
    header('Location: ../auth/login.php');
    exit;
}
$id_utente_loggato = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_annuncio'])) {
    $id_annuncio = (int) $_POST['id_annuncio'];

    try {
        $stmt = $conn->prepare("DELETE FROM carrello WHERE utente_id = ? AND annuncio_id = ?");
        $stmt->bind_param("ii", $id_utente_loggato, $id_annuncio);
        $stmt->execute();
        $stmt->close();

        // tutto ok
        $_SESSION['msg_success'] = "Articolo rimosso dal carrello.";
    } catch (Exception $e) {
        // errore
        $_SESSION['msg_error'] = "Errore durante la rimozione.";
    }
}

if ($wants_json) {
    header('Content-Type: application/json');
    $ok = isset($_SESSION['msg_success']);
    $message = $ok ? $_SESSION['msg_success'] : ($_SESSION['msg_error'] ?? 'Richiesta non valida.');
    unset($_SESSION['msg_success'], $_SESSION['msg_error']);
    echo json_encode(['success' => $ok, 'message' => $message]);
    exit;
}

header('Location: carrello.php');
exit;
