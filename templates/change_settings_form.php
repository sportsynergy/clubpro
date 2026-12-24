<div class="mb-5">
<p class="bigbanner"><? pv($DOC_TITLE) ?></p>
</div>


  <form name="entryform" method="post" action="<?=$ME?>">
    
   <div class="mb-3">
    <label for="username" class="form-label">Username:</label>
    <input class="form-control" id="username" name="username" type="text" aria-label="Username" value="<? pv($frm["username"]) ?>" disabled>
  </div>

  <div class="mb-3">
    <label for="sportsynergyid" class="form-label">Sportsynergy Id:</label>
    <input class="form-control" id="sportsynergyid" name="sportsynergyid" type="text" aria-label="Username" value="<? pv($frm["userid"]) ?>" disabled>
  </div>

  <div class="mb-3">
    <label for="firstname" class="form-label">First Name:</label>
    <input class="form-control" id="firstname" name="firstname" type="text" aria-label="Firstname" value="<? pv($frm["firstname"]) ?>">
    <? is_object($errors) ? err($errors->firstname) : ""?>
  </div>

  <div class="mb-3">
    <label for="lastname" class="form-label">Last Name:</label>
    <input class="form-control" id="lastname" name="lastname" type="text" aria-label="Lastname" value="<? pv($frm["lastname"]) ?>">
    <? is_object($errors) ? err($errors->lastname) : ""?>
  </div>
  
  <div class="mb-3">
    <label for="email" class="form-label">Email:</label>
    <input class="form-control" id="email" name="email" type="email"  aria-label="Email" value="<? pv($frm["email"]) ?>">
    <div id="emailHelp" class="form-text">We'll never share your email with anyone else.</div>
    <? is_object($errors) ? err($errors->email) : ""?>
  </div>

  <div class="mb-3">
    <label for="homephone" class="form-label">Home Phone:</label>
    <input class="form-control" name="homephone" id="homephone" type="text" aria-label="Home Phone" value="<? pv($frm["homephone"]) ?>">
    <? is_object($errors) ? err($errors->homephone) : ""?>
  </div>
  
  <div class="mb-3">
    <label for="workphone" class="form-label">Work Phone:</label>
    <input class="form-control" name="workphone" id="workphone" type="text"  aria-label="Work Phone" value="<? pv($frm["workphone"]) ?>">
    <? is_object($errors) ? err($errors->workphone) : ""?>
  </div>
          
   <div class="mb-3">
    <label for="mobilephone" class="form-label">Mobile Phone:</label>
    <input class="form-control" name="cellphone" id="mobilephone" type="text"  aria-label="Mobile Phone" value="<? pv($frm["cellphone"]) ?>">
    <? is_object($errors) ? err($errors->cellphone) : ""?>
  </div>  
  
  
       
  <div class="mb-3">
    <label for="address" class="form-label">Address:</label>
    <textarea class="form-control" id="address" rows="3"><? pv($frm["address"]) ?></textarea>
     <? is_object($errors) ? err($errors->useraddress) : ""?>
  </div>
  
  <div class="mb-3">
      <label for="gender" class="form-label">Receive Email Notifications:</label>
      <select name="recemail" class="form-select" aria-label="Receive Email Notifications">
          <?
              if  ($frm["recemail"]=='y'){

              echo "<option value=\"y\">Yes</option>";
              echo "<option value=\"n\">No</option>";

              }
              else {
              echo "<option value=\"n\">No</option>";
              echo "<option value=\"y\">Yes</option>";
              }
              echo "</select>";
              ?>
      </select>
    </div>

    <div class="mb-3">
      <label for="gender" class="form-label">Receive SMS Notifications:</label>
      <select name="recsms" class="form-select" aria-label="Receive SMS Notifications">
          <?
              if  ($frm["recsms"]=='y'){

              echo "<option value=\"y\">Yes</option>";
              echo "<option value=\"n\">No</option>";

              }
              else {
              echo "<option value=\"n\">No</option>";
              echo "<option value=\"y\">Yes</option>";
              }
              echo "</select>";
              ?>
      </select>
      <div id="smsHelp" class="form-text">By selecting Yes, you agree to receive text messages from Sportsynergy about your court reservations, including confirmations, reminders, and cancellations. Message frequency varies based on your bookings. Msg & data rates may apply. Reply HELP for help or STOP to opt out. See our <a href="https://sportsynergy.net/privacy" target="_blank">privacy policy</a> and our <a href="https://sportsynergy.net/terms" target="_blank">terms of service</a> for more information.</div>
    </div>

  <?  if ( isJumpLadderRankingScheme() ){  
    
      if($frm['recleaguematchnotifications']=='y'){
        $leaguematchselected = "selected"; 
      } 

    }
    ?>
   
    <div class="mb-3">
      <label for="recleaguematchnotifications" class="form-label">Receive League Reminder Notifications:</label>
      <select name="recleaguematchnotifications" id="recleaguematchnotifications" class="form-select" aria-label="Receive League Match Notifications">
         <option value="n">No</option>
          <option value="y" <?=$leaguematchselected?> >Yes</option>
      </select>
    </div>


   
    <? 

    if($frm['available_at_5']==true){
        $selected5 = "checked=checked"; 
    }
    if($frm['available_at_6']==true){
        $selected6 = "checked=checked"; 
    }
    if($frm['available_at_7']==true){
        $selected7 = "checked=checked"; 
    }
    
    ?>

    <label class="form-label">Available Times for Matches:</label>
    <div class="form-check">
    
	  <input class="form-check-input" type="checkbox" name="available_5pm" id="available_5pm"/>
	  <label for="available_5pm" >5pm</label>
    <input class="form-check-input" type="checkbox" name="available_6pm" id="available_6pm" />
	  <label for="available_6pm" >6pm</label>
    <input class="form-check-input" type="checkbox" name="available_6pm" id="available_7pm" />
	  <label for="available_7pm" >7pm</label>
	</div>


  <div class="mt-5">
    <button type="submit" name="submit" class="btn btn-primary" id="submitbutton"onclick="onSubmitButtonClicked()">Update Settings</button>
  </div>
      
  <input type="hidden" name="userid" value="<?pv($userid) ?>">
  <input type="hidden" name="mycourttypes" value="<? pv($mycourtTypes) ?>">
  <input type="hidden" name="mysites" value="<? pv($mysites) ?>">
  <input type="hidden" name="username" value="<? pv($frm["username"]) ?>">
  <input type="hidden" name="submitme" value="submitme">

</form>


  


<script type="text/javascript">

function onSubmitButtonClicked(){

	document.entryform.submit();
}

</script>