
<?php

require_once "../shared/functions.php";

$clientID = requireClient();
requireMethod("GET");

$sql = "
    SELECT
        p.ProjectID,
        p.Title,
        p.Description,
        p.Budget,
        p.Status,
        p.Deadline,

        (
            SELECT COUNT(*)
            FROM Proposal pr
            WHERE pr.ProjectID = p.ProjectID
        ) AS ProposalCount,

        (
            SELECT COUNT(*)
            FROM Assignment a
            INNER JOIN Proposal pr
                ON a.ProposalID = pr.ProposalID
            WHERE pr.ProjectID = p.ProjectID
        ) AS AssignmentCount

    FROM Project p
    WHERE p.ClientID = ?
    ORDER BY p.ProjectID DESC
";

$stmt = executeQuery($sql, [$clientID]);

$projects = [];

while ($row = sqlsrv_fetch_array($stmt, SQLSRV_FETCH_ASSOC)) {

    if ($row["Deadline"] instanceof DateTime) {
        $row["Deadline"] = $row["Deadline"]->format("Y-m-d");
    }

    $skillSql = "
        SELECT s.SkillID, s.SkillName
        FROM ProjectRequirements pr
        INNER JOIN AISkill s
            ON pr.SkillID = s.SkillID
        WHERE pr.ProjectID = ?
    ";

    $skillStmt = executeQuery(
        $skillSql,
        [$row["ProjectID"]]
    );

    $row["Requirements"] = [];

    while ($skill = sqlsrv_fetch_array(
        $skillStmt,
        SQLSRV_FETCH_ASSOC
    )) {
        $row["Requirements"][] = $skill;
    }

    $projects[] = $row;
}

sendResponse(true, $projects, "Projects retrieved successfully.");

?>
