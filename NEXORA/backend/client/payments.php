
<?php

require_once "../shared/functions.php";

$clientID = requireClient();
requireMethod("GET");

$sql = "
    SELECT
        pay.PaymentID,
        pay.Amount,
        pay.PaymentDate,
        pay.Status,
        pay.PaymentMethod,

        a.AssignmentID,
        p.ProjectID,
        p.Title AS ProjectTitle,

        f.FreelancerID,
        f.Name AS FreelancerName

    FROM Payment pay

    INNER JOIN Assignment a
        ON pay.AssignmentID = a.AssignmentID

    INNER JOIN Proposal pr
        ON a.ProposalID = pr.ProposalID

    INNER JOIN Project p
        ON pr.ProjectID = p.ProjectID

    INNER JOIN Freelancer f
        ON pr.FreelancerID = f.FreelancerID

    WHERE p.ClientID = ?

    ORDER BY pay.PaymentDate DESC
";

$stmt = executeQuery($sql, [$clientID]);

$payments = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {

    if ($row["PaymentDate"] instanceof DateTime) {
        $row["PaymentDate"] =
            $row["PaymentDate"]->format("Y-m-d");
    }

    $payments[] = $row;
}

sendResponse(true, $payments, "Payments retrieved successfully.");

?>
