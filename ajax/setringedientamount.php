<?php
include_once 'header_participant.php';

// get the parameters from URL

$supplierIngredientId = $_REQUEST["supplierIngredientId"];
$value = $_REQUEST["value"];



if (empty($supplierIngredientId)|| !isset($value)) {
    return;
}

$supplierIngredient = Alchemy_Supplier_Ingredient::loadById($supplierIngredientId);
if (empty($supplierIngredient)) return;

// Bara lövjeristens egen spelare och lajvets arrangörer får ändra
$role = Alchemy_Supplier::loadById($supplierIngredient->SupplierId)?->getRole();
$larp = LARP::loadById($supplierIngredient->LARPId);
$isOwner = !empty($role) && $role->PersonId == $current_person->Id;
if (!$isOwner && (empty($larp) || !AccessControl::hasAccessLarp($current_person, $larp))) return;

$supplierIngredient->Amount = $value;
$supplierIngredient->update();
echo $supplierIngredient->Amount;
