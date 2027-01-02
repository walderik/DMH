<?php

class Image extends BaseModel{
    public $Id;
    public $file_name;
    public $file_mime;
    public $file_data;
    public $Photographer;
    
    public static $orderListBy = 'Id';
    
    const MAXSIZE = 0.5 * 1024 * 1024;
    const MAXUPLOADSIZE = 5 * 1024 * 1024; //Större bilder tas inte emot. Gäller inte kvitton.
    const MAXSIDE = 1920; //Bilder med längre sida än så förminskas. Samma värde finns i javascript/shrink_image.js
    const MAXPIXELS = 25 * 1000 * 1000; //Större bilder kräver för mycket minne på servern
    
    # För komplicerade defaultvärden som inte kan sättas i class-defenitionen
    public static function newWithDefault() {
        return new self();
    }
    
    
    
    public static function newFromArray($post){
        $image = static::newWithDefault();
        $image->setValuesByArray($post);
        return $image;
    }
    
    public function setValuesByArray($arr) {
        if (isset($arr['Id'])) $this->Id = $arr['Id'];
        if (isset($arr['file_data'])) $this->file_data = $arr['file_data'];
        if (isset($arr['file_mime'])) $this->file_mime = $arr['file_mime'];
        if (isset($arr['file_name'])) $this->file_name = $arr['file_name'];
        if (isset($arr['Photographer'])) $this->Photographer = $arr['Photographer'];
     }
    
    
     # Update an existing object in db
     public function update() {
         $stmt = $this->connect()->prepare("UPDATE regsys_image SET file_name=?,
            file_mime=?, file_data=?, Photographer=?  WHERE Id = ?;");
         
         if (!$stmt->execute(array($this->file_name, $this->file_mime, $this->file_data,
             $this->Photographer, $this->Id))) {
                 $stmt = null;
                 header("location: ../index.php?error=stmtfailed");
                 exit();
             }
             $stmt = null;
     }
     
     
     public function create() {
         $connection = $this->connect();
         
         $stmt = $connection->prepare("INSERT INTO regsys_image (file_name, file_mime, file_data, Photographer) VALUES (?,?,?,?)");
         
         if (!$stmt->execute(array($this->file_name, $this->file_mime, $this->file_data, $this->Photographer))) {
             $stmt = null;
             header("location: ../index.php?error=stmtfailed");
             exit();
         }
         $this->Id = $connection->lastInsertId();
         $stmt = null;
     }
     
    
    
    
    public static function maySave($allow_pdf = false) {
        $upload_error = $_FILES["upload"]["error"];
        if ($upload_error == UPLOAD_ERR_INI_SIZE || $upload_error == UPLOAD_ERR_FORM_SIZE) return "image_size";
        if ($upload_error != UPLOAD_ERR_OK) return "image_upload";

        $allowed = array("jpg" => "image/jpg", "jpeg" => "image/jpeg", "gif" => "image/gif", "png" => "image/png");
        if ($allow_pdf) $allowed["pdf"] = "application/pdf";
        $filename = $_FILES["upload"]["name"];
        $filetype = $_FILES["upload"]["type"];
        
        $file_mime = mime_content_type($_FILES["upload"]["tmp_name"]);

        // Validate file extension
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        if(!array_key_exists(strtolower($ext), $allowed)) {
            return "image_format";
        }
        
        // Validate type of the file
        if(!in_array($filetype, $allowed)) {
            return "image_format";
        }
        
        // Validate type of the file
        if(!in_array($file_mime, $allowed)){
            return "image_format";
        }
        
        // Kvitton kan vara PDF och måste gå att läsa, så de har ingen egen gräns
        if (!$allow_pdf) {
            if ($_FILES["upload"]["size"] > static::MAXUPLOADSIZE) return "image_size";
            $imgInfo = getimagesize($_FILES["upload"]["tmp_name"]);
            if (empty($imgInfo)) return "image_format";
            if ($imgInfo[0] * $imgInfo[1] > static::MAXPIXELS) return "image_size";
        }
    }
    
    # Förminskar bilden om den är för stor, och vrider den rätt om kameran har sparat den på sidan.
    # Returnerar null om bilden kan sparas som den är.
    private static function shrinkImage($source) {
        $imgInfo = getimagesize($source);
        $width = $imgInfo[0];
        $height = $imgInfo[1];
        
        $orientation = 1;
        if ($imgInfo['mime'] == "image/jpeg" && function_exists('exif_read_data')) {
            $exif = @exif_read_data($source);
            if (!empty($exif['Orientation'])) $orientation = $exif['Orientation'];
        }
        
        $scale = min(1, static::MAXSIDE / max($width, $height));
        if ($scale == 1 && $orientation == 1 && filesize($source) <= static::MAXSIZE) return null;
        
        $original = imagecreatefromstring(file_get_contents($source));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));
        $image = imagecreatetruecolor($newWidth, $newHeight);
        // Jpg har ingen genomskinlighet, så den blir vit
        imagefill($image, 0, 0, imagecolorallocate($image, 255, 255, 255));
        imagecopyresampled($image, $original, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        
        if (in_array($orientation, array(2, 4, 5, 7))) imageflip($image, $orientation == 4 ? IMG_FLIP_VERTICAL : IMG_FLIP_HORIZONTAL);
        $degrees = array(3 => 180, 5 => 90, 6 => -90, 7 => -90, 8 => 90);
        if (isset($degrees[$orientation])) $image = imagerotate($image, $degrees[$orientation], 0);
        
        return static::toJpeg($image);
    }
    
    private static function toJpeg($image) {
        $quality = 85;
        do {
            ob_start();
            imagejpeg($image, null, $quality);
            $file_data = ob_get_clean();
            $quality = $quality - 10;
        }
        while (strlen($file_data) > static::MAXSIZE && $quality > 15);
        return $file_data;
    }
    
    # Vrider bilden ett kvarts varv medurs och sparar den
    public function rotate() {
        $this->file_data = static::toJpeg(imagerotate(imagecreatefromstring($this->file_data), -90, 0));
        $this->file_mime = "image/jpeg";
        $this->update();
    }
    
    
    private static function compressImage($source) {
        $quality = 75;
        
        // Temporary path
        $uploadPath = dirname($source);
        
        // File info
        //$fileName = basename($_FILES["upload"]["tmp_name"]);
        $compressedImageName = $uploadPath . "/tmpImage.jpg";
        
        
        // Get image info
        $imgInfo = getimagesize($source);
        $mime = $imgInfo['mime'];
        
        // Create a new image from file and then compress it
        switch($mime){
            case "image/jpg":
            case "image/jpeg":
                $image = imagecreatefromjpeg($source);
                break;
            case 'image/png':
                $image = imagecreatefrompng($source);
                break;
            case 'image/gif':
                $image = imagecreatefromgif($source);
                break;
        }
        
        do {
            imagejpeg($image, $compressedImageName, $quality);
            clearstatcache();
            $quality = $quality - 10;
        }
        while (filesize($compressedImageName) > static::MAXSIZE && $quality > 15);

        // Return compressed image
        return $compressedImageName;
    }
    
        
    # Create a new image in db
    public static function saveImage($filename="", $allow_pdf = false) {        
        $error = static::maySave($allow_pdf);
        if (isset($error)) return null;
        
        $file_mime = mime_content_type($_FILES["upload"]["tmp_name"]);
        
        
        //$file_data = file_get_contents($_FILES["upload"]["tmp_name"]);
        $filesize = $_FILES["upload"]["size"];
        
        if (!$allow_pdf) {
            $file_data = static::shrinkImage($_FILES["upload"]["tmp_name"]);
            if (isset($file_data)) $file_mime = "image/jpeg";
            else $file_data = file_get_contents($_FILES["upload"]["tmp_name"]);
        }
        elseif ($filesize > static::MAXSIZE && static::isImage($file_mime)) {
            $compressedImage = static::compressImage($_FILES["upload"]["tmp_name"]);
            // Get image info
            $imgInfo = getimagesize($compressedImage);
            $file_mime = $imgInfo['mime'];
            
            $file_data = file_get_contents($compressedImage);
        }
        else {
            $file_data = file_get_contents($_FILES["upload"]["tmp_name"]);
        }
        
        
        if (empty($filename)) {
            $filename = $_FILES["upload"]["tmp_name"];
        } else {
            $filename = $filename.".".static::getExtension($file_mime);
        }
        
        
        $image = Image::newWithDefault();
        $image->file_data = $file_data;
        $image->file_mime = $file_mime;
        $image->file_name = $filename;
        $image->Photographer = $_POST['Photographer'];
        $image->create();

        return $image->Id;
    }
    
    
    
    public static function getAllPDFVerifications(LARP $larp) {
        $sql = "SELECT * FROM regsys_image WHERE file_mime='application/pdf' AND Id IN (".
            "SELECT ImageId FROM regsys_bookkeeping WHERE LarpId=?) ORDER BY Id";
        return static::getSeveralObjectsqQuery($sql, array($larp->Id));
    }

    public static function getAllPDFVerificationsCampaign(Campaign $campaign, int $year) {
        $sql = "SELECT * FROM regsys_image WHERE file_mime='application/pdf' AND Id IN (".
            "SELECT ImageId FROM regsys_bookkeeping WHERE CampaignId=? AND AccountingDate LIKE ?) ORDER BY Id";
        return static::getSeveralObjectsqQuery($sql, array($campaign->Id, $year."%"));
    }
    
    
    public static function getExtension($file_mime) {
        switch ($file_mime) {
            case "image/jpg":
            case "image/jpeg":
                return "jpg";
                break;
            case "image/gif":
                return "gif";
                break;
            case "image/png":
                return "png";
                break;
            case "application/pdf":
                return "pdf";
                break;
        }
        return "";
    }
    
    
    
    public static function isImage($file_mime) {
        switch ($file_mime) {
            case "image/jpg":
            case "image/jpeg":
            case "image/gif":
            case "image/png":
                return true;
                break;
            case "application/pdf":
                return false;
                break;
        }
        return false;
    }
    
    
    
    
}
