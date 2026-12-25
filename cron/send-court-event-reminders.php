<?

include ("../application.php");
require '../vendor/autoload.php';
require_once '../lib/smslib.php';

date_default_timezone_set('GMT');

$service = new CourtEventReminderService();
$service->sendReminders();

class CourtEventReminderService{

    public function sendReminders(){
        
        if (isDebugEnabled(2)) logMessage("CourtEventReminderService.sendReminders: Starting up.");
        
        $query = "SELECT sites.siteid, sites.sitename, sites.reminders, sites.clubid, clubs.clubname, clubs.timezone
                    FROM tblClubSites sites
                    INNER JOIN tblClubs clubs ON sites.clubid = clubs.clubid
                    WHERE sites.reminders IN ('5','6','7','8','9','10','24')
                    AND sites.enable = 'y' ";

        $sites = db_query($query);

        while($site = mysqli_fetch_array($sites)){
            $reminderSetting = (string)$site['reminders'];
            $localTime = time() + ((int)$site['timezone'] * 3600);
            $currentHour = (int)gmdate("G", $localTime);
            $currentMinute = gmdate("i", $localTime);
            $intervalTime = gmmktime(
                $currentHour,
                (int)$currentMinute,
                0,
                (int)gmdate("n", $localTime),
                (int)gmdate("j", $localTime),
                (int)gmdate("Y", $localTime)
            );

            if ($reminderSetting === '24') {
                if ($currentMinute !== '00') {
                   $skipMessage = "CourtEventReminderService.sendReminders: {$site['sitename']} has a remindersetting of {$site['reminders']} but the current minute is not 00, skipping.";
                   if (isDebugEnabled(2)) {
                       logMessage($skipMessage);
                   }
                   continue;
                }

                $startTime = $intervalTime + (23 * 60 * 60);
                $endTime = $intervalTime + (24 * 60 * 60);
            } else {
                if ($currentHour !== (int)$reminderSetting || $currentMinute !== '00') {
                   $skipMessage = "CourtEventReminderService.sendReminders: {$site['sitename']} has a remindersetting of {$site['reminders']} but the current hour is not {$reminderSetting} or the current minute is not 00, skipping.";
                   if (isDebugEnabled(2)) {
                       logMessage($skipMessage);
                   }
                   continue;    
                }

                $startTime = $localTime;
                $endTime = $intervalTime + (24 * 60 * 60);
            }

            $starttimestring = gmdate("Y-m-d H:i:s", $startTime);
            $endtimestring = gmdate("Y-m-d H:i:s", $endTime);

            if (isDebugEnabled(2)) {
                logMessage("CourtEventReminderService.sendReminders:  {$site['sitename']} has a remindersetting of {$site['reminders']} processing for $starttimestring to $endtimestring");
            }

            $_SESSION["siteprefs"] = getSitePreferences($site['siteid']);
            $this->sendSiteReminders($site, $startTime, $endTime);
        }

        //if no sites were found, log a message
        if (mysqli_num_rows($sites) == 0) {
            if (isDebugEnabled(2)) {
                logMessage("CourtEventReminderService.sendReminders: No sites found with reminders enabled.");
            }
        }   

        if (isDebugEnabled(2)) logMessage("CourtEventReminderService.sendReminders: Finished.");

        unset($_SESSION["siteprefs"]);
    }

    private function sendSiteReminders($site, $startTime, $endTime){
        $query = "SELECT reservations.time, courts.courtname, events.eventname,
                         users.firstname, users.email, users.cellphone, clubuser.recsms
                    FROM tblReservations reservations
                    INNER JOIN tblCourts courts ON courts.courtid = reservations.courtid
                    INNER JOIN tblEvents events ON events.eventid = reservations.eventid
                    INNER JOIN tblCourtEventParticipants participants ON participants.reservationid = reservations.reservationid
                    INNER JOIN tblUsers users ON users.userid = participants.userid
                    LEFT JOIN tblClubUser clubuser ON clubuser.userid = users.userid
                      AND clubuser.clubid = {$site['clubid']}
                      AND clubuser.enddate IS NULL
                    WHERE reservations.time >= $startTime
                      AND reservations.time < $endTime
                      AND reservations.enddate IS NULL
                      AND reservations.eventid > 0
                      AND courts.siteid = {$site['siteid']}
                      AND participants.enddate IS NULL";

        $events = db_query($query);

        while($event = mysqli_fetch_array($events)){
            if ($event['recsms'] === 'y') {
                $smsBody = "{$site['clubname']}: Reminder: you're signed up for {$event['eventname']} at " .
                    "{$event['courtname']} on " . gmdate("D M j g:i A", $event['time']) .
                    ". Reply STOP to opt out.";
                send_sms_reminder($event['cellphone'], $smsBody);
            }

            if (empty($event['email'])) {
                if (isDebugEnabled(2)) {
                    logMessage("CourtEventReminderService.sendReminders: missing email for {$event['firstname']}");
                }
                continue;
            }

            $this->sendReminder(
                $event['firstname'],
                $event['email'],
                $event['eventname'],
                $event['courtname'],
                $event['time'],
                $site['clubname']
            );
        }
    }

    private function sendReminder($firstname, $email, $eventname, $courtname, $time, $clubname){
        $var = new clubpro_obj;
        $var->eventname = $eventname;
        $var->courtname = $courtname;
        $var->time = gmdate("l F j g:i a", $time);

        $emailbody = read_template($_SESSION["CFG"]["templatedir"] . "/email/court_event_reminder.php", $var);
        $content = new clubpro_obj;
        $content->line1 = nl2br($emailbody);
        $content->clubname = $clubname;

        $toEmails = array(
            $email => array(
                'name' => $firstname
            )
        );

        if (isDebugEnabled(2)) {
            logMessage("CourtEventReminderService.sendReminder: sending a reminder to $firstname ($email)");
        }

        send_email("$clubname - Court Event Reminder", $toEmails, $content, "Court Event Reminders");
    }
}

?>
