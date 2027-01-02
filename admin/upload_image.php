<?php
include_once 'header.php';
include_once '../includes/error_handling.php';

if ($_SERVER["REQUEST_METHOD"] == "GET") {
    
    if (isset($_GET['id']) && isset($_GET['type'])) {
        //echo "Laddar " . $_GET['id'] . "<br>";
        $type = $_GET['type'];
        $id = $_GET['id'];

    }
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    if (isset($_POST['id']) && isset($_POST['type'])) {
        $type = $_POST['type'];
        $id = $_POST['id'];

    }
}




switch ($type) {
    case "prop":
        $object = Prop::loadById($id);
        $name = $object->Name;
        break;
    case "npc":
        $object = NPC::loadById($id);
        $name = $object->Name;
        break;
    case "role":
        $object = Role::loadById($id);
        $name = $object->Name;
        break;
    case "group":
        $object = Group::loadById($id);
        $name = $object->Name;
        break;
    case "magician":
        $object = Magic_Magician::loadById($id);
        $name = "magifokus";
        break;
    case "alchemist":
        $object = Alchemy_Alchemist::loadById($id);
        $name = "utrustning";
        break;
    case "resource":
        $object = Resource::loadById($id);
        $name = $object->Name;
        break;
}
        

if (!isset($object)) {
    header('Location: index.php');
    exit;
}

if (in_array($type, array('prop', 'role', 'group'))) AccessControl::requireSameCampaign($object);


// (A) SAVE IMAGE INTO DATABASE
if (isset($_FILES["upload"])) {
    
    $error = Image::maySave();
    if (!isset($error)) {
        $imageId=$object->ImageId;
        $id = Image::saveImage("$name - $type");
        $object->ImageId = $id;
        $object->update();
        
        //Ta bort den gamla bilden
        if (isset($imageId)) Image::delete($imageId);
        
        if (isset($_POST['Referer']) && $_POST['Referer']!="") {
            header('Location: ' . $_POST['Referer']);
            exit;
        }
        header('Location: index.php?message=image_uploaded');
        exit;
    }
    else {
        $error_code = $error;
        $error_message = getErrorText($error_code);
        
    }
}


if (isset($_SERVER['HTTP_REFERER'])) {
    $referer = $_SERVER['HTTP_REFERER'];
}
else {
    $referer = "";
}


include 'navigation.php';
?>


	<div class="content">
		<h1>Ladda upp bild för <?php echo $name;?> <a href="<?php echo $referer; ?>"><i class="fa-solid fa-arrow-left" title="Tillbaka"></i></a></h1>
	  <?php if (isset($error_message) && strlen($error_message)>0) {
	      echo '<div class="error">'.$error_message.'</div>';
	  }?>
	  <?php if (isset($message_message) && strlen($message_message)>0) {
	      echo '<div class="message">'.$message_message.'</div>';
	  }?>

    	<form method="post" enctype="multipart/form-data">
        	<input type="hidden" id="id" name="id" value="<?php echo $object->Id; ?>">
        	<input type="hidden" id="type" name="type" value="<?php echo $type; ?>">
        	<input type="hidden" id="Referer" name="Referer" value="<?php echo $referer;?>">
          	<input type="file" name="upload" data-shrink required accept="image/png, image/gif, image/jpeg"><br><br>
				<label for=Photographer>Fotograf</label>
				
				<input class="input_field" type="text" id="Photographer" name="Photographer" value=""  size="25" maxlength="100">
          	<br><br>
          	<input type="submit" name="submit" value="Ladda upp bild">
          	<p><strong>OBS:</strong> Bara .jpg, .jpeg, .gif, .png bilder är tillåtna. Stora bilder förminskas automatiskt.</p>
        </form>
    </div>
    <script src="../javascript/shrink_image.js"></script>
</body>
</html>
  
