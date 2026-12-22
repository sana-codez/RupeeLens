<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";

function budgetEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Get selected month and year
$selected_month = $_POST["month"] ?? $_GET["month"] ?? date("m");
$selected_year = $_POST["year"] ?? $_GET["year"] ?? date("Y");

// Validate month and year
if (!is_string($selected_month) ||
    !preg_match('/^(0[1-9]|1[0-2])$/', $selected_month)) {

    $selected_month = date("m");
}

if (!is_string($selected_year) ||
    !preg_match('/^[0-9]{4}$/', $selected_year) ||
    (int)$selected_year < 1900 ||
    (int)$selected_year > 2100) {

    $selected_year = date("Y");
}

// Calculate selected month's date range
$month_start = $selected_year . "-" . $selected_month . "-01";

$next_month = date(
    "Y-m-d",
    strtotime($month_start . " +1 month")
);

$month_label = date("F Y", strtotime($month_start));

// CSRF token
if (!isset($_SESSION["budget_token"])) {
    $_SESSION["budget_token"] = bin2hex(random_bytes(32));
}

// Save or update selected monthly budget
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $amount = $_POST["amount"] ?? "";

    if (!is_string($_POST["token"] ?? null) ||
        !hash_equals($_SESSION["budget_token"], $_POST["token"])) {

        $error = "Invalid form. Refresh the page and try again.";

    } elseif (!is_numeric($amount) ||
              $amount <= 0 ||
              $amount > 9999999999.99) {

        $error = "Enter a valid positive budget amount.";

    } else {

        $stmt = $pdo->prepare(
            "INSERT INTO budgets (user_id, budget_month, amount)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE amount = VALUES(amount)"
        );

        $stmt->execute([
            $user_id,
            $month_start,
            $amount
        ]);

        header(
            "Location: budget.php?month=" .
            $selected_month .
            "&year=" . $selected_year .
            "&saved=1"
        );

        exit;
    }
}

// Retrieve budget for selected month
$stmt = $pdo->prepare(
    "SELECT amount FROM budgets
     WHERE user_id = ? AND budget_month = ?"
);

$stmt->execute([$user_id, $month_start]);

$budget = $stmt->fetchColumn();

// Calculate expenses for selected month
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount), 0)
     FROM expenses
     WHERE user_id = ?
     AND expense_date >= ?
     AND expense_date < ?"
);

$stmt->execute([
    $user_id,
    $month_start,
    $next_month
]);

$spent = (float)$stmt->fetchColumn();

$has_budget = $budget !== false && $budget > 0;

$remaining = $has_budget ? $budget - $spent : 0;

$percentage = $has_budget
    ? ($spent / $budget) * 100
    : 0;

$progress = max(0, min(100, $percentage));

// Month names
$months = [
    "01" => "January",
    "02" => "February",
    "03" => "March",
    "04" => "April",
    "05" => "May",
    "06" => "June",
    "07" => "July",
    "08" => "August",
    "09" => "September",
    "10" => "October",
    "11" => "November",
    "12" => "December"
];
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Monthly Budget | RupeeLens</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">

    <style>

        /* Sidebar layout fix */

        body.dashboard-body {
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
            width: 100% !important;
            min-height: 100vh;
        }

        .dashboard-layout {
            display: block !important;
            width: 100% !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .dashboard-layout > .dashboard-main {
            box-sizing: border-box !important;
            min-width: 0 !important;
            max-width: none !important;
        }

        @media screen and (min-width: 901px) {

            .dashboard-layout > .dashboard-main {
                margin-left: 260px !important;
                width: calc(100% - 260px) !important;
                padding: 30px !important;
            }

        }

        @media screen and (max-width: 900px) {

            .dashboard-layout > .dashboard-main {
                margin-left: 0 !important;
                width: 100% !important;
                padding: 18px !important;
            }

        }

        /* Dashboard header */

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        /* Month and year selection */

        .period-form {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 15px;
            margin-top: 15px;
        }

        .period-field {
            display: flex;
            flex-direction: column;
            gap: 8px;
            flex: 1;
            min-width: 140px;
        }

        .period-field label {
            font-weight: 600;
        }

        .period-field select {
            width: 100%;
            padding: 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            background: #ffffff;
            color: #1e293b;
            font-size: 15px;
        }

        .period-form button {
            padding: 12px 22px;
            border: none;
            border-radius: 8px;
            background: #14776d;
            color: white;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
        }

        .period-form button:hover {
            background: #105e56;
        }

        /* Budget statistics */

        .dashboard-main .stats-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit, minmax(200px, 1fr)
            );
            gap: 20px;
            margin: 20px 0;
        }

        /* Budget progress */

        .budget-progress {
            height: 20px;
            background: #dce2df;
            border-radius: 20px;
            overflow: hidden;
            margin: 18px 0;
        }

        .budget-progress-fill {
            height: 100%;
            background: #14776d;
            border-radius: 20px;
            transition: width 0.3s ease;
        }

        .budget-progress-fill.warning {
            background: #e5a229;
        }

        .budget-progress-fill.danger {
            background: #c45d4b;
        }

        /* Messages */

        .budget-success {
            background: #dcfce7;
            color: #166534;
            padding: 14px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .budget-warning {
            background: #fee2e2;
            color: #991b1b;
            padding: 14px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .budget-caution {
            background: #fef3c7;
            color: #92400e;
            padding: 14px;
            border-radius: 8px;
            margin-top: 15px;
        }

        /* Mobile responsiveness */

        @media screen and (max-width: 600px) {

            .dashboard-main .stats-grid {
                grid-template-columns: 1fr;
            }

            .dashboard-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .period-form button {
                width: 100%;
            }

        }

    </style>

</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <?php include "sidebar.php"; ?>

    <main class="dashboard-main">

        <!-- Page Header -->

        <header class="dashboard-header">

            <div>

                <h1>Monthly Budget</h1>

                <p>
                    Set and monitor your monthly spending limit.
                </p>

            </div>

            <div class="month-badge">
                <?= budgetEscape($month_label) ?>
            </div>

        </header>

        <!-- Success Message -->

        <?php if (isset($_GET["saved"]) && $_GET["saved"] === "1"): ?>

            <div class="budget-success">

                Monthly budget saved successfully for
                <?= budgetEscape($month_label) ?>.

            </div>

        <?php endif; ?>

        <!-- Error Message -->

        <?php if ($error !== ""): ?>

            <div class="budget-warning">
                <?= budgetEscape($error) ?>
            </div>

        <?php endif; ?>

        <!-- Month and Year Selection -->

        <section class="dashboard-section">

            <h2>Select Budget Period</h2>

            <p>
                Select a month and year to view or update its budget.
            </p>

            <form method="GET"
                  action="budget.php"
                  class="period-form">

                <div class="period-field">

                    <label for="month">Month</label>

                    <select name="month" id="month" required>

                        <?php foreach ($months as $num => $name): ?>

                            <option
                                value="<?= budgetEscape($num) ?>"
                                <?= $selected_month === $num
                                    ? "selected" : "" ?>>

                                <?= budgetEscape($name) ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <div class="period-field">

                    <label for="year">Year</label>

                    <select name="year" id="year" required>

                        <?php
                        $current_year = (int)date("Y");

                        $start_year = min(
                            $current_year - 10,
                            (int)$selected_year
                        );

                        $end_year = max(
                            $current_year + 5,
                            (int)$selected_year
                        );

                        for ($y = $end_year; $y >= $start_year; $y--):
                        ?>

                            <option
                                value="<?= $y ?>"
                                <?= (int)$selected_year === $y
                                    ? "selected" : "" ?>>

                                <?= $y ?>

                            </option>

                        <?php endfor; ?>

                    </select>

                </div>

                <button type="submit">
                    View Budget
                </button>

            </form>

        </section>

        <!-- Set or Update Budget -->

        <section class="dashboard-section">

            <h2>

                <?= $has_budget
                    ? "Update Budget"
                    : "Set Budget" ?>

                - <?= budgetEscape($month_label) ?>

            </h2>

            <form method="POST" action="budget.php">

                <input type="hidden"
                       name="token"
                       value="<?= budgetEscape(
                           $_SESSION["budget_token"]
                       ) ?>">

                <input type="hidden"
                       name="month"
                       value="<?= budgetEscape($selected_month) ?>">

                <input type="hidden"
                       name="year"
                       value="<?= budgetEscape($selected_year) ?>">

                <label for="amount">
                    Monthly Budget (₹)
                </label>

                <input type="number"
                       id="amount"
                       name="amount"
                       min="0.01"
                       max="9999999999.99"
                       step="0.01"
                       placeholder="Enter monthly budget"
                       value="<?= budgetEscape(
                           $has_budget ? $budget : ""
                       ) ?>"
                       required>

                <button type="submit">

                    <?= $has_budget
                        ? "Update Budget"
                        : "Set Budget" ?>

                </button>

            </form>

        </section>

        <?php if ($has_budget): ?>

            <!-- Budget Summary -->

            <div class="stats-grid">

                <div class="stat-card">

                    <h3>Monthly Budget</h3>

                    <h2 class="income-text">
                        ₹<?= number_format($budget, 2) ?>
                    </h2>

                </div>

                <div class="stat-card">

                    <h3>Amount Spent</h3>

                    <h2 class="expense-text">
                        ₹<?= number_format($spent, 2) ?>
                    </h2>

                </div>

                <div class="stat-card balance-card">

                    <h3>Remaining Budget</h3>

                    <h2>
                        ₹<?= number_format($remaining, 2) ?>
                    </h2>

                </div>

            </div>

            <!-- Budget Utilization -->

            <section class="dashboard-section">

                <h2>Budget Utilization</h2>

                <p>

                    <?= number_format($percentage, 2) ?>%
                    of budget used in
                    <?= budgetEscape($month_label) ?>.

                </p>

                <div class="budget-progress"
                     role="progressbar"
                     aria-label="Budget utilization"
                     aria-valuemin="0"
                     aria-valuemax="100"
                     aria-valuenow="<?= round($progress) ?>">

                    <div class="budget-progress-fill
                        <?= $percentage >= 100 ? 'danger' :
                            ($percentage >= 80 ? 'warning' : '') ?>"

                         style="width: <?= $progress ?>%;">

                    </div>

                </div>

                <!-- Budget Status -->

                <?php if ($spent > $budget): ?>

                    <div class="budget-warning">

                        Warning! You have exceeded your budget by

                        ₹<?= number_format($spent - $budget, 2) ?>.

                    </div>

                <?php elseif ($spent == $budget): ?>

                    <div class="budget-warning">

                        You have reached your monthly budget limit.

                    </div>

                <?php elseif ($percentage >= 80): ?>

                    <div class="budget-caution">

                        You have used at least 80% of your budget.

                        Be careful with further spending.

                    </div>

                <?php else: ?>

                    <div class="budget-success">

                        You are within your monthly budget.

                    </div>

                <?php endif; ?>

            </section>

        <?php else: ?>

            <section class="dashboard-section">

                <h2>Budget Status</h2>

                <p>

                    No budget has been set for

                    <?= budgetEscape($month_label) ?>.

                </p>

                <p>

                    Total expenses for this month:

                    <strong>
                        ₹<?= number_format($spent, 2) ?>
                    </strong>

                </p>

            </section>

        <?php endif; ?>

    </main>

</div>

</body>
</html>