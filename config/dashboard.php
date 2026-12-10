<?php
require_once __DIR__ . '/db.php';

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function dashboard_csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function dashboard_form_token(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . e(dashboard_csrf_token()) . '">';
}

function dashboard_notice(): string
{
    $message = trim((string)($_SESSION['dashboard_notice'] ?? ''));
    unset($_SESSION['dashboard_notice']);
    return $message;
}

function dashboard_resolve_purok_qr_area(string $payload): string
{
    global $conn;
    $payload = trim($payload);
    if (preg_match('/^PUROK:(\d{6})$/i', $payload, $match)) {
        $barangayId = (int) $match[1];
        $stmt = $conn->prepare('SELECT barangay_name FROM barangays WHERE barangay_id=? LIMIT 1');
        $stmt->bind_param('i', $barangayId);
        $stmt->execute();
        return trim((string) ($stmt->get_result()->fetch_assoc()['barangay_name'] ?? ''));
    }
    foreach (['ECOCARE-PUROK:', 'ECOCARE-PUROK|'] as $prefix) {
        if (stripos($payload, $prefix) === 0) {
            $payload = trim(substr($payload, strlen($prefix)));
            break;
        }
    }
    return $payload;
}

function dashboard_purok_leaderboard(): array
{
    global $conn;
    $result = $conn->query(
        "SELECT MIN(TRIM(area_purok)) AS area_purok,
                COALESCE(SUM(points_per_resident), 0) AS total_points,
                COUNT(*) AS grade_count,
                MAX(created_at) AS last_graded_at
         FROM purok_grades
         WHERE TRIM(area_purok) <> ''
         GROUP BY LOWER(TRIM(area_purok))
         ORDER BY total_points DESC, grade_count DESC, last_graded_at DESC, area_purok ASC
         LIMIT 5"
    );
    return $result->fetch_all(MYSQLI_ASSOC);
}

function dashboard_purok_grade_options(): array
{
    return [
        'A' => ['label' => 'A - Excellent', 'points' => 50],
        'B' => ['label' => 'B - Good', 'points' => 40],
        'C' => ['label' => 'C - Needs improvement', 'points' => 30],
        'D' => ['label' => 'D - Poor', 'points' => 10],
    ];
}

function dashboard_zone_puroks(): array
{
    global $conn;
    $zones = [];
    $result = $conn->query(
        "SELECT barangay_name, zone_label
         FROM barangays
         WHERE TRIM(COALESCE(zone_label, '')) <> ''
           AND TRIM(COALESCE(barangay_name, '')) <> ''
         ORDER BY barangay_id ASC"
    );
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $zone = trim((string) $row['zone_label']);
            $purok = trim((string) $row['barangay_name']);
            $zones[$zone][] = $purok;
        }
        $result->free();
    }
    return $zones;
}
