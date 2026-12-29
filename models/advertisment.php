<?php

class Advertisment extends BaseModel{
    
    public  $Id;

    public  $ContactInformation;
    public  $Text;
    public  $PersonId;
    public  $LarpId;
    public  $AdvertismentTypeId;
    public  $CreatedAt;

    

    public static $orderListBy = 'AdvertismentTypeId, CreatedAt DESC';
    
    public static function newFromArray($post) {
        $obj = static::newWithDefault();
        $obj->setValuesByArray($post);
        return $obj;
    }
    
    public function setValuesByArray($arr) {
        if (isset($arr['ContactInformation'])) $this->ContactInformation = $arr['ContactInformation'];
        if (isset($arr['Text'])) $this->Text = $arr['Text'];

        if (isset($arr['Id'])) $this->Id = $arr['Id'];
        if (isset($arr['PersonId'])) $this->PersonId = $arr['PersonId'];
        if (isset($arr['LarpId'])) $this->LarpId = $arr['LarpId'];
        if (isset($arr['AdvertismentTypeId'])) $this->AdvertismentTypeId = $arr['AdvertismentTypeId'];
        if (isset($arr['CreatedAt'])) $this->CreatedAt = $arr['CreatedAt'];
    }
    
    
    # För komplicerade defaultvärden som inte kan sättas i class-defenitionen
    public static function newWithDefault() {
        global $current_larp, $current_person;
        
        $obj = new self();
        $obj->LarpId = $current_larp->Id;
        $obj->PersonId = $current_person->Id;
        return $obj;
    }
    
    
    
    public static function allBySelectedLARPAndType(Larp $larp, AdvertismentType $advertismentType) {
        if (is_null($larp)) return Array();
        $sql = "SELECT * FROM regsys_advertisment WHERE LARPid = ? AND AdvertismentTypeId = ? ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array($larp->Id, $advertismentType->Id));
    }
    
    
     public static function allBySelectedPersonIdAndLARP($person_id, Larp $larp) {
        if (is_null($larp)) return Array();
        $sql = "SELECT * FROM regsys_advertisment WHERE LARPid = ? and PersonId = ? ORDER BY ".static::$orderListBy.";";
        return static::getSeveralObjectsqQuery($sql, array($larp->Id, $person_id));
    }
    
    public static function larpsLatest(Larp $larp) {
        $sql = "SELECT * FROM regsys_advertisment WHERE LARPid = ? ORDER BY CreatedAt DESC";
        return static::getOneObjectQuery($sql, array($larp->Id));
    }
    
    # Update an existing object in db
    public function update() {
        $stmt = $this->connect()->prepare("UPDATE regsys_advertisment SET ContactInformation=?, Text=?, AdvertismentTypeId=? WHERE Id = ?");
        
        if (!$stmt->execute(array($this->ContactInformation, $this->Text, $this->AdvertismentTypeId, $this->Id))) {
            $stmt = null;
            header("location: ../index.php?error=stmtfailed");
            exit();
        }
        
        $stmt = null;
    }
    
    # Create a new object in db
    public function create() {
        $connection = $this->connect();
        $stmt =  $connection->prepare("INSERT INTO regsys_advertisment (ContactInformation, Text, PersonId, LarpId, AdvertismentTypeId, CreatedAt) VALUES (?, ?, ?, ?, ?, ?)");
        
        if (!$stmt->execute(array($this->ContactInformation, $this->Text, $this->PersonId, $this->LarpId, $this->AdvertismentTypeId, date_format(new Datetime(),"Y-m-d H:i:s"),))) {
            $stmt = null;
            header("location: ../index.php?error=stmtfailed");
            exit();
        }
        $this->Id = $connection->lastInsertId();
        $stmt = null;
    }
    
    public function getPerson() {
        return Person::loadById($this->PersonId);
    }
    
}
