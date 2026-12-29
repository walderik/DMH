<?php

global $root, $current_person, $current_larp;
$root = $_SERVER['DOCUMENT_ROOT'];
require $root . '/includes/init.php';


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $operation = $_POST['operation'];
    if ($operation == 'insert') {
        $role = Role::newFromArray($_POST);
        $person = $role->getPerson();
        if (is_null($person)) $person = $current_person;
        $previous_roles = $person->getAllRoles($current_larp);
        if (!empty($previous_roles)) {
            foreach ($previous_roles as $previous_role) {
                if ($role->Name == $previous_role->Name) {
                    header('Location: ../index.php?error=role_already_exists');
                    exit;
                }
            }
        }
        
        $role->IsApproved = 0;
        $role->create();
        
        if (isset($_POST['AbilityId'])) {
            $role->saveAllAbilities($_POST['AbilityId']);
        }
        if (isset($_POST['RoleFunctionId'])) {
            $role->saveAllRoleFunctions($_POST['RoleFunctionId']);
        }
        if (isset($_POST['SuperPowerActiveId'])) {
            $role->saveAllSuperPowerActives($_POST['SuperPowerActiveId']);
        }
        if (isset($_POST['SuperPowerPassiveId'])) {
            $role->saveAllSuperPowerPassives($_POST['SuperPowerPassiveId']);
        }
        
        
    } elseif ($operation == 'update') {
        $role = Role::loadById($_POST['Id']);

        if (!$role->userMayEdit()) {
            //Inte tillåtelse att redigera
            header('Location: ../index.php?error=');
            exit;
        }
        if ($role->isPC($current_larp) && $role->PersonId != $current_person->Id) {
            header('Location: ../index.php'); //Inte din karaktär
            exit;
        }
        $group = $role->getGroup();
        if ($role->isNPC($current_larp) && !empty($group) && !$current_person->isMemberGroup($group)) {
            header('Location: ../index.php'); //NPC som inte är med i din grupp
            exit;
        }
        if ($role->isApproved()) {
            RoleApprovedCopy::makeCopyOfApprovedRole($role);
        }
        
        $role->setValuesByArray($_POST);

        $role->update();
        $role->unapprove($current_larp, false, null);

        $role->deleteAllAbilities();
        if (isset($_POST['AbilityId'])) {
            $role->saveAllAbilities($_POST['AbilityId']);
        }
        $role->deleteAllRoleFunctions();
        if (isset($_POST['RoleFunctionId'])) {
            $role->saveAllRoleFunctions($_POST['RoleFunctionId']);
        }
        $role->deleteAllSuperPowerActives();
        if (isset($_POST['SuperPowerActiveId'])) {
            $role->saveAllSuperPowerActives($_POST['SuperPowerActiveId']);
        }
        $role->deleteAllSuperPowerPassives();
        if (isset($_POST['SuperPowerPassiveId'])) {
            $role->saveAllSuperPowerPassives($_POST['SuperPowerPassiveId']);
        }
    }
     
     if (isset($_POST['SaveAndCreateNewButton'])) {
         header('Location: ../role_form.php');
         exit;
     } elseif (isset($_POST['SaveAndLockButton'])) {
         $larp_role = LARP_Role::loadByIds($role->Id, $current_larp->Id);
         if ($role->isNPC($current_larp) || !empty($larp_role)) {
             $role->UserMayEdit = 0;
             $role->update();
         }
     } elseif (isset($_POST['SaveAndRegisterButton'])) {
         header('Location: ../person_registration_form.php');
         exit;
     }
     
     
     
    header('Location: ../view_role.php?id='.$role->Id);
}
