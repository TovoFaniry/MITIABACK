<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$pdo = new PDO("mysql:host=localhost;dbname=stagemitia;charset=utf8", "root", "");

// --- METTRE À JOUR LES COMMANDES EN RETARD ---
$pdo->exec("
    UPDATE commandes
    SET statut_personnalisation = 'En retard'
    WHERE statut_personnalisation = 'En cours'
      AND date_recuperation < CURDATE()
");

// Détecter la méthode
$method = $_SERVER["REQUEST_METHOD"];

// --- ROUTE POUR LES PERSONNALISATIONS ---
if ($method === "GET" && isset($_GET["list"]) && $_GET["list"] === "personalizations") {
    $stmt = $pdo->query("
        SELECT p.id_personnalisation, p.type_objet, cl.nom AS customer_name
        FROM personnalisations p
        LEFT JOIN clients cl ON p.id_client = cl.id_client
        ORDER BY p.id_personnalisation DESC
    ");
    echo json_encode(["records" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit();
}

// GET → Lire commandes
if ($method === "GET") {
    if (!empty($_GET["id_commande"])) {
        $stmt = $pdo->prepare("
            SELECT c.*, p.type_objet, cl.nom AS customer_name
            FROM commandes c
            LEFT JOIN personnalisations p ON c.id_personnalisation = p.id_personnalisation
            LEFT JOIN clients cl ON p.id_client = cl.id_client
            WHERE c.id_commande = ?
        ");
        $stmt->execute([$_GET["id_commande"]]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
    } else {
        $stmt = $pdo->query("
            SELECT c.*, p.type_objet, cl.nom AS customer_name
            FROM commandes c
            LEFT JOIN personnalisations p ON c.id_personnalisation = p.id_personnalisation
            LEFT JOIN clients cl ON p.id_client = cl.id_client
            ORDER BY c.id_commande DESC
        ");
        echo json_encode(["records" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
    exit();
}

// POST → Créer
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $stmt = $pdo->prepare("
        INSERT INTO commandes (id_personnalisation, date_commande, date_recuperation, statut_personnalisation)
        VALUES (?, ?, ?, ?)
    ");
    $ok = $stmt->execute([
        $data["id_personnalisation"],
        $data["date_commande"],
        $data["date_recuperation"],
        $data["statut_personnalisation"]
    ]);
    echo json_encode(["success" => $ok]);
    exit();
}

// PUT → Modifier
if ($method === "PUT") {
    if (empty($_GET["id_commande"])) {
        echo json_encode(["error" => "id_commande requis"]);
        exit;
    }
    $data = json_decode(file_get_contents("php://input"), true);
    $stmt = $pdo->prepare("
        UPDATE commandes
        SET id_personnalisation=?, date_commande=?, date_recuperation=?, statut_personnalisation=?
        WHERE id_commande=?
    ");
    $ok = $stmt->execute([
        $data["id_personnalisation"],
        $data["date_commande"],
        $data["date_recuperation"],
        $data["statut_personnalisation"],
        $_GET["id_commande"]
    ]);
    echo json_encode(["success" => $ok]);
    exit();
}

// DELETE → Supprimer
if ($method === "DELETE") {
    if (empty($_GET["id_commande"])) {
        echo json_encode(["error" => "id_commande requis"]);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM commandes WHERE id_commande=?");
    $ok = $stmt->execute([$_GET["id_commande"]]);
    echo json_encode(["success" => $ok]);
    exit();
}
?>
