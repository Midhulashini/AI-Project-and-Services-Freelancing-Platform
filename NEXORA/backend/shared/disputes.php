
<?php

require_once __DIR__ . "/functions.php";

// Check login
$role = requireLogin();

// Only Clients and Freelancers can use this API
if ($role !== "Client" && $role !== "Freelancer") {

    sendResponse(
        false,
        null,
        "Only clients and freelancers can use this feature.",
        403
    );

}

$userID = (int)$_SESSION["UserID"];

$method = $_SERVER["REQUEST_METHOD"];



// GET: RETRIEVE MY DISPUTES


if ($method === "GET") {

    $sql = "
        SELECT
            DisputeID,
            AssignmentID,
            Subject,
            Description,
            Status,
            AdminNote,
            CreatedAt,
            ResolvedAt

        FROM dbo.Dispute

        WHERE SubmittedByUserID = ?

        ORDER BY DisputeID DESC
    ";

    $stmt = executeQuery($sql, [$userID]);

    $disputes = fetchAllRows($stmt);

    sendResponse(
        true,
        $disputes,
        "Disputes retrieved successfully."
    );

}



// POST: SUBMIT A NEW DISPUTE


if ($method === "POST") {

    $data = getRequestData();

    $subject = trim($data["subject"] ?? "");

    $description = trim($data["description"] ?? "");

    $assignmentID = $data["assignmentID"] ?? null;


    if (
        $subject === "" ||
        mb_strlen($subject) > 150 ||
        $description === "" ||
        mb_strlen($description) > 1000
    ) {

        sendResponse(
            false,
            null,
            "Subject (maximum 150 characters) and description (maximum 1000 characters) are required.",
            400
        );

    }


    if ($assignmentID === "") {

        $assignmentID = null;

    }


  
    // CHECK ASSIGNMENT OWNERSHIP
  

    if ($assignmentID !== null) {

        if (
            !filter_var(
                $assignmentID,
                FILTER_VALIDATE_INT
            ) ||
            (int)$assignmentID <= 0
        ) {

            sendResponse(
                false,
                null,
                "Invalid assignment ID.",
                400
            );

        }


        if ($role === "Client") {

            $ownSql = "
                SELECT
                    a.AssignmentID

                FROM dbo.Assignment a

                INNER JOIN dbo.Proposal pr
                    ON pr.ProposalID = a.ProposalID

                INNER JOIN dbo.Project p
                    ON p.ProjectID = pr.ProjectID

                WHERE a.AssignmentID = ?
                AND p.ClientID = ?
            ";

            $ownID = $_SESSION["ClientID"];

        } else {

            $ownSql = "
                SELECT
                    a.AssignmentID

                FROM dbo.Assignment a

                INNER JOIN dbo.Proposal pr
                    ON pr.ProposalID = a.ProposalID

                WHERE a.AssignmentID = ?
                AND pr.FreelancerID = ?
            ";

            $ownID = $_SESSION["FreelancerID"];

        }


        $ownStmt = executeQuery(
            $ownSql,
            [
                (int)$assignmentID,
                $ownID
            ]
        );

        $ownRow = sqlsrv_fetch_array(
            $ownStmt,
            SQLSRV_FETCH_ASSOC
        );


        if (!$ownRow) {

            sendResponse(
                false,
                null,
                "Assignment not found or does not belong to you.",
                404
            );

        }

        $assignmentID = (int)$assignmentID;

    }


 
    // INSERT DISPUTE
    

    $insertSql = "
        INSERT INTO dbo.Dispute
        (
            SubmittedByUserID,
            AssignmentID,
            Subject,
            Description
        )

        OUTPUT INSERTED.DisputeID

        VALUES (?, ?, ?, ?)
    ";

    $stmt = executeQuery(
        $insertSql,
        [
            $userID,
            $assignmentID,
            $subject,
            $description
        ]
    );


    $row = sqlsrv_fetch_array(
        $stmt,
        SQLSRV_FETCH_ASSOC
    );


    if (!$row) {

        sendResponse(
            false,
            null,
            "Unable to submit complaint.",
            500
        );

    }


    sendResponse(
        true,
        [
            "disputeID" => $row["DisputeID"]
        ],
        "Complaint submitted successfully.",
        201
    );

}



// UNSUPPORTED METHOD


sendResponse(
    false,
    null,
    "Method not allowed.",
    405
);

?>
