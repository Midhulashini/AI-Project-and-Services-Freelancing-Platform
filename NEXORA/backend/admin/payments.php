
<?php

require_once __DIR__ . "/../shared/functions.php";

$adminID = requireAdmin();

$method = $_SERVER["REQUEST_METHOD"];

$allowedStatuses = [
    "Pending",
    "Paid",
    "Failed",
    "Refunded"
];

// GET: Retrieve payment records
if ($method === "GET") {

    $sql = "
        SELECT
            pay.PaymentID,
            pay.Amount,
            pay.PaymentDate,
            pay.Status,
            pay.PaymentMethod,

            a.AssignmentID,

            p.ProjectID,
            p.Title AS ProjectTitle,

            c.Name AS ClientName,
            f.Name AS FreelancerName

        FROM Payment pay

        INNER JOIN Assignment a
            ON pay.AssignmentID = a.AssignmentID

        INNER JOIN Proposal pr
            ON a.ProposalID = pr.ProposalID

        INNER JOIN Project p
            ON pr.ProjectID = p.ProjectID

        INNER JOIN Client c
            ON p.ClientID = c.ClientID

        INNER JOIN Freelancer f
            ON pr.FreelancerID = f.FreelancerID

        WHERE 1 = 1
    ";

    $params = [];

    // Optional status filter
    if (!empty($_GET["status"])) {

        if (!in_array($_GET["status"], $allowedStatuses, true)) {
            sendResponse(
                false,
                null,
                "Invalid payment status.",
                400
            );
        }

        $sql .= " AND pay.Status = ?";
        $params[] = $_GET["status"];
    }

    $sql .= "
        ORDER BY
            pay.PaymentDate DESC,
            pay.PaymentID DESC
    ";

    $stmt = executeQuery($sql, $params);

    sendResponse(
        true,
        fetchAllRows($stmt),
        "Payments retrieved successfully."
    );
}


// PUT: Update payment status
// JSON: { paymentID, status }

if ($method === "PUT") {

    $data = getRequestData();

    $paymentID = $data["paymentID"] ?? null;
    $status = trim($data["status"] ?? "");

    if (
        !filter_var($paymentID, FILTER_VALIDATE_INT) ||
        (int)$paymentID <= 0 ||
        !in_array($status, $allowedStatuses, true)
    ) {
        sendResponse(
            false,
            null,
            "Invalid payment information.",
            400
        );
    }

    // Verify payment exists
    $checkStmt = executeQuery(
        "SELECT PaymentID, Status FROM Payment WHERE PaymentID = ?",
        [$paymentID]
    );

    $payment = sqlsrv_fetch_array(
        $checkStmt,
        SQLSRV_FETCH_ASSOC
    );

    if (!$payment) {
        sendResponse(
            false,
            null,
            "Payment not found.",
            404
        );
    }

    // Update payment status
    $stmt = executeQuery(
        "UPDATE Payment SET Status = ? WHERE PaymentID = ?",
        [$status, $paymentID]
    );

    sendResponse(
        true,
        [
            "paymentID" => (int)$paymentID,
            "status" => $status
        ],
        "Payment status updated successfully."
    );
}

sendResponse(
    false,
    null,
    "Method not allowed.",
    405
);

?>
