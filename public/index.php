<?php
session_start();
// connessione al database
require_once __DIR__ . '/../app/config/database.php';

// query per ottenere gli annunci
$sql = "SELECT 
                a.id_annuncio,
                a.titolo,
                a.descrizione,
                a.prezzo,
                a.data_pubblicazione,
                a.data_pubblicazione,
                a.immagine_url,
                a.is_attivo,
                a.is_venduto,
                cp.nome_categoria,
                cond.nome_condizione,
                f.nome_facolta,
                cs.nome_corso,
                u.nome as nome_venditore,
                u.cognome as cognome_venditore
            FROM annuncio a
            JOIN categoria_prodotto cp ON a.categoria_id = cp.id_categoria
            JOIN condizione_prodotto cond ON a.condizione_id = cond.id_condizione
            LEFT JOIN facolta f ON a.facolta_id = f.id_facolta
            LEFT JOIN corso_studio cs ON a.corso_id = cs.id_corso
            JOIN utenti u ON a.venditore_id = u.id_utente
            WHERE a.is_attivo = 1 AND a.is_venduto = 0
            ORDER BY a.data_pubblicazione DESC";

$result = $conn->query($sql);
$annunci = [];
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $annunci[] = $row;
    }
}

// gestione filtro categoria
$sql_categorie = "SELECT nome_categoria FROM categoria_prodotto";
$result_categorie = $conn->query($sql_categorie);
$categorie = [];
if ($result_categorie && $result_categorie->num_rows > 0) {
    while ($row = $result_categorie->fetch_assoc()) {
        $categorie[] = $row['nome_categoria'];
    }
}

// gestione filtro facoltà
$sql_facolta = "SELECT nome_facolta FROM facolta";
$result_facolta = $conn->query($sql_facolta);
$facolta_list = [];
if ($result_facolta && $result_facolta->num_rows > 0) {
    while ($row = $result_facolta->fetch_assoc()) {
        $facolta_list[] = $row['nome_facolta'];
    }
}

// gestione filtro condizioni
$sql_condizioni = "SELECT nome_condizione FROM condizione_prodotto";
$result_condizioni = $conn->query($sql_condizioni);
$condizioni_list = [];
if ($result_condizioni && $result_condizioni->num_rows > 0) {
    while ($row = $result_condizioni->fetch_assoc()) {
        $condizioni_list[] = $row['nome_condizione'];
    }
}

// check utente loggato
$is_logged_in = isset($_SESSION['loggedin']) && $_SESSION['loggedin'];

// conta articoli nel carrello
$cart_count = 0;
if ($is_logged_in && isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM carrello WHERE utente_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $stmt->bind_result($cart_count);
    $stmt->fetch();
    $stmt->close();
}

// preferiti dell'utente → per logica stato cuore (icona)
$favorites = [];
if ($is_logged_in && isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT annuncio_id FROM preferiti WHERE utente_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result_fav = $stmt->get_result();
    while ($row = $result_fav->fetch_assoc()) {
        $favorites[] = $row['annuncio_id'];
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="it">

<head>
    <meta charset="UTF-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>UniboMarket - Home</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"/>
    <link rel="stylesheet" href="assets/css/animations.css"/>
    <style>
        .annuncio.nascosto {
            display: none !important;
        }

        .card-annuncio {
            transition: transform 0.2s, box-shadow 0.2s;
            border-radius: 12px;
            overflow: hidden;
        }

        .card-annuncio:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1) !important;
        }

        .img-wrapper {
            height: 200px;
            overflow: hidden;
            background-color: #f8f9fa;
        }

        .img-wrapper img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .btn-preferiti {
            position: absolute;
            top: 10px;
            right: 10px;
            background: white;
            border-radius: 50%;
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border: none;
            z-index: 10;
        }

        .filter-btn {
            transition: all 0.2s ease;
        }

        .filter-btn.active {
            background-color: #0a58ca !important;
            color: white !important;
            border-color: #0a58ca !important;
        }

        .price-badge {
            font-size: 0.9rem;
            padding: 0.25rem 0.75rem;
        }

        [data-bs-theme="dark"] .card {
            background-color: #2d3748;
            border-color: #4a5568;
        }

        #cart-counter-header,
        #fav-counter-header {
            position: absolute;
            top: 0;
            right: 0;
            transform: translate(25%, -25%);
            font-size: 0.65rem;
            padding: 0.2rem 0.4rem;
            border-radius: 50%;
        }

        [data-bs-theme="dark"] .btn-preferiti {
            background-color: #374151;
            color: #e9ecef;
        }

        [data-bs-theme="dark"] .img-wrapper {
            background-color: #1f2937;
        }

        [data-bs-theme="dark"] .text-body,
        [data-bs-theme="dark"] .btn-link i,
        [data-bs-theme="dark"] .bi {
            color: #f8f9fa !important;
        }

        [data-bs-theme="dark"] .btn-dark {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
        }

        [data-bs-theme="dark"] .btn-outline-dark {
            color: #f8f9fa !important;
            border-color: #f8f9fa !important;
        }

        [data-bs-theme="dark"] .btn-outline-dark:hover {
            background-color: #f8f9fa !important;
            color: #212529 !important;
        }

        [data-bs-theme="dark"] #btn-tema {
            color: #fff !important;
            border-color: #fff !important;
        }

        [data-bs-theme="dark"] .btn-outline-dark:hover i {
            color: #212529 !important;
        }

        .bi-list {
            vertical-align: middle;
            line-height: 1;
        }

        [data-bs-theme="dark"] .offcanvas {
            background-color: #1a202c;
            color: #f8f9fa;
        }

        [data-bs-theme="dark"] .list-group-item {
            background-color: transparent;
            color: #cbd5e0;
        }

        [data-bs-theme="dark"] .list-group-item:hover {
            background-color: #2d3748;
            color: white;
        }

        .offcanvas {
            z-index: 2000 !important;
        }

        .offcanvas-backdrop {
            z-index: 1999 !important;
        }

        .position-relative {
            position: relative;
        }

        #cart-counter,
        #cart-counter-header {
            position: absolute;
            top: 0;
            right: 0;
            transform: translate(25%, -25%);
            font-size: 0.65rem;
            padding: 0.2rem 0.4rem;
            border-radius: 50%;
        }

        .categoria-libro {
            background-color: #e3f2fd !important;
            color: #0d47a1 !important;
        }

        .categoria-appunti {
            background-color: #f3e5f5 !important;
            color: #4a148c !important;
        }

        .categoria-digitale {
            background-color: #e8f5e8 !important;
            color: #1b5e20 !important;
        }

        .categoria-pdf {
            background-color: #f8f0f0 !important;
            color: #b71c1c !important;
        }

        .categoria-materiale {
            background-color: #fff3e0 !important;
            color: #e65100 !important;
        }

        .categoria-altro {
            background-color: #f5f5f5 !important;
            color: #212121 !important;
        }

        /* stili per tema scuro */
        [data-bs-theme="dark"] .categoria-libro {
            background-color: #1e3a5f !important;
            color: #90caf9 !important;
        }

        [data-bs-theme="dark"] .categoria-appunti {
            background-color: #4a1c5c !important;
            color: #e1bee7 !important;
        }

        [data-bs-theme="dark"] .categoria-digitale {
            background-color: #1b3a1b !important;
            color: #a5d6a7 !important;
        }

        [data-bs-theme="dark"] .categoria-pdf {
            background-color: #4a1c1c !important;
            color: #ff8a80 !important;
        }

        [data-bs-theme="dark"] .categoria-materiale {
            background-color: #5d4037 !important;
            color: #ffcc80 !important;
        }

        [data-bs-theme="dark"] .categoria-altro {
            background-color: #424242 !important;
            color: #e0e0e0 !important;
        }

        /* classe per categoria */
        .badge[class*="categoria-"]:not(.categoria-libro):not(.categoria-appunti):not(.categoria-digitale):not(.categoria-pdf):not(.categoria-materiale):not(.categoria-altro) {
            background-color: #e8e8e8 !important;
            color: #333 !important;
        }

        [data-bs-theme="dark"] .badge[class*="categoria-"]:not(.categoria-libro):not(.categoria-appunti):not(.categoria-digitale):not(.categoria-pdf):not(.categoria-materiale):not(.categoria-altro) {
            background-color: #4a5568 !important;
            color: #f8f9fa !important;
        }

        /* media query- */
        @media (max-width: 767.98px) {
            .container-fluid {
                overflow-x: hidden !important;
            }

            /* rimuovi overflow-auto dalle categorie su mobile */
            .d-flex.gap-2.overflow-auto {
                overflow-x: auto !important;
                /* mantieni lo scorrimento solo per i bottoni categorie */
                flex-wrap: nowrap;
                padding-bottom: 5px;
                /* spazio per scrollbar */
            }

            body {
                overflow-x: hidden !important;
            }
        }

        [data-bs-theme="dark"] header .btn-dark {
            background-color: #0d6efd !important;
            border-color: #0d6efd !important;
        }

        [data-bs-theme="dark"] header .btn-outline-dark {
            color: #fff !important;
            border-color: #fff !important;
        }

        [data-bs-theme="dark"] header .btn-outline-dark:hover {
            background-color: #fff !important;
            color: #000 !important;
        }
    </style>
</head>

<body>

    <header class="sticky-top bg-body border-bottom shadow-sm">
        <div class="container-fluid p-2 p-sm-3">
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <div class="bg-primary rounded-3 d-flex align-items-center justify-content-center me-2 me-sm-3"
                        style="width: 48px; height: 48px;">
                        <span class="bi bi-book text-white fs-3" aria-hidden="true"></span>
                    </div>
                    <div>
                        <h1 class="h5 fw-bold mb-0">UniboMarket</h1>
                        <p class="text-muted small mb-0 d-none d-md-block">Marketplace per studenti</p>
                    </div>
                </div>

                <!-- azioni -->
                <div class="d-flex align-items-center gap-2">
                    <a href="user/preferiti.php"
                        class="btn btn-link text-body p-1 p-sm-2 position-relative d-none d-sm-flex"
                        aria-label="Vai ai preferiti">
                        <span class="bi bi-suit-heart"></span>
                        <?php
                        $fav_count = count($favorites);
                        ?>
                        <span id="fav-counter-header"
                            class="badge rounded-pill bg-danger <?php echo ($fav_count > 0) ? '' : 'd-none'; ?>">
                            <?php echo $fav_count; ?>
                        </span>
                    </a>

                    <a href="shop/carrello.php"
                        class="btn btn-link text-body p-1 p-sm-2 position-relative d-none d-sm-flex"
                        aria-label="Vai al carrello">
                        <span class="bi bi-cart"></span>
                        <span id="cart-counter-header"
                            class="badge rounded-pill bg-danger <?php echo ($cart_count > 0) ? '' : 'd-none'; ?>">
                            <?php echo $cart_count; ?>
                        </span>
                    </a>

                    <?php if ($is_logged_in): ?>
                        <!-- se l'utente è loggato, mostra Logout e Nome utente -->
                        <div class="d-none d-md-flex align-items-center">
                            <span class="me-3 text-muted">
                                <span class="bi bi-person-circle me-1"></span>
                                <?php echo htmlspecialchars($_SESSION['nome'] . ' ' . $_SESSION['cognome']); ?>
                            </span>
                            <a href="auth/logout.php" class="btn btn-outline-dark d-flex align-items-center px-3">
                                <span class="bi bi-box-arrow-right me-2"></span>Logout
                            </a>
                        </div>
                    <?php else: ?>
                        <!-- se l'utente NON è loggato, mostra Login e Registrati -->
                        <a href="auth/login.php" class="btn btn-outline-dark d-none d-md-flex align-items-center px-3">
                            <span class="bi bi-box-arrow-in-right me-2"></span>Login
                        </a>
                        <a id="btn-register" href="auth/register.php"
                            class="btn btn-outline-dark d-none d-md-flex align-items-center gap-2 px-2 px-sm-3">
                            <span class="bi bi-person-add"></span>
                            <span class="ms-1">Registrati</span>
                        </a>
                    <?php endif; ?>

                    <a href="shop/pubblica.php" aria-label="Pubblica annuncio"
                        class="btn btn-dark d-flex align-items-center justify-content-center px-3 btn-expand">
                        <span class="bi bi-plus-circle" aria-hidden="true"></span>
                        <span class="btn-expand-label ms-2">Pubblica</span>
                    </a>

                    <button id="btn-tema" class="btn btn-outline-secondary" aria-label="Cambia tema">
                        <span class="icon-morph">
                            <span id="icona-luna" class="bi bi-moon"></span>
                            <span id="icona-sole" class="bi bi-sun d-none"></span>
                        </span>
                    </button>

                    <button class="btn btn-link text-body p-0 ms-2" type="button" data-bs-toggle="offcanvas"
                        data-bs-target="#menuMobile" aria-label="Menu navigazione">
                        <span class="bi bi-list fs-2"></span>
                    </button>
                </div>
            </div>

            <!-- menù a tendina -->
            <div class="offcanvas offcanvas-end" tabindex="-1" id="menuMobile" aria-labelledby="menuMobileLabel">
                <div class="offcanvas-header border-bottom">
                    <h2 class="offcanvas-title h5 fw-bold" id="menuMobileLabel">UniboMarket</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
                </div>
                <div class="offcanvas-body p-0">
                    <div class="p-3 d-grid gap-2">
                        <?php if ($is_logged_in): ?>
                            <!-- se loggato, mostra Logout e nome utente nel menu mobile -->
                            <div class="text-center mb-2">
                                <span class="bi bi-person-circle fs-2 mb-2"></span>
                                <h3 class="h6 mb-0">
                                    <?php echo htmlspecialchars($_SESSION['nome'] . ' ' . $_SESSION['cognome']); ?>
                                </h3>
                                <small class="text-muted"><?php echo htmlspecialchars($_SESSION['email']); ?></small>
                            </div>
                            <a href="auth/logout.php"
                                class="btn btn-dark w-100 py-2 d-flex align-items-center justify-content-center gap-2">
                                <span class="bi bi-box-arrow-right"></span> Logout
                            </a>
                        <?php else: ?>
                            <!-- se NON loggato, mostra Login e Registrati nel menu mobile -->
                            <a href="auth/login.php"
                                class="btn btn-dark w-100 py-2 d-flex align-items-center justify-content-center gap-2">
                                <span class="bi bi-box-arrow-in-right"></span> Login
                            </a>
                            <a href="auth/register.php"
                                class="btn btn-outline-dark w-100 py-2 d-flex align-items-center justify-content-center gap-2">
                                <span class="bi bi-person-add"></span> Registrati
                            </a>
                        <?php endif; ?>
                    </div>

                    <hr class="my-0 opacity-10">

                    <div class="list-group list-group-flush">
                        <a href="user/preferiti.php" class="list-group-item list-group-item-action border-0 py-3 px-4">
                            <span class="bi bi-suit-heart me-3"></span> Preferiti
                        </a>
                        <a href="shop/carrello.php" class="list-group-item list-group-item-action border-0 py-3 px-4">
                            <span class="bi bi-cart me-3"></span> Carrello
                        </a>
                        <a href="user/miei_acquisti.php"
                            class="list-group-item list-group-item-action border-0 py-3 px-4">
                            <span class="bi bi-bag-check me-3"></span> I miei acquisti
                        </a>
                        <?php if ($is_logged_in): ?>
                            <a href="user/miei_annunci.php"
                                class="list-group-item list-group-item-action border-0 py-3 px-4">
                                <span class="bi bi-collection me-3"></span> I miei annunci
                            </a>
                        <?php endif; ?>
                        <hr class="my-0 opacity-10">
                        <?php if (isset($_SESSION['is_admin']) && $_SESSION['is_admin']): ?>
                            <a href="admin/admin.php" class="list-group-item list-group-item-action border-0 py-3 px-4">
                                <span class="bi bi-shield-lock me-3"></span> Pannello Admin
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- categorie -->
            <div class="mt-3 pt-2 border-top">
                <div class="d-flex gap-2 overflow-auto" id="category-filters">
                    <button class="btn btn-sm btn-primary rounded-pill px-3 filter-btn active" data-category="tutti"
                        id="filter-all">Tutti</button>
                    <?php foreach ($categorie as $categoria): ?>
                        <button class="btn btn-sm btn-outline-secondary rounded-pill px-3 filter-btn"
                            data-category="<?php echo strtolower($categoria); ?>">
                            <?php echo htmlspecialchars($categoria); ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- barra di ricerca -->
            <div class="mt-3">
                <div class="input-group">
                    <span class="input-group-text bg-transparent"><span class="bi bi-search"></span></span>
                    <label for="searchInput" class="visually-hidden">Cerca libri o appunti</label>
                    <input type="text" id="searchInput" class="form-control" placeholder="Cerca libri o appunti..."/>
                </div>
            </div>
        </div>
    </header>

    <main class="container-fluid py-4">
        <div class="row g-4">
            <!-- filtri -->
            <aside class="col-lg-3 col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <h2 class="h6 fw-bold mb-3"><span class="bi bi-funnel me-2"></span>Filtri</h2>

                        <div class="mb-3">
                            <label for="filterFacolta" class="form-label small fw-semibold">Facoltà</label>
                            <select id="filterFacolta" class="form-select form-select-sm">
                                <option value="">Tutte le facoltà</option>
                                <?php foreach ($facolta_list as $facolta): ?>
                                    <option value="<?php echo strtolower($facolta); ?>">
                                        <?php echo htmlspecialchars($facolta); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="filterCondizioni" class="form-label small fw-semibold">Condizione</label>
                            <select id="filterCondizioni" class="form-select form-select-sm">
                                <option value="">Tutte le condizioni</option>
                                <?php foreach ($condizioni_list as $condizione): ?>
                                    <option value="<?php echo strtolower($condizione); ?>">
                                        <?php echo htmlspecialchars($condizione); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="filterPrezzo" class="form-label small fw-semibold">Prezzo max: <span
                                    id="prezzoValore" class="text-primary">100€</span></label>
                            <input type="range" id="filterPrezzo" class="form-range" min="0" max="150" step="5"
                                value="100"/>
                            <div class="d-flex justify-content-between small text-muted">
                                <span>0€</span>
                                <span>150€</span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="sortAnnunci" class="form-label small fw-semibold">Ordina per</label>
                            <select id="sortAnnunci" class="form-select form-select-sm">
                                <option value="recenti">Più recenti</option>
                                <option value="prezzo-asc">Prezzo crescente</option>
                                <option value="prezzo-desc">Prezzo decrescente</option>
                                <option value="titolo">Titolo (A-Z)</option>
                            </select>
                        </div>

                        <button class="btn btn-outline-secondary w-100 mt-2" onclick="resetFiltri()">
                            <span class="bi bi-arrow-clockwise me-2"></span>Reset filtri
                        </button>
                    </div>
                </div>
            </aside>

            <!-- annunci -->
            <section class="col-lg-9 col-md-8">
                <h2 class="visually-hidden">Lista Annunci</h2>
                <div class="row g-4" id="lista-annunci">
                    <?php if (count($annunci) > 0): ?>
                        <?php foreach ($annunci as $annuncio):
                            $categoria_lower = strtolower($annuncio['nome_categoria']);
                            $facolta_lower = strtolower($annuncio['nome_facolta'] ?? '');
                            $condizione_lower = strtolower($annuncio['nome_condizione']);
                            $classe_categoria = 'categoria-' . $categoria_lower;

                            // Formatta la data
                            $data_pubblicazione = date('d/m/Y', strtotime($annuncio['data_pubblicazione']));
                            $oggi = date('Y-m-d');
                            $data_pub = date('Y-m-d', strtotime($annuncio['data_pubblicazione']));

                            if ($data_pub == $oggi) {
                                $tempo_pubblicazione = 'Oggi';
                            } elseif ($data_pub == date('Y-m-d', strtotime('-1 day'))) {
                                $tempo_pubblicazione = 'Ieri';
                            } else {
                                $differenza = (strtotime($oggi) - strtotime($data_pub)) / (60 * 60 * 24);
                                if ($differenza < 7) {
                                    $tempo_pubblicazione = floor($differenza) . ' giorni fa';
                                } else {
                                    $tempo_pubblicazione = $data_pubblicazione;
                                }
                            }

                            // url img da db oppure di default se manca
                            $img_db = $annuncio['immagine_url'];
                            if (!empty($img_db)) {
                                if (str_starts_with($img_db, 'http')) {
                                    $immagine_url = $img_db;
                                } else {
                                    $immagine_url = 'assets/img/' . basename($img_db);
                                }
                            } else {
                                $immagine_url = 'https://images.unsplash.com/photo-1543002588-bfa74002ed7e?auto=format&fit=crop&w=600';
                            }
                            ?>
                            <div class="col-xl-4 col-lg-6 annuncio"
                                data-title="<?php echo htmlspecialchars($annuncio['titolo']); ?>"
                                data-facolta="<?php echo $facolta_lower; ?>" data-condizione="<?php echo $condizione_lower; ?>"
                                data-prezzo="<?php echo $annuncio['prezzo']; ?>"
                                data-categoria="<?php echo $categoria_lower; ?>">
                                <div class="card h-100 border-0 shadow-sm card-annuncio">
                                    <?php
                                    $is_fav = in_array($annuncio['id_annuncio'], $favorites);
                                    $heart_class = $is_fav ? 'bi-suit-heart-fill text-danger' : 'bi-suit-heart';
                                    ?>
                                    <button class="btn-preferiti" data-id="<?php echo $annuncio['id_annuncio']; ?>"
                                        aria-label="<?php echo $is_fav ? 'Rimuovi dai preferiti' : 'Aggiungi ai preferiti'; ?>">
                                        <span class="bi <?php echo $heart_class; ?>" aria-hidden="true"></span>
                                    </button>
                                    <!-- link nell'img per andare ala pag annuncio -->
                                    <a href="shop/annuncio.php?id=<?php echo $annuncio['id_annuncio']; ?>"
                                        class="img-wrapper d-block text-decoration-none">
                                        <img src="<?php echo $immagine_url; ?>"
                                            alt="<?php echo htmlspecialchars($annuncio['titolo']); ?>" class="w-100 h-100">
                                    </a>
                                    <div class="card-body">
                                        <div class="d-flex justify-content-between align-items-start mb-2">
                                            <h3 class="h6 fw-bold mb-0 text-truncate">
                                                <?php echo htmlspecialchars($annuncio['titolo']); ?>
                                            </h3>
                                            <span class="badge bg-primary-subtle text-primary-emphasis price-badge">
                                                €<?php echo number_format($annuncio['prezzo'], 2); ?>
                                            </span>
                                        </div>
                                        <?php
                                        // first 100 characters always visible, the rest unfolds when the card is hovered or focused
                                        $descrizione = $annuncio['descrizione'] ?? '';
                                        $desc_breve = mb_substr($descrizione, 0, 100);
                                        $desc_resto = mb_substr($descrizione, 100);
                                        ?>
                                        <p class="small text-muted mb-2 card-desc">
                                            <?php echo htmlspecialchars($desc_breve); ?><?php if ($desc_resto !== ''): ?><span class="desc-ellipsis">...</span><span class="desc-expand"><span><?php echo htmlspecialchars($desc_resto); ?></span></span><?php endif; ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center mb-3">
                                            <span class="badge <?php echo $classe_categoria; ?> border">
                                                <span class="bi bi-book me-1"></span>
                                                <?php echo htmlspecialchars($annuncio['nome_categoria']); ?>
                                            </span>
                                            <small class="text-muted">
                                                <span class="bi bi-geo-alt me-1"></span>
                                                <?php echo htmlspecialchars($annuncio['nome_facolta'] ?? 'N/A'); ?>
                                            </small>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="badge 
                                <?php
                                if ($condizione_lower == 'nuovo')
                                    echo 'bg-info-subtle text-info';
                                elseif ($condizione_lower == 'ottimo')
                                    echo 'bg-success-subtle text-success';
                                elseif ($condizione_lower == 'buono')
                                    echo 'bg-warning-subtle text-warning';
                                else
                                    echo 'bg-secondary-subtle text-secondary';
                                ?>">
                                                    <?php echo htmlspecialchars($annuncio['nome_condizione']); ?>
                                                </span>
                                                <small
                                                    class="text-muted d-block mt-1"><?php echo $tempo_pubblicazione; ?></small>
                                            </div>
                                            <button class="btn btn-dark btn-sm px-3 rounded-pill aggiungi-carrello"
                                                data-id="<?php echo $annuncio['id_annuncio']; ?>">
                                                <span class="bi bi-cart-plus me-1"></span>Aggiungi
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="col-12 text-center py-5">
                            <div class="mb-3">
                                <span class="bi bi-binoculars fs-1 text-muted"></span>
                            </div>
                            <h3 class="h5 text-muted">Nessun annuncio disponibile</h3>
                            <p class="text-muted">Sii il primo a pubblicare un annuncio!</p>
                            <a href="shop/pubblica.php" class="btn btn-primary">
                                <span class="bi bi-plus-circle me-2"></span>Pubblica annuncio
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </main>

    <!-- footer -->
    <footer class="text-body pt-3 pb-3 border-top">
        <div class="container-fluid px-3 px-lg-5">
            <div class="row">
                <div class="col-12 text-start mb-3">
                    <div class="d-flex align-items-center mb-2">
                        <div class="bg-primary rounded-3 d-flex align-items-center justify-content-center me-2 me-sm-3"
                            style="width: 48px; height: 48px;">
                            <span class="bi bi-book text-white fs-3" aria-hidden="true"></span>
                        </div>
                        <h2 class="h5 fw-bold mb-0 text-body">UniboMarket</h2>
                    </div>
                    <div class="text-body ms-1">Il marketplace dedicato agli studenti universitari per comprare e
                        vendere libri e appunti in modo semplice e sicuro.</div>
                </div>

                <div class="col-md-4 col-12 mb-3 mb-md-0 text-md-center">
                    <h2 class="h5 fw-bold mb-3 text-start text-md-center">Link Rapidi</h2>
                    <ul class="list-unstyled text-start text-md-center p-0">
                        <li class="mb-2"><a href="#" class="text-body text-decoration-none">Home</a></li>
                        <li class="mb-2"><a href="chi_siamo.php" class="text-body text-decoration-none">Chi Siamo</a>
                        </li>
                    </ul>
                </div>

                <div class="col-md-4 col-12 mb-3 mb-md-0 text-md-center">
                    <h2 class="h5 fw-bold mb-3 text-start text-md-center">Contatti</h2>
                    <ul class="list-unstyled text-start text-md-center p-0">
                        <li class="mb-2"><span class="bi bi-envelope me-2"></span><a href="mailto:info@unibomarket.com"
                                class="text-body text-decoration-none">info@unibomarket.com</a></li>
                        <li class="mb-2"><span class="bi bi-phone me-2"></span><a href="tel:+391234567890"
                                class="text-body text-decoration-none">+39 123 4567890</a></li>
                        <li class="mb-2"><span class="bi bi-geo-alt me-2"></span>Via Cesare Pavese, 50, 47521 Cesena FC
                        </li>
                    </ul>
                </div>

                <div class="col-md-4 col-12 mb-3 mb-md-0 text-md-center">
                    <h2 class="h5 fw-bold mb-3 text-center text-md-center">Seguici</h2>
                    <div class="d-flex justify-content-center gap-3">
                        <a href="#" class="text-body fs-4" aria-label="Facebook"><span
                                class="bi bi-facebook"></span></a>
                        <a href="#" class="text-body fs-4" aria-label="Instagram"><span
                                class="bi bi-instagram"></span></a>
                        <a href="#" class="text-body fs-4" aria-label="Twitter"><span class="bi bi-twitter"></span></a>
                        <a href="#" class="text-body fs-4" aria-label="LinkedIn"><span
                                class="bi bi-linkedin"></span></a>
                    </div>
                </div>
            </div>

            <hr class="my-4 border-secondary">

            <div class="row">
                <div class="col-12 text-center small text-muted">
                    &copy; <?php echo date('Y'); ?> UniboMarket. Tutti i diritti riservati.
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/js/animations.js"></script>

    <script>
        // gestione tema
        const btnTema = document.getElementById('btn-tema');
        const iconaLuna = document.getElementById('icona-luna');
        const iconaSole = document.getElementById('icona-sole');

        function applicaTema(tema) {
            document.documentElement.setAttribute('data-bs-theme', tema);
            localStorage.setItem('temaPreferito', tema);
            if (tema === 'dark') {
                iconaLuna.classList.add('d-none');
                iconaSole.classList.remove('d-none');
            } else {
                iconaLuna.classList.remove('d-none');
                iconaSole.classList.add('d-none');
            }
        }

        btnTema.addEventListener('click', () => {
            const nuovoTema = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
            applicaTema(nuovoTema);
        });

        // gestione filtri
        const searchInput = document.getElementById('searchInput');
        const filterFacolta = document.getElementById('filterFacolta');
        const filterCondizioni = document.getElementById('filterCondizioni');
        const filterPrezzo = document.getElementById('filterPrezzo');
        const prezzoValore = document.getElementById('prezzoValore');
        const filterBtns = document.querySelectorAll('.filter-btn');

        function filtraAnnunci() {
            const query = searchInput.value.toLowerCase();
            const facolta = filterFacolta.value;
            const condizione = filterCondizioni.value;
            const prezzoMax = parseInt(filterPrezzo.value);
            const categoriaAttiva = document.querySelector('.filter-btn.active')?.dataset.category || 'tutti';
            prezzoValore.textContent = prezzoMax + "€";

            Anim.flip(listaAnnunci, '.annuncio', () => document.querySelectorAll('.annuncio').forEach(annuncio => {
                const titolo = annuncio.dataset.title.toLowerCase();
                const annFacolta = annuncio.dataset.facolta;
                const annCondizione = annuncio.dataset.condizione;
                const prezzo = parseInt(annuncio.dataset.prezzo);
                const categoria = annuncio.dataset.categoria;

                const matchTitolo = !query || titolo.includes(query);
                const matchFacolta = !facolta || facolta === annFacolta;
                const matchCondizione = !condizione || condizione === annCondizione;
                const matchPrezzo = prezzo <= prezzoMax;
                const matchCategoria = categoriaAttiva === 'tutti' || categoriaAttiva === categoria;

                annuncio.classList.toggle('nascosto', !(matchTitolo && matchFacolta && matchCondizione && matchPrezzo && matchCategoria));
            }));
        }

        // ordinamento animato: le card scivolano nella nuova posizione
        const listaAnnunci = document.getElementById('lista-annunci');
        const sortSelect = document.getElementById('sortAnnunci');
        document.querySelectorAll('.annuncio').forEach((el, i) => el.dataset.index = i);

        function ordinaAnnunci() {
            const criterio = sortSelect.value;
            const items = [...listaAnnunci.querySelectorAll('.annuncio')];
            const confronta = {
                'recenti': (a, b) => a.dataset.index - b.dataset.index,
                'prezzo-asc': (a, b) => parseFloat(a.dataset.prezzo) - parseFloat(b.dataset.prezzo),
                'prezzo-desc': (a, b) => parseFloat(b.dataset.prezzo) - parseFloat(a.dataset.prezzo),
                'titolo': (a, b) => a.dataset.title.localeCompare(b.dataset.title, 'it')
            }[criterio];
            Anim.flip(listaAnnunci, '.annuncio', () => items.sort(confronta).forEach(el => listaAnnunci.appendChild(el)));
        }
        sortSelect.addEventListener('change', ordinaAnnunci);

        // gestione button filtro categorie
        const categoryContainer = document.getElementById('category-filters');
        const filterAllBtn = document.getElementById('filter-all');

        categoryContainer.addEventListener('click', function (e) {
            if (e.target.classList.contains('filter-btn')) {
                const clickedCategory = e.target.getAttribute('data-category');

                // rimuove le classi attive da tutti i bottoni
                filterBtns.forEach(btn => {
                    btn.classList.remove('active', 'btn-primary');
                    btn.classList.add('btn-outline-secondary');
                });

                // aggiunge le classi attive al bottone cliccato
                e.target.classList.remove('btn-outline-secondary');
                e.target.classList.add('active', 'btn-primary');

                filtraAnnunci();
            }
        });

        function resetFiltri() {
            searchInput.value = '';
            filterFacolta.value = '';
            filterCondizioni.value = '';
            filterPrezzo.value = 100;
            prezzoValore.textContent = '100€';
            if (sortSelect.value !== 'recenti') {
                sortSelect.value = 'recenti';
                ordinaAnnunci();
            }

            filterBtns.forEach(btn => {
                btn.classList.remove('active', 'btn-primary');
                btn.classList.add('btn-outline-secondary');
                if (btn.dataset.category === 'tutti') {
                    btn.classList.remove('btn-outline-secondary');
                    btn.classList.add('active', 'btn-primary');
                }
            });

            filtraAnnunci();
        }

        // listener per i filtri
        searchInput.addEventListener('input', filtraAnnunci);
        filterFacolta.addEventListener('change', filtraAnnunci);
        filterCondizioni.addEventListener('change', filtraAnnunci);
        filterPrezzo.addEventListener('input', filtraAnnunci);

        document.querySelectorAll('.btn-preferiti').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const icon = this.querySelector('span.bi');
                const id = this.dataset.id;

                const isAdded = icon.classList.contains('bi-suit-heart-fill');
                const url = isAdded ? 'user/rimuovi_preferiti.php' : 'user/aggiungi_preferiti.php';

                fetch(url, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_annuncio: id })
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            // aggiornamento contatore header
                            const counter = document.getElementById('fav-counter-header');
                            if (data.count !== undefined && counter) {
                                counter.textContent = data.count;
                                if (data.count > 0) counter.classList.remove('d-none');
                                else counter.classList.add('d-none');
                            }

                            Anim.heartPop(this, !isAdded);
                            Anim.bump(counter);
                            if (isAdded) {
                                icon.classList.remove('bi-suit-heart-fill', 'text-danger');
                                icon.classList.add('bi-suit-heart');
                                this.setAttribute('aria-label', 'Aggiungi ai preferiti');
                                showToast("Rimosso dai preferiti.", true);
                            } else {
                                icon.classList.remove('bi-suit-heart');
                                icon.classList.add('bi-suit-heart-fill', 'text-danger');
                                this.setAttribute('aria-label', 'Rimuovi dai preferiti');
                                showToast("Aggiunto ai preferiti!", true);
                            }
                        } else {
                            showToast(data.message, false);
                        }
                    })
                    .catch(err => showToast('Errore di comunicazione', false));
            });
        });

        // gestione hamburger
        function showToast(message, isSuccess = true) {
            let toastEl = document.getElementById('liveToast');
            if (!toastEl) return;

            const toastBody = toastEl.querySelector('.toast-body');
            const toastHeader = toastEl.querySelector('.toast-header');

            toastBody.textContent = message;

            // colore header in base al tipo
            if (isSuccess) {
                toastHeader.classList.remove('text-danger');
                toastHeader.classList.add('text-success');
            } else {
                toastHeader.classList.remove('text-success');
                toastHeader.classList.add('text-danger');
            }

            const toast = new bootstrap.Toast(toastEl, { delay: 3000 });
            toast.show();
        }

        document.querySelectorAll('.aggiungi-carrello').forEach(btn => {
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                const idAnnuncio = this.dataset.id;

                fetch('shop/aggiungi_carrello.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id_annuncio: idAnnuncio })
                })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            showToast(data.message, true);
                            const counter = document.getElementById('cart-counter-header');
                            if (data.count !== undefined) {
                                counter.textContent = data.count;
                                counter.classList.remove('d-none');
                                Anim.bump(counter);
                                Anim.bump(counter.parentElement.querySelector('.bi'));
                            }
                        } else {
                            showToast(data.message, false);
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showToast('Errore di comunicazione con il server.', false);
                    });
            });
        });

        // indicatore che scorre sotto la categoria attiva
        Anim.tabIndicator(categoryContainer, '.filter-btn', '.filter-btn.active', 'pill');

        // sui dispositivi touch un tap sulla descrizione la espande
        document.querySelectorAll('.card-desc').forEach(desc => {
            desc.addEventListener('click', () => desc.closest('.card-annuncio').classList.toggle('is-expanded'));
        });

        // inizializzazione
        document.addEventListener('DOMContentLoaded', () => {
            const temaSalvato = localStorage.getItem('temaPreferito') || 'light';
            applicaTema(temaSalvato);
        });
    </script>

    <div class="toast-container position-fixed top-0 start-50 translate-middle-x p-3" style="z-index: 1050">
        <div id="liveToast" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header">
                <strong class="me-auto">UniboMarket</strong>
                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
            <div class="toast-body">
                Notifica
            </div>
        </div>
    </div>
</body>

</html>