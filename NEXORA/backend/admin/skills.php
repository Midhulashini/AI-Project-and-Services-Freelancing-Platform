
<?php

require_once "../shared/functions.php";

$adminID = requireAdmin();
$method = $_SERVER["REQUEST_METHOD"];

// GET: Retrieve AI skills
if ($method === "GET") {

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

    while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {
        $skills[] = $row;
    }

    sendResponse(true, $skills, "AI skills retrieved successfully.");
}

// POST: Add new skill
if ($method === "POST") {

    requireMethod("POST");

    $data = getRequestData();

    $name = trim($data["skillName"] ?? "");
    $distribution = trim($data["distribution"] ?? "");

    if (
        $name === "" ||
        mb_strlen($name) > 100 ||
        mb_strlen($distribution) > 255
    ) {
        sendResponse(false, null, "Invalid skill information.", 400);
    }

    $check = executeQuery(
        "SELECT SkillID FROM AISkill WHERE LOWER(SkillName) = LOWER(?)",
        [$name]
    );

    if (sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "Skill already exists.", 409);
    }

    $sql = "
        INSERT INTO AISkill (SkillName, Distribution)
        OUTPUT INSERTED.SkillID
        VALUES (?, ?)
    ";

    $stmt = executeQuery($sql, [
        $name,
        $distribution !== "" ? $distribution : null
    ]);

    $result = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC);

    sendResponse(true, [
        "skillID" => $result["SkillID"]
    ], "AI skill created successfully.", 201);
}

// PUT: Update skill
if ($method === "PUT") {

    requireMethod("PUT");

    $data = getRequestData();

    $skillID = $data["skillID"] ?? null;
    $name = trim($data["skillName"] ?? "");
    $distribution = trim($data["distribution"] ?? "");

    if (
        !filter_var($skillID, FILTER_VALIDATE_INT) ||
        $skillID <= 0 ||
        $name === "" ||
        mb_strlen($name) > 100 ||
        mb_strlen($distribution) > 255
    ) {
        sendResponse(false, null, "Invalid skill information.", 400);
    }

    $duplicate = executeQuery(
        "
        SELECT SkillID
        FROM AISkill
        WHERE LOWER(SkillName) = LOWER(?)
        AND SkillID <> ?
        ",
        [$name, $skillID]
    );

    if (sqlsrv_fetch_array($duplicate, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "Another skill has this name.", 409);
    }

    $check = executeQuery(
        "SELECT SkillID FROM AISkill WHERE SkillID = ?",
        [$skillID]
    );

    if (!sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "Skill not found.", 404);
    }

    executeQuery(
        "
        UPDATE AISkill
        SET SkillName = ?, Distribution = ?
        WHERE SkillID = ?
        ",
        [
            $name,
            $distribution !== "" ? $distribution : null,
            $skillID
        ]
    );

    sendResponse(true, null, "AI skill updated successfully.");
}

// DELETE: Delete skill
if ($method === "DELETE") {

    requireMethod("DELETE");

    $data = getRequestData();

    $skillID = $data["skillID"] ?? null;

    if (!filter_var($skillID, FILTER_VALIDATE_INT) || $skillID <= 0) {
        sendResponse(false, null, "Invalid skill ID.", 400);
    }

    $check = executeQuery(
        "SELECT SkillID FROM AISkill WHERE SkillID = ?",
        [$skillID]
    );

    if (!sqlsrv_fetch_array($check, SQLSRV_FETCH_ASSOC)) {
        sendResponse(false, null, "Skill not found.", 404);
    }

    $usage = executeQuery(
        "
        SELECT
            (SELECT COUNT(*) FROM FreelancerSkill WHERE SkillID = ?) AS FreelancerUsage,
            (SELECT COUNT(*) FROM ProjectRequirements WHERE SkillID = ?) AS ProjectUsage
        ",
        [$skillID, $skillID]
    );

    $usageData = sqlsrv_fetch_array($usage, SQLSRV_FETCH_ASSOC);

    if (
        $usageData["FreelancerUsage"] > 0 ||
        $usageData["ProjectUsage"] > 0
    ) {
        sendResponse(
            false,
            null,
            "Cannot delete a skill currently used by freelancers or projects.",
            409
        );
    }

    executeQuery(
        "DELETE FROM AISkill WHERE SkillID = ?",
        [$skillID]
    );

    sendResponse(true, null, "AI skill deleted successfully.");
}

sendResponse(false, null, "Method not allowed.", 405);

?>
