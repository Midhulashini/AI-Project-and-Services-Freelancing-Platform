
<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();
$method = $_SERVER["REQUEST_METHOD"];

// GET: Retrieve freelancer services
if ($method === "GET") {

    requireMethod("GET");

    $sql = "
        SELECT
            fs.ServiceID,
            fs.ServiceTitle,
            fs.Description,
            fs.StartingPrice,
            fs.DeliveryDays,
            fs.IsActive,
            s.ServiceName

        FROM FreelancerService fs

        INNER JOIN AIService s
            ON fs.ServiceID = s.ServiceID

        WHERE fs.FreelancerID = ?

        ORDER BY s.ServiceName
    ";

    $stmt = executeQuery($sql, [$freelancerID]);

    $services = [];

    while ($row = sqlsrv_fetch_array(
        $stmt,
        SQLSRV_FETCH_ASSOC
    )) {
        $services[] = $row;
    }

    sendResponse(true, $services, "Services retrieved successfully.");
}

// POST: Add service
if ($method === "POST") {

    requireMethod("POST");

    $data = getRequestData();

    $serviceID = $data["serviceID"] ?? null;
    $title = trim($data["title"] ?? "");
    $description = trim($data["description"] ?? "");
    $price = $data["price"] ?? null;
    $delivery = $data["delivery"] ?? null;
    $isActive = $data["isActive"] ?? true;

    if (
        !filter_var($serviceID, FILTER_VALIDATE_INT) ||
        $serviceID <= 0 ||
        $title === "" ||
        mb_strlen($title) > 150 ||
        $description === "" ||
        mb_strlen($description) > 1000 ||
        !is_numeric($price) ||
        $price <= 0 ||
        $price > 99999999.99 ||
        filter_var($delivery, FILTER_VALIDATE_INT) === false ||
        $delivery <= 0 ||
        $delivery > 365 ||
        !is_bool($isActive)
    ) {
        sendResponse(false, null, "Invalid service information.", 400);
    }

    // Verify AI service category
    $check = executeQuery(
        "SELECT ServiceID FROM AIService WHERE ServiceID = ?",
        [$serviceID]
    );

    if (!sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "Service category not found.", 404);
    }

    // Check duplicate service
    $duplicate = executeQuery(
        "
        SELECT ServiceID
        FROM FreelancerService
        WHERE FreelancerID = ? AND ServiceID = ?
        ",
        [$freelancerID, $serviceID]
    );

    if (sqlsrv_fetch_array($duplicate, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "Service already exists.", 409);
    }

    $sql = "
        INSERT INTO FreelancerService
        (
            FreelancerID,
            ServiceID,
            ServiceTitle,
            Description,
            StartingPrice,
            DeliveryDays,
            IsActive
        )
        VALUES (?, ?, ?, ?, ?, ?, ?)
    ";

    executeQuery($sql, [
        $freelancerID,
        $serviceID,
        $title,
        $description,
        $price,
        $delivery,
        $isActive ? 1 : 0
    ]);

    sendResponse(true, null, "Service added successfully.", 201);
}

// PUT: Update service
if ($method === "PUT") {

    requireMethod("PUT");

    $data = getRequestData();

    $serviceID = $data["serviceID"] ?? null;
    $title = trim($data["title"] ?? "");
    $description = trim($data["description"] ?? "");
    $price = $data["price"] ?? null;
    $delivery = $data["delivery"] ?? null;
    $isActive = $data["isActive"] ?? true;

    if (
        !filter_var($serviceID, FILTER_VALIDATE_INT) ||
        $serviceID <= 0 ||
        $title === "" ||
        mb_strlen($title) > 150 ||
        $description === "" ||
        mb_strlen($description) > 1000 ||
        !is_numeric($price) ||
        $price <= 0 ||
        $price > 99999999.99 ||
        filter_var($delivery, FILTER_VALIDATE_INT) === false ||
        $delivery <= 0 ||
        $delivery > 365 ||
        !is_bool($isActive)
    ) {
        sendResponse(false, null, "Invalid service information.", 400);
    }

    $sql = "
        UPDATE FreelancerService

        SET
            ServiceTitle = ?,
            Description = ?,
            StartingPrice = ?,
            DeliveryDays = ?,
            IsActive = ?

        WHERE FreelancerID = ?
        AND ServiceID = ?
    ";

    $stmt = executeQuery($sql, [
        $title,
        $description,
        $price,
        $delivery,
        $isActive ? 1 : 0,
        $freelancerID,
        $serviceID
    ]);

    if (sqlsrv_rows_affected($stmt) === 0) {
        sendResponse(false, null, "Service not found or unchanged.", 404);
    }

    sendResponse(true, null, "Service updated successfully.");
}

// DELETE: Remove service
if ($method === "DELETE") {

    requireMethod("DELETE");

    $data = getRequestData();

    $serviceID = $data["serviceID"] ?? null;

    if (!filter_var($serviceID, FILTER_VALIDATE_INT) || $serviceID <= 0) {
        sendResponse(false, null, "Invalid service ID.", 400);
    }

    $sql = "
        DELETE FROM FreelancerService
        WHERE FreelancerID = ?
        AND ServiceID = ?
    ";

    $stmt = executeQuery($sql, [
        $freelancerID,
        $serviceID
    ]);

    if (sqlsrv_rows_affected($stmt) === 0) {
        sendResponse(false, null, "Service not found.", 404);
    }

    sendResponse(true, null, "Service deleted successfully.");
}

sendResponse(false, null, "Method not allowed.", 405);

?>
