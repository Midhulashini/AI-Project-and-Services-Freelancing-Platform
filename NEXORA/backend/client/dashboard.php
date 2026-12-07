
<?php

require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

requireMethod("GET");

$sql = "
    SELECT
        c.ClientID,
        c.Name,
        c.Email,
        c.OrganizationName,

        (
            SELECT COUNT(*)
            FROM Project
            WHERE ClientID = c.ClientID
        ) AS TotalProjects,

        (
            SELECT COUNT(*)
            FROM Project
            WHERE ClientID = c.ClientID
            AND Status = 'Open'
        ) AS OpenProjects,

        (
            SELECT COUNT(*)
            FROM Project
            WHERE ClientID = c.ClientID
            AND Status = 'In Progress'
        ) AS OngoingProjects,

        (
            SELECT COUNT(*)
            FROM Project
            WHERE ClientID = c.ClientID
            AND Status = 'Completed'
        ) AS CompletedProjects,

        (
            SELECT COUNT(*)
            FROM Proposal pr

            INNER JOIN Project p
                ON p.ProjectID = pr.ProjectID

            WHERE p.ClientID = c.ClientID
            AND pr.Status = 'Pending'
        ) AS PendingProposals,

        (
            SELECT COALESCE(SUM(pay.Amount), 0)

            FROM Payment pay

            INNER JOIN Assignment a
                ON a.AssignmentID = pay.AssignmentID

            INNER JOIN Proposal pr
                ON pr.ProposalID = a.ProposalID

            INNER JOIN Project p
                ON p.ProjectID = pr.ProjectID

            WHERE p.ClientID = c.ClientID
            AND pay.Status = 'Paid'
        ) AS TotalPaid

    FROM Client c

    WHERE c.ClientID = ?
";

$stmt = executeQuery($sql, [$clientID]);

$row = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
);

if (!$row) {
    sendResponse(
        false,
        null,
        "Client not found.",
        404
    );
}

sendResponse(
    true,
    $row,
    "Dashboard retrieved successfully."
);

?>
