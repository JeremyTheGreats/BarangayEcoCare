<?php
session_start();

if (empty($_SESSION['User_id']) || strtolower((string) ($_SESSION['User_role'] ?? '')) !== 'resident') {
    http_response_code(401);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'Authentication required.']);
    exit;
}

require_once __DIR__ . '/../config/dashboard.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

try {
    $uid = (int) $_SESSION['User_id'];
    $stmt = $conn->prepare(
        'SELECT notification_id,area_purok,report_id,title,message,read_at,created_at
         FROM resident_notifications
         WHERE user_id=?
         ORDER BY read_at IS NULL DESC,created_at DESC
         LIMIT 20'
    );
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $notifications = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    echo json_encode([
        'notifications' => $notifications,
        'unread' => count(array_filter($notifications, static fn($item) => $item['read_at'] === null)),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    error_log('Resident notification feed failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not load notifications.']);
}
