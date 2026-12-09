<?php

require_once "../shared/functions.php";

requireMethod("GET");

$freelancerID = requireFreelancer();

$sql = "
    SELECT
        ServiceID,
        ServiceName,
        Distribution
    FROM AIService
    ORDER BY ServiceName
";

$stmt = executeQuery($sql);

$services = [];

while ($row = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
)) {
    $services[] = $row;
}

sendResponse(
    true,
    $services,
    "Available service categories retrieved successfully."
);

?>
