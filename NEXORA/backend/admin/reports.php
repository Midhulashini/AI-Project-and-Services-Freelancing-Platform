<?php

require_once __DIR__ . "/../shared/functions.php";

$adminID = requireAdmin();

requireMethod("GET");


// 1. Platform overview
$overviewSql = "
    SELECT
        (SELECT COUNT(*) FROM Freelancer) AS TotalFreelancers,
        (SELECT COUNT(*) FROM Client) AS TotalClients,
        (SELECT COUNT(*) FROM Admin) AS TotalAdmins,
        (SELECT COUNT(*) FROM Project) AS TotalProjects,
        (SELECT COUNT(*) FROM Proposal) AS TotalProposals,
        (SELECT COUNT(*) FROM Assignment) AS TotalAssignments,

        (
            SELECT COUNT(*)
            FROM Project
            WHERE Status = 'Completed'
        ) AS CompletedProjects,

        (
            SELECT COUNT(*)
            FROM Project
            WHERE Status = 'In Progress'
        ) AS OngoingProjects
";

$overviewStmt = executeQuery($overviewSql);

$overview = sqlsrv_fetch_array(
    $overviewStmt,
    SQLSRV_FETCH_ASSOC
);


// 2. Payment and revenue report
$paymentSql = "
    SELECT
        COUNT(*) AS TotalPayments,

        COALESCE(
            SUM(CASE WHEN Status = 'Paid' THEN Amount ELSE 0 END),
            0
        ) AS TotalRevenue,

        COALESCE(
            SUM(CASE WHEN Status = 'Pending' THEN Amount ELSE 0 END),
            0
        ) AS PendingPayments,

        COALESCE(
            SUM(CASE WHEN Status = 'Failed' THEN Amount ELSE 0 END),
            0
        ) AS FailedPayments,

        COALESCE(
            SUM(CASE WHEN Status = 'Refunded' THEN Amount ELSE 0 END),
            0
        ) AS RefundedPayments

    FROM Payment
";

$paymentStmt = executeQuery($paymentSql);

$payments = sqlsrv_fetch_array(
    $paymentStmt,
    SQLSRV_FETCH_ASSOC
);


// 3. Project status report
$projectSql = "
    SELECT
        Status,
        COUNT(*) AS Total

    FROM Project

    GROUP BY Status

    ORDER BY Total DESC
";

$projectStatuses = fetchAllRows(
    executeQuery($projectSql)
);


// 4. Proposal status report
$proposalSql = "
    SELECT
        Status,
        COUNT(*) AS Total

    FROM Proposal

    GROUP BY Status

    ORDER BY Total DESC
";

$proposalStatuses = fetchAllRows(
    executeQuery($proposalSql)
);


// 5. Popular AI skills
$skillSql = "
    SELECT TOP 10
        s.SkillID,
        s.SkillName,

        COUNT(DISTINCT fs.FreelancerID) AS FreelancerCount,

        COUNT(DISTINCT pr.ProjectID) AS ProjectCount

    FROM AISkill s

    LEFT JOIN FreelancerSkill fs
        ON s.SkillID = fs.SkillID

    LEFT JOIN ProjectRequirements pr
        ON s.SkillID = pr.SkillID

    GROUP BY
        s.SkillID,
        s.SkillName

    ORDER BY
        FreelancerCount DESC,
        ProjectCount DESC
";

$popularSkills = fetchAllRows(
    executeQuery($skillSql)
);


// 6. Popular AI services
$serviceSql = "
    SELECT TOP 10
        s.ServiceID,
        s.ServiceName,

        COUNT(fs.FreelancerID) AS FreelancerCount

    FROM AIService s

    LEFT JOIN FreelancerService fs
        ON s.ServiceID = fs.ServiceID

    GROUP BY
        s.ServiceID,
        s.ServiceName

    ORDER BY
        FreelancerCount DESC,
        s.ServiceName
";

$popularServices = fetchAllRows(
    executeQuery($serviceSql)
);


// 7. Freelancer performance report
$freelancerSql = "
    SELECT TOP 10
        f.FreelancerID,
        f.Name,
        f.Email,
        f.AverageRating,

        COUNT(DISTINCT a.AssignmentID) AS TotalAssignments,

        COALESCE(
            SUM(
                CASE
                    WHEN pay.Status = 'Paid' THEN pay.Amount
                    ELSE 0
                END
            ),
            0
        ) AS TotalEarnings

    FROM Freelancer f

    LEFT JOIN Proposal pr
        ON f.FreelancerID = pr.FreelancerID

    LEFT JOIN Assignment a
        ON pr.ProposalID = a.ProposalID

    LEFT JOIN Payment pay
        ON a.AssignmentID = pay.AssignmentID

    GROUP BY
        f.FreelancerID,
        f.Name,
        f.Email,
        f.AverageRating

    ORDER BY
        f.AverageRating DESC,
        TotalAssignments DESC
";

$freelancerPerformance = fetchAllRows(
    executeQuery($freelancerSql)
);


// 8. Client activity report
$clientSql = "
    SELECT
        c.ClientID,
        c.Name,
        c.OrganizationName,

        COUNT(DISTINCT p.ProjectID) AS TotalProjects,

        COUNT(DISTINCT pr.ProposalID) AS TotalProposals

    FROM Client c

    LEFT JOIN Project p
        ON c.ClientID = p.ClientID

    LEFT JOIN Proposal pr
        ON p.ProjectID = pr.ProjectID

    GROUP BY
        c.ClientID,
        c.Name,
        c.OrganizationName

    ORDER BY TotalProjects DESC
";

$clientActivity = fetchAllRows(
    executeQuery($clientSql)
);


// 9. Monthly revenue trend
// Calculate directly from Payment table.
// Only payments with Paid status count as revenue.

$monthlyRevenueSql = "
    SELECT
        YEAR(PaymentDate) AS PayYear,

        MONTH(PaymentDate) AS PayMonth,

        COUNT(*) AS PaymentCount,

        SUM(Amount) AS TotalRevenue

    FROM Payment

    WHERE Status = 'Paid'

    GROUP BY
        YEAR(PaymentDate),
        MONTH(PaymentDate)

    ORDER BY
        PayYear,
        PayMonth
";

$monthlyRevenue = fetchAllRows(
    executeQuery($monthlyRevenueSql)
);


// Return all reports
sendResponse(
    true,
    [
        "overview" => $overview,
        "payments" => $payments,
        "projectStatuses" => $projectStatuses,
        "proposalStatuses" => $proposalStatuses,
        "popularSkills" => $popularSkills,
        "popularServices" => $popularServices,
        "freelancerPerformance" => $freelancerPerformance,
        "clientActivity" => $clientActivity,
        "monthlyRevenue" => $monthlyRevenue
    ],
    "Administrative reports generated successfully."
);

?>
