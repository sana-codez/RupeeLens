
<?php
session_start();
require_once "config/db.php";

$error = "";
$name = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $name = trim($_POST["name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $confirm_password = $_POST["confirm_password"] ?? "";

    if ($name === "" || $email === "" ||
        $password === "" || $confirm_password === "") {

        $error = "Please fill in all fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {

        $error = "Password must contain at least 8 characters.";

    } elseif ($password !== $confirm_password) {

        $error = "Passwords do not match.";

    } else {

        $stmt = $pdo->prepare(
            "SELECT user_id FROM users WHERE email = ?"
        );

        $stmt->execute([$email]);

        if ($stmt->fetch()) {

            $error = "Email is already registered.";

        } else {

            $hashed_password = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $pdo->prepare(
                "INSERT INTO users (name, email, password)
                 VALUES (?, ?, ?)"
            );

            $stmt->execute([
                $name,
                $email,
                $hashed_password
            ]);

            header("Location: login.php?registered=1");
            exit;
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

    <title>Create Account | RupeeLens</title>

    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DM Sans', sans-serif;
            background: #f5f7fc;
            color: #18263b;
            min-height: 100vh;
        }

        .register-page {
            display: flex;
            min-height: 100vh;
        }

        /* LEFT BRAND SECTION */

        .brand-panel {
            width: 45%;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
            color: white;
            background: linear-gradient(
                145deg,
                #073b46,
                #116b75,
                #6557a8
            );
        }

        .brand-panel::before {
            content: "";
            position: absolute;
            width: 350px;
            height: 350px;
            background: rgba(116, 236, 220, 0.18);
            border-radius: 50%;
            top: -130px;
            right: -120px;
            filter: blur(40px);
            animation: float 7s ease-in-out infinite;
        }

        .brand-panel::after {
            content: "";
            position: absolute;
            width: 320px;
            height: 320px;
            background: rgba(193, 158, 255, 0.22);
            border-radius: 50%;
            bottom: -100px;
            left: -100px;
            filter: blur(45px);
        }

        .brand-content {
            position: relative;
            z-index: 1;
            max-width: 500px;
            margin: 0 auto;
            width: 100%;
        }

        .brand-logo {
            display: flex;
            align-items: center;
            gap: 14px;
            margin-bottom: 22px;
        }

        .logo-icon {
            width: 62px;
            height: 62px;
            border-radius: 19px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(255,255,255,0.16);
            border: 1px solid rgba(255,255,255,0.3);
            font-size: 36px;
            font-weight: 700;
            backdrop-filter: blur(12px);
        }

        .brand-name {
            font-family: 'Outfit', sans-serif;
            font-size: clamp(38px, 4.5vw, 68px);
            font-weight: 800;
            letter-spacing: -2px;
            background: linear-gradient(
                90deg,
                #ffffff,
                #92f4e4,
                #d9c5ff,
                #ffffff
            );
            background-size: 300% 100%;
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
            animation: gradientMove 6s linear infinite;
        }

        .tagline {
            font-family: 'Outfit', sans-serif;
            font-size: 23px;
            font-weight: 500;
            line-height: 1.5;
            color: #e4f8f7;
            margin-bottom: 16px;
        }

        .brand-description {
            font-size: 15px;
            line-height: 1.8;
            color: rgba(255,255,255,0.8);
            max-width: 400px;
        }

        /* DECORATIVE FINANCE CARD */

        .finance-preview {
            margin-top: 35px;
            padding: 25px;
            border-radius: 24px;
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.22);
            backdrop-filter: blur(15px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.08);
            animation: float 5s ease-in-out infinite;
        }

        .preview-label {
            font-size: 13px;
            color: #d4f7f0;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .preview-title {
            font-family: 'Outfit', sans-serif;
            font-size: 23px;
            margin-top: 8px;
            font-weight: 600;
        }

        .chart-bars {
            display: flex;
            align-items: flex-end;
            justify-content: space-between;
            height: 110px;
            gap: 12px;
            margin-top: 20px;
        }

        .bar {
            flex: 1;
            border-radius: 8px 8px 3px 3px;
            background: linear-gradient(
                to top,
                #8de5d4,
                #d7c5ff
            );
            animation: grow 1.5s ease-out;
            transform-origin: bottom;
        }

        .feature-list {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 24px;
        }

        .feature-tag {
            background: rgba(255,255,255,0.12);
            border: 1px solid rgba(255,255,255,0.2);
            padding: 7px 13px;
            border-radius: 30px;
            font-size: 12px;
            color: #f0f9ff;
        }

        /* RIGHT REGISTER SECTION */

        .form-panel {
            width: 55%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px 25px;
            background:
                radial-gradient(
                    circle at top right,
                    #e6defa,
                    transparent 40%
                ),
                radial-gradient(
                    circle at bottom left,
                    #d9f3ef,
                    transparent 40%
                ),
                #f7f8fc;
        }

        .register-card {
            width: 100%;
            max-width: 460px;
            background: rgba(255,255,255,0.94);
            padding: 38px;
            border: 1px solid #e5e9f2;
            border-radius: 25px;
            box-shadow: 0 20px 60px rgba(44, 54, 92, 0.10);
            animation: slideUp 0.6s ease;
        }

        .card-icon {
            width: 48px;
            height: 48px;
            border-radius: 15px;
            background: linear-gradient(
                135deg,
                #d5f4ee,
                #e9e0ff
            );
            display: flex;
            align-items: center;
            justify-content: center;
            color: #117b80;
            margin-bottom: 16px;
        }

        .register-card h2 {
            font-family: 'Outfit', sans-serif;
            font-size: 34px;
            font-weight: 700;
            letter-spacing: -1px;
            color: #172b3d;
        }

        .subtitle {
            color: #718096;
            font-size: 14px;
            line-height: 1.6;
            margin-top: 6px;
            margin-bottom: 23px;
        }

        /* FORM FIELDS */

        .form-group {
            margin-bottom: 16px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 700;
            margin-bottom: 7px;
            color: #34445b;
        }

        .input-wrapper {
            position: relative;
        }

        .form-group input {
            width: 100%;
            height: 48px;
            padding: 0 15px;
            border: 1.5px solid #dce2ec;
            border-radius: 11px;
            background: #f9fbfd;
            font-family: inherit;
            font-size: 14px;
            color: #24354b;
            outline: none;
            transition: all 0.25s ease;
        }

        .form-group input:focus {
            border-color: #168b8b;
            background: white;
            box-shadow: 0 0 0 4px rgba(22,139,139,0.12);
        }

        .form-group input::placeholder {
            color: #9aa5b6;
        }

        .password-input {
            padding-right: 48px !important;
        }

        .toggle-password {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #718096;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5px;
        }

        .toggle-password:hover {
            color: #087f83;
        }

        .password-hint {
            font-size: 12px;
            color: #78869a;
            margin-top: 6px;
        }

        /* ERROR MESSAGE */

        .alert {
            padding: 12px 15px;
            margin-bottom: 18px;
            border-radius: 10px;
            background: #fff0f0;
            border: 1px solid #fecaca;
            color: #b42318;
            font-size: 14px;
            line-height: 1.5;
        }

        /* CREATE ACCOUNT BUTTON */

        .submit-btn {
            width: 100%;
            height: 50px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(
                110deg,
                #087f83,
                #159a99,
                #7560bb
            );
            background-size: 200% 100%;
            color: white;
            font-family: 'Outfit', sans-serif;
            font-size: 17px;
            font-weight: 600;
            cursor: pointer;
            margin-top: 7px;
            box-shadow: 0 7px 18px rgba(14, 128, 135, 0.22);
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .submit-btn:hover {
            transform: translateY(-2px);
            background-position: right center;
            box-shadow: 0 10px 24px rgba(14, 128, 135, 0.3);
        }

        .submit-btn:active {
            transform: translateY(0);
        }

        .auth-link {
            text-align: center;
            font-size: 14px;
            color: #68758a;
            margin-top: 23px;
            padding-top: 19px;
            border-top: 1px solid #e5e9f2;
        }

        .auth-link a {
            color: #087f83;
            font-weight: 700;
            text-decoration: none;
            margin-left: 4px;
        }

        .auth-link a:hover {
            text-decoration: underline;
        }

        /* ANIMATIONS */

        @keyframes gradientMove {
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
                transform: translateY(-9px);
            }
        }

        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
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

        @media (max-width: 1000px) {

            .brand-panel {
                padding: 35px;
            }

            .register-card {
                padding: 28px;
            }

            .brand-name {
                font-size: 42px;
            }
        }

        @media (max-width: 760px) {

            .register-page {
                flex-direction: column;
            }

            .brand-panel {
                width: 100%;
                padding: 28px 22px;
                text-align: center;
            }

            .brand-logo {
                justify-content: center;
                margin-bottom: 8px;
            }

            .brand-name {
                font-size: 38px;
            }

            .logo-icon {
                width: 45px;
                height: 45px;
                font-size: 27px;
                border-radius: 13px;
            }

            .tagline {
                font-size: 17px;
                margin-bottom: 0;
            }

            .brand-description,
            .finance-preview,
            .feature-list {
                display: none;
            }

            .form-panel {
                width: 100%;
                padding: 22px 15px;
                flex: 1;
            }

            .register-card {
                padding: 25px;
            }

            .register-card h2 {
                font-size: 29px;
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

<div class="register-page">

    <!-- LEFT BRAND PANEL -->

    <section class="brand-panel">

        <div class="brand-content">

            <div class="brand-logo">

                <div class="logo-icon">₹</div>

                <h1 class="brand-name">RupeeLens</h1>

            </div>

            <p class="tagline">
                See your finances in a clearer light.
            </p>

            <p class="brand-description">
                Take control of your financial journey.
                Track expenses, manage income, set budgets
                and explore your spending patterns in one place.
            </p>

            <div class="finance-preview">

                <div class="preview-label">
                    Financial Insights
                </div>

                <div class="preview-title">
                    Smart Money Management
                </div>

                <div class="chart-bars">

                    <div class="bar" style="height: 35%;"></div>
                    <div class="bar" style="height: 52%;"></div>
                    <div class="bar" style="height: 43%;"></div>
                    <div class="bar" style="height: 68%;"></div>
                    <div class="bar" style="height: 57%;"></div>
                    <div class="bar" style="height: 85%;"></div>
                    <div class="bar" style="height: 100%;"></div>

                </div>

            </div>

            <div class="feature-list">

                <span class="feature-tag">Expense Tracking</span>
                <span class="feature-tag">Budget Planning</span>
                <span class="feature-tag">Reports</span>

            </div>

        </div>

    </section>

    <!-- RIGHT REGISTER PANEL -->

    <main class="form-panel">

        <div class="register-card">

            <div class="card-icon">

                <svg width="25" height="25"
                     viewBox="0 0 24 24"
                     fill="none"
                     stroke="currentColor"
                     stroke-width="1.8"
                     stroke-linecap="round"
                     stroke-linejoin="round">

                    <path d="M16 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                    <circle cx="10" cy="7" r="4"/>
                    <path d="M19 8v6"/>
                    <path d="M16 11h6"/>

                </svg>

            </div>

            <h2>Create Account</h2>

            <p class="subtitle">
                Join RupeeLens and start managing your
                finances smarter.
            </p>

            <?php if ($error !== ""): ?>

                <div class="alert">
                    <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                </div>

            <?php endif; ?>

            <form method="POST" action="register.php">

                <!-- FULL NAME -->

                <div class="form-group">

                    <label for="name">Full Name</label>

                    <input type="text"
                           id="name"
                           name="name"
                           placeholder="Enter your full name"
                           value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="100"
                           autocomplete="name"
                           required>

                </div>

                <!-- EMAIL -->

                <div class="form-group">

                    <label for="email">Email Address</label>

                    <input type="email"
                           id="email"
                           name="email"
                           placeholder="Enter your email address"
                           value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                           maxlength="150"
                           autocomplete="email"
                           required>

                </div>

                <!-- PASSWORD -->

                <div class="form-group">

                    <label for="password">Password</label>

                    <div class="input-wrapper">

                        <input type="password"
                               id="password"
                               name="password"
                               class="password-input"
                               placeholder="Enter your password"
                               minlength="8"
                               autocomplete="new-password"
                               required>

                        <button type="button"
                                class="toggle-password"
                                onclick="togglePassword('password', this)"
                                aria-label="Show password">

                            <svg width="21" height="21"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8">

                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                                <circle cx="12" cy="12" r="3"/>

                            </svg>

                        </button>

                    </div>

                    <p class="password-hint">
                        Minimum 8 characters required.
                    </p>

                </div>

                <!-- CONFIRM PASSWORD -->

                <div class="form-group">

                    <label for="confirm_password">
                        Confirm Password
                    </label>

                    <div class="input-wrapper">

                        <input type="password"
                               id="confirm_password"
                               name="confirm_password"
                               class="password-input"
                               placeholder="Re-enter your password"
                               minlength="8"
                               autocomplete="new-password"
                               required>

                        <button type="button"
                                class="toggle-password"
                                onclick="togglePassword('confirm_password', this)"
                                aria-label="Show confirm password">

                            <svg width="21" height="21"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="1.8">

                                <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                                <circle cx="12" cy="12" r="3"/>

                            </svg>

                        </button>

                    </div>

                </div>

                <!-- SUBMIT BUTTON -->

                <button type="submit" class="submit-btn">
                    Create Account
                </button>

            </form>

            <p class="auth-link">

                Already have an account?

                <a href="login.php">Login</a>

            </p>

        </div>

    </main>

</div>

<script>

    function togglePassword(id, button) {

        const input = document.getElementById(id);

        const isHidden = input.type === "password";

        input.type = isHidden ? "text" : "password";

        button.setAttribute(
            "aria-label",
            isHidden ? "Hide password" : "Show password"
        );

        button.innerHTML = isHidden

            ? `<svg width="21" height="21"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8">
                    <path d="M3 3l18 18"/>
                    <path d="M10.5 5.1A12 12 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.1 4.1"/>
                    <path d="M6.2 6.2A20 20 0 0 0 2 12s3.5 7 10 7c1.7 0 3.2-.5 4.5-1.2"/>
                    <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
               </svg>`

            : `<svg width="21" height="21"
                    viewBox="0 0 24 24"
                    fill="none"
                    stroke="currentColor"
                    stroke-width="1.8">
                    <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/>
                    <circle cx="12" cy="12" r="3"/>
               </svg>`;
    }

    const password = document.getElementById("password");

    const confirmPassword = document.getElementById("confirm_password");

    function validatePasswords() {

        if (confirmPassword.value !== "" &&
            password.value !== confirmPassword.value) {

            confirmPassword.setCustomValidity(
                "Passwords do not match."
            );

        } else {

            confirmPassword.setCustomValidity("");
        }
    }

    password.addEventListener("input", validatePasswords);

    confirmPassword.addEventListener("input", validatePasswords);

</script>

</body>
</html>
