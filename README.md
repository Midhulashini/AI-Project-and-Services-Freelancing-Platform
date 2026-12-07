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

## Project structure
```
NEXORA/
├── *.html, css/, js/, images/   Frontend pages
└── backend/
    ├── auth/        register, login, logout, session check
    ├── freelancer/  profile, skills, services, proposals, earnings, reviews
    ├── client/      projects, proposals, assignments, payments, reviews
    ├── admin/       users, skills, services, projects, payments, disputes, reports
    ├── shared/      common functions and lookups
    ├── config/      database connection (config.example.php)
    └── tools/       seed-accounts.php (local test accounts)
nexora_db.sql        Database script used by the backend
IMR_Project.sql      Original database design script
```

## Requirements
- PHP with the **Microsoft Drivers for PHP for SQL Server** (`sqlsrv` extension) enabled
- **Microsoft ODBC Driver for SQL Server** (version 17 or 18)
- Microsoft SQL Server with **SQL Server Authentication** enabled (the backend connects with a username and password)
- A local web server that runs PHP, for example XAMPP (Apache)

## How to run
1. **Create the database.** Open `nexora_db.sql` in SQL Server Management Studio and run it on a new server. It creates `FreelancingDB`, all tables, sample data, triggers, functions, views and procedures. Run it once; it fails if `FreelancingDB` already exists.
2. **Add your database login.** Copy `NEXORA/backend/config/config.example.php` to `NEXORA/backend/config/config.local.php` and enter your own SQL Server name, username and password. Keep `"environment" => "local"`. Never upload `config.local.php` to GitHub.
3. **Create test accounts (optional).** Run:
   `php NEXORA/backend/tools/seed-accounts.php --confirm-local`
   The script asks for a password and creates test accounts for Admin, Client and Freelancer. It only runs in the local environment.
4. **Start the site.** Put the `NEXORA` folder in your web server folder (for example `htdocs` in XAMPP), start Apache, and open `http://localhost/NEXORA/login.html`.

## Database scripts
- `nexora_db.sql` is the script to use. It adds the `UserAccount` and `Dispute` tables, profile and rating columns, CHECK/UNIQUE constraints, indexes, triggers, functions, views and stored procedures on top of the original design.
- `IMR_Project.sql` is the original design script and is kept for reference. Do not run both on the same server.

## Troubleshooting
- **"Server setup missing":** `config.local.php` does not exist yet.
- **"Database connection failed":** check the server name, username and password, that SQL Server Authentication is enabled, and that the `sqlsrv` extension is turned on in `php.ini`. The details are written to the PHP error log.
- **Pages show no data:** open the site through `http://localhost/...`, not by double-clicking the HTML file.
