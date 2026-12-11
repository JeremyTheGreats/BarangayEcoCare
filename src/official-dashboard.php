<?php
session_start();
if (empty($_SESSION['User_id']) || strtolower((string) ($_SESSION['User_role'] ?? '')) !== 'official') {
    header('Location: login.php');
    exit;
}
require_once __DIR__ . '/../config/dashboard.php';

$zonePuroks = dashboard_zone_puroks();
$puroks = [];
foreach ($zonePuroks as $zoneItems) {
    foreach ($zoneItems as $zoneItem) {
        $puroks[] = $zoneItem;
    }
}
if (!$puroks) {
    $puroks = array_map(static fn($number) => 'Purok ' . $number, range(1, 7));
}
$uid = (int) $_SESSION['User_id'];
$stmt = $conn->prepare('SELECT fname,lname,email,phone,address FROM users WHERE ID=?');
$stmt->bind_param('i', $uid);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc() ?: [];
$reports = $conn->query("SELECT wr.*,u.fname,u.lname FROM waste_reports wr JOIN users u ON u.ID=wr.user_id ORDER BY FIELD(wr.status,'pending','verified','resolved','rejected'),wr.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$claims = $conn->query("SELECT rc.claim_id,rc.points_spent,rc.status,rc.claimed_at,u.fname,u.lname,r.reward_name FROM reward_claims rc JOIN users u ON u.ID=rc.user_id JOIN rewards r ON r.reward_id=rc.reward_id ORDER BY FIELD(rc.status,'pending','claimed','cancelled'),rc.claimed_at DESC")->fetch_all(MYSQLI_ASSOC);
$schedules = $conn->query('SELECT cs.*,u.fname,u.lname FROM collection_schedules cs LEFT JOIN users u ON u.ID=cs.collector_id ORDER BY cs.schedule_date DESC LIMIT 50')->fetch_all(MYSQLI_ASSOC);
$observations = $conn->query("SELECT o.*,c.fname collector_fname,c.lname collector_lname,r.fname resident_fname,r.lname resident_lname FROM segregation_observations o JOIN users c ON c.ID=o.collector_id JOIN users r ON r.ID=o.resident_id ORDER BY o.created_at DESC LIMIT 50")->fetch_all(MYSQLI_ASSOC);
$purokGrades = $conn->query('SELECT pg.*,u.fname collector_fname,u.lname collector_lname FROM purok_grades pg JOIN users u ON u.ID=pg.collector_id ORDER BY pg.created_at DESC LIMIT 50')->fetch_all(MYSQLI_ASSOC);
$collectors = $conn->query("SELECT ID,fname,lname FROM users WHERE LOWER(role)='collector' AND LOWER(status)='active' ORDER BY fname")->fetch_all(MYSQLI_ASSOC);
$stats = $conn->query("SELECT COUNT(*) total,SUM(status='pending') pending,SUM(status='resolved') resolved FROM waste_reports")->fetch_assoc();
$notice = dashboard_notice();
$purokLeaderboard = dashboard_purok_leaderboard();
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Official workspace · BarangayEcoCare</title>
    <link rel="stylesheet" href="../style/global.css">
    <link rel="stylesheet" href="../style/dashboard.css">
</head>

<body>
    <div class="shell">
        <aside class="sidebar">
            <div><a class="logo brand-logo" href="../index.php"><img src="../images/spark.png" alt="">EcoCare<b>Barangay</b></a>
                <p class="ws">Official workspace</p>
            </div>
            <nav class="nav"><a href="#v1">Overview</a><a href="#v2">Waste reports</a><a href="#v3">Schedules</a><a
                    href="#v4">Redemptions</a><a href="#v5">Segregation</a><a href="#v6">Profile</a></nav>
            <div class="me">
                <div class="me-info"><span
                        class="avatar"><?= e(strtoupper(substr($user['fname'] ?? 'O', 0, 1))) ?></span>
                    <div><?= e(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')) ?><small>Barangay Official</small>
                    </div>
                </div><a href="logout.php" class="btn">Log out</a>
            </div>
        </aside>
        <main class="main">
            <?php if ($notice): ?>
                <div class="dashboard-toast" data-dashboard-toast role="status" aria-live="polite" aria-atomic="true">
                    <span class="dashboard-toast-icon" aria-hidden="true">i</span>
                    <div class="dashboard-toast-body"><span class="dashboard-toast-label">Dashboard update</span><p><?= e($notice) ?></p></div>
                    <button class="dashboard-toast-close" type="button" aria-label="Dismiss notification">&times;</button>
                </div>
            <?php endif; ?>
            <div class="views">
                <section class="view" id="v1">
                    <h1>Welcome, <?= e($user['fname'] ?? '') ?></h1>
                    <p class="sub">Barangay operations overview.</p>
                    <div class="grid g3">
                        <article class="card stat"><small>Total
                                reports</small><b><?= (int) ($stats['total'] ?? 0) ?></b>
                        </article>
                        <article class="card stat"><small>Pending
                                reports</small><b><?= (int) ($stats['pending'] ?? 0) ?></b>
                        </article>
                        <article class="card stat"><small>Resolved
                                reports</small><b><?= (int) ($stats['resolved'] ?? 0) ?></b></article>
                    </div>
                    <?php require __DIR__ . '/partials/purok-leaderboard.php'; ?>
                </section>
                <section class="view" id="v2">
                    <h1>Waste reports</h1>
                    <p class="sub">Review reports and update their status.</p>
                    <article class="card">
                        <ul class="rows" data-dashboard-filter><?php if (!$reports): ?>
                                <li class="muted">No reports submitted.</li>
                            <?php else:
                            foreach ($reports as $r): ?>
                                    <li data-status="<?= e($r['status']) ?>">
                                        <div><strong><?= e($r['category']) ?> ·
                                                <?= e($r['location_details']) ?></strong><small>By
                                                <?= e($r['fname'] . ' ' . $r['lname']) ?> ·
                                                <?= e(date('M j, Y g:i A', strtotime($r['created_at']))) ?></small>
                                            <p><?= nl2br(e($r['description'])) ?></p><?php if ($r['photo_path']): ?><a
                                                    href="../<?= e($r['photo_path']) ?>" target="_blank" rel="noopener">View
                                                    photo</a><?php endif; ?>
                                        </div>
                                        <form class="acts" action="dashboard-action.php" method="post">
                                            <?php dashboard_form_token(); ?>
                                            <input type="hidden" name="action" value="report_status">
                                            <input type="hidden" name="section" value="v2">
                                            <input type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>">
                                                <select
                                                    name="status">
                                                    <option value="verified" <?= $r['status'] === 'verified' ? 'selected' : '' ?>>
                                                        Verified
                                                    </option>
                                                    <option value="resolved" <?= $r['status'] === 'resolved' ? 'selected' : '' ?>>
                                                        Resolved
                                                    </option>
                                                    <option value="rejected" <?= $r['status'] === 'rejected' ? 'selected' : '' ?>>
                                                        Rejected
                                                    </option>
                                                </select>
                                                <input type="number" name="points" min="0" max="1000" value="50" aria-label="Points to award" readonly >
                                                <button class="btn btn-primary btn-sm">Save</button>
                                                <span><?= e(ucfirst($r['status'])) ?></span>
                                        </form>
                                    </li><?php endforeach; endif; ?>
                        </ul>
                    </article>
                </section>

                <section class="view" id="v3">
                    <h1 style = "padding-bottom: 20px;">Collection schedules</h1>
                    <form class="card grid g3" action="dashboard-action.php" method="post" style = "margin-bottom: 20px;">
                        <?php dashboard_form_token(); ?>
                        <input type="hidden" name="action" value="create_schedule">
                        <input type="hidden" name="section" value="v3">
                        <label class="field">
                            <span>Zone</span>
                            <select name="zone_label" required>
                                <option value="" disabled selected>Select Zone</option>
                                <?php foreach ($zonePuroks as $zoneName => $zoneItems): ?>
                                    <option value="<?= e($zoneName) ?>">
                                        <?= e($zoneName . ' (' . implode(', ', $zoneItems) . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="field">
                            <span>Start date</span>
                            <input type="date" name="schedule_date" min="<?= date('Y-m-d') ?>" required>
                        </label>
                        <label class="field">
                            <span>End date (everyday)</span>
                            <input type="date" name="end_date" min="<?= date('Y-m-d') ?>">
                        </label>
                        <label class="field">
                            <span>Waste type</span>
                            <input name="waste_type" required>
                        </label>
                        <label class="field">
                            <span>Start time</span>
                            <input type="time" name="start_time">
                        </label>
                        <label class="field">
                            <span>End time</span>
                            <input type="time" name="end_time">
                        </label>
                        <label class="field">
                            <span>Collector</span>
                            <select name="collector_id">
                                <option value="">Unassigned</option>
                                <?php foreach ($collectors as $c): ?>
                                    <option value="<?= (int) $c['ID'] ?>"><?= e($c['fname'] . ' ' . $c['lname']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label><button class="btn btn-primary">Create schedule</button>
                    </form>

                    <article class="card">
                        <ul class="rows" data-dashboard-filter><?php foreach ($schedules as $s): ?>
                                <li data-status="<?= e($s['status']) ?>"><strong><?= e($s['area_purok']) ?> ·
                                        <?= e($s['waste_type']) ?></strong><small><?= e($s['schedule_date']) ?> ·
                                        <?= e($s['start_time'] ?? '') ?> · <?= e($s['fname'] ?? 'Unassigned') ?>
                                        <?= e($s['lname'] ?? '') ?></small></li><?php endforeach; ?>
                        </ul>
                    </article>
                </section>

                <section class="view" id="v4">
                    <h1 style = "padding-bottom: 20px;">Redemptions</h1>
                    <article class="card">
                        <ul class="rows" data-dashboard-filter><?php foreach ($claims as $c): ?>
                                <li data-status="<?= e($c['status']) ?>">
                                    <div><strong><?= e($c['reward_name']) ?> ·
                                            <?= e($c['fname'] . ' ' . $c['lname']) ?></strong><small><?= number_format((int) $c['points_spent']) ?>
                                            points</small></div><?php if ($c['status'] === 'pending'): ?>
                                        <form class="acts" action="dashboard-action.php" method="post">
                                            <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                                value="claim_status"><input type="hidden" name="section" value="v4"><input
                                                type="hidden" name="claim_id" value="<?= (int) $c['claim_id'] ?>"><button
                                                class="btn btn-primary btn-sm" name="status"
                                                value="claimed">Approve</button><button class="btn btn-sm" name="status"
                                                value="cancelled">Reject and refund</button>
                                        </form>
                                    <?php else: ?><span><?= e(ucfirst($c['status'])) ?></span><?php endif; ?>
                                </li><?php endforeach; ?>
                        </ul>
                    </article>
                </section>
                <section class="view" id="v5">
                    <h1 style = "padding-bottom: 20px;">Segregation observations</h1>
                    <article class="card">
                        <ul class="rows" data-dashboard-filter><?php foreach ($observations as $o): ?>
                                <li data-status="<?= e($o['status']) ?>">
                                    <div><strong><?= e($o['area_purok']) ?> ·
                                            <?= e($o['location_details']) ?></strong><small><?= e($o['proper_bins']) ?> of
                                            <?= e($o['total_bins']) ?> bins ·
                                            <?= e($o['resident_fname'] . ' ' . $o['resident_lname']) ?></small></div>
                                    <?php if ($o['status'] === 'pending'): ?>
                                        <form class="acts" action="dashboard-action.php" method="post">
                                            <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                                value="observation_status"><input type="hidden" name="section" value="v5"><input
                                                type="hidden" name="observation_id"
                                                value="<?= (int) $o['observation_id'] ?>"><input type="number" name="points"
                                                min="0" max="1000" value="50"><button class="btn btn-primary btn-sm"
                                                name="status" value="approved">Approve</button><button class="btn btn-sm"
                                                name="status" value="rejected">Reject</button>
                                        </form>
                                    <?php else: ?><span><?= e(ucfirst($o['status'])) ?></span><?php endif; ?>
                                </li><?php endforeach; ?>
                        </ul>
                    </article>
                    <article class="card" style="margin-top:var(--gap)">
                        <h2>Collector purok grade evidence</h2>
                        <ul class="rows"><?php if (!$purokGrades): ?>
                            <li><span class="muted">No purok grades have been recorded yet.</span></li>
                            <?php else: foreach ($purokGrades as $grade): ?>
                            <li>
                                <div><strong><?= e($grade['area_purok']) ?> · <?= e($grade['grade_label']) ?></strong>
                                    <small>By <?= e($grade['collector_fname'] . ' ' . $grade['collector_lname']) ?> · <?= e(date('M j, Y g:i A', strtotime($grade['created_at']))) ?> · <?= (int) $grade['resident_count'] ?> residents received <?= (int) $grade['points_per_resident'] ?> points each</small>
                                    <?php if ($grade['notes'] !== ''): ?><small><?= e($grade['notes']) ?></small><?php endif; ?>
                                    <?php if (!empty($grade['photo_path'])): ?><small><a href="../<?= e($grade['photo_path']) ?>" target="_blank" rel="noopener">View photo evidence</a></small><?php endif; ?>
                                </div>
                            </li><?php endforeach; endif; ?>
                        </ul>
                    </article>
                </section>
                <section class="view" id="v6">
                    <h1 style = "padding-bottom: 20px;">My profile</h1>
                    <form class="card" action="dashboard-action.php" method="post">
                        <?php dashboard_form_token(); ?><input type="hidden" name="action" value="update_profile"><input
                            type="hidden" name="section"
                            value="v6"><?php foreach (['fname' => 'First name', 'lname' => 'Last name', 'email' => 'Email', 'phone' => 'Phone', 'address' => 'Address'] as $key => $label): ?><label
                                class="field"><span><?= e($label) ?></span><input name="<?= e($key) ?>"
                                    value="<?= e($user[$key] ?? '') ?>" <?= $key === 'email' ? 'type="email"' : '' ?>
                                    <?= $key !== 'phone' ? 'readonly' : '' ?>></label><?php endforeach; ?><button class="btn btn-primary">Save profile</button>
                    </form>
                </section>
            </div>
        </main>
    </div>
    <script src="dashboard-filters.js"></script>
    <script src="dashboard-toast.js"></script>
</body>

</html>
