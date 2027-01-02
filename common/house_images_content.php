<?php
# Innehållet på sidan Hantera bilder. Laddas av house_images.php i participant och houses, som sätter $house och $part.
if (!isset($house) || !isset($part)) exit;

include_once '../common/house_gallery.php';

$images = $house->getImages();
$mayRemove = $house->mayRemoveImage();
$isHousesAdmin = AccessControl::hasAccessOther($current_person, AccessControl::HOUSES) || AccessControl::hasAccessOther($current_person, AccessControl::ADMIN);

function houseImageButton($operation, $image, $text, $class = "", $confirm = "") {
    global $house, $part;
    $onsubmit = empty($confirm) ? "" : " onsubmit=\"return confirm('$confirm')\"";
    return "<form action='../common/logic/house_images_save.php' method='post'$onsubmit>".
        "<input type='hidden' name='operation' value='$operation'>".
        "<input type='hidden' name='part' value='$part'>".
        "<input type='hidden' name='houseId' value='$house->Id'>".
        "<input type='hidden' name='imageId' value='$image->Id'>".
        "<button type='submit' class='house-button $class'>$text</button></form>";
}
?>
<?php if (!empty($error_message)) echo "<div class='error' role='alert'>".htmlspecialchars($error_message)."</div>"; ?>
<?php if (!empty($message_message)) echo "<div class='message'>$message_message</div>"; ?>

<form id="house_images_upload" class="house-images-upload" action="../common/logic/house_images_save.php" method="post" enctype="multipart/form-data">
	<input type="hidden" name="operation" value="upload">
	<input type="hidden" name="part" value="<?php echo $part ?>">
	<input type="hidden" name="houseId" value="<?php echo $house->Id ?>">
	<label for="upload">Bilder</label>
	<input type="file" id="upload" name="upload" accept="image/png, image/gif, image/jpeg" required>
	<label for="Photographer">Fotograf (frivilligt)</label>
	<input type="text" id="Photographer" name="Photographer" maxlength="100">
	<button type="submit" class="house-button house-button-main">Ladda upp</button>
	<p id="upload_status" role="status"></p>
	<p>Du kan välja flera bilder samtidigt. Bara .jpg, .jpeg, .gif och .png är tillåtna. Stora bilder förminskas automatiskt.</p>
</form>

<?php if (empty($images)) echo "<p>Det finns inga bilder än.</p>"; ?>
<div class="house-images">
<?php foreach ($images as $i => $image) { ?>
	<div class="house-images-item">
		<img src="../includes/display_image.php?id=<?php echo $image->Id ?>" alt="Bild <?php echo $i+1 ?>" loading="lazy">
		<div class="house-gallery-photographer"><?php echo photographerText($image) ?></div>
		<div class="house-images-buttons">
			<?php 
			if ($i == 0) echo "<span class='house-images-main'>Huvudbild</span>";
			else echo houseImageButton("main", $image, "Gör till huvudbild");
			echo houseImageButton("rotate", $image, "Rotera");
			if ($mayRemove) echo houseImageButton("delete", $image, "Ta bort", "house-button-delete", "Vill du ta bort bilden? Det går inte att ångra.");
			?>
		</div>
		<?php if (!$mayRemove) {
		    echo "<div class='house-images-note'>".($house->IsHouse() ? "Ett aktivt hus" : "En aktiv lägerplats")." måste ha minst en bild. Ladda upp en ny först, eller ";
		    if ($isHousesAdmin) echo "gör ".($house->IsHouse() ? "huset inaktivt" : "lägerplatsen inaktiv").".</div>";
		    else echo "be Hus & Läger göra ".($house->IsHouse() ? "huset inaktivt" : "lägerplatsen inaktiv").".</div>";
		} ?>
	</div>
<?php } ?>
</div>

<script src="../javascript/shrink_image.js"></script>
<script src="../javascript/house_images.js"></script>
