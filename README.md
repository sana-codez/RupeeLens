# RupeeLens – Smart Expense Tracker

RupeeLens is a full-stack personal finance management web application designed to help users track expenses, manage income, set monthly budgets, and analyse their financial activities through interactive reports.

## Features

- User registration and login
- Password hashing and session-based authentication
- Interactive financial dashboard
- Add, edit, delete and search expenses
- Income management
- Monthly budget planning
- Budget overspending warnings
- Category-wise expense analysis
- Monthly and yearly financial reports
- CSV report downloads
- User profile management
- Responsive user interface

## Technology Stack

- Frontend: HTML, CSS, JavaScript
- Backend: PHP
- Database: MySQL
- Database Connectivity: PDO
- Local Server: XAMPP

Project Structure
## Project Structure

<pre>
RupeeLens/
│
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── config/
│   └── db.example.php
│
├── database/
│   └── expensewise_db.sql
│
├── screenshots/
│   ├── login.png
│   ├── register.png
│   ├── dashboard-overview.png
│   ├── dashboard-details.png
│   ├── expenses-overview.png
│   ├── add-expense.png
│   ├── income-overview.png
│   ├── add-income.png
│   ├── budget-overview.png
│   ├── budget-details.png
│   ├── reports-overview.png
│   ├── yearly-overview.png
│   ├── yearly-chart.png
│   ├── yearly-category-breakdown.png
│   ├── profile.png
│   └── change-password.png
│
├── index.php
├── login.php
├── register.php
├── logout.php
├── dashboard.php
├── expenses.php
├── income.php
├── budget.php
├── reports.php
├── profile.php
├── sidebar.php
├── .gitignore
└── README.md
</pre>

## Installation

### Prerequisites

- XAMPP
- PHP
- MySQL
- Web browser

### Step 1: Clone the Repository

```bash
git clone https://github.com/sana-codez/RupeeLens.git
```

### Step 2: Move the Project

Place the project inside the XAMPP htdocs directory.

### Step 3: Create the Database

1. Start Apache and MySQL in XAMPP.
2. Open phpMyAdmin.
3. Create a database named `expensewise_db`.
4. Import `database/expensewise_db.sql`.

### Step 4: Configure Database Connection

1. Open the config folder.
2. Copy `db.example.php`.
3. Rename the copied file to `db.php`.
4. Update the database credentials if required.

### Step 5: Run the Application

Open the following URL in your browser:

http://localhost/RupeeLens/

Register a new account and start using the application.

## Database Tables

- users
- expenses
- income
- budgets


## Application Screenshots

## 1. Authentication

### Login Page

![Login Page](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/login.png)

### Registration Page

![Registration Page](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/register.png)


## 2. Dashboard

### Dashboard Overview

![Dashboard Overview](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/dashboard-overview.png)

### Dashboard Details

![Dashboard Details](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/dashboard-details.png)

## 3. Expense Management

### Expenses Overview

![Expenses Overview](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/expenses-overview.png)

### Add Expense

![Add Expense](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/add-expense.png)

## 4. Income Management

### Income Overview

![Income Overview](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/income-overview.png)

### Add Income

![Add Income](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/add-income.png)

## 5. Budget Management

### Budget Overview

![Budget Overview](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/budget-overview.png)

### Budget Details

![Budget Details](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/budget-details.png)

## 6. Financial Reports

### Reports Overview

![Reports Overview](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/reports-overview.png)

### Yearly Report Overview

![Yearly Report Overview](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/yearly-overview.png)

### Yearly Financial Chart

![Yearly Financial Chart](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/yearly-chart.png)

### Yearly Category Breakdown

![Yearly Category Breakdown](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/yearly-category-breakdown.png)


## 7. Profile Management

### User Profile

![User Profile](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/profile.png)

### Change Password

![Change Password](https://raw.githubusercontent.com/sana-codez/RupeeLens/main/change-password.png)


## Future Improvements

- Recurring expense tracking
- Financial forecasting
- Budget notifications
- Mobile application support

## Author

Developed by Sana Badager
