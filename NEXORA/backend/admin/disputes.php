
<?php


require_once __DIR__ . "/../shared/functions.php";

// Check administrator authentication
$adminID = requireAdmin();

$method = $_SERVER["REQUEST_METHOD"];

$allowedStatuses = [
    "Pending",
    "Investigating",
    "Resolved",
    "Rejected"
];


// GET: RETRIEVE ALL DISPUTES

if ($method === "GET") {

    $sql = "
        SELECT

            d.DisputeID,
            d.Subject,
            d.Description,
            d.Status,
            d.AdminNote,
            d.CreatedAt,
            d.ResolvedAt,
            d.AssignmentID,

            u.Role AS SubmittedByRole,

            COALESCE(
                c.Name,
                f.Name,
                ad.Name
            ) AS SubmittedBy

        FROM dbo.Dispute d

        INNER JOIN dbo.UserAccount u
            ON u.UserID = d.SubmittedByUserID

        LEFT JOIN dbo.Client c
            ON c.ClientID = u.ClientID

        LEFT JOIN dbo.Freelancer f
            ON f.FreelancerID = u.FreelancerID

        LEFT JOIN dbo.Admin ad
            ON ad.AdminID = u.AdminID

        ORDER BY d.DisputeID DESC
    ";

    $stmt = executeQuery($sql);

    $disputes = fetchAllRows($stmt);


    // CALCULATE STATUS COUNTS

    $counts = [

        "total" => count($disputes),

        "pending" => 0,

        "investigating" => 0,

        "resolved" => 0,

        "rejected" => 0

    ];


    foreach ($disputes as $dispute) {

        $status = strtolower($dispute["Status"]);

        if (isset($counts[$status])) {

            $counts[$status]++;

        }

    }


    sendResponse(
        true,
        [
            "disputes" => $disputes,
            "counts" => $counts
        ],
        "Disputes retrieved successfully."
    );

}


// PUT: UPDATE DISPUTE


if ($method === "PUT") {

    $data = getRequestData();

    $disputeID = $data["disputeID"] ?? null;

    $status = $data["status"] ?? "";

    $note = trim($data["adminNote"] ?? "");


    // Validate input
    if (
        !filter_var(
            $disputeID,
            FILTER_VALIDATE_INT
        ) ||
        (int)$disputeID <= 0 ||
        !in_array(
            $status,
            $allowedStatuses,
            true
        ) ||
        mb_strlen($note) > 500
    ) {

        sendResponse(
            false,
            null,
            "Invalid dispute information.",
            400
        );

    }


    // Determine whether the dispute is finished
    $finished = (
        $status === "Resolved" ||
        $status === "Rejected"
    );


    // Update dispute and return its ID
    $sql = "
        UPDATE dbo.Dispute

        SET
            Status = ?,

            AdminNote = ?,

            AdminID = ?,

            ResolvedAt = CASE
                WHEN ? = 1 THEN GETDATE()
                ELSE NULL
            END

        OUTPUT INSERTED.DisputeID

        WHERE DisputeID = ?
    ";

    $stmt = executeQuery(
        $sql,
        [
            $status,
            ($note === "" ? null : $note),
            $adminID,
            $finished ? 1 : 0,
            (int)$disputeID
        ]
    );


    $updatedRow = sqlsrv_fetch_array(
        $stmt,
        SQLSRV_FETCH_ASSOC
    );


    if (!$updatedRow) {

        sendResponse(
            false,
            null,
            "Dispute not found.",
            404
        );

    }


    sendResponse(
        true,
        null,
        "Dispute updated successfully."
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
