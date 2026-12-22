<?php
$current_page = basename($_SERVER["PHP_SELF"]);
?>

<style>

/* =========================
   GLOBAL SIDEBAR
========================= */

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    width: 260px;
    height: 100vh;

    background: linear-gradient(
        180deg,
        #0f172a,
        #1e293b
    );

    color: white;
    display: flex;
    flex-direction: column;
    padding: 25px 18px;
    box-sizing: border-box;
    z-index: 1000;

    box-shadow: 4px 0 15px rgba(0,0,0,0.12);
}

/* =========================
   BRAND
========================= */

.sidebar .sidebar-brand {
    padding: 5px 8px 25px;
    border-bottom: 1px solid rgba(255,255,255,0.12);
    margin-bottom: 22px;
}

.sidebar .sidebar-brand h2 {
    font-size: 32px;
    font-weight: 800;
    margin: 0 0 8px;

    background: linear-gradient(
        90deg,
        #14b8a6,
        #8b5cf6,
        #14b8a6
    );

    background-size: 200% auto;
    -webkit-background-clip: text;
    background-clip: text;
    -webkit-text-fill-color: transparent;

    animation: brandGradient 4s linear infinite;
}

.sidebar .sidebar-brand p {
    color: #94a3b8;
    font-size: 12px;
    line-height: 1.5;
    margin: 0;
}

/* =========================
   BRAND ANIMATION
========================= */

@keyframes brandGradient {
    0% {
        background-position: 0% center;
    }

    100% {
        background-position: 200% center;
    }
}

/* =========================
   NAVIGATION
========================= */

.sidebar .sidebar-nav {
    display: flex;
    flex-direction: column;
    gap: 9px;
    overflow-y: auto;
    flex: 1;
    min-height: 0;
}

.sidebar .sidebar-nav a {
    display: block;
    padding: 13px 17px;
    color: #cbd5e1;
    text-decoration: none;
    font-size: 16px;
    font-weight: 500;
    border-radius: 9px;
    transition: all 0.25s ease;
}

.sidebar .sidebar-nav a:hover {
    background: rgba(255,255,255,0.09);
    color: white;
}

.sidebar .sidebar-nav a.active {
    background: linear-gradient(
        90deg,
        #0d9488,
        #14b8a6
    );

    color: white;
    font-weight: bold;
    box-shadow: 0 4px 12px rgba(20,184,166,0.25);
}

/* =========================
   LOGOUT
========================= */

.sidebar .sidebar-nav form {
    margin-top: 20px;
    padding-top: 18px;
    border-top: 1px solid rgba(255,255,255,0.12);
}

.sidebar .logout-btn {
    width: 100%;
    padding: 13px 17px;
    border: 1px solid #64748b;
    border-radius: 9px;
    background: transparent;
    color: white;
    font-size: 15px;
    font-weight: bold;
    cursor: pointer;
}

.sidebar .logout-btn:hover {
    background: #dc2626;
}

/* =========================
   DESKTOP CONTENT SPACING
========================= */

@media screen and (min-width: 901px) {

    .main-content,
    .main,
    .content {
        margin-left: 260px !important;
        width: calc(100% - 260px) !important;
        box-sizing: border-box !important;
    }

}

/* =========================
   MOBILE RESPONSIVE
========================= */

@media screen and (max-width: 900px) {

    .sidebar {
        position: relative;
        width: 100%;
        height: auto;
        padding: 15px;
    }

    .sidebar .sidebar-brand {
        margin-bottom: 10px;
        padding-bottom: 12px;
    }

    .sidebar .sidebar-nav {
        flex-direction: row;
        flex-wrap: wrap;
        overflow: visible;
    }

    .sidebar .sidebar-nav a {
        font-size: 14px;
        padding: 10px 12px;
    }

    .sidebar .sidebar-nav form {
        margin: 0;
        padding: 0;
        border: none;
    }

    .main-content,
    .main,
    .content {
        margin-left: 0 !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }

}

/* =========================
   PRINT
========================= */

@media print {
    .sidebar {
        display: none;
    }
}

</style>

<aside class="sidebar">

    <div class="sidebar-brand">
        <h2>RupeeLens</h2>
        <p>See your finances in a clearer light.</p>
    </div>

    <nav class="sidebar-nav">

        <a href="dashboard.php"
           class="<?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            Dashboard
        </a>

        <a href="expenses.php"
           class="<?= $current_page === 'expenses.php' ? 'active' : '' ?>">
            Expenses
        </a>

        <a href="income.php"
           class="<?= $current_page === 'income.php' ? 'active' : '' ?>">
            Income
        </a>

        <a href="budget.php"
           class="<?= $current_page === 'budget.php' ? 'active' : '' ?>">
            Budget
        </a>

        <a href="reports.php"
           class="<?= $current_page === 'reports.php' ? 'active' : '' ?>">
            Reports
        </a>

        <a href="profile.php"
           class="<?= $current_page === 'profile.php' ? 'active' : '' ?>">
            Profile
        </a>

        <form action="logout.php" method="POST">
            <button type="submit" class="logout-btn">
                Logout
            </button>
        </form>

    </nav>

</aside>