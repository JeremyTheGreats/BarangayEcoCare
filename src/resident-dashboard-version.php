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
    $snapshot = [];

    $stmt = $conn->prepare(
        'SELECT report_id,category,description,photo_path,location_details,status,created_at
         FROM waste_reports WHERE user_id=? ORDER BY report_id'
    );
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $snapshot['reports'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt = $conn->prepare(
        'SELECT tx_id,points_delta,remarks,created_at
         FROM point_transactions WHERE user_id=? ORDER BY tx_id'
    );
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $snapshot['points'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $stmt = $conn->prepare(
        'SELECT rc.claim_id,rc.reward_id,rc.points_spent,rc.status,rc.claimed_at,r.reward_name
         FROM reward_claims rc
         JOIN rewards r ON r.reward_id=rc.reward_id
         WHERE rc.user_id=? ORDER BY rc.claim_id'
    );
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $snapshot['claims'] = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

    $snapshot['rewards'] = $conn->query(
        'SELECT reward_id,reward_name,description,points_required,stock_qty
         FROM rewards WHERE is_active=1 ORDER BY points_required,reward_id'
    )->fetch_all(MYSQLI_ASSOC);
    $snapshot['schedules'] = $conn->query(
        "SELECT schedule_id,area_purok,schedule_date,start_time,status
         FROM collection_schedules
         WHERE schedule_date>=CURDATE() AND status<>'cancelled'
         ORDER BY schedule_date,start_time LIMIT 30"
    )->fetch_all(MYSQLI_ASSOC);
    $snapshot['leaderboard'] = dashboard_purok_leaderboard();

    echo json_encode([
        'version' => hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)),
    ], JSON_THROW_ON_ERROR);
} catch (Throwable $exception) {
    error_log('Resident dashboard version check failed: ' . $exception->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not check for dashboard updates.']);
}
