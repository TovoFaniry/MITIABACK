<?php
$database = new Database();
$db = $database->getConnection();
$order = new Order($db);

$request_method = $_SERVER["REQUEST_METHOD"];

if($request_method === 'POST') {
    if($order->updateAllStatuses()) {
        http_response_code(200);
        echo json_encode(array("message" => "All order statuses updated successfully"));
    } else {
        http_response_code(503);
        echo json_encode(array("message" => "Unable to update order statuses"));
    }
} else {
    http_response_code(405);
    echo json_encode(array("message" => "Method not allowed"));
}
?>

