<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];

function reportEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function money($value) {
    return "₹" . number_format((float)$value, 2);
}

// Get selected report mode, month and year
$mode = $_GET["mode"] ?? "monthly";
$month = $_GET["month"] ?? date("Y-m");
$year = $_GET["year"] ?? date("Y");

// Validate report mode
if (!in_array($mode, ["monthly", "yearly"], true)) {
    $mode = "monthly";
}

// Validate selected month
if (!is_string($month) ||
    !preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])$/', $month)) {
    $month = date("Y-m");
}

// Validate selected year
if (!is_string($year) ||
    !preg_match('/^[0-9]{4}$/', $year) ||
    (int)$year < 1900 ||
    (int)$year > 2100) {
    $year = date("Y");
}

$months = [
    1 => "January",
    2 => "February",
    3 => "March",
    4 => "April",
    5 => "May",
    6 => "June",
    7 => "July",
    8 => "August",
    9 => "September",
    10 => "October",
    11 => "November",
    12 => "December"
];

// Monthly date range
$monthStart = $month . "-01";
$monthEnd = date("Y-m-d", strtotime($monthStart . " +1 month"));

// Yearly date range
$yearStart = $year . "-01-01";
$yearEnd = ((int)$year + 1) . "-01-01";

/* =========================
   MONTHLY REPORT
========================= */

// Monthly income
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM income
    WHERE user_id = ?
    AND income_date >= ?
    AND income_date < ?
");

$stmt->execute([$user_id, $monthStart, $monthEnd]);
$monthlyIncome = (float)$stmt->fetchColumn();

// Monthly expenses
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0)
    FROM expenses
    WHERE user_id = ?
    AND expense_date >= ?
    AND expense_date < ?
");

$stmt->execute([$user_id, $monthStart, $monthEnd]);
$monthlyExpense = (float)$stmt->fetchColumn();

$monthlyBalance = $monthlyIncome - $monthlyExpense;

// Category-wise expenses
$stmt = $pdo->prepare("
    SELECT category, SUM(amount) AS total
    FROM expenses
    WHERE user_id = ?
    AND expense_date >= ?
    AND expense_date < ?
    GROUP BY category
    ORDER BY total DESC
");

$stmt->execute([$user_id, $monthStart, $monthEnd]);
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Monthly expense transactions
$stmt = $pdo->prepare("
    SELECT title, category, amount, expense_date
    FROM expenses
    WHERE user_id = ?
    AND expense_date >= ?
    AND expense_date < ?
    ORDER BY expense_date DESC
");

$stmt->execute([$user_id, $monthStart, $monthEnd]);
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* =========================
   YEARLY REPORT
========================= */

$monthlyData = [];

for ($i = 1; $i <= 12; $i++) {
    $monthlyData[$i] = [
        "name" => $months[$i],
        "income" => 0,
        "expense" => 0,
        "balance" => 0
    ];
}

// Income for selected year only
$stmt = $pdo->prepare("
    SELECT MONTH(income_date) AS month_number,
           SUM(amount) AS total
    FROM income
    WHERE user_id = ?
    AND income_date >= ?
    AND income_date < ?
    GROUP BY MONTH(income_date)
");

$stmt->execute([$user_id, $yearStart, $yearEnd]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $index = (int)$row["month_number"];
    $monthlyData[$index]["income"] = (float)$row["total"];
}

// Expenses for selected year only
$stmt = $pdo->prepare("
    SELECT MONTH(expense_date) AS month_number,
           SUM(amount) AS total
    FROM expenses
    WHERE user_id = ?
    AND expense_date >= ?
    AND expense_date < ?
    GROUP BY MONTH(expense_date)
");

$stmt->execute([$user_id, $yearStart, $yearEnd]);

foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $index = (int)$row["month_number"];
    $monthlyData[$index]["expense"] = (float)$row["total"];
}

// Calculate yearly totals
$yearlyIncome = 0;
$yearlyExpense = 0;
$highestExpense = 0;
$highestMonth = "No expenses";

foreach ($monthlyData as $i => $data) {

    $monthlyData[$i]["balance"] =
        $data["income"] - $data["expense"];

    $yearlyIncome += $data["income"];
    $yearlyExpense += $data["expense"];

    if ($data["expense"] > $highestExpense) {
        $highestExpense = $data["expense"];
        $highestMonth = $data["name"];
    }
}

$yearlyBalance = $yearlyIncome - $yearlyExpense;
$averageExpense = $yearlyExpense / 12;

/* =========================
   CSV DOWNLOAD
========================= */

if (isset($_GET["download"]) &&
    $_GET["download"] === "csv") {

    header("Content-Type: text/csv; charset=UTF-8");
    header("Cache-Control: no-store, no-cache, must-revalidate");

    if ($mode === "yearly") {

        header(
            "Content-Disposition: attachment; filename=yearly_report_"
            . $year . ".csv"
        );

        $output = fopen("php://output", "w");

        fputcsv($output, ["RupeeLens Yearly Report"]);
        fputcsv($output, ["Year", $year]);
        fputcsv($output, []);

        fputcsv($output, [
            "Month", "Income", "Expenses", "Net Balance"
        ]);

        foreach ($monthlyData as $data) {

            fputcsv($output, [
                $data["name"],
                number_format($data["income"], 2, ".", ""),
                number_format($data["expense"], 2, ".", ""),
                number_format($data["balance"], 2, ".", "")
            ]);
        }

        fputcsv($output, []);

        fputcsv($output, [
            "Yearly Total",
            number_format($yearlyIncome, 2, ".", ""),
            number_format($yearlyExpense, 2, ".", ""),
            number_format($yearlyBalance, 2, ".", "")
        ]);

        fputcsv($output, [
            "Average Monthly Expense",
            number_format($averageExpense, 2, ".", "")
        ]);

        fputcsv($output, [
            "Highest Spending Month",
            $highestMonth
        ]);

        fclose($output);
        exit;

    } else {

        header(
            "Content-Disposition: attachment; filename=monthly_report_"
            . $month . ".csv"
        );

        $output = fopen("php://output", "w");

        fputcsv($output, ["RupeeLens Monthly Report"]);
        fputcsv($output, ["Month", $month]);
        fputcsv($output, ["Total Income", $monthlyIncome]);
        fputcsv($output, ["Total Expenses", $monthlyExpense]);
        fputcsv($output, ["Net Balance", $monthlyBalance]);
        fputcsv($output, []);

        fputcsv($output, [
            "Date", "Title", "Category", "Amount"
        ]);

        foreach ($transactions as $transaction) {

            fputcsv($output, [
                $transaction["expense_date"],
                $transaction["title"],
                $transaction["category"],
                $transaction["amount"]
            ]);
        }

        fclose($output);
        exit;
    }
}

// Calculate chart scale for selected year
$chartMax = 1;

foreach ($monthlyData as $data) {
    $chartMax = max(
        $chartMax,
        $data["income"],
        $data["expense"]
    );
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">

<meta name="viewport"
      content="width=device-width, initial-scale=1.0">

<title>Financial Reports | RupeeLens</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f7fb;
    color: #253047;
}

.main-content {
    margin-left: 260px;
    padding: 30px;
    min-height: 100vh;
}

h1 {
    margin: 0 0 8px;
    font-size: 32px;
    color: #183b45;
}

h2 {
    font-size: 21px;
    margin: 0 0 18px;
    color: #253047;
}

.subtitle {
    color: #64748b;
    margin-bottom: 25px;
}

.tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 22px;
}

.tab {
    padding: 12px 20px;
    border-radius: 9px;
    background: white;
    color: #475569;
    text-decoration: none;
    border: 1px solid #dce3eb;
    font-weight: bold;
}

.tab.active {
    background: #0d9488;
    color: white;
    border-color: #0d9488;
}

.filter-panel {
    background: white;
    padding: 18px;
    border-radius: 14px;
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 12px;
    margin-bottom: 24px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

input, select {
    padding: 10px 14px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 15px;
    background: white;
}

.btn {
    display: inline-block;
    padding: 11px 18px;
    border: none;
    border-radius: 8px;
    background: #0d9488;
    color: white;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
    font-weight: bold;
}

.btn:hover {
    opacity: 0.9;
}

.download {
    background: #6366f1;
}

.stats {
    display: grid;
    grid-template-columns: repeat(
        auto-fit, minmax(190px, 1fr)
    );
    gap: 18px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    border-radius: 15px;
    padding: 22px;
    border-left: 5px solid #0d9488;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.stat-card.expense {
    border-left-color: #ef4444;
}

.stat-card.balance {
    border-left-color: #6366f1;
}

.stat-card.average {
    border-left-color: #f59e0b;
}

.stat-label {
    color: #64748b;
    font-size: 14px;
    margin-bottom: 10px;
}

.stat-value {
    font-size: 26px;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.green {
    color: #0d9488;
}

.red {
    color: #dc2626;
}

.purple {
    color: #6366f1;
}

.panel {
    background: white;
    padding: 24px;
    border-radius: 15px;
    margin-bottom: 24px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.chart-container {
    overflow-x: auto;
    padding-bottom: 8px;
}

.chart {
    display: flex;
    align-items: flex-end;
    gap: 12px;
    min-width: 650px;
    height: 270px;
    padding: 10px 5px 0;
    border-bottom: 1px solid #cbd5e1;
}

.chart-column {
    flex: 1;
    height: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: flex-end;
    min-width: 35px;
}

.bar-area {
    width: 100%;
    height: 225px;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    gap: 4px;
}

.bar {
    width: 75%;
    border-radius: 6px 6px 0 0;
    background: #0d9488;
    position: relative;
}

.bar.income {
    background: #0d9488;
    width: 40%;
}

.bar.expense {
    background: #f87171;
    width: 40%;
}

.bar:hover {
    opacity: 0.8;
}

.month-label {
    font-size: 12px;
    font-weight: bold;
    color: #64748b;
    margin: 10px 0;
}

.legend {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 15px;
    color: #475569;
    font-size: 14px;
}

.dot {
    display: inline-block;
    width: 12px;
    height: 12px;
    border-radius: 3px;
    margin-right: 5px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
}

th {
    background: #edf5f5;
    color: #28565b;
    text-align: left;
    padding: 14px;
    white-space: nowrap;
}

td {
    padding: 14px;
    border-bottom: 1px solid #e5e7eb;
}

tr:hover {
    background: #f8fafc;
}

.total-row {
    background: #f0fdfa;
    font-weight: bold;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #64748b;
}

.insight {
    padding: 15px;
    border-radius: 10px;
    background: #f0fdfa;
    color: #115e59;
    margin-bottom: 22px;
    line-height: 1.6;
}

@media(max-width: 900px) {
    .main-content {
        margin-left: 0;
        padding: 18px;
    }
}

@media print {

    .tabs, .filter-panel {
        display: none;
    }

    .main-content {
        margin-left: 0;
    }
}

</style>

</head>

<body>

<?php include "sidebar.php"; ?>

<main class="main-content">

<h1>Financial Reports</h1>

<p class="subtitle">
    Review your spending, income and financial performance.
</p>

<div class="tabs">

    <a class="tab <?= $mode === 'monthly' ? 'active' : '' ?>"
       href="?mode=monthly&month=<?= reportEscape($month) ?>">

        Monthly Report

    </a>

    <a class="tab <?= $mode === 'yearly' ? 'active' : '' ?>"
       href="?mode=yearly&year=<?= reportEscape($year) ?>">

        Yearly Report

    </a>

</div>

<?php if ($mode === "yearly"): ?>

<!-- ================= YEARLY REPORT ================= -->

<form method="GET" action="reports.php" class="filter-panel">

    <input type="hidden" name="mode" value="yearly">

    <label for="year">
        <strong>Select Year:</strong>
    </label>

    <select name="year" id="year" required>

        <?php
        $currentYear = (int)date("Y");

        $startYear = min($currentYear - 10, (int)$year);
        $endYear = max($currentYear + 5, (int)$year);

        for ($y = $endYear; $y >= $startYear; $y--):
        ?>

            <option value="<?= $y ?>"
                <?= (int)$year === $y ? "selected" : "" ?>>

                <?= $y ?>

            </option>

        <?php endfor; ?>

    </select>

    <button type="submit" class="btn">
        View Yearly Report
    </button>

    <a class="btn download"
       href="reports.php?mode=yearly&year=<?= reportEscape($year) ?>&download=csv">

        Download Yearly CSV

    </a>

</form>

<h2>Yearly Overview — <?= reportEscape($year) ?></h2>

<div class="stats">

    <div class="stat-card">

        <div class="stat-label">Total Yearly Income</div>

        <div class="stat-value green">
            <?= money($yearlyIncome) ?>
        </div>

    </div>

    <div class="stat-card expense">

        <div class="stat-label">Total Yearly Expenses</div>

        <div class="stat-value red">
            <?= money($yearlyExpense) ?>
        </div>

    </div>

    <div class="stat-card balance">

        <div class="stat-label">Yearly Net Balance</div>

        <div class="stat-value <?= $yearlyBalance < 0 ? 'red' : 'purple' ?>">
            <?= money($yearlyBalance) ?>
        </div>

    </div>

    <div class="stat-card average">

        <div class="stat-label">Average Monthly Expense</div>

        <div class="stat-value">
            <?= money($averageExpense) ?>
        </div>

    </div>

</div>

<?php if ($highestExpense > 0): ?>

<div class="insight">

    <strong>Highest Spending Month:</strong>
    <?= reportEscape($highestMonth) ?>

    <br>

    <strong>Amount Spent:</strong>
    <?= money($highestExpense) ?>

</div>

<?php endif; ?>

<!-- Monthly Expense Chart -->

<div class="panel">

    <h2>Month-wise Spending — <?= reportEscape($year) ?></h2>

    <div class="chart-container">

        <div class="chart">

            <?php foreach ($monthlyData as $data): ?>

                <div class="chart-column">

                    <div class="bar-area">

                        <div class="bar"
                             title="<?= reportEscape(
                                 $data['name'] . ': ' .
                                 money($data['expense'])
                             ) ?>"
                             style="height: <?= max(0, ($data['expense'] / $chartMax) * 100) ?>%;">
                        </div>

                    </div>

                    <div class="month-label">
                        <?= substr($data["name"], 0, 3) ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</div>

<!-- Income vs Expense Chart -->

<div class="panel">

    <h2>Monthly Income vs. Expenses — <?= reportEscape($year) ?></h2>

    <div class="legend">

        <span>
            <span class="dot" style="background:#0d9488;"></span>
            Income
        </span>

        <span>
            <span class="dot" style="background:#f87171;"></span>
            Expenses
        </span>

    </div>

    <div class="chart-container">

        <div class="chart">

            <?php foreach ($monthlyData as $data): ?>

                <div class="chart-column">

                    <div class="bar-area">

                        <div class="bar income"
                             title="<?= reportEscape(
                                 $data['name'] . ' Income: ' .
                                 money($data['income'])
                             ) ?>"
                             style="height: <?= max(0, ($data['income'] / $chartMax) * 100) ?>%;">
                        </div>

                        <div class="bar expense"
                             title="<?= reportEscape(
                                 $data['name'] . ' Expenses: ' .
                                 money($data['expense'])
                             ) ?>"
                             style="height: <?= max(0, ($data['expense'] / $chartMax) * 100) ?>%;">
                        </div>

                    </div>

                    <div class="month-label">
                        <?= substr($data["name"], 0, 3) ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    </div>

</div>

<!-- Yearly Breakdown -->

<div class="panel">

    <h2>Monthly Financial Breakdown — <?= reportEscape($year) ?></h2>

    <div class="table-wrap">

        <table>

            <thead>

                <tr>
                    <th>Month</th>
                    <th>Income</th>
                    <th>Expenses</th>
                    <th>Net Balance</th>
                </tr>

            </thead>

            <tbody>

                <?php foreach ($monthlyData as $data): ?>

                    <tr>

                        <td>
                            <?= reportEscape($data["name"]) ?>
                        </td>

                        <td class="green">
                            <?= money($data["income"]) ?>
                        </td>

                        <td class="red">
                            <?= money($data["expense"]) ?>
                        </td>

                        <td class="<?= $data['balance'] < 0 ? 'red' : 'green' ?>">
                            <?= money($data["balance"]) ?>
                        </td>

                    </tr>

                <?php endforeach; ?>

                <tr class="total-row">

                    <td>Yearly Total</td>

                    <td class="green">
                        <?= money($yearlyIncome) ?>
                    </td>

                    <td class="red">
                        <?= money($yearlyExpense) ?>
                    </td>

                    <td class="<?= $yearlyBalance < 0 ? 'red' : 'green' ?>">
                        <?= money($yearlyBalance) ?>
                    </td>

                </tr>

            </tbody>

        </table>

    </div>

</div>

<?php else: ?>

<!-- ================= MONTHLY REPORT ================= -->

<form method="GET" action="reports.php" class="filter-panel">

    <input type="hidden" name="mode" value="monthly">

    <label for="month">
        <strong>Select Month:</strong>
    </label>

    <input type="month"
           id="month"
           name="month"
           value="<?= reportEscape($month) ?>"
           required>

    <button type="submit" class="btn">
        View Monthly Report
    </button>

    <a class="btn download"
       href="reports.php?mode=monthly&month=<?= reportEscape($month) ?>&download=csv">

        Download Monthly CSV

    </a>

</form>

<h2>
    Monthly Overview —
    <?= date("F Y", strtotime($monthStart)) ?>
</h2>

<div class="stats">

    <div class="stat-card">

        <div class="stat-label">Monthly Income</div>

        <div class="stat-value green">
            <?= money($monthlyIncome) ?>
        </div>

    </div>

    <div class="stat-card expense">

        <div class="stat-label">Monthly Expenses</div>

        <div class="stat-value red">
            <?= money($monthlyExpense) ?>
        </div>

    </div>

    <div class="stat-card balance">

        <div class="stat-label">Available Balance</div>

        <div class="stat-value <?= $monthlyBalance < 0 ? 'red' : 'purple' ?>">
            <?= money($monthlyBalance) ?>
        </div>

    </div>

</div>

<div class="panel">

    <h2>Category-wise Spending</h2>

    <?php if (empty($categories)): ?>

        <div class="empty">
            No expenses recorded for this month.
        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Category</th>
                        <th>Total Expense</th>
                        <th>Percentage</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($categories as $category): ?>

                        <tr>

                            <td>
                                <?= reportEscape($category["category"]) ?>
                            </td>

                            <td>
                                <?= money($category["total"]) ?>
                            </td>

                            <td>

                                <?= $monthlyExpense > 0
                                    ? number_format(
                                        ($category["total"] / $monthlyExpense) * 100,
                                        1
                                      )
                                    : 0 ?>%

                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<div class="panel">

    <h2>Expense Transactions</h2>

    <?php if (empty($transactions)): ?>

        <div class="empty">
            No transactions found for this month.
        </div>

    <?php else: ?>

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>Date</th>
                        <th>Title</th>
                        <th>Category</th>
                        <th>Amount</th>
                    </tr>

                </thead>

                <tbody>

                    <?php foreach ($transactions as $transaction): ?>

                        <tr>

                            <td>
                                <?= reportEscape($transaction["expense_date"]) ?>
                            </td>

                            <td>
                                <?= reportEscape($transaction["title"]) ?>
                            </td>

                            <td>
                                <?= reportEscape($transaction["category"]) ?>
                            </td>

                            <td class="red">
                                <?= money($transaction["amount"]) ?>
                            </td>

                        </tr>

                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>

    <?php endif; ?>

</div>

<?php endif; ?>

</main>

</body>
</html>