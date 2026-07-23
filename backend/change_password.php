<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['new_password'])) {
    echo json_encode(["error" => "Missing new password"]);
    exit;
}

$userId = $_SESSION['user_id'];
$newPassword = $data['new_password'];

$stmt = $conn->prepare("UPDATE users SET password = ? WHERE id = ?");
$stmt->bind_param("si", $newPassword, $userId);

if ($stmt->execute()) {
    echo json_encode(["success" => true]);
} else {
    echo json_encode(["error" => "Failed to update password"]);
}

$stmt->close();
$conn->close();
?>
