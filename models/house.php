<?php

class House extends BaseModel{
    
    public $Id;
    public $Name;
    public $NumberOfBeds;
    public $ComfortNumber = 0;
    public $MaxNumber = 0;
    public $PositionInVillage;
    public $Description;
    public $IsHouse = 0; //1= hus, 0=lägerplats
    public $NotesToUsers;
    public $History;
    public $Active;
    public $InspectionNotes;
    public $Lat;
    public $Lon;
    
    //SELECT ST_X(MY_POINT) as latitude,  ST_Y(MY_POINT) as longitude  FROM MY_TABLE;
        
    public static $orderListBy = 'IsHouse, Name';
    
    public static function newFromArray($post){
        $house = static::newWithDefault();
        $house->setValuesByArray($post);
        return $house;
    }
    
    public function setValuesByArray($arr) {
        if (isset($arr['Id'])) $this->Id = $arr['Id'];
        if (isset($arr['Name'])) $this->Name = $arr['Name'];
        if (isset($arr['NumberOfBeds'])) $this->NumberOfBeds = $arr['NumberOfBeds'];
        if (isset($arr['ComfortNumber'])) $this->ComfortNumber = $arr['ComfortNumber'];
        if (isset($arr['MaxNumber'])) $this->MaxNumber = $arr['MaxNumber'];
        if (isset($arr['PositionInVillage'])) $this->PositionInVillage = $arr['PositionInVillage'];
        if (isset($arr['Description'])) $this->Description = $arr['Description'];
        if (isset($arr['IsHouse'])) $this->IsHouse = $arr['IsHouse'];
        if (isset($arr['NotesToUsers'])) $this->NotesToUsers = $arr['NotesToUsers'];
        if (isset($arr['History'])) $this->History = $arr['History'];
        if (isset($arr['Active'])) $this->Active = $arr['Active'];
        if (isset($arr['InspectionNotes'])) $this->InspectionNotes = $arr['InspectionNotes'];
        if (isset($arr['Lat'])) $this->Lat = $arr['Lat'];
        if (isset($arr['Lon'])) $this->Lon = $arr['Lon'];
        
        if (isset($this->Active) && $this->Active=='null') $this->Active = null;
    }
    
    # För komplicerade defaultvärden som inte kan sättas i class-defenitionen
    public static function newWithDefault() {
        return new self();
    }
    
    # Update an existing house in db
    public function update() {
        $stmt = $this->connect()->prepare("UPDATE regsys_house SET Name=?, NumberOfBeds=?, ComfortNumber=?, MaxNumber=?, PositionInVillage=?, Description=?, 
                IsHouse=?, NotesToUsers=?, History=?, Active=?, InspectionNotes=?, Lat=?, Lon=? WHERE Id = ?");
        
        if (!$stmt->execute(array($this->Name, $this->NumberOfBeds, $this->ComfortNumber, $this->MaxNumber, $this->PositionInVillage, $this->Description, 
            $this->IsHouse, $this->NotesToUsers, $this->History, $this->Active, $this->InspectionNotes, $this->Lat, $this->Lon, $this->Id))) {
            $stmt = null;
            header("location: ../index.php?error=stmtfailed");
            exit();
        }
        
        $stmt = null;
    }
    
    # Create a new house in db
    public function create() {
        $connection = $this->connect();
        $stmt = $connection->prepare("INSERT INTO regsys_house (Name, NumberOfBeds, ComfortNumber, MaxNumber, PositionInVillage, Description, 
            IsHouse, NotesToUsers, History, Active, InspectionNotes, Lat, Lon) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
        
        if (!$stmt->execute(array($this->Name, $this->NumberOfBeds, $this->ComfortNumber, $this->MaxNumber, $this->PositionInVillage, $this->Description, 
            $this->IsHouse, $this->NotesToUsers, $this->History, $this->Active, $this->InspectionNotes, $this->Lat, $this->Lon))) {
            $stmt = null;
            header("location: ../index.php?error=stmtfailed");
            exit();
        }
        $this->Id = $connection->lastInsertId();
        $stmt = null;
    }
    
    public function hasImage() {
        $sql = "SELECT COUNT(*) AS Num FROM regsys_house_image WHERE HouseId=?";
        return static::existsQuery($sql, array($this->Id));
    }
 
    # Husets huvudbild
    public function getImage() {
        $images = $this->getImages();
        if (empty($images)) return null;
        return $images[0];
    }
    
    # Alla bilder på huset, med huvudbilden först.
    # Själva bilddatat hämtas inte, så bilderna får inte sparas med update(). Använd Image::loadById om du ska ändra en bild.
    public function getImages() {
        $sql = "SELECT regsys_image.Id, regsys_image.file_name, regsys_image.file_mime, regsys_image.Photographer ".
            "FROM regsys_image, regsys_house_image WHERE ".
            "regsys_image.Id = regsys_house_image.ImageId AND ".
            "regsys_house_image.HouseId = ? ".
            "ORDER BY regsys_house_image.SortOrder, regsys_house_image.Id";
        return Image::getSeveralObjectsqQuery($sql, array($this->Id));
    }
    
    # Lägger bilden sist. Den första bilden blir huvudbild.
    public function addImage($imageId) {
        $sql = "INSERT INTO regsys_house_image (HouseId, ImageId, SortOrder) ".
            "SELECT ?, ?, COALESCE(MAX(SortOrder)+1, 0) FROM regsys_house_image WHERE HouseId=?";
        $stmt = $this->connect()->prepare($sql);
        $stmt->execute(array($this->Id, $imageId, $this->Id));
    }
    
    public function setMainImage($imageId) {
        $connection = $this->connect();
        $stmt = $connection->prepare("SELECT MIN(SortOrder) FROM regsys_house_image WHERE HouseId=?");
        $stmt->execute(array($this->Id));
        $first = $stmt->fetchColumn();
        
        $stmt = $connection->prepare("UPDATE regsys_house_image SET SortOrder=? WHERE HouseId=? AND ImageId=?");
        $stmt->execute(array($first-1, $this->Id, $imageId));
    }
    
    # Den sista bilden får bara tas bort om huset inte är aktivt
    public function mayRemoveImage() {
        return !$this->IsActive() || count($this->getImages()) > 1;
    }
    
    # Tar bort bilden från huset. Returnerar false om det inte är tillåtet.
    public function removeImage($imageId) {
        $connection = $this->connect();
        $connection->beginTransaction();
        try {
            # Huset låses, så att två som tar bort varsin bild samtidigt inte kan få bort den sista
            $stmt = $connection->prepare("SELECT Active FROM regsys_house WHERE Id=? FOR UPDATE");
            $stmt->execute(array($this->Id));
            $isActive = $stmt->fetchColumn() == 1;
            
            $stmt = $connection->prepare("SELECT ImageId FROM regsys_house_image WHERE HouseId=?");
            $stmt->execute(array($this->Id));
            $imageIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            if (!in_array($imageId, $imageIds) || ($isActive && count($imageIds) == 1)) {
                $connection->rollBack();
                return false;
            }
            
            $stmt = $connection->prepare("DELETE FROM regsys_house_image WHERE HouseId=? AND ImageId=?");
            $stmt->execute(array($this->Id, $imageId));
            static::deleteUnusedImages($connection, array($imageId));
            $connection->commit();
        } catch (Exception $e) {
            $connection->rollBack();
            throw $e;
        }
        return true;
    }
    
    # Raderar huset och bilderna som hör till det. Går något fel ändras ingenting.
    public function destroy() {
        $connection = $this->connect();
        $connection->beginTransaction();
        try {
            $stmt = $connection->prepare("SELECT ImageId FROM regsys_house_image WHERE HouseId=?");
            $stmt->execute(array($this->Id));
            $imageIds = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            $stmt = $connection->prepare("DELETE FROM regsys_house_image WHERE HouseId=?");
            $stmt->execute(array($this->Id));
            $stmt = $connection->prepare("DELETE FROM regsys_house WHERE Id=?");
            $stmt->execute(array($this->Id));
            static::deleteUnusedImages($connection, $imageIds);
            $connection->commit();
        } catch (Exception $e) {
            $connection->rollBack();
            throw $e;
        }
    }
    
    # En bild som ett annat hus också använder sparas
    private static function deleteUnusedImages(PDO $connection, $imageIds) {
        $stmt = $connection->prepare("DELETE FROM regsys_image WHERE Id=? AND NOT EXISTS ".
            "(SELECT 1 FROM regsys_house_image WHERE regsys_house_image.ImageId = regsys_image.Id)");
        foreach ($imageIds as $imageId) $stmt->execute(array($imageId));
    }
    
    public function IsHouse() {
        if ($this->IsHouse==1) return true;
        return false;
    }

    public function IsCamp() {
        return !$this->IsHouse();
    }

    public function IsActive() {
        if ($this->Active==1) return true;
        return false;
    }
    
    
    public static function getAllHouses(bool $includeNotActive) {
        if ($includeNotActive) $sql = "SELECT * FROM regsys_house WHERE IsHouse=1 ORDER BY ".static::$orderListBy.";";
        else $sql = "SELECT * FROM regsys_house WHERE IsHouse=1 AND Active=1 ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array());
    }
    
    public static function getAllActiveOrUsedHouses(Larp $larp) {
        $sql = "SELECT * FROM regsys_house WHERE IsHouse=1 AND (Active=1 OR Id IN (Select HouseId FROM regsys_housing WHERE LARPId=?))  ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array($larp->Id));
    }
    
    public static function getAllInUse(Larp $larp) {
        $sql = "SELECT * FROM regsys_house WHERE Id IN (Select HouseId FROM regsys_housing WHERE LARPId=?)  ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array($larp->Id));
    }
    
    public static function getAllToCheck(Larp $larp) {
        $sql = "SELECT * FROM regsys_house WHERE Id IN (Select HouseId FROM regsys_larp_house WHERE LARPId=? AND CleaningStatus=".Larp_House::READY_FOR_INSPECTION.")  ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array($larp->Id));
    }
    
    
    public static function getAllCamps(bool $includeNotActive) {
        if ($includeNotActive) $sql = "SELECT * FROM regsys_house WHERE IsHouse=0 ORDER BY ".static::$orderListBy.";";
        else $sql = "SELECT * FROM regsys_house WHERE IsHouse=0 AND Active=1 ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array());
    }

    public static function getAllActiveOrUsedCamps(Larp $larp) {
        $sql = "SELECT * FROM regsys_house WHERE IsHouse=0 AND (Active=1 OR Id IN (Select HouseId FROM regsys_housing WHERE LARPId=?))  ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array($larp->Id));
    }
    
    
    public static function countHousesWithoutMapPoint() {
        $sql = "SELECT Count(1) as Num FROM regsys_house WHERE IsHouse=1 AND Lat IS NULL ORDER BY ".static::$orderListBy.";";
        return static::countQuery($sql, array());
        
    }
    
    public static function countCampsWithoutMapPoint() {
        $sql = "SELECT Count(1) as Num FROM regsys_house WHERE IsHouse=0 AND Lat IS NULL ORDER BY ".static::$orderListBy.";";
        return static::countQuery($sql, array());
        
    }
    public static function getHouseAtLarp(Person $person, Larp $larp) {
        $sql = "SELECT regsys_house.* FROM regsys_house, regsys_housing WHERE ".
            "regsys_house.Id = regsys_housing.HouseId AND ".
            "regsys_housing.LARPId=? AND ".
            "regsys_housing.PersonId=?";
        return static::getOneObjectQuery($sql, array($larp->Id, $person->Id));
    }
    
    # Vilka är caretakers för det här huset? 
    # Från dessa kan personer plockas fram
    public function getHousecaretakers() {
        $sql = "SELECT * FROM regsys_housecaretaker WHERE HouseId=? ORDER BY ".Housecaretaker::$orderListBy.";";
        return Housecaretaker::getSeveralObjectsqQuery($sql, array($this->Id));
    }
    
    # Plocka fram housecaretaker-objektet för en person i ett hus. Nil om det inte finns
    public function getHousecaretakerForPerson(Person $person) {
        $sql = "SELECT * FROM regsys_housecaretaker WHERE HouseId=? and PersonId=? ORDER BY ".Housecaretaker::$orderListBy.";";
        return Housecaretaker::getOneObjectQuery($sql, array($this->Id, $person->Id));
    }

    public function isCaretaker(Person $person) {
        $sql = "SELECT Count(*) as Num FROM regsys_housecaretaker WHERE HouseId=? and PersonId=? ORDER BY ".Housecaretaker::$orderListBy.";";
        return static::existsQuery($sql, array($this->Id, $person->Id));
    }
    
    
    public function getCaretekersInHouse(Larp $larp) {
        $sql = "SELECT * FROM regsys_person WHERE Id IN (".
            "SELECT regsys_housecaretaker.PersonId FROM regsys_housecaretaker, regsys_housing WHERE ".
            "regsys_housecaretaker.HouseId=? AND ".
            "regsys_housecaretaker.HouseId = regsys_housing.HouseId AND ".
            "regsys_housecaretaker.PersonId = regsys_housing.PersonId AND ".
            "regsys_housing.LarpId = ?) ORDER BY ".Person::$orderListBy.";";
        
        return Person::getSeveralObjectsqQuery($sql, array($this->Id, $larp->Id));
    }

    public function isCaretekerInHouse(Larp $larp) {
        $sql = "SELECT COUNT(regsys_housecaretaker.PersonId) AS Num FROM regsys_housecaretaker, regsys_housing, regsys_registration WHERE ".
            "regsys_housecaretaker.HouseId=? AND ".
            "regsys_housecaretaker.HouseId = regsys_housing.HouseId AND ".
            "regsys_housecaretaker.PersonId = regsys_housing.PersonId AND ".
            "regsys_housing.LarpId = ? AND ".
            "regsys_housing.LarpId = regsys_registration.LarpId AND ".
            "regsys_housing.PersonId = regsys_registration.PersonId AND ".
            "regsys_registration.NotComing=0";
        
        return Person::existsQuery($sql, array($this->Id, $larp->Id));
    }
    
    
    public function getCaretakerPersons() {
        $sql = "SELECT * FROM regsys_person WHERE Id IN (".
            "SELECT PersonId FROM regsys_housecaretaker WHERE HouseId=?) ORDER BY ".Person::$orderListBy.";";
        return Person::getSeveralObjectsqQuery($sql, array($this->Id));
    }
    
    public function addCaretakerPerson(Person $person) {
        $caretaker = Housecaretaker::loadByIds($this->Id, $person->Id);
        if (empty($caretaker)) {
            $caretaker = Housecaretaker::newWithDefault();
            $caretaker->HouseId = $this->Id;
            $caretaker->PersonId = $person->Id;
            $caretaker->IsApproved = true;
            $caretaker->ContractSignedDate = null;
            $caretaker->create();
        }
        return $caretaker;
    }
    
    # Det finns en objectmetod på person som heter @person->housesOf
    public static function housesOf(Person $person) {
        $sql = "SELECT * FROM regsys_house WHERE Id IN (
            SELECT HouseId FROM regsys_housecaretaker WHERE PersonId =?) ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array($person->Id));
        
    }
    
    # Är någon på något lajv tilldelad att bo i det här huset?
    # Används för att reda ut om det går att radera eller bara ska arkiveras
    public function hasHousing() {
        $sql = "SELECT * FROM regsys_housing WHERE HouseId = ? limit 1";
        $housing = Housing::getOneObjectQuery($sql, array($this->Id));
        if (is_null($housing)) return false;
        return true;
    }
    
    # Plocka fram alla som bott i huset
    public function getAllLarpsWithHousing() {
        $sql = "SELECT * FROM regsys_larp WHERE Id in 
            (SELECT LARPId FROM regsys_housing WHERE HouseId = ?) ORDER BY ".LARP::$orderListBy.";";
        return LARP::getSeveralObjectsqQuery($sql, array($this->Id));
    }
    
    public function mayDelete() {
        if ($this->hasHousing()) return false;
        return true;
    }
    
}
    