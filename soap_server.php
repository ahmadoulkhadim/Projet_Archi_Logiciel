<?php
// ============================================================
//  soap_server.php — Service Web SOAP
//  Fonctions : authentifier, listerUsers, ajouterUser,
//              modifierUser, supprimerUser
//  Accès sécurisé par jeton (sauf authentifier)
// ============================================================

require_once 'db.php';

// ── Classe qui contient toutes les fonctions SOAP ────────────
class NewsService {

    private PDO $pdo;

    public function __construct(PDO $pdo) {
        $this->pdo = $pdo;
    }

    // ── Vérifier qu'un jeton est valide ──────────────────────
    private function jetonValide(string $jeton): bool {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM Jeton WHERE valeur = ?");
        $stmt->execute([$jeton]);
        return (int)$stmt->fetchColumn() > 0;
    }

    // ── 1. Authentifier un utilisateur ───────────────────────
    // Pas besoin de jeton pour cette fonction
    public function authentifier(string $login, string $motDePasse): array {
        // Accepte le mot de passe déjà hashé (depuis Python) ou en clair
        $stmt = $this->pdo->prepare("
            SELECT id, login, role FROM Utilisateur
            WHERE login = ?
            AND (motDePasse = ? OR motDePasse = SHA2(?, 256))
        ");
        $stmt->execute([$login, $motDePasse, $motDePasse]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            return [
                'succes' => true,
                'id'     => $user['id'],
                'login'  => $user['login'],
                'role'   => $user['role']
            ];
        }
        return ['succes' => false, 'message' => 'Login ou mot de passe incorrect'];
    }

    // ── 2. Lister les utilisateurs (jeton requis) ────────────
    public function listerUsers(string $jeton): array {
        if (!$this->jetonValide($jeton)) {
            return ['erreur' => 'Jeton invalide ou expiré'];
        }
        $stmt = $this->pdo->query("SELECT id, login, role FROM Utilisateur ORDER BY role, login");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── 3. Ajouter un utilisateur (jeton requis) ─────────────
    public function ajouterUser(string $jeton, string $login, string $motDePasse, string $role): array {
        if (!$this->jetonValide($jeton)) {
            return ['succes' => false, 'message' => 'Jeton invalide'];
        }
        if (!in_array($role, ['visiteur', 'editeur', 'admin'])) {
            return ['succes' => false, 'message' => 'Rôle invalide'];
        }
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO Utilisateur (login, motDePasse, role)
                VALUES (?, SHA2(?, 256), ?)
            ");
            $stmt->execute([$login, $motDePasse, $role]);
            return ['succes' => true, 'message' => "Utilisateur $login ajouté"];
        } catch (Exception $e) {
            return ['succes' => false, 'message' => 'Login déjà existant'];
        }
    }

    // ── 4. Modifier un utilisateur (jeton requis) ─────────────
    public function modifierUser(string $jeton, int $id, string $login, string $motDePasse, string $role): array {
        if (!$this->jetonValide($jeton)) {
            return ['succes' => false, 'message' => 'Jeton invalide'];
        }
        if ($motDePasse !== '') {
            $stmt = $this->pdo->prepare("UPDATE Utilisateur SET login=?, motDePasse=SHA2(?,256), role=? WHERE id=?");
            $stmt->execute([$login, $motDePasse, $role, $id]);
        } else {
            $stmt = $this->pdo->prepare("UPDATE Utilisateur SET login=?, role=? WHERE id=?");
            $stmt->execute([$login, $role, $id]);
        }
        return ['succes' => true, 'message' => 'Utilisateur modifié'];
    }

    // ── 5. Supprimer un utilisateur (jeton requis) ───────────
    public function supprimerUser(string $jeton, int $id): array {
        if (!$this->jetonValide($jeton)) {
            return ['succes' => false, 'message' => 'Jeton invalide'];
        }
        $this->pdo->prepare("DELETE FROM Utilisateur WHERE id=?")->execute([$id]);
        return ['succes' => true, 'message' => 'Utilisateur supprimé'];
    }
}

// ── Démarrer le serveur SOAP ──────────────────────────────────
$service = new NewsService($pdo);

$server = new SoapServer(null, [
    'uri'  => 'http://localhost/projet_al/soap_server.php',
    'encoding' => 'UTF-8'
]);

$server->setObject($service);
$server->handle();
