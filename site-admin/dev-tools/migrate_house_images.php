<?php
# Flyttar bilderna på hus och lägerplatser från regsys_house.ImageId till tabellen regsys_house_image.
# Körs av OM-admin i webbläsaren. Ta en säkerhetskopia av databasen först.
# Ingenting ändras när sidan öppnas, bara när man trycker på en av knapparna.
#
# Steg 1 körs innan den nya koden läggs upp. Den gamla koden fungerar fortfarande efteråt.
# Steg 2 körs direkt efter att den nya koden har lagts upp. Därefter fungerar inte den gamla koden.

global $root, $current_person;
$root = $_SERVER['DOCUMENT_ROOT'];

require $root . '/includes/init.php';

if (!AccessControl::hasAccessOther($current_person, AccessControl::ADMIN)) {
    header('Location: ../../participant/index.php');
    exit;
}

$connection = Dbh::connectStatic();
$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$result = "";
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['step'])) {
    try {
        if ($_POST['step'] == 1) $result = copyImages($connection);
        elseif ($_POST['step'] == 2) $result = removeOldColumn($connection);
    } catch (PDOException $e) {
        $result = "Det gick inte: ".$e->getMessage();
    }
}

$hasTable = columnExists($connection, 'regsys_house_image', 'ImageId');
$hasOldColumn = columnExists($connection, 'regsys_house', 'ImageId');


function columnExists(PDO $connection, $table, $column) {
    $stmt = $connection->prepare("SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?");
    $stmt->execute(array($table, $column));
    return $stmt->fetchColumn() > 0;
}

# Den nya tabellens id-kolumner måste ha samma typ som i husens och bildernas tabeller
function idType(PDO $connection, $table) {
    $stmt = $connection->prepare("SELECT COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME='Id'");
    $stmt->execute(array($table));
    return $stmt->fetchColumn();
}

function isInnoDB(PDO $connection, $table) {
    $stmt = $connection->prepare("SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?");
    $stmt->execute(array($table));
    return strtolower((string) $stmt->fetchColumn()) == 'innodb';
}

function createTableSql(PDO $connection) {
    $houseType = idType($connection, 'regsys_house');
    $imageType = idType($connection, 'regsys_image');
    return "CREATE TABLE IF NOT EXISTS regsys_house_image (
  Id int(11) NOT NULL AUTO_INCREMENT,
  HouseId $houseType NOT NULL,
  ImageId $imageType NOT NULL,
  SortOrder int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (Id),
  UNIQUE KEY HouseImage (HouseId, ImageId),
  KEY ImageId (ImageId),
  CONSTRAINT regsys_house_image_house FOREIGN KEY (HouseId) REFERENCES regsys_house (Id),
  CONSTRAINT regsys_house_image_image FOREIGN KEY (ImageId) REFERENCES regsys_image (Id) ON DELETE CASCADE
) ENGINE=InnoDB";
}

# Kopierar bara det som saknas, så den kan köras flera gånger
function copySql() {
    return "INSERT INTO regsys_house_image (HouseId, ImageId, SortOrder)
SELECT h.Id, h.ImageId, 0 FROM regsys_house h
JOIN regsys_image i ON i.Id = h.ImageId
LEFT JOIN regsys_house_image hi ON hi.HouseId = h.Id AND hi.ImageId = h.ImageId
WHERE hi.Id IS NULL";
}

function copyImages(PDO $connection) {
    if (!columnExists($connection, 'regsys_house', 'ImageId')) return "Flytten är redan klar.";
    if (!isInnoDB($connection, 'regsys_house') || !isInnoDB($connection, 'regsys_image')) {
        return "Det gick inte: regsys_house och regsys_image måste använda InnoDB. Inget är ändrat.";
    }
    $connection->exec(createTableSql($connection));
    $count = $connection->exec(copySql());
    return "Steg 1 är klart. $count bilder kopierades.";
}

function removeOldColumn(PDO $connection) {
    if (!columnExists($connection, 'regsys_house', 'ImageId')) return "Flytten är redan klar.";
    if (!method_exists('House', 'getImages')) return "Lägg upp den nya koden först. Inget är ändrat.";
    if (!columnExists($connection, 'regsys_house_image', 'ImageId')) return "Kör steg 1 först. Inget är ändrat.";
    
    $connection->exec(copySql());
    $missing = $connection->query("SELECT COUNT(*) FROM regsys_house h JOIN regsys_image i ON i.Id = h.ImageId ".
        "WHERE NOT EXISTS (SELECT 1 FROM regsys_house_image hi WHERE hi.HouseId = h.Id AND hi.ImageId = h.ImageId)")->fetchColumn();
    if ($missing > 0) return "$missing bilder kunde inte kopieras. Den gamla kolumnen är kvar.";
    
    $keys = $connection->query("SELECT DISTINCT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() ".
        "AND TABLE_NAME='regsys_house' AND COLUMN_NAME='ImageId' AND REFERENCED_TABLE_NAME IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
    $sql = "ALTER TABLE regsys_house ";
    foreach ($keys as $key) $sql .= "DROP FOREIGN KEY `$key`, ";
    $connection->exec($sql."DROP COLUMN ImageId");
    return "Steg 2 är klart. Kolumnen ImageId är borttagen från regsys_house.";
}
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<title>Flytta husbilder</title>
	<link href="../../css/style.css" rel="stylesheet" type="text/css">
</head>
<body>
<div class="content">
	<h1>Flytta husbilder till en egen tabell</h1>
	<?php if (!empty($result)) echo "<p><strong>".htmlspecialchars($result)."</strong></p>"; ?>
	
	<?php if (!$hasOldColumn) { ?>
		<p>Flytten är klar. Kopplingar i den nya tabellen: <?php echo $connection->query("SELECT COUNT(*) FROM regsys_house_image")->fetchColumn(); ?>.</p>
	<?php } else {
	    $broken = $connection->query("SELECT h.Name FROM regsys_house h LEFT JOIN regsys_image i ON i.Id = h.ImageId ".
	        "WHERE h.ImageId IS NOT NULL AND i.Id IS NULL ORDER BY h.Name")->fetchAll(PDO::FETCH_COLUMN);
	?>
		<p>Databas: <?php echo htmlspecialchars(Dbh::$dbName) ?><br>
		Hus och lägerplatser med bild i den gamla kolumnen: <?php echo $connection->query("SELECT COUNT(ImageId) FROM regsys_house")->fetchColumn(); ?><br>
		Kopplingar i den nya tabellen: <?php echo $hasTable ? $connection->query("SELECT COUNT(*) FROM regsys_house_image")->fetchColumn() : "tabellen finns inte än"; ?></p>
		<?php if (!empty($broken)) echo "<p>De här pekar på en bild som inte finns, och får ingen bild: ".htmlspecialchars(implode(", ", $broken))."</p>"; ?>
		
		<p><strong>Ta en säkerhetskopia av databasen innan du fortsätter.</strong></p>
		<form method="post">
			<input type="hidden" name="step" value="1">
			<p>Steg 1 skapar tabellen och kopierar bilderna. Kör det innan den nya koden läggs upp.<br><br>
			<input type="submit" value="Kör steg 1"></p>
		</form>
		<form method="post" onsubmit="return confirm('Har du en säkerhetskopia? Den gamla kolumnen tas bort.')">
			<input type="hidden" name="step" value="2">
			<p>Steg 2 tar bort den gamla kolumnen. Kör det direkt efter att den nya koden har lagts upp.<br><br>
			<input type="submit" value="Kör steg 2" <?php if (!$hasTable) echo "disabled" ?>></p>
		</form>
		
		<h3>Om databaskontot inte får ändra tabeller</h3>
		<p>Kör i så fall de här satserna för steg 1 i phpMyAdmin:</p>
		<pre><?php echo htmlspecialchars(createTableSql($connection).";\n\n".copySql().";") ?></pre>
	<?php } ?>
</div>
</body>
</html>
