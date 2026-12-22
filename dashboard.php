<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$name = $_SESSION["name"] ?? "User";

$month_start = date("Y-m-01");
$next_month = date("Y-m-01", strtotime($month_start . " +1 month"));

function dashboardEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// Monthly Income
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount), 0)
     FROM income
     WHERE user_id = ?
     AND income_date >= ?
     AND income_date < ?"
);

$stmt->execute([$user_id, $month_start, $next_month]);
$monthly_income = (float)$stmt->fetchColumn();

// Monthly Expenses
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(amount), 0)
     FROM expenses
     WHERE user_id = ?
     AND expense_date >= ?
     AND expense_date < ?"
);

$stmt->execute([$user_id, $month_start, $next_month]);
$monthly_expenses = (float)$stmt->fetchColumn();

// Available Balance
$balance = $monthly_income - $monthly_expenses;

// Monthly Budget
$stmt = $pdo->prepare(
    "SELECT amount FROM budgets
     WHERE user_id = ? AND budget_month = ?"
);

$stmt->execute([$user_id, $month_start]);
$budget = $stmt->fetchColumn();

// Category-wise Spending
$stmt = $pdo->prepare(
    "SELECT category, SUM(amount) AS total
     FROM expenses
     WHERE user_id = ?
     AND expense_date >= ?
     AND expense_date < ?
     GROUP BY category
     ORDER BY total DESC"
);

$stmt->execute([$user_id, $month_start, $next_month]);
$category_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

$highest_category = $category_data[0] ?? null;

$category_labels = [];
$category_totals = [];

foreach ($category_data as $row) {
    $category_labels[] = $row["category"];
    $category_totals[] = (float)$row["total"];
}

// Recent Transactions
$stmt = $pdo->prepare(
    "SELECT title, category, amount, expense_date
     FROM expenses
     WHERE user_id = ?
     ORDER BY expense_date DESC, expense_id DESC
     LIMIT 5"
);

$stmt->execute([$user_id]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard | RupeeLens</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">

    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.8/dist/chart.umd.min.js"></script>

    <style>

        /* =====================================
           DASHBOARD SIDEBAR LAYOUT FIX
        ===================================== */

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

        /* =====================================
           DASHBOARD HEADER
        ===================================== */

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        /* =====================================
           FINANCIAL SUMMARY
        ===================================== */

        .dashboard-main .stats-grid {
            display: grid;
            grid-template-columns: repeat(
                auto-fit, minmax(200px, 1fr)
            );
            gap: 20px;
            margin-bottom: 25px;
        }

        /* =====================================
           CHARTS
        ===================================== */

        .charts-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin: 20px 0;
        }

        .chart-card {
            background: #fafafa;
            border: 1px solid #dce2df;
            border-radius: 18px;
            padding: 24px;
            min-width: 0;
        }

        .chart-card h2 {
            font-size: 21px;
            color: #143f3b;
            margin: 0 0 8px;
        }

        .chart-card p {
            color: #647b80;
            font-size: 14px;
            margin-bottom: 18px;
        }

        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }

        .chart-empty {
            padding: 30px 10px;
            text-align: center;
            color: #647b80;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        @media screen and (max-width: 1100px) {

            .charts-grid {
                grid-template-columns: 1fr;
            }

        }

        @media screen and (max-width: 600px) {

            .dashboard-main .stats-grid {
                grid-template-columns: 1fr;
            }

            .chart-card {
                padding: 16px;
            }

        }

    </style>
</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <?php include "sidebar.php"; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h1>Financial Overview</h1>

                <p>
                    Welcome back, <?= dashboardEscape($name) ?>!
                </p>
            </div>

            <div class="month-badge">
                <?= date("F Y") ?>
            </div>

        </header>

        <!-- Financial Summary -->

        <div class="stats-grid">

            <div class="stat-card">

                <h3>Monthly Income</h3>

                <h2 class="income-text">
                    ₹<?= number_format($monthly_income, 2) ?>
                </h2>

                <p>Income this month</p>

            </div>

            <div class="stat-card">

                <h3>Monthly Expenses</h3>

                <h2 class="expense-text">
                    ₹<?= number_format($monthly_expenses, 2) ?>
                </h2>

                <p>Spending this month</p>

            </div>

            <div class="stat-card balance-card">

                <h3>Available Balance</h3>

                <h2>
                    ₹<?= number_format($balance, 2) ?>
                </h2>

                <p>Monthly income minus expenses</p>

            </div>

        </div>

        <!-- Monthly Budget -->

        <section class="budget-card">

            <h2>Monthly Budget</h2>

            <?php if ($budget !== false && $budget > 0): ?>

                <p>
                    Budget: ₹<?= number_format($budget, 2) ?>
                </p>

                <p>
                    Remaining:
                    ₹<?= number_format(
                        $budget - $monthly_expenses, 2
                    ) ?>
                </p>

                <?php if ($monthly_expenses > $budget): ?>

                    <p>Warning: Monthly budget exceeded!</p>

                <?php elseif ($monthly_expenses == $budget): ?>

                    <p>You have reached your budget limit.</p>

                <?php else: ?>

                    <p>You are within your monthly budget.</p>

                <?php endif; ?>

            <?php else: ?>

                <p>No monthly budget has been set yet.</p>

            <?php endif; ?>

        </section>

        <!-- Highest Spending Category -->

        <section class="dashboard-section">

            <h2>Highest Spending Category</h2>

            <?php if ($highest_category): ?>

                <p>
                    <?= dashboardEscape(
                        $highest_category["category"]
                    ) ?>

                    — ₹<?= number_format(
                        $highest_category["total"], 2
                    ) ?>
                </p>

            <?php else: ?>

                <p>No expenses recorded this month.</p>

            <?php endif; ?>

        </section>

        <!-- Interactive Charts -->

        <div class="charts-grid">

            <section class="chart-card">

                <h2>Category-wise Expenses</h2>

                <p>Distribution of monthly spending.</p>

                <?php if ($category_data): ?>

                    <div class="chart-container">
                        <canvas id="categoryChart"></canvas>
                    </div>

                <?php else: ?>

                    <div class="chart-empty">
                        No expenses available for this month.
                    </div>

                <?php endif; ?>

            </section>

            <section class="chart-card">

                <h2>Income vs. Expenses</h2>

                <p>Monthly financial comparison.</p>

                <div class="chart-container">
                    <canvas id="incomeExpenseChart"></canvas>
                </div>

            </section>

        </div>

        <!-- Recent Transactions -->

        <section class="dashboard-section">

            <h2>Recent Transactions</h2>

            <div class="table-wrapper">

                <table class="transaction-table">

                    <thead>

                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Date</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!$transactions): ?>

                            <tr>
                                <td colspan="4">
                                    No transactions found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        <?php foreach ($transactions as $row): ?>

                            <tr>

                                <td>
                                    <?= dashboardEscape(
                                        $row["title"]
                                    ) ?>
                                </td>

                                <td>
                                    <?= dashboardEscape(
                                        $row["category"]
                                    ) ?>
                                </td>

                                <td>
                                    ₹<?= number_format(
                                        $row["amount"], 2
                                    ) ?>
                                </td>

                                <td>
                                    <?= dashboardEscape(
                                        $row["expense_date"]
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

<script>

const categoryLabels = <?= json_encode(
    $category_labels,
    JSON_HEX_TAG |
    JSON_HEX_AMP |
    JSON_HEX_APOS |
    JSON_HEX_QUOT
) ?>;

const categoryTotals = <?= json_encode($category_totals) ?>;

const monthlyIncome = <?= json_encode($monthly_income) ?>;

const monthlyExpenses = <?= json_encode($monthly_expenses) ?>;

const currencyFormat = new Intl.NumberFormat("en-IN", {
    style: "currency",
    currency: "INR",
    minimumFractionDigits: 2
});

if (typeof Chart !== "undefined") {

    // Category-wise Doughnut Chart

    const categoryCanvas =
        document.getElementById("categoryChart");

    if (categoryCanvas) {

        new Chart(categoryCanvas, {

            type: "doughnut",

            data: {

                labels: categoryLabels,

                datasets: [{

                    data: categoryTotals,

                    backgroundColor: [
                        "#14776d",
                        "#e5a229",
                        "#c45d4b",
                        "#5689b8",
                        "#9275b8",
                        "#80b89a"
                    ],

                    borderWidth: 2,
                    borderColor: "#fafafa"

                }]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,
                cutout: "60%",

                plugins: {

                    legend: {
                        position: "bottom"
                    },

                    tooltip: {

                        callbacks: {

                            label: function(context) {

                                return context.label + ": " +
                                    currencyFormat.format(
                                        context.raw
                                    );

                            }

                        }

                    }

                }

            }

        });

    }

    // Income vs Expenses Bar Chart

    const comparisonCanvas =
        document.getElementById("incomeExpenseChart");

    if (comparisonCanvas) {

        new Chart(comparisonCanvas, {

            type: "bar",

            data: {

                labels: ["Income", "Expenses"],

                datasets: [{

                    label: "Amount (₹)",

                    data: [
                        monthlyIncome,
                        monthlyExpenses
                    ],

                    backgroundColor: [
                        "#14776d",
                        "#c45d4b"
                    ],

                    borderRadius: 8,
                    maxBarThickness: 90

                }]

            },

            options: {

                responsive: true,
                maintainAspectRatio: false,

                scales: {

                    y: {

                        beginAtZero: true,

                        ticks: {

                            callback: function(value) {

                                return "₹" +
                                    value.toLocaleString(
                                        "en-IN"
                                    );

                            }

                        }

                    }

                },

                plugins: {

                    legend: {
                        display: false
                    },

                    tooltip: {

                        callbacks: {

                            label: function(context) {

                                return currencyFormat.format(
                                    context.raw
                                );

                            }

                        }

                    }

                }

            }

        });

    }

} else {

    document.querySelectorAll(".chart-container")
        .forEach(function(el) {

            el.textContent =
                "Charts could not load. Check your internet connection.";

        });

}

</script>

</body>
</html>