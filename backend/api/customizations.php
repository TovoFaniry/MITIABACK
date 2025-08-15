<?php
header("Access-Control-Allow-Origin: *"); // une seule fois
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// Répondre aux OPTIONS
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Connexion PDO
$pdo = new PDO("mysql:host=localhost;dbname=stagemitia;charset=utf8", "root", "");

// Détecter la méthode
$method = $_SERVER["REQUEST_METHOD"];

// POST → Créer
if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $stmt = $pdo->prepare("INSERT INTO personnalisations (id_client, type_objet, taille, longueur, largeur) VALUES (?, ?, ?, ?, ?)");
    $ok = $stmt->execute([
        $data["id_client"], 
        $data["type_objet"], 
        $data["taille"] ?? null, 
        $data["longueur"] ?? null, 
        $data["largeur"] ?? null
    ]);
    echo json_encode(["success" => $ok]);
    exit();
}

// PUT → Mettre à jour
if ($method === "PUT") {
    if (empty($_GET["id_personnalisation"])) { echo json_encode(["error"=>"id_personnalisation requis"]); exit; }
    $data = json_decode(file_get_contents("php://input"), true);
    $stmt = $pdo->prepare("UPDATE personnalisations SET id_client=?, type_objet=?, taille=?, longueur=?, largeur=? WHERE id_personnalisation=?");
    $ok = $stmt->execute([
        $data["id_client"], 
        $data["type_objet"], 
        $data["taille"] ?? null, 
        $data["longueur"] ?? null, 
        $data["largeur"] ?? null,
        $_GET["id_personnalisation"]
    ]);
    echo json_encode(["success"=>$ok]);
    exit();
}

// GET → Lire
if ($method === "GET") {
    if (!empty($_GET["id_personnalisation"])) {
        $stmt = $pdo->prepare("SELECT id_personnalisation, id_client, type_objet, taille, longueur, largeur FROM personnalisations WHERE id_personnalisation=?");
        $stmt->execute([$_GET["id_personnalisation"]]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
    } else {
        // Récupérer personnalisations
        $stmt = $pdo->query("SELECT id_personnalisation, id_client, type_objet, taille, longueur, largeur FROM personnalisations");
        $customizations = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Récupérer clients
        $clientsStmt = $pdo->query("SELECT id_client, nom, prenom FROM clients");
        $clients = $clientsStmt->fetchAll(PDO::FETCH_ASSOC);

        // Types d'objet depuis l'ENUM (manuel ici)
        $typesObjet = ['vetement', 'Affiche', 'Bache', 'Autre'];

        echo json_encode([
            "records" => $customizations,
            "clients" => $clients,
            "types_objet" => $typesObjet
        ]);
    }
    exit();
}

// DELETE → Supprimer
if ($method === "DELETE") {
    parse_str(file_get_contents("php://input"), $data);
    $id = $_GET["id_personnalisation"] ?? $data["id_personnalisation"] ?? null;
    if (!$id) { echo json_encode(["error"=>"id_personnalisation requis"]); exit; }
    $stmt = $pdo->prepare("DELETE FROM personnalisations WHERE id_personnalisation=?");
    $ok = $stmt->execute([$id]);
    echo json_encode(["success"=>$ok]);
}
