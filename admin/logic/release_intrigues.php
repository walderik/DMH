<?php
include_once '../header.php';

if (!AccessControl::mayReleaseIntrigues($current_person, $current_larp)) {
    header('Location: ../index.php');
    exit;
}

$current_larp->DisplayIntrigues = 1;
$current_larp->update();

header('Location: ../status.php');

