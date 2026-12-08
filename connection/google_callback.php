<?php
session_start();
require_once '../config/db.php';
require_once '../config/oauth.php';

// 1. Validate state & authorization code
if (!isset($_GET['code']) || !isset($_GET['state']) || $_GET['state'] !== ($_SESSION['oauth_state'] ?? '')) {
    header('Location: ../src/login.php?oauth_error=1');
    exit;
}
unset($_SESSION['oauth_state']);

// 2. Exchange authorization code for an access token
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => http_build_query([
        'code' => $_GET['code'],
        'client_id' => GOOGLE_CLIENT_ID,
        'client_secret' => GOOGLE_CLIENT_SECRET,
        'redirect_uri' => GOOGLE_REDIRECT_URI,
        'grant_type' => 'authorization_code',
    ]),
]);
$tokenBody = curl_exec($ch);
$tokenStatus = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
$tokenResponse = is_string($tokenBody) ? json_decode($tokenBody, true) : null;

if ($tokenStatus < 200 || $tokenStatus >= 300 || empty($tokenResponse['access_token'])) {
    header('Location: ../src/login.php?oauth_error=1');
    exit;
}

// 3. Fetch user's Google profile info
$ch = curl_init('https://www.googleapis.com/oauth2/v2/userinfo');
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_HTTPHEADER => ['Authorization: Bearer ' . $tokenResponse['access_token']],
]);
$profileBody = curl_exec($ch);
$profileStatus = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);
$googleUser = is_string($profileBody) ? json_decode($profileBody, true) : null;

$email = $googleUser['email'] ?? '';
$fname = $googleUser['given_name'] ?? 'Resident';
$lname = $googleUser['family_name'] ?? '';
$providerId = $googleUser['id'] ?? '';

if (empty($email) || empty($googleUser['verified_email']) || empty($providerId) || $profileStatus < 200 || $profileStatus >= 300) {
    header('Location: ../src/login.php?oauth_error=1');
    exit;
}

// 4. Check if user already exists in database
$stmt = mysqli_prepare($conn, "SELECT ID, fname, lname, role, status FROM users WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($user = mysqli_fetch_assoc($result)) {
    // Link Google provider_id to existing account
    $upd = mysqli_prepare($conn, "UPDATE users SET provider = 'google', provider_id = ? WHERE ID = ?");
    mysqli_stmt_bind_param($upd, "si", $providerId, $user['ID']);
    mysqli_stmt_execute($upd);
    mysqli_stmt_close($upd);

    if (strtolower($user['status']) === 'active') {
        session_regenerate_id(true);
        $_SESSION['User_fname'] = $user['fname'];
        $_SESSION['User_lname'] = $user['lname'];
        $_SESSION['User_role'] = $user['role'];
        $_SESSION['User_id'] = $user['ID'];

        $role = strtolower($user['role']);
        if ($role === 'admin')
            header("Location: ../src/admin-dashboard.php");
        elseif ($role === 'official')
            header("Location: ../src/official-dashboard.php");
        elseif ($role === 'collector')
            header("Location: ../src/collector-dashboard.php");
        else
            header("Location: ../src/resident-dashboard.php");
        exit();
    } else {
        echo "<script>alert('Your account is still pending Admin approval.'); window.location.href='../src/login.php';</script>";
        exit();
    }
} else {
    // 5. New Google user: register as Resident with 'pending' status
    $role = 'Resident';
    $status = 'pending';
    $provider = 'google';

    $ins = mysqli_prepare($conn, "INSERT INTO users (fname, lname, email, role, status, provider, provider_id) VALUES (?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($ins, "sssssss", $fname, $lname, $email, $role, $status, $provider, $providerId);
    mysqli_stmt_execute($ins);
    mysqli_stmt_close($ins);

    echo "<script>alert('Google account registered! Please wait for Admin approval before logging in.'); window.location.href='../src/login.php';</script>";
    exit();
}
?>
