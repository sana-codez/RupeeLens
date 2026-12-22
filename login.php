<?php
session_start();
require_once "config/db.php";

$error = "";
$email = "";
$success = "";

if (isset($_GET["registered"]) && $_GET["registered"] === "1") {
    $success = "Account created successfully! Please login.";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $error = "Please enter your email and password.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT user_id, name, email, password
             FROM users WHERE email = ?"
        );

        $stmt->execute([$email]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["user_id"];
            $_SESSION["name"] = $user["name"];

            header("Location: dashboard.php");
            exit;

        } else {

            $error = "Invalid email or password.";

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

    <title>Login | RupeeLens</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Arial, sans-serif;
            background: #e5e8fa;
            color: #172c35;
            min-height: 100vh;
        }

        .auth-page {
            min-height: 100vh;
            display: grid;
            grid-template-columns: 1.1fr 1fr;
        }

        /* LEFT BRANDING SECTION */

        .brand-section {
            position: relative;
            overflow: hidden;
            background: linear-gradient(
                145deg,
                #102e2c,
                #143e3b,
                #245d57
            );
            color: white;
            padding: 55px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 100vh;
        }

        .brand-section::before {
            content: "";
            position: absolute;
            width: 400px;
            height: 400px;
            border-radius: 50%;
            background: rgba(116, 226, 199, 0.12);
            filter: blur(70px);
            top: -120px;
            left: -100px;
            animation: glowMove 8s ease-in-out infinite alternate;
        }

        .brand-section::after {
            content: "";
            position: absolute;
            width: 350px;
            height: 350px;
            border-radius: 50%;
            background: rgba(167, 139, 250, 0.15);
            filter: blur(65px);
            bottom: -100px;
            right: -100px;
            animation: glowMove 7s ease-in-out infinite alternate;
        }

        .brand-content {
            position: relative;
            z-index: 2;
            max-width: 550px;
            margin: 0 auto;
            width: 100%;
        }

        .logo-icon {
            width: 75px;
            height: 75px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 22px;
            background: rgba(255, 255, 255, 0.12);
            border: 1px solid rgba(255, 255, 255, 0.25);
            box-shadow: 0 10px 30px rgba(0,0,0,0.15);
            margin-bottom: 25px;
            font-size: 42px;
            font-weight: bold;
            color: #a7f3d0;
            animation: float 4s ease-in-out infinite;
        }

        .brand-name {
            font-size: clamp(52px, 6vw, 90px);
            font-weight: 800;
            letter-spacing: -4px;
            line-height: 1.1;
            background: linear-gradient(
                90deg,
                #ffffff,
                #a7f3d0,
                #c4b5fd,
                #ffffff
            );
            background-size: 300% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: shimmer 6s linear infinite;
        }

        .tagline {
            font-size: clamp(19px, 2vw, 27px);
            font-weight: 400;
            color: #d5e8e5;
            margin-top: 16px;
            line-height: 1.5;
            animation: reveal 1.2s ease-out;
        }

        .brand-divider {
            width: 75px;
            height: 4px;
            background: linear-gradient(90deg, #6ee7b7, #c4b5fd);
            border-radius: 10px;
            margin: 25px 0;
        }

        .brand-description {
            font-size: 16px;
            line-height: 1.7;
            color: #d5e8e5;
            max-width: 450px;
        }

        /* ANIMATED FINANCIAL PREVIEW */

        .finance-preview {
            margin-top: 35px;
            padding: 24px;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(12px);
            animation: float 5s ease-in-out infinite;
        }

        .preview-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }

        .preview-header span {
            font-size: 15px;
            font-weight: 600;
            color: #e2f4ef;
        }

        .preview-badge {
            padding: 6px 12px;
            border-radius: 20px;
            background: rgba(110, 231, 183, 0.15);
            color: #a7f3d0 !important;
            font-size: 12px !important;
        }

        .chart {
            height: 115px;
            display: flex;
            align-items: flex-end;
            justify-content: space-around;
            gap: 12px;
            border-bottom: 1px solid rgba(255,255,255,0.2);
        }

        .chart-bar {
            flex: 1;
            max-width: 45px;
            border-radius: 7px 7px 0 0;
            background: linear-gradient(
                180deg,
                #a7f3d0,
                #38a78e
            );
            transform-origin: bottom;
            animation: grow 1.5s ease-out both;
        }

        .chart-bar:nth-child(even) {
            background: linear-gradient(
                180deg,
                #c4b5fd,
                #8b7bc4
            );
        }

        .chart-labels {
            display: flex;
            justify-content: space-around;
            margin-top: 10px;
            color: #d5e8e5;
            font-size: 12px;
        }

        /* RIGHT LOGIN SECTION */

        .login-section {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px;
            background:
                radial-gradient(circle at top right,
                #d7d0fa, transparent 45%),
                #e5e8fa;
        }

        .login-card {
            width: 100%;
            max-width: 450px;
            background: white;
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 18px 50px rgba(29, 45, 75, 0.12);
            border: 1px solid rgba(255,255,255,0.8);
            animation: reveal 0.8s ease-out;
        }

        .welcome-label {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            background: #e2f3ee;
            color: #143e3b;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 1px;
            text-transform: uppercase;
            margin-bottom: 18px;
        }

        .login-card h2 {
            font-size: 34px;
            letter-spacing: -1px;
            color: #143e3b;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #64748b;
            font-size: 15px;
            line-height: 1.6;
            margin-bottom: 28px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            font-size: 14px;
            margin-bottom: 8px;
            color: #334155;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            padding: 14px 15px;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            font-size: 15px;
            color: #1e293b;
            background: #f8fafc;
            transition: all 0.25s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #356761;
            background: white;
            box-shadow: 0 0 0 4px rgba(53,103,97,0.12);
        }

        .password-input {
            padding-right: 65px !important;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #356761;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
        }

        .login-btn {
            width: 100%;
            padding: 15px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(
                110deg,
                #143e3b,
                #356761
            );
            color: white;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 5px;
            transition: transform 0.25s, box-shadow 0.25s;
        }

        .login-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(20,62,59,0.3);
        }

        .login-btn:active {
            transform: translateY(0);
        }

        .auth-link {
            text-align: center;
            margin-top: 25px;
            font-size: 14px;
            color: #64748b;
        }

        .auth-link a {
            color: #143e3b;
            font-weight: 700;
            text-decoration: none;
        }

        .auth-link a:hover {
            text-decoration: underline;
        }

        .alert,
        .success {
            padding: 13px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 14px;
            line-height: 1.5;
        }

        .alert {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }

        .success {
            background: #dcfce7;
            color: #166534;
            border: 1px solid #bbf7d0;
        }

        .footer-text {
            margin-top: 25px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
        }

        /* ANIMATIONS */

        @keyframes shimmer {
            0% {
                background-position: 0% 50%;
            }

            100% {
                background-position: 300% 50%;
            }
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-8px);
            }
        }

        @keyframes reveal {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes glowMove {
            from {
                transform: translate(0, 0);
            }

            to {
                transform: translate(35px, 40px);
            }
        }

        @keyframes grow {
            from {
                transform: scaleY(0);
            }

            to {
                transform: scaleY(1);
            }
        }

        /* RESPONSIVE DESIGN */

        @media (max-width: 950px) {

            .brand-section {
                padding: 30px;
            }

            .login-section {
                padding: 25px;
            }

            .login-card {
                padding: 28px;
            }

        }

        @media (max-width: 760px) {

            .auth-page {
                grid-template-columns: 1fr;
            }

            .brand-section {
                min-height: auto;
                padding: 30px 25px;
                text-align: center;
            }

            .logo-icon {
                margin: 0 auto 12px;
                width: 50px;
                height: 50px;
                font-size: 28px;
            }

            .brand-name {
                font-size: 48px;
                letter-spacing: -2px;
            }

            .tagline {
                font-size: 17px;
                margin-top: 5px;
            }

            .brand-divider,
            .brand-description,
            .finance-preview {
                display: none;
            }

            .login-section {
                padding: 22px 15px;
            }

            .login-card {
                max-width: 450px;
                padding: 25px;
            }

        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
            }

        }

    </style>

</head>

<body>

<div class="auth-page">

    <!-- BRANDING SECTION -->

    <section class="brand-section">

        <div class="brand-content">

            <div class="logo-icon">₹</div>

            <h1 class="brand-name">RupeeLens</h1>

            <p class="tagline">
                See your finances in a clearer light.
            </p>

            <div class="brand-divider"></div>

            <p class="brand-description">
                Track your income, manage expenses,
                plan monthly budgets and understand
                your spending through meaningful insights.
            </p>

            <!-- Decorative financial chart -->

            <div class="finance-preview" aria-hidden="true">

                <div class="preview-header">

                    <span>Financial Insights</span>

                    <span class="preview-badge">
                        Analytics
                    </span>

                </div>

                <div class="chart">

                    <div class="chart-bar"
                         style="height:35%;"></div>

                    <div class="chart-bar"
                         style="height:55%;"></div>

                    <div class="chart-bar"
                         style="height:45%;"></div>

                    <div class="chart-bar"
                         style="height:70%;"></div>

                    <div class="chart-bar"
                         style="height:60%;"></div>

                    <div class="chart-bar"
                         style="height:90%;"></div>

                </div>

                <div class="chart-labels">
                    <span>Jan</span>
                    <span>Feb</span>
                    <span>Mar</span>
                    <span>Apr</span>
                    <span>May</span>
                    <span>Jun</span>
                </div>

            </div>

        </div>

    </section>

    <!-- LOGIN SECTION -->

    <main class="login-section">

        <div class="login-card">

            <span class="welcome-label">
                Account Access
            </span>

            <h2>Welcome Back</h2>

            <p class="subtitle">
                Sign in to access your personal
                financial dashboard.
            </p>

            <?php if ($success !== ""): ?>

                <div class="success" role="status">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <?php if ($error !== ""): ?>

                <div class="alert" role="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <form method="POST">

                <div class="form-group">

                    <label for="email">
                        Email Address
                    </label>

                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="Enter your email"
                           autocomplete="email"
                           value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                           required>

                </div>

                <div class="form-group">

                    <label for="password">
                        Password
                    </label>

                    <div class="input-wrapper">

                        <input type="password"
                               id="password"
                               name="password"
                               class="password-input"
                               placeholder="Enter your password"
                               autocomplete="current-password"
                               required>

                        <button type="button"
                                class="toggle-password"
                                id="togglePassword"
                                aria-label="Show password">
                            Show
                        </button>

                    </div>

                </div>

                <button type="submit" class="login-btn">
                    Login to Dashboard
                </button>

            </form>

            <p class="auth-link">

                Don't have an account?

                <a href="register.php">
                    Create Account
                </a>

            </p>

            <div class="footer-text">
                RupeeLens &bull; Personal Finance Tracker
            </div>

        </div>

    </main>

</div>

<script>

    const passwordInput = document.getElementById("password");

    const toggleButton = document.getElementById("togglePassword");

    toggleButton.addEventListener("click", function () {

        if (passwordInput.type === "password") {

            passwordInput.type = "text";

            toggleButton.textContent = "Hide";

            toggleButton.setAttribute("aria-label", "Hide password");

        } else {

            passwordInput.type = "password";

            toggleButton.textContent = "Show";

            toggleButton.setAttribute("aria-label", "Show password");

        }

    });

</script>

</body>
</html>