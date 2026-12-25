<?

/*
This script runs every minute to send out the reservation reminders
*/

include ("../application.php");
require '../vendor/autoload.php';
require_once '../lib/smslib.php';

date_default_timezone_set('GMT');

$service = new ReminderService();

$service->checkFor24HoursAhead();
$service->checkTimedSchedule();


class ReminderService{
	
	
	/*
	*
	* This is for sending out reminders at a specific time of day
	*
	*/
	public function checkTimedSchedule(){
		
		$query = "SELECT sites.siteid, sites.sitename, sites.clubid, clubs.clubname, clubs.timezone, sites.reminders
						FROM tblClubSites sites
						INNER JOIN tblClubs clubs ON sites.clubid =  clubs.clubid
						WHERE sites.reminders IN ('5','6','7','8','9','10')
						AND sites.enable = 'y'";
	
	  	$result = db_query($query);
		while($sites_array = mysqli_fetch_array($result) ){
				
			$tzdelta = $sites_array['timezone'] * 3600;
			$curtime = time() + $tzdelta;
			$current_hour = gmdate("G", $curtime);
			$current_minute = gmdate("i", $curtime);

			$siteprefs = getSitePreferences($sites_array['siteid']);
			$_SESSION["siteprefs"] = $siteprefs;
						
			if( $current_hour == $sites_array['reminders'] && $current_minute == "00"){

				if (isDebugEnabled(2)) logMessage("ReminderService.send-remindercheckTimedSchedule: ".$sites_array['sitename'] ." has a reminder set for ". $sites_array['reminders']. " Processing...");

				//Get all of the reservations for the next 24 hours
				$in24hours = $curtime + (60*60*24);
				
				$reservations = "SELECT reservations.reservationid, 
									reservations.usertype, 
									courts.courtname, 
									reservations.time, 
									matchtype.name
							 	FROM tblReservations reservations
									INNER JOIN tblCourts courts ON courts.courtid = reservations.courtid
									INNER JOIN tblMatchType matchtype ON matchtype.id = reservations.matchtype
								WHERE reservations.time >= $curtime 
									AND reservations.time <= $in24hours
									AND reservations.enddate IS NULL
									AND courts.siteid = ".$sites_array['siteid']."
									AND reservations.guesttype = 0
									AND reservations.eventid = 0";

					$res_result = db_query($reservations);

					if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.checkTimedSchedule:  found ". mysqli_num_rows($res_result) ." reservations");
						
					while( $res_array = mysqli_fetch_array($res_result ) ){

						$this->sendReminder($res_array['usertype'],
									$res_array['reservationid'],
									$res_array['name'],
									$res_array['courtname'],
									$res_array['time'],
									$sites_array['clubname'],
									$sites_array['clubid']);
					}


					//Send reminders for Events	 
					$eventreservations = "SELECT reservations.reservationid, 
												courts.courtname, 
												reservations.time,
												courtevents.eventname,
												courtevents.playerlimit,
												courts.courttypeid,
												courts.clubid,
												(
										SELECT COUNT(*) FROM tblCourtEventParticipants participants
										INNER JOIN tblReservations b on b.reservationid = participants.reservationid
										WHERE b.reservationid = reservations.reservationid
												) AS spotstaken
										FROM tblReservations reservations
											INNER JOIN tblCourts courts ON courts.courtid = reservations.courtid
											INNER JOIN tblEvents courtevents ON courtevents.eventid = reservations.eventid
											LEFT JOIN tblCourtEventParticipants people ON people.reservationid = reservations.reservationid
										WHERE reservations.time >= $curtime 
											AND reservations.time <= $in24hours
											AND reservations.enddate IS NULL
											AND courts.siteid = ".$sites_array['siteid']."
											AND reservations.eventid > 0";

					$event_result = db_query($eventreservations);

						
					while( $event_array = mysqli_fetch_array($event_result ) ){

						if( $event_array['playerlimit'] > $event_array['spotstaken'] ){

							$this->sendEventReminder($event_array['reservationid'],
									$event_array['eventname'],
									$event_array['courtname'],
									$event_array['time'],
									$sites_array['clubname'],
									$event_array['courttypeid'],
									$sites_array['clubid']); 
						}
						
					}
			} 		
									
		}
						
		unset($_SESSION["siteprefs"]);	
						
	}
	
	
	/*
	*
	* This is for the option for sending reminders 24 hours in advance
	*
	*/
	public function checkFor24HoursAhead(){

		if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.checkFor24HoursAhead: checking for reservations 24 hours ahead");

	    // for each club site look up the setting
	    $query = "SELECT sites.siteid, sites.sitename, sites.clubid, clubs.clubname, clubs.timezone
					FROM tblClubSites sites
					INNER JOIN tblClubs clubs ON sites.clubid =  clubs.clubid
					WHERE reminders = '24'
					AND sites.enable = 'y'
					";

		$result = db_query($query);
		while($sites_array = mysqli_fetch_array($result) ){

			$siteprefs = getSitePreferences($sites_array['siteid']);
			$_SESSION["siteprefs"] = $siteprefs;
			
			$tzdelta = $sites_array['timezone'] * 3600;
			$curtime = time() + $tzdelta;
			
			$current_hour = gmdate("G", $curtime);
			$current_minute = gmdate("i", $curtime);
			$current_month = gmdate("n", $curtime);
			$current_day = gmdate("j", $curtime);
			$current_year = gmdate("Y", $curtime);

			$interval_time = gmmktime ($current_hour,$current_minute,0,$current_month,$current_day,$current_year);
			
			
			$in24hours = $interval_time + (60*60*24);

			if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.checkFor24HoursAhead: checking .".$sites_array['sitename']." for reservations at $in24hours");

			// Get the reservations that are 24 hours from now for this site 

			$reservations = "SELECT reservations.reservationid, 
									reservations.usertype, 
									courts.courtname, 
									reservations.time, 
									matchtype.name
								FROM tblReservations reservations
									INNER JOIN tblCourts courts ON courts.courtid = reservations.courtid
									INNER JOIN tblMatchType matchtype ON matchtype.id = reservations.matchtype
								WHERE reservations.time = $in24hours 
									AND reservations.enddate IS NULL
									AND courts.siteid = ".$sites_array['siteid']."
									AND reservations.guesttype = 0
									AND reservations.eventid = 0";

			$res_result = db_query($reservations);

			while( $res_array = mysqli_fetch_array($res_result ) ){
				
			if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.checkFor24HoursAhead: sending reminder for reservationid ".$res_array['reservationid']." for ".$sites_array['sitename']);
			
				$this->sendReminder($res_array['usertype'],
						 $res_array['reservationid'],
						 $res_array['name'],
						 $res_array['courtname'],
						 $res_array['time'],
						 $sites_array['clubname'],
						 $sites_array['clubid']);
			}

			//Send reminders for Events	 
			$eventreservations = "SELECT reservations.reservationid, 
										courts.courtname, 
										reservations.time,
										courtevents.eventname,
										courtevents.playerlimit,
										courts.courttypeid,
										courts.clubid,
								(
								SELECT count(*) FROM tblCourtEventParticipants participants
								INNER JOIN tblReservations b on b.reservationid = participants.reservationid
								WHERE b.reservationid = reservations.reservationid
										) AS spotstaken
								FROM tblReservations reservations
									INNER JOIN tblCourts courts ON courts.courtid = reservations.courtid
									LEFT JOIN tblCourtEventParticipants people ON people.reservationid = reservations.reservationid
									INNER JOIN tblEvents courtevents ON courtevents.eventid = reservations.eventid
								WHERE reservations.time = $in24hours 
									AND reservations.enddate IS NULL
									AND courts.siteid = ".$sites_array['siteid']."
									AND reservations.eventid > 0
									AND reservations.lastmodified < TIMESTAMPADD(HOUR,-2,NOW())";


			$event_result = db_query($eventreservations);
				
			while( $event_array = mysqli_fetch_array($event_result ) ){

				if( $event_array['playerlimit'] > $event_array['spotstaken'] ){
					$this->sendEventReminder($event_array['reservationid'],
								$event_array['eventname'],
								$event_array['courtname'],
								$event_array['time'],
								$sites_array['clubname'],
								$event_array['courttypeid'],
								$sites_array['clubid']);
								
				}
			}

		}

		unset($_SESSION["siteprefs"]);

	}


/*
*
* Sends reminders for doubles and singles
*
*/
private function sendReminder($usertype, $reservationid, $matchtype, $courtname, $time, $clubname, $clubid){
	
		// For singles reservations
		if( $usertype == 0 ){

			$this->sendSinglesReminder($reservationid, 
								$matchtype, 
								$courtname, 
								$time, 
								$clubname,
								$clubid);

		} 
		// Send email for the doubles
		elseif( $usertype == 1 ){

			$this->sendDoublesReminder($reservationid,
								$matchtype, 
								$courtname, 
								$time, 
								$clubname,
								$clubid);

		}
		
	
}
	
/*
*
* This is just for sending out doubles reminders
*
*/
private function sendDoublesReminder($reservationid, $matchtype, $courtname, $time, $clubname, $clubid){
	
	if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.sendDoublesReminder: sending out a doubles reminder for $clubname");
	
	$doubles_query = "SELECT users.firstname, users.lastname, users.email, users.cellphone, clubuser.recsms
							FROM tblkpUserReservations details
							INNER JOIN tblkpTeams teams ON details.userid = teams.teamid
							INNER JOIN tblUsers users ON teams.userid = users.userid
							LEFT JOIN tblClubUser clubuser ON users.userid = clubuser.userid
								AND clubuser.clubid = $clubid
								AND clubuser.enddate IS NULL
							WHERE reservationid = $reservationid
							AND details.userid != 0
							AND details.usertype = 1";
							
	$doubles_result = db_query($doubles_query);

	if(mysqli_num_rows($doubles_result) != 4 ){
		if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.sendDoublesReminder: $reservationid is not a full doubles reservation, skipping");
		return;
	}
		
	$player_one = mysqli_fetch_array($doubles_result);
	$player_two = mysqli_fetch_array($doubles_result);
	$player_three = mysqli_fetch_array($doubles_result);
	$player_four = mysqli_fetch_array($doubles_result);

	if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.sendDoublesReminder: sending out a doubles reminder for $clubname for $player_one[firstname] $player_one[lastname], $player_two[firstname] $player_two[lastname], $player_three[firstname] $player_three[lastname], and $player_four[firstname] $player_four[lastname] at $time on $courtname for $matchtype");
		
	// partner, matchtype, otherguy1, otherguy2, courtname, time
	$var = new clubpro_obj;
	$var->matchtype = $matchtype;
	$var->courtname = $courtname;
	$var->time = gmdate("l F j g:i a", $time); 
		
	//send email to player 1
	$var->partner = $player_two['firstname']." ".$player_two['lastname'];
	$var->otherguy1 = $player_three['firstname']." ".$player_three['lastname'];
	$var->otherguy2 = $player_four['firstname']." ".$player_four['lastname'];
		
	$emailbody = read_template($_SESSION["CFG"]["templatedir"] . "/email/doubles_reminder.php", $var);
	$emailbody = nl2br($emailbody);	
	
	$subject = "$clubname - Match Reminder";
		
	$content = new clubpro_obj;
	$content->line1 = $emailbody;
	$content->clubname = $clubname;
	
	$to_emails = array();
	$to_email = $player_one['email'];
    $to_emails[$to_email] = array(
            'name' => $player_one['firstname']
     );

	 send_email($subject, $to_emails, $content, "Doubles Reminders");
		
	//send email to player 2
	$var->partner = $player_one['firstname']." ".$player_one['lastname'];
	
	$emailbody = read_template($_SESSION["CFG"]["templatedir"] . "/email/doubles_reminder.php", $var);
	$emailbody = nl2br($emailbody);
	$content->line1 = $emailbody;
	
	$to_emails = array();
	$to_email = $player_two['email'];
    $to_emails[$to_email] = array(
            'name' => $player_two['firstname']
     );
		
	 send_email($subject, $to_emails, $content, "Doubles Reminders");
		
	//send email to player 3
	$var->partner = $player_four['firstname']." ".$player_four['lastname'];
	$var->otherguy1 = $player_one['firstname']." ".$player_one['lastname'];
	$var->otherguy2 = $player_two['firstname']." ".$player_two['lastname'];
		
	$emailbody = read_template($_SESSION["CFG"]["templatedir"] . "/email/doubles_reminder.php", $var);
	$emailbody = nl2br($emailbody);
	$content->line1 = $emailbody;
	
	$to_emails = array();
	$to_email = $player_three['email'];
    $to_emails[$to_email] = array(
        'name' => $player_three['firstname']
     );

	 send_email($subject, $to_emails, $content, "Doubles Reminders");
		
	//send email to player 4
	$var->partner = $player_three['firstname']." ".$player_three['lastname'];
	$emailbody = read_template($_SESSION["CFG"]["templatedir"] . "/email/doubles_reminder.php", $var);
	$emailbody = nl2br($emailbody);
	$content->line1 = $emailbody;
		
	$to_emails = array();
	$to_email = $player_four['email'];
    $to_emails[$to_email] = array(
          'name' => $player_four['firstname']
      );

	  send_email($subject, $to_emails, $content, "Doubles Reminders");

	foreach ([$player_one, $player_two, $player_three, $player_four] as $player) {
		if ($player['recsms'] === 'y') {
			$smsBody = $content->line1  . " Reply STOP to opt out.";
			send_sms_reminder($player['cellphone'], $smsBody);
		}
	}
}


/*
*
* This is just for sending out singles reminders
*
*/
private function sendSinglesReminder($reservationid, $matchtype, $courtname, $time, $clubname, $clubid){
	
		
	$singles_query = "SELECT users.firstname, users.lastname, users.email, users.cellphone, clubuser.recsms
						FROM tblkpUserReservations details
						INNER JOIN tblUsers users ON details.userid = users.userid
						LEFT JOIN tblClubUser clubuser ON users.userid = clubuser.userid
							AND clubuser.clubid = $clubid
							AND clubuser.enddate IS NULL
						WHERE reservationid = $reservationid
						AND details.userid != 0";
						
	$singles_result = db_query($singles_query);
	
	if(mysqli_num_rows($singles_result) != 2 ){
		if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.sendSinglesReminder: $reservationid is not a full singles reservations, skipping");
		return;
	}

	$player_one = mysqli_fetch_array($singles_result);
	$player_two = mysqli_fetch_array($singles_result);

	if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.sendSinglesReminder: sending out a singles reminder for $clubname for $player_one[firstname] $player_one[lastname] and $player_two[firstname] $player_two[lastname] at $time on $courtname for $matchtype");
	
	
	// matchtype, courtname, time, otherguy
	$var = new clubpro_obj;
	$var->matchtype = $matchtype;
	$var->courtname = $courtname;
	$var->time = gmdate("l F j g:i a", $time);
	$var->otherguy = $player_two['firstname']." ". $player_two['lastname'];

	$emailbody = read_template($_SESSION["CFG"]["templatedir"] . "/email/singles_reminder.php", $var);
    $emailbody = nl2br($emailbody);	

	$subject = "$clubname - Match Reminder";
	
	$content = new clubpro_obj;
    $content->line1 = $emailbody;
    $content->clubname = $clubname;
	
	$to_emails = array();
	$to_email = $player_one['email'];
    $to_emails[$to_email] = array(
        'name' => $player_one['firstname']
    );

	//Send email to player one
	send_email($subject, $to_emails, $content, "Singles Reminders");
	
	//Send email to player two
	$var->otherguy = $player_one['firstname']." ". $player_one['lastname'];	
	$emailbody = read_template($_SESSION["CFG"]["templatedir"] . "/email/singles_reminder.php", $var);
	$emailbody = nl2br($emailbody);	
	$content->line1 = $emailbody;
	
	$to_emails = array();
	$to_email = $player_two['email'];
    $to_emails[$to_email] = array(
        'name' => $player_two['firstname']
    );
		
	send_email($subject, $to_emails, $content, "Singles Reminders");

	foreach ([$player_one, $player_two] as $player) {
		if ($player['recsms'] === 'y') {
			$smsbody = $content->line1  . " Reply STOP to opt out.";
			send_sms_reminder($player['cellphone'], $smsBody);
		}
	}
}

/*
*
* This is reminders for events (for the whole club)
*
*/
private function sendEventReminder($reservationid, $eventname, $courtname, $time, $clubname, $courttypeid, $clubid){

	if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.sendEventReminder: sending out an event reminder for $clubname");
	
	$emailidquery = "SELECT users.firstname, users.lastname, users.email, users.cellphone,
							clubuser.recemail, clubuser.recsms
					   FROM tblUsers users
						INNER JOIN tblUserRankings rankings ON rankings.userid = users.userid
						INNER JOIN tblClubUser clubuser ON users.userid = clubuser.userid
					   WHERE users.userid = rankings.userid
					   AND users.userid = clubuser.userid
					   AND (clubuser.recemail='y' OR clubuser.recsms='y')
					   AND clubuser.clubid = $clubid
					   AND rankings.courttypeid=$courttypeid
					   AND rankings.usertype = 0
					   AND clubuser.enable= 'y'
					   AND clubuser.enddate IS NULL";

	$event_result = db_query($emailidquery);

	 $to_emails = array();
	 while ($emailidarray = mysqli_fetch_array($event_result)) {

		if (!empty($emailidarray['firstname'])
			&& !empty($emailidarray['lastname'])
			&& !empty($emailidarray['email'])
			&& $emailidarray['recemail'] === 'y') {

				$to_email = $emailidarray['email'];
	            $to_emails[$to_email] = array(
	                'name' => $emailidarray['firstname']
	            );
			} else {
				if (isDebugEnabled(2)) logMessage("ReminderService.send-reminder.sendEventReminder: incomplete account for ".$emailidarray['firstname']." ".$emailidarray['lastname']." ".$emailidarray['email']);
			}

	 }
	$var = new clubpro_obj;
	$var->eventname = $eventname;
	$var->courtname = $courtname;
	$var->time = gmdate("l F j g:i a", $time);

	$emailbody = read_template($_SESSION["CFG"]["templatedir"] . "/email/event_reminder.php", $var);
	$emailbody = nl2br($emailbody);	

	$content = new clubpro_obj;
	$content->line1 = $emailbody;
	$content->clubname = $clubname;
	$subject = "$clubname - There are still spots available for the $eventname";

	//Send the email
    send_email($subject, $to_emails, $content, "Event Reminders");


}

}


?>