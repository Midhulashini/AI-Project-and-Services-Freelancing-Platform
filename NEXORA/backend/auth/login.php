<?php

session_start();

header("Content-Type: application/json");

require_once "../config/database.php";


if ($_SERVER["REQUEST_METHOD"] !== "POST") {

    echo json_encode([
        "success" => false,
        "message" => "Invalid request."
    ]);

    exit;

}


$data = json_decode(
    file_get_contents("php://input"),
    true
);


$email = trim($data["email"] ?? "");

$password = $data["password"] ?? "";


if ($email === "" || $password === "") {

    echo json_encode([
        "success" => false,
        "message" => "Enter your email and password."
    ]);

    exit;

}


// Retrieve account

$sql = "
    SELECT
        UserID,
        Email,
        PasswordHash,
        Role,
        FreelancerID,
        ClientID,
        AdminID,
        IsActive
    FROM UserAccount
    WHERE Email = ?
";


$stmt = sqlsrv_query($conn, $sql, [$email]);


if ($stmt === false) {

    echo json_encode([
        "success" => false,
        "message" => "Login could not be processed."
    ]);

    exit;

}


$user = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
);


if (!$user || !password_verify($password, $user["PasswordHash"])) {

    echo json_encode([
        "success" => false,
        "message" => "Incorrect email or password."
    ]);

    exit;

}


if (!$user["IsActive"]) {

    echo json_encode([
        "success" => false,
        "message" => "Your account is inactive."
    ]);

    exit;

}


// Regenerate session ID

session_regenerate_id(true);


// Store session information

$_SESSION["UserID"] = $user["UserID"];
$_SESSION["Email"] = $user["Email"];
$_SESSION["Role"] = $user["Role"];

$_SESSION["FreelancerID"] = $user["FreelancerID"];
$_SESSION["ClientID"] = $user["ClientID"];
$_SESSION["AdminID"] = $user["AdminID"];


// Dashboard redirection

$dashboards = [

    "Freelancer" => "freelancer-dashboard.html",

    "Client" => "client-dashboard.html",

    "Admin" => "admin-dashboard.html"

];


$redirect = $dashboards[$user["Role"]] ?? null;


if ($redirect === null) {

    session_destroy();

    echo json_encode([
        "success" => false,
        "message" => "Invalid account role."
    ]);

    exit;

}


echo json_encode([

    "success" => true,

    "message" => "Login successful!",

    "redirect" => $redirect

]);

?>