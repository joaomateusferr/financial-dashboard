<?php

require_once dirname(__DIR__).'/config.php';

use App\Helpers\APIRequestHelper;

$User = isset($argv[1]) ? $argv[1] : exit;
$Password = isset($argv[2]) ? $argv[2] : exit;
$TemplatePath = isset($argv[3]) ? $argv[3] : exit;

if (!file_exists($TemplatePath))
    exit;

if(pathinfo($TemplatePath, PATHINFO_EXTENSION) != 'json')
    exit;

$Assets = file_get_contents($TemplatePath);

if(!json_validate($Assets))
    exit;

$Assets = json_decode($Assets, true);

$AssetTypes = [];
$AssetQualifications = [];
$Exchanges = [];

foreach($Assets as $Asset){

    if(isset($Asset['Qualification']) && !isset($AssetQualifications[$Asset['Qualification']]))
        $AssetQualifications[$Asset['Qualification']] = 1;

    if(!isset($AssetTypes[$Asset['Type']]))
        $AssetTypes[$Asset['Type']] = 1;

    if(isset($Asset['Subtype']) && !isset($AssetTypes[$Asset['Subtype']]))
        $AssetTypes[$Asset['Subtype']] = 1;

    if(isset($Asset['Exchange']) && !isset($Exchanges[$Asset['Exchange']]))
        $Exchanges[$Asset['Exchange']] = 1;

}

$AssetTypes = array_keys($AssetTypes);
$AssetQualifications = array_keys($AssetQualifications);
$Exchanges = array_keys($Exchanges);

$ApiLimits = getApiLimits();

if(empty($ApiLimits))
    exit("Api limits issue!\n");

$AssetQualificationsDetails = getAssetQualificationsDetails($AssetQualifications);

if(empty($AssetQualificationsDetails))
    exit("Asset qualifications details issue!\n");

if(empty($AssetQualificationsDetails))
    exit("Asset qualifications details is empty!\n");

$AssetTypesDetails = getAssetTypesDetails($AssetTypes);

if(empty($AssetTypesDetails))
    exit("Asset types details issue!\n");

if(empty($AssetTypesDetails))
    exit("Asset types details is empty!\n");

$ExchangesDetails = getExchangesDetails($Exchanges);

if(empty($ExchangesDetails))
    exit("Exchanges details issue!\n");

if(empty($ExchangesDetails))
    exit("Exchanges details is empty!\n");

$AssetsToAdd = [];

foreach($Assets as $Asset){

    if(isset($Asset['Qualification']) && !isset($AssetQualificationsDetails[$Asset['Qualification']]))  //ignore invalids
        continue;

    $AssetToAdd = [];

    $AssetToAdd['Ticker'] = $Asset['Ticker'];

    if(isset($Asset['Qualification']))
        $AssetToAdd['AssetQualificationID'] = $Asset['Qualification'];

    if(isset($Asset['Exchange']) && isset($ExchangesDetails[$Asset['Exchange']]))
        $AssetToAdd['ExchangeID'] = $ExchangesDetails[$Asset['Exchange']]['ID'];

    if(isset($AssetTypesDetails[$Asset['Type']]))
        $AssetToAdd['AssetTypeID'] = $AssetTypesDetails[$Asset['Type']]['ID'];

    if(isset($Asset['Subtype']) && isset($AssetTypesDetails[$Asset['Subtype']]))
        $AssetToAdd['AssetSubtypeID'] = $AssetTypesDetails[$Asset['Subtype']]['ID'];

    $AssetToAdd['IsoCode'] = $Asset['IsoCode'];

    $AssetsToAdd[] = $AssetToAdd;

}

unset($Assets);
unset($AssetTypesDetails);
unset($AssetQualificationsDetails);
unset($ExchangesDetails);

$Cookie = login($User, $Password);

if(empty($Cookie))
    exit("Login issue!\n");

echo "Logged in successfully!\n";

$Chunks = array_chunk($AssetsToAdd, $ApiLimits['common-information-exchange-traded-assets-post']);

$Response = ['Failure' => [], 'Success' => []];

echo "Loading assets...\n";

foreach($Chunks as $Chunk){

    $Result = APIRequestHelper::sendRequest('script', 'POST', '/common-information/exchange-traded-assets', $Chunk, ["Content-type: application/json", "Cookie: $Cookie"]);

    if(empty($Result))
        continue;

    $Result = $Result['result'];

    if(empty($Result))
        continue;

    $Response['Failure'] = array_merge($Response['Failure'], $Result['Failure']);
    $Response['Success'] = array_merge($Response['Success'], $Result['Success']);

}

$Result = logout($Cookie);

if(empty($Result))
    exit("Logout issue!\n");

echo "Logout successfully!\n";

if(!empty($Response['Success'])){

    echo "Success:\n";

    foreach($Response['Success'] as $Success){

        echo "$Success\n";

    }

}

if(!empty($Response['Failure'])){

    echo "Failure:\n";

    foreach($Response['Failure'] as $Failure){

        echo "$Failure\n";

    }

}

function getApiLimits() : ?array {

    $ApiLimits = APIRequestHelper::sendRequest('script', 'GET', '/limits');

    if(empty($ApiLimits))
        return null;

    $ApiLimits = $ApiLimits['result'];

    return $ApiLimits;

}

function getAssetQualificationsDetails(array $AssetQualifications) : ?array {

    $AssetQualificationsDetails = APIRequestHelper::sendRequest('script', 'GET', '/common-information/asset-qualification', $AssetQualifications, ["Content-type: application/json"]);

    if(empty($AssetQualificationsDetails))
        return null;

    $AssetQualificationsDetails = $AssetQualificationsDetails['result'];

    return $AssetQualificationsDetails;

}

function getAssetTypesDetails(array $AssetTypes) : ?array {

    $AssetTypesDetails = APIRequestHelper::sendRequest('script', 'GET', '/common-information/asset-type', $AssetTypes, ["Content-type: application/json"]);

    if(empty($AssetTypesDetails))
        return null;

    $AssetTypesDetails = $AssetTypesDetails['result'];

    return $AssetTypesDetails;

}

function getExchangesDetails(array $Exchanges) : ?array {

    $ExchangesDetails = APIRequestHelper::sendRequest('script', 'GET', '/common-information/exchange', $Exchanges, ["Content-type: application/json"]);

    if(empty($ExchangesDetails))
        return null;

    $ExchangesDetails = $ExchangesDetails['result'];

    return $ExchangesDetails;

}

function login(string $User, string $Password) : ?string {

    $Result = APIRequestHelper::sendRequest('script', 'POST', '/session', ['Email' => $User, 'Password' => $Password], ["Content-type: application/json"]);

    if(!empty($Result['Headers']['Set-Cookie'])){

        $Cookie = explode(';', $Result['Headers']['Set-Cookie'], 2)[0];

    }

    return $Cookie ?? null;

}

function logout(string $Cookie) : bool {

    $Result = APIRequestHelper::sendRequest('script', 'DELETE', '/session', [], ["Cookie: $Cookie"]);

    if(!empty($Result))
        return true;

    return false;

}
