<?php


require_once __DIR__ . "/../shared/functions.php";

$clientID = requireClient();

requireMethod("POST");

$data = getRequestData();


// GET PROJECT INFORMATION

$title = trim($data["title"] ?? "");

$description = trim($data["description"] ?? "");

$budget = $data["budget"] ?? null;

$deadline = $data["deadline"] ?? null;

$skillIDs = $data["skillIDs"] ?? [];


// VALIDATE PROJECT INFORMATION

if (
    $title === "" ||
    mb_strlen($title) > 150 ||

    $description === "" ||
    mb_strlen($description) > 500 ||

    !is_numeric($budget) ||
    !is_finite((float)$budget) ||
    (float)$budget <= 0 ||

    !is_array($skillIDs)
) {

    sendResponse(
        false,
        null,
        "Invalid project information.",
        400
    );

}


// VALIDATE DEADLINE

if ($deadline === "") {

    $deadline = null;

}

if (
    $deadline !== null &&
    !isValidDate($deadline)
) {

    sendResponse(
        false,
        null,
        "Invalid deadline. Use YYYY-MM-DD.",
        400
    );

}


// VALIDATE SKILL IDS

foreach ($skillIDs as $skillID) {

    if (
        !filter_var(
            $skillID,
            FILTER_VALIDATE_INT
        ) ||
        (int)$skillID <= 0
    ) {

        sendResponse(
            false,
            null,
            "Invalid skill ID.",
            400
        );

    }

}


// Remove duplicate skill IDs
$skillIDs = array_values(
    array_unique(
        array_map("intval", $skillIDs)
    )
);


// START DATABASE TRANSACTION

global $conn;

if (!sqlsrv_begin_transaction($conn)) {

    error_log(print_r(sqlsrv_errors(), true));

    sendResponse(
        false,
        null,
        "Unable to start database transaction.",
        500
    );

}


try {

    // REGISTER PROJECT USING STORED PROCEDURE

    $projectSql = "
        EXEC dbo.sp_RegisterProject
            ?, ?, ?, ?, ?
    ";

    $projectStmt = sqlsrv_query(
        $conn,
        $projectSql,
        [
            $clientID,
            $title,
            (float)$budget,
            $description,
            $deadline
        ]
    );


    if ($projectStmt === false) {

        throw new Exception(
            "Project registration failed: " .
            print_r(sqlsrv_errors(), true)
        );

    }


    $projectRow = sqlsrv_fetch_array(
        $projectStmt,
        SQLSRV_FETCH_ASSOC
    );


    sqlsrv_free_stmt($projectStmt);


    if (!$projectRow) {

        throw new Exception(
            "Unable to retrieve the new project ID."
        );

    }


    $projectID = $projectRow["NewProjectID"];


    // INSERT PROJECT REQUIRED SKILLS

    foreach ($skillIDs as $skillID) {

        $skillSql = "
            INSERT INTO dbo.ProjectRequirements
            (
                ProjectID,
                SkillID
            )

            VALUES (?, ?)
        ";

        $skillStmt = sqlsrv_query(
            $conn,
            $skillSql,
            [
                $projectID,
                $skillID
            ]
        );


        if ($skillStmt === false) {

            throw new Exception(
                "Unable to save project requirements: " .
                print_r(sqlsrv_errors(), true)
            );

        }


        sqlsrv_free_stmt($skillStmt);

    }


    // COMMIT TRANSACTION

    if (!sqlsrv_commit($conn)) {

        throw new Exception(
            "Unable to commit database transaction."
        );

    }


    // SUCCESS RESPONSE

    sendResponse(
        true,
        [
            "projectID" => $projectID
        ],
        "Project posted successfully.",
        201
    );


} catch (Exception $e) {

    // Roll back if anything fails
    sqlsrv_rollback($conn);

    // Keep technical details in server log
    error_log($e->getMessage());


    sendResponse(
        false,
        null,
        "Project posting failed. Please check the project information and selected skills.",
        400
    );

}

?>


