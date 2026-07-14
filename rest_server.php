<?php
// ============================================================
//  rest_server.php — Service Web REST
//  Retourne les articles en JSON ou XML selon ?format=
//
//  Routes disponibles :
//  GET ?route=tous              → tous les articles
//  GET ?route=categories        → articles groupés par catégorie
//  GET ?route=categorie&id=X    → articles d'une catégorie
// ============================================================

require_once 'db.php';

// ── Lire les paramètres ───────────────────────────────────────
$route  = $_GET['route']  ?? 'tous';
$format = strtolower($_GET['format'] ?? 'json'); // json ou xml
$catId  = isset($_GET['id']) ? (int)$_GET['id'] : null;

// ── Définir le Content-Type selon le format demandé ──────────
if ($format === 'xml') {
    header('Content-Type: application/xml; charset=utf-8');
} else {
    header('Content-Type: application/json; charset=utf-8');
    $format = 'json';
}

// ── Récupérer les données selon la route ─────────────────────
$data = [];

if ($route === 'tous') {
    // Tous les articles
    $stmt = $pdo->query("
        SELECT a.id, a.titre, a.contenu, a.dateCreation, c.libelle AS categorie
        FROM Article a JOIN Categorie c ON a.categorie = c.id
        ORDER BY a.dateCreation DESC
    ");
    $data = ['articles' => $stmt->fetchAll()];

} elseif ($route === 'categories') {
    // Articles groupés par catégorie
    $cats = $pdo->query("SELECT * FROM Categorie ORDER BY libelle")->fetchAll();
    $result = [];
    foreach ($cats as $cat) {
        $stmt = $pdo->prepare("
            SELECT a.id, a.titre, a.contenu, a.dateCreation
            FROM Article a WHERE a.categorie = ?
            ORDER BY a.dateCreation DESC
        ");
        $stmt->execute([$cat['id']]);
        $result[] = [
            'categorie' => $cat['libelle'],
            'articles'  => $stmt->fetchAll()
        ];
    }
    $data = ['categories' => $result];

} elseif ($route === 'categorie' && $catId) {
    // Articles d'une catégorie spécifique
    $stmtCat = $pdo->prepare("SELECT libelle FROM Categorie WHERE id=?");
    $stmtCat->execute([$catId]);
    $cat = $stmtCat->fetch();

    if (!$cat) {
        http_response_code(404);
        $data = ['erreur' => 'Catégorie introuvable'];
    } else {
        $stmt = $pdo->prepare("
            SELECT a.id, a.titre, a.contenu, a.dateCreation
            FROM Article a WHERE a.categorie = ?
            ORDER BY a.dateCreation DESC
        ");
        $stmt->execute([$catId]);
        $data = [
            'categorie' => $cat['libelle'],
            'articles'  => $stmt->fetchAll()
        ];
    }

} else {
    http_response_code(400);
    $data = ['erreur' => 'Route invalide. Utilisez : tous, categories, categorie&id=X'];
}

// ── Formater et retourner la réponse ─────────────────────────
if ($format === 'xml') {
    echo arrayToXml($data);
} else {
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
}

// ── Fonction de conversion tableau → XML ─────────────────────
function arrayToXml(array $data, string $rootNode = 'reponse'): string {
    $xml = new SimpleXMLElement("<?xml version=\"1.0\" encoding=\"UTF-8\"?><$rootNode/>");
    fillXml($xml, $data);
    // Indenter le XML pour le rendre lisible
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->preserveWhiteSpace = false;
    $dom->formatOutput = true;
    $dom->loadXML($xml->asXML());
    return $dom->saveXML();
}

function fillXml(SimpleXMLElement $xml, array $data): void {
    foreach ($data as $key => $value) {
        // Les clés numériques deviennent "item"
        $key = is_numeric($key) ? 'item' : $key;
        // Remplacer les espaces dans les clés
        $key = str_replace(' ', '_', $key);
        if (is_array($value)) {
            $child = $xml->addChild($key);
            fillXml($child, $value);
        } else {
            $xml->addChild($key, htmlspecialchars((string)$value));
        }
    }
}
