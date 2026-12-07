<?php


require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

$method = $_SERVER["REQUEST_METHOD"];


// GET: RETRIEVE CLIENT REVIEWS

if ($method === "GET") {

    $sql = "
        SELECT

            r.ReviewID,
            r.AssignmentID,
            r.Rating,
            r.Comment,
            r.ReviewDate,

            f.Name AS FreelancerName,

            p.Title AS ProjectTitle

        FROM dbo.Review r

        INNER JOIN dbo.Assignment a
            ON r.AssignmentID = a.AssignmentID

        INNER JOIN dbo.Proposal pr
            ON a.ProposalID = pr.ProposalID

        INNER JOIN dbo.Project p
            ON pr.ProjectID = p.ProjectID

        INNER JOIN dbo.Freelancer f
            ON r.FreelancerID = f.FreelancerID

        WHERE r.ClientID = ?

        AND p.ClientID = ?

        AND r.ReviewerRole = 'Client'

        ORDER BY r.ReviewID DESC
    ";

    $stmt = executeQuery(
        $sql,
        [$clientID, $clientID]
    );

    $reviews = fetchAllRows($stmt);

    sendResponse(
        true,
        $reviews,
        "Reviews retrieved successfully."
    );

}


// POST: CLIENT REVIEWS FREELANCER

if ($method === "POST") {

    $data = getRequestData();

    $assignmentID = $data["assignmentID"] ?? null;

    $rating = $data["rating"] ?? null;

    $comment = trim($data["comment"] ?? "");


    if (
        !filter_var(
            $assignmentID,
            FILTER_VALIDATE_INT
        ) ||
        (int)$assignmentID <= 0 ||
        !filter_var(
            $rating,
            FILTER_VALIDATE_INT
        ) ||
        (int)$rating < 1 ||
        (int)$rating > 5 ||
        mb_strlen($comment) > 500
    ) {

        sendResponse(
            false,
            null,
            "Invalid review information.",
            400
        );

    }


    // VERIFY ASSIGNMENT OWNERSHIP

    $checkSql = "
        SELECT

            a.AssignmentID,

            pr.FreelancerID

        FROM dbo.Assignment a

        INNER JOIN dbo.Proposal pr
            ON a.ProposalID = pr.ProposalID

        INNER JOIN dbo.Project p
            ON pr.ProjectID = p.ProjectID

        WHERE a.AssignmentID = ?

        AND p.ClientID = ?

        AND a.Status = 'Completed'
    ";

    $checkStmt = executeQuery(
        $checkSql,
        [
            (int)$assignmentID,
            $clientID
        ]
    );

    $assignment = sqlsrv_fetch_array(
        $checkStmt,
        SQLSRV_FETCH_ASSOC
    );


    if (!$assignment) {

        sendResponse(
            false,
            null,
            "Invalid or incomplete assignment.",
            404
        );

    }


    $freelancerID = $assignment["FreelancerID"];


    // CHECK DUPLICATE REVIEW

    $duplicateSql = "
        SELECT ReviewID

        FROM dbo.Review

        WHERE AssignmentID = ?

        AND ClientID = ?

        AND FreelancerID = ?

        AND ReviewerRole = 'Client'
    ";

    $duplicateStmt = executeQuery(
        $duplicateSql,
        [
            (int)$assignmentID,
            $clientID,
            $freelancerID
        ]
    );


    if (
        sqlsrv_fetch_array(
            $duplicateStmt,
            SQLSRV_FETCH_ASSOC
        )
    ) {

        sendResponse(
            false,
            null,
            "Review already submitted.",
            409
        );

    }


    // INSERT CLIENT REVIEW

    $insertSql = "
        INSERT INTO dbo.Review
        (
            AssignmentID,
            Rating,
            Comment,
            ClientID,
            FreelancerID,
            ReviewDate,
            ReviewerRole
        )

        VALUES (?, ?, ?, ?, ?, GETDATE(), 'Client')
    ";

    executeQuery(
        $insertSql,
        [
            (int)$assignmentID,
            (int)$rating,
            $comment,
            $clientID,
            $freelancerID
        ]
    );



    sendResponse(
        true,
        null,
        "Review submitted successfully.",
        201
    );

}


// UNSUPPORTED METHOD

sendResponse(
    false,
    null,
    "Method not allowed.",
    405
);

?>
