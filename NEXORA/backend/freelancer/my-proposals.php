
<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();
requireMethod("GET");

$sql = "
    SELECT
        pr.ProposalID,
        pr.ProjectID,
        pr.Amount,
        pr.CoverLetter,
        pr.Status,
        pr.SubmittedDate,

        p.Title AS ProjectTitle,
        p.Budget,
        p.Deadline

    FROM Proposal pr

    INNER JOIN Project p
        ON pr.ProjectID = p.ProjectID

    WHERE pr.FreelancerID = ?

    ORDER BY pr.SubmittedDate DESC
";

$stmt = executeQuery($sql, [$freelancerID]);

$proposals = [];

while ($row = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
)) {

    foreach (["SubmittedDate", "Deadline"] as $field) {

        if ($row[$field] instanceof DateTime) {
            $row[$field] = $row[$field]->format("Y-m-d");
        }
    }

    $proposals[] = $row;
}

sendResponse(
    true,
    $proposals,
    "Proposals retrieved successfully."
);

?>
