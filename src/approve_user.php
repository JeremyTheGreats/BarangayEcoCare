<?php
session_start();
if (empty($_SESSION['User_id']) || strtolower((string)($_SESSION['User_role'] ?? '')) !== 'admin') {
    header('Location: login.php'); exit;
}
require_once __DIR__ . '/../config/dashboard.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), (string)($_POST['csrf_token'] ?? ''))) {
    http_response_code(400); exit('Invalid form submission. Reload the page and try again.');
}
$id = (int)($_POST['id'] ?? 0);
$action = strtolower((string)($_POST['action'] ?? ''));
if ($action === 'create_staff') {
    $fname = trim((string)($_POST['fname'] ?? ''));
    $lname = trim((string)($_POST['lname'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $address = trim((string)($_POST['address'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');
    $roleMap = ['collector' => 'Collector', 'official' => 'Official'];
    $roleKey = strtolower(trim((string)($_POST['role'] ?? '')));

    if ($fname === '' || strlen($fname) > 100 || $lname === '' || strlen($lname) > 50 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100 ||
        strlen($phone) > 20 || strlen($address) > 100 || !isset($roleMap[$roleKey]) ||
        strlen($password) < 8 || $password !== $confirm) {
        $_SESSION['dashboard_notice'] = 'Enter valid staff details and matching passwords of at least 8 characters.';
        header('Location: admin-dashboard.php#v2'); exit;
    }

    $check = $conn->prepare('SELECT ID FROM users WHERE email=? LIMIT 1');
    $check->bind_param('s', $email); $check->execute();
    if ($check->get_result()->fetch_assoc()) {
        $_SESSION['dashboard_notice'] = 'An account with that email already exists.';
        header('Location: admin-dashboard.php#v2'); exit;
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $role = $roleMap[$roleKey];
    $status = 'active';
    $provider = 'local';
    try {
        $insert = $conn->prepare('INSERT INTO users (fname,lname,email,phone,address,password,role,status,provider) VALUES (?,?,?,?,?,?,?,?,?)');
        $insert->bind_param('sssssssss', $fname, $lname, $email, $phone, $address, $hash, $role, $status, $provider);
        $insert->execute();
        $_SESSION['dashboard_notice'] = $role . ' account created and activated.';
    } catch (mysqli_sql_exception $exception) {
        if ($exception->getCode() === 1062) {
            $_SESSION['dashboard_notice'] = 'An account with that email already exists.';
        } else {
            error_log('EcoCare staff account creation failed: ' . $exception->getMessage());
            $_SESSION['dashboard_notice'] = 'Could not create the staff account. Please try again.';
        }
    }
    header('Location: admin-dashboard.php#v2'); exit;
}
if ($id < 1 || !in_array($action, ['approve','reject','toggle','set_role'], true)) {
    $_SESSION['dashboard_notice'] = 'Invalid account action.';
    header('Location: admin-dashboard.php#v2'); exit;
}
$stmt = $conn->prepare('SELECT role,status FROM users WHERE ID=?');
$stmt->bind_param('i', $id); $stmt->execute(); $target = $stmt->get_result()->fetch_assoc();
if (!$target || strtolower($target['role']) === 'admin') {
    $_SESSION['dashboard_notice'] = $target ? 'Administrator accounts cannot be changed here.' : 'Account not found.';
    header('Location: admin-dashboard.php#v2'); exit;
}
if ($action === 'set_role') {
    $role = (string)($_POST['role'] ?? '');
    $roleMap = ['resident'=>'Resident', 'collector'=>'Collector', 'official'=>'Official'];
    if (!isset($roleMap[strtolower($role)])) {
        $_SESSION['dashboard_notice'] = 'Choose a valid non-admin role.';
        header('Location: admin-dashboard.php#v2'); exit;
    }
    $role = $roleMap[strtolower($role)];
    if (strtolower($target['role']) === strtolower($role)) {
        $_SESSION['dashboard_notice'] = 'The account already has that role.';
        header('Location: admin-dashboard.php#v2'); exit;
    }
    $update = $conn->prepare("UPDATE users SET role=?, status='pending' WHERE ID=?");
    $update->bind_param('si', $role, $id); $update->execute();
    $_SESSION['dashboard_notice'] = 'Account role updated.';
    header('Location: admin-dashboard.php#v2'); exit;
}
$status = match ($action) {
    'approve' => 'active',
    'reject' => 'inactive',
    'toggle' => strtolower($target['status']) === 'active' ? 'inactive' : 'active',
};
$update = $conn->prepare('UPDATE users SET status=? WHERE ID=?');
$update->bind_param('si', $status, $id); $update->execute();
$_SESSION['dashboard_notice'] = 'Account status updated.';
header('Location: admin-dashboard.php#v2'); exit;
