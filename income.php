<?php
session_start();
require_once "config/db.php";

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION["user_id"];
$error = "";
$edit_id = 0;
$income = null;

function incomeEscape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function incomeValidDate($date) {
    if (!is_string($date)) {
        return false;
    }

    $d = DateTime::createFromFormat("!Y-m-d", $date);
    return $d && $d->format("Y-m-d") === $date;
}

if (!isset($_SESSION["income_token"])) {
    $_SESSION["income_token"] = bin2hex(random_bytes(32));
}

// Handle Add, Update and Delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    if (!is_string($_POST["token"] ?? null) ||
        !hash_equals($_SESSION["income_token"], $_POST["token"])) {

        $error = "Invalid form. Refresh and try again.";

    } elseif ($action === "delete") {

        $id = filter_var(
            $_POST["income_id"] ?? 0,
            FILTER_VALIDATE_INT
        );

        if ($id && $id > 0) {

            $stmt = $pdo->prepare(
                "DELETE FROM income
                 WHERE income_id = ? AND user_id = ?"
            );

            $stmt->execute([$id, $user_id]);

            if ($stmt->rowCount() > 0) {
                header("Location: income.php?deleted=1");
                exit;
            }

            $error = "Income record not found.";

        } else {
            $error = "Invalid income ID.";
        }

    } elseif ($action === "add" || $action === "update") {

        $source = trim($_POST["source"] ?? "");
        $amount = $_POST["amount"] ?? "";
        $date = $_POST["income_date"] ?? "";

        if ($action === "update") {
            $edit_id = filter_var(
                $_POST["income_id"] ?? 0,
                FILTER_VALIDATE_INT
            ) ?: 0;
        }

        if ($source === "" || strlen($source) > 150) {
            $error = "Enter a valid income source.";

        } elseif (!is_numeric($amount) ||
                  $amount <= 0 || $amount > 9999999999.99) {
            $error = "Enter a valid positive amount.";

        } elseif (!incomeValidDate($date)) {
            $error = "Select a valid income date.";

        } elseif ($action === "update" && $edit_id <= 0) {
            $error = "Invalid income ID.";

        } else {

            if ($action === "add") {

                $stmt = $pdo->prepare(
                    "INSERT INTO income
                     (user_id, source, amount, income_date)
                     VALUES (?, ?, ?, ?)"
                );

                $stmt->execute([
                    $user_id, $source, $amount, $date
                ]);

                header("Location: income.php?added=1");
                exit;

            } else {

                $stmt = $pdo->prepare(
                    "UPDATE income
                     SET source = ?, amount = ?, income_date = ?
                     WHERE income_id = ? AND user_id = ?"
                );

                $stmt->execute([
                    $source, $amount, $date,
                    $edit_id, $user_id
                ]);

                header("Location: income.php?updated=1");
                exit;
            }
        }

        $income = [
            "source" => $source,
            "amount" => $amount,
            "income_date" => $date
        ];
    }
}

// Retrieve income for editing
if ($_SERVER["REQUEST_METHOD"] === "GET" &&
    isset($_GET["edit"])) {

    $edit_id = filter_var(
        $_GET["edit"],
        FILTER_VALIDATE_INT
    ) ?: 0;

    $stmt = $pdo->prepare(
        "SELECT * FROM income
         WHERE income_id = ? AND user_id = ?"
    );

    $stmt->execute([$edit_id, $user_id]);
    $income = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$income) {
        $error = "Income record not found.";
        $edit_id = 0;
    }
}

// Search and Filter
$search = trim($_GET["search"] ?? "");
$filter_date = $_GET["date"] ?? "";

$sql = "SELECT income_id, source, amount, income_date
        FROM income WHERE user_id = ?";

$params = [$user_id];

if ($search !== "") {
    $sql .= " AND source LIKE ?";
    $params[] = "%" . $search . "%";
}

if ($filter_date !== "" && incomeValidDate($filter_date)) {
    $sql .= " AND income_date = ?";
    $params[] = $filter_date;
}

$sql .= " ORDER BY income_date DESC, income_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$income_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_income = 0;

foreach ($income_records as $record) {
    $total_income += $record["amount"];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Income | RupeeLens</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">

    <style>

        /* =========================
           SIDEBAR LAYOUT FIX
        ========================= */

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

        /* =========================
           HEADER
        ========================= */

        .dashboard-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        /* =========================
           FILTER FORM
        ========================= */

        .filter-form {
            display: grid;
            grid-template-columns: repeat(
                auto-fit, minmax(150px, 1fr)
            );
            gap: 12px;
            align-items: end;
            margin-bottom: 20px;
        }

        .filter-form input {
            width: 100%;
            box-sizing: border-box;
        }

        /* =========================
           ACTION BUTTONS
        ========================= */

        .action-buttons {
            display: flex;
            gap: 8px;
            align-items: center;
            flex-wrap: wrap;
        }

        .edit-btn,
        .delete-btn,
        .reset-btn,
        .cancel-btn {
            display: inline-block;
            padding: 8px 14px;
            border: none;
            border-radius: 6px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .edit-btn {
            background: #dbeafe;
            color: #1e40af;
        }

        .delete-btn {
            background: #fee2e2;
            color: #b91c1c;
        }

        .reset-btn,
        .cancel-btn {
            background: #e5e7eb;
            color: #374151;
        }

        /* =========================
           ALERTS
        ========================= */

        .success,
        .alert {
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .alert {
            background: #fee2e2;
            color: #991b1b;
        }

        /* =========================
           TOTAL SUMMARY
        ========================= */

        .total-summary {
            margin: 15px 0;
            font-weight: bold;
            color: #0f766e;
        }

        /* =========================
           TABLE RESPONSIVENESS
        ========================= */

        .table-wrapper {
            overflow-x: auto;
        }

        .action-buttons form {
            margin: 0;
        }

    </style>
</head>

<body class="dashboard-body">

<div class="dashboard-layout">

    <?php include "sidebar.php"; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">

            <div>
                <h1>Income Management</h1>
                <p>Record and manage your income sources.</p>
            </div>

        </header>

        <?php if ($error !== ""): ?>

            <div class="alert">
                <?= incomeEscape($error) ?>
            </div>

        <?php endif; ?>

        <?php if (isset($_GET["added"])): ?>

            <div class="success">
                Income added successfully.
            </div>

        <?php endif; ?>

        <?php if (isset($_GET["updated"])): ?>

            <div class="success">
                Income updated successfully.
            </div>

        <?php endif; ?>

        <?php if (isset($_GET["deleted"])): ?>

            <div class="success">
                Income deleted successfully.
            </div>

        <?php endif; ?>

        <!-- Add or Edit Income -->

        <section class="dashboard-section">

            <h2>
                <?= $edit_id > 0 ? "Edit Income" : "Add Income" ?>
            </h2>

            <form method="POST" action="income.php">

                <input type="hidden" name="token"
                       value="<?= incomeEscape(
                           $_SESSION["income_token"]
                       ) ?>">

                <input type="hidden" name="action"
                       value="<?= $edit_id > 0 ? 'update' : 'add' ?>">

                <?php if ($edit_id > 0): ?>

                    <input type="hidden" name="income_id"
                           value="<?= $edit_id ?>">

                <?php endif; ?>

                <label for="source">Income Source</label>

                <input type="text"
                       id="source"
                       name="source"
                       placeholder="Example: Salary, Internship, Pocket Money"
                       maxlength="150"
                       value="<?= incomeEscape(
                           $income["source"] ?? ""
                       ) ?>"
                       required>

                <label for="amount">Amount (₹)</label>

                <input type="number"
                       id="amount"
                       name="amount"
                       min="0.01"
                       max="9999999999.99"
                       step="0.01"
                       value="<?= incomeEscape(
                           $income["amount"] ?? ""
                       ) ?>"
                       required>

                <label for="income_date">Income Date</label>

                <input type="date"
                       id="income_date"
                       name="income_date"
                       value="<?= incomeEscape(
                           $income["income_date"] ?? date("Y-m-d")
                       ) ?>"
                       required>

                <button type="submit">
                    <?= $edit_id > 0 ? "Update Income" : "Add Income" ?>
                </button>

                <?php if ($edit_id > 0): ?>

                    <a href="income.php" class="cancel-btn">
                        Cancel
                    </a>

                <?php endif; ?>

            </form>

        </section>

        <!-- Income History -->

        <section class="dashboard-section">

            <h2>Income History</h2>

            <form method="GET"
                  action="income.php"
                  class="filter-form">

                <div>

                    <label for="search">Search Source</label>

                    <input type="text"
                           id="search"
                           name="search"
                           placeholder="Search income"
                           value="<?= incomeEscape($search) ?>">

                </div>

                <div>

                    <label for="date">Date</label>

                    <input type="date"
                           id="date"
                           name="date"
                           value="<?= incomeEscape($filter_date) ?>">

                </div>

                <div class="action-buttons">

                    <button type="submit">
                        Filter
                    </button>

                    <a href="income.php" class="reset-btn">
                        Reset
                    </a>

                </div>

            </form>

            <div class="total-summary">

                Total Income:
                ₹<?= number_format($total_income, 2) ?>

                (<?= count($income_records) ?> records)

            </div>

            <div class="table-wrapper">

                <table class="transaction-table">

                    <thead>

                        <tr>
                            <th>Source</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php if (!$income_records): ?>

                            <tr>
                                <td colspan="4">
                                    No income records found.
                                </td>
                            </tr>

                        <?php endif; ?>

                        <?php foreach ($income_records as $row): ?>

                            <tr>

                                <td>
                                    <?= incomeEscape($row["source"]) ?>
                                </td>

                                <td>
                                    ₹<?= number_format(
                                        $row["amount"], 2
                                    ) ?>
                                </td>

                                <td>
                                    <?= incomeEscape(
                                        $row["income_date"]
                                    ) ?>
                                </td>

                                <td>

                                    <div class="action-buttons">

                                        <a class="edit-btn"
                                           href="income.php?edit=<?= (int)$row["income_id"] ?>">

                                            Edit

                                        </a>

                                        <form method="POST"
                                              action="income.php"
                                              onsubmit="return confirm('Delete this income record?');">

                                            <input type="hidden"
                                                   name="token"
                                                   value="<?= incomeEscape(
                                                       $_SESSION["income_token"]
                                                   ) ?>">

                                            <input type="hidden"
                                                   name="action"
                                                   value="delete">

                                            <input type="hidden"
                                                   name="income_id"
                                                   value="<?= (int)$row["income_id"] ?>">

                                            <button type="submit"
                                                    class="delete-btn">
                                                Delete
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </section>

    </main>

</div>

</body>
</html>