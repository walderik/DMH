<?php

global $root, $current_user, $current_larp, $current_person;
$root = $_SERVER['DOCUMENT_ROOT'];
require $root . '/includes/init.php';

if (!$current_larp->mayRegister()) {
    header('Location: index.php');
    exit;
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    //Anmälan gäller alltid den valda personen och det valda lajvet
    if ($_POST['PersonId'] != $current_person->Id || $_POST['LARPId'] != $current_larp->Id) {
        header('Location: ../index.php');
        exit;
    }
    
    //Bara de här fälten får deltagaren fylla i själv. Betalning, plats, funktionär och liknande sätts av arrangörerna.
    $registration_fields = array('PersonId', 'LARPId', 'NPCDesire', 'HousingRequestId', 'LarpHousingComment',
        'TentType', 'TentSize', 'TentHousing', 'TentPlace', 'TypeOfFoodId', 'FoodChoice', 'PhotographyApproval', 'ArrivalDate');
    $registration_values = array_intersect_key($_POST, array_flip($registration_fields));
    
    //Redan anmäld
    if (!empty(Registration::loadByIds($_POST['PersonId'], $current_larp->Id))) {
        header('Location: ../index.php');
        exit; 
    }
    
    //Redan på reservlistan
    if (!empty(Reserve_Registration::loadByIds($_POST['PersonId'], $current_larp->Id))) {
        header('Location: ../index.php');
        exit;
    }
    
    if (isset($_POST['IsMainRole'])) $mainRole = $_POST['IsMainRole'];
    
    //Läs in valda roller
    $num = 1;
    while (isset($_POST['roleId'.$num])) {
        $roleId = $_POST['roleId'.$num];
        $intrigueIdeas = "";
        $chosenIntrigueTypes = null;
        if (isset($_POST['IntrigueIdeas'.$num])) $intrigueIdeas = $_POST['IntrigueIdeas'.$num];
        if (isset($_POST['IntrigueType'.$num])) $chosenIntrigueTypes = $_POST['IntrigueType'.$num];
        if ($num == 1) $isMain = 1;
        else $isMain = 0;
        $roledatas[$num] = array($roleId, $intrigueIdeas, $chosenIntrigueTypes, $isMain);
        
        $num++;
    }
    if (isset($_POST['editedRole'])) {
        $num = $_POST['editedRole'];
        $roleId = $_POST['roleId'];
        if (isset($_POST['IntrigueIdeas'])) $intrigueIdeas = $_POST['IntrigueIdeas'];
        else $intrigueIdeas = "";
        if (isset($_POST['IntrigueTypeId'])) $chosenIntrigueTypes = $_POST['IntrigueTypeId'];
        else $chosenIntrigueTypes  = null;
        if ($num == 1) $isMain = 1;
        else $isMain = 0;
        
        $roledatas[$_POST['editedRole']] = array($roleId, $intrigueIdeas, $chosenIntrigueTypes, $isMain);
    }
    
    
    
    if ($current_larp->isFull() || Reserve_Registration::isInUse($current_larp) || $current_larp->isPastLatestRegistrationDate()) {
        //Sätt på reservlistan
        $reserve_registration = Reserve_Registration::newFromArray($registration_values);

        //Spara dagar man inte kommer att vara med
        if (isset($_POST['ChooseParticipationDates'])) $reserve_registration->LarpPartNotAttending = Registration::calculateDaysNotComing($current_larp, $_POST['ChooseParticipationDates']);
        if (empty($reserve_registration->LarpPartNotAttending)) $reserve_registration->LarpPartNotAttending = null;
        
        $now = new Datetime();
        $reserve_registration->RegisteredAt = date_format($now,"Y-m-d H:i:s");
        
        
        
        //Hitta rätt Guardian
        if (isset($_POST['GuardianInfo'])) {
            $guardianInfo = $_POST['GuardianInfo'];
            
            //Kolla om man har angett ett personnummer så att det innehåller ett streck
            if (startsWithNumber($guardianInfo)) {
                if (strpos($guardianInfo, "-") == false) {
                    $guardianInfo = substr($guardianInfo, 0, 8) . "-" . substr($guardianInfo, 8);
                }
            }

            $guardian = Person::findGuardian($guardianInfo, $current_larp);
            
            if (!empty($guardian)) {
                $reserve_registration->GuardianId = $guardian->Id;
            }
        }
        
        
        $reserve_registration->create();
        if (isset($_POST['OfficialTypeId'])) {
            $reserve_registration->saveAllOfficialTypes($_POST['OfficialTypeId']);
        }
        
        
        if ($current_larp->NoRoles == 0) {
            
        } else {
            foreach ($roledatas as $key => $roledata) {
                $role = Role::loadById($roledata[0]);
                $role->UserMayEdit = 0;
                $role->update();
                
                $larp_role = Reserve_LARP_Role::newWithDefault();
                $larp_role->RoleId = $role->Id;
                $larp_role->LARPId = $current_larp->Id;
                $larp_role->PersonId = $role->PersonId;
                $larp_role->IntrigueIdeas = $roledata[1];
                $larp_role->IsMainRole = $roledata[3];
                
                $larp_role->create();
                
                $larp_role->saveAllIntrigueTypes($roledata[2]);
                
                
            }
        }
        
        BerghemMailer::send_reserve_registration_mail($reserve_registration);
        
        
        if (!empty($reserve_registration->GuardianId)) {
            $guardian = Person::loadById($reserve_registration->GuardianId);
            $person = $reserve_registration->getPerson();
            if ($guardian->UserId != $current_user->Id) {
                
                BerghemMailer::send_guardian_mail($guardian, $person, $current_larp);
            }
        }
        
        
    }
    else {
        // Skapa en ny registrering
        $registration = Registration::newFromArray($registration_values);
        $person = Person::loadById($registration->PersonId);
        $age = $person->getAgeAtLarp($current_larp);
        $registration->AmountToPay = PaymentInformation::getPrice(date("Y-m-d"), $age, $current_larp, $registration->FoodChoice);
            
        $registration->PaymentReference = $registration->createPaymentReference();

        
        //Spara vilka dagar man inte kommer att vara med
        if (isset($_POST['ChooseParticipationDates'])) {
            $registration->LarpPartNotAttending = Registration::calculateDaysNotComing($current_larp, $_POST['ChooseParticipationDates']);
        } 
        if (empty($registration->LarpPartNotAttending)) $registration->LarpPartNotAttending = null;
        
        if (isset($registration->LarpPartNotAttending)) $registration->LarpPartAcknowledged = 0;
        
        $now = new Datetime();
        $registration->RegisteredAt = date_format($now,"Y-m-d H:i:s");

        //Hitta rätt Guardian
        if (isset($_POST['GuardianInfo'])) {
            $guardianInfo = $_POST['GuardianInfo'];
            
            //Kolla om man har angett ett personnummer så att det innehåller ett streck
            if (startsWithNumber($guardianInfo)) {
                if (strpos($guardianInfo, "-") == false) {
                    $guardianInfo = substr($guardianInfo, 0, 8) . "-" . substr($guardianInfo, 8);
                }
            }
            
            
            
            $guardian = Person::findGuardian($guardianInfo, $current_larp);

            if (!empty($guardian)) {
                $registration->GuardianId = $guardian->Id;
            }
        }


        $registration->create();
        
        if (isset($_POST['OfficialTypeId'])) {
            $registration->saveAllOfficialTypes($_POST['OfficialTypeId']);
        }
        


        if ($current_larp->NoRoles == 0) {
            
        } else {
            foreach ($roledatas as $key => $roledata) {
                $role = Role::loadById($roledata[0]);
                $role->UserMayEdit = 0;
                $role->update();
                
                $larp_role = LARP_Role::newWithDefault();
                $larp_role->RoleId = $role->Id;
                $larp_role->LARPId = $current_larp->Id;
                $larp_role->PersonId = $role->PersonId;
                $larp_role->IntrigueIdeas = $roledata[1];
                $larp_role->IsMainRole = $roledata[3];
                $larp_role->create();
                
                $larp_role->saveAllIntrigueTypes($roledata[2]);
            }
        }
        
        BerghemMailer::send_registration_mail($registration);
        

        if (!empty($registration->GuardianId)) {           
            $guardian = Person::loadById($registration->GuardianId);
            if ($guardian->UserId != $current_user->Id) {

                BerghemMailer::send_guardian_mail($guardian, $person, $current_larp);
            }
        }
    } 

    if (!$current_person->recentlyUpdated()) {
        header('Location: ../person_form.php?operation=update&message=registration_done_update_person');
        exit;
    }
    header('Location: ../index.php?message=registration_done');
    exit;
}






