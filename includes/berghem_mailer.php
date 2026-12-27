<?php


$root = $_SERVER['DOCUMENT_ROOT'];
include_once $root . '/includes/all_includes.php';

require_once $root . '/pdf/character_sheet_pdf.php';
require_once $root . '/pdf/group_sheet_pdf.php';
require_once $root . '/pdf/invoice_pdf.php';
require_once $root . '/pdf/alchemy_supplier_sheet_pdf.php';
require_once $root . '/pdf/alchemy_alchemist_sheet_pdf.php';
require_once $root . '/pdf/magic_magician_sheet_pdf.php';
require_once $root . '/pdf/vision_sheet_pdf.php';
require_once $root . '/pdf/house_info.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// https://mailtrap.io/blog/phpmailer/

class BerghemMailer {
    public const DaysAutomatic = 7;
    public const DaysManual = 180;
    
    const LARP = 0;
    const CAMPAIGN = 1;
    const ASSOCIATION = 2;    
    const HOUSES = 3;
    
    public static $from = 'info@berghemsvanner.se';
    
    # De underskrifter man får välja mellan för en viss avsändare
    public static function senderTexts(int $sender, Person $person, LARP $larp) {
        switch ($sender) {
            case BerghemMailer::LARP:
                return array("$person->Name för arrangörsgruppen av $larp->Name", "Arrangörerna av $larp->Name");
            case BerghemMailer::CAMPAIGN:
                $campaign = $larp->getCampaign();
                return array("$person->Name för arrangörsgruppen för $campaign->Name", "Arrangörerna av $campaign->Name");
            case BerghemMailer::HOUSES:
                return array("$person->Name för Hus & Läger", "Hus & Läger");
            default:
                return array("$person->Name för Berghems Vänner", "Berghems Vänner");
        }
    }
    
    # Får personen göra det här utskicket?
    # Arrangörer för lajvet får göra alla lajvutskick, men alla får inte släppa intrigerna.
    # Bara styrelsen får skicka i föreningens namn.
    # Hus & Läger får bara skicka till husförvaltare och till de som har bott i något hus.
    # OM-admin får allt genom reglerna i AccessControl.
    public static function maySend(Person $person, LARP $larp, string $type, int $sender, $personIds) {
        if ($sender == BerghemMailer::LARP) {
            if (!AccessControl::hasAccessLarp($person, $larp)) return false;
            
            # När intrigerna väl är släppta får alla arrangörer skicka dem igen till en enskild deltagare
            if ($type == "intrigues" || ($type == "one_intrigue" && !$larp->isIntriguesReleased())) {
                return AccessControl::mayReleaseIntrigues($person, $larp);
            }
            return true;
        }
        
        # Övriga avsändare får bara skicka till utvalda personer
        if ($type != "one" && $type != "several") return false;
        
        switch ($sender) {
            case BerghemMailer::CAMPAIGN:
                return AccessControl::hasAccessLarp($person, $larp);
            case BerghemMailer::ASSOCIATION:
                return AccessControl::hasAccessOther($person, AccessControl::BOARD);
            case BerghemMailer::HOUSES:
                if (AccessControl::isAdmin($person)) return true;
                if (!AccessControl::hasAccessOther($person, AccessControl::HOUSES)) return false;
                $personIds = (array) $personIds;
                if (empty($personIds)) return false;
                foreach ($personIds as $personId) {
                    if (!Housecaretaker::isHousecaretaker($personId) && !Housing::hasHadHousing($personId)) return false;
                }
                return true;
        }
        return false;
    }
    
    # Normalt bör man inte anropa den här direkt utan newWithDefault
    # Attachments skall vara en array med namnen på filerna som nyckel.
    # to_email kan vara en sträng med en epostadress eller en array av sådana strängar
    public static function send($larp, $senderId, $toPersonIds, string $greeting, string $text, string $subject, string $senderText, int $noOfDaysKept, ?array $attachments=[], ?string $cc="") {
        if (is_array($toPersonIds)) {
            foreach ($toPersonIds as $toPersonId) {
                Email::normalCreate($toPersonId, $greeting, $subject, $text, $senderText, $attachments, $noOfDaysKept, $larp, $senderId);
            }
            return true;
        }

        Email::normalCreate($toPersonIds, $greeting, $subject, $text, $senderText, $attachments, $noOfDaysKept, $larp, $senderId);

        return true;   
    }
 
    public static function sendSimpleEmail($larp, $senderId, $toEmails, $name, string $greeting, string $text, string $subject, string $senderText, int $noOfDaysKept, ?array $attachments=[], ?string $cc="") {
        if (is_array($toEmails)) {
            foreach ($toEmails as $toEmail) {
                Email::normalCreateSimple($toEmail, $name, $greeting, $subject, $text, $senderText, $attachments, $noOfDaysKept, $larp, $senderId);
            }
            return true;
        }
        Email::normalCreateSimple($toEmails, $name, $greeting, $subject, $text, $senderText, $attachments, $noOfDaysKept, $larp, $senderId);
        
        return true;
    }
    
    public static function send_guardian_mail(Person $guardian, Person $minor, LARP $larp) {
        $text  = "$minor->Name har angett dig som ansvarig vuxen på lajvet $larp->Name<br>\n";
        $text .= "Om det inte stämmer måste du kontakta arrangörerna på ".$larp->getCampaign()->Email.
        " så att vi kan kontakta $minor->Name och reda ut det.\n";
        $text .= "<br>\n";
        
        
        BerghemMailer::send($larp, NULL, $guardian->Id, "Hej ".$guardian->Name, $text, "Ansvarig vuxen för $minor->Name på $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_user_changed(Person $person, User $new_user) {
        $text  = "Du har nu $person->Name på ditt konto i Omnes Mundi.\n";
        $text .= "<br>\n";
        
        BerghemMailer::sendSimpleEmail(NULL, NULL, array($new_user->Email), $new_user->Name, 'Hej', $text, "Byte av konto för $person->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    
    public static function send_added_role_mail(Role $role, Larp $larp, $senderId) {
        $person = $role->getPerson();
        
        $text  = "Arrangörerna har lagt till en karaktär till din anmälan till lajvet $larp->Name<br>\n";
        $text .= "<br>\n";

        $text .= '* '.$role->Name;
        if (isset($role->GroupId)) {
            $group = $role->getGroup();
            $text .= ", medlem i $group->Name";
            static::send_registration_information_mail_to_group($role, $group, $larp);
        }
        
        $text .= "<br>\n";

        
        BerghemMailer::send($larp, $senderId, $person->Id, "Hej ".$person->Name, $text, "Tilläggsanmälan till $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_registration_information_mail_to_group(Role $role, Group $group, Larp $larp) {
        $admin_person = $group->getPerson();
        if (is_null($admin_person)) return;
        $player = $role->getPerson();
        $text  = "$role->Name ";
        if (!is_null($player) && $player->hasPermissionShowName()) {
            $text .= "spelad av $player->Name ";
        }
        $text .= "är anmäld till $group->Name.<br>\n";
        $text .= "Det gäller lajvet $larp->Name.<br>\n";
        $text .= "<br>\n";
        $text .= "Du kan manuellt ta bort karaktären ur gruppen om det är fel.";
        $text .= "<br>\n";
        
        BerghemMailer::send($larp, null, $admin_person->Id, "Hej ".$admin_person->Name, $text, "Anmälan till $group->Name i $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_registration_mail(Registration $registration) {
        $person = $registration->getPerson();
        
        $larp = $registration->getLARP();
        $roles = $person->getRolesAtLarp($larp);
        
        $campaign = $larp->getCampaign();
        
        $text  = "Du är nu anmäld för att vara med i lajvet $larp->Name<br>\n";
        
        if (is_null($registration->AmountToPay)) {
            $text .= "Din avgift kunde inte beräknas automatiskt. Arrangörerna kommer att skicka ett mail senare med hur mycket du ska betala.<br>";
        } elseif ($registration->AmountToPay == 0) {
            $text .= "Din avgift för lajvet är 0 SEK.<br>";
            
        } else {
            $text .= "För att vara helt anmäld måste du nu betala $registration->AmountToPay SEK till $campaign->Bankaccount ";
            if (!empty($campaign->SwishNumber)) $text .= " eller Swisha till $campaign->SwishNumber ";
            $text .="ange referens: <b>$registration->PaymentReference</b>. ";
            $text .= "Betalas senast ".$registration->paymentDueDate()."<br>\n";
            $host = Environment::getHost();
            if (!empty($campaign->SwishNumber)) $text .= "<br><img width='200' src='$host/includes/display_image.php?Swish=1&RegistrationId=$registration->Id&CampaignId=$campaign->Id'/><br>\n";
        }
        
            $text .= "Din anmälan som deltagare innebär inte att din karaktär är godkänd, utan det är en separat process.</b><br>\n";
        
        if (!$registration->isMember()) {
            $currentYear = date("Y");
            $larpYear = substr($larp->StartDate, 0, 4);
            if ($currentYear == $larpYear) {
                $text .= "Du måste också vara medlem i Berghems vänner. Om du inte redan är medlem kan du bli medlem <b><a href='https://ebas.sverok.se/signups/index/5915' target='_blank'>här</a></b><br>\n";
            } else {
                $text .= "Du måste också vara medlem i Berghems vänner för år $larpYear. Det kan du först bli efter nyår, så vänta tills dess med att betala in avgiften.</b><br>\n";
            }
        }
        $text .= "<br>\n";
        $text .= "Vi kommer att gå igenom karaktärerna du har anmält och godkänna dom för spel.<br>\n";
        $text .= "<br>\n";
        $text .= "De karaktärer du har anmält är:<br>\n";
        foreach ($roles as $role) {
            $text .= '* '.$role->Name;
            if ($role->isMain($larp)) {
                $text .= " - Din huvudkaraktär";
            } 
            if (isset($role->GroupId)) {
                $group = $role->getGroup();
                $text .= ", medlem i $group->Name";
                static::send_registration_information_mail_to_group($role, $group, $larp);
            }
            
            $text .= "<br>\n";
        }
        
        BerghemMailer::send($larp, null, $person->Id, "Hej ".$person->Name, $text, "Bekräftan av anmälan till $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_groupregistration_mail(LARP_Group $larp_group, Person $sender) {
        $group = $larp_group->getGroup();
        $group_leader = $group->getPerson();
        if (is_null($group_leader)) return;
        $larp = $larp_group->getLARP();
//         $campaign = $larp->getCampaign();
        
        $text  = "Gruppen $group->Name är nu anmäld för att vara med i lajvet $larp->Name<br>\n";
        if ($group_leader->Id != $sender->Id) {
            $text  .= "Gruppen har anmälts av $sender->Name.<br>\n";
            
        }
        $text .= "<br>\n";
        if (!$group->isApproved()) {
            $text .= "Vi kommer nu att kontrollera att gruppen är godkänd. När den är godkänd kan gruppens medlemmar anmäla sig.\n";
        } else {
            $text .= "Nu kan gruppens medlemmar anmäla sig.\n";
        }
         
        BerghemMailer::send($larp, null, $group_leader->Id, "Hej ".$group_leader->Name, $text, "Bekräftan av gruppanmälan till $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_updatedpayment_mail(Registration $registration, $senderId) {
        $person = $registration->getPerson();
        
        $larp = $registration->getLARP();
        $campaign = $larp->getCampaign();
        
        $text  = "Din avgift för lajvet lajvet $larp->Name har ändrats.<br>\n";
        if ($registration->AmountToPay == 0) {
            $text .= "Din avgift för lajvet är 0 SEK.<br>";
            
        } else {
            $text .= "För att vara helt anmäld måste du nu betala $registration->AmountToPay SEK till $campaign->Bankaccount ";
            if (!empty($campaign->SwishNumber)) $text .= " eller Swisha till $campaign->SwishNumber ";
            $text .="ange referens: <b>$registration->PaymentReference</b>. ";
            $text .= "Betalas senast ".$registration->paymentDueDate()."<br>\n";
            $host = Environment::getHost();
            if (!empty($campaign->SwishNumber)) $text .= "<br><img width='200' src='$host/includes/display_image.php?Swish=1&RegistrationId=$registration->Id&CampaignId=$campaign->Id'/><br>\n";
        }
        if (!$registration->isMember()) {
            $currentYear = date("Y");
            $larpYear = substr($larp->StartDate, 0, 4);
            if ($currentYear == $larpYear) {
                $text .= "Du måste också vara medlem i Berghems vänner. Om du inte redan är medlem kan du bli medlem <b><a href='https://ebas.sverok.se/signups/index/5915' target='_blank'>här</a></b><br>\n";
            } else {
                $text .= "Du måste också vara medlem i Berghems vänner $larpYear.</b><br>\n";
            }
        }
        $text .= "<br>\n";
        
        BerghemMailer::send($larp, $senderId, $person->Id, "Hej ".$person->Name, $text, "Uppdaterad avgift till $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_unregistration_mail(Registration $registration) {
        $person = $registration->getPerson();
        
        $larp = $registration->getLARP();
        $campaign = $larp->getCampaign();
        $roles = $person->getRolesAtLarp($larp);
        
       
        $text  = "Du har nu blivit avanmäld från lajvet $larp->Name<br>\n";
        if ($registration->hasPayed())  $text .= "För ev återbetalning av lajvavgiften (om det är aktuellt) behöver vi dina kontouppgifter. Skicka dem till $campaign->Email.<br>\n";

        
        foreach ($roles as $role) {
            if (isset($role->GroupId)) {
                $group = $role->getGroup();
                static::send_unregistration_information_mail_to_group($role, $group, $larp);
            }
        }
        
        BerghemMailer::send($larp, null, $person->Id, "Hej ".$person->Name, $text, "Avanmälan från $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_ununregistration_mail(Registration $registration) {
        $person = $registration->getPerson();
        
        $larp = $registration->getLARP();
        $campaign = $larp->getCampaign();
//         $roles = $person->getRolesAtLarp($larp);
        
        
        $text  = "Din anmälan till lajvet $larp->Name har öppnats igen.<br>\n";
        
        if (!$registration->hasPayed() && $registration->AmountToPay > 0) {
            $text .= "<br>\n";
            $text .= "Du ska nu betala $registration->AmountToPay SEK till $campaign->Bankaccount ";
            if (!empty($campaign->SwishNumber)) $text .= " eller Swisha till $campaign->SwishNumber ";
            $text .="ange referens: <b>$registration->PaymentReference</b>. ";
            $text .= "Betalas senast ".$registration->paymentDueDate()."<br>\n";
            $host = Environment::getHost();
            if (!empty($campaign->SwishNumber)) $text .= "<br><img width='200' src='$host/includes/display_image.php?Swish=1&RegistrationId=$registration->Id&CampaignId=$campaign->Id'/><br>\n";
        }
        if (!$registration->isMember()) {
            $text .= "<br>\n";
            
            $currentYear = date("Y");
            $larpYear = substr($larp->StartDate, 0, 4);
            if ($currentYear == $larpYear) {
                $text .= "Du måste också vara medlem i Berghems vänner. Om du inte redan är medlem kan du bli medlem <b><a href='https://ebas.sverok.se/signups/index/5915' target='_blank'>här</a></b><br>\n";
            } else {
                $text .= "Du måste också vara medlem i Berghems vänner $larpYear.</b><br>\n";
            }
        }
       
        
        BerghemMailer::send($larp, null, $person->Id, "Hej ".$person->Name, $text, "Öppnad anmälan till $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_unregistration_information_mail_to_group(Role $role, Group $group, Larp $larp) {
        $admin_person = $group->getPerson();
        if (empty($admin_person)) return;
        $player = $role->getPerson();
        $text  = "$role->Name ";
        if ($player->hasPermissionShowName()) {
            $text .= "spelad av $player->Name ";
        }
        $text .= "är avanmäld från lajvet $larp->Name.<br>\n";
        $text .= "<br>\n";
        
        BerghemMailer::send($larp, null, $admin_person->Id, "Hej ".$admin_person->Name, $text, "Avanmälan från $group->Name i $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    
    public static function send_reserve_registration_mail(Reserve_Registration $reserve_registration) {
        $person = $reserve_registration->getPerson();
        
        $larp = $reserve_registration->getLARP();
        $roles = $person->getReserveRolesAtLarp($larp);
        
        $text  = "Lajvet $larp->Name är fullt, men du står nu på reservlistan.<br>".
                 "Betala inte in något nu. Om du får en plats på lajvet kommer du att få ett mail med information om hur mycket och vart du ska betala.<br><br>\n";
        $text .= "De karaktärer du har anmält är:<br>\n";
        foreach ($roles as $role) {
            $text .= '* '.$role->Name;
            if ($role->isMain($larp)) {
                $text .= " - Din huvudkaraktär";
            }
            if (isset($role->GroupId)) {
                $group = $role->getGroup();
                $text .= ", medlem i $group->Name";
            }
            
            $text .= "<br>\n";
        }
        
        BerghemMailer::send($larp, null, $person->Id, "Hej ".$person->Name, $text, "Bekräftan av reservanmälan till $larp->Name", "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_remove_reserve_registration_mail(Reserve_Registration $reserve_registration, $sender_id) {
        $person = $reserve_registration->getPerson();
        $larp = $reserve_registration->getLARP();

        $text  = "Du är inte längre registrerad på reservlistan för lajvet $larp->Name.<br><br>Kontakta arrangörerna på ".$larp->getCampaign()->Email." ifall du har frågor och funderingar.\n";
        
        BerghemMailer::send($larp, $sender_id, $person->Id, "Hej, ".$person->Name, $text, "Borttagen från reservlistan för ".$larp->Name, "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_role_approval_mail(Role $role, LARP $larp, $senderId) {
        if ($role->isPC($larp)) {
            $person = $role->getPerson();
            if (is_null($person)) return;
            $text  = "Din karaktär $role->Name är nu godkänd för att vara med i lajvet $larp->Name<br>\n";
            $sheets = static::getAllSheets(array($role), $larp);
            BerghemMailer::send($larp, $senderId, $person->Id, "Hej ".$person->Name, $text, "Godkänd karaktär till ".$larp->Name, "", BerghemMailer::DaysAutomatic, $sheets);
        } else {
            $campaign = $larp->getCampaign();
            $recievers = array($role->getCreator()->Id);
            $group = $role->getGroup();
            if (!empty($group) && !empty($group->PersonId)) $recievers[] = $group->getPerson()->Id;
            $text  = "NPC'n $role->Name är nu godkänd för kampanjen $campaign->Name<br>\n";
            BerghemMailer::send($larp, $senderId, $recievers, $campaign->hej(), $text, "Godkänd NPC till ".$campaign->Name, "", BerghemMailer::DaysAutomatic);
            
        }
    }
    
    public static function send_role_unapproval_mail(Role $role, LARP $larp, $senderId) {
        if ($role->isPC($larp)) {
            $person = $role->getPerson();
            if (is_null($person)) return;
            $text  = "Din karaktär $role->Name är inte längre godkänd för att vara med i lajvet $larp->Name.<br>Kontakta arrangörerna på ".$larp->getCampaign()->Email."för att prata med dem om vad du behöver göra för att få din karaktär godkänd.\n";
            
            $sheets = static::getAllSheets(array($role), $larp);
            
            BerghemMailer::send($larp, $senderId, $person->Id, "Hej ".$person->Name, $text, "Icke godkänd karaktär till ".$larp->Name, "", BerghemMailer::DaysAutomatic, $sheets);
        } else {
            $campaign = $larp->getCampaign();
            $recievers = array($role->getCreator()->Id);
            $group = $role->getGroup();
            if (!empty($group) && !empty($group->PersonId)) $recievers[] = $group->getPerson()->Id;
            $text  = "NPC'n $role->Name är inte längre nu godkänd för kampanjen $campaign->Name<br><br>Kontakta arrangörerna på ".$larp->getCampaign()->Email."för att prata med dem om vad du behöver göra för att få NPC'n godkänd.\n";
            BerghemMailer::send($larp, $senderId, $recievers, $campaign->hej(), $text, "Icke godkänd NPC till ".$campaign->Name, "", BerghemMailer::DaysAutomatic);
            
        }
    }
    
    public static function send_group_approval_mail(Group $group, LARP $larp, $senderId) {
        $person = $group->getPerson();
        if (is_null($person)) return;
        
        $text  = "Din grupp $group->Name är nu godkänd för att vara med i lajvet $larp->Name.\n";
        
        BerghemMailer::send($larp, $senderId, $person->Id, "Hej ".$person->Name, $text, "Godkänd grupp till ".$larp->Name, "", BerghemMailer::DaysAutomatic);
    } 
    
    public static function send_group_unapproval_mail(Group $group, LARP $larp, $senderId) {
        $person = $group->getPerson();
        if (is_null($person)) return;
        
        $text  = "Din grupp $group->Name är inte längre godkänd för att vara med i lajvet $larp->Name.<br>Kontakta arrangörerna på ".$larp->getCampaign()->Email."för att prata med dem om vad du behöver göra för att få din grupp godkänd.\n";
        
        BerghemMailer::send($larp, $senderId, $person->Id, "Hej ".$person->Name, $text, "Godkänd grupp till ".$larp->Name, "", BerghemMailer::DaysAutomatic);
    }
    
    public static function send_spot_at_larp(Registration $registration, $senderId) {
        $person = $registration->getPerson();
        
        $larp = $registration->getLARP();
        $roles = Role::getRegistredRolesForPerson($person, $larp);

        $larpStartDateText = substr($larp->StartDate, 0, 10);

        $text  = "Du är nu fullt anmäld till lajvet Så nu är det bara att vänta in lajvstart. ";
        $text .= "$larpStartDateText ses vi på $larp->Name.<br>\n";
        $text .= "<br>\n";
        $text .= "Närmare lajvet kommer intriger och information om boende.<br>\n";

        $sheets = static::getAllSheets($roles, $larp); 
        
        BerghemMailer::send($larp, $senderId, $person->Id, "Hej ".$person->Name, $text, "Plats på ".$larp->Name, "", BerghemMailer::DaysAutomatic, $sheets);        
    }
    
    
    public static function sendNPCMail(NPC_assignment $assignment, $senderId) {
 
        $role = $assignment->getRole();
        $person = $assignment->getPerson();
        
        $larp = $assignment->getLARP();
        
        
        $text  = "Du har fått en NPC på lajvet $larp->Name<br>\n";
        $text .= "<br>\n";
        $text .= "<b>Namn:</b> ".htmlspecialchars($role->Name);
        $text .= "<br><br>\n";
        $text .= "<b>Beskrivning:</b><br>".nl2br(htmlspecialchars($role->Description));
        $text .= "<br><br>\n";
        $text .= "<b>Tiden när vi vill att du spelar npc'n:</b> ".htmlspecialchars($assignment->Time);
        $text .= "<br><br>\n";
        $text .= "<b>Instruktioner:</b> ".htmlspecialchars($assignment->Instructions);
        $text .= "<br>\n";
   
        BerghemMailer::send($larp, $senderId, $person->Id, "Hej ".$person->Name, $text, "NPC på ".$larp->Name, "", BerghemMailer::DaysAutomatic);
    }
    
    # Skicka mail till någon
    public static function sendContactMailToSomeone($personId, String $greeting, String $subject, String $text, $senderText, $larp, $senderId) {
        BerghemMailer::send($larp, $senderId, $personId, $greeting, $text, $subject, $senderText, BerghemMailer::DaysManual, BerghemMailer::findAttachment());
    }
    
    public static function sendContactMailToSomeoneUnknown($email, String $greeting, String $subject, String $text, $senderText, $larp) {
        BerghemMailer::sendSimpleMail($larp, $email, $greeting, $text, $subject, $senderText, BerghemMailer::DaysManual, BerghemMailer::findAttachment());
    }
    
    # Skicka mail till alla deltagare
    public static function sendContactMailToAll(String $greeting, String $subject, String $text, $senderText, $larp, $senderId) {
        $campaign = $larp->getCampaign();
        if (empty($subject)) $subject = "Meddelande från $campaign->Name";
        
        # https://www.w3schools.com/php/func_array_chunk.asp
        $receivers = array();
        $persons = Person::getAllRegistered($larp, false);
        foreach($persons as $person) {
            $registration = $person->getRegistration($larp);
            if (empty($registration)) continue;
            if ($registration->isNotComing()) continue;
            $receivers[] = $person->Id;
        }
        if (empty($receivers)) return;
        BerghemMailer::send($larp, $senderId, $receivers, $greeting, $text, $subject, $senderText, BerghemMailer::DaysManual, BerghemMailer::findAttachment());
    }

    
    public static function sendContactMailToSeveral($personIdArr, String $greeting, String $subject, String $text, $senderText, $larp, $senderId) {
        if (empty($personIdArr)) return;
        
        BerghemMailer::send($larp, $senderId, $personIdArr, $greeting, $text, $subject, $senderText, BerghemMailer::DaysManual, BerghemMailer::findAttachment());
    }
    
     # Plocka fram standardbilagorna
    public static function findAttachment() {        
        if(!isset($_FILES['bilaga'])) return array();
        if ($_FILES["bilaga"]["size"] > 5242880) return array();
        
        $file_tmp  = $_FILES['bilaga']['tmp_name'];
        if(empty($file_tmp)) return array();
        $fileSize = filesize($file_tmp);
        if ($fileSize > 5242880) return array();

        $allowed = array("pdf" => "application/pdf");
        $filetype = $_FILES["bilaga"]["type"];
        $file_name = $_FILES['bilaga']['name'];
        
        // Validate file extension
        $ext = pathinfo($file_name, PATHINFO_EXTENSION);
        if(!array_key_exists($ext, $allowed)) return array();
        // Validate type of the file
        if(!in_array($filetype, $allowed)) return array();
        
        
        
        $the_file = file_get_contents($file_tmp);
        
        $attachments = array();
        $attachments[$file_name] = $the_file;
        return $attachments;
    }
    
    
    # Skicka ut intrigerna/karaktärsbladen till alla deltagare
    public static function sendIntrigues($greeting, $subject, $text, $senderText, LARP $larp, $senderId) {
        $subject = "Intriger för $larp->Name";
        
        $persons = Person::getAllRegistered($larp, false);
        foreach($persons as $person) {
            $registration = $person->getRegistration($larp);
            if (empty($registration)) continue;
            if (!$registration->hasSpotAtLarp()) continue;
            
            $emailToCreate = Email_To_Create::newWithDefault();
            $emailToCreate->EmailType = Email_To_Create::INTRIGUE;
            $emailToCreate->LarpId = $larp->Id;
            $emailToCreate->SenderPersonId = $senderId;
            $emailToCreate->Subject = $subject;
            $emailToCreate->Greeting = $greeting;
            $emailToCreate->Text = $text;
            $emailToCreate->SenderText = $senderText;
            $emailToCreate->RegistrationId = $registration->Id;
            $emailToCreate->create();
        }
    }
    
    
    # Skicka ut intrigerna/karaktärsbladen till en deltagare
    public static function sendIntrigue($greeting, $subject, $text, $senderText, LARP $larp, $senderId, $registrationId) {
        $registration = Registration::loadById($registrationId);
        $person = $registration->getPerson();
        if (empty($registration)) return;
        if (!$registration->hasSpotAtLarp()) return;
        $roles = Role::getRegistredRolesForPerson($person, $larp);
        $rolesText = "";
        
        if (!empty($roles)) {
            $rolesText .= "De karaktärer du ska spela är:<br>\n";
            $rolesText .= "<br>\n";
            foreach ($roles as $role) {
                $rolesText .= '* '.$role->Name;
                if ($role->isMain($larp)) {
                    $rolesText .= " - Din huvudkaraktär";
                }
                $rolesText .= "<br>\n";
            }
            
        }
        
        
        $assignments = NPC_assignment::getReleasedAssignmentForPerson($person, $larp);
        $npcText = "";
        
        if (!empty($assignments)) {
            $npcText  = "<br>De NPC'er du ska spela är:<br>\n";
            $npcText .= "<br>\n";
            foreach($assignments as $assignment) {
                $npc = $assignment->getRole();
                $roles[] = $npc;
                $npcText .= "Namn: $npc->Name";
                if (!empty($npc->GroupId)) {
                    $npc_group = $npc->getGroup();
                    $npcText .= " i gruppen $npc_group->Name";
                }
                $npcText .= "<br>\n";
                $npcText .= "Beskrivning: ".nl2br(htmlspecialchars($npc->Description));
                $npcText .= "<br>\n";
                $npcText .= "Tiden när vi vill att du spelar npc'n: $assignment->Time";
                $npcText .= "<br>\n";
                $npcText .= "<br>\n";
            }
        }

        $sheets = static::getAllSheets($roles, $larp);
        
        $printText = "<br>Skriv ut de bifogade filerna och ta med till lajvet.<br>";
        
        $sendtext = $text . "<br><br>". $rolesText . $npcText . $printText;
        
        if ($person->wantIntriguesInPlainText()) {
            $intrigueTexts = "";
            
            $groups = array();
            foreach($roles as $role) {
                $intrigueTexts .= static::getRoleIntrigueText($role, $larp);
                $intrigueTexts .= static::getRoleRumours($role, $larp);
                $group = $role->getGroup();
                if (!empty($group)) $groups[$group->Id] = $group;
            }
            
            foreach ($groups as $group) {
                $intrigueTexts .= static::getGroupIntrigueText($group, $larp);
                $intrigueTexts .= static::getGroupRumours($group, $larp);
            }
            
            $sendtext.= "<br><br>". $intrigueTexts."<hr>";
        }
        
        BerghemMailer::send($larp, $senderId, $person->Id, $greeting, $sendtext, $subject, $senderText, BerghemMailer::DaysAutomatic, $sheets);

    }
    
    private static function getRoleIntrigueText(Role $role, Larp $larp) {
        $text = "";
        
        $text .= "<h2>Intriger för $role->Name";
        if ($role->isNPC($larp)) $text .= " (NPC)";
        $text .= "</h2>";
        
        $intrigues = $role->getAllIntriguesIncludingSubdivisionsSorted($larp);
        $subdivisions = Subdivision::allForRole($role, $larp);
        
        foreach ($intrigues as $intrigue) {
            if ($intrigue->isActive()) {
                
                $hasCommonText = false;
                $commonTextHeader = "";
                $intrigueTextArr = array();
                $offTextArr = array();
                $whatHappenedTextArr = array();
                
                $intrigue->findAllInfoForRoleInIntrigue($role, $subdivisions, $hasCommonText, $commonTextHeader, $intrigueTextArr, $offTextArr, $whatHappenedTextArr);
                
                
                $text .= participantPrintedIntrigue($intrigue->Number, $intrigue->CommonText, $hasCommonText, $commonTextHeader, $intrigueTextArr, $offTextArr, $whatHappenedTextArr, false);
            }
        }
        
        
        
        return $text;
    }
    
    private static function getRoleRumours(Role $role, Larp $larp) {
        $rumours = Rumour::allKnownByRole($larp, $role);
        $text = "";
        if (!empty($rumours)) {
            $text .= "<h3>Rykten</h3>";
            $text .= "<ul style='list-style-type: disc;'>";
            foreach($rumours as $rumour) {
                $text .= "<li style='margin-bottom:7px;margin-left:20px'>$rumour->Text\n";
                
            }
            $text .= "</ul>";
        }
        return $text;

    }
    
    private static function getGroupIntrigueText(Group $group, Larp $larp) {
        $intrigues = Intrigue::getAllIntriguesForGroup($group->Id, $larp->Id);
        
        $totaltext = "";
        
        $totaltext .= "<h2>Intriger för $group->Name (Grupp)</h2>";
        
        $intrigueTexts = array();
        
        foreach ($intrigues as $intrigue) {
            if ($intrigue->isActive()) {
                $intrigueActor = IntrigueActor::getGroupActorForIntrigue($intrigue, $group);
                $txt = "";
                if (!empty($intrigue->CommonText) && $intrigueActor->hasCommonText()) $txt .= "<p>".nl2br(htmlspecialchars($intrigue->CommonText))."</p>";
                if (!empty($intrigueActor->IntrigueText)) $txt .=  "<p>".nl2br($intrigueActor->IntrigueText). "</p>";
                if (!empty($intrigueActor->OffInfo)) {
                    $txt .=  "<p><strong>Off-information:</strong><br><i>".nl2br($intrigueActor->OffInfo)."</i></p>";
                }
                
                if (!empty($txt)) {
                    $intrigueTexts[] = "Intrig $intrigue->Number:<br>".$txt;
                    
                }
            }
        }
        return $totaltext.implode("<hr>", $intrigueTexts);
        
    }
    
    private static function getGroupRumours(Group $group, Larp $larp) {
        $rumours = Rumour::allKnownByGroup($larp, $group);
        $text = "";
        if (!empty($rumours)) {
            $text .= "<h3>Rykten</h3>";
            $text .= "<ul style='list-style-type: disc;'>";
            foreach($rumours as $rumour) {
                $text .= "<li style='margin-bottom:7px;margin-left:20px'>$rumour->Text\n";
                
            }
            $text .= "</ul>";
        }
        return $text;
        
    }
    
    
    
    
    public static function sendInvoice(Invoice $invoice, $senderId) {
        if ($invoice->isSent()) return;
        $larp = $invoice->getLarp();
        $person = $invoice->getContactPerson();
        $subject = "Faktura från $larp->Name";
        
        $sendtext = "Översänder faktura enligt överenskommelse.<br>\n";
        
        $pdf = new Invoice_PDF();
        $pdf->SetTitle('Faktura');
        $pdf->SetAuthor(encode_utf_to_iso($larp->Name));
        $pdf->SetCreator('Omnes Mundi');
        $pdf->AddFont('SpecialElite','');
        $pdf->SetSubject('Faktura');
        $pdf->ny_faktura($invoice);
        
        $sheets = array();
        $sheets["Faktura"] = $pdf->Output('S'); 
        
        $invoice->setSent();

        BerghemMailer::send($larp, $senderId, array($person->Id), "Hej ".$person->Name, $sendtext, $subject, "", BerghemMailer::DaysAutomatic, $sheets);
    }
    

    # Skicka ut boendet till alla deltagare
    public static function sendHousing($greeting, $subject, $text, $senderText, LARP $larp, $senderId) {

        
        $houses = House::all();
        foreach($houses as $house) {
            $subject_house = "";
            
            $personsInHouse = Person::personsAssignedToHouse($house, $larp);
            if (empty($personsInHouse)) continue;
            $type = "hus";
           
            $preposition = "i";
            if ($house->isCamp()) {
                $type = "lägerplats";
                $preposition = "på";
            }
            $host = Environment::getHost();
            $count_others = count($personsInHouse) - 1;    
            $housetext = $text . "<br><br>Du kommer att bo $preposition $type $house->Name tillsammans med $count_others andra personer.<br><br>".
		      "Beskrivning av $house->Name: $house->Description<br><br>".
		      "Vägbeskrivning: $house->PositionInVillage<br><br>".
		      "Om du vill veta mer om ditt boende kan du titta på <a href='http://www.berghemsvanner.se/husen-i-byn/'>http://www.berghemsvanner.se/husen-i-byn/</a> ".
		      "eller logga in i Omnes Mundi <a href='$host'>$host</a>.";

            $larp_house = Larp_House::loadByIds($house->Id, $larp->Id);
            if (!empty($larp_house) && !empty($larp_house->PublicNotes)) {
                $housetext .= "<br><br><b>Särskild kommentar för $larp->Name</b><br>". $larp_house->PublicNotes;
            }
            
            $receivers = array();
            $names_in_house = array();
            foreach ($personsInHouse as $person) {
                $registration = $person->getRegistration($larp);
                if (empty($registration)) continue;
                if ($registration->NotComing == 1) continue;
                $receivers[] = $person;
                if ($person->hasPermissionShowName()) $names_in_house[] = $person->Name;
                else $names_in_house[] = "(Vill inte visa sitt namn)";
            }
            if (empty($receivers)) continue;
            
            $housetext = $housetext . "<br><br>De som bor i huset är: ".implode(", ", $names_in_house);
            
            $subject_house = $subject . " ($house->Name)";
            
            $sheets = array();
            if (!empty(trim($house->NotesToUsers))) {
                $name = 'Husbrev';
                
                $pdf = new HouseInfo();
                $name = "Husbrev för $house->Name";
                $pdf->init('Omnes Mundi', $name, $larp->Name, false);
                $pdf->AddPage();
                $pdf->printInfo($name, $house->NotesToUsers);
                $sheets[scrub($house->Name)] = $pdf->Output($house->Name.'.pdf','S');
            }
            
            foreach ($receivers as $reciever) {
                if ($reciever->hasPermissionShowName()) $message = $housetext;
                else $message = $housetext . "<br><br>Eftersom du har valt att inte visa ditt namn kommer de andra som bor i huset inte se vem du är.";
                BerghemMailer::send($larp, $senderId, $reciever->Id, $greeting, $message, $subject_house, $senderText, BerghemMailer::DaysAutomatic, $sheets);
                
            }
        }
    }
    

    # Skicka ut boendet till alla deltagare
    public static function sendCheckinInfo($greeting, $subject, $text, $senderText, LARP $larp, $senderId) {
        $persons = Person::getAllRegistered($larp, false);
        foreach($persons as $person) {
            $registration = $person->getRegistration($larp);
            if (empty($registration)) continue;
            if (!$registration->hasSpotAtLarp()) continue;
          
            $qrcode = "<br><br>Vid incheckning och utcheckning ska du visa upp den här QR-koden för att göra processen snabbare och enklare. QR-koden finns även inne i Omnes Mundi på fliken In/Utcheckning.";
            $qrcode .= "<br><br>";
            $qrcode .= "<div align='center'>";
            $qrcode .= "<b>$person->Name</b><br>";
            $qrcode .= "<img width='300px' src='".$registration->getQRcode()."' alt='QR Code' />";

            $qrcode .= "</div>";
            
            
            $sendtext = $text . $qrcode;
            
            BerghemMailer::send($larp, $senderId, $person->Id, $greeting, $sendtext, $subject, $senderText, BerghemMailer::DaysAutomatic);
            
        
         }
    }
    
    
    
    public static function getAllSheets($roles, LARP $larp) {
        $sheets = Array();
        foreach($roles as $role) {
            $pdf = new CharacterSheet_PDF();
            $pdf->SetTitle(encode_utf_to_iso('Karaktärsblad '.$role->Name));
            $pdf->SetAuthor(encode_utf_to_iso($larp->Name));
            $pdf->SetCreator('Omnes Mundi');
            $pdf->AddFont('Helvetica','');
            $pdf->SetSubject(encode_utf_to_iso($role->Name));
            $pdf->new_character_sheet($role, $larp);
            
            $sheets[scrub($role->Name)] = $pdf->Output('S');
            
            //Om man är magiker ska det också skickas med
            $magician = Magic_Magician::getForRole($role);
            if (!empty($magician)) {
                $pdf = new MagicMagicianSheet_PDF();
                $title = 'Magiker '.$role->Name;
                
                $pdf->SetTitle(encode_utf_to_iso($title));
                $pdf->SetAuthor(encode_utf_to_iso($larp->Name));
                $pdf->SetCreator('Omnes Mundi');
                $pdf->AddFont('Helvetica','');
                $subject = $title;
                $pdf->SetSubject(encode_utf_to_iso($subject));

                $pdf->single_magician_sheet($magician, $larp);
                
                $sheets[scrub($title)] = $pdf->Output('S');
            }

            
            //Om man är alkemist ska det också skickas med
            $alchemist = Alchemy_Alchemist::getForRole($role);
            if (!empty($alchemist)) {
                $pdf = new AlchemyAlchemistSheet_PDF();
                $title = 'Alkemist '.$role->Name;
                
                $pdf->SetTitle(encode_utf_to_iso($title));
                $pdf->SetAuthor(encode_utf_to_iso($larp->Name));
                $pdf->SetCreator('Omnes Mundi');
                $pdf->AddFont('Helvetica','');
                $subject = $title;
                $pdf->SetSubject(encode_utf_to_iso($subject));
                

                $pdf->single_alchemist_sheet($alchemist, $larp);
                
                $sheets[scrub($title)] = $pdf->Output('S');
            }
 
            //Om man är lövjerist ska det också skickas med
            $supplier = Alchemy_Supplier::getForRole($role);
            if (!empty($supplier)) {
                $pdf = new AlchemySupplierSheet_PDF();
                $title = 'Lövjerist '.$role->Name;
                
                $pdf->SetTitle(encode_utf_to_iso($title));
                $pdf->SetAuthor(encode_utf_to_iso($larp->Name));
                $pdf->SetCreator('Omnes Mundi');
                $pdf->AddFont('Helvetica','');
                $subject = $title;
                $pdf->SetSubject(encode_utf_to_iso($subject));
                

                $pdf->single_supplier_sheet($supplier, $larp);
                
                $sheets[scrub($title)] = $pdf->Output('S');
            }
            
            //Om man ska ha syner ska det också skickas med
            if (Vision::hasVisions($larp, $role)) {
                $pdf = new VisionSheet_PDF();
                $title = 'Syner för '. $role->Name ;
                
                $pdf->SetTitle(encode_utf_to_iso($title));
                $pdf->SetAuthor(encode_utf_to_iso($larp->Name));
                $pdf->SetCreator('Omnes Mundi');
                $pdf->AddFont('Helvetica','');
                $subject = $title;
                $pdf->SetSubject(encode_utf_to_iso($subject));
                

                $pdf->single_vision_reciever_sheet($role, $larp);
                
                $sheets[scrub($title)] = $pdf->Output('S');
            }
            
            
            if ($larp->isIntriguesReleased()) {
                $intrigues = Intrigue::getAllIntriguesForRole($role->Id, $larp->Id);
                foreach ($intrigues as $intrigue) {
                    $intrgueActor = IntrigueActor::getRoleActorForIntrigue($intrigue, $role);
                    $intrigue_Pdfs = $intrgueActor->getAllPdfsThatAreKnown();
                    foreach($intrigue_Pdfs as $intrigue_Pdf) {
                        $sheets[$intrigue_Pdf->Filename] = $intrigue_Pdf->FileData;
                    }
                }
            }
            
            $group = $role->getGroup();
            if (!empty($group)) {
                $pdf = new Group_PDF();
                $title = 'Gruppblad '.$group->Name ;
                $pdf->SetTitle(encode_utf_to_iso($title));
                $pdf->SetAuthor(encode_utf_to_iso($larp->Name));
                $pdf->SetCreator('Omnes Mundi');
                $pdf->AddFont('Helvetica','');
                $subject = $group->Name;
                $pdf->SetSubject(encode_utf_to_iso($subject));
                $pdf->new_group_sheet($group, $larp, false);
                $sheets[scrub($group->Name)] = $pdf->Output('S');
            }
        }
        return $sheets;
        
    }
}




