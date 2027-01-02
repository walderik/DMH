<?php

# Bildspelet på ett hus sida: en stor bild, miniatyrer och en bläddringsbar förstoring.
# Används av view_house.php i participant, houses, admin och checkin.
# $manageLink skickas bara med när personen får ändra bilderna.
function showHouseGallery(House $house, ?string $manageLink = null) {
    $images = $house->getImages();
    
    echo "<div class='house-gallery'>\n";
    if (!empty($images)) {
        $photographer = photographerText($images[0]);
        $src = "../includes/display_image.php?id=".$images[0]->Id;
        echo "<button type='button' class='house-gallery-main' title='Visa bilden större'><img src='$src' alt='Bild på ".htmlspecialchars($house->Name, ENT_QUOTES)."'></button>\n";
        echo "<div class='house-gallery-photographer'>$photographer</div>\n";
        
        echo "<div class='house-gallery-thumbs'".(count($images) == 1 ? " hidden" : "").">\n";
        foreach ($images as $i => $image) {
            $number = $i + 1;
            $current = $i == 0 ? "true" : "false";
            echo "<button type='button' aria-label='Visa bild $number' aria-current='$current' data-photographer='".photographerText($image)."'>".
                "<img src='../includes/display_image.php?id=$image->Id' alt='' loading='lazy'></button>\n";
        }
        echo "</div>\n";
        
        echo "<dialog class='house-gallery-dialog' aria-label='Bild i större format'>\n".
            "<img src='$src' alt=''>\n".
            "<div class='house-gallery-buttons'>".
            "<button type='button' class='house-button' data-step='-1'>Föregående</button>".
            "<span></span>".
            "<button type='button' class='house-button' data-step='1'>Nästa</button>".
            "<button type='button' class='house-button' data-close>Stäng</button>".
            "</div>\n</dialog>\n";
        echo "<script src='../javascript/house_gallery.js'></script>\n";
    }
    if (isset($manageLink)) {
        if (empty($images)) echo "<p>Det finns inga bilder än.</p>\n";
        echo "<a class='house-button' href='$manageLink'><i class='fa-solid fa-images'></i> Hantera bilder</a>\n";
    }
    echo "</div>\n";
}

function photographerText(Image $image) {
    if (empty($image->Photographer)) return "";
    return "Fotograf ".htmlspecialchars($image->Photographer, ENT_QUOTES);
}
