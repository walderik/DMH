<?php
include_once '../../participant/header.php';

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header('Location: ../../participant/index.php');
    exit;
}

if (!isset($_POST['type'])) {
    header('Location: ../index.php'); //Borde aldrig hända
    exit;
}
$type = $_POST['type'];

if ($type == 'one' && !isset($_POST['personId'])) {
    header('Location: ../index.php?error=no_email');
    exit;
}

if (!isset($_POST['text'])) {
    header('Location: ../index.php?error=no_text');
    exit;
}

$greeting = $_POST['greeting'];
$subject = $_POST['subject'];
$sender = (isset($_POST['sender'])) ? (int) $_POST['sender'] : BerghemMailer::LARP;

if (empty($current_person) || empty($current_larp) ||
    !BerghemMailer::maySend($current_person, $current_larp, $type, $sender, $_POST['personId'] ?? null)) {
    header('Location: ../../participant/index.php');
    exit;
}

// Underskriften hämtas från listan, så att ingen kan skriva under som någon annan
$senderTexts = BerghemMailer::senderTexts($sender, $current_person, $current_larp);
$senderText = $senderTexts[(int) ($_POST['senderText'] ?? 0)] ?? $senderTexts[0];
$referer = (isset($_POST['referer'])) ? $_POST['referer'] : '../../participant/index.php';
$referer .= "?message=contact_email_sent";

// print_r($_POST);
// echo "<br>";
// print_r($_FILES);
// echo "<br>";
// print_r($_FILES['bilaga']);
// echo "<br>";


switch ($type) {
    case "intrigues":
        if (!$current_larp->isIntriguesReleased()) {
            $current_larp->DisplayIntrigues = 1;
            $current_larp->update();
        }
        BerghemMailer::sendIntrigues($greeting, $subject, nl2br($_POST['text']), $senderText, $current_larp, $current_person->Id);
        break;
    case "one_intrigue":
        $person = Person::loadById($_POST['personId']);
        $registration = $person->getRegistration($current_larp);
        BerghemMailer::sendIntrigue($greeting, $subject, nl2br($_POST['text']), $senderText, $current_larp, $current_person->Id, $registration->Id);
        break;
    case "housing":
        if (!$current_larp->isHousingReleased()) {
            $current_larp->DisplayHousing = 1;
            $current_larp->update();
        }
        BerghemMailer::sendHousing($greeting, $subject, nl2br($_POST['text']), $senderText, $current_larp, $current_person->Id);
        break;
    case "checkin":
        BerghemMailer::sendCheckinInfo($greeting, $subject, nl2br($_POST['text']), $senderText, $current_larp, $current_person->Id);
        break;
    case "one":
        if ($sender==BerghemMailer::LARP) BerghemMailer::sendContactMailToSomeone($_POST['personId'], $greeting, $subject, nl2br($_POST['text']), $senderText, $current_larp, $current_person->Id);
        else BerghemMailer::sendContactMailToSomeone($_POST['personId'], $greeting, $subject, nl2br($_POST['text']), $senderText, null, $current_person->Id);
        header('Location: ' . $referer);
        exit;
        break;
    case "all":
        BerghemMailer::sendContactMailToAll($greeting, $subject, nl2br($_POST['text']), $senderText, $current_larp, $current_person->Id);
        break;
    case "several":
        if ($sender==BerghemMailer::LARP) BerghemMailer::sendContactMailToSeveral($_POST['personId'], $greeting, $subject, nl2br($_POST['text']), $senderText, $current_larp, $current_person->Id);
        else BerghemMailer::sendContactMailToSeveral($_POST['personId'], $greeting, $subject, nl2br($_POST['text']), $senderText, null, $current_person->Id);
        break;
}

header('Location: ../mail_admin.php');


