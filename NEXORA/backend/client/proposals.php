
<?php

require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

requireMethod("GET");

// Retrieve proposals submitted to this client's projects
$sql = "
    SELECT
        pr.ProposalID,
        pr.ProjectID,
        pr.FreelancerID,
        pr.Amount,
        pr.CoverLetter,
        pr.Status,
        pr.SubmittedDate,

        p.Title AS ProjectTitle,
        p.Budget AS ProjectBudget,
        p.Status AS ProjectStatus,
        p.Deadline,

        f.Name AS FreelancerName

    FROM Proposal pr

    INNER JOIN Project p
        ON pr.ProjectID = p.ProjectID

    INNER JOIN Freelancer f
        ON pr.FreelancerID = f.FreelancerID

    WHERE p.ClientID = ?
";

$params = [$clientID];

// Optional project filter: ?projectID=3
if (isset($_GET["projectID"])) {

    $projectID = filter_var(
        $_GET["projectID"],
        FILTER_VALIDATE_INT
    );

    if ($projectID === false || $projectID <= 0) {
        sendResponse(false, null, "Invalid project ID.", 400);
    }

    $sql .= " AND p.ProjectID = ?";
    $params[] = $projectID;
}

$sql .= "
    ORDER BY
        pr.SubmittedDate DESC,
        pr.ProposalID DESC
";

$stmt = executeQuery($sql, $params);

// Convert database results into an array
$proposals = fetchAllRows($stmt);

sendResponse(
    true,
    $proposals,
    "Proposals retrieved successfully."
);

?>
