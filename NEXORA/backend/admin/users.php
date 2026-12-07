
<?php

require_once "../shared/functions.php";

$adminID = requireAdmin();
$method = $_SERVER["REQUEST_METHOD"];

// GET: Retrieve users
if ($method === "GET") {

    requireMethod("GET");

    $role = trim($_GET["role"] ?? "");
    $userID = $_GET["userID"] ?? null;

    $sql = "
        SELECT
            u.UserID,
            u.Email,
            u.Role,
            u.IsActive,
            u.CreatedAt,

            f.FreelancerID,
            f.Name AS FreelancerName,

            c.ClientID,
            c.Name AS ClientName,
            c.OrganizationName,

            a.AdminID,
            a.Name AS AdminName

        FROM UserAccount u

        LEFT JOIN Freelancer f
            ON u.FreelancerID = f.FreelancerID

        LEFT JOIN Client c
            ON u.ClientID = c.ClientID

        LEFT JOIN Admin a
            ON u.AdminID = a.AdminID

        WHERE 1 = 1
    ";

    $params = [];

    if ($role !== "") {

        if (!in_array($role, ["Freelancer", "Client", "Admin"], true)) {
            sendResponse(false, null, "Invalid user role.", 400);
        }

        $sql .= " AND u.Role = ?";
        $params[] = $role;
    }

    if ($userID !== null) {

        if (!filter_var($userID, FILTER_VALIDATE_INT) || $userID <= 0) {
            sendResponse(false, null, "Invalid user ID.", 400);
        }

        $sql .= " AND u.UserID = ?";
        $params[] = $userID;
    }

    $sql .= " ORDER BY u.CreatedAt DESC";

    $stmt = executeQuery($sql, $params);

    $users = [];

    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {

        if ($row["CreatedAt"] instanceof DateTime) {
            $row["CreatedAt"] = $row["CreatedAt"]->format("Y-m-d H:i:s");
        }

        $users[] = $row;
    }

    sendResponse(true, $users, "Users retrieved successfully.");
}

// PUT: Activate or deactivate account
if ($method === "PUT") {

    requireMethod("PUT");

    $data = getRequestData();

    $userID = $data["userID"] ?? null;
    $isActive = $data["isActive"] ?? null;

    if (
        !filter_var($userID, FILTER_VALIDATE_INT) ||
        $userID <= 0 ||
        !is_bool($isActive)
    ) {
        sendResponse(false, null, "Invalid account information.", 400);
    }

    // Prevent admin from deactivating their own account
    if (
        isset($_SESSION["UserID"]) &&
        (int)$userID === (int)$_SESSION["UserID"] &&
        $isActive === false
    ) {
        sendResponse(false, null, "You cannot deactivate your own account.", 403);
    }

    $check = executeQuery(
        "SELECT UserID FROM UserAccount WHERE UserID = ?",
        [$userID]
    );

    if (!sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "User account not found.", 404);
    }

    executeQuery(
        "UPDATE UserAccount SET IsActive = ? WHERE UserID = ?",
        [$isActive ? 1 : 0, $userID]
    );

    sendResponse(
        true,
        ["userID" => $userID, "isActive" => $isActive],
        "User account updated successfully."
    );
}

sendResponse(false, null, "Method not allowed.", 405);

?>
