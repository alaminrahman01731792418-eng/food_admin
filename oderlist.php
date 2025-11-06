<?php
header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST");
header("Access-Control-Allow-Headers: Content-Type");

$servername = "localhost";
$username   = "root";
$password   = "";
$database   = "food_delivery";

$conn = new mysqli($servername, $username, $password, $database);
if ($conn->connect_error) {
    sendResponse("error", "Database connection failed: " . $conn->connect_error);
    exit;
}

// Helper: send JSON response and exit
function sendResponse($status, $message, $data = null) {
    $res = [
        "status"  => $status,
        "message" => $message
    ];
    if ($data !== null) $res["data"] = $data;
    echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Format single row
function formatPaymentRow($row) {
    return [
        "id"             => isset($row['id']) ? (int)$row['id'] : null,
        "paymentAmount"  => $row['paymentAmount'] ?? null,
        "customerName"   => $row['customerName'] ?? null,
        "itemName"       => $row['itemName'] ?? null,
        "itemCount"      => isset($row['itemCount']) ? (int)$row['itemCount'] : null,
        "location"       => $row['location'] ?? null,
        "dateItem"       => $row['dateItem'] ?? null,
        "orderStatus"    => $row['orderStatus'] ?? null,
        "userid"         => isset($row['userid']) ? (int)$row['userid'] : null
    ];
}

// Read userid (support both 'userid' and 'id' as parameter names)
$userid = 0;
if (isset($_GET['userid']))        $userid = intval($_GET['userid']);
elseif (isset($_POST['userid']))   $userid = intval($_POST['userid']);
elseif (isset($_GET['id']))        $userid = intval($_GET['id']);
elseif (isset($_POST['id']))       $userid = intval($_POST['id']);

if ($userid > 0) {
    // Fetch ALL records for this userid
    $stmt = $conn->prepare("SELECT * FROM `payment` WHERE userid = ? ORDER BY id DESC");
    if (!$stmt) {
        sendResponse("error", "Query prepare failed: " . $conn->error);
    }

    $stmt->bind_param("i", $userid);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = formatPaymentRow($row);
        }
        sendResponse("success", count($data) . " record(s) found for userid: $userid", $data);
    } else {
        sendResponse("error", "No data found for userid: $userid");
    }

    $stmt->close();
} else {
    sendResponse("error", "Please provide a valid userid (GET or POST). Example: ?userid=3 or ?id=3");
}

$conn->close();
?>
