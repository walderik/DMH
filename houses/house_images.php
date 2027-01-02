<?php
include_once 'header.php';

$house = isset($_GET['id']) ? House::loadById($_GET['id']) : null;
if (empty($house)) {
    header('Location: index.php?error=no_house');
    exit;
}

$part = "houses";
include "navigation.php";
?>

	<div class="content">
		<h1>Bilder för <?php echo htmlspecialchars($house->Name) ?> <a href="view_house.php?id=<?php echo $house->Id ?>"><i class="fa-solid fa-arrow-left" title="Tillbaka"></i></a></h1>
		<?php include '../common/house_images_content.php'; ?>
	</div>
</body>
</html>
