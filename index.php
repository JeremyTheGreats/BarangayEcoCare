<?php
session_start();
require_once __DIR__ . '/config/dashboard.php';

$role = strtolower((string)($_SESSION['User_role'] ?? ''));
$dashboardRoutes = [
    'resident' => 'src/resident-dashboard.php',
    'collector' => 'src/collector-dashboard.php',
    'official' => 'src/official-dashboard.php',
    'admin' => 'src/admin-dashboard.php',
];
$dashboardUrl = $dashboardRoutes[$role] ?? null;
$isLoggedIn = !empty($_SESSION['User_id']) && $dashboardUrl !== null;

$overviewStats = $conn->query(
    "SELECT COUNT(*) AS total_reports,
            COALESCE(SUM(status = 'resolved'), 0) AS resolved_reports
     FROM waste_reports"
)->fetch_assoc() ?: ['total_reports' => 0, 'resolved_reports' => 0];

$recentReports = $conn->query(
    "SELECT category, location_details, status
     FROM waste_reports
     ORDER BY created_at DESC
     LIMIT 2"
)->fetch_all(MYSQLI_ASSOC);

$upcomingSchedules = $conn->query(
    "SELECT COALESCE(NULLIF(TRIM(b.zone_label), ''), cs.area_purok) AS zone_name,
            GROUP_CONCAT(DISTINCT cs.area_purok ORDER BY b.barangay_id ASC, cs.area_purok ASC SEPARATOR ', ') AS puroks_list,
            MIN(cs.schedule_date) AS first_date,
            MAX(cs.schedule_date) AS last_date,
            MIN(cs.start_time) AS start_time,
            MIN(cs.waste_type) AS waste_type
     FROM collection_schedules cs
     LEFT JOIN barangays b ON LOWER(TRIM(b.barangay_name)) = LOWER(TRIM(cs.area_purok))
     WHERE cs.schedule_date >= CURDATE() AND cs.status <> 'cancelled'
     GROUP BY COALESCE(NULLIF(TRIM(b.zone_label), ''), cs.area_purok)
     ORDER BY MIN(cs.schedule_date) ASC, zone_name ASC
     LIMIT 6"
)->fetch_all(MYSQLI_ASSOC);

$topPuroks = array_slice(dashboard_purok_leaderboard(), 0, 3);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BarangayEcoCare – Clean Barangay, Green Future</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&display=swap">

    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.css"
        integrity="sha512-x9WwyMYBnlXMNQ6kQ/Lyzu1NqIhLQKL5Oq6xByfXuRj7s9CskyCbLv/1IjqzJmXwFXWr0ov6jBV7Qbc0hh9nHg=="
        crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="style/global.css">
    <link rel="stylesheet" href="style/landing.css">
</head>

<body>


    <header class="site-header" data-aos="fade-up">
        <div class="wrap">
            <a href="#top" class="logo brand-logo"><img src="images/spark.png" alt="">EcoCare<b>Barangay</b></a>
            <input type="checkbox" id="nav-toggle" class="nav-toggle" aria-label="Toggle menu">
            <label for="nav-toggle" class="nav-burger" aria-hidden="true">☰</label>
            <nav class="site-nav" aria-label="Main">
                <a href="#top">Home</a><a href="#features">Features</a><a href="#schedule">Schedule</a>
                <a href="#rewards">Rewards</a><a href="#leaderboard">Leaderboard</a>
                <a href="#how">How it works</a><a href="#roles">Who it's for</a><a href="#contact">Contact</a>
                <?php if ($isLoggedIn): ?>
                <a href="<?= htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') ?>"
                    class="btn btn-primary btn-sm">Dashboard</a>
                <a href="src/logout.php" class="btn btn-sm">Log out</a>
                <?php else: ?>
                <a href="src/login.php" class="btn btn-primary btn-sm">Log in</a>
                <a href="src/signup.php" class="btn btn-sm">Sign up</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main id="top">
        <section class="hero" data-aos="fade-down">
            <div class="wrap">
                <div>
                    <h1>Together for a cleaner, greener, healthier barangay</h1>
                    <p class="lead">BarangayEcoCare is a digital platform that connects our community in keeping the
                        barangay clean and green through proper waste segregation, reporting, monitoring, and rewards.
                    </p>
                    <div class="actions">
                        <a href="<?= $isLoggedIn ? htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') : 'src/signup.php' ?>"
                            class="btn btn-primary"><?= $isLoggedIn ? 'Open your dashboard' : 'Get started' ?></a>
                        <a href="#how" class="btn">See how it works</a>
                    </div>
                </div>
                <aside class="overview" aria-label="Barangay overview">
                    <div class="overview-head"><strong>Barangay overview</strong><span class="muted">Live data</span>
                    </div>
                    <div class="overview-stats">
                        <div><b><?= number_format((int) $overviewStats['total_reports']) ?></b>Reports</div>
                        <div><b><?= number_format((int) $overviewStats['resolved_reports']) ?></b>Resolved</div>
                    </div>
                    <ul>
                        <?php if (!$recentReports): ?>
                            <li><span class="muted">No waste reports submitted yet.</span></li>
                        <?php else:
                            $badgeMap = [
                                'pending' => ['b-pending', 'Pending'],
                                'verified' => ['b-progress', 'In Progress'],
                                'resolved' => ['b-done', 'Resolved'],
                                'rejected' => ['b-pending', 'Rejected'],
                            ];
                            foreach ($recentReports as $rep):
                                [$badgeClass, $badgeLabel] = $badgeMap[strtolower((string) $rep['status'])] ?? ['b-pending', ucfirst((string) $rep['status'])];
                        ?>
                            <li><?= e($rep['category'] . ', ' . $rep['location_details']) ?> <span class="badge <?= e($badgeClass) ?>"><?= e($badgeLabel) ?></span></li>
                        <?php endforeach; endif; ?>
                    </ul>
                </aside>
            </div>
        </section>

        <!-- FEATURES -->
        <section class="section" id="features" data-aos="zoom-in">
            <div class="wrap">
                <h2>Everything your barangay needs to keep clean</h2>
                <p class="sub">One platform for residents and officials to report, act, and track progress together.</p>
                <div class="grid g4">
                    <article class="card" data-aos="zoom-in">
                        <i class="fa-solid fa-trash"></i>
                        <h3>Report incidents</h3>
                        <p class="muted">Report illegal dumping, uncollected garbage, or overflowing bins with photos
                            and location.</p>
                    </article>
                    <article class="card" data-aos="zoom-in">
                        <i class="fa-solid fa-calendar"></i>
                        <h3>Collection schedules</h3>
                        <p class="muted">Check waste collection schedules for your zone or purok, logged by barangay
                            staff.</p>
                    </article>
                    <article class="card" data-aos="zoom-in">
                        <i class="fa-solid fa-star"></i>
                        <h3>Earn and redeem rewards</h3>
                        <p class="muted">Earn points for verified segregation and redeem them for barangay incentives.
                        </p>
                    </article>
                    <article class="card" data-aos="zoom-in">
                        <i class="fa-solid fa-chart-simple"></i>
                        <h3>Monitor progress</h3>
                        <p class="muted">Track reports and purok segregation compliance with basic analytics.</p>
                    </article>
                </div>
            </div>
        </section>

        <!-- SCHEDULE -->
        <section class="section alt" id="schedule" data-aos="zoom-out">
            <div class="wrap">
                <h2>Waste collection schedule</h2>
                <p class="sub">Know when collection comes to your zone. Barangay staff log each completed route.</p>
                <div class="grid g3">
                    <?php if (!$upcomingSchedules): ?>
                        <article class="card"><span class="eyebrow">Schedule</span>
                            <h3>No upcoming schedules</h3>
                            <p class="muted">Check back soon for new zone collection dates.</p>
                        </article>
                    <?php else:
                        foreach ($upcomingSchedules as $sched):
                            $firstDate = strtotime((string) $sched['first_date']);
                            $lastDate = strtotime((string) $sched['last_date']);
                            $dateText = ($firstDate === $lastDate)
                                ? date('M j, Y', $firstDate)
                                : date('M j', $firstDate) . '–' . date('M j, Y', $lastDate) . ' (Daily)';
                            $timeText = !empty($sched['start_time']) ? ' · ' . date('g:i A', strtotime((string) $sched['start_time'])) : '';
                    ?>
                        <article class="card"><span class="eyebrow"><?= e($sched['zone_name']) ?></span>
                            <h3><?= e($sched['puroks_list']) ?></h3>
                            <p class="muted"><?= e($dateText . $timeText . ' · ' . $sched['waste_type']) ?></p>
                        </article>
                    <?php endforeach; endif; ?>
                </div>
                <p class="note">Schedules are updated live by barangay officials.</p>
            </div>
        </section>

        <!-- REWARDS -->
        <section class="section" id="rewards" data-aos="zoom-out">
            <div class="wrap">
                <h2>Redeem your points</h2>
                <p class="sub">Points are awarded after proper segregation or recycling is verified. Redeem them for
                    incentives provided by the barangay.</p>
                <div class="grid g3">
                    <article class="card">
                        <i class="fa-solid fa-basket-shopping"></i>

                        <h3>Grocery pack</h3>
                        <p class="price">500 points</p>
                    </article>
                    <article class="card">
                        <i class="fa-solid fa-bag-shopping"></i>
                        <h3>Reusable eco bag</h3>
                        <p class="price">200 points</p>
                    </article>
                    <article class="card">
                        <i class="fa-solid fa-seedling"></i>
                        <h3>Seedling kit</h3>
                        <p class="price">150 points</p>
                    </article>
                </div>
                <p class="note">Sample incentives. Rewards are point-based only, with no cash or e-wallet transfers.</p>
            </div>
        </section>

        <!-- LEADERBOARD -->
        <section class="section alt center" id="leaderboard" data-aos="fade-up">
            <div class="wrap">
                <h2>Top 3 outstanding puroks</h2>
                <p class="sub">Ranked by total points earned from verified collector collection grades.</p>
                <?php if (!$topPuroks): ?>
                    <p class="note">Rankings will appear once collectors grade completed collections.</p>
                <?php else:
                    $maxPts = max(1, (int) ($topPuroks[0]['total_points'] ?? 0));
                    $podiumOrder = count($topPuroks) === 3 ? [1, 0, 2] : array_keys($topPuroks);
                ?>
                <div class="podium">
                    <?php foreach ($podiumOrder as $idx):
                        $purok = $topPuroks[$idx];
                        $rank = $idx + 1;
                        $pts = (int) ($purok['total_points'] ?? 0);
                        $grades = (int) ($purok['grade_count'] ?? 0);
                        $share = max(0, min(100, (int) round(100 * $pts / $maxPts)));
                        $cardClass = $rank === 1 ? 'card first' : 'card';
                        $rankClass = $rank === 3 ? 'rank r3' : 'rank';
                    ?>
                    <article class="<?= $cardClass ?>">
                        <div class="<?= $rankClass ?>"><?= $rank ?></div>
                        <h3><?= e($purok['area_purok']) ?></h3>
                        <div class="pct"><?= number_format($pts) ?> pts</div><small class="muted">total purok points</small>
                        <div class="bar" style="margin-top:12px"><i style="width:<?= $share ?>%"></i></div>
                        <div class="meta"><span><?= number_format($grades) ?> <?= $grades === 1 ? 'grade' : 'grades' ?></span><span><?= $share ?>% of #1</span></div>
                    </article>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- HOW IT WORKS -->
        <section class="section" id="how" data-aos="fade-right">
            <div class="wrap">
                <h2>How it works</h2>
                <p class="sub">From a single report to a cleaner community.</p>
                <ol class="grid g4 steps" style="list-style:none;padding:0;margin:0">
                    <li class="features"><span class="eyebrow">Step 1</span>
                        <h3>Report an issue</h3>
                        <p>Submit a waste concern with a photo and location details.</p>
                    </li>
                    <li class="features"><span class="eyebrow">Step 2</span>
                        <h3>Track the ticket</h3>
                        <p>Follow the status: Pending, In Progress, or Resolved.</p>
                    </li>
                    <li class="features"><span class="eyebrow">Step 3</span>
                        <h3>Segregate and earn</h3>
                        <p>Earn points once proper segregation or recycling is verified.</p>
                    </li>
                    <li class="features"><span class="eyebrow">Step 4</span>
                        <h3>Redeem rewards</h3>
                        <p>Exchange your points for incentives provided by the barangay.</p>
                    </li>
                </ol>
            </div>
        </section>

        <!-- ROLES -->
        <section class="section alt" id="roles" data-aos="zoom-out">
            <div class="wrap">
                <h2>Built for every role</h2>
                <p class="sub">Sign in to your account, or register as a resident to get started.</p>
                <div class="grid g4">
                    <article class="card">
                        <i class="fa-solid fa-users"></i>
                        <h3>Resident</h3>
                        <p class="muted">Report waste concerns with photos, track tickets, and earn points.</p>
                    </article>
                    <article class="card">
                        <i class="fa-solid fa-truck"></i>
                        <h3>Collector</h3>
                        <p class="muted">Follow assigned zone routes, scan purok QR codes, record segregation, and notify residents.</p>
                    </article>
                    <article class="card">
                        <i class="fa-regular fa-user"></i>
                        <h3>Barangay Official</h3>
                        <p class="muted">Verify reports, create zone schedules, and process reward redemptions.</p>
                    </article>
                    <article class="card">
                        <i class="fa-solid fa-user-tie"></i>
                        <h3>Administrator</h3>
                        <p class="muted">Manage user accounts, rewards, and compliance across the barangay.</p>
                    </article>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer" id="contact">
        <div class="wrap footer-shell">
            <div class="footer-grid">
                <div class="footer-brand">
                    <span class="logo brand-logo"><img src="images/spark.png" alt="">Barangay<b>EcoCare</b></span>
                    <p class="footer-desc">Connecting residents, collectors, and barangay officials for cleaner, greener, and more accountable communities.</p>
                    <div class="footer-socials" aria-label="Community channels">
                        <a href="#contact" aria-label="Facebook"><i class="fa-brands fa-facebook-f" aria-hidden="true"></i></a>
                        <a href="#contact" aria-label="Instagram"><i class="fa-brands fa-instagram" aria-hidden="true"></i></a>
                        <a href="#contact" aria-label="YouTube"><i class="fa-brands fa-youtube" aria-hidden="true"></i></a>
                        <a href="mailto:barangayecocare@gmail.com" aria-label="Email"><i class="fa-solid fa-envelope" aria-hidden="true"></i></a>
                    </div>
                    <p class="footer-meta-note">Clean Barangay · Green Future</p>
                </div>
                <div class="footer-col">
                    <h3>Platform</h3>
                    <ul class="footer-links">
                        <li><a href="#features">Features</a></li>
                        <li><a href="#schedule">Collection schedule</a></li>
                        <li><a href="#rewards">Rewards catalog</a></li>
                        <li><a href="#leaderboard">Purok leaderboard</a></li>
                        <li><a href="#how">How it works</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Roles &amp; Access</h3>
                    <ul class="footer-links">
                        <li><a href="#roles">Resident</a></li>
                        <li><a href="#roles">Collector</a></li>
                        <li><a href="#roles">Barangay Official</a></li>
                        <li><a href="#roles">Administrator</a></li>
                        <li><a href="<?= $isLoggedIn ? htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') : 'src/login.php' ?>"><?= $isLoggedIn ? 'Open dashboard' : 'Sign in' ?></a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h3>Contact us</h3>
                    <ul class="footer-contact">
                        <li><i class="fa-solid fa-location-dot" aria-hidden="true"></i><span>Barangay Hall, EcoCare Office</span></li>
                        <li><i class="fa-solid fa-envelope" aria-hidden="true"></i><a href="mailto:barangayecocare@gmail.com">barangayecocare@gmail.com</a></li>
                        <li><i class="fa-solid fa-phone" aria-hidden="true"></i><a href="tel:+639123456789">+63 912 345 6789</a></li>
                        <li><i class="fa-solid fa-clock" aria-hidden="true"></i><span>Mon – Fri · 8:00 AM – 5:00 PM</span></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>Copyright © 2026 BarangayEcoCare. All rights reserved.</p>
                <div class="footer-legal">
                    <a href="#top">Back to top</a>
                    <a href="#schedule">Schedules</a>
                    <a href="<?= $isLoggedIn ? htmlspecialchars($dashboardUrl, ENT_QUOTES, 'UTF-8') : 'src/signup.php' ?>"><?= $isLoggedIn ? 'Dashboard' : 'Report an issue' ?></a>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="aos-init.js"></script>
</body>

</html>
