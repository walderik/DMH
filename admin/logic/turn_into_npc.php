<?php

include_once '../header.php';


if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    if (isset($_POST['RoleId'])) {
        $role = Role::loadById($_POST['RoleId']);
    }
}

if (empty($role)) {
    header('Location: ../index.php?notfount');
    exit;
}

AccessControl::requireSameCampaign($role);

$role->PersonId = null;
$role->UserMayEdit = 0;
$role->update();


if (isset($_SERVER['HTTP_REFERER'])) {
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}
     
header('Location: ../view_role.php?id='.$role->Id); 

