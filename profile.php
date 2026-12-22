<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$success = "";
$error = "";

function profileEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Fetch registered user details
$stmt = $pdo->prepare("
    SELECT user_id, name, email, password, created_at
    FROM users
    WHERE user_id = ?
");

$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit();
}

// Generate form token
if (empty($_SESSION['profile_token'])) {
    $_SESSION['profile_token'] = bin2hex(random_bytes(32));
}

// Change password
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST['token'] ?? '';
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!is_string($token) ||
        !hash_equals($_SESSION['profile_token'], $token)) {

        $error = "Invalid request. Refresh the page and try again.";

    } elseif (!is_string($current) ||
              !is_string($new) ||
              !is_string($confirm)) {

        $error = "Invalid password input.";

    } elseif ($current === "" || $new === "" || $confirm === "") {

        $error = "Please fill in all password fields.";

    } elseif (!password_verify($current, $user['password'])) {

        $error = "Current password is incorrect.";

    } elseif (strlen($new) < 8 || strlen($new) > 72 ||
              strpos($new, "\0") !== false) {

        $error = "New password must be between 8 and 72 bytes.";

    } elseif ($new !== $confirm) {

        $error = "New password and confirm password do not match.";

    } elseif ($current === $new) {

        $error = "New password must be different from the current password.";

    } else {

        $hashed_password = password_hash($new, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE users
            SET password = ?
            WHERE user_id = ? AND password = ?
        ");

        $stmt->execute([
            $hashed_password,
            $user_id,
            $user['password']
        ]);

        if ($stmt->rowCount() === 1) {

            $success = "Password updated successfully.";

            $_SESSION['profile_token'] = bin2hex(random_bytes(32));

            session_regenerate_id(true);

        } else {

            $error = "Password could not be updated. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>My Profile | RupeeLens</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #e5e8fa;
            color: #1e293b;
        }

        .layout {
            display: flex;
            min-height: 100vh;
        }

        /* Shared Sidebar */

        .sidebar {
            width: 240px;
            flex-shrink: 0;
            background: #143e3b;
            color: white;
            padding: 25px 17px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .sidebar-brand {
            padding: 0 10px 25px;
            border-bottom: 1px solid #416662;
            margin-bottom: 25px;
        }

        .sidebar-brand h2 {
            font-size: 28px;
            margin-bottom: 5px;
        }

        .sidebar-brand p {
            font-size: 13px;
            color: #d5e8e5;
        }

        .sidebar-nav {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .sidebar-nav a {
            color: white;
            text-decoration: none;
            padding: 14px 16px;
            border-radius: 8px;
            font-size: 16px;
            transition: background 0.2s;
        }

        .sidebar-nav a:hover {
            background: #285652;
        }

        .sidebar-nav a.active {
            background: #356761;
            font-weight: bold;
        }

        .logout-btn {
            width: 100%;
            margin-top: 20px;
            padding: 13px;
            border: 1px solid #658782;
            border-radius: 8px;
            background: transparent;
            color: white;
            font-size: 16px;
            cursor: pointer;
        }

        .logout-btn:hover {
            background: #285652;
        }

        /* Main Content */

        .main {
            flex: 1;
            min-width: 0;
            padding: 30px;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading h1 {
            font-size: 32px;
            color: #17233c;
            margin-bottom: 8px;
        }

        .heading p {
            color: #475569;
            font-size: 16px;
        }

        /* Profile Panels */

        .panel {
            background: white;
            padding: 25px;
            border-radius: 14px;
            margin-bottom: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .panel h2 {
            font-size: 22px;
            margin-bottom: 20px;
            color: #143e3b;
        }

        .avatar {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: linear-gradient(135deg, #14b8a6, #8b5cf6);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            font-weight: bold;
            margin-bottom: 20px;
        }

        .details {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .detail {
            padding: 15px;
            background: #f1f5f9;
            border-radius: 8px;
            overflow-wrap: anywhere;
        }

        .detail span {
            display: block;
            font-size: 14px;
            color: #64748b;
            margin-bottom: 7px;
        }

        .detail strong {
            font-size: 17px;
        }

        /* Password Form */

        .password-form {
            max-width: 500px;
        }

        .field {
            margin-bottom: 18px;
        }

        .field label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
        }

        .field input {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 15px;
        }

        .field input:focus {
            outline: 2px solid #356761;
        }

        .show-password {
            display: flex;
            align-items: center;
            gap: 8px;
            margin-bottom: 18px;
            font-size: 14px;
            cursor: pointer;
        }

        .update-btn {
            background: #143e3b;
            color: white;
            border: none;
            padding: 13px 24px;
            border-radius: 8px;
            font-size: 15px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .update-btn:hover {
            background: #356761;
        }

        /* Success and Error Messages */

        .message {
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Responsive Design */

        @media (max-width: 700px) {

            .layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                min-height: auto;
            }

            .sidebar-nav {
                flex-direction: row;
                flex-wrap: wrap;
            }

            .main {
                padding: 16px;
            }

            .details {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<div class="layout">

    <!-- Shared RupeeLens Sidebar -->

    <?php include "sidebar.php"; ?>

    <!-- Main Content -->

    <main class="main">

        <div class="heading">

            <h1>My Profile</h1>

            <p>View your account details and manage your password.</p>

        </div>

        <!-- Account Information -->

        <section class="panel">

            <h2>Account Information</h2>

            <div class="avatar">

                <?= profileEscape(strtoupper(substr($user['name'], 0, 1))) ?>

            </div>

            <div class="details">

                <div class="detail">

                    <span>Full Name</span>

                    <strong><?= profileEscape($user['name']) ?></strong>

                </div>

                <div class="detail">

                    <span>Registered Email</span>

                    <strong><?= profileEscape($user['email']) ?></strong>

                </div>

                <div class="detail">

                    <span>User ID</span>

                    <strong><?= profileEscape($user['user_id']) ?></strong>

                </div>

                <div class="detail">

                    <span>Account Created</span>

                    <strong>

                        <?= profileEscape(date('d M Y', strtotime($user['created_at']))) ?>

                    </strong>

                </div>

            </div>

        </section>

        <!-- Change Password -->

        <section class="panel">

            <h2>Change Password</h2>

            <?php if ($success !== ""): ?>

                <div class="message success">

                    <?= profileEscape($success) ?>

                </div>

            <?php endif; ?>

            <?php if ($error !== ""): ?>

                <div class="message error">

                    <?= profileEscape($error) ?>

                </div>

            <?php endif; ?>

            <form method="POST" class="password-form">

                <input type="hidden"
                       name="token"
                       value="<?= profileEscape($_SESSION['profile_token']) ?>">

                <div class="field">

                    <label for="current_password">
                        Current Password
                    </label>

                    <input type="password"
                           id="current_password"
                           name="current_password"
                           autocomplete="current-password"
                           required>

                </div>

                <div class="field">

                    <label for="new_password">
                        New Password
                    </label>

                    <input type="password"
                           id="new_password"
                           name="new_password"
                           autocomplete="new-password"
                           minlength="8"
                           required>

                </div>

                <div class="field">

                    <label for="confirm_password">
                        Confirm New Password
                    </label>

                    <input type="password"
                           id="confirm_password"
                           name="confirm_password"
                           autocomplete="new-password"
                           minlength="8"
                           required>

                </div>

                <label class="show-password">

                    <input type="checkbox" id="show_password">

                    Show passwords

                </label>

                <button type="submit" class="update-btn">

                    Update Password

                </button>

            </form>

        </section>

    </main>

</div>

<script>

    document.getElementById("show_password")
        .addEventListener("change", function () {

            const type = this.checked ? "text" : "password";

            document.getElementById("current_password").type = type;

            document.getElementById("new_password").type = type;

            document.getElementById("confirm_password").type = type;

        });

</script>

</body>

</html>