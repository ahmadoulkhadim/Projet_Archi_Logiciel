<?php
// ============================================================
//  admin.php — Panneau d'administration
//  Rôles : editeur (articles + catégories)
//          admin   (tout + utilisateurs + jetons)
// ============================================================

session_start();
require_once 'db.php';

// ── Vérification : seuls éditeurs et admins peuvent entrer ───
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['editeur','admin'])) {
    header('Location: login.php');
    exit;
}

$role    = $_SESSION['user']['role'];
$isAdmin = ($role === 'admin');
$action  = $_GET['action'] ?? 'dashboard';
$msg     = '';
$msgType = '';

// ============================================================
//  TRAITEMENT DES FORMULAIRES (POST)
// ============================================================

// ── Ajouter article ──────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_article'])) {
    $titre   = trim($_POST['titre']);
    $contenu = trim($_POST['contenu']);
    $cat     = (int)$_POST['categorie'];
    if ($titre && $contenu && $cat) {
        $pdo->prepare("INSERT INTO Article (titre,contenu,categorie) VALUES (?,?,?)")
            ->execute([$titre,$contenu,$cat]);
        $msg = "✅ Article ajouté avec succès."; $msgType='success'; $action='articles';
    } else { $msg="⚠️ Tous les champs sont obligatoires."; $msgType='error'; }
}

// ── Modifier article ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit_article'])) {
    $id=$_POST['id']; $titre=trim($_POST['titre']);
    $contenu=trim($_POST['contenu']); $cat=(int)$_POST['categorie'];
    if ($id && $titre && $contenu && $cat) {
        $pdo->prepare("UPDATE Article SET titre=?,contenu=?,categorie=?,dateModification=NOW() WHERE id=?")
            ->execute([$titre,$contenu,$cat,$id]);
        $msg="✅ Article modifié."; $msgType='success'; $action='articles';
    }
}

// ── Supprimer article ────────────────────────────────────────
if (isset($_GET['del_article'])) {
    $pdo->prepare("DELETE FROM Article WHERE id=?")->execute([(int)$_GET['del_article']]);
    $msg="🗑️ Article supprimé."; $msgType='info'; $action='articles';
}

// ── Ajouter catégorie ────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_cat'])) {
    $lib = trim($_POST['libelle']);
    if ($lib) {
        $pdo->prepare("INSERT INTO Categorie (libelle) VALUES (?)")->execute([$lib]);
        $msg="✅ Catégorie ajoutée."; $msgType='success';
    }
    $action='categories';
}

// ── Modifier catégorie ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit_cat'])) {
    $pdo->prepare("UPDATE Categorie SET libelle=? WHERE id=?")
        ->execute([trim($_POST['libelle']), (int)$_POST['id']]);
    $msg="✅ Catégorie modifiée."; $msgType='success'; $action='categories';
}

// ── Supprimer catégorie ──────────────────────────────────────
if (isset($_GET['del_cat'])) {
    $nb = $pdo->prepare("SELECT COUNT(*) FROM Article WHERE categorie=?");
    $nb->execute([(int)$_GET['del_cat']]);
    if ($nb->fetchColumn() > 0) {
        $msg="❌ Impossible : des articles utilisent cette catégorie."; $msgType='error';
    } else {
        $pdo->prepare("DELETE FROM Categorie WHERE id=?")->execute([(int)$_GET['del_cat']]);
        $msg="🗑️ Catégorie supprimée."; $msgType='info';
    }
    $action='categories';
}

// ── (ADMIN) Ajouter utilisateur ──────────────────────────────
if ($isAdmin && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['add_user'])) {
    $login = trim($_POST['login']);
    $mdp   = trim($_POST['motDePasse']);
    $r     = $_POST['role'];
    if ($login && $mdp && in_array($r,['visiteur','editeur','admin'])) {
        try {
            $pdo->prepare("INSERT INTO Utilisateur (login,motDePasse,role) VALUES (?,SHA2(?,256),?)")
                ->execute([$login,$mdp,$r]);
            $msg="✅ Utilisateur ajouté."; $msgType='success';
        } catch(Exception $e) {
            $msg="❌ Login déjà existant."; $msgType='error';
        }
    } else { $msg="⚠️ Champs invalides."; $msgType='error'; }
    $action='users';
}

// ── (ADMIN) Modifier utilisateur ─────────────────────────────
if ($isAdmin && $_SERVER['REQUEST_METHOD']==='POST' && isset($_POST['edit_user'])) {
    $id=$_POST['id']; $login=trim($_POST['login']); $r=$_POST['role'];
    $mdp = trim($_POST['motDePasse']);
    if ($mdp) {
        $pdo->prepare("UPDATE Utilisateur SET login=?,motDePasse=SHA2(?,256),role=? WHERE id=?")
            ->execute([$login,$mdp,$r,$id]);
    } else {
        $pdo->prepare("UPDATE Utilisateur SET login=?,role=? WHERE id=?")
            ->execute([$login,$r,$id]);
    }
    $msg="✅ Utilisateur modifié."; $msgType='success'; $action='users';
}

// ── (ADMIN) Supprimer utilisateur ────────────────────────────
if ($isAdmin && isset($_GET['del_user'])) {
    $id = (int)$_GET['del_user'];
    if ($id !== $_SESSION['user']['id']) {
        $pdo->prepare("DELETE FROM Utilisateur WHERE id=?")->execute([$id]);
        $msg="🗑️ Utilisateur supprimé."; $msgType='info';
    } else {
        $msg="❌ Vous ne pouvez pas supprimer votre propre compte."; $msgType='error';
    }
    $action='users';
}

// ── (ADMIN) Ajouter jeton ────────────────────────────────────
if ($isAdmin && isset($_GET['add_jeton'])) {
    $valeur = strtoupper(bin2hex(random_bytes(16)));
    $pdo->prepare("INSERT INTO Jeton (valeur) VALUES (?)")->execute([$valeur]);
    $msg="✅ Jeton généré : $valeur"; $msgType='success'; $action='jetons';
}

// ── (ADMIN) Supprimer jeton ──────────────────────────────────
if ($isAdmin && isset($_GET['del_jeton'])) {
    $pdo->prepare("DELETE FROM Jeton WHERE id=?")->execute([(int)$_GET['del_jeton']]);
    $msg="🗑️ Jeton supprimé."; $msgType='info'; $action='jetons';
}

// ============================================================
//  LECTURE DES DONNÉES
// ============================================================

$categories = $pdo->query("SELECT * FROM Categorie ORDER BY libelle")->fetchAll();
$articles   = $pdo->query("
    SELECT a.*, c.libelle AS cat_libelle
    FROM Article a JOIN Categorie c ON a.categorie=c.id
    ORDER BY a.dateCreation DESC
")->fetchAll();

$users  = $isAdmin ? $pdo->query("SELECT * FROM Utilisateur ORDER BY role,login")->fetchAll() : [];
$jetons = $isAdmin ? $pdo->query("SELECT * FROM Jeton ORDER BY dateCreation DESC")->fetchAll() : [];

// Article à éditer
$editArticle = null;
if (isset($_GET['edit_article'])) {
    $s = $pdo->prepare("SELECT * FROM Article WHERE id=?");
    $s->execute([(int)$_GET['edit_article']]);
    $editArticle = $s->fetch();
    $action = 'form_article';
}

// Catégorie à éditer
$editCat = null;
if (isset($_GET['edit_cat'])) {
    $s = $pdo->prepare("SELECT * FROM Categorie WHERE id=?");
    $s->execute([(int)$_GET['edit_cat']]);
    $editCat = $s->fetch();
    $action = 'categories';
}

// Utilisateur à éditer
$editUser = null;
if ($isAdmin && isset($_GET['edit_user'])) {
    $s = $pdo->prepare("SELECT * FROM Utilisateur WHERE id=?");
    $s->execute([(int)$_GET['edit_user']]);
    $editUser = $s->fetch();
    $action = 'users';
}

// Statistiques dashboard
$nbArticles = count($articles);
$nbCats     = count($categories);
$nbUsers    = $isAdmin ? count($users) : 0;
$nbJetons   = $isAdmin ? count($jetons) : 0;
$icons = ['Sport'=>'⚽','Santé'=>'🏥','Education'=>'📚','Politique'=>'🏛️'];

function fdate($d) {
    $m=['Jan','Fév','Mar','Avr','Mai','Jun','Jul','Aoû','Sep','Oct','Nov','Déc'];
    $t=strtotime($d);
    return date('d',$t).' '.$m[date('n',$t)-1].' '.date('Y H:i',$t);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin — MGLSI News</title>
    <link rel="stylesheet" href="style.css">
</head>
<body style="background:#F3EFE8;">

<!-- Barre admin -->
<div class="admin-bar">
    <strong>⚙️ Administration</strong>
    <span class="sep">|</span>
    <a href="admin.php?action=dashboard">📊 Dashboard</a>
    <a href="admin.php?action=articles">📰 Articles</a>
    <a href="admin.php?action=form_article">✏️ Nouvel article</a>
    <a href="admin.php?action=categories">🗂️ Catégories</a>
    <?php if ($isAdmin): ?>
        <a href="admin.php?action=users">👥 Utilisateurs</a>
        <a href="admin.php?action=jetons">🔐 Jetons SOAP</a>
    <?php endif; ?>
    <span class="sep">|</span>
    <a href="index.php">← Voir le site</a>
    <a href="logout.php" style="color:var(--sport);">Déconnexion</a>
</div>

<div class="admin-wrap">

    <?php if ($msg): ?>
        <div class="alert alert-<?= $msgType ?>"><?= htmlspecialchars($msg) ?></div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════
         DASHBOARD
    ══════════════════════════════════════════ -->
    <?php if ($action === 'dashboard'): ?>

    <div class="admin-header">
        <h1>Tableau de bord</h1>
        <p>Bonjour <?= htmlspecialchars($_SESSION['user']['login']) ?> 👋 — Rôle : <strong><?= $role ?></strong></p>
    </div>

    <div class="stats">
        <div class="stat-card">
            <span class="stat-icon">📰</span>
            <div><div class="stat-val"><?= $nbArticles ?></div><div class="stat-lbl">Articles</div></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon">🗂️</span>
            <div><div class="stat-val"><?= $nbCats ?></div><div class="stat-lbl">Catégories</div></div>
        </div>
        <?php if ($isAdmin): ?>
        <div class="stat-card">
            <span class="stat-icon">👥</span>
            <div><div class="stat-val"><?= $nbUsers ?></div><div class="stat-lbl">Utilisateurs</div></div>
        </div>
        <div class="stat-card">
            <span class="stat-icon">🔐</span>
            <div><div class="stat-val"><?= $nbJetons ?></div><div class="stat-lbl">Jetons SOAP</div></div>
        </div>
        <?php endif; ?>
    </div>

    <div class="section-bar">
        <h2>Derniers articles</h2>
        <a href="admin.php?action=form_article" class="btn btn-gold">+ Nouvel article</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Titre</th><th>Catégorie</th><th>Date</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach (array_slice($articles,0,5) as $a): $bl=strtolower($a['cat_libelle']); ?>
            <tr>
                <td class="td-title"><?= htmlspecialchars($a['titre']) ?></td>
                <td><span class="badge badge-<?= $bl ?>"><?= $icons[$a['cat_libelle']]??'📰' ?> <?= $a['cat_libelle'] ?></span></td>
                <td class="td-muted"><?= fdate($a['dateCreation']) ?></td>
                <td><div class="actions">
                    <a href="admin.php?edit_article=<?= $a['id'] ?>" class="btn btn-edit">✏️</a>
                    <button onclick="confirmDel('admin.php?del_article=<?= $a['id'] ?>','<?= addslashes(htmlspecialchars($a['titre'])) ?>')" class="btn btn-danger">🗑️</button>
                </div></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ══════════════════════════════════════════
         LISTE ARTICLES
    ══════════════════════════════════════════ -->
    <?php elseif ($action === 'articles'): ?>

    <div class="admin-header"><h1>Articles</h1><p><?= $nbArticles ?> au total</p></div>
    <div class="section-bar">
        <h2>Tous les articles</h2>
        <a href="admin.php?action=form_article" class="btn btn-gold">+ Nouvel article</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Titre</th><th>Catégorie</th><th>Date création</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($articles as $a): $bl=strtolower($a['cat_libelle']); ?>
            <tr>
                <td class="td-muted"><?= $a['id'] ?></td>
                <td class="td-title"><?= htmlspecialchars($a['titre']) ?></td>
                <td><span class="badge badge-<?= $bl ?>"><?= $icons[$a['cat_libelle']]??'📰' ?> <?= $a['cat_libelle'] ?></span></td>
                <td class="td-muted"><?= fdate($a['dateCreation']) ?></td>
                <td><div class="actions">
                    <a href="admin.php?edit_article=<?= $a['id'] ?>" class="btn btn-edit">✏️ Modifier</a>
                    <button onclick="confirmDel('admin.php?action=articles&del_article=<?= $a['id'] ?>','<?= addslashes(htmlspecialchars($a['titre'])) ?>')" class="btn btn-danger">🗑️</button>
                </div></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ══════════════════════════════════════════
         FORMULAIRE ARTICLE (Ajout / Modification)
    ══════════════════════════════════════════ -->
    <?php elseif ($action === 'form_article'): ?>

    <div class="admin-header">
        <h1><?= $editArticle ? '✏️ Modifier l\'article' : '✏️ Nouvel article' ?></h1>
    </div>
    <div class="form-card">
        <form method="POST" action="admin.php?action=form_article">
            <?php if ($editArticle): ?>
                <input type="hidden" name="id" value="<?= $editArticle['id'] ?>">
            <?php endif; ?>
            <div class="form-group">
                <label>Titre</label>
                <input type="text" name="titre" placeholder="Titre de l'article"
                       value="<?= htmlspecialchars($editArticle['titre'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Catégorie</label>
                <select name="categorie" required>
                    <option value="">-- Choisir --</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>"
                        <?= (isset($editArticle) && $editArticle['categorie']==$cat['id']) ? 'selected':'' ?>>
                        <?= $icons[$cat['libelle']]??'📰' ?> <?= htmlspecialchars($cat['libelle']) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Contenu</label>
                <textarea name="contenu" required><?= htmlspecialchars($editArticle['contenu'] ?? '') ?></textarea>
            </div>
            <div class="form-actions">
                <button type="submit" name="<?= $editArticle ? 'edit_article':'add_article' ?>" class="btn btn-gold">
                    <?= $editArticle ? '💾 Enregistrer' : '🚀 Publier' ?>
                </button>
                <a href="admin.php?action=articles" class="btn btn-ghost">Annuler</a>
            </div>
        </form>
    </div>

    <!-- ══════════════════════════════════════════
         CATÉGORIES
    ══════════════════════════════════════════ -->
    <?php elseif ($action === 'categories'): ?>

    <div class="admin-header"><h1>🗂️ Catégories</h1></div>

    <div class="form-card">
        <form method="POST" action="admin.php?action=categories">
            <?php if ($editCat): ?><input type="hidden" name="id" value="<?= $editCat['id'] ?>"><?php endif; ?>
            <div style="display:flex;gap:10px;align-items:flex-end;">
                <div class="form-group" style="flex:1;margin-bottom:0;">
                    <label><?= $editCat ? 'Renommer la catégorie' : 'Nouvelle catégorie' ?></label>
                    <input type="text" name="libelle" placeholder="Ex : Culture, Économie…"
                           value="<?= htmlspecialchars($editCat['libelle'] ?? '') ?>" required>
                </div>
                <button type="submit" name="<?= $editCat ? 'edit_cat':'add_cat' ?>" class="btn btn-gold">
                    <?= $editCat ? '💾 Modifier' : '+ Ajouter' ?>
                </button>
                <?php if ($editCat): ?><a href="admin.php?action=categories" class="btn btn-ghost">Annuler</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Libellé</th><th>Nb articles</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($categories as $cat):
                $nb = $pdo->prepare("SELECT COUNT(*) FROM Article WHERE categorie=?");
                $nb->execute([$cat['id']]);
                $n = $nb->fetchColumn();
                $bl = strtolower($cat['libelle']);
            ?>
            <tr>
                <td class="td-muted"><?= $cat['id'] ?></td>
                <td><span class="badge badge-<?= $bl ?>"><?= $icons[$cat['libelle']]??'📰' ?> <?= htmlspecialchars($cat['libelle']) ?></span></td>
                <td class="td-muted"><?= $n ?> article<?= $n>1?'s':'' ?></td>
                <td><div class="actions">
                    <a href="admin.php?action=categories&edit_cat=<?= $cat['id'] ?>" class="btn btn-edit">✏️ Renommer</a>
                    <?php if ($n==0): ?>
                        <button onclick="confirmDel('admin.php?action=categories&del_cat=<?= $cat['id'] ?>','<?= addslashes($cat['libelle']) ?>')" class="btn btn-danger">🗑️</button>
                    <?php else: ?>
                        <button class="btn btn-danger" disabled title="Des articles utilisent cette catégorie" style="opacity:.4;cursor:not-allowed;">🗑️</button>
                    <?php endif; ?>
                </div></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ══════════════════════════════════════════
         UTILISATEURS (ADMIN SEULEMENT)
    ══════════════════════════════════════════ -->
    <?php elseif ($action === 'users' && $isAdmin): ?>

    <div class="admin-header"><h1>👥 Utilisateurs</h1><p><?= $nbUsers ?> compte(s)</p></div>

    <div class="form-card">
        <h3 style="margin-bottom:18px;font-size:1rem;"><?= $editUser ? 'Modifier l\'utilisateur' : 'Ajouter un utilisateur' ?></h3>
        <form method="POST" action="admin.php?action=users">
            <?php if ($editUser): ?><input type="hidden" name="id" value="<?= $editUser['id'] ?>"><?php endif; ?>
            <div class="form-group">
                <label>Login</label>
                <input type="text" name="login" placeholder="Identifiant unique"
                       value="<?= htmlspecialchars($editUser['login'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Mot de passe <?= $editUser ? '(laisser vide = inchangé)' : '' ?></label>
                <input type="password" name="motDePasse" placeholder="Mot de passe" <?= $editUser?'':'required' ?>>
            </div>
            <div class="form-group">
                <label>Rôle</label>
                <select name="role" required>
                    <option value="visiteur" <?= (isset($editUser) && $editUser['role']==='visiteur')?'selected':'' ?>>Visiteur</option>
                    <option value="editeur"  <?= (isset($editUser) && $editUser['role']==='editeur') ?'selected':'' ?>>Éditeur</option>
                    <option value="admin"    <?= (isset($editUser) && $editUser['role']==='admin')   ?'selected':'' ?>>Administrateur</option>
                </select>
            </div>
            <div class="form-actions">
                <button type="submit" name="<?= $editUser?'edit_user':'add_user' ?>" class="btn btn-gold">
                    <?= $editUser ? '💾 Modifier' : '+ Ajouter' ?>
                </button>
                <?php if ($editUser): ?><a href="admin.php?action=users" class="btn btn-ghost">Annuler</a><?php endif; ?>
            </div>
        </form>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Login</th><th>Rôle</th><th>Actions</th></tr></thead>
            <tbody>
            <?php foreach ($users as $u): ?>
            <tr>
                <td class="td-muted"><?= $u['id'] ?></td>
                <td class="td-title"><?= htmlspecialchars($u['login']) ?></td>
                <td>
                    <?php
                    $roleLabel = ['admin'=>'🔴 Admin','editeur'=>'🟡 Éditeur','visiteur'=>'🟢 Visiteur'];
                    echo $roleLabel[$u['role']] ?? $u['role'];
                    ?>
                </td>
                <td><div class="actions">
                    <a href="admin.php?action=users&edit_user=<?= $u['id'] ?>" class="btn btn-edit">✏️</a>
                    <?php if ($u['id'] != $_SESSION['user']['id']): ?>
                        <button onclick="confirmDel('admin.php?action=users&del_user=<?= $u['id'] ?>','<?= addslashes(htmlspecialchars($u['login'])) ?>')" class="btn btn-danger">🗑️</button>
                    <?php else: ?>
                        <button class="btn btn-danger" disabled style="opacity:.3">🗑️</button>
                    <?php endif; ?>
                </div></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- ══════════════════════════════════════════
         JETONS SOAP (ADMIN SEULEMENT)
    ══════════════════════════════════════════ -->
    <?php elseif ($action === 'jetons' && $isAdmin): ?>

    <div class="admin-header">
        <h1>🔐 Jetons d'authentification SOAP</h1>
        <p>Ces jetons permettent d'accéder aux services web SOAP sécurisés.</p>
    </div>

    <div class="section-bar">
        <h2>Jetons actifs (<?= $nbJetons ?>)</h2>
        <a href="admin.php?action=jetons&add_jeton=1" class="btn btn-gold">+ Générer un jeton</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead><tr><th>#</th><th>Valeur du jeton</th><th>Date création</th><th>Action</th></tr></thead>
            <tbody>
            <?php if (empty($jetons)): ?>
                <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:30px;">Aucun jeton. Cliquez sur "Générer".</td></tr>
            <?php endif; ?>
            <?php foreach ($jetons as $j): ?>
            <tr>
                <td class="td-muted"><?= $j['id'] ?></td>
                <td><code style="font-size:.8rem;background:#F3EFE8;padding:4px 8px;border-radius:4px;"><?= htmlspecialchars($j['valeur']) ?></code></td>
                <td class="td-muted"><?= fdate($j['dateCreation']) ?></td>
                <td>
                    <button onclick="confirmDel('admin.php?action=jetons&del_jeton=<?= $j['id'] ?>','ce jeton')" class="btn btn-danger">🗑️ Supprimer</button>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="form-card" style="background:#FEF9EE;border:1px solid var(--gold);">
        <p style="font-size:.85rem;color:var(--muted);">
            💡 <strong>Comment utiliser un jeton ?</strong><br>
            Copiez la valeur du jeton et passez-la dans chaque requête SOAP dans le paramètre <code>jeton</code>.
            Le service web vérifiera sa validité avant d'exécuter l'opération.
        </p>
    </div>

    <?php else: ?>
        <div class="empty"><span class="icon">🚫</span><p>Accès refusé ou page introuvable.</p></div>
    <?php endif; ?>

</div><!-- /admin-wrap -->

<!-- Confirm dialog -->
<div class="overlay" id="overlay">
    <div class="overlay-box">
        <h3>Confirmer la suppression</h3>
        <p id="overlay-msg">Cette action est irréversible.</p>
        <div class="overlay-btns">
            <a id="overlay-btn" href="#" class="btn btn-danger">Supprimer</a>
            <button onclick="document.getElementById('overlay').classList.remove('show')" class="btn btn-ghost">Annuler</button>
        </div>
    </div>
</div>

<script>
function confirmDel(url, name) {
    document.getElementById('overlay-msg').textContent = 'Supprimer "' + name + '" ? Cette action est irréversible.';
    document.getElementById('overlay-btn').href = url;
    document.getElementById('overlay').classList.add('show');
}
document.getElementById('overlay').addEventListener('click', function(e) {
    if (e.target === this) this.classList.remove('show');
});
</script>

</body>
</html>
