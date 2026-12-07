<?php


require_once __DIR__ . "/../shared/functions.php";

// Check administrator authentication
requireAdmin();

requireMethod("GET");


// PROJECT OVERVIEW

$projectSql = "
    SELECT *

    FROM dbo.vw_ProjectOverview

    ORDER BY ProjectID DESC
";

$projectStmt = executeQuery($projectSql);

$projects = fetchAllRows($projectStmt);


// CLIENT PAYMENT SUMMARY

$clientSql = "
    SELECT *

    FROM dbo.vw_ClientPaymentSummary

    ORDER BY TotalPaidAmount DESC
";

$clientStmt = executeQuery($clientSql);

$clients = fetchAllRows($clientStmt);


// FREELANCER SUMMARY

$freelancerSql = "
    SELECT *

    FROM dbo.vw_FreelancerSummary

    ORDER BY
        AverageRating DESC,
        TotalProjects DESC
";

$freelancerStmt = executeQuery($freelancerSql);

$freelancers = fetchAllRows($freelancerStmt);


// SEND RESPONSE

sendResponse(
    true,

    [
        "projects" => $projects,

        "clients" => $clients,

        "freelancers" => $freelancers
    ],

    "Summary retrieved successfully."
);

?>
