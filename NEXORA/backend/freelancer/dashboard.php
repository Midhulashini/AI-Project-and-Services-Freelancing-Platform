
<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();
requireMethod("GET");

$sql = "
    SELECT
        f.FreelancerID,
        f.Name,
        f.AverageRating,

        (
            SELECT COUNT(*)
            FROM Proposal
            WHERE FreelancerID = f.FreelancerID
        ) AS TotalProposals,

        (
            SELECT COUNT(*)
            FROM Proposal
            WHERE FreelancerID = f.FreelancerID
            AND Status = 'Pending'
        ) AS PendingProposals,

        (
            SELECT COUNT(*)
            FROM Assignment a
            INNER JOIN Proposal pr
                ON a.ProposalID = pr.ProposalID
            WHERE pr.FreelancerID = f.FreelancerID
            AND a.Status = 'In Progress'
        ) AS OngoingProjects,

        (
            SELECT COUNT(*)
            FROM Assignment a
            INNER JOIN Proposal pr
                ON a.ProposalID = pr.ProposalID
            WHERE pr.FreelancerID = f.FreelancerID
            AND a.Status = 'Completed'
        ) AS CompletedProjects,

        (
            SELECT COALESCE(SUM(pay.Amount), 0)
            FROM Payment pay
            INNER JOIN Assignment a
                ON pay.AssignmentID = a.AssignmentID
            INNER JOIN Proposal pr
                ON a.ProposalID = pr.ProposalID
            WHERE pr.FreelancerID = f.FreelancerID
            AND pay.Status = 'Paid'
        ) AS TotalEarnings

    FROM Freelancer f
    WHERE f.FreelancerID = ?
";

$stmt = executeQuery($sql, [$freelancerID]);

$dashboard = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
);

if (!$dashboard) {
    sendResponse(false, null, "Freelancer not found.", 404);
}

sendResponse(
    true,
    $dashboard,
    "Dashboard retrieved successfully."
);

?>
