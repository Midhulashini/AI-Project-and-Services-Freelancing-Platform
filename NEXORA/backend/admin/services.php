<?php

require_once __DIR__ . "/../shared/functions.php";

$adminID = requireAdmin();

$method = $_SERVER["REQUEST_METHOD"];

// GET: Retrieve all AI services
if ($method === "GET") {

    $sql = "
        SELECT
            s.ServiceID,
            s.ServiceName,
            s.Distribution,
            (
                SELECT COUNT(*)
                FROM dbo.FreelancerService fs
                WHERE fs.ServiceID = s.ServiceID
            ) AS FreelancerCount
        FROM dbo.AIService s
        ORDER BY s.ServiceName
    ";

    $stmt = executeQuery($sql);

    $services = [];

    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $services[] = $row;
    }

    sendResponse(
        true,
        $services,
        "AI services retrieved successfully."
    );
}


// POST: Add a new AI service
if ($method === "POST") {

    $data = getRequestData();

    $name = trim($data["serviceName"] ?? "");
    $distribution = trim($data["distribution"] ?? "");

    if (
        $name === "" ||
        mb_strlen($name) > 100 ||
        mb_strlen($distribution) > 100
    ) {
        sendResponse(
            false,
            null,
            "Invalid service information.",
            400
        );
    }

    $check = executeQuery(
        "
        SELECT ServiceID
        FROM dbo.AIService
        WHERE LOWER(ServiceName) = LOWER(?)
        ",
        [$name]
    );

    if (sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(
            false,
            null,
            "Service already exists.",
            409
        );
    }

    $sql = "
        INSERT INTO dbo.AIService (
            ServiceName,
            Distribution
        )
        OUTPUT INSERTED.ServiceID
        VALUES (?, ?)
    ";

    $stmt = executeQuery($sql, [
        $name,
        $distribution !== "" ? $distribution : null
    ]);

    $result = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    sendResponse(
        true,
        [
            "serviceID" => $result["ServiceID"]
        ],
        "AI service created successfully.",
        201
    );
}


// PUT: Update an existing AI service
if ($method === "PUT") {

    $data = getRequestData();

    $serviceID = $data["serviceID"] ?? null;
    $name = trim($data["serviceName"] ?? "");
    $distribution = trim($data["distribution"] ?? "");

    if (
        !filter_var($serviceID, FILTER_VALIDATE_INT) ||
        $serviceID <= 0 ||
        $name === "" ||
        mb_strlen($name) > 100 ||
        mb_strlen($distribution) > 100
    ) {
        sendResponse(
            false,
            null,
            "Invalid service information.",
            400
        );
    }

    // Check duplicate service name
    $duplicate = executeQuery(
        "
        SELECT ServiceID
        FROM dbo.AIService
        WHERE LOWER(ServiceName) = LOWER(?)
        AND ServiceID <> ?
        ",
        [$name, $serviceID]
    );

    if (sqlsrv_fetch_array($duplicate, SQLSRV_FETCH_ASSOC)) {
        sendResponse(
            false,
            null,
            "Another service has this name.",
            409
        );
    }

    // Check whether service exists
    $check = executeQuery(
        "
        SELECT ServiceID
        FROM dbo.AIService
        WHERE ServiceID = ?
        ",
        [$serviceID]
    );

    if (!sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(
            false,
            null,
            "Service not found.",
            404
        );
    }

    $sql = "
        UPDATE dbo.AIService
        SET
            ServiceName = ?,
            Distribution = ?
        WHERE ServiceID = ?
    ";

    executeQuery($sql, [
        $name,
        $distribution !== "" ? $distribution : null,
        $serviceID
    ]);

    sendResponse(
        true,
        null,
        "AI service updated successfully."
    );
}


// DELETE: Delete an AI service
if ($method === "DELETE") {

    $data = getRequestData();

    $serviceID = $data["serviceID"] ?? null;

    if (
        !filter_var($serviceID, FILTER_VALIDATE_INT) ||
        $serviceID <= 0
    ) {
        sendResponse(
            false,
            null,
            "Invalid service ID.",
            400
        );
    }

    // Check whether service exists
    $check = executeQuery(
        "
        SELECT ServiceID
        FROM dbo.AIService
        WHERE ServiceID = ?
        ",
        [$serviceID]
    );

    if (!sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(
            false,
            null,
            "Service not found.",
            404
        );
    }

    // Check whether freelancers are using this service
    $usage = executeQuery(
        "
        SELECT COUNT(*) AS Total
        FROM dbo.FreelancerService
        WHERE ServiceID = ?
        ",
        [$serviceID]
    );

    $usageData = sqlsrv_fetch_array($usage, SQLSRV_FETCH_ASSOC);

    if ((int)$usageData["Total"] > 0) {
        sendResponse(
            false,
            null,
            "Cannot delete a service currently provided by freelancers.",
            409
        );
    }

    executeQuery(
        "
        DELETE FROM dbo.AIService
        WHERE ServiceID = ?
        ",
        [$serviceID]
    );

    sendResponse(
        true,
        null,
        "AI service deleted successfully."
    );
}


// Unsupported HTTP method
sendResponse(
    false,
    null,
    "Method not allowed.",
    405
);

?>
