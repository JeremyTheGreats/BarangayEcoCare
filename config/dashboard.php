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
        "SELECT area_purok, SUM(proper_bins) AS proper_bins, SUM(total_bins) AS total_bins,
                COUNT(*) AS approved_checks,
                ROUND(100 * SUM(proper_bins) / NULLIF(SUM(total_bins), 0), 1) AS compliance_rate
         FROM segregation_observations
         WHERE status='approved' AND total_bins > 0
         GROUP BY area_purok
         ORDER BY compliance_rate DESC, total_bins DESC, area_purok ASC
         LIMIT 5"
    );
    return $result->fetch_all(MYSQLI_ASSOC);
}
