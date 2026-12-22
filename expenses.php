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
$edit_expense = null;

$categories = [
    "Food", "Transport", "Shopping",
    "Education", "Bills", "Other"
];

function escape($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function validDate($date) {
    if (!is_string($date)) {
        return false;
    }

    $d = DateTime::createFromFormat("!Y-m-d", $date);
    return $d && $d->format("Y-m-d") === $date;
}

if (!isset($_SESSION["expense_token"])) {
    $_SESSION["expense_token"] = bin2hex(random_bytes(32));
}

// Handle Add, Update and Delete
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $action = $_POST["action"] ?? "";

    if (!is_string($_POST["token"] ?? null) ||
        !hash_equals($_SESSION["expense_token"], $_POST["token"])) {

        $error = "Invalid form. Refresh the page and try again.";

    } elseif ($action === "delete") {

        $id = filter_var(
            $_POST["expense_id"] ?? 0,
            FILTER_VALIDATE_INT
        );

        if ($id && $id > 0) {

            $stmt = $pdo->prepare(
                "DELETE FROM expenses
                 WHERE expense_id = ? AND user_id = ?"
            );

            $stmt->execute([$id, $user_id]);

            if ($stmt->rowCount() > 0) {
                header("Location: expenses.php?deleted=1");
                exit;
            }

            $error = "Expense not found.";

        } else {
            $error = "Invalid expense ID.";
        }

    } elseif ($action === "add" || $action === "update") {

        $title = trim($_POST["title"] ?? "");
        $amount = $_POST["amount"] ?? "";
        $category = $_POST["category"] ?? "";
        $date = $_POST["expense_date"] ?? "";
        $description = trim($_POST["description"] ?? "");

        if ($action === "update") {
            $edit_id = filter_var(
                $_POST["expense_id"] ?? 0,
                FILTER_VALIDATE_INT
            ) ?: 0;
        }

        if ($title === "" || strlen($title) > 150) {
            $error = "Enter a title of up to 150 characters.";

        } elseif (!is_numeric($amount) ||
                  $amount <= 0 || $amount > 9999999999.99) {
            $error = "Enter a valid positive amount.";

        } elseif (!in_array($category, $categories, true)) {
            $error = "Select a valid category.";

        } elseif (!validDate($date)) {
            $error = "Select a valid date.";

        } elseif (strlen($description) > 500) {
            $error = "Description cannot exceed 500 characters.";

        } elseif ($action === "update" && $edit_id <= 0) {
            $error = "Invalid expense ID.";

        } else {

            if ($action === "add") {

                $stmt = $pdo->prepare(
                    "INSERT INTO expenses
                     (user_id, title, amount, category,
                      expense_date, description)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->execute([
                    $user_id, $title, $amount,
                    $category, $date, $description
                ]);

                header("Location: expenses.php?added=1");
                exit;

            } else {

                $stmt = $pdo->prepare(
                    "UPDATE expenses
                     SET title = ?, amount = ?, category = ?,
                         expense_date = ?, description = ?
                     WHERE expense_id = ? AND user_id = ?"
                );

                $stmt->execute([
                    $title, $amount, $category, $date,
                    $description, $edit_id, $user_id
                ]);

                header("Location: expenses.php?updated=1");
                exit;
            }
        }

        $edit_expense = [
            "title" => $title,
            "amount" => $amount,
            "category" => $category,
            "expense_date" => $date,
            "description" => $description
        ];
    }
}

// Retrieve expense for editing
if ($_SERVER["REQUEST_METHOD"] === "GET" &&
    isset($_GET["edit"])) {

    $edit_id = filter_var(
        $_GET["edit"],
        FILTER_VALIDATE_INT
    ) ?: 0;

    $stmt = $pdo->prepare(
        "SELECT * FROM expenses
         WHERE expense_id = ? AND user_id = ?"
    );

    $stmt->execute([$edit_id, $user_id]);
    $edit_expense = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$edit_expense) {
        $error = "Expense not found.";
        $edit_id = 0;
    }
}

// Search and Filter
$search = trim($_GET["search"] ?? "");
$filter_category = $_GET["category"] ?? "";
$filter_date = $_GET["date"] ?? "";

$sql = "SELECT expense_id, title, amount, category,
               expense_date, description
        FROM expenses WHERE user_id = ?";

$params = [$user_id];

if ($search !== "") {
    $sql .= " AND title LIKE ?";
    $params[] = "%" . $search . "%";
}

if (in_array($filter_category, $categories, true)) {
    $sql .= " AND category = ?";
    $params[] = $filter_category;
}

if ($filter_date !== "" && validDate($filter_date)) {
    $sql .= " AND expense_date = ?";
    $params[] = $filter_date;
}

$sql .= " ORDER BY expense_date DESC, expense_id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$expenses = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_expenses = 0;

foreach ($expenses as $row) {
    $total_expenses += $row["amount"];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Expenses | RupeeLens</title>

    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">

    <style>
        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 12px;
            align-items: end;
            margin-bottom: 20px;
        }

        .filter-form input, .filter-form select {
            width: 100%;
            box-sizing: border-box;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        .edit-btn, .delete-btn, .cancel-btn, .reset-btn {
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

        .cancel-btn, .reset-btn {
            background: #e5e7eb;
            color: #374151;
        }

        .total-summary {
            margin: 15px 0;
            font-weight: bold;
            color: #0f766e;
        }

        .success, .alert {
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

        /* Keep the fixed sidebar clear of the expense ledger. */
        body.dashboard-body {
            margin: 0 !important;
            padding: 0 !important;
            display: block !important;
            width: 100% !important;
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

        .dashboard-main .table-wrapper {
            overflow-x: auto;
        }

    </style>
</head>

<body class="dashboard-body">
<div class="dashboard-layout">

    <?php include "sidebar.php"; ?>

    <main class="dashboard-main">

        <header class="dashboard-header">
            <div>
                <h1>Expense Ledger</h1>
                <p>Record and manage your spending.</p>
            </div>
        </header>

        <?php if ($error !== ""): ?>
            <div class="alert"><?= escape($error) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET["added"])): ?>
            <div class="success">Expense added successfully.</div>
        <?php endif; ?>

        <?php if (isset($_GET["updated"])): ?>
            <div class="success">Expense updated successfully.</div>
        <?php endif; ?>

        <?php if (isset($_GET["deleted"])): ?>
            <div class="success">Expense deleted successfully.</div>
        <?php endif; ?>

        <section class="dashboard-section">

            <h2><?= $edit_id > 0 ? "Edit Expense" : "Add Expense" ?></h2>

            <form method="POST" action="expenses.php">

                <input type="hidden" name="token"
                       value="<?= escape($_SESSION["expense_token"]) ?>">

                <input type="hidden" name="action"
                       value="<?= $edit_id > 0 ? 'update' : 'add' ?>">

                <?php if ($edit_id > 0): ?>
                    <input type="hidden" name="expense_id"
                           value="<?= $edit_id ?>">
                <?php endif; ?>

                <label for="title">Expense title</label>
                <input id="title" name="title" type="text"
                       maxlength="150"
                       value="<?= escape($edit_expense["title"] ?? "") ?>"
                       required>

                <label for="amount">Amount (₹)</label>
                <input id="amount" name="amount" type="number"
                       min="0.01" max="9999999999.99" step="0.01"
                       value="<?= escape($edit_expense["amount"] ?? "") ?>"
                       required>

                <label for="category">Category</label>
                <select id="category" name="category" required>

                    <option value="">Select category</option>

                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= escape($cat) ?>"
                            <?= ($edit_expense["category"] ?? "") === $cat
                                ? "selected" : "" ?>>
                            <?= escape($cat) ?>
                        </option>
                    <?php endforeach; ?>

                </select>

                <label for="expense_date">Date</label>
                <input id="expense_date" name="expense_date"
                       type="date"
                       value="<?= escape(
                           $edit_expense["expense_date"] ?? date("Y-m-d")
                       ) ?>" required>

                <label for="description">Description</label>
                <input id="description" name="description"
                       type="text" maxlength="500"
                       value="<?= escape($edit_expense["description"] ?? "") ?>">

                <button type="submit">
                    <?= $edit_id > 0 ? "Update Expense" : "Add Expense" ?>
                </button>

                <?php if ($edit_id > 0): ?>
                    <a href="expenses.php" class="cancel-btn">Cancel</a>
                <?php endif; ?>

            </form>
        </section>

        <section class="dashboard-section">

            <h2>Expense History</h2>

            <form method="GET" action="expenses.php" class="filter-form">

                <div>
                    <label for="search">Search expense</label>
                    <input type="text" id="search" name="search"
                           placeholder="Search by title"
                           value="<?= escape($search) ?>">
                </div>

                <div>
                    <label for="filter_category">Category</label>
                    <select id="filter_category" name="category">

                        <option value="">All Categories</option>

                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= escape($cat) ?>"
                                <?= $filter_category === $cat ? "selected" : "" ?>>
                                <?= escape($cat) ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label for="filter_date">Date</label>
                    <input type="date" id="filter_date" name="date"
                           value="<?= escape($filter_date) ?>">
                </div>

                <div class="action-buttons">
                    <button type="submit">Filter</button>
                    <a href="expenses.php" class="reset-btn">Reset</a>
                </div>

            </form>

            <div class="total-summary">
                Total Expenses: ₹<?= number_format($total_expenses, 2) ?>
                (<?= count($expenses) ?> records)
            </div>

            <div class="table-wrapper">

                <table class="transaction-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Category</th>
                            <th>Amount</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if (!$expenses): ?>
                            <tr>
                                <td colspan="5">No expenses found.</td>
                            </tr>
                        <?php endif; ?>

                        <?php foreach ($expenses as $row): ?>

                            <tr>
                                <td><?= escape($row["title"]) ?></td>
                                <td><?= escape($row["category"]) ?></td>
                                <td>₹<?= number_format($row["amount"], 2) ?></td>
                                <td><?= escape($row["expense_date"]) ?></td>

                                <td>
                                    <div class="action-buttons">

                                        <a class="edit-btn"
                                           href="expenses.php?edit=<?= (int)$row["expense_id"] ?>">
                                            Edit
                                        </a>

                                        <form method="POST" action="expenses.php"
                                              onsubmit="return confirm('Delete this expense?');">

                                            <input type="hidden" name="token"
                                                   value="<?= escape($_SESSION["expense_token"]) ?>">

                                            <input type="hidden" name="action"
                                                   value="delete">

                                            <input type="hidden" name="expense_id"
                                                   value="<?= (int)$row["expense_id"] ?>">

                                            <button type="submit" class="delete-btn">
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