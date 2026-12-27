<?php

include_once 'header.php';

include 'navigation.php';

$has_campaign_access = AccessControl::hasAccessCampaign($current_person, $current_larp->CampaignId);
$may_release_intrigues = AccessControl::mayReleaseIntrigues($current_person, $current_larp);

// Den som bara är arrangör för lajvet ser bara delen om intrigerna
if (!$has_campaign_access && !$may_release_intrigues) {
    exit;
}

$param = date_format(new Datetime(),"suv");

?>
    <div class="content">   
        <h1>Status</h1>
        <div>
        <table>
        <?php if ($has_campaign_access) { ?>
	    <tr><td style="font-weight: normal;">
            Anmälan är 
            <?php if ($current_larp->RegistrationOpen == 1) {
                echo "öppen";
                echo "<br>Efter sista anmälningsdatum går alla anmälningar in på reservlistan så länge anmälan är öppen.";
                $openButton = "Stäng";
            }
            else {
                echo "stängd";
                $openButton = "Öppna";
            }
                  
                ?>
                </td><td>
			<form action="logic/toggle_larp_registration_open.php">
            <input type="submit" value="<?php echo $openButton;?>"></form>
            </td></tr>
        <?php } ?>
            <tr><td style="font-weight: normal;">
	
		Intrigerna är 
            <?php if ($current_larp->isIntriguesReleased()) {
                echo "släppta";
                echo "<br>Ett mail med alla intriger har skickats ut och deltagarna kan se intrigerna när de loggar in.";
            }
            else {
                echo "inte släppta.<br>När man skickar ut intrigerna första gången släpps de även inne i systemet så att användare som loggar in kan läsa sina intriger.<br>Du kommer att få möjlighet att skriva ett medföljande brev.";
            }
                  
                ?>
                </td><td>
                <?php if ($may_release_intrigues) { ?>
				<form action='../common/contact_email.php'  method="post" >
				<input type=hidden name="isLarp" value='1'>
				<input type=hidden name="send_intrigues" value=<?php echo $param ?>>
                <input type='submit' value='Skicka ut intrigerna'></form>
                <br>
                <?php if (!$current_larp->isIntriguesReleased()) { ?>
				<form action='logic/release_intrigues.php'  method="post"  onsubmit="return confirm('Är du säker på att intrigerna ska vara läsbara för alla deltagare?\nDetta går inte att ångra.')">
                <input type='submit' value='Släpp intrigerna (utan att skicka ut dem)'></form>
				<?php }?>
				<?php } else { ?>
				Bara lajvets arrangörer och kampanjens huvudarrangör kan släppa och skicka ut intrigerna.
				<?php } ?>
        </td></tr>
        <?php if ($has_campaign_access) { ?>
        <tr><td style="font-weight: normal;">
		Boendet är 
            <?php if ($current_larp->isHousingReleased()) {
                echo "släppt";
                echo "<br>Ett mail med hur alla bor har skickats ut och deltagarna kan se var de ska bo när de loggar in.";
            }
            else {
                echo "inte släppt.";
                echo "<br>När man skickar ut boendet första gången släpps de även inne i systemet så att användare som loggar in kan läsa hur de ska bo.<br>Du kommer att få möjlighet att skriva ett medföljande brev.";
            }
                  
                ?>
        </td>
        <td>
		<form action='../common/contact_email.php'  method="post" >
				<input type=hidden name="isLarp" value='1'>
				<input type=hidden name="send_housing" value=<?php echo $param ?>>
			
        <input type='submit' value='Skicka ut boendet'>
		</form>
		</td></tr>
		
        <tr><td style="font-weight: normal;">
		Incheckningsinformation<br>
		QR-koden kommer att bifogas, men övrig information får du skriva in.
        </td>
        <td>
		<form action='../common/contact_email.php'  method="post" >
				<input type=hidden name="isLarp" value='1'>
				<input type=hidden name="send_checkin" value=<?php echo $param ?>>
			
        <input type='submit' value='Skicka ut incheckningsinformation'>
		</form>
		</td></tr>
        <?php } ?>
		</table>


</body>

</html>        