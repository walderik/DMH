<?php

class Housing extends BaseModel{
    
    public $LARPId;
    public $PersonId;
    public $HouseId;
    
    public static $orderListBy = 'PersonId';
    
    public static function newFromArray($post){
        $housing = static::newWithDefault();
        if (isset($post['LARPId'])) $housing->LARPId = $post['LARPId'];
        if (isset($post['PersonId'])) $housing->PersonId = $post['PersonId'];
        if (isset($post['HouseId'])) $housing->HouseId = $post['HouseId'];
        return $housing;
    }
    
    # För komplicerade defaultvärden som inte kan sättas i class-defenitionen
    public static function newWithDefault() {
        return new self();
    }
    
    # Create a new object in db
    public function create() {
        $connection = $this->connect();
        $stmt = $connection->prepare("INSERT INTO regsys_housing (LARPId, PersonId, HouseId) VALUES (?,?,?);");
        
        if (!$stmt->execute(array($this->LARPId, $this->PersonId, $this->HouseId))) {
                $this->connect()->rollBack();
                $stmt = null;
                header("location: ../participant/index.php?error=stmtfailed");
                exit();
            }
            $stmt = null;
    }
    
    # Har personen haft boende i något hus eller på någon lägerplats?
    public static function hasHadHousing($personId) {
        $sql = "SELECT COUNT(*) AS Num FROM regsys_housing WHERE PersonId = ?;";
        return static::existsQuery($sql, array($personId));
    }
    
    public static function deleteHousing($larpid, $personid) {
        $stmt = static::connectStatic()->prepare("DELETE FROM regsys_housing WHERE LARPId=? AND PersonId=?");
        
        if (!$stmt->execute(array($larpid, $personid))) {
            $stmt = null;
            header("location: ../index.php?error=stmtfailed");
            exit();
        }
        $stmt = null;
    }
    
    public function getLarp() {
        return LARP::loadById($this->LARPId);
    }
    
    public function getPerson() {
        return Person::loadById($this->PersonId);
    }
    
    public function getHouse() {
        return House::loadById($this->HouseId);
    }
    
    public static function reset(LARP $larp) {
        if ($larp->isHousingReleased()) return;
        $stmt = static::connectStatic()->prepare("DELETE FROM regsys_housing WHERE LARPId=?");
        
        if (!$stmt->execute(array($larp->Id))) {
            $stmt = null;
            header("location: ../index.php?error=stmtfailed");
            exit();
        }
        $stmt = null;
        
    }
    
}