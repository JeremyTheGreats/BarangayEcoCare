<?php
session_start();
require_once __DIR__ . '/../config/db.php';
$purokRows = $conn->query('SELECT barangay_name FROM barangays ORDER BY barangay_id ASC')->fetch_all(MYSQLI_ASSOC);
$puroks = array_column($purokRows, 'barangay_name');
if (!$puroks) {
    $puroks = array_map(static fn($number) => 'Purok ' . $number, range(1, 7));
}
if (empty($_SESSION['signup_csrf_token'])) {
    $_SESSION['signup_csrf_token'] = bin2hex(random_bytes(32));
}
$message = '';
$success = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fname = trim((string) ($_POST['first'] ?? ''));
    $lname = trim((string) ($_POST['last'] ?? ''));
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $phone = trim((string) ($_POST['mobile'] ?? ''));
    $address = trim((string) ($_POST['address'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');
    if (!hash_equals($_SESSION['signup_csrf_token'], (string) ($_POST['csrf_token'] ?? ''))) {
        $message = 'Your session expired. Reload the page and try again.';
    } elseif ($fname === '' || $lname === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $phone === '' || !in_array($address, $puroks, true) || strlen($password) < 8 || $password !== $confirm) {
        $message = 'Complete all fields. Passwords must match and contain at least 8 characters.';
    } else {
        $check = $conn->prepare('SELECT ID FROM users WHERE email=? LIMIT 1');
        $check->bind_param('s', $email);
        $check->execute();
        if ($check->get_result()->fetch_assoc()) {
            $message = 'That email is already registered.';
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = 'Resident';
            $status = 'pending';
            $stmt = $conn->prepare('INSERT INTO users (fname,lname,email,phone,address,password,role,status) VALUES (?,?,?,?,?,?,?,?)');
            $stmt->bind_param('ssssssss', $fname, $lname, $email, $phone, $address, $hash, $role, $status);
            $stmt->execute();
            $message = 'Registration successful. Your account is pending admin approval.';
            $success = true;
            $_SESSION['signup_csrf_token'] = bin2hex(random_bytes(32));
        }
    }
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Sign up · BarangayEcoCare</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/7.3.1/css/all.css"
        integrity="sha512-x9WwyMYBnlXMNQ6kQ/Lyzu1NqIhLQKL5Oq6xByfXuRj7s9CskyCbLv/1IjqzJmXwFXWr0ov6jBV7Qbc0hh9nHg=="
        crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="../style/global.css">
    <link rel="stylesheet" href="../style/auth.css">
</head>

<body>
    <div class="auth">
        <section class="auth-brand" data-aos="fade-right">
            <a href="../index.php" class="logo">EcoCare<b>Barangay</b></a>
            <span class="tag">CLEAN BARANGAY · GREEN FUTURE</span>
            <h1>Together for a cleaner, greener, healthier barangay</h1>
            <p class="lead">Segregate waste properly, report concerns, and earn rewards while your barangay keeps track
                of the progress.</p>
            <ul class="perks">
                <li><i class="fa-solid fa-trash"></i>Report waste concerns</li>
                <li><i class="fa-solid fa-seedling"></i>Segregate properly</li>
                <li><i class="fa-solid fa-seedling"></i>Earn rewards</li>
                <li><i class="fa-solid fa-chart-simple"></i>Monitor progress</li>
            </ul>
            <p class="quote">Small actions make a big impact.</p>
            <div class="hills"></div>
        </section>

        <section class="auth-panel">
            <form class="auth-card" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['signup_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <h2>Create your account</h2>
                <p class="sub">Join BarangayEcoCare as a resident.</p><?php if ($message): ?>
                    <p class="notice" role="status" style="color:<?= $success ? '#1b5e20' : '#c62828' ?>">
                        <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
                    </p><?php endif; ?>
                <div class="field-row"><label class="field"><span>First name</span><input name="first"
                            autocomplete="given-name" required></label><label class="field"><span>Last name</span><input
                            name="last" autocomplete="family-name" required></label></div><label
                    class="field"><span>Email</span><input type="email" name="email" autocomplete="email"
                        required></label><label class="field"><span>Mobile number</span><input type="tel" name="mobile"
                        required></label><label class="field"><span>Purok / address</span><select name="address"
                        required>
                        <option value="">Select Purok</option><?php foreach ($puroks as $purok): ?>
                            <option value="<?= htmlspecialchars($purok, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($purok, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
                    </select></label><label class="field"><span>Password (at least 8 characters)</span><input
                        type="password" name="password" minlength="8" required></label><label
                    class="field"><span>Confirm password</span><input type="password" name="confirm" minlength="8"
                        required></label><button class="btn btn-primary btn-block">Create Account</button>


                <div class="or-divider">
                    <span>OR</span>
                </div>

                <div class="social-row">
                    <a href="../connection/google_login.php" class="social-btn social-google">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <path fill="#4285F4"
                                d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.54-1.14 2.85-2.4 3.72v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.67z" />
                            <path fill="#34A853"
                                d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z" />
                            <path fill="#FBBC05"
                                d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z" />
                            <path fill="#EA4335"
                                d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z" />
                        </svg>
                        <span>Continue with Google</span>
                    </a>

                    <a href="../connection/facebook_login.php" class="social-btn social-facebook">
                        <svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true">
                            <path fill="#ffffff"
                                d="M24 12.073C24 5.405 18.627 0 12 0S0 5.405 0 12.073C0 18.1 4.388 23.094 10.125 24v-8.437H7.078v-3.49h3.047V9.41c0-3.025 1.792-4.697 4.533-4.697 1.312 0 2.686.236 2.686.236v2.97h-1.513c-1.491 0-1.956.93-1.956 1.886v2.267h3.328l-.532 3.49h-2.796V24C19.612 23.094 24 18.1 24 12.073z" />
                        </svg>
                        <span>Continue with Facebook</span>
                    </a>
                </div>

                <p class="switch" style="margin-top:24px">Already have an account? <a href="login.php" class="link">Log
                        in</a></p>
            </form>
        </section>
    </div>
</body>

</html>
