<?php

require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

$method = $_SERVER["REQUEST_METHOD"];

// GET: RETRIEVE CLIENT REVIEWS AND ASSIGNMENTS AVAILABLE FOR REVIEW

if ($method === "GET") {

    // Retrieve reviews already submitted by this client

    $reviewsSql = "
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

        ORDER BY r.ReviewID DESC
    ";

    $reviewsStmt = executeQuery(
        $reviewsSql,
        [$clientID, $clientID]
    );

    $reviews = fetchAllRows($reviewsStmt);


    // Retrieve completed assignments that have not been reviewed

    $assignmentsSql = "
        SELECT
            a.AssignmentID,
            pr.FreelancerID,
            f.Name AS FreelancerName,
            p.Title AS ProjectTitle

        FROM dbo.Assignment a

        INNER JOIN dbo.Proposal pr
            ON a.ProposalID = pr.ProposalID

        INNER JOIN dbo.Project p
            ON pr.ProjectID = p.ProjectID

        INNER JOIN dbo.Freelancer f
            ON pr.FreelancerID = f.FreelancerID

        WHERE p.ClientID = ?
        AND a.Status = 'Completed'

        AND NOT EXISTS (
            SELECT 1
            FROM dbo.Review r
            WHERE r.AssignmentID = a.AssignmentID
            AND r.ClientID = ?
        )

        ORDER BY a.AssignmentID DESC
    ";

    $assignmentsStmt = executeQuery(
        $assignmentsSql,
        [$clientID, $clientID]
    );

    $assignments = fetchAllRows($assignmentsStmt);


    // Calculate review statistics

    $totalReviews = count($reviews);
    $ratingTotal = 0;
    $positiveReviews = 0;

    foreach ($reviews as $review) {

        $rating = (int)$review["Rating"];

        $ratingTotal += $rating;

        if ($rating >= 4) {
            $positiveReviews++;
        }
    }

    $averageRating = $totalReviews > 0
        ? round($ratingTotal / $totalReviews, 1)
        : 0;


    sendResponse(
        true,
        [
            "reviews" => $reviews,
            "reviewableAssignments" => $assignments,
            "totalReviews" => $totalReviews,
            "averageRating" => $averageRating,
            "positiveReviews" => $positiveReviews,
            "pendingReviews" => count($assignments)
        ],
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
        !filter_var($assignmentID, FILTER_VALIDATE_INT) ||
        (int)$assignmentID <= 0 ||
        !filter_var($rating, FILTER_VALIDATE_INT) ||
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


    // VERIFY ASSIGNMENT OWNERSHIP AND COMPLETION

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
        [(int)$assignmentID, $clientID]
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


    // CHECK WHETHER THIS CLIENT ALREADY REVIEWED THIS ASSIGNMENT

    $duplicateSql = "
        SELECT ReviewID
        FROM dbo.Review
        WHERE AssignmentID = ?
        AND ClientID = ?
    ";

    $duplicateStmt = executeQuery(
        $duplicateSql,
        [(int)$assignmentID, $clientID]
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
            ReviewDate
        )
        VALUES (?, ?, ?, ?, ?, GETDATE())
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
