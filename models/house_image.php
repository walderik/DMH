<?php

# Koppling mellan ett hus eller en lägerplats och en bild. Ett hus kan ha flera bilder.
# Lägst SortOrder är husets huvudbild.
# Ändra bilderna genom House (addImage, setMainImage, removeImage), så att reglerna följs.
class House_Image extends BaseModel{
    
    public $Id;
    public $HouseId;
    public $ImageId;
    public $SortOrder = 0;
    
    public static $orderListBy = 'SortOrder, Id';
    
    public static function newFromArray($post){
        $object = static::newWithDefault();
        if (isset($post['Id'])) $object->Id = $post['Id'];
        if (isset($post['HouseId'])) $object->HouseId = $post['HouseId'];
        if (isset($post['ImageId'])) $object->ImageId = $post['ImageId'];
        if (isset($post['SortOrder'])) $object->SortOrder = $post['SortOrder'];
        return $object;
    }
    
    # För komplicerade defaultvärden som inte kan sättas i class-defenitionen
    public static function newWithDefault() {
        return new self();
    }
    
    public static function loadByIds($houseId, $imageId) {
        if (empty($houseId) || empty($imageId)) return null;
        $sql = "SELECT * FROM regsys_house_image WHERE HouseId = ? AND ImageId = ?";
        return static::getOneObjectQuery($sql, array($houseId, $imageId));
    }
    
    # Alla hus som använder bilden. Tomt om bilden inte är en husbild.
    public static function getHousesForImage($imageId) {
        $sql = "SELECT * FROM regsys_house WHERE Id IN (SELECT HouseId FROM regsys_house_image WHERE ImageId = ?) ORDER BY ".House::$orderListBy.";";
        return House::getSeveralObjectsqQuery($sql, array($imageId));
    }
}
