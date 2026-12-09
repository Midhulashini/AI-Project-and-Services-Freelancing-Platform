<?php

require_once __DIR__ . "/../shared/functions.php";

$freelancerID = requireFreelancer();
$method = $_SERVER["REQUEST_METHOD"];

if ($method === "GET") {

    requireMethod("GET");

    $sql = "
        SELECT
            FreelancerID,
            Name,
            Email,
            Phone,
            Experience,
            PortfoliURL,
            AverageRating,
            Location,
            ProfessionalTitle,
            ExperienceLevel,
            HourlyRate,
            Availability,
            About,
            Education,
            Institution,
            PreviousCompany,
            ExperienceDescription

        FROM Freelancer
        WHERE FreelancerID = ?
    ";

    $stmt = executeQuery($sql, [$freelancerID]);

    $profile = sqlsrv_fetch_array(
        $stmt,
        SQLSRV_FETCH_ASSOC
    );

    if (!$profile) {
        sendResponse(false, null, "Freelancer not found.", 404);
    }

    sendResponse(true, $profile, "Profile retrieved successfully.");
}

if ($method === "POST") {

    requireMethod("POST");

    $data = getRequestData();

    $name = trim($data["name"] ?? "");
    $phone = trim($data["phone"] ?? "");
    $experience = trim($data["experience"] ?? "");
    $portfolio = trim($data["portfolio"] ?? "");
    $location = trim($data["location"] ?? "");
    $title = trim($data["title"] ?? "");
    $level = trim($data["level"] ?? "");
    $rate = $data["rate"] ?? null;
    $availability = trim($data["availability"] ?? "");
    $about = trim($data["about"] ?? "");
    $education = trim($data["education"] ?? "");
    $institution = trim($data["institution"] ?? "");
    $company = trim($data["company"] ?? "");
    $experienceDescription = trim(
        $data["experienceDescription"] ?? ""
    );

    if ($name === "" || mb_strlen($name) > 100) {
        sendResponse(false, null, "Invalid name.", 400);
    }

    $lengths = [
        "phone" => [$phone, 20],
        "experience" => [$experience, 100],
        "portfolio" => [$portfolio, 255],
        "location" => [$location, 150],
        "title" => [$title, 150],
        "level" => [$level, 50],
        "availability" => [$availability, 50],
        "about" => [$about, 1000],
        "education" => [$education, 150],
        "institution" => [$institution, 150],
        "company" => [$company, 150],
        "experienceDescription" => [$experienceDescription, 1000]
    ];

    foreach ($lengths as $field => $details) {

        if (mb_strlen($details[0]) > $details[1]) {
            sendResponse(
                false,
                null,
                "The $field field is too long.",
                400
            );
        }
    }

    if ($rate !== null && $rate !== "") {

        if (
            !is_numeric($rate) ||
            $rate < 0 ||
            $rate > 99999999.99
        ) {
            sendResponse(false, null, "Invalid hourly rate.", 400);
        }

    } else {
        $rate = null;
    }

    if (
        $portfolio !== "" &&
        (!filter_var($portfolio, FILTER_VALIDATE_URL) ||
         !in_array(strtolower(parse_url($portfolio, PHP_URL_SCHEME)), ["http", "https"]))
    ) {
        sendResponse(false, null, "Invalid portfolio URL.", 400);
    }

    $sql = "
        UPDATE Freelancer
        SET
            Name = ?,
            Phone = ?,
            Experience = ?,
            PortfoliURL = ?,
            Location = ?,
            ProfessionalTitle = ?,
            ExperienceLevel = ?,
            HourlyRate = ?,
            Availability = ?,
            About = ?,
            Education = ?,
            Institution = ?,
            PreviousCompany = ?,
            ExperienceDescription = ?

        WHERE FreelancerID = ?
    ";

    executeQuery($sql, [
        $name,
        $phone,
        $experience,
        $portfolio,
        $location,
        $title,
        $level,
        $rate,
        $availability,
        $about,
        $education,
        $institution,
        $company,
        $experienceDescription,
        $freelancerID
    ]);

    $stmt = executeQuery(
        "SELECT * FROM Freelancer WHERE FreelancerID = ?",
        [$freelancerID]
    );

    $updatedProfile = sqlsrv_fetch_array(
        $stmt,
        SQLSRV_FETCH_ASSOC
    );

    sendResponse(
        true,
        $updatedProfile,
        "Profile updated successfully."
    );
}

sendResponse(false, null, "Method not allowed.", 405);

?>
