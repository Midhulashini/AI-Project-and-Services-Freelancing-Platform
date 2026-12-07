<?php

require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

requireMethod("GET");


$sql = "
    SELECT

        a.AssignmentID,
        a.StartDate,
        a.EndDate,
        a.Status AS AssignmentStatus,

        p.ProjectID,
        p.Title AS ProjectTitle,
        p.Status AS ProjectStatus,
        p.Deadline,

        f.FreelancerID,
        f.Name AS FreelancerName,
        f.AverageRating,

        pr.Amount AS AgreedAmount,

        COALESCE(pay.PaidAmount, 0) AS PaidAmount,

        CASE

            WHEN pr.Amount - COALESCE(pay.PaidAmount, 0) < 0
            THEN 0

            ELSE pr.Amount - COALESCE(pay.PaidAmount, 0)

        END AS Balance,

        CASE

            WHEN r.ReviewID IS NOT NULL THEN 1

            ELSE 0

        END AS Reviewed,

        r.ReviewID,
        r.Rating,
        r.Comment,
        r.ReviewDate


    FROM dbo.Assignment a


    INNER JOIN dbo.Proposal pr
        ON a.ProposalID = pr.ProposalID


    INNER JOIN dbo.Project p
        ON pr.ProjectID = p.ProjectID


    INNER JOIN dbo.Freelancer f
        ON pr.FreelancerID = f.FreelancerID


    OUTER APPLY
    (

        SELECT

            SUM(Amount) AS PaidAmount

        FROM dbo.Payment

        WHERE AssignmentID = a.AssignmentID

        AND Status = 'Paid'

    ) pay


    OUTER APPLY
    (

        SELECT TOP 1

            ReviewID,
            Rating,
            Comment,
            ReviewDate

        FROM dbo.Review

        WHERE AssignmentID = a.AssignmentID

        AND ClientID = ?

        AND ReviewerRole = 'Client'

        ORDER BY ReviewID DESC

    ) r


    WHERE p.ClientID = ?


    ORDER BY a.AssignmentID DESC
";


$stmt = executeQuery(
    $sql,
    [
        $clientID,
        $clientID
    ]
);


sendResponse(
    true,
    fetchAllRows($stmt),
    "Assignments retrieved successfully."
);

?>
