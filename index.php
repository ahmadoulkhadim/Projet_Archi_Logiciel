<?php
// ============================================================
//  index.php — Page d'accueil publique
//  Fonctionnalités : liste articles, pagination, filtre catégorie
// ============================================================

session_start();
require_once 'db.php';

// ── Paramètres URL ────────────────────────────────────────────
$page      = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$catId     = isset($_GET['categorie']) ? (int)$_GET['categorie'] : null;
$search    = isset($_GET['q']) ? trim($_GET['q']) : '';
$articleId = isset($_GET['article']) ? (int)$_GET['article'] : null;

$parPage   = 6; // articles par page

// ── Catégories pour le menu ───────────────────────────────────
$categories = $pdo->query("SELECT * FROM Categorie ORDER BY libelle")->fetchAll();

// ── Article détail ────────────────────────────────────────────
$articleDetail = null;
if ($articleId) {
    $stmt = $pdo->prepare("
        SELECT a.*, c.libelle AS cat_libelle
        FROM Article a JOIN Categorie c ON a.categorie = c.id
        WHERE a.id = ?
    ");
    $stmt->execute([$articleId]);
    $articleDetail = $stmt->fetch();
}

// ── Liste avec pagination ─────────────────────────────────────
if (!$articleDetail) {
    // Construire la requête dynamiquement
    $where  = "WHERE 1=1";
    $params = [];

    if ($catId) {
        $where .= " AND a.categorie = ?";
        $params[] = $catId;
    }
    if ($search !== '') {
        $where .= " AND (a.titre LIKE ? OR a.contenu LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    // Compter le total pour la pagination
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM Article a $where");
    $stmtCount->execute($params);
    $total = (int)$stmtCount->fetchColumn();

    $totalPages = max(1, ceil($total / $parPage));
    $page       = min($page, $totalPages);
    $offset     = ($page - 1) * $parPage;

    // Récupérer les articles de la page courante
    $sql = "
        SELECT a.*, c.libelle AS cat_libelle
        FROM Article a JOIN Categorie c ON a.categorie = c.id
        $where
        ORDER BY a.dateCreation DESC
        LIMIT $parPage OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $articles = $stmt->fetchAll();
}

// ── Helpers ───────────────────────────────────────────────────
$icons = ['Sport'=>'⚽','Santé'=>'🏥','Education'=>'📚','Politique'=>'🏛️'];

function excerpt($t, $n = 150) {
    return strlen($t) > $n ? substr($t, 0, strrpos(substr($t,0,$n),' ')).'…' : $t;
}
function fdate($d) {
    $m = ['Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'];
    $t = strtotime($d);
    return date('d',$t).' '.$m[date('n',$t)-1].' '.date('Y',$t);
}
function buildUrl($extra = []) {
    $params = array_merge($_GET, $extra);
    unset($params['article']); // ne pas garder l'article dans les liens de nav
    return 'index.php?' . http_build_query(array_filter($params, fn($v) => $v !== '' && $v !== null));
}
function badgeClass($cat) {
    return 'badge-'.strtolower(str_replace('é','e', $cat));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MGLSI News</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<!-- ═══ HEADER ═══ -->
<header class="site-header">
    <div class="header-inner">
        <div class="header-top">
            <a href="index.php" class="site-logo">MGLSI<span>News</span></a>

            <!-- Recherche -->
            <form class="search-form" method="GET" action="index.php">
                <?php if ($catId): ?><input type="hidden" name="categorie" value="<?= $catId ?>"><?php endif; ?>
                <input type="text" name="q" placeholder="Rechercher un article…" value="<?= htmlspecialchars($search) ?>">
                <button type="submit">🔍</button>
            </form>

            <!-- Connexion / profil -->
            <div class="header-actions">
                <?php if (isset($_SESSION['user'])): ?>
                    <span class="user-badge">👤 <?= htmlspecialchars($_SESSION['user']['login']) ?> (<?= $_SESSION['user']['role'] ?>)</span>
                    <?php if (in_array($_SESSION['user']['role'], ['editeur','admin'])): ?>
                        <a href="admin.php" class="btn-login">⚙️ Admin</a>
                    <?php endif; ?>
                    <a href="logout.php" class="btn-logout">Déconnexion</a>
                <?php else: ?>
                    <a href="login.php" class="btn-login">🔑 Connexion</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Menu catégories -->
        <nav class="main-nav">
            <a href="index.php" class="nav-link <?= (!$catId && !$search) ? 'active' : '' ?>">🗞️ Toutes</a>
            <?php foreach ($categories as $cat): ?>
                <a href="index.php?categorie=<?= $cat['id'] ?>"
                   class="nav-link <?= ($catId == $cat['id']) ? 'active' : '' ?>">
                    <?= $icons[$cat['libelle']] ?? '📰' ?> <?= htmlspecialchars($cat['libelle']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
</header>

<!-- ═══ CONTENU ═══ -->
<main class="main-content">

<?php if ($articleDetail): ?>

    <!-- VUE DÉTAIL ARTICLE -->
    <div class="article-detail-wrap">
        <a href="<?= buildUrl() ?>" class="back-link">← Retour à la liste</a>
        <article class="article-detail">
            <div class="card-meta">
                <?php $bl = strtolower($articleDetail['cat_libelle']); ?>
                <span class="badge badge-<?= $bl ?>">
                    <?= $icons[$articleDetail['cat_libelle']] ?? '📰' ?>
                    <?= htmlspecialchars($articleDetail['cat_libelle']) ?>
                </span>
                <span class="card-date"><?= fdate($articleDetail['dateCreation']) ?></span>
            </div>
            <h1 class="article-detail-title"><?= htmlspecialchars($articleDetail['titre']) ?></h1>
            <div class="article-divider"></div>
            <div class="article-content">
                <?= nl2br(htmlspecialchars($articleDetail['contenu'])) ?>
            </div>
        </article>
    </div>

<?php else: ?>

    <!-- VUE LISTE + PAGINATION -->
    <div class="page-title-bar">
        <h1 class="page-title">
            <?php if ($search): ?>
                Résultats pour "<em><?= htmlspecialchars($search) ?></em>"
            <?php elseif ($catId): ?>
                <?php foreach ($categories as $c): if ($c['id']==$catId): ?>
                    <?= $icons[$c['libelle']] ?? '' ?> <?= htmlspecialchars($c['libelle']) ?>
                <?php endif; endforeach; ?>
            <?php else: ?>
                À la une
            <?php endif; ?>
        </h1>
        <span class="count-badge"><?= $total ?> article<?= $total > 1 ? 's' : '' ?></span>
    </div>

    <?php if (empty($articles)): ?>
        <div class="empty">
            <span class="icon">🔍</span>
            <p>Aucun article trouvé.</p>
            <br><a href="index.php" class="btn btn-primary">Voir tous les articles</a>
        </div>
    <?php else: ?>

        <div class="articles-grid">
            <?php foreach ($articles as $a):
                $bl = strtolower($a['cat_libelle']);
            ?>
            <article class="article-card">
                <div class="card-accent accent-<?= $bl ?>"></div>
                <div class="card-body">
                    <div class="card-meta">
                        <span class="badge badge-<?= $bl ?>">
                            <?= $icons[$a['cat_libelle']] ?? '📰' ?>
                            <?= htmlspecialchars($a['cat_libelle']) ?>
                        </span>
                        <span class="card-date"><?= fdate($a['dateCreation']) ?></span>
                    </div>
                    <h2 class="card-title">
                        <a href="index.php?article=<?= $a['id'] ?><?= $catId ? "&categorie=$catId" : '' ?>">
                            <?= htmlspecialchars($a['titre']) ?>
                        </a>
                    </h2>
                    <p class="card-excerpt"><?= htmlspecialchars(excerpt($a['contenu'])) ?></p>
                    <a href="index.php?article=<?= $a['id'] ?>" class="read-more">Lire la suite →</a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>

        <!-- PAGINATION -->
        <?php if ($totalPages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="<?= buildUrl(['page' => $page - 1]) ?>" class="prev-next">← Précédent</a>
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <?php if ($i == $page): ?>
                    <span class="current"><?= $i ?></span>
                <?php else: ?>
                    <a href="<?= buildUrl(['page' => $i]) ?>"><?= $i ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="<?= buildUrl(['page' => $page + 1]) ?>" class="prev-next">Suivant →</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>

    <?php endif; ?>

<?php endif; ?>

</main>

<footer class="site-footer">
    © <?= date('Y') ?> <span>MGLSI News</span> — Tous droits réservés
</footer>

</body>
</html>
