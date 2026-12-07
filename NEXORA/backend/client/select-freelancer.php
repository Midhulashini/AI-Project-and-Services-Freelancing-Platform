
<?php

require_once "../shared/functions.php";

$clientID = requireClient();
requireMethod("POST");

$data = getRequestData();

$proposalID = $data["proposalID"] ?? null;

if (!filter_var($proposalID, FILTER_VALIDATE_INT)) {
    sendResponse(false, null, "Invalid proposal ID.", 400);
}

if (!sqlsrv_begin_transaction($conn)) {
    sendResponse(false, null, "Unable to start transaction.", 500);
}

try {

    $checkSql = "
        SELECT
            pr.ProposalID,
            pr.ProjectID,
            pr.Status AS ProposalStatus,
            p.Status AS ProjectStatus

        FROM Proposal pr WITH (UPDLOCK, HOLDLOCK)

        INNER JOIN Project p WITH (UPDLOCK, HOLDLOCK)
            ON pr.ProjectID = p.ProjectID

        WHERE pr.ProposalID = ?
        AND p.ClientID = ?
    ";

    $stmt = sqlsrv_query(
        $conn,
        $checkSql,
        [$proposalID, $clientID]
    );

    if ($stmt === false) {
        throw new Exception("Unable to retrieve proposal.");
    }

    $proposal = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    if (!$proposal) {
        throw new Exception("Proposal not found.");
    }

    if (
        $proposal["ProposalStatus"] !== "Pending" ||
        $proposal["ProjectStatus"] !== "Open"
    ) {
        throw new Exception("Proposal is no longer available.");
    }

    $projectID = $proposal["ProjectID"];

    $updateSql = "
        UPDATE Proposal
        SET Status = 'Accepted'
        WHERE ProposalID = ?
        AND ProjectID = ?
    ";

    if (!sqlsrv_query($conn, $updateSql, [
        $proposalID,
        $projectID
    ])) {
        throw new Exception("Unable to accept proposal.");
    }

    $rejectSql = "
        UPDATE Proposal
        SET Status = 'Rejected'
        WHERE ProjectID = ?
        AND ProposalID <> ?
        AND Status = 'Pending'
    ";

    if (!sqlsrv_query($conn, $rejectSql, [
        $projectID,
        $proposalID
    ])) {
        throw new Exception("Unable to reject other proposals.");
    }

    $assignmentSql = "
        INSERT INTO Assignment
        (ProposalID, StartDate, Status)
        VALUES (?, CAST(GETDATE() AS DATE), 'In Progress')
    ";

    if (!sqlsrv_query($conn, $assignmentSql, [$proposalID])) {
        throw new Exception("Unable to create assignment.");
    }

    $projectSql = "
        UPDATE Project
        SET Status = 'In Progress'
        WHERE ProjectID = ?
        AND ClientID = ?
    ";

    if (!sqlsrv_query($conn, $projectSql, [
        $projectID,
        $clientID
    ])) {
        throw new Exception("Unable to update project.");
    }

    if (!sqlsrv_commit($conn)) {
        throw new Exception("Unable to commit transaction.");
    }

    sendResponse(true, [
        "proposalID" => $proposalID,
        "projectID" => $projectID
    ], "Freelancer selected successfully.");

} catch (Exception $e) {

    sqlsrv_rollback($conn);

    error_log($e->getMessage());

    sendResponse(false, null, $e->getMessage(), 400);
}

?>
