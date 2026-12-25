<?php

// Update the path below to your autoload.php,
// see https://getcomposer.org/doc/01-basic-usage.md
require_once "../vendor/autoload.php";

use Twilio\Rest\Client;

// Find your Account SID at twilio.com/console
// Provision API Keys at twilio.com/console/runtime/api-keys
// and set the environment variables. See http://twil.io/secure
// For local testing, you can use your Account SID and Auth token
include ("../application.php");
require_once "../lib/smslib.php";

send_sms_reminder("970-286-7834", "This is the ship that made the Kessel Run in fourteen parsecs?");


