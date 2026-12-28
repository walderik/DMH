<?php

global $root, $current_person;
$root = $_SERVER['DOCUMENT_ROOT'];
require $root . '/includes/init.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $house = isset($_POST['houseId']) ? House::loadById($_POST['houseId']) : null;
    $my_house = House::getHouseAtLarp($current_person, $current_larp);
    // Man kan bara ändra för huset man själv bor i
    if (!empty($house) && !empty($my_house) && $house->Id == $my_house->Id) {
        if (isset($_POST['isCaretaker']) && $house->isCaretaker($current_person)) {
            $larp_house = Larp_House::loadByIds($_POST['houseId'], $current_larp->Id);
            $larp_house->CleaningStatus = Larp_House::CLEANING_APPROVED;
            $larp_house->StatusPerson = $current_person->Id;
            $now = new Datetime();
            $larp_house->StatusTime = date_format($now,"Y-m-d H:i:s");
            $larp_house->update();
            
        } else {
        
            $larp_house = Larp_House::loadByIds($_POST['houseId'], $current_larp->Id);
            $larp_house->CleaningStatus = Larp_House::READY_FOR_INSPECTION;
            $larp_house->StatusPerson = $current_person->Id;
            $now = new Datetime();
            $larp_house->StatusTime = date_format($now,"Y-m-d H:i:s");
            $larp_house->update();
        }
    }
}

header('Location: ../index.php');

