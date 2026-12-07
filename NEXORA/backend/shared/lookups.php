
<?php

require_once __DIR__ . "/functions.php";

requireMethod("GET");

// Verify login session
if (
    !isset($_SESSION["UserID"]) ||
    !isset($_SESSION["Role"])
) {
    sendResponse(
        false,
        null,
        "Unauthorized access.",
        401
    );
}

// Retrieve AI skills
$skillsStmt = executeQuery("
    SELECT
        SkillID,
        SkillName,
        Distribution

    FROM AISkill

    ORDER BY SkillName
");

$skills = fetchAllRows($skillsStmt);

// Retrieve AI services
$servicesStmt = executeQuery("
    SELECT
        ServiceID,
        ServiceName,
        Distribution

    FROM AIService

    ORDER BY ServiceName
");

$services = fetchAllRows($servicesStmt);

sendResponse(
    true,
    [
        "skills" => $skills,
        "services" => $services
    ],
    "Lookup lists retrieved successfully."
);

?>
