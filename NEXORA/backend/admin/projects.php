<?php

require_once __DIR__ . "/../shared/functions.php";

$adminID = requireAdmin();

$method = $_SERVER["REQUEST_METHOD"];


// GET: RETRIEVE ALL PROJECTS OR ONE PROJECT

if ($method === "GET") {

    requireMethod("GET");

    $projectID = $_GET["projectID"] ?? null;

    $sql = "
        SELECT
            p.ProjectID,
            p.Title,
            p.Description,
            p.Budget,
            p.Status,
            p.Deadline,

            c.ClientID,
            c.Name AS ClientName,
            c.OrganizationName,

            (
                SELECT COUNT(*)
                FROM dbo.Proposal pr
                WHERE pr.ProjectID = p.ProjectID
            ) AS ProposalCount,

            (
                SELECT COUNT(*)
                FROM dbo.Assignment a
                INNER JOIN dbo.Proposal pr
                    ON a.ProposalID = pr.ProposalID
                WHERE pr.ProjectID = p.ProjectID
            ) AS AssignmentCount

        FROM dbo.Project p

        INNER JOIN dbo.Client c
            ON p.ClientID = c.ClientID

        WHERE 1 = 1
    ";

    $params = [];

    if ($projectID !== null) {

        if (
            !filter_var($projectID, FILTER_VALIDATE_INT) ||
            (int)$projectID <= 0
        ) {
            sendResponse(false, null, "Invalid project ID.", 400);
        }

        $sql .= " AND p.ProjectID = ?";
        $params[] = (int)$projectID;
    }

    $sql .= " ORDER BY p.ProjectID DESC";

    $stmt = executeQuery($sql, $params);

    if ($stmt === false) {
        sendResponse(false, null, "Unable to retrieve projects.", 500);
    }

    $projects = [];

    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {

        if ($row["Deadline"] instanceof DateTime) {
            $row["Deadline"] = $row["Deadline"]->format("Y-m-d");
        }

        $projects[] = $row;
    }

    sendResponse(
        true,
        $projects,
        "Projects retrieved successfully."
    );
}

 
// PUT: CANCEL OR REOPEN PROJECT


if ($method === "PUT") {

    requireMethod("PUT");

    $data = getRequestData();

    $projectID = $data["projectID"] ?? null;
    $newStatus = trim($data["status"] ?? "");

    if (
        !filter_var($projectID, FILTER_VALIDATE_INT) ||
        (int)$projectID <= 0 ||
        !in_array($newStatus, ["Open", "Cancelled"], true)
    ) {
        sendResponse(false, null, "Invalid project information.", 400);
    }

    $projectID = (int)$projectID;

    if (!sqlsrv_begin_transaction($conn)) {
        sendResponse(false, null, "Unable to start transaction.", 500);
    }

    try {

        // Retrieve current project status
        $checkSql = "
            SELECT ProjectID, Status
            FROM dbo.Project WITH (UPDLOCK, HOLDLOCK)
            WHERE ProjectID = ?
        ";

        $checkStmt = sqlsrv_query(
            $conn,
            $checkSql,
            [$projectID]
        );

        if ($checkStmt === false) {
            throw new Exception("Unable to retrieve project.");
        }

        $project = sqlsrv_fetch_array(
            $checkStmt,
            SQLSRV_FETCH_ASSOC
        );

        if (!$project) {
            throw new Exception("Project not found.");
        }

        $currentStatus = $project["Status"];

        if ($currentStatus === $newStatus) {
            throw new Exception("Project already has this status.");
        }


        // CANCEL PROJECT
        if ($newStatus === "Cancelled") {

            if ($currentStatus === "Completed") {
                throw new Exception(
                    "Completed projects cannot be cancelled."
                );
            }

            // Reject pending proposals
            $rejectSql = "
                UPDATE dbo.Proposal
                SET Status = 'Rejected'
                WHERE ProjectID = ?
                AND Status = 'Pending'
            ";

            if (!sqlsrv_query($conn, $rejectSql, [$projectID])) {
                throw new Exception("Unable to update proposals.");
            }

            // Cancel assignments that are in progress
            $assignmentSql = "
                UPDATE a
                SET Status = 'Cancelled'
                FROM dbo.Assignment a
                INNER JOIN dbo.Proposal pr
                    ON a.ProposalID = pr.ProposalID
                WHERE pr.ProjectID = ?
                AND a.Status = 'In Progress'
            ";

            if (!sqlsrv_query($conn, $assignmentSql, [$projectID])) {
                throw new Exception("Unable to cancel assignments.");
            }

        }


        // REOPEN PROJECT
        else {

            if ($currentStatus !== "Cancelled") {
                throw new Exception(
                    "Only cancelled projects can be reopened."
                );
            }

            // Check whether the project has assignments
            $assignmentCheck = sqlsrv_query(
                $conn,
                "
                    SELECT COUNT(*) AS Total
                    FROM dbo.Assignment a
                    INNER JOIN dbo.Proposal pr
                        ON a.ProposalID = pr.ProposalID
                    WHERE pr.ProjectID = ?
                ",
                [$projectID]
            );

            if ($assignmentCheck === false) {
                throw new Exception("Unable to verify assignments.");
            }

            $assignmentData = sqlsrv_fetch_array(
                $assignmentCheck,
                SQLSRV_FETCH_ASSOC
            );

            if ((int)$assignmentData["Total"] > 0) {
                throw new Exception(
                    "Projects with existing assignments cannot be reopened."
                );
            }

        }


        // Update project status
        $updateSql = "
            UPDATE dbo.Project
            SET Status = ?
            WHERE ProjectID = ?
        ";

        $updateStmt = sqlsrv_query(
            $conn,
            $updateSql,
            [$newStatus, $projectID]
        );

        if ($updateStmt === false) {
            throw new Exception("Unable to update project status.");
        }


        // Commit transaction
        if (!sqlsrv_commit($conn)) {
            throw new Exception("Unable to commit transaction.");
        }

        sendResponse(
            true,
            [
                "projectID" => $projectID,
                "status" => $newStatus
            ],
            "Project status updated successfully."
        );

    } catch (Exception $e) {

        sqlsrv_rollback($conn);

        error_log($e->getMessage());

        sendResponse(false, null, $e->getMessage(), 400);
    }

}


// INVALID REQUEST METHOD

sendResponse(false, null, "Method not allowed.", 405);

?>

