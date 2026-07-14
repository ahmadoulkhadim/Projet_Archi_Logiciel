<?php
// ============================================================
//  login.php — Authentification des utilisateurs
// ============================================================

session_start();

// Si déjà connecté, rediriger directement
if (isset($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}

require_once 'db.php';

$erreur = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $mdp   = trim($_POST['motDePasse'] ?? '');

    if ($login && $mdp) {
        // On cherche l'utilisateur avec ce login et ce mot de passe (SHA256)
        $stmt = $pdo->prepare("
            SELECT * FROM Utilisateur
            WHERE login = ? AND motDePasse = SHA2(?, 256)
        ");
        $stmt->execute([$login, $mdp]);
        $user = $stmt->fetch();

        if ($user) {
            // Connexion réussie : on stocke les infos en session
            $_SESSION['user'] = [
                'id'    => $user['id'],
                'login' => $user['login'],
                'role'  => $user['role']
            ];
            // Rediriger selon le rôle
            if (in_array($user['role'], ['editeur', 'admin'])) {
                header('Location: admin.php');
            } else {
                header('Location: index.php');
            }
            exit;
        } else {
            $erreur = 'Login ou mot de passe incorrect.';
        }
    } else {
        $erreur = 'Veuillez remplir tous les champs.';
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion — MGLSI News</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
    <div class="header-inner">
        <div class="header-top">
            <a href="index.php" class="site-logo">MGLSI<span>News</span></a>
        </div>
    </div>
</header>

<main class="main-content">
    <div class="auth-wrap">
        <h1 class="auth-title">🔑 Connexion</h1>
        <p class="auth-sub">Accès réservé aux éditeurs et administrateurs</p>

        <?php if ($erreur): ?>
            <div class="alert alert-error"><?= htmlspecialchars($erreur) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="login">Login</label>
                <input type="text" id="login" name="login"
                       placeholder="Votre identifiant"
                       value="<?= htmlspecialchars($_POST['login'] ?? '') ?>"
                       required autofocus>
            </div>
            <div class="form-group">
                <label for="motDePasse">Mot de passe</label>
                <input type="password" id="motDePasse" name="motDePasse"
                       placeholder="Votre mot de passe" required>
            </div>
            <button type="submit" class="btn btn-primary btn-full">
                Se connecter
            </button>
        </form>

        <p style="margin-top:20px; font-size:.8rem; color:var(--muted); text-align:center;">
            <a href="index.php" style="color:var(--muted);">← Retour au site</a>
        </p>

        <!-- Info de test pour le prof -->
        <div style="margin-top:28px; padding:14px; background:#F3EFE8; border-radius:6px; font-size:.78rem; color:var(--muted);">
            <strong>Comptes de test :</strong><br>
            admin / passer &nbsp;|&nbsp; editeur / passer &nbsp;|&nbsp; visiteur / passer
        </div>
    </div>
</main>

<footer class="site-footer">
    © <?= date('Y') ?> <span>MGLSI News</span>
</footer>

</body>
</html>
