<?php

global $root;
$root = $_SERVER['DOCUMENT_ROOT'];

require $root . '/includes/init.php';

AccessControl::accessControlLarp();
AccessControl::accessControlSentObjects();
 