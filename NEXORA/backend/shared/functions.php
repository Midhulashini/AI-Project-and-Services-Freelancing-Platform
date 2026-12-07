
<?php

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON response header
header("Content-Type: application/json");

// Include database connection
require_once __DIR__ . "/../config/database.php";


//STANDARD JSON RESPONSE

function sendResponse($success, $data = null, $message = "", $status = 200)
{
    http_response_code($status);

    echo json_encode([
        "success" => $success,
        "data" => $data,
        "message" => $message
    ]);

    exit;
}


// GET REQUEST DATA

function getRequestData()
{
    $data = json_decode(file_get_contents("php://input"), true);

    return is_array($data) ? $data : [];
}


//USER ROLE AUTHENTICATION

function requireRole($role)
{
    if (
        !isset($_SESSION["UserID"]) ||
        !isset($_SESSION["Role"]) ||
        $_SESSION["Role"] !== $role
    ) {
        sendResponse(false, null, "Unauthorized access.", 401);
    }

    $idKey = [
        "Freelancer" => "FreelancerID",
        "Client" => "ClientID",
        "Admin" => "AdminID"
    ];

    $key = $idKey[$role] ?? null;

    if (!$key || empty($_SESSION[$key])) {
        sendResponse(false, null, "Invalid user session.", 401);
    }

    return $_SESSION[$key];
}


// Freelancer authentication
function requireFreelancer()
{
    return requireRole("Freelancer");
}


// Client authentication
function requireClient()
{
    return requireRole("Client");
}


// Admin authentication
function requireAdmin()
{
    return requireRole("Admin");
}


//CHECK LOGIN

function requireLogin()
{
    if (
        !isset($_SESSION["UserID"]) ||
        !isset($_SESSION["Role"])
    ) {
        sendResponse(false, null, "Unauthorized access.", 401);
    }

    return $_SESSION["Role"];
}


//CHECK REQUEST METHOD

function requireMethod($method)
{
    if ($_SERVER["REQUEST_METHOD"] !== $method) {
        sendResponse(false, null, "Method not allowed.", 405);
    }
}


//EXECUTE DATABASE QUERY

function executeQuery($sql, $params = [])
{
    global $conn;

    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt === false) {

        error_log(print_r(sqlsrv_errors(), true));

        sendResponse(
            false,
            null,
            "Database operation failed.",
            500
        );
    }

    return $stmt;
}


// FETCH ALL DATABASE ROWS


function fetchAllRows($stmt)
{
    $rows = [];

    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {

        foreach ($row as $key => $value) {

            if ($value instanceof DateTime) {

                $hasTime = $value->format("H:i:s") !== "00:00:00";

                $row[$key] = $value->format(
                    $hasTime ? "Y-m-d H:i:s" : "Y-m-d"
                );
            }
        }

        $rows[] = $row;
    }

    return $rows;
}


// HANDLE SQL SERVER CUSTOM ERRORS


function sqlErrorMessage()
{
    $errors = sqlsrv_errors();

    if (!$errors) {
        return null;
    }

    foreach ($errors as $error) {

        if (
            isset($error["code"]) &&
            (int)$error["code"] >= 50000
        ) {

            if (
                preg_match(
                    '/\[SQL Server\](.*)$/s',
                    $error["message"],
                    $m
                )
            ) {
                return trim($m[1]);
            }

            return $error["message"];
        }
    }

    return null;
}


//SAFE DATABASE QUERY EXECUTION


function executeQuerySafe($sql, $params = [])
{
    global $conn;

    $stmt = sqlsrv_query($conn, $sql, $params);

    if ($stmt === false) {

        $message = sqlErrorMessage();

        error_log(print_r(sqlsrv_errors(), true));

        if ($message !== null) {

            sendResponse(
                false,
                null,
                $message,
                400
            );
        }

        sendResponse(
            false,
            null,
            "Database operation failed.",
            500
        );
    }

    return $stmt;
}


//DATE VALIDATION



function isValidDate($value)
{
    $value = (string)$value;

    $date = DateTime::createFromFormat("!Y-m-d", $value);

    return $date && $date->format("Y-m-d") === $value;
}

?>


