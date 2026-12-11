<?php
session_start();
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/security.php';
header('Content-Type: application/json');

if (!isset($_SESSION['loggedin'], $_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    echo json_encode(['success' => false, 'error' => 'Accesso non autorizzato']);
    exit;
}

require_csrf_json();

if (!isset($_POST['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'ID utente mancante']);
    exit;
}

$user_id = intval($_POST['user_id']);
if (isset($_SESSION['user_id']) && $user_id == $_SESSION['user_id']) {
    echo json_encode(['success' => false, 'error' => 'Non puoi eliminare il tuo stesso account da qui']);
    exit;
}

$conn->begin_transaction();

try {
    // Users involved in at least one sale are deactivated instead of deleted:
    // deleting them would also delete the sales, and buyers would lose access to the PDFs they paid for.
    $stmt = $conn->prepare("SELECT COUNT(*) FROM vendita WHERE acquirente_id = ? OR venditore_id = ?");
    $stmt->bind_param("ii", $user_id, $user_id);
    $stmt->execute();
    $stmt->bind_result($sales_count);
    $stmt->fetch();
    $stmt->close();

    $queries = [
        "DELETE FROM preferiti WHERE utente_id = ?",
        "DELETE FROM carrello WHERE utente_id = ?",
    ];
    if ($sales_count > 0) {
        // other users' carts and favourites lose the listings that are being hidden
        $queries[] = "DELETE FROM carrello WHERE annuncio_id IN (SELECT id_annuncio FROM annuncio WHERE venditore_id = ?)";
        $queries[] = "DELETE FROM preferiti WHERE annuncio_id IN (SELECT id_annuncio FROM annuncio WHERE venditore_id = ?)";
        $queries[] = "UPDATE annuncio SET is_attivo = 0 WHERE venditore_id = ?";
        $queries[] = "UPDATE utenti SET is_attivo = 0 WHERE id_utente = ?";
    } else {
        // annuncio_pdf, carrello and preferiti rows of the user's listings are removed by ON DELETE CASCADE
        $queries[] = "DELETE FROM annuncio WHERE venditore_id = ?";
        $queries[] = "DELETE FROM utenti WHERE id_utente = ?";
    }

    foreach ($queries as $sql) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $user_id);
        if (!$stmt->execute()) {
            throw new Exception("Errore nell'eliminazione dell'utente: " . $stmt->error);
        }
        $stmt->close();
    }

    $conn->commit();

    echo json_encode(['success' => true, 'message' => 'Utente eliminato con successo']);

} catch (Exception $e) {
    // rollback se errore
    $conn->rollback();
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

exit;