
<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();
requireMethod("GET");

$sql = "
    SELECT
        a.AssignmentID,
        a.StartDate,
        a.EndDate,
        a.Status AS AssignmentStatus,

        pr.ProposalID,
        pr.Amount,

        p.ProjectID,
        p.Title,
        p.Description,
        p.Budget,
        p.Deadline,
        p.Status AS ProjectStatus,

        c.Name AS ClientName,
        c.OrganizationName

    FROM Assignment a

    INNER JOIN Proposal pr
        ON a.ProposalID = pr.ProposalID

    INNER JOIN Project p
        ON pr.ProjectID = p.ProjectID

    INNER JOIN Client c
        ON p.ClientID = c.ClientID

    WHERE pr.FreelancerID = ?

    ORDER BY a.StartDate DESC
";

$stmt = executeQuery($sql, [$freelancerID]);

$projects = [];

while ($row = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
)) {

    foreach (["StartDate", "EndDate", "Deadline"] as $field) {

        if ($row[$field] instanceof DateTime) {
            $row[$field] = $row[$field]->format("Y-m-d");
        }
    }

    $projects[] = $row;
}

sendResponse(
    true,
    $projects,
    "Assigned projects retrieved successfully."
);

?>
