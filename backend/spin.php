<?php
session_start();
header('Content-Type: application/json');
require_once 'config.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$userId = $_SESSION['user_id'];

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);
if (!isset($data['bet_amount']) || !is_numeric($data['bet_amount']) || $data['bet_amount'] <= 0) {
    echo json_encode(["error" => "Invalid bet amount"]);
    exit;
}

$betAmount = (float)$data['bet_amount'];

// Check balance
$stmt = $conn->prepare("SELECT balance FROM users WHERE id = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $currentBalance = (float)$row['balance'];
    if ($currentBalance < $betAmount) {
        echo json_encode(["error" => "Insufficient balance"]);
        exit;
    }
} else {
    echo json_encode(["error" => "User not found"]);
    exit;
}
$stmt->close();

// Check if game is rigged
$settingsStmt = $conn->prepare("SELECT setting_value FROM settings WHERE setting_key = 'rigged_segment'");
$settingsStmt->execute();
$settingsResult = $settingsStmt->get_result();
$riggedValue = 'random';
if ($settingsRow = $settingsResult->fetch_assoc()) {
    $riggedValue = $settingsRow['setting_value'];
}
$settingsStmt->close();

// Multipliers for 8 segments
$segments = [
    0 => 0,    // 0x
    1 => 2.0,  // 2x
    2 => 0.5,  // 0.5x
    3 => 5.0,  // 5x
    4 => 0,    // 0x
    5 => 1.5,  // 1.5x
    6 => 0,    // 0x
    7 => 10.0  // 10x
];

$resultSegment = 0;
if (is_numeric($riggedValue) && $riggedValue >= 0 && $riggedValue <= 7) {
    $resultSegment = (int)$riggedValue;
} else {
    $resultSegment = rand(0, 7);
}

$multiplier = $segments[$resultSegment];
$winAmount = $betAmount * $multiplier;

// Update balance
$newBalance = $currentBalance - $betAmount + $winAmount;

$conn->begin_transaction();
try {
    $updateStmt = $conn->prepare("UPDATE users SET balance = ? WHERE id = ?");
    $updateStmt->bind_param("di", $newBalance, $userId);
    $updateStmt->execute();
    $updateStmt->close();

    $logStmt = $conn->prepare("INSERT INTO spins (user_id, bet_amount, win_amount, result_segment) VALUES (?, ?, ?, ?)");
    $logStmt->bind_param("iddi", $userId, $betAmount, $winAmount, $resultSegment);
    $logStmt->execute();
    $logStmt->close();

    $conn->commit();

    echo json_encode([
        "success" => true,
        "segment" => $resultSegment,
        "win_amount" => $winAmount,
        "new_balance" => $newBalance
    ]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(["error" => "Transaction failed"]);
}

$conn->close();
?>
