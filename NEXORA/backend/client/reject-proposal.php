
<?php

require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

requireMethod("POST");

$data = getRequestData();

$proposalID = $data["proposalID"] ?? null;

// Validate proposal ID
if (
    !filter_var($proposalID, FILTER_VALIDATE_INT) ||
    (int)$proposalID <= 0
) {
    sendResponse(
        false,
        null,
        "Invalid proposal ID.",
        400
    );
}

// Reject only pending proposals belonging to this client's open projects
$sql = "
    UPDATE pr

    SET pr.Status = 'Rejected'

    FROM Proposal pr

    INNER JOIN Project p
        ON p.ProjectID = pr.ProjectID

    WHERE pr.ProposalID = ?
    AND p.ClientID = ?
    AND pr.Status = 'Pending'
    AND p.Status = 'Open'
";

$stmt = executeQuery(
    $sql,
    [
        $proposalID,
        $clientID
    ]
);

// Check whether a proposal was updated
$affectedRows = sqlsrv_rows_affected($stmt);

if ($affectedRows === false) {
    sendResponse(
        false,
        null,
        "Unable to reject proposal.",
        500
    );
}

if ($affectedRows === 0) {
    sendResponse(
        false,
        null,
        "Proposal not found or already handled.",
        404
    );
}

sendResponse(
    true,
    [
        "proposalID" => (int)$proposalID,
        "status" => "Rejected"
    ],
    "Proposal rejected successfully."
);

?>
