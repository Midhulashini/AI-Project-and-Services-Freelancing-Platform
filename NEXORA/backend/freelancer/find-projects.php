
<?php

require_once "../shared/functions.php";

$freelancerID = requireFreelancer();
requireMethod("GET");

$search = trim($_GET["search"] ?? "");
$budget = $_GET["budget"] ?? "";

$sql = "
    SELECT
        p.ProjectID,
        p.Title,
        p.Description,
        p.Budget,
        p.Deadline,
        p.Status,
        c.Name AS ClientName,
        c.OrganizationName

    FROM Project p

    INNER JOIN Client c
        ON p.ClientID = c.ClientID

    WHERE p.Status = 'Open'

    AND NOT EXISTS (
        SELECT 1
        FROM Proposal pr
        WHERE pr.ProjectID = p.ProjectID
        AND pr.FreelancerID = ?
    )
";

$params = [$freelancerID];

if ($search !== "") {

    $sql .= "
        AND (
            p.Title LIKE ?
            OR p.Description LIKE ?

            OR EXISTS (
                SELECT 1
                FROM ProjectRequirements prq

                INNER JOIN AISkill s
                    ON prq.SkillID = s.SkillID

                WHERE prq.ProjectID = p.ProjectID
                AND s.SkillName LIKE ?
            )
        )
    ";

    $keyword = "%" . $search . "%";

    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}

if ($budget !== "") {

    if (!is_numeric($budget) || $budget < 0) {
        sendResponse(false, null, "Invalid budget filter.", 400);
    }

    $sql .= " AND p.Budget <= ?";
    $params[] = $budget;
}

$sql .= " ORDER BY p.Deadline ASC";

$stmt = executeQuery($sql, $params);

$projects = [];

while ($row = sqlsrv_fetch_array(
    $stmt,
    SQLSRV_FETCH_ASSOC
)) {

    if ($row["Deadline"] instanceof DateTime) {
        $row["Deadline"] =
            $row["Deadline"]->format("Y-m-d");
    }

    $skillSql = "
        SELECT
            s.SkillID,
            s.SkillName

        FROM ProjectRequirements pr

        INNER JOIN AISkill s
            ON pr.SkillID = s.SkillID

        WHERE pr.ProjectID = ?
    ";

    $skillStmt = executeQuery(
        $skillSql,
        [$row["ProjectID"]]
    );

    $row["RequiredSkills"] = [];

    while ($skill = sqlsrv_fetch_array(
        $skillStmt,
        SQLSRV_FETCH_ASSOC
    )) {
        $row["RequiredSkills"][] = $skill;
    }

    $projects[] = $row;
}

sendResponse(
    true,
    $projects,
    "Available projects retrieved successfully."
);

?>
