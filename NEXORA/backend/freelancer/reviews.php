
<?php

require_once __DIR__ . "/../shared/functions.php";

$freelancerID = requireFreelancer();

$method = $_SERVER["REQUEST_METHOD"];


// GET: REVIEWS RECEIVED FROM CLIENTS

if ($method === "GET") {

    $sql = "
        SELECT

            r.ReviewID,
            r.AssignmentID,
            r.Rating,
            r.Comment,
            r.ReviewDate,

            c.Name AS ClientName

        FROM dbo.Review r

        INNER JOIN dbo.Client c
            ON r.ClientID = c.ClientID

        WHERE r.FreelancerID = ?

        AND r.ReviewerRole = 'Client'

        ORDER BY
            r.ReviewDate DESC,
            r.ReviewID DESC
    ";

    $stmt = executeQuery(
        $sql,
        [$freelancerID]
    );

    $reviews = fetchAllRows($stmt);


    
    $avgSql = "
        SELECT AverageRating

        FROM dbo.Freelancer

        WHERE FreelancerID = ?
    ";

    $avgStmt = executeQuery(
        $avgSql,
        [$freelancerID]
    );

    $avgRow = sqlsrv_fetch_array(
        $avgStmt,
        SQLSRV_FETCH_ASSOC
    );

    $averageRating = (float)(
        $avgRow["AverageRating"] ?? 0
    );


    sendResponse(
        true,
        [
            "reviews" => $reviews,
            "averageRating" => $averageRating,
            "totalReviews" => count($reviews)
        ],
        "Reviews retrieved successfully."
    );

}


// POST: FREELANCER REVIEWS CLIENT

if ($method === "POST") {

    $data = getRequestData();

    $assignmentID = $data["assignmentID"] ?? null;

    $rating = $data["rating"] ?? null;

    $comment = trim($data["comment"] ?? "");


    // Validate review information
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


    // CHECK ASSIGNMENT OWNERSHIP AND STATUS

    $checkSql = "
        SELECT

            p.ClientID

        FROM dbo.Assignment a

        INNER JOIN dbo.Proposal pr
            ON pr.ProposalID = a.ProposalID

        INNER JOIN dbo.Project p
            ON p.ProjectID = pr.ProjectID

        WHERE a.AssignmentID = ?

        AND pr.FreelancerID = ?

        AND a.Status = 'Completed'
    ";

    $checkStmt = executeQuery(
        $checkSql,
        [
            (int)$assignmentID,
            $freelancerID
        ]
    );

    $row = sqlsrv_fetch_array(
        $checkStmt,
        SQLSRV_FETCH_ASSOC
    );


    if (!$row) {

        sendResponse(
            false,
            null,
            "Invalid assignment or assignment is not completed.",
            404
        );

    }


    $clientID = $row["ClientID"];


    // CHECK DUPLICATE REVIEW

    $duplicateSql = "
        SELECT ReviewID

        FROM dbo.Review

        WHERE AssignmentID = ?

        AND ReviewerRole = 'Freelancer'
    ";

    $duplicateStmt = executeQuery(
        $duplicateSql,
        [(int)$assignmentID]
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


    // INSERT FREELANCER REVIEW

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

        VALUES (?, ?, ?, ?, ?, GETDATE(), 'Freelancer')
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


    // SQL trigger updates Client.AverageRating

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
