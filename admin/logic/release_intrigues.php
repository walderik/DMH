<?php
include_once '../header.php';

// Lajvarrangörer får inte släppa intrigerna
AccessControl::requireCampaign($current_larp->CampaignId);

$current_larp->DisplayIntrigues = 1;
$current_larp->update();

header('Location: ../status.php');

