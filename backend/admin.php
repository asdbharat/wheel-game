<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

// Check admin role
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["error" => "Unauthorized. Admin access required."]);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get all users
    $users = [];
    $stmt = $conn->prepare("SELECT id, username, password, role, balance, created_at FROM users");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $users[] = $row;
    }
    $stmt->close();
    
    // Get current rigging setting
    $rigged = 'random';
    $settingsStmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'rigged_segment'");
    $settingsStmt->execute();
    $settingsResult = $settingsStmt->get_result();
    if ($settingsRow = $settingsResult->fetch_assoc()) {
        $rigged = $settingsRow['setting_value'];
    }
    $settingsStmt->close();
    
    echo json_encode([
        "success" => true,
        "users" => $users,
        "rigged_segment" => $rigged
    ]);
} else if ($method === 'POST') {
    // Update rigging setting
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['rigged_segment'])) {
         echo json_encode(["error" => "Missing setting"]);
         exit;
    }
    
    $riggedVal = $data['rigged_segment']; // e.g. "random" or "0" through "7"
    
    $stmt = $conn->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'rigged_segment'");
    $stmt->bind_param("s", $riggedVal);
    if ($stmt->execute()) {
        echo json_encode(["success" => true]);
    } else {
        echo json_encode(["error" => "Failed to update setting"]);
    }
    $stmt->close();
}

$conn->close();
?>
