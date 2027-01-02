<?php

include_once '../header.php';

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    
    if (isset($_GET['id'])) {
        $role = Role::loadById($_GET['id']);
    } else {
        
        header('Location: ../index.php');
        exit;
    }
}


if (!isset($role)) {
    header('Location: ../index.php');
    exit;
}

if ($role->isPC($current_larp)) {
    header('Location: ../index.php'); //Spelarkaraktär
    exit;
}


AccessControl::requireSameCampaign($role);

if ($role->mayDelete()) {
    Role::delete($role->Id);
    
    if (isset($_SERVER['HTTP_REFERER'])) {
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }
    
    header('Location: ../index.php?message=role_deleted');
    exit;
}

header('Location: ../index.php'); 

