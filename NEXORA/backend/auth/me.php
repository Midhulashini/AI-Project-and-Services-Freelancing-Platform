
<?php

require_once __DIR__ . "/../shared/functions.php";

requireMethod("GET");

if (
    !isset($_SESSION["UserID"]) ||
    !isset($_SESSION["Role"])
) {
    sendResponse(
        false,
        null,
        "You are not logged in.",
        401
    );
}

sendResponse(
    true,
    [
        "userID" => $_SESSION["UserID"],
        "email" => $_SESSION["Email"] ?? "",
        "role" => $_SESSION["Role"]
    ],
    "Logged in successfully."
);

?>
