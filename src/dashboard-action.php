<?php
session_start();
require_once __DIR__ . '/../config/dashboard.php';

if (empty($_SESSION['User_id'])) {
    header('Location: login.php');
    exit;
}
$role = strtolower((string)($_SESSION['User_role'] ?? ''));
$uid = (int)$_SESSION['User_id'];
$target = [
    'resident' => 'resident-dashboard.php', 'official' => 'official-dashboard.php',
    'admin' => 'admin-dashboard.php', 'collector' => 'collector-dashboard.php'
][$role] ?? 'login.php';
$section = preg_replace('/[^a-z0-9_-]/i', '', (string)($_POST['section'] ?? 'v1'));
$redirect = static function (string $message) use ($target, $section): never {
    $_SESSION['dashboard_notice'] = $message;
    header('Location: ' . $target . '#' . $section);
    exit;
};
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(400);
    exit('Invalid form submission. Reload the page and try again.');
}
$action = (string)($_POST['action'] ?? '');
$transactionStarted = false;
$storedEvidenceFile = null;

try {
    if ($action === 'submit_report' && $role === 'resident') {
        $category = trim((string)($_POST['category'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $location = trim((string)($_POST['location'] ?? ''));
        $allowed = ['Illegal dumping', 'Uncollected garbage', 'Overflowing bin', 'Clogged canal', 'Other'];
        if (!in_array($category, $allowed, true) || $description === '' || $location === '') {
            $redirect('Choose a report type and provide the details and location.');
        }
        $photoPath = null;
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['photo']['error'] !== UPLOAD_ERR_OK || $_FILES['photo']['size'] > 5 * 1024 * 1024) {
                $redirect('Photo upload failed. Choose an image smaller than 5 MB.');
            }
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($_FILES['photo']['tmp_name']);
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (!isset($extensions[$mime])) $redirect('Use a JPG, PNG, or WEBP image.');
            $directory = __DIR__ . '/../uploads/reports';
            if (!is_dir($directory) && !mkdir($directory, 0755, true)) $redirect('Could not store the uploaded photo.');
            $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
            if (!move_uploaded_file($_FILES['photo']['tmp_name'], $directory . '/' . $filename)) $redirect('Could not store the uploaded photo.');
            $photoPath = 'uploads/reports/' . $filename;
        }
        $stmt = $conn->prepare('INSERT INTO waste_reports (user_id, category, description, photo_path, location_details) VALUES (?, ?, ?, ?, ?)');
        $stmt->bind_param('issss', $uid, $category, $description, $photoPath, $location);
        $stmt->execute();
        $redirect('Your report was submitted.');
    }

    if ($action === 'submit_observation' && $role === 'collector') {
        $redirect('Resident-by-resident observations are disabled. Use Purok QR grading in the Observations section.');
    }

    if ($action === 'collector_on_my_way' && $role === 'collector') {
        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        if ($scheduleId < 1) $redirect('Choose a valid collection schedule.');
        $conn->begin_transaction();
        $transactionStarted = true;
        $scheduleStmt = $conn->prepare('SELECT area_purok,status FROM collection_schedules WHERE schedule_id=? AND collector_id=? FOR UPDATE');
        $scheduleStmt->bind_param('ii', $scheduleId, $uid); $scheduleStmt->execute();
        $schedule = $scheduleStmt->get_result()->fetch_assoc();
        if (!$schedule || $schedule['status'] !== 'scheduled') throw new RuntimeException('This schedule is not available to start.');
        $area = (string)$schedule['area_purok'];
        $residentsStmt = $conn->prepare("SELECT ID FROM users WHERE LOWER(role)='resident' AND LOWER(status)='active' AND LOWER(TRIM(address))=LOWER(TRIM(?)) ORDER BY ID FOR UPDATE");
        $residentsStmt->bind_param('s', $area); $residentsStmt->execute();
        $recipients = $residentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $update = $conn->prepare("UPDATE collection_schedules SET status='in_progress' WHERE schedule_id=? AND collector_id=? AND status='scheduled'");
        $update->bind_param('ii', $scheduleId, $uid); $update->execute();
        if ($update->affected_rows !== 1) throw new RuntimeException('This schedule could not be started. Reload and try again.');
        $eventKey = hash('sha256', 'schedule-on-way:' . $scheduleId);
        $notificationType = 'collection_arrival';
        $title = 'Collector is on the way';
        $message = 'Collection for ' . $area . ' is underway. Please prepare your garbage for pickup.';
        if ($recipients) {
            $gradeId = null;
            $insert = $conn->prepare('INSERT INTO resident_notifications (user_id,collector_id,area_purok,purok_grade_id,notification_type,title,message,event_key) VALUES (?,?,?,?,?,?,?,?)');
            foreach ($recipients as $recipient) {
                $residentId = (int)$recipient['ID'];
                $insert->bind_param('iisissss', $residentId, $uid, $area, $gradeId, $notificationType, $title, $message, $eventKey);
                $insert->execute();
            }
        }
        $conn->commit(); $transactionStarted = false;
        $redirect('You are on your way to ' . $area . '. ' . count($recipients) . ' residents notified.');
    }

    if ($action === 'submit_purok_grade' && $role === 'collector') {
        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        $gradeOptions = dashboard_purok_grade_options();
        $gradeKey = (string)($_POST['grade_label'] ?? '');
        $totalBins = filter_var($_POST['total_bins'] ?? null, FILTER_VALIDATE_INT);
        $properBins = filter_var($_POST['proper_bins'] ?? null, FILTER_VALIDATE_INT);
        $rawNotes = trim((string)($_POST['notes'] ?? ''));
        $requestToken = (string)($_POST['request_token'] ?? '');
        $qrPayload = trim((string)($_POST['purok_qr_payload'] ?? ''));
        $qrArea = dashboard_resolve_purok_qr_area($qrPayload);
        if ($scheduleId < 1 || !isset($gradeOptions[$gradeKey]) ||
            $totalBins === false || $totalBins < 1 || $totalBins > 500 ||
            $properBins === false || $properBins < 0 || $properBins > $totalBins ||
            $qrArea === '' || strlen($qrArea) > 120 || strlen($rawNotes) > 500 || !preg_match('/^[a-f0-9]{64}$/', $requestToken)) {
            $redirect('Scan a valid purok QR code, choose a grade (A-D), enter valid segregation bin counts, and attach a photo.');
        }
        $points = (int)$gradeOptions[$gradeKey]['points'];
        $gradeLabel = $gradeOptions[$gradeKey]['label'];
        $segregationSummary = "Segregation: {$properBins}/{$totalBins} bins sorted";
        $notes = $rawNotes !== '' ? $segregationSummary . ' · ' . $rawNotes : $segregationSummary;
        if (strlen($notes) > 500) {
            $notes = substr($notes, 0, 500);
        }
        $evidence = $_FILES['evidence_photo'] ?? null;
        if (!$evidence || $evidence['error'] !== UPLOAD_ERR_OK || $evidence['size'] > 5 * 1024 * 1024 || !is_uploaded_file($evidence['tmp_name'])) {
            $redirect('Attach a valid photo evidence image smaller than 5 MB.');
        }
        $evidenceMime = (new finfo(FILEINFO_MIME_TYPE))->file($evidence['tmp_name']);
        $evidenceExtensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($evidenceExtensions[$evidenceMime])) $redirect('Photo evidence must be a JPG, PNG, or WEBP image.');

        $conn->begin_transaction(); $transactionStarted = true;
        $scheduleStmt = $conn->prepare('SELECT area_purok,status FROM collection_schedules WHERE schedule_id=? AND collector_id=? FOR UPDATE');
        $scheduleStmt->bind_param('ii', $scheduleId, $uid); $scheduleStmt->execute();
        $schedule = $scheduleStmt->get_result()->fetch_assoc();
        if (!$schedule || $schedule['status'] !== 'in_progress') throw new RuntimeException('Start this assigned collection with “On my way” before grading its purok.');
        $area = trim((string)$schedule['area_purok']);
        if (strcasecmp($qrArea, $area) !== 0) throw new RuntimeException('The scanned QR code does not match the selected collection route.');

        $existingGrade = $conn->prepare('SELECT grade_id FROM purok_grades WHERE schedule_id=? LIMIT 1 FOR UPDATE');
        $existingGrade->bind_param('i', $scheduleId); $existingGrade->execute();
        if ($existingGrade->get_result()->fetch_assoc()) {
            $conn->rollback(); $transactionStarted = false;
            $redirect('This route already has a QR grade in its history.');
        }
        $duplicate = $conn->prepare('SELECT grade_id FROM purok_grades WHERE request_token=? LIMIT 1 FOR UPDATE');
        $duplicate->bind_param('s', $requestToken); $duplicate->execute();
        if ($duplicate->get_result()->fetch_assoc()) {
            $conn->rollback(); $transactionStarted = false;
            $redirect('This QR grade was already submitted.');
        }
        $residentsStmt = $conn->prepare("SELECT ID FROM users WHERE LOWER(role)='resident' AND LOWER(status)='active' AND LOWER(TRIM(address))=LOWER(TRIM(?)) ORDER BY ID FOR UPDATE");
        $residentsStmt->bind_param('s', $area); $residentsStmt->execute();
        $gradeResidents = $residentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $residentCount = count($gradeResidents);
        $gradeInsert = $conn->prepare('INSERT INTO purok_grades (collector_id,schedule_id,area_purok,grade_label,points_per_resident,resident_count,notes,request_token) VALUES (?,?,?,?,?,?,?,?)');
        $gradeInsert->bind_param('iissiiss', $uid, $scheduleId, $area, $gradeLabel, $points, $residentCount, $notes, $requestToken);
        $gradeInsert->execute();
        $gradeId = (int)$conn->insert_id;

        $evidenceDirectory = __DIR__ . '/../uploads/purok-grades';
        if (!is_dir($evidenceDirectory) && !mkdir($evidenceDirectory, 0755, true)) throw new RuntimeException('Could not prepare the evidence upload directory.');
        $evidenceFilename = bin2hex(random_bytes(16)) . '.' . $evidenceExtensions[$evidenceMime];
        $storedEvidenceFile = $evidenceDirectory . '/' . $evidenceFilename;
        if (!move_uploaded_file($evidence['tmp_name'], $storedEvidenceFile)) throw new RuntimeException('Could not store the photo evidence. Please try again.');
        $evidencePath = 'uploads/purok-grades/' . $evidenceFilename;
        $evidenceUpdate = $conn->prepare('UPDATE purok_grades SET photo_path=? WHERE grade_id=?');
        $evidenceUpdate->bind_param('si', $evidencePath, $gradeId); $evidenceUpdate->execute();

        $remarks = 'Purok grade ' . $gradeLabel . ' for ' . $area;
        $pointInsert = $conn->prepare('INSERT INTO point_transactions (user_id,purok_grade_id,points_delta,remarks) VALUES (?,?,?,?)');
        $observationInsert = $conn->prepare("INSERT INTO segregation_observations (collector_id,resident_id,area_purok,location_details,proper_bins,total_bins,notes,photo_path,status) VALUES (?,?,?,?,?,?,?,?,'approved')");
        $notificationInsert = $conn->prepare('INSERT INTO resident_notifications (user_id,collector_id,area_purok,purok_grade_id,notification_type,title,message,event_key) VALUES (?,?,?,?,?,?,?,?)');
        $notificationType = 'purok_grade';
        $notificationTitle = 'Your purok has been graded';
        $notificationMessage = 'Your purok ' . $area . ' received grade ' . $gradeLabel . ' (' . $properBins . '/' . $totalBins . ' bins sorted). You earned ' . $points . ' points.';
        $eventKey = hash('sha256', 'purok-grade:' . $gradeId);
        foreach ($gradeResidents as $gradeResident) {
            $residentId = (int)$gradeResident['ID'];
            $pointInsert->bind_param('iiis', $residentId, $gradeId, $points, $remarks); $pointInsert->execute();
            $observationInsert->bind_param('iissiiss', $uid, $residentId, $area, $area, $properBins, $totalBins, $notes, $evidencePath);
            $observationInsert->execute();
            $notificationInsert->bind_param('iisissss', $residentId, $uid, $area, $gradeId, $notificationType, $notificationTitle, $notificationMessage, $eventKey);
            $notificationInsert->execute();
        }
        $conn->commit(); $transactionStarted = false;
        $storedEvidenceFile = null;
        $redirect($gradeLabel . ' recorded for ' . $area . ' (' . $properBins . '/' . $totalBins . ' bins sorted). ' . $residentCount . ' residents each received ' . $points . ' points. Approve the route in My Schedule when finished.');
    }

    if ($action === 'approve_schedule' && $role === 'collector') {
        $scheduleId = (int)($_POST['schedule_id'] ?? 0);
        if ($scheduleId < 1) $redirect('Choose a valid collection route.');
        $conn->begin_transaction(); $transactionStarted = true;
        $scheduleStmt = $conn->prepare('SELECT area_purok,status FROM collection_schedules WHERE schedule_id=? AND collector_id=? FOR UPDATE');
        $scheduleStmt->bind_param('ii', $scheduleId, $uid); $scheduleStmt->execute();
        $schedule = $scheduleStmt->get_result()->fetch_assoc();
        if (!$schedule || $schedule['status'] !== 'in_progress') throw new RuntimeException('This route is not ready for approval.');
        $area = trim((string)$schedule['area_purok']);
        $gradeStmt = $conn->prepare('SELECT grade_id FROM purok_grades WHERE schedule_id=? AND collector_id=? LIMIT 1 FOR UPDATE');
        $gradeStmt->bind_param('ii', $scheduleId, $uid); $gradeStmt->execute();
        if (!$gradeStmt->get_result()->fetch_assoc()) throw new RuntimeException('Scan the purok QR and record its grade in Observations before approving this route.');

        $residentsStmt = $conn->prepare("SELECT ID FROM users WHERE LOWER(role)='resident' AND LOWER(status)='active' AND LOWER(TRIM(address))=LOWER(TRIM(?)) ORDER BY ID FOR UPDATE");
        $residentsStmt->bind_param('s', $area); $residentsStmt->execute();
        $recipients = $residentsStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $complete = $conn->prepare("UPDATE collection_schedules SET status='completed' WHERE schedule_id=? AND collector_id=? AND status='in_progress'");
        $complete->bind_param('ii', $scheduleId, $uid); $complete->execute();
        if ($complete->affected_rows !== 1) throw new RuntimeException('The collection could not be approved. Reload and try again.');

        if ($recipients) {
            $gradeId = null;
            $notificationType = 'schedule_update';
            $notificationTitle = 'Collection completed';
            $notificationMessage = 'Collection for ' . $area . ' has been completed.';
            $eventKey = hash('sha256', 'schedule-completed:' . $scheduleId);
            $notificationInsert = $conn->prepare('INSERT INTO resident_notifications (user_id,collector_id,area_purok,purok_grade_id,notification_type,title,message,event_key) VALUES (?,?,?,?,?,?,?,?)');
            foreach ($recipients as $recipient) {
                $residentId = (int)$recipient['ID'];
                $notificationInsert->bind_param('iisissss', $residentId, $uid, $area, $gradeId, $notificationType, $notificationTitle, $notificationMessage, $eventKey);
                $notificationInsert->execute();
            }
        }
        $conn->commit(); $transactionStarted = false;
        $redirect('Collection approved and completed for ' . $area . '. ' . count($recipients) . ' residents notified.');
    }
    if ($action === 'send_resident_notification' && $role === 'collector') {
        $area = trim((string)($_POST['area_purok'] ?? ''));
        $type = (string)($_POST['notification_type'] ?? '');
        $message = trim((string)($_POST['message'] ?? ''));
        $reportId = (int)($_POST['report_id'] ?? 0);
        $requestToken = (string)($_POST['request_token'] ?? '');
        $typeMap = [
            'collection_arrival' => 'Collection arrival',
            'schedule_update' => 'Collection schedule update',
            'report_update' => 'Waste report update',
        ];
        if ($area === '' || !isset($typeMap[$type]) || $message === '' || strlen($message) > 1000 ||
            ($type === 'report_update' && $reportId < 1) || ($reportId > 0 && $type !== 'report_update') ||
            !preg_match('/^[a-f0-9]{64}$/', $requestToken)) {
            $redirect('Choose a valid message type and purok, and enter a message of up to 1000 characters.');
        }

        $eventKey = hash('sha256', 'collector-notification:' . $requestToken);
        $conn->begin_transaction();
        $transactionStarted = true;
        $assigned = $conn->prepare("SELECT schedule_id FROM collection_schedules WHERE collector_id=? AND LOWER(TRIM(area_purok))=LOWER(TRIM(?)) AND status<>'cancelled' LIMIT 1 FOR UPDATE");
        $assigned->bind_param('is', $uid, $area); $assigned->execute();
        if (!$assigned->get_result()->fetch_assoc()) throw new RuntimeException('You can only notify residents in a purok assigned to your collection schedule.');

        $duplicate = $conn->prepare('SELECT notification_id FROM resident_notifications WHERE event_key=? LIMIT 1 FOR UPDATE');
        $duplicate->bind_param('s', $eventKey); $duplicate->execute();
        if ($duplicate->get_result()->fetch_assoc()) {
            $conn->rollback(); $transactionStarted = false;
            $redirect('This notification was already sent.');
        }

        if ($reportId > 0) {
            $recipientStmt = $conn->prepare("SELECT u.ID FROM waste_reports wr JOIN users u ON u.ID=wr.user_id WHERE wr.report_id=? AND LOWER(u.role)='resident' AND LOWER(u.status)='active' AND LOWER(TRIM(u.address))=LOWER(TRIM(?)) FOR UPDATE");
            $recipientStmt->bind_param('is', $reportId, $area); $recipientStmt->execute();
            $notificationRecipients = $recipientStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        } else {
            $recipientStmt = $conn->prepare("SELECT ID FROM users WHERE LOWER(role)='resident' AND LOWER(status)='active' AND LOWER(TRIM(address))=LOWER(TRIM(?)) ORDER BY ID FOR UPDATE");
            $recipientStmt->bind_param('s', $area); $recipientStmt->execute();
            $notificationRecipients = $recipientStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }
        if (!$notificationRecipients) throw new RuntimeException($reportId > 0 ? 'That report was not found in the selected purok.' : 'No active residents were found in the selected purok.');

        $title = $typeMap[$type];
        $gradeId = null;
        $notificationReportId = $reportId > 0 ? $reportId : null;
        $notificationInsert = $conn->prepare('INSERT INTO resident_notifications (user_id,collector_id,area_purok,report_id,purok_grade_id,notification_type,title,message,event_key) VALUES (?,?,?,?,?,?,?,?,?)');
        foreach ($notificationRecipients as $recipient) {
            $recipientId = (int)$recipient['ID'];
            $notificationInsert->bind_param('iisiissss', $recipientId, $uid, $area, $notificationReportId, $gradeId, $type, $title, $message, $eventKey);
            $notificationInsert->execute();
        }
        $conn->commit();
        $transactionStarted = false;
        $redirect('Notification sent to ' . count($notificationRecipients) . (count($notificationRecipients) === 1 ? ' resident.' : ' residents.') . ' in ' . $area . '.');
    }

    if ($action === 'mark_notification_read' && $role === 'resident') {
        $notificationId = (int)($_POST['notification_id'] ?? 0);
        if ($notificationId < 1) $redirect('Notification not found.');
        $stmt = $conn->prepare('UPDATE resident_notifications SET read_at=COALESCE(read_at,CURRENT_TIMESTAMP) WHERE notification_id=? AND user_id=?');
        $stmt->bind_param('ii', $notificationId, $uid); $stmt->execute();
        $redirect('Notification marked as read.');
    }

    if ($action === 'observation_status' && in_array($role, ['official','admin'], true)) {
        $observationId = (int)($_POST['observation_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $points = max(0, min(1000, (int)($_POST['points'] ?? 0)));
        if (!in_array($status, ['approved','rejected'], true)) $redirect('Invalid observation status.');
            $conn->begin_transaction();
            $transactionStarted = true;
            $stmt = $conn->prepare('SELECT resident_id,area_purok,proper_bins,total_bins,status FROM segregation_observations WHERE observation_id=? FOR UPDATE');
            $stmt->bind_param('i',$observationId);$stmt->execute();$observation=$stmt->get_result()->fetch_assoc();
        if (!$observation || $observation['status'] !== 'pending') throw new RuntimeException('This observation has already been reviewed.');
            $upd=$conn->prepare('UPDATE segregation_observations SET status=? WHERE observation_id=?');$upd->bind_param('si',$status,$observationId);$upd->execute();
        if ($status==='approved' && $points>0) {
            $remarks='Verified segregation observation, '.$observation['area_purok'].' ('.$observation['proper_bins'].'/'.$observation['total_bins'].' bins)';
            $tx=$conn->prepare('INSERT INTO point_transactions (user_id,points_delta,remarks) VALUES (?,?,?)');
            $tx->bind_param('iis',$observation['resident_id'],$points,$remarks);$tx->execute();
            $notificationType = 'points_awarded';
            $notificationTitle = 'Segregation points awarded';
            $notificationMessage = 'Your segregation observation for ' . $observation['area_purok'] . ' was approved. You earned ' . $points . ' points.';
            $eventKey = hash('sha256', 'observation-points:' . $observationId);
            $notification = $conn->prepare('INSERT INTO resident_notifications (user_id,area_purok,notification_type,title,message,event_key) VALUES (?,?,?,?,?,?)');
            $notification->bind_param('isssss', $observation['resident_id'], $observation['area_purok'], $notificationType, $notificationTitle, $notificationMessage, $eventKey);
            $notification->execute();
        }
        $conn->commit();
        $transactionStarted = false;
        $redirect('Segregation observation reviewed.');
    }

    if ($action === 'claim_reward' && $role === 'resident') {
        $rewardId = (int)($_POST['reward_id'] ?? 0);
        $conn->begin_transaction();
        $transactionStarted = true;
        $userLock = $conn->prepare('SELECT ID FROM users WHERE ID=? FOR UPDATE');
        $userLock->bind_param('i', $uid); $userLock->execute();
        $lockedUser = $userLock->get_result()->fetch_assoc();
        $userLock->close();
        if (!$lockedUser) 
            throw new RuntimeException('Resident account not found.');
            $rewardStmt = $conn->prepare('SELECT reward_name, points_required, stock_qty FROM rewards WHERE reward_id=? AND is_active=1 FOR UPDATE');
            $rewardStmt->bind_param('i', $rewardId); $rewardStmt->execute();
            $reward = $rewardStmt->get_result()->fetch_assoc();

        if (!$reward || (int)$reward['stock_qty'] < 1) throw new RuntimeException('This reward is unavailable.');
            $balStmt = $conn->prepare('SELECT COALESCE(SUM(points_delta),0) AS balance FROM point_transactions WHERE user_id=?');
            $balStmt->bind_param('i', $uid); $balStmt->execute();
            $balance = (int)$balStmt->get_result()->fetch_assoc()['balance'];
            $cost = (int)$reward['points_required'];
        if ($balance < $cost) throw new RuntimeException('You do not have enough points for this reward.');
            $tx = $conn->prepare('INSERT INTO point_transactions (user_id, points_delta, remarks) VALUES (?, ?, ?)');
            $delta = -$cost; $remarks = 'Reward claim: ' . $reward['reward_name'];
            $tx->bind_param('iis', $uid, $delta, $remarks); $tx->execute();
            $claim = $conn->prepare("INSERT INTO reward_claims (user_id, reward_id, points_spent, status) VALUES (?, ?, ?, 'pending')");
            $claim->bind_param('iii', $uid, $rewardId, $cost); $claim->execute();
            $stock = $conn->prepare('UPDATE rewards SET stock_qty=stock_qty-1 WHERE reward_id=? AND stock_qty>0');
            $stock->bind_param('i', $rewardId); $stock->execute();
        if ($stock->affected_rows !== 1) throw new RuntimeException('This reward is out of stock.');
        $conn->commit();
        $transactionStarted = false;
        $redirect('Reward requested. Points are reserved while staff reviews your claim.');
    }

    if ($action === 'report_status' && in_array($role, ['official', 'admin'], true)) {
        $reportId = (int)($_POST['report_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        $points = filter_var($_POST['points'] ?? 0, FILTER_VALIDATE_INT);
        if ($points === false || $points < 0 || $points > 1000) $redirect('Enter a point award between 0 and 1000.');
        if (!in_array($status, ['verified', 'resolved', 'rejected'], true)) $redirect('Invalid report status.');
        $conn->begin_transaction();
        $transactionStarted = true;
        $stmt = $conn->prepare('SELECT wr.user_id, wr.status, u.address FROM waste_reports wr JOIN users u ON u.ID=wr.user_id WHERE wr.report_id=? FOR UPDATE');
        $stmt->bind_param('i', $reportId); $stmt->execute(); $report = $stmt->get_result()->fetch_assoc();
        if (!$report) throw new RuntimeException('Report not found.');
        $resolvedAt = $status === 'resolved' ? date('Y-m-d H:i:s') : null;
        $upd = $conn->prepare('UPDATE waste_reports SET status=?, resolved_at=? WHERE report_id=?');
        $upd->bind_param('ssi', $status, $resolvedAt, $reportId); $upd->execute();
        if ($status === 'resolved' && $points > 0) {
            $existing = $conn->prepare('SELECT tx_id FROM point_transactions WHERE report_id=? LIMIT 1 FOR UPDATE');
            $existing->bind_param('i', $reportId); $existing->execute();
            if (!$existing->get_result()->fetch_assoc()) {
                $remarks = 'Points awarded for resolved waste report';
                $tx = $conn->prepare('INSERT INTO point_transactions (user_id,report_id,points_delta,remarks) VALUES (?,?,?,?)');
                $tx->bind_param('iiis', $report['user_id'], $reportId, $points, $remarks); $tx->execute();
                $notificationType = 'points_awarded';
                $notificationTitle = 'Waste report resolved and points awarded';
                $notificationMessage = 'Your waste report has been resolved. You earned ' . $points . ' points.';
                $reportArea = trim((string)($report['address'] ?? ''));
                $eventKey = hash('sha256', 'report-points:' . $reportId);
                $notification = $conn->prepare('INSERT INTO resident_notifications (user_id,area_purok,report_id,notification_type,title,message,event_key) VALUES (?,?,?,?,?,?,?)');
                $notification->bind_param('isissss', $report['user_id'], $reportArea, $reportId, $notificationType, $notificationTitle, $notificationMessage, $eventKey);
                $notification->execute();
            }
        }
        $conn->commit();
        $transactionStarted = false;
        $redirect($status === 'resolved' && $points > 0 ? 'Report updated. Points were awarded if this report had not been rewarded before.' : 'Report updated.');
    }

    if ($action === 'claim_status' && in_array($role, ['official', 'admin'], true)) {
        $claimId = (int)($_POST['claim_id'] ?? 0);
        $status = (string)($_POST['status'] ?? '');
        if (!in_array($status, ['claimed', 'cancelled'], true)) $redirect('Invalid redemption status.');
        $conn->begin_transaction();
        $transactionStarted = true;
        $stmt = $conn->prepare('SELECT user_id, reward_id, points_spent, status FROM reward_claims WHERE claim_id=? FOR UPDATE');
        $stmt->bind_param('i', $claimId); $stmt->execute(); $claim = $stmt->get_result()->fetch_assoc();
        if (!$claim || $claim['status'] !== 'pending') throw new RuntimeException('This redemption has already been processed.');
        $upd = $conn->prepare('UPDATE reward_claims SET status=? WHERE claim_id=?');
        $upd->bind_param('si', $status, $claimId); $upd->execute();
        if ($status === 'cancelled') {
            $refund = $conn->prepare('INSERT INTO point_transactions (user_id, points_delta, remarks) VALUES (?, ?, ?)');
            $points = (int)$claim['points_spent']; $remarks = 'Refund for cancelled reward claim';
            $refund->bind_param('iis', $claim['user_id'], $points, $remarks); $refund->execute();
            $stock = $conn->prepare('UPDATE rewards SET stock_qty=stock_qty+1 WHERE reward_id=?');
            $stock->bind_param('i', $claim['reward_id']); $stock->execute();
        }
        $conn->commit();
        $transactionStarted = false;
        $redirect('Redemption updated.');
    }

    if ($action === 'create_schedule' && in_array($role, ['official', 'admin'], true)) {
        $zoneLabel = trim((string)($_POST['zone_label'] ?? ''));
        $area = trim((string)($_POST['area_purok'] ?? ''));
        $startDateRaw = trim((string)($_POST['schedule_date'] ?? ''));
        $endDateRaw = trim((string)($_POST['end_date'] ?? ''));
        if ($endDateRaw === '') {
            $endDateRaw = $startDateRaw;
        }
        $waste = trim((string)($_POST['waste_type'] ?? ''));
        $collector = (int)($_POST['collector_id'] ?? 0) ?: null;
        $start = (string)($_POST['start_time'] ?? '') ?: null;
        $end = (string)($_POST['end_time'] ?? '') ?: null;

        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $startDateRaw);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d', $endDateRaw);
        $validDates = $startDate && $endDate
            && $startDate->format('Y-m-d') === $startDateRaw
            && $endDate->format('Y-m-d') === $endDateRaw;

        if ($waste === '' || !$validDates) {
            $redirect('Select a zone, valid dates, and waste type.');
        }
        if ($endDate < $startDate) {
            $redirect('End date must be on or after the start date.');
        }
        $dayCount = (int)$startDate->diff($endDate)->days + 1;
        if ($dayCount > 60) {
            $redirect('Schedule range cannot exceed 60 days at once.');
        }
        if ($start !== null && $end !== null && $end <= $start) {
            $redirect('End time must be after start time.');
        }

        $targetAreas = [];
        if ($zoneLabel !== '') {
            $zonePuroks = dashboard_zone_puroks();
            $targetAreas = $zonePuroks[$zoneLabel] ?? [];
            if (!$targetAreas) {
                $redirect('Choose a valid zone with assigned puroks.');
            }
        } elseif ($area !== '') {
            $targetAreas = [$area];
        } else {
            $redirect('Choose a zone to schedule.');
        }

        if ($collector !== null) {
            $checkCollector = $conn->prepare("SELECT ID FROM users WHERE ID=? AND LOWER(role)='collector' AND LOWER(status)='active'");
            $checkCollector->bind_param('i', $collector);
            $checkCollector->execute();
            if (!$checkCollector->get_result()->fetch_assoc()) {
                $redirect('Choose an active collector account.');
            }
        }

        $conn->begin_transaction();
        $transactionStarted = true;
        $dupCheck = $conn->prepare("SELECT schedule_id FROM collection_schedules WHERE LOWER(TRIM(area_purok))=LOWER(TRIM(?)) AND schedule_date=? AND LOWER(TRIM(waste_type))=LOWER(TRIM(?)) AND status<>'cancelled' LIMIT 1");
        $stmt = $conn->prepare("INSERT INTO collection_schedules (collector_id, area_purok, schedule_date, start_time, end_time, waste_type) VALUES (?, ?, ?, ?, ?, ?)");

        $createdCount = 0;
        $skippedCount = 0;
        for ($dayOffset = 0; $dayOffset < $dayCount; $dayOffset++) {
            $dateStr = $startDate->modify('+' . $dayOffset . ' days')->format('Y-m-d');
            foreach ($targetAreas as $purokArea) {
                $dupCheck->bind_param('sss', $purokArea, $dateStr, $waste);
                $dupCheck->execute();
                if ($dupCheck->get_result()->fetch_assoc()) {
                    $skippedCount++;
                    continue;
                }
                $stmt->bind_param('isssss', $collector, $purokArea, $dateStr, $start, $end, $waste);
                $stmt->execute();
                $createdCount++;
            }
        }
        $conn->commit();
        $transactionStarted = false;

        $scopeLabel = $zoneLabel !== '' ? $zoneLabel . ' (' . count($targetAreas) . ' puroks)' : $area;
        if ($createdCount === 0) {
            $redirect("No new schedules created; all {$skippedCount} matching slots already exist for {$scopeLabel}.");
        }
        $skipNote = $skippedCount > 0 ? " ({$skippedCount} duplicate slots skipped)" : '';
        $redirect("Created {$createdCount} collection schedule" . ($createdCount === 1 ? '' : 's') . " for {$scopeLabel}{$skipNote}.");
    }

    if ($action === 'create_reward' && $role === 'admin') {
        $name = trim((string)($_POST['reward_name'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $cost = (int)($_POST['points_required'] ?? 0);
        $stock = (int)($_POST['stock_qty'] ?? 0);
        if ($name === '' || $cost < 1 || $stock < 0) $redirect('Enter a reward name, positive point cost, and nonnegative stock.');
        $stmt = $conn->prepare('INSERT INTO rewards (reward_name, description, points_required, stock_qty) VALUES (?, ?, ?, ?)');
        $stmt->bind_param('ssii', $name, $description, $cost, $stock); $stmt->execute();
        $redirect('Reward added to the catalog.');
    }

    if ($action === 'toggle_reward' && $role === 'admin') {
        $rewardId = (int)($_POST['reward_id'] ?? 0);
        $stmt = $conn->prepare('UPDATE rewards SET is_active=IF(is_active=1,0,1) WHERE reward_id=?');
        $stmt->bind_param('i', $rewardId); $stmt->execute();
        $redirect($stmt->affected_rows ? 'Reward availability updated.' : 'Reward was not found.');
    }

    if ($action === 'complete_schedule' && $role === 'collector') $redirect('Scan and grade the assigned purok in Observations, then approve the route in My Schedule.');

    if ($action === 'update_profile') {
        $phone = trim((string)($_POST['phone'] ?? ''));
        $stmt = $conn->prepare('UPDATE users SET phone=? WHERE ID=?');
        $stmt->bind_param('si', $phone, $uid); $stmt->execute();
        $redirect('Profile saved.');
    }

    if ($action === 'change_password') {
        $password = (string)($_POST['password'] ?? ''); $confirm = (string)($_POST['confirm'] ?? '');
        if (strlen($password) < 8 || $password !== $confirm) $redirect('Passwords must match and contain at least 8 characters.');
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('UPDATE users SET password=? WHERE ID=?');
        $stmt->bind_param('si', $hash, $uid); $stmt->execute();
        $redirect('Password updated.');
    }

    $redirect('This action is not available for your account.');
} catch (Throwable $exception) {
    if ($transactionStarted) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackException) {
            error_log('EcoCare dashboard transaction rollback failed: ' . $rollbackException->getMessage());
        }
    }
    if ($storedEvidenceFile !== null && is_file($storedEvidenceFile)) {
        @unlink($storedEvidenceFile);
    }
    if ($exception instanceof mysqli_sql_exception && $exception->getCode() === 1062) {
        $redirect('This action was already submitted. Reload the page and try again.');
    }
    error_log('EcoCare dashboard action failed: ' . $exception->getMessage());
    $redirect($exception instanceof RuntimeException ? $exception->getMessage() : 'The action could not be completed. Please try again.');
}
