<?php
session_start();
if(empty($_SESSION['User_id'])||strtolower((string)($_SESSION['User_role']??''))!=='admin'){header('Location: login.php');exit;}

require_once __DIR__.'/../config/dashboard.php';

$uid=(int)$_SESSION['User_id'];
$stmt=$conn->prepare('SELECT fname,lname,email,phone,address FROM users WHERE ID=?');$stmt->bind_param('i',$uid);$stmt->execute();$user=$stmt->get_result()->fetch_assoc()?:[];
$users=$conn->query('SELECT ID,fname,lname,email,address,role,status FROM users ORDER BY ID DESC')->fetch_all(MYSQLI_ASSOC);
$reports=$conn->query("SELECT wr.*,u.fname,u.lname FROM waste_reports wr JOIN users u ON u.ID=wr.user_id ORDER BY FIELD(wr.status,'pending','verified','resolved','rejected'),wr.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$observations=$conn->query("SELECT o.*,c.fname collector_fname,c.lname collector_lname,r.fname resident_fname,r.lname resident_lname FROM segregation_observations o JOIN users c ON c.ID=o.collector_id JOIN users r ON r.ID=o.resident_id ORDER BY FIELD(o.status,'pending','approved','rejected'),o.created_at DESC")->fetch_all(MYSQLI_ASSOC);
$purokGrades=$conn->query('SELECT pg.*,u.fname collector_fname,u.lname collector_lname FROM purok_grades pg JOIN users u ON u.ID=pg.collector_id ORDER BY pg.created_at DESC LIMIT 50')->fetch_all(MYSQLI_ASSOC);
$claims=$conn->query("SELECT rc.claim_id,rc.points_spent,rc.status,rc.claimed_at,u.fname,u.lname,r.reward_name FROM reward_claims rc JOIN users u ON u.ID=rc.user_id JOIN rewards r ON r.reward_id=rc.reward_id ORDER BY FIELD(rc.status,'pending','claimed','cancelled'),rc.claimed_at DESC")->fetch_all(MYSQLI_ASSOC);
$schedules=$conn->query("SELECT cs.*,u.fname,u.lname FROM collection_schedules cs LEFT JOIN users u ON u.ID=cs.collector_id ORDER BY cs.schedule_date DESC,cs.start_time DESC LIMIT 100")->fetch_all(MYSQLI_ASSOC);
$collectors=$conn->query("SELECT ID,fname,lname FROM users WHERE LOWER(role)='collector' AND LOWER(status)='active' ORDER BY fname,lname")->fetch_all(MYSQLI_ASSOC);
$rewards=$conn->query('SELECT reward_id,reward_name,description,points_required,stock_qty,is_active FROM rewards ORDER BY reward_name')->fetch_all(MYSQLI_ASSOC);
$pending=(int)$conn->query("SELECT COUNT(*) c FROM users WHERE LOWER(status)='pending'")->fetch_assoc()['c'];$notice=dashboard_notice();
$purokLeaderboard=dashboard_purok_leaderboard();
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

$monthStart = new DateTimeImmutable('first day of this month');
$monthCounts = [];
$reportMonths = [];
for ($offset = 5; $offset >= 0; $offset--) {
    $month = $monthStart->modify('-' . $offset . ' months');
    $monthKey = $month->format('Y-m');
    $monthCounts[$monthKey] = 0;
    $reportMonths[] = [
        'key' => $monthKey,
        'label' => $month->format('M'),
        'count' => 0,
        'current' => $offset === 0,
    ];
}
foreach ($reports as $report) {
    $monthKey = date('Y-m', strtotime($report['created_at']));
    if (array_key_exists($monthKey, $monthCounts)) {
        $monthCounts[$monthKey]++;
    }
}
foreach ($reportMonths as &$month) {
    $month['count'] = $monthCounts[$month['key']];
}
unset($month);
$maxMonthlyReports = max(1, max($monthCounts));
$monthlyChartSummary = implode(', ', array_map(
    static fn($month) => $month['label'] . ': ' . $month['count'],
    $reportMonths
));
$reportStatusCounts = array_fill_keys(['pending', 'verified', 'resolved', 'rejected'], 0);
foreach ($reports as $report) {
    if (isset($reportStatusCounts[$report['status']])) {
        $reportStatusCounts[$report['status']]++;
    }
}
$reportStatusTotal = max(1, count($reports));
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Administrator dashboard – BarangayEcoCare</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="../style/global.css">
    <link rel="stylesheet" href="../style/dashboard.css">
    <link rel="stylesheet" href="../style/admin-dashboard.css">
</head>


<body>
    <div class="shell">
        <aside class="sidebar">
            <div class="head">
                <a href="../index.php" class="logo brand-logo"><img src="../images/spark.png" alt="">EcoCare<b>Barangay</b></a>
                <p class="ws">Administrator · Full access</p>
            </div>
            <nav class="nav">
                <a href="#v1">Overview</a>
                <a href="#v2">Accounts </a>
                <a href="#v3">Reports</a>
                <a href="#v4">Schedules</a>
                <a href="#v5">Rewards</a>
                <a href="#v6">Redemptions</a>
                <a href="#v7">Profile</a>
                <a href="#v8">Segregation</a>
            </nav>
            <div class="me">
                <div class="me-info"><span
                        class="avatar"><?= e(strtoupper(substr($user['fname'] ?? 'A', 0, 1))) ?></span>
                    <div><?= e(($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')) ?><small>Administrator</small>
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
                    <h1>Admin overview</h1>
                    <p class="sub">Current activity from the database.</p>
                    <div class="grid g4">
                        <article class="card stat"><small>Registered users</small><b><?= count($users) ?></b></article>
                        <article class="card stat"><small>Open
                                reports</small><b><?= count(array_filter($reports, fn($r) => in_array($r['status'], ['pending', 'verified'], true))) ?></b>
                        </article>
                        <article class="card stat"><small>Pending approvals</small><b><?= $pending ?></b></article>
                        <article class="card stat"><small>Reward
                                claims</small><b><?= count(array_filter($claims, fn($c) => $c['status'] === 'pending')) ?></b>
                        </article>
                    </div>
                    <?php require __DIR__ . '/partials/purok-leaderboard.php'; ?>
                    <div class="admin-analytics">
                        <article class="card chart-card">
                            <div class="chart-heading">
                                <div><span class="eyebrow">Report activity</span>
                                    <h2 id="report-trend-title">Reports over the last six months</h2>
                                </div>
                                <span class="chart-total"><?= count($reports) ?> total</span>
                            </div>
                            <div class="reports-chart" role="img"
                                aria-label="Monthly report totals for the last six months: <?= e($monthlyChartSummary) ?>">
                                <?php foreach ($reportMonths as $month):
                                    $barHeight = $month['count'] > 0 ? max(5, (int) round($month['count'] / $maxMonthlyReports * 100)) : 0;
                                    ?>
                                <div class="report-month<?= $month['current'] ? ' current' : '' ?>">
                                    <span class="chart-value"><?= $month['count'] ?></span>
                                    <div class="chart-track"><span class="chart-bar"
                                            style="height: <?= $barHeight ?>%"></span></div>
                                    <span class="chart-label"><?= e($month['label']) ?></span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </article>

                        <article class="card chart-card status-card">
                            <div class="chart-heading">
                                <div><span class="eyebrow">Current workload</span>
                                    <h2 id="report-status-title">Reports by status</h2>
                                </div>
                                <span class="chart-total"><?= count($reports) ?> total</span>
                            </div>
                            <ul class="status-chart" aria-labelledby="report-status-title">
                                <?php foreach (['pending' => 'Pending', 'verified' => 'Verified', 'resolved' => 'Resolved', 'rejected' => 'Rejected'] as $statusKey => $statusLabel):
                                    $statusCount = $reportStatusCounts[$statusKey];
                                    $statusWidth = $statusCount > 0 ? max(1, (int) round($statusCount / $reportStatusTotal * 100)) : 0;
                                    ?>
                                <li class="status-item <?= e($statusKey) ?>">
                                    <div class="status-meta">
                                        <span><?= e($statusLabel) ?></span><b><?= $statusCount ?></b>
                                    </div>
                                    <div class="status-track" role="img"
                                        aria-label="<?= e($statusLabel) ?>: <?= $statusCount ?> reports">
                                        <span style="width: <?= $statusWidth ?>%"></span>
                                    </div>
                                </li>
                                <?php endforeach; ?>
                            </ul>
                        </article>
                    </div>
                </section>

                <section class="view" id="v2">
                    <h1>Account approvals</h1>
                    <p class="sub">Review resident, collector, and official accounts.</p>
                    <form action="approve_user.php" method="post" class="card grid g3" style="margin-bottom:var(--gap)">
                        <?php dashboard_form_token(); ?><input type="hidden" name="action" value="create_staff">
                        <label class="field"><span>First name</span><input name="fname" maxlength="100"
                                required></label>
                        <label class="field"><span>Last name</span><input name="lname" maxlength="50" required></label>
                        <label class="field"><span>Email</span><input type="email" name="email" maxlength="100"
                                required></label>
                        <label class="field"><span>Role</span><select name="role" required>
                                <option value="collector">Collector</option>
                                <option value="official">Official</option>
                            </select></label>
                        <label class="field"><span>Phone (optional)</span><input type="tel" name="phone"
                                maxlength="20"></label>
                        <label class="field"><span>Area / address (optional)</span><input name="address"
                                maxlength="100"></label>
                        <label class="field"><span>Temporary password</span><input type="password" name="password"
                                minlength="8" autocomplete="new-password" required></label>
                        <label class="field"><span>Confirm password</span><input type="password" name="confirm"
                                minlength="8" autocomplete="new-password" required></label>
                        <div class="field"><span>Account status</span>
                            <p class="muted">New staff accounts are active immediately.</p>
                        </div>
                        <button class="btn btn-primary">Create staff account</button>
                    </form>
                    <article class="card table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Name / email</th>
                                    <th>Role</th>
                                    <th>Area</th>
                                    <th>Status</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody data-dashboard-filter data-filter-statuses="pending,active,inactive"><?php foreach ($users as $row):
                                $status = strtolower($row['status']); ?>
                                <tr data-status="<?= e($status) ?>">
                                    <td><strong><?= e($row['fname'] . ' ' . $row['lname']) ?></strong><br><small><?= e($row['email']) ?></small>
                                    </td>
                                    <td><?= e($row['role']) ?></td>
                                    <td><?= e($row['address'] ?: '—') ?></td>
                                    <td><?= e(ucfirst($status)) ?></td>
                                    <td><?php if (strtolower($row['role']) === 'admin'): ?><span
                                            class="muted">Protected</span><?php else: ?>
                                        <div class="acts">
                                            <form action="approve_user.php" method="post" class="acts">
                                                <?php dashboard_form_token(); ?><input type="hidden" name="id"
                                                    value="<?= (int) $row['ID'] ?>"><input type="hidden" name="action"
                                                    value="set_role">
                                                <select name="role" aria-label="Assign role">
                                                    <?php foreach (['Resident' => 'Resident', 'Collector' => 'Collector', 'Official' => 'Official'] as $roleValue => $roleLabel): ?>
                                                    <option value="<?= e($roleValue) ?>"
                                                        <?= strtolower($row['role']) === strtolower($roleValue) ? 'selected' : '' ?>>
                                                        <?= e($roleLabel) ?></option>
                                                    <?php endforeach; ?>
                                                </select><button class="btn btn-sm">Change role</button>
                                            </form>
                                            <form action="approve_user.php" method="post" class="acts">
                                                <?php dashboard_form_token(); ?><input type="hidden" name="id"
                                                    value="<?= (int) $row['ID'] ?>">
                                                <button class="btn btn-primary btn-sm" name="action"
                                                    value="<?= $status === 'pending' ? 'approve' : 'toggle' ?>"><?= $status === 'pending' ? 'Approve' : 'Toggle status' ?></button>
                                                <?php if ($status === 'pending'): ?><button class="btn btn-sm"
                                                    name="action" value="reject">Reject</button><?php endif; ?>
                                            </form>
                                        </div><?php endif; ?>
                                    </td>
                                </tr><?php endforeach; ?>
                            </tbody>
                        </table>
                    </article>
                </section>

                <section class="view" id="v3">
                    <h1 style = "padding-bottom: 20px;">Waste reports</h1>
                    <article class="card">
                        <ul class="rows" data-dashboard-filter><?php if (!$reports): ?>
                            <li><span class="muted">No reports submitted.</span></li>
                            <?php else:
                            foreach ($reports as $r): ?>
                            <li data-status="<?= e($r['status']) ?>">
                                <div><strong><?= e($r['category']) ?> ·
                                        <?= e($r['location_details']) ?></strong><small>By
                                        <?= e($r['fname'] . ' ' . $r['lname']) ?> ·
                                        <?= e(date('M j, Y', strtotime($r['created_at']))) ?></small>
                                    <span> - </span>
                                    <small><?= nl2br(e($r['description'])) ?></small>
                                    <?php if ($r['photo_path']): ?>
                                    <small>
                                        <span> - </span>
                                        <a href="../<?= e($r['photo_path']) ?>" target="_blank" rel="noopener"
                                            style="text-decoration: underline;">View photo</a></small><?php endif; ?>
                                </div>
                                <form action="dashboard-action.php" method="post" class="acts">
                                    <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                        value="report_status"><input type="hidden" name="section" value="v3"><input
                                        type="hidden" name="report_id" value="<?= (int) $r['report_id'] ?>"><select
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
                                    </select><label class="sr-only"
                                        for="report-points-<?= (int) $r['report_id'] ?>">Points to award when
                                        resolved</label><input id="report-points-<?= (int) $r['report_id'] ?>"
                                        type="number" name="points" min="0" max="1000" value="50"
                                        title="Award points when resolved"><button
                                        class="btn btn-primary btn-sm">Save</button>
                                </form>
                            </li><?php endforeach; endif; ?>
                        </ul>
                    </article>
                </section>

                <section class="view" id="v4">
                    <h1 style = "padding-bottom: 20px;">Collection schedules</h1>
                    <form class="card grid g3" action="dashboard-action.php" method="post">
                        <?php dashboard_form_token(); ?><input type="hidden" name="action"
                            value="create_schedule"><input type="hidden" name="section" value="v4">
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
                                <option value="">Unassigned</option><?php foreach ($collectors as $c): ?>
                                <option value="<?= (int) $c['ID'] ?>"><?= e($c['fname'] . ' ' . $c['lname']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label><button class="btn btn-primary" style = "width: 350px; height: 50px; margin-top: 30px;">Create schedule</button>
                    </form>
                    <article class="card" style="margin-top:var(--gap)">
                        <ul class="rows" data-dashboard-filter><?php if (!$schedules): ?>
                            <li><span class="muted">No schedules posted.</span>
                            </li><?php else:
                            foreach ($schedules as $s): ?>
                            <li data-status="<?= e($s['status']) ?>">
                                <div><strong><?= e($s['area_purok']) ?> ·
                                        <?= e($s['waste_type']) ?></strong><small><?= e(date('D, M j, Y', strtotime($s['schedule_date']))) ?>
                                        ·
                                        <?= e($s['fname'] ? ($s['fname'] . ' ' . $s['lname']) : 'Unassigned') ?></small>
                                </div>
                                <span
                                    class="badge b-pending"><?= e(ucwords(str_replace('_', ' ', $s['status']))) ?></span>
                            </li><?php endforeach; endif; ?>
                        </ul>
                    </article>
                </section>

                <section class="view" id="v5">
                    <h1 style = "padding-bottom: 20px;">Reward catalog</h1>
                    <form class="card grid g4" action="dashboard-action.php" method="post">
                        <?php dashboard_form_token(); ?><input type="hidden" name="action" value="create_reward"><input
                            type="hidden" name="section" value="v5"><label class="field"><span>Reward name</span><input
                                name="reward_name" required></label><label class="field"><span>Description</span><input
                                name="description"></label><label class="field"><span>Points required</span><input
                                type="number" name="points_required" min="1" required></label><label
                            class="field"><span>Stock</span><input type="number" name="stock_qty" min="0" value="0"
                                required></label><button class="btn btn-primary">Add reward</button>
                    </form>
                    <article class="card" style="margin-top:var(--gap)">
                        <ul class="rows" data-dashboard-filter><?php if (!$rewards): ?>
                            <li><span class="muted">No rewards in the catalog.</span>
                            </li><?php else:
                            foreach ($rewards as $r): ?>
                            <li data-status="<?= $r['is_active'] ? 'active' : 'inactive' ?>">
                                <div><strong><?= e($r['reward_name']) ?></strong><small><?= number_format((int) $r['points_required']) ?>
                                        points · <?= number_format((int) $r['stock_qty']) ?> in stock ·
                                        <?= e($r['description']) ?></small></div>
                                <form action="dashboard-action.php" method="post"><?php dashboard_form_token(); ?><input
                                        type="hidden" name="action" value="toggle_reward"><input type="hidden"
                                        name="section" value="v5"><input type="hidden" name="reward_id"
                                        value="<?= (int) $r['reward_id'] ?>"><button
                                        class="btn btn-sm"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button>
                                </form>
                            </li><?php endforeach; endif; ?>
                        </ul>
                    </article>
                </section>
                <section class="view" id="v6">
                    <h1 style = "padding-bottom: 20px;">Reward redemptions</h1>
                    <article class="card">
                        <ul class="rows" data-dashboard-filter><?php if (!$claims): ?>
                            <li><span class="muted">No claims.</span></li>
                            <?php else:
                            foreach ($claims as $c): ?>
                            <li data-status="<?= e($c['status']) ?>">
                                <div><strong><?= e($c['reward_name']) ?> ·
                                        <?= e($c['fname'] . ' ' . $c['lname']) ?></strong><small><?= number_format((int) $c['points_spent']) ?>
                                        points · <?= e(date('M j, Y', strtotime($c['claimed_at']))) ?></small></div>
                                <?php if ($c['status'] === 'pending'): ?>
                                <form action="dashboard-action.php" method="post" class="acts">
                                    <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                        value="claim_status"><input type="hidden" name="section" value="v6"><input
                                        type="hidden" name="claim_id" value="<?= (int) $c['claim_id'] ?>"><button
                                        class="btn btn-primary btn-sm" name="status"
                                        value="claimed">Approve</button><button class="btn btn-sm" name="status"
                                        value="cancelled">Cancel and refund</button>
                                </form><?php else: ?><span
                                    class="badge b-pending"><?= e(ucfirst($c['status'])) ?></span><?php endif; ?>
                            </li><?php endforeach; endif; ?>
                        </ul>
                    </article>
                </section>
                <section class="view" id="v7">
                    <h1 style = "padding-bottom: 20px;">My profile</h1>
                    <div class="grid g2">
                        <form class="card" action="dashboard-action.php" method="post">
                            <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                value="update_profile"><input type="hidden" name="section"
                                value="v7"><?php foreach (['fname' => 'First name', 'lname' => 'Last name', 'email' => 'Email', 'phone' => 'Phone', 'address' => 'Address'] as $key => $label): ?><label
                                class="field"><span><?= e($label) ?></span><input name="<?= e($key) ?>"
                                    value="<?= e($user[$key] ?? '') ?>"
                                    <?= $key === 'email' ? 'type="email" required' : '' ?>
                                    <?= $key !== 'phone' ? 'readonly' : '' ?>
                                    <?= $key === 'fname' || $key === 'lname' ? 'required' : '' ?>></label><?php endforeach; ?><button
                                class="btn btn-primary">Save profile</button>
                        </form>
                        <form class="card" action="dashboard-action.php" method="post">
                            <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                value="change_password"><input type="hidden" name="section" value="v7"><label
                                class="field"><span>New password</span><input type="password" name="password"
                                    minlength="8" required></label><label class="field"><span>Confirm
                                    password</span><input type="password" name="confirm" minlength="8"
                                    required></label><button class="btn btn-primary">Change password</button>
                        </form>
                    </div>
                </section>
                <section class="view" id="v8">
                    <h1>Segregation observations</h1>
                    <p class="sub">Review collector evidence and award points to the resident.</p>
                    <article class="card">
                        <ul class="rows" data-dashboard-filter><?php if (!$observations): ?>
                            <li><span class="muted">No observations submitted.</span></li>
                            <?php else:
                            foreach ($observations as $o): ?>
                            <li data-status="<?= e($o['status']) ?>">
                                <div><strong><?= e($o['area_purok']) ?> ·
                                        <?= e($o['location_details']) ?></strong><small><?= e($o['proper_bins']) ?> of
                                        <?= e($o['total_bins']) ?> bins sorted · Resident
                                        <?= e($o['resident_fname'] . ' ' . $o['resident_lname']) ?> · Collector
                                        <?= e($o['collector_fname'] . ' ' . $o['collector_lname']) ?></small><small><?= nl2br(e($o['notes'])) ?></small><?php if ($o['photo_path']): ?><small><a
                                            href="../<?= e($o['photo_path']) ?>" target="_blank" rel="noopener">View
                                            photo
                                            evidence</a></small><?php endif; ?></div>
                                <?php if ($o['status'] === 'pending'): ?>
                                <form action="dashboard-action.php" method="post" class="acts">
                                    <?php dashboard_form_token(); ?><input type="hidden" name="action"
                                        value="observation_status"><input type="hidden" name="section" value="v8"><input
                                        type="hidden" name="observation_id"
                                        value="<?= (int) $o['observation_id'] ?>"><input type="number" name="points"
                                        min="0" max="1000" value="50" aria-label="Award points"><button
                                        class="btn btn-primary btn-sm" name="status"
                                        value="approved">Approve</button><button class="btn btn-sm" name="status"
                                        value="rejected">Reject</button>
                                </form><?php else: ?><span
                                    class="badge b-pending"><?= e(ucfirst($o['status'])) ?></span><?php endif; ?>
                            </li><?php endforeach; endif; ?>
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
            </div>
        </main>
    </div>
    <script src="dashboard-filters.js"></script>
    <script src="dashboard-toast.js"></script>
</body>

</html>
