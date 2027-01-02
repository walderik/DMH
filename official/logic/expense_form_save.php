<?php
include_once '../header.php';


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['operation'])) {
        $operation = $_POST['operation'];
        
        if ($operation == 'add_expense') {
            $bookkeeping = Bookkeeping::newFromArray($_POST);
            $bookkeeping->LarpId = $current_larp->Id;
            $bookkeeping->CampaignId = null;
            limitToOwnExpense($bookkeeping);
            $bookkeeping->Amount = 0 - $_POST['Amount'];
            $bookkeeping->create();
            saveReceipt($bookkeeping);
        } elseif ($operation == 'update_expense') {
            $bookkeeping = Bookkeeping::loadById($_POST['id']);
            if (empty($bookkeeping) || !$bookkeeping->expenseMayBeChangedBy($current_person)) AccessControl::denyAccess();
            $id = $bookkeeping->Id;
            $bookkeeping->setValuesByArray($_POST);
            $bookkeeping->Id = $id;
            limitToOwnExpense($bookkeeping);
            $bookkeeping->Amount = 0 - $_POST['Amount'];
            
            $bookkeeping->update();
            saveReceipt($bookkeeping);
        }
        header("Location: ../index.php");
        exit;
    }
 }

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    
    if (isset($_GET['operation']) && $_GET['operation'] == 'delete') {
        $bookkeeping = Bookkeeping::loadById($_GET['id']);
        if (empty($bookkeeping) || !$bookkeeping->expenseMayBeChangedBy($current_person)) AccessControl::denyAccess();
        Bookkeeping::delete($bookkeeping->Id);
        header("Location: ../index.php");
        exit;
    }
}


# Den som inte är arrangör registrerar bara egna utlägg och kan inte bokföra dem
function limitToOwnExpense(Bookkeeping $bookkeeping) {
    global $current_person, $current_larp;
    if (AccessControl::hasAccessLarp($current_person, $current_larp)) return;
    $bookkeeping->PersonId = $current_person->Id;
    $bookkeeping->AccountingDate = null;
}

function saveReceipt(Bookkeeping $bookkeeping) {
    global $error_code, $error_message;
    if (!empty($_FILES["upload"]["name"])) {
        $error = Image::maySave(true);
        if (!isset($error)) {
            $id = Image::saveImage("Verifikation $bookkeeping->Number", true);
            $bookkeeping->ImageId = $id;
            $bookkeeping->update();
        } else {
            $error_code = $error;
            $error_message = getErrorText($error_code);
        }
    }
    
}

