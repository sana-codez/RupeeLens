RupeeLens – Smart Expense Tracker

RupeeLens is a full-stack personal finance management web application designed to help users track expenses, manage income, set monthly budgets, and analyse their financial activities through interactive reports.

Features

User registration and login

Secure password hashing and session-based authentication

Interactive financial dashboard

Add, edit, delete, and search expenses

Income management

Monthly budget planning

Budget overspending warnings

Category-wise expense analysis

Monthly and yearly financial reports

CSV report downloads

User profile management

Change password functionality

Responsive user interface

Technology Stack

Frontend: HTML, CSS, JavaScript

Backend: PHP

Database: MySQL

Database Connectivity: PDO

Local Development Server: XAMPP

Project Structure

RupeeLens/
│
├── assets/
│   ├── css/
│   ├── js/
│   └── images/
│
├── config/
│   ├── db.example.php
│   └── db.php (created locally)
│
├── database/
│   └── expensewise_db.sql
│
├── screenshots/
│   ├── login.png
│   ├── register.png
│   ├── expenses-overview.png
│   ├── add-expense.png
│   ├── income-overview.png
│   ├── add-income.png
│   ├── reports-overview.png
│   │
│   ├── dashboard/
│   │   ├── dashboard-overview.png
│   │   └── dashboard-details.png
│   │
│   ├── budget/
│   │   ├── budget-overview.png
│   │   └── budget-details.png
│   │
│   ├── yearly-reports/
│   │   ├── yearly-overview.png
│   │   ├── yearly-chart.png
│   │   └── yearly-category-breakdown.png
│   │
│   └── profile/
│       ├── profile.png
│       └── change-password.png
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

Installation and Setup

Prerequisites

Before running the project, install:

XAMPP

PHP

MySQL

Web browser

Git

Step 1: Clone the Repository

Open your terminal and execute:

git clone https://github.com/sana-codez/RupeeLens.git

Step 2: Move the Project

Place the cloned RupeeLens folder inside the XAMPP htdocs directory.

Step 3: Start XAMPP

Open the XAMPP Control Panel.

Start Apache.

Start MySQL.

Step 4: Create the Database

Open phpMyAdmin at http://localhost/phpmyadmin/.

Create a database named expensewise_db.

Select the newly created database.

Import the SQL file located at database/expensewise_db.sql.

Step 5: Configure Database Connection

Open the config folder.

Copy db.example.php.

Rename the copied file to db.php.

Open db.php and configure your database credentials.

For a default XAMPP installation, the database settings are generally:

Host: localhost

Database: expensewise_db

Username: root

Password: Empty (default XAMPP configuration)

Step 6: Run the Application

Open your browser and visit:

http://localhost/RupeeLens/

Register a new account and start using RupeeLens.

Database Tables

The application uses the following MySQL tables:

users: Stores registered user information.

expenses: Stores users' expense records.

income: Stores users' income records.

budgets: Stores monthly budget information.

Application Screenshots

1. Authentication

Login Page

![Login Page](screenshots/login.png)

Registration Page

![Registration Page](screenshots/register.png)

2. Dashboard

Dashboard Overview

![Dashboard Overview](screenshots/dashboard/dashboard-overview.png)

Dashboard Details

![Dashboard Details](screenshots/dashboard/dashboard-details.png)

3. Expense Management

Expenses Overview

![Expenses Overview](screenshots/expenses-overview.png)

Add Expense

![Add Expense](screenshots/add-expense.png)

4. Income Management

Income Overview

![Income Overview](screenshots/income-overview.png)

Add Income

![Add Income](screenshots/add-income.png)

5. Budget Management

Budget Overview

![Budget Overview](screenshots/budget/budget-overview.png)

Budget Details

![Budget Details](screenshots/budget/budget-details.png)

6. Financial Reports

Reports Overview

![Reports Overview](screenshots/reports-overview.png)

Yearly Report Overview

![Yearly Report Overview](screenshots/yearly-reports/yearly-overview.png)

Yearly Financial Chart

![Yearly Financial Chart](screenshots/yearly-reports/yearly-chart.png)

Yearly Breakdown

![Yearly Category Breakdown](screenshots/yearly-reports/yearly-category-breakdown.png)

7. Profile Management

User Profile

![User Profile](screenshots/profile/profile.png)

Change Password

![Change Password](screenshots/profile/change-password.png)

Future Improvements

Recurring expense tracking

Financial forecasting

Automated budget notifications

Mobile application support

Author

Sana Badager

