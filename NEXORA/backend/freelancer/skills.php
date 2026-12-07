
<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();
$method = $_SERVER["REQUEST_METHOD"];

$allowedLevels = [
    "Beginner",
    "Intermediate",
    "Advanced",
    "Expert"
];

// GET: Retrieve freelancer skills
if ($method === "GET") {

    requireMethod("GET");

    $sql = "
        SELECT
            s.SkillID,
            s.SkillName,
            s.Distribution,
            fs.ProficiencyLevel,
            fs.ExperienceYears

        FROM FreelancerSkill fs

        INNER JOIN AISkill s
            ON fs.SkillID = s.SkillID

        WHERE fs.FreelancerID = ?

        ORDER BY s.SkillName
    ";

    $stmt = executeQuery($sql, [$freelancerID]);

    $skills = [];

    while ($row = sqlsrv_fetch_array(
        $stmt,
        SQLSRV_FETCH_ASSOC
    )) {
        $skills[] = $row;
    }

    sendResponse(true, $skills, "Skills retrieved successfully.");
}

// POST: Add skill
if ($method === "POST") {

    requireMethod("POST");

    $data = getRequestData();

    $skillID = $data["skillID"] ?? null;
    $level = trim($data["level"] ?? "");
    $experience = $data["experience"] ?? 0;

    if (
        !filter_var($skillID, FILTER_VALIDATE_INT) ||
        $skillID <= 0 ||
        !in_array($level, $allowedLevels, true) ||
        filter_var($experience, FILTER_VALIDATE_INT) === false ||
        $experience < 0 ||
        $experience > 60
    ) {
        sendResponse(false, null, "Invalid skill information.", 400);
    }

    // Check whether skill exists
    $check = executeQuery(
        "SELECT SkillID FROM AISkill WHERE SkillID = ?",
        [$skillID]
    );

    if (!sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "Skill does not exist.", 404);
    }

    // Check duplicate skill
    $duplicate = executeQuery(
        "
        SELECT SkillID
        FROM FreelancerSkill
        WHERE FreelancerID = ? AND SkillID = ?
        ",
        [$freelancerID, $skillID]
    );

    if (sqlsrv_fetch_array($duplicate, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "Skill already exists.", 409);
    }

    $sql = "
        INSERT INTO FreelancerSkill
        (
            FreelancerID,
            SkillID,
            ProficiencyLevel,
            ExperienceYears
        )
        VALUES (?, ?, ?, ?)
    ";

    executeQuery($sql, [
        $freelancerID,
        $skillID,
        $level,
        $experience
    ]);

    sendResponse(true, null, "Skill added successfully.", 201);
}

// PUT: Update skill
if ($method === "PUT") {

    requireMethod("PUT");

    $data = getRequestData();

    $skillID = $data["skillID"] ?? null;
    $level = trim($data["level"] ?? "");
    $experience = $data["experience"] ?? null;

    if (
        !filter_var($skillID, FILTER_VALIDATE_INT) ||
        $skillID <= 0 ||
        !in_array($level, $allowedLevels, true) ||
        filter_var($experience, FILTER_VALIDATE_INT) === false ||
        $experience < 0 ||
        $experience > 60
    ) {
        sendResponse(false, null, "Invalid skill information.", 400);
    }

    $sql = "
        UPDATE FreelancerSkill

        SET
            ProficiencyLevel = ?,
            ExperienceYears = ?

        WHERE FreelancerID = ?
        AND SkillID = ?
    ";

    $stmt = executeQuery($sql, [
        $level,
        $experience,
        $freelancerID,
        $skillID
    ]);

    if (sqlsrv_rows_affected($stmt) === 0) {
        sendResponse(false, null, "Skill not found.", 404);
    }

    sendResponse(true, null, "Skill updated successfully.");
}

// DELETE: Remove skill
if ($method === "DELETE") {

    requireMethod("DELETE");

    $data = getRequestData();

    $skillID = $data["skillID"] ?? null;

    if (!filter_var($skillID, FILTER_VALIDATE_INT) || $skillID <= 0) {
        sendResponse(false, null, "Invalid skill ID.", 400);
    }

    $sql = "
        DELETE FROM FreelancerSkill
        WHERE FreelancerID = ?
        AND SkillID = ?
    ";

    $stmt = executeQuery($sql, [
        $freelancerID,
        $skillID
    ]);

    if (sqlsrv_rows_affected($stmt) === 0) {
        sendResponse(false, null, "Skill not found.", 404);
    }

    sendResponse(true, null, "Skill deleted successfully.");
}

sendResponse(false, null, "Method not allowed.", 405);

?>
