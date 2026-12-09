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
$stmt = $conn->prepare('SELECT schedule_id,area_purok,schedule_date,start_time,end_time,waste_type,status FROM collection_schedules WHERE collector_id=? ORDER BY schedule_date DESC,start_time DESC');
$stmt->bind_param('i', $uid);
$stmt->execute();
$schedules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt = $conn->prepare('SELECT observation_id,area_purok,location_details,proper_bins,total_bins,status,created_at FROM segregation_observations WHERE collector_id=? ORDER BY created_at DESC LIMIT 30');
$stmt->bind_param('i', $uid);
$stmt->execute();
$observations = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$residents = $conn->query("SELECT ID,fname,lname,address FROM users WHERE LOWER(role)='resident' AND LOWER(status)='active' ORDER BY fname,lname")->fetch_all(MYSQLI_ASSOC);
$collectorAreas = array_values(array_unique(array_map(static fn($schedule) => $schedule['area_purok'], array_filter($schedules, static fn($schedule) => $schedule['status'] !== 'cancelled'))));
$notifyReports = [];
if ($collectorAreas) {
    $reportStmt = $conn->prepare("SELECT DISTINCT wr.report_id,wr.category,wr.location_details,u.fname,u.lname,u.address FROM waste_reports wr JOIN users u ON u.ID=wr.user_id JOIN collection_schedules cs ON cs.collector_id=? AND LOWER(TRIM(cs.area_purok))=LOWER(TRIM(u.address)) AND cs.status<>'cancelled' WHERE LOWER(u.role)='resident' AND LOWER(u.status)='active' ORDER BY wr.created_at DESC LIMIT 100");
    $reportStmt->bind_param('i', $uid);
    $reportStmt->execute();
    $notifyReports = $reportStmt->get_result()->fetch_all(MYSQLI_ASSOC);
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
                                <form class="schedule-approval" action="dashboard-action.php" method="post" enctype="multipart/form-data">
                                    <?php dashboard_form_token(); ?><input type="hidden" name="action" value="approve_collection">
                                    <input type="hidden" name="section" value="v1"><input type="hidden" name="schedule_id" value="<?= (int) $s['schedule_id'] ?>">
                                    <input type="hidden" name="request_token" value="<?= e(bin2hex(random_bytes(32))) ?>">
                                    <label class="schedule-qr-field"><span>Purok QR</span><input type="text" name="purok_qr_payload" required autocomplete="off" placeholder="Scan QR code, e.g. PUROK:100001"><small>QR ID must match the purok assigned to this collection.</small></label>
                                    <button class="btn btn-sm" type="button" data-scan-purok-qr>Scan QR</button>
                                    <select name="grade_label" required aria-label="Purok grade">
                                        <option value="A">A - Excellent</option><option value="B">B - Good</option><option value="C">C - Needs improvement</option>
                                    </select>
                                    <input type="number" name="points_per_resident" min="1" max="1000" value="50" required aria-label="Points per resident">
                                    <input type="text" name="notes" maxlength="500" placeholder="Optional notes" aria-label="Optional grade notes">
                                    <label class="schedule-evidence"><span>Photo evidence (required)</span><input type="file" name="evidence_photo" accept="image/jpeg,image/png,image/webp" capture="environment" required></label>
                                    <button class="btn btn-primary btn-sm">Approve</button>
                                </form>
                                <?php else: ?><span class="badge <?= $s['status'] === 'completed' ? 'b-done' : 'b-pending' ?>"><?= e(ucfirst($s['status'])) ?></span><?php endif; ?>
                            </li><?php endforeach; endif; ?>
                        </ul>
                    </article>
                </section>

                <section class="view" id="v2">
                    <h1>Segregation observations</h1>
                    <p class="sub">Record bin checks for official review. Purok-wide points are awarded when you approve a completed collection in My Schedule.</p>
                    <div class="grid g2" style="align-items:start">
                        <form class="card" action="dashboard-action.php" method="post" enctype="multipart/form-data">
                            <?php dashboard_form_token(); ?>
                            <input type="hidden" name="action" value="submit_observation">
                            <input type="hidden" name="section" value="v2">
                            <label class="field">
                                <span>Resident</span>
                                <select name="resident_id" required>
                                    <option value="">Choose resident</option><?php foreach ($residents as $r): ?>
                                    <option value="<?= (int) $r['ID'] ?>" data-address="<?= e($r['address'] ?? '') ?>">
                                        <?= e($r['fname'] . ' ' . $r['lname']) ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label class="field">
                                <span>Purok / area</span>
                                <input name="area_purok" required placeholder="Selected resident's address" readonly>
                            </label>
                            <div class="field-row"><label class="field"><span>Properly sorted bins</span><input
                                        type="number" name="proper_bins" min="0" required></label><label
                                    class="field"><span>Total bins checked</span><input type="number" name="total_bins"
                                        min="1" required></label></div><label class="field"><span>Notes</span><textarea
                                    name="notes" maxlength="3000"></textarea></label><label class="field"><span>Photo
                                    evidence (optional, max 5 MB)</span><input type="file" name="photo"
                                    accept="image/jpeg,image/png,image/webp"></label><button
                                class="btn btn-primary btn-block">Submit observation</button>
                        </form>
                        <article class="card">
                            <h2>My recent observations</h2>
                            <ul class="rows" data-dashboard-filter><?php if (!$observations): ?>
                                <li><span class="muted">No observations
                                        submitted yet.</span></li><?php else:
                                foreach ($observations as $o): ?>
                                <li data-status="<?= e($o['status']) ?>">
                                    <div><strong><?= e($o['area_purok']) ?></strong><small><?= (int) $o['proper_bins'] ?>
                                            of <?= (int) $o['total_bins'] ?> bins properly sorted ·
                                            <?= e(date('M j, Y', strtotime($o['created_at']))) ?></small></div><span
                                        class="badge b-pending"><?= e(ucfirst($o['status'])) ?></span>
                                </li><?php endforeach; endif; ?>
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
    <script src="collector-qr-scan.js?v=2"></script>
    <script>
    const residentSelect = document.querySelector('select[name="resident_id"]');
    const areaInput = document.querySelector('input[name="area_purok"]');
    residentSelect?.addEventListener('change', () => {
        areaInput.value = residentSelect.selectedOptions[0]?.dataset.address ?? '';
    });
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
