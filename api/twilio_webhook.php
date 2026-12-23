<?php
# php -S localhost:3000
# ngrok http 3000

require_once "../vendor/autoload.php";
use Twilio\TwiML\MessagingResponse;

// Set the content-type to XML to send back TwiML from the PHP SDK
header("content-type: text/xml");

$response = new MessagingResponse();

$incomingBody = isset($_POST["Body"]) ? strtoupper(trim((string) $_POST["Body"])) : "";
$incomingPhone = isset($_POST["From"]) ? normalizePhone((string) $_POST["From"]) : "";

if ($incomingBody === "HELP") {
    $response->message(
        "Sportsynergy: For help, contact support@sportsynergy.net. Reply STOP to opt out of text messages."
    );
} elseif ($incomingBody === "SUBSCRIBE" || $incomingBody === "UNSUBSCRIBE" || $incomingBody === "STOP") {
    $subscribed = $incomingBody === "SUBSCRIBE";
    $updated = updateSmsPreference($incomingPhone, $subscribed);

    if ($updated) {
        $response->message(
            $subscribed
                ? "Sportsynergy: You have been subscribed to SMS notifications. Reply HELP for help or STOP to opt out."
                : "Sportsynergy: You have been unsubscribed from SMS notifications. Reply HELP for help."
        );
    } else {
        $response->message(
            "Sportsynergy: We could not find an account associated with this phone number."
        );
    }
} else {
    $response->message(
        "The Robots are coming! Head for the hills!"
    );
}

echo $response;

function normalizePhone($phone)
{
    $digits = preg_replace("/\D/", "", (string) $phone);

    if (strlen($digits) === 11 && substr($digits, 0, 1) === "1") {
        $digits = substr($digits, 1);
    }

    return $digits;
}

function updateSmsPreference($phone, $subscribed)
{
    if ($phone === "") {
        return false;
    }

    $host = getenv("CLUBPRO_DB_HOST") ?: "db";
    $dbname = getenv("CLUBPRO_DB_NAME");
    $dbuser = getenv("CLUBPRO_DB_USER");
    $dbpass = getenv("CLUBPRO_DB_PASS");

    if ($dbname === false || $dbuser === false || $dbpass === false) {
        return false;
    }

    mysqli_report(MYSQLI_REPORT_OFF);
    $dbh = @mysqli_connect($host, $dbuser, $dbpass, $dbname);
    if (!$dbh) {
        return false;
    }

    $result = mysqli_query(
        $dbh,
        "SELECT userid, cellphone, workphone, homephone FROM tblUsers WHERE enddate IS NULL"
    );
    if (!$result) {
        mysqli_close($dbh);
        return false;
    }

    $userIds = [];
    while ($user = mysqli_fetch_assoc($result)) {
        foreach (["cellphone", "workphone", "homephone"] as $phoneField) {
            if (normalizePhone($user[$phoneField]) === $phone) {
                $userIds[] = (int) $user["userid"];
                break;
            }
        }
    }
    mysqli_free_result($result);

    if (empty($userIds)) {
        mysqli_close($dbh);
        return false;
    }

    $userIds = array_values(array_unique($userIds));
    $preference = $subscribed ? "y" : "n";
    $idList = implode(",", $userIds);
    $updated = mysqli_query(
        $dbh,
        "UPDATE tblClubUser SET recsms = '" . mysqli_real_escape_string($dbh, $preference) . "' "
        . "WHERE userid IN (" . $idList . ")"
    );

    mysqli_close($dbh);
    return $updated ? true : false;
}