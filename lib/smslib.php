<?php

function send_sms_reminder($phoneNumber, $message)
{
    static $twilio = null;

    $apiKey = getenv("TWILIO_API_KEY");
    $apiSecret = getenv("TWILIO_API_SECRET");
    $accountSid = getenv("TWILIO_SID");
    $fromNumber = getenv("TWILIO_FROM_NUMBER") ?: "+19705172556";

    if (isDebugEnabled(1)) {
        logMessage("send_sms_reminder: phoneNumber=$phoneNumber, message=$message");
    }
    
    if (!$apiKey || !$apiSecret || !$accountSid) {
        logMessage("SMS reminder was not sent: Twilio credentials are not configured.");
        return false;
    }

    $digits = preg_replace("/\D/", "", (string) $phoneNumber);
    if (strlen($digits) === 10) {
        $digits = "1" . $digits;
    }
    if (strlen($digits) !== 11 || substr($digits, 0, 1) !== "1") {
        logMessage("SMS reminder was not sent: recipient phone number is invalid. Phone number: $phoneNumber");
        return false;
    }

    try {
        if ($twilio === null) {
            $twilio = new \Twilio\Rest\Client($apiKey, $apiSecret, $accountSid);
        }

        $twilio->messages->create(
            "+" . $digits,
            [
                "body" => $message,
                "from" => $fromNumber,
            ]
        );
        return true;
    } catch (\Throwable $error) {
        logMessage("SMS reminder failed: " . $error->getMessage());
        return false;
    }
}
