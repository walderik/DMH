<?php
include_once '../header.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $officialDetails = $_POST['OfficialDetails'];
    $registrationId = $_POST['Id'];
    $registration = Registration::loadById($registrationId);

    if (isset($registration) && $registration->LARPId == $current_larp->Id) {
        $registration->OfficialDetails = $officialDetails;
        $registration->update();
    }
}

header('Location: ../officials.php');
    exit;
?>