# RupeeLens – Smart Expense Tracker

RupeeLens is a full-stack personal finance management
web application that helps users track expenses, manage
income, set monthly budgets and analyse financial reports.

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

## Project Structure

```text
expensewise/
├── assets/
├── config/
│   └── db.example.php
├── database/
│   └── expensewise_db.sql
├── index.php
├── login.php
├── register.php
├── dashboard.php
├── expenses.php
├── income.php
├── budget.php
├── reports.php
├── profile.php
├── sidebar.php
├── .gitignore
└── README.md
```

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

## Future Improvements

- Recurring expense tracking
- Financial forecasting
- Budget notifications
- Mobile application support

## Author

Developed by Sana Badager

## Project Purpose

Developed as a full-stack web development internship submission.