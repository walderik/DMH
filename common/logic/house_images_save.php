<?php
# Laddar upp, tar bort, roterar och väljer huvudbild för ett hus eller en lägerplats
include_once '../../participant/header.php';
include_once '../../includes/error_handling.php';

if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header('Location: ../../participant/index.php');
    exit;
}

$house = isset($_POST['houseId']) ? House::loadById($_POST['houseId']) : null;
if (empty($house) || !$current_person->hasEditRightToHouse($house)) {
    if (isset($_POST['ajax'])) sendResult("no_house");
    header('Location: ../../participant/index.php');
    exit;
}

$operation = isset($_POST['operation']) ? $_POST['operation'] : "";

if ($operation == "upload") {
    if (!isset($_FILES["upload"])) sendResult("image_upload");
    $error = Image::maySave();
    if (isset($error)) sendResult($error);
    $imageId = Image::saveImage("$house->Name - house");
    $house->addImage($imageId);
    sendResult(null, "image_uploaded");
}

$imageId = isset($_POST['imageId']) ? $_POST['imageId'] : null;
if (empty(House_Image::loadByIds($house->Id, $imageId))) sendResult("no_house_image");

if ($operation == "delete") {
    if (!$house->removeImage($imageId)) sendResult("house_last_image");
    sendResult(null, "image_deleted");
} elseif ($operation == "main") {
    $house->setMainImage($imageId);
    sendResult(null, "image_main");
} elseif ($operation == "rotate") {
    Image::loadById($imageId)->rotate();
    sendResult(null, "image_rotated");
}
sendResult(null);


# Uppladdning från javascript/house_images.js får svaret som JSON, annars går man tillbaka till sidan
function sendResult($error, $message = null) {
    global $house;
    if (isset($_POST['ajax'])) {
        header('Content-Type: application/json');
        echo json_encode(array('error' => isset($error) ? getErrorText($error) : null));
        exit;
    }
    $folder = (isset($_POST['part']) && $_POST['part'] == "houses") ? "houses" : "participant";
    $url = "../../$folder/house_images.php?id=$house->Id";
    if (isset($error)) $url .= "&error=$error";
    elseif (isset($message)) $url .= "&message=$message";
    header("Location: $url");
    exit;
}
