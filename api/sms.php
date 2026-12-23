<?php

// Update the path below to your autoload.php,
// see https://getcomposer.org/doc/01-basic-usage.md
require_once "../vendor/autoload.php";

use Twilio\Rest\Client;

// Find your Account SID at twilio.com/console
// Provision API Keys at twilio.com/console/runtime/api-keys
// and set the environment variables. See http://twil.io/secure
// For local testing, you can use your Account SID and Auth token
$apiKey = getenv('TWILIO_API_KEY');
$apiSecret = getenv('TWILIO_SECRET_KEY');
$sid = getenv('TWILIO_SID');

$twilio = new Client($apiKey, $apiSecret, $sid);

$message = $twilio->messages->create(
    "+19702867834", // To
    [
        "body" =>
            "This is the ship that made the Kessel Run in fourteen parsecs?",
        "from" => "+19705172556",
    ],
);

print $message->body;