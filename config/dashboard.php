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

function dashboard_purok_leaderboard(): array
{
    global $conn;
    $result = $conn->query(
        "SELECT MIN(TRIM(area_purok)) AS area_purok, COUNT(*) AS grade_count,
                MAX(created_at) AS last_graded_at
         FROM purok_grades
         WHERE TRIM(area_purok) <> ''
         GROUP BY LOWER(TRIM(area_purok))
         ORDER BY grade_count DESC, last_graded_at DESC, area_purok ASC
         LIMIT 5"
    );
    return $result->fetch_all(MYSQLI_ASSOC);
}
