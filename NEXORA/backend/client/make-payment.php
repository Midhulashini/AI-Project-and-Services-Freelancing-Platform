
<?php

require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

requireMethod("POST");

$data = getRequestData();

$assignmentID = $data["assignmentID"] ?? null;
$amount = $data["amount"] ?? null;
$paymentMethod = trim($data["paymentMethod"] ?? "");

// Validate input
if (
    !filter_var($assignmentID, FILTER_VALIDATE_INT) ||
    (int)$assignmentID <= 0 ||
    !is_numeric($amount) ||
    !is_finite((float)$amount) ||
    (float)$amount <= 0 ||
    $paymentMethod === "" ||
    mb_strlen($paymentMethod) > 50
) {
    sendResponse(
        false,
        null,
        "Invalid payment information.",
        400
    );
}

$amount = round((float)$amount, 2);

// Verify assignment ownership and calculate remaining balance
$sql = "
    SELECT
        a.AssignmentID,
        a.Status AS AssignmentStatus,
        pr.Amount AS AgreedAmount,

        COALESCE(
            (
                SELECT SUM(pay.Amount)
                FROM Payment pay
                WHERE pay.AssignmentID = a.AssignmentID
                AND pay.Status = 'Paid'
            ),
            0
        ) AS PaidAmount

    FROM Assignment a

    INNER JOIN Proposal pr
        ON a.ProposalID = pr.ProposalID

    INNER JOIN Project p
        ON pr.ProjectID = p.ProjectID

    WHERE a.AssignmentID = ?
    AND p.ClientID = ?
";

$stmt = executeQuery(
    $sql,
    [$assignmentID, $clientID]
);

$assignment = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
);

if (!$assignment) {
    sendResponse(
        false,
        null,
        "Assignment not found.",
        404
    );
}

if ($assignment["AssignmentStatus"] !== "In Progress") {
    sendResponse(
        false,
        null,
        "Payments are only allowed for active assignments.",
        400
    );
}

$balance = round(
    (float)$assignment["AgreedAmount"] -
    (float)$assignment["PaidAmount"],
    2
);

if ($amount > $balance || $balance <= 0) {
    sendResponse(
        false,
        null,
        "Payment amount exceeds the remaining balance.",
        400
    );
}

// Insert payment as Pending until verified
$insertSql = "
    INSERT INTO Payment
    (
        AssignmentID,
        Amount,
        PaymentDate,
        Status,
        PaymentMethod
    )

    OUTPUT INSERTED.PaymentID

    VALUES (?, ?, GETDATE(), 'Pending', ?)
";

$insertStmt = executeQuery(
    $insertSql,
    [
        $assignmentID,
        $amount,
        $paymentMethod
    ]
);

$row = sqlsrv_fetch_array(
    $insertStmt,
    SQLSRV_FETCH_ASSOC
);

sendResponse(
    true,
    [
        "paymentID" => $row["PaymentID"],
        "amount" => $amount,
        "status" => "Pending"
    ],
    "Payment record created successfully. Awaiting verification.",
    201
);

?>
