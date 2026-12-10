<?php
session_start();
if (empty($_SESSION['User_id']) || strtolower((string) ($_SESSION['User_role'] ?? '')) !== 'collector') {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../config/dashboard.php';

if (!isset($puroks)) {
    $puroks = [];
    $res = $conn->query("SELECT barangay_name FROM barangays ORDER BY barangay_id ASC");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            if (!empty($row['barangay_name'])) {
                $puroks[] = $row['barangay_name'];
            }
        }
        $res->free();
    }
}

$selectedArea = $selectedArea ?? '';

$uid = (int) $_SESSION['User_id'];
$stmt = $conn->prepare('SELECT fname,lname,email,phone,address FROM users WHERE ID=?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc() ?: [];
$stmt = $conn->prepare('SELECT cs.schedule_id,cs.area_purok,cs.schedule_date,cs.start_time,cs.end_time,cs.waste_type,cs.status,b.barangay_id AS purok_id FROM collection_schedules cs LEFT JOIN barangays b ON LOWER(TRIM(b.barangay_name))=LOWER(TRIM(cs.area_purok)) WHERE cs.collector_id=? ORDER BY cs.schedule_date DESC,cs.start_time DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$schedules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt = $conn->prepare('SELECT pg.grade_id,pg.schedule_id,pg.area_purok,pg.grade_label,pg.points_per_resident,pg.resident_count,pg.notes,pg.photo_path,pg.created_at,b.barangay_id AS qr_id FROM purok_grades pg LEFT JOIN barangays b ON LOWER(TRIM(b.barangay_name))=LOWER(TRIM(pg.area_purok)) WHERE pg.collector_id=? ORDER BY pg.created_at DESC LIMIT 50');
$stmt->bind_param('i', $uid);
$stmt->execute();
$purokGradeHistory = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$gradedScheduleIds = [];
$stmt = $conn->prepare('SELECT schedule_id FROM purok_grades WHERE collector_id=? AND schedule_id IS NOT NULL');
$stmt->bind_param('i', $uid);
$stmt->execute();
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $gradeHistory) {
    $gradedScheduleIds[(int) $gradeHistory['schedule_id']] = true;
}
$inProgressSchedules = array_values(array_filter($schedules, static fn($schedule) => $schedule['status'] === 'in_progress'));
$collectorAreas = array_values(array_unique(array_map(static fn($schedule) => $schedule['area_purok'], array_filter($schedules, static fn($schedule) => $schedule['status'] !== 'cancelled'))));
$notifyReports = [];
if ($collectorAreas) {
    $reportStmt = $conn->prepare("
        SELECT
            wr.report_id,
            wr.category,
            wr.location_details,
            wr.created_at,
            u.fname,
            u.lname,
            u.address
        FROM waste_reports wr
        JOIN users u ON u.ID = wr.user_id
        WHERE LOWER(u.role) = 'resident'
          AND LOWER(u.status) = 'active'
          AND EXISTS (
              SELECT 1
              FROM collection_schedules cs
              WHERE cs.collector_id = ?
                AND LOWER(TRIM(cs.area_purok)) = LOWER(TRIM(u.address))
                AND cs.status <> 'cancelled'
          )
        ORDER BY wr.created_at DESC
        LIMIT 100
    ");
    $reportStmt->bind_param('i', $uid);
    $reportStmt->execute();
    $notifyReports = $reportStmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $reportStmt->close();
}
$notificationRequestToken = bin2hex(random_bytes(32));
$open = count(array_filter($schedules, fn($s) => in_array($s['status'], ['scheduled', 'in_progress'], true)));
$completed = count(array_filter($schedules, static fn($s) => $s['status'] === 'completed'));
$notice = dashboard_notice();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Collector dashboard – BarangayEcoCare</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="../style/global.css">
    <link rel="stylesheet" href="../style/dashboard.css">
</head>

<body>
    <div class="shell">
        <aside class="sidebar">
            <div><a href="../index.php" class="logo brand-logo"><img src="../images/spark.png" alt="">EcoCare<b>Barangay</b></a>
                <p class="ws">Collector workspace</p>
            </div>
            <nav class="nav"><a href="#v1">My schedule</a><a href="#v2">Observations &amp; purok updates</a><a
                    href="#v3">Profile</a></nav>
            <div class="me">
                <div class="me-info"><span
                        class="avatar"><?= e(strtoupper(substr($user['fname'] ?? 'C', 0, 1))) ?></span>
                    <div><?= e(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')) ?><small>Garbage Collector</small>
                    </div>
                </div><a href="logout.php" class="btn">Log out</a>
            </div>
        </aside>
        <main class="main">
            <?php if ($notice): ?>
            <div class="dashboard-toast" data-dashboard-toast role="status" aria-live="polite" aria-atomic="true">
                <span class="dashboard-toast-icon" aria-hidden="true">i</span>
                <div class="dashboard-toast-body"><span class="dashboard-toast-label">Dashboard update</span>
                    <p><?= e($notice) ?></p>
                </div>
                <button class="dashboard-toast-close" type="button" aria-label="Dismiss notification">&times;</button>
            </div>
            <?php endif; ?>
            <div class="views">

                <section class="view" id="v1">
                    <h1>My collection schedule</h1>
                    <p class="sub">Start the assigned route with “On my way”. After collection, approve it with a purok grade to award points to every active resident in that area.</p>
                    <div class="grid g3">
                        <article class="card stat"><small>Assigned routes</small><b><?= count($schedules) ?></b>
                        </article>
                        <article class="card stat"><small>Remaining routes</small><b><?= $open ?></b></article>
                        <article class="card stat"><small>Completed
                                routes</small><b><?= $completed ?></b>
                        </article>
                    </div>
                    <article class="card" style="margin-top:var(--gap)">
                        <ul class="rows" data-dashboard-filter><?php if (!$schedules): ?>
                            <li><span class="muted">No routes are assigned to you
                                    yet. Contact an official to be assigned to a schedule.</span></li>
                            <?php else:
                            foreach ($schedules as $s): ?>
                            <li data-status="<?= e($s['status']) ?>">
                                <div><strong><?= e($s['area_purok']) ?> ·
                                        <?= e($s['waste_type']) ?></strong><small><?= e(date('D, M j, Y', strtotime($s['schedule_date']))) ?><?= $s['start_time'] ? '  *  ' . e(date('g:i A', strtotime($s['start_time']))) : ' ' ?><?= $s['end_time'] ? '–' . e(date('g:i A', strtotime($s['end_time']))) : '' ?></small>
                                </div><?php if ($s['status'] === 'scheduled'): ?>
                                <form action="dashboard-action.php" method="post"><?php dashboard_form_token(); ?><input
                                        type="hidden" name="action" value="collector_on_my_way"><input type="hidden"
                                        name="section" value="v1"><input type="hidden" name="schedule_id"
                                        value="<?= (int) $s['schedule_id'] ?>"><button
                                        class="btn btn-primary btn-sm">On my way</button></form>
                                <?php elseif ($s['status'] === 'in_progress'): ?>
                                <?php if (!empty($gradedScheduleIds[(int) $s['schedule_id']])): ?>
                                <form action="dashboard-action.php" method="post">
                                    <?php dashboard_form_token(); ?><input type="hidden" name="action" value="approve_schedule"><input type="hidden" name="section" value="v1"><input type="hidden" name="schedule_id" value="<?= (int) $s['schedule_id'] ?>">
                                    <button class="btn btn-primary btn-sm">Approve collection</button>
                                </form>
                                <?php else: ?><a class="btn btn-sm" href="#v2">Grade this purok</a><?php endif; ?>
                                <?php else: ?><span class="badge <?= $s['status'] === 'completed' ? 'b-done' : 'b-pending' ?>"><?= e(ucfirst($s['status'])) ?></span><?php endif; ?>
                            </li><?php endforeach; endif; ?>
                        </ul>
                    </article>
                </section>

                <section class="view" id="v2">
                    <h1>Purok QR grading</h1>
                    <p class="sub">Choose a route that is On my way, scan its purok QR code, attach photo evidence, and record the grade. This replaces resident-by-resident observation entry.</p>
                    <div class="grid g2" style="align-items:start">
                        <form class="card" action="dashboard-action.php" method="post" enctype="multipart/form-data">
                            <?php dashboard_form_token(); ?><input type="hidden" name="action" value="submit_purok_grade"><input type="hidden" name="section" value="v2">
                            <h2>Grade an assigned purok</h2>
                            <?php if (!$inProgressSchedules): ?>
                            <p class="muted">Start a scheduled route with “On my way” before scanning and grading its purok.</p>
                            <?php else: ?>
                            <label class="field">
                                <span>Collection route</span>
                                    <select name="schedule_id" required data-purok-route-select>
                                        <option value="">Choose an in-progress route</option>
                                        <?php foreach ($inProgressSchedules as $route): ?>
                                        <option value="<?= (int) $route['schedule_id'] ?>" data-area="<?= e($route['area_purok']) ?>" data-purok-id="<?= (int) ($route['purok_id'] ?? 0) ?>"><?= e($route['area_purok']) ?> · <?= e(date('M j, Y', strtotime($route['schedule_date']))) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                        </label>
                            <label class="field"><span>Purok QR code</span><input type="text" name="purok_qr_payload" required autocomplete="off" placeholder="Scan QR code, e.g. PUROK:100001" data-purok-qr-input><small class="muted">The scanned QR must match the selected collection route.</small></label>
                            <button class="btn btn-sm" type="button" data-scan-purok-qr>Scan QR code</button>
                            <?php $gradeOptions = dashboard_purok_grade_options(); ?>
                            <label class="field"><span>Grade</span><select name="grade_label" required data-purok-grade-select><?php foreach ($gradeOptions as $gradeKey => $gradeInfo): ?><option value="<?= e($gradeKey) ?>" data-points="<?= (int) $gradeInfo['points'] ?>"><?= e($gradeInfo['label'] . ' (' . $gradeInfo['points'] . ' pts)') ?></option><?php endforeach; ?></select></label>
                            <label class="field"><span>Points per resident</span><input type="number" name="points_per_resident" value="<?= (int) $gradeOptions['A']['points'] ?>" readonly data-purok-grade-points><small class="muted">Fixed automatically from the selected grade (A = 50, B = 40, C = 30, D = 10).</small></label>
                            <label class="field"><span>Total bins checked (segregation)</span><input type="number" name="total_bins" min="1" max="500" value="1" required data-total-bins></label>
                            <label class="field"><span>Properly segregated bins</span><input type="number" name="proper_bins" min="0" max="500" value="1" required data-proper-bins><small class="muted">Recorded as verified segregation observations for active residents in this purok.</small></label>
                            <label class="field"><span>Notes (optional)</span><textarea name="notes" maxlength="500"></textarea></label>
                            <label class="field"><span>Photo evidence (required, max 5 MB)</span><input type="file" name="evidence_photo" accept="image/jpeg,image/png,image/webp" capture="environment" required></label>
                            <input type="hidden" name="request_token" value="<?= e(bin2hex(random_bytes(32))) ?>">
                            <button class="btn btn-primary btn-block">Save grade and award points</button>
                            <?php endif; ?>
                        </form>
                        <article class="card">
                            <h2>My QR grading history</h2>
                            <ul class="rows"><?php if (!$purokGradeHistory): ?>
                                <li><span class="muted">Your submitted QR grades and evidence will appear here.</span></li>
                                <?php else: foreach ($purokGradeHistory as $grade): ?>
                                <li><div><strong><?= e($grade['area_purok']) ?> · <?= e($grade['grade_label']) ?></strong>
                                    <small><?= e(date('M j, Y g:i A', strtotime($grade['created_at']))) ?> · <?= (int) $grade['resident_count'] ?> residents received <?= (int) $grade['points_per_resident'] ?> points each</small>
                                    <?php if (!empty($grade['qr_id'])): ?><small>Scanned QR: PUROK:<?= (int) $grade['qr_id'] ?></small><?php endif; ?>
                                    <?php if ($grade['notes'] !== ''): ?><small><?= e($grade['notes']) ?></small><?php endif; ?>
                                    <?php if (!empty($grade['photo_path'])): ?><small><a href="../<?= e($grade['photo_path']) ?>" target="_blank" rel="noopener">View photo evidence</a></small><?php endif; ?>
                                </div></li><?php endforeach; endif; ?>
                            </ul>
                        </article>
                    </div>
                    <div class="grid g2" style="margin-top:var(--gap);align-items:start">
                        <form class="card" action="dashboard-action.php" method="post">
                            <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                value="send_resident_notification"><input type="hidden" name="section" value="v2"><input
                                type="hidden" name="request_token" value="<?= e($notificationRequestToken) ?>">
                            <h2>Notify residents</h2>
                            <p class="muted">Send a collection message to an assigned purok, or attach a report update
                                for that report's resident.</p>
                            <label class="field">
                                <span>Assigned purok</span>
                                <select name="area_purok" required>
                                    <option value="" disabled <?= empty($selectedArea) ? 'selected' : '' ?>>Choose an
                                        area</option>
                                    <?php foreach ($puroks as $item): ?>
                                    <option value="<?= e($item) ?>" <?= ($selectedArea === $item) ? 'selected' : '' ?>>
                                        <?= e($item) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="field"><span>Notification type</span><select id="notification-type"
                                    name="notification_type" required>
                                    <option value="collection_arrival">Collection arrival</option>
                                    <option value="schedule_update">Schedule update</option>
                                    <option value="report_update">Report update</option>
                                </select></label>
                            <label class="field"><span>Related report (sends only to its resident)</span><select
                                    id="notification-report" name="report_id">
                                    <option value="">Notify the whole purok</option>
                                    <?php foreach ($notifyReports as $report): ?>
                                    <option value="<?= (int) $report['report_id'] ?>">
                                        <?= e($report['address'] . ' - ' . $report['category'] . ' - ' . $report['fname'] . ' ' . $report['lname']) ?>
                                    </option><?php endforeach; ?>
                                </select><small class="muted">A report is required for a report update. Other messages
                                    can go to the whole purok.</small></label>
                            <label class="field"><span>Message</span><textarea name="message" maxlength="1000" required
                                    placeholder="Example: The collection truck has arrived in your area."></textarea></label>
                            <button class="btn btn-primary btn-block" <?= $collectorAreas ? '' : 'disabled' ?>>Send
                                notification</button>
                        </form>
                    </div>
                </section>
                <section class="view" id="v3">
                    <h1>My profile</h1>
                    <div class="grid g2">
                        <form class="card" action="dashboard-action.php" method="post">
                            <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                value="update_profile"><input type="hidden" name="section"
                                value="v3"><?php foreach (['fname' => 'First name', 'lname' => 'Last name', 'email' => 'Email', 'phone' => 'Phone', 'address' => 'Address'] as $key => $label): ?><label
                                class="field"><span><?= e($label) ?></span><input name="<?= e($key) ?>"
                                    value="<?= e($user[$key] ?? '') ?>"
                                    <?= $key === 'email' ? 'type="email" required' : '' ?>
                                    <?= $key !== 'phone' ? 'readonly' : '' ?>
                                    <?= $key === 'fname' || $key === 'lname' ? 'required' : '' ?>></label><?php endforeach; ?><button
                                class="btn btn-primary">Save profile</button>
                        </form>
                        <form class="card" action="dashboard-action.php" method="post">
                            <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                value="change_password"><input type="hidden" name="section" value="v3"><label
                                class="field"><span>New password</span><input type="password" name="password"
                                    minlength="8" required></label><label class="field"><span>Confirm
                                    password</span><input type="password" name="confirm" minlength="8"
                                    required></label><button class="btn btn-primary">Change password</button>
                        </form>
                    </div>
                </section>
            </div>
        </main>
    </div>
    <dialog class="qr-scan-dialog" data-qr-dialog aria-labelledby="qr-dialog-title">
        <div class="qr-scan-dialog-head"><h2 id="qr-dialog-title">Scan purok QR code</h2><button type="button" class="btn btn-sm" data-close-qr>Close</button></div>
        <p class="muted">Allow camera access and point the camera at the purok QR code.</p>
        <div id="purok-qr-reader" data-qr-reader></div>
        <p class="muted" data-qr-message role="status">Starting camera…</p>
    </dialog>
    <script src="vendor/html5-qrcode.min.js"></script>
    <script src="collector-qr-scan.js?v=3"></script>
    <script>
    const gradeSelect = document.querySelector('[data-purok-grade-select]');
    const gradePointsInput = document.querySelector('[data-purok-grade-points]');
    const totalBinsInput = document.querySelector('[data-total-bins]');
    const properBinsInput = document.querySelector('[data-proper-bins]');
    const syncGradePoints = () => {
        if (!gradeSelect || !gradePointsInput) return;
        const selected = gradeSelect.options[gradeSelect.selectedIndex];
        if (selected?.dataset.points) {
            gradePointsInput.value = selected.dataset.points;
        }
    };
    const syncBinBounds = () => {
        if (!totalBinsInput || !properBinsInput) return;
        const total = Math.max(1, parseInt(totalBinsInput.value || '1', 10));
        properBinsInput.max = String(total);
        if (parseInt(properBinsInput.value || '0', 10) > total) {
            properBinsInput.value = String(total);
        }
    };
    gradeSelect?.addEventListener('change', syncGradePoints);
    totalBinsInput?.addEventListener('input', syncBinBounds);
    syncGradePoints();
    syncBinBounds();
    const notificationType = document.querySelector('#notification-type');
    const notificationReport = document.querySelector('#notification-report');
    const syncReportRequirement = () => {
        if (notificationReport && notificationType) {
            notificationReport.required = notificationType.value === 'report_update';
        }
    };
    notificationType?.addEventListener('change', syncReportRequirement);
    syncReportRequirement();
    </script>
    <script src="dashboard-filters.js"></script>
    <script src="dashboard-toast.js"></script>
</body>

</html>
