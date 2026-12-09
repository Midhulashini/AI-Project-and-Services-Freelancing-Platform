<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();

requireMethod("GET");

$sql = "
    SELECT
        SkillID,
        SkillName,
        Distribution
    FROM AISkill
    ORDER BY SkillName
";

$stmt = executeQuery($sql);

$skills = [];

while ($row = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
)) {
    $skills[] = $row;
}

sendResponse(
    true,
    $skills,
    "Available skills retrieved successfully."
);

?>
