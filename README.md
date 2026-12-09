# NEXORA – AI Projects and Services Freelancing Platform

A database-driven AI Projects and Services Freelancing Platform designed to connect clients and organizations with freelancers. NEXORA enables clients to post projects, discover skilled freelancers, review proposals and manage project assignments, while freelancers can showcase their skills and offer services.

Originally developed as a database design project, NEXORA has been extended into a web application with an HTML, CSS and JavaScript frontend, a PHP backend, and a Microsoft SQL Server database.

## Team Members

This project was developed collaboratively by six team members, with each member responsible for a specific area of the platform.

| Role | Responsibilities | Team Member |
|---|---|---|
| Team Leader – QA, Documentation and Presentation | Project coordination, quality assurance, testing, documentation and presentation | S.Arrimathungan |
| Database Architect | Database architecture, ER diagram, relational mapping and database structure | Y.Midhulasini |
| SQL Developer | SQL table creation, relationships, constraints and database implementation | R.Dilakshini |
| Advanced SQL Developer | Advanced SQL queries, stored procedures, triggers, functions and views | K.Sabthavy |
| Frontend/UI Developer | User interface design, HTML, CSS, JavaScript and frontend page development | P.L.G.Rajapaksha |
| Backend Developer | PHP backend development, API implementation, authentication and frontend-backend integration | H.D.D.N.Gunasekara |


## Technologies
- **Frontend:** HTML, CSS, JavaScript (Fetch API)
- **Backend:** PHP (JSON API, PHP sessions, `password_hash`)
- **Database:** Microsoft SQL Server (`FreelancingDB`), T-SQL

## Project Structure

```text
NEXORA/
│
├── *.html                 Frontend pages
├── css/
│   └── style.css          Main stylesheet
├── js/
│   ├── api.js             Shared API connection and authentication functions
│   ├── script.js          Main JavaScript functionality
│   ├── my-services.js     Freelancer services functionality
│   └── my-skills.js       Freelancer skills functionality
├── images/                Logos and image assets
│
└── backend/
    ├── auth/              register, login, logout, session check
    │
    ├── freelancer/        dashboard, profile, skills, services,
    │                       projects, proposals, earnings, reviews
    │
    ├── client/            dashboard, projects, proposals, assignments,
    │                       payments, reviews
    │
    ├── admin/             dashboard summary, users, skills, services,
    │                       projects, payments, disputes, reports
    │
    ├── shared/            common functions, database operations,
    │                       lookups and dispute functions
    │
    ├── config/            database connection configuration
    │   ├── config.example.php
    │   ├── config.local.php (local only – do not upload)
    │   └── database.php
    │
    ├── tools/
    │   └── seed-accounts.php   Local test account creation
    │
    └── .gitignore         Backend-specific Git ignore rules

nexora_db.sql              Main SQL Server database script
IMR_Project.sql            Original database design script
README.md                  Project documentation
```

## Requirements

Before running the project, make sure you have:

- Microsoft SQL Server
- SQL Server Management Studio (SSMS)
- PHP
- PHP SQL Server extensions (`sqlsrv` and `pdo_sqlsrv`)
- Microsoft ODBC Driver 17 or 18 for SQL Server
- A local PHP web server (XAMPP or PHP built-in development server)


## How to Run

### Step 1 – Create the Database

1. Open SQL Server Management Studio.
2. Open the `nexora_db.sql` file.
3. Connect to your SQL Server instance.
4. Execute the SQL script.

This script creates the `FreelancingDB` database and its tables, sample data, constraints, triggers, functions, views and stored procedures.

**Important:** Run the script on a SQL Server instance where `FreelancingDB` does not already exist. Run it only once for the initial database setup.

### Step 2 – Configure the Database Connection

1. Navigate to:

   `NEXORA/backend/config/`

2. Make a copy of `config.example.php`.
3. Rename the copied file to `config.local.php`.
4. Open `config.local.php`.
5. Enter your own SQL Server connection details:
   - SQL Server instance name
   - Database name (`FreelancingDB`)
   - SQL Server username
   - SQL Server password

Keep the following setting:

```php
"environment" => "local",
```

### Step 3 – Create Test Accounts (Optional)

To create sample login accounts for Admin, Client and Freelancer, run the following command from the project root directory:

```bash
php NEXORA/backend/tools/seed-accounts.php --confirm-local
```

Follow the instructions to enter a password.

This step is optional and is intended for local development.

### Step 4 – Start the Application

**Option A – Using XAMPP**

1. Place the `NEXORA` folder inside the XAMPP `htdocs` directory.
2. Start Apache.
3. Open the following URL in your browser:

   `http://localhost/NEXORA/login.html`

**Option B – Using PHP Built-in Development Server**

1. Open a terminal in the project root directory.
2. Run:

```bash
php -S localhost:8000
```

3. Open the following URL:

   `http://localhost:8000/NEXORA/login.html`

## Database scripts
- `nexora_db.sql` is the script to use. It adds the `UserAccount` and `Dispute` tables, profile and rating columns, CHECK/UNIQUE constraints, indexes, triggers, functions, views and stored procedures on top of the original design.
- `IMR_Project.sql` is the original design script and is kept for reference. Do not run both on the same server.

## Troubleshooting
- **"Server setup missing":** `config.local.php` does not exist yet.
- **"Database connection failed":** check the server name, username and password, that SQL Server Authentication is enabled, and that the `sqlsrv` extension is turned on in `php.ini`. The details are written to the PHP error log.
- **Pages show no data:** open the site through `http://localhost/...`, not by double-clicking the HTML file.
