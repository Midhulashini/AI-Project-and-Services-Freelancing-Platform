<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();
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
        c.Name AS ClientName

    FROM Payment pay

    INNER JOIN Assignment a
        ON pay.AssignmentID = a.AssignmentID

    INNER JOIN Proposal pr
        ON a.ProposalID = pr.ProposalID

    INNER JOIN Project p
        ON pr.ProjectID = p.ProjectID
    
    INNER JOIN Client c
        ON p.ClientID = c.ClientID

    WHERE pr.FreelancerID = ?

    ORDER BY pay.PaymentDate DESC
";

$stmt = executeQuery($sql, [$freelancerID]);

$payments = [];

$totalEarnings = 0;
$pendingPayments = 0;
$failedPayments = 0;

while ($row = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
)) {

    if ($row["PaymentDate"] instanceof DateTime) {
        $row["PaymentDate"] =
            $row["PaymentDate"]->format("Y-m-d");
    }

    if ($row["Status"] === "Paid") {
        $totalEarnings += (float)$row["Amount"];
    }

    if ($row["Status"] === "Pending") {
        $pendingPayments += (float)$row["Amount"];
    }

    if ($row["Status"] === "Failed") {
        $failedPayments += (float)$row["Amount"];
    }

    $payments[] = $row;
}

sendResponse(true, [
    "payments" => $payments,
    "totalEarnings" => $totalEarnings,
    "pendingPayments" => $pendingPayments,
    "failedPayments" => $failedPayments
], "Earnings retrieved successfully.");

?>
