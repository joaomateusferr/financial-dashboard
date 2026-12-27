<?php

require_once dirname(__DIR__).'/config.php';

use App\Helpers\APIRequestHelper;
use App\Constants\UsersConstants;

$TemplatePath = isset($argv[1]) ? $argv[1] : exit;

if (!file_exists($TemplatePath))
    exit;

if(pathinfo($TemplatePath, PATHINFO_EXTENSION) != 'json')
    exit;

$FinancialInstitutions = file_get_contents($TemplatePath);

if(!json_validate($FinancialInstitutions))
    exit;

$FinancialInstitutions = json_decode($FinancialInstitutions, true);

$FinancialInstitutionsNames = [];

foreach($FinancialInstitutions as $Institution){

    $FinancialInstitutionsNames[] = $Institution['Name'];

}

unset($FinancialInstitutions);

$ApiLimits = getApiLimits();

if(empty($ApiLimits))
    exit("Api limits issue!\n");

$Chunks = array_chunk($FinancialInstitutionsNames, $ApiLimits["common-information-financial-institutions-get"]);
unset($FinancialInstitutionsNames);

$FinancialInstitutionsToAdd = [];

foreach($Chunks as $Index => $Names){

    $Result = APIRequestHelper::sendRequest('script', 'GET', '/common-information/financial-institutions', ['Filter' => $Names], ["Content-type: application/json"]);

    if(!empty($Result['error']))
        exit("Api financial institutions get issue!\n");

    $FinancialInstitutions = $Result['result'];

    foreach($FinancialInstitutions as $Key => $FinancialInstitution){

        $FinancialInstitutions[$FinancialInstitution['Name']] = $FinancialInstitution['ID'];
        unset($FinancialInstitutions[$Key]);

    }

    foreach($Names as $Name){

        if(!isset($FinancialInstitutions[$Name]))
            $FinancialInstitutionsToAdd[] = $Name;

    }

}

if(empty($FinancialInstitutionsToAdd))
    exit("There is no financial institutions to add!\n");

$DefaultRootData = UsersConstants::getDefaultRootData();
$Cookie = login($DefaultRootData['Email'], $DefaultRootData['Password']);

if(empty($Cookie))
    exit("Login issue!\n");

echo "Logged in successfully!\n";


foreach($FinancialInstitutionsToAdd as $FinancialInstitution){

    $Result = APIRequestHelper::sendRequest('script', 'POST', '/common-information/financial-institutions', ['Name' => $FinancialInstitution], ["Content-type: application/json", "Cookie: $Cookie"]);

    if(!empty($Result['error']))
        echo "$FinancialInstitution - Failure\n";
    else
        echo "$FinancialInstitution - Success\n";

}

$Result = logout($Cookie);

if(empty($Result))
    exit("Logout issue!\n");

echo "Logout successfully!\n";

function getApiLimits() : ?array {

    $ApiLimits = APIRequestHelper::sendRequest('script', 'GET', '/limits');

    if(empty($ApiLimits))
        return null;

    $ApiLimits = $ApiLimits['result'];

    return $ApiLimits;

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