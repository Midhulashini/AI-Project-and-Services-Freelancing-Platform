<?php

/**
 * NEXORA - Seed User Accounts
 *
 * Creates login accounts for existing Admin,
 * Client and Freelancer records.
 *
 * SAFETY:
 * - CLI execution only.
 * - Local environment only.
 * - Requires explicit confirmation.
 * - Never accepts passwords as command-line arguments.
 * - Hashes passwords before storing them.
 */

if (PHP_SAPI !== "cli") {
    http_response_code(403);
    exit("Access denied. CLI execution only.\n");
}

// Load database configuration
require_once __DIR__ . "/../config/database.php";

// Prevent accidental execution against production
if (
    !isset($config["environment"]) ||
    $config["environment"] !== "local"
) {
    exit("ERROR: Account seeding is allowed only in the local environment.\n");
}

// Require explicit confirmation
if (!in_array("--confirm-local", $argv, true)) {
    exit(
        "Account seeding requires explicit confirmation.\n" .
        "Run: php seed-accounts.php --confirm-local\n"
    );
}

// Ask for password interactively
echo "Enter a temporary password for the new accounts (minimum 12 characters): ";

$password = trim(fgets(STDIN));

if (strlen($password) < 12) {
    exit("ERROR: Password must contain at least 12 characters.\n");
}

// Hash password
$hash = password_hash($password, PASSWORD_DEFAULT);

if ($hash === false) {
    exit("ERROR: Password hashing failed.\n");
}

// Clear plaintext password variable
unset($password);

// Fixed, trusted table and column names
$groups = [
    ["Admin", "Admin", "AdminID"],
    ["Client", "Client", "ClientID"],
    ["Freelancer", "Freelancer", "FreelancerID"]
];

echo "\nStarting local account seeding...\n";

foreach ($groups as [$role, $table, $idCol]) {

    $sql = "
        SELECT
            t.$idCol AS ID,
            t.Email
        FROM dbo.$table t
        WHERE NOT EXISTS (
            SELECT 1
            FROM dbo.UserAccount u
            WHERE u.$idCol = t.$idCol
        )
        AND NOT EXISTS (
            SELECT 1
            FROM dbo.UserAccount u2
            WHERE u2.Email = t.Email
        )
    ";

    $stmt = sqlsrv_query($conn, $sql);

    if ($stmt === false) {
        error_log(
            "Account seeding query failed for role: " . $role
        );

        exit("ERROR: Database query failed. Check server logs.\n");
    }

    $rows = [];

    while ($row = sqlsrv_fetch_array(
        $stmt,
        SQLSRV_FETCH_ASSOC
    )) {
        $rows[] = $row;
    }

    sqlsrv_free_stmt($stmt);

    $created = 0;

    foreach ($rows as $row) {

        $insertSql = "
            INSERT INTO dbo.UserAccount
            (
                Email,
                PasswordHash,
                Role,
                $idCol
            )
            VALUES (?, ?, ?, ?)
        ";

        $insertStmt = sqlsrv_query(
            $conn,
            $insertSql,
            [
                $row["Email"],
                $hash,
                $role,
                $row["ID"]
            ]
        );

        if ($insertStmt === false) {

            error_log(
                "Account insertion failed for role: " .
                $role
            );

            echo "Could not create one account for role: $role\n";

            continue;
        }

        sqlsrv_free_stmt($insertStmt);

        $created++;
    }

    echo "$role: $created account(s) created.\n";
}

sqlsrv_close($conn);

echo "\nAccount seeding completed.\n";
echo "Use the temporary password and change it after login.\n";

?>

