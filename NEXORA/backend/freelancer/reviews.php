<?php

require_once __DIR__ . "/../shared/functions.php";

$freelancerID = requireFreelancer();

$method = $_SERVER["REQUEST_METHOD"];

// GET: RETRIEVE REVIEWS RECEIVED FROM CLIENTS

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

        ORDER BY
            r.ReviewDate DESC,
            r.ReviewID DESC
    ";

    $stmt = executeQuery($sql, [$freelancerID]);

    $reviews = fetchAllRows($stmt);

    // RETRIEVE FREELANCER AVERAGE RATING

    $avgSql = "
        SELECT AverageRating
        FROM dbo.Freelancer
        WHERE FreelancerID = ?
    ";

    $avgStmt = executeQuery($avgSql, [$freelancerID]);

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

// POST: NOT SUPPORTED

sendResponse(
    false,
    null,
    "Freelancer-to-client reviews are not supported by the current review database structure.",
    405
);

?>

