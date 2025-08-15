<?php
header("Content-Type: application/json");

// Connexion à la base de données
$host = "localhost";
$dbname = "stagemitia";
$user = "root"; // ou ton user
$pass = "";     // ou ton mot de passe

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    echo json_encode(["error" => "Connexion échouée: " . $e->getMessage()]);
    exit;
}

// 1️⃣ Nombre total de clients
$stmt = $pdo->query("SELECT COUNT(*) AS total_clients FROM clients");
$totalClients = $stmt->fetch(PDO::FETCH_ASSOC)["total_clients"];

// 2️⃣ Nombre total de personnalisations
$stmt = $pdo->query("SELECT COUNT(*) AS total_personnalisations FROM personnalisations");
$totalCustomizations = $stmt->fetch(PDO::FETCH_ASSOC)["total_personnalisations"];

// 3️⃣ Nombre total de commandes
$stmt = $pdo->query("SELECT COUNT(*) AS total_commandes FROM commandes");
$totalOrders = $stmt->fetch(PDO::FETCH_ASSOC)["total_commandes"];

// 4️⃣ Nombre de commandes par statut
$stmt = $pdo->query("SELECT statut_personnalisation AS statut, COUNT(*) AS total FROM commandes GROUP BY statut_personnalisation");
$statusCountsRaw = $stmt->fetchAll(PDO::FETCH_ASSOC);

// On transforme pour correspondre au front
$statusCounts = [
    "inprogress" => 0,
    "late" => 0,
    "completed" => 0
];

foreach ($statusCountsRaw as $row) {
    $statut = strtolower($row["statut"]);
    if ($statut === "en cours") $statusCounts["inprogress"] = (int)$row["total"];
    if ($statut === "en retard") $statusCounts["late"] = (int)$row["total"];
    if ($statut === "terminer") $statusCounts["completed"] = (int)$row["total"];
}

// 5️⃣ 5 dernières commandes avec infos client et personnalisation
$stmt = $pdo->query("
    SELECT 
        c.id_commande AS order_id,
        CONCAT(cl.nom, ' ', cl.prenom) AS customer_name,
        p.type_objet AS object_type,
        c.date_commande,
        c.date_recuperation AS collection_date,
        c.statut_personnalisation AS customization_status
    FROM commandes c
    JOIN personnalisations p ON c.id_personnalisation = p.id_personnalisation
    JOIN clients cl ON p.id_client = cl.id_client
    ORDER BY c.date_commande DESC
    LIMIT 5
");
$recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Retour JSON complet
echo json_encode([
    "stats" => [
        "customers" => (int)$totalClients,
        "customizations" => (int)$totalCustomizations,
        "orders" => (int)$totalOrders,
        "inProgress" => $statusCounts["inprogress"],
        "late" => $statusCounts["late"],
        "completed" => $statusCounts["completed"]
    ],
    "recentOrders" => $recentOrders
]);
