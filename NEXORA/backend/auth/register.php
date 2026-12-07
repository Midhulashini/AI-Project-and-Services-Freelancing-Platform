<?php

header("Content-Type: application/json");

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);

    exit;

}

$data = json_decode(file_get_contents("php://input"), true);

$name = trim($data["name"] ?? "");
$email = trim($data["email"] ?? "");
$phone = trim($data["phone"] ?? "");
$password = $data["password"] ?? "";
$experience = $data["experience"] ?? "";
$portfolio = trim($data["portfolio"] ?? "");

$role = $data["role"] ?? "";


// Validate required information

if (
    $name === "" ||
    $email === "" ||
    $password === "" ||
    !in_array($role, ["Freelancer", "Client"], true)
) {

    echo json_encode([
        "success" => false,
        "message" => "Please complete all required fields."
    ]);

    exit;

}


// Validate email

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

    echo json_encode([
        "success" => false,
        "message" => "Invalid email address."
    ]);

    exit;

}


// Password validation

if (strlen($password) < 8) {

    echo json_encode([
        "success" => false,
        "message" => "Password must contain at least 8 characters."
    ]);

    exit;

}


// Hash password

$passwordHash = password_hash(
    $password,
    PASSWORD_DEFAULT
);


// Check existing email

$checkSql = "SELECT UserID FROM UserAccount WHERE Email = ?";

$checkStmt = sqlsrv_query($conn, $checkSql, [$email]);

if ($checkStmt === false) {

    echo json_encode([
        "success" => false,
        "message" => "Unable to check account."
    ]);

    exit;

}

if (sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC)) {

    echo json_encode([
        "success" => false,
        "message" => "This email is already registered."
    ]);

    exit;

}


// Start transaction

sqlsrv_begin_transaction($conn);


try {

    if ($role === "Freelancer") {

        $sql = "
            INSERT INTO Freelancer
            (Name, Email, Phone, Experience, PortfoliURL)
            OUTPUT INSERTED.FreelancerID
            VALUES (?, ?, ?, ?, ?)
        ";

        $params = [
            $name,
            $email,
            $phone,
            $experience,
            $portfolio
        ];

    } else {

        $company = trim($data["companyName"] ?? "");

        if ($company === "") {
            throw new Exception("Company name is required.");
        }

        $sql = "
            INSERT INTO Client
            (Name, Email, Phone, OrganizationName)
            OUTPUT INSERTED.ClientID
            VALUES (?, ?, ?, ?)
        ";

        $params = [
            $name,
            $email,
            $phone,
            $company
        ];

    }


    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt === false) {
        throw new Exception("Unable to create user profile.");
    }

    $profile = sqlsrv_fetch_array(
        $stmt,
        SQLSRV_FETCH_ASSOC
    );


    if ($role === "Freelancer") {

        $freelancerID = $profile["FreelancerID"];

        $accountSql = "
            INSERT INTO UserAccount
            (Email, PasswordHash, Role, FreelancerID)
            VALUES (?, ?, ?, ?)
        ";

        $accountParams = [
            $email,
            $passwordHash,
            $role,
            $freelancerID
        ];

    } else {

        $clientID = $profile["ClientID"];

        $accountSql = "
            INSERT INTO UserAccount
            (Email, PasswordHash, Role, ClientID)
            VALUES (?, ?, ?, ?)
        ";

        $accountParams = [
            $email,
            $passwordHash,
            $role,
            $clientID
        ];

    }


    $accountStmt = sqlsrv_query(
        $conn,
        $accountSql,
        $accountParams
    );

    if ($accountStmt === false) {
        throw new Exception("Unable to create login account.");
    }


    sqlsrv_commit($conn);


    echo json_encode([
        "success" => true,
        "message" => "Registration successful! You can now log in."
    ]);


} catch (Exception $e) {

    sqlsrv_rollback($conn);

    error_log($e->getMessage());

    echo json_encode([
        "success" => false,
        "message" => "Registration failed. Please try again."
    ]);

}

?>