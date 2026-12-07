
<?php

require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

requireMethod("POST");

$data = getRequestData();

$assignmentID = $data["assignmentID"] ?? null;

if (
    !filter_var($assignmentID, FILTER_VALIDATE_INT) ||
    (int)$assignmentID <= 0
) {
    sendResponse(
        false,
        null,
        "Invalid assignment ID.",
        400
    );
}

// Verify assignment belongs to the logged-in client
$checkSql = "
    SELECT
        a.AssignmentID,
        a.Status

    FROM Assignment a

    INNER JOIN Proposal pr
        ON a.ProposalID = pr.ProposalID

    INNER JOIN Project p
        ON pr.ProjectID = p.ProjectID

    WHERE a.AssignmentID = ?
    AND p.ClientID = ?
";

$checkStmt = executeQuery(
    $checkSql,
    [$assignmentID, $clientID]
);

$assignment = sqlsrv_fetch_array(
    $checkStmt,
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

if ($assignment["Status"] !== "In Progress") {
    sendResponse(
        false,
        null,
        "Only active assignments can be completed.",
        400
    );
}

// Mark assignment as completed
$updateSql = "
    UPDATE Assignment

    SET
        Status = 'Completed',
        EndDate = CAST(GETDATE() AS DATE)

    WHERE AssignmentID = ?
    AND Status = 'In Progress'
";

$stmt = executeQuery(
    $updateSql,
    [$assignmentID]
);

if (sqlsrv_rows_affected($stmt) === 0) {
    sendResponse(
        false,
        null,
        "Assignment could not be completed.",
        400
    );
}

sendResponse(
    true,
    [
        "assignmentID" => (int)$assignmentID,
        "status" => "Completed"
    ],
    "Assignment marked as completed successfully."
);

?>
