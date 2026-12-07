
<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();
requireMethod("POST");

$data = getRequestData();

$projectID = $data["projectID"] ?? null;
$amount = $data["amount"] ?? null;
$coverLetter = trim($data["coverLetter"] ?? "");

if (
    !filter_var($projectID, FILTER_VALIDATE_INT) ||
    !is_numeric($amount) ||
    $amount <= 0 ||
    $coverLetter === "" ||
    strlen($coverLetter) > 1000
) {
    sendResponse(false, null, "Invalid proposal information.", 400);
}

if (!sqlsrv_begin_transaction($conn)) {
    sendResponse(false, null, "Unable to start transaction.", 500);
}

try {

    $checkSql = "
        SELECT ProjectID
        FROM Project WITH (UPDLOCK, HOLDLOCK)
        WHERE ProjectID = ?
        AND Status = 'Open'
    ";

    $checkStmt = sqlsrv_query(
        $conn,
        $checkSql,
        [$projectID]
    );

    if ($checkStmt === false) {
        throw new Exception("Project verification failed.");
    }

    if (!sqlsrv_fetch_array($checkStmt, SQLSRV_FETCH_ASSOC)) {
        throw new Exception("Project is not available.");
    }

    $duplicateSql = "
        SELECT ProposalID
        FROM Proposal
        WHERE ProjectID = ?
        AND FreelancerID = ?
    ";

    $duplicateStmt = sqlsrv_query(
        $conn,
        $duplicateSql,
        [$projectID, $freelancerID]
    );

    if ($duplicateStmt === false) {
        throw new Exception("Unable to verify existing proposals.");
    }

    if (sqlsrv_fetch_array($duplicateStmt, SQLSRV_FETCH_ASSOC)) {
        throw new Exception("You have already submitted a proposal.");
    }

    $insertSql = "
        INSERT INTO Proposal
        (
            ProjectID,
            FreelancerID,
            Amount,
            CoverLetter,
            Status,
            SubmittedDate
        )
        VALUES (?, ?, ?, ?, 'Pending', CAST(GETDATE() AS DATE))
    ";

    $insertStmt = sqlsrv_query(
        $conn,
        $insertSql,
        [
            $projectID,
            $freelancerID,
            $amount,
            $coverLetter
        ]
    );

    if ($insertStmt === false) {
        throw new Exception("Proposal submission failed.");
    }

    if (!sqlsrv_commit($conn)) {
        throw new Exception("Transaction commit failed.");
    }

    sendResponse(
        true,
        null,
        "Proposal submitted successfully.",
        201
    );

} catch (Exception $e) {

    sqlsrv_rollback($conn);

    error_log($e->getMessage());

    sendResponse(false, null, $e->getMessage(), 400);
}

?>
