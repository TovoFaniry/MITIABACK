<?php
header("Access-Control-Allow-Origin: *");  // une seule fois
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

// OPTIONS → juste répondre
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Connexion PDO
$pdo = new PDO("mysql:host=localhost;dbname=stagemitia;charset=utf8", "root", "");

// Détecter méthode
$method = $_SERVER["REQUEST_METHOD"];

if ($method === "POST") {
    $data = json_decode(file_get_contents("php://input"), true);
    $stmt = $pdo->prepare("INSERT INTO clients (prenom, nom, telephone, email) VALUES (?, ?, ?, ?)");
    $ok = $stmt->execute([$data["first_name"], $data["last_name"], $data["phone_number"], $data["email"]]);
    echo json_encode(["success" => $ok]);
    exit();
}

if ($method === "PUT") {
    if (empty($_GET["id_client"])) { echo json_encode(["error" => "id_client requis"]); exit; }
    $data = json_decode(file_get_contents("php://input"), true);
    $stmt = $pdo->prepare("UPDATE clients SET prenom=?, nom=?, telephone=?, email=? WHERE id_client=?");
    $ok = $stmt->execute([$data["first_name"], $data["last_name"], $data["phone_number"], $data["email"], $_GET["id_client"]]);
    echo json_encode(["success" => $ok]);
    exit();
}

if ($method === "GET") {
    if (!empty($_GET["id_client"])) {
        $stmt = $pdo->prepare("SELECT id_client, prenom AS first_name, nom AS last_name, telephone AS phone_number, email, NOW() AS created_at FROM clients WHERE id_client = ?");
        $stmt->execute([$_GET["id_client"]]);
        echo json_encode($stmt->fetch(PDO::FETCH_ASSOC));
    } else {
        $stmt = $pdo->query("SELECT id_client, prenom AS first_name, nom AS last_name, telephone AS phone_number, email, NOW() AS created_at FROM clients");
        echo json_encode(["records" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    }
    exit();
}

// DELETE → supprimer
if ($method === "DELETE") {
    if (empty($_GET["id_client"])) { echo json_encode(["error" => "id_client requis"]); exit; }
    $stmt = $pdo->prepare("DELETE FROM clients WHERE id_client=?");
    $ok = $stmt->execute([$_GET["id_client"]]);
    echo json_encode(["success" => $ok]);
}
