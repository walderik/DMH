<?php
include_once 'header.php';

$house = isset($_GET['id']) ? House::loadById($_GET['id']) : null;
if (empty($house)) {
    header('Location: index.php?error=no_house');
    exit;
}
if (!$current_person->hasEditRightToHouse($house)) {
    header("Location: view_house.php?id=$house->Id");
    exit;
}

$part = "participant";
include "navigation.php";
?>

	<div class='itemselector'>
		<div class="header">
			<a href="view_house.php?id=<?php echo $house->Id ?>"><i class="fa-solid fa-arrow-left" title="Tillbaka"></i></a>
			Bilder för <?php echo htmlspecialchars($house->Name) ?>
		</div>
		<div class='itemcontainer'>
			<?php include '../common/house_images_content.php'; ?>
		</div>
	</div>
</body>
</html>
