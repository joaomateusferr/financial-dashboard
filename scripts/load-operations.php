<?php

require_once dirname(__DIR__).'/config.php';

use App\Repositories\ExchangeTradedAssetsRepository;
use App\Helpers\DatabaseHelper;
use App\Repositories\FinancialInstitutionsRepository;
use App\Repositories\UserRepository;
use App\Repositories\ExchangeTradedAssetsOperationsRepository;

$TemplatePath = isset($argv[1]) ? $argv[1] : exit;
$UserID = isset($argv[2]) ? (int) $argv[2] : exit;

try {

    $ExpectedHeader = ['Ticker', 'Date', 'FinancialInstitution', 'Quantity', 'Price', 'OtherCosts'];

    if (!file_exists($TemplatePath))
        exit;

    if(pathinfo($TemplatePath, PATHINFO_EXTENSION) != 'csv')
        exit;


    $File = new SplFileObject($TemplatePath, 'r');
    $File->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::DROP_NEW_LINE);
    $File->setCsvControl(separator: ',', enclosure: '"', escape: '');

    $Header = [];
    $Lines = [];
    $FinancialInstitutions = [];
    $FullTickers = [];

    foreach ($File as $Index => $Row) {

        if(empty($Row))
            break;

        if($Index == 0){

            $Header = $Row;

            foreach($Header as $Key => $Value){

                $Value = str_replace(' ', '', $Value);

                if($ExpectedHeader[$Key] !== $Value)
                    throw new Exception("Invalid header!");

                $Header[$Key] = $Value;

            }

            continue;

        }

        $Line = array_combine($Header, $Row);

        foreach($Line as $Key => $Value){

            if(empty($Value))
                throw new Exception("Empty $Key on line $Index!");

            if(($Key == 'Ticker' || $Key == 'FinancialInstitution') && !is_string($Value))
                throw new Exception("$Key is not a string on line $Index!");

            if($Key == 'Quantity' || $Key == 'Price'){

                if(!is_numeric($Value))
                    throw new Exception("$Key is not numeric on line $Index!");
                else
                    $Line[$Key] = (float) $Value;

            }

            if($Key == 'Date'){

                $DateObject = DateTimeImmutable::createFromFormat('Y-m-d', $Value);
                $Errors = DateTimeImmutable::getLastErrors();

                if(!$DateObject !== false && $Errors === false && $DateObject->format('Y-m-d') === $Value)
                    throw new Exception("$Key not formatted correctly (Y-m-d') on line $Index!");

            }

        }

        if(!isset($FinancialInstitutions[$Line['FinancialInstitution']]))
            $FinancialInstitutions[$Line['FinancialInstitution']] = 1;

        if(!isset($FullTickers[$Line['Ticker']]))
            $FullTickers[$Line['Ticker']] = 1;

        $Lines[] = $Line;

    }

    if(empty($Lines))
        throw new Exception("There are no operation lines to add!");

    if(empty($FinancialInstitutions))
        throw new Exception("There are no financial institutions to add!");

    if(empty($FullTickers))
        throw new Exception("There are no tickers to add!");

    $FinancialInstitutions = array_keys($FinancialInstitutions);
    $FullTickers = array_keys($FullTickers);

    $Tickers = [];

    foreach($FullTickers as $FullTicker){

        preg_match('/^([A-Z0-9]+?)(\d+)?$/', $FullTicker, $Matches);
        $Ticker = $Matches[1] ?? null;

        if(empty($Ticker))
            continue;

        $Qualifier = $Matches[2] ?? null;
        $Tickers[] = $Ticker;

    }

    DatabaseHelper::connect('kernel', 'common_information');
    $AssetDetails = ExchangeTradedAssetsRepository::get($Tickers);
    $FinancialInstitutionDetails = FinancialInstitutionsRepository::getByName($FinancialInstitutions, ['ID', 'Name']);
    DatabaseHelper::disconnect('common_information');

    $FinancialInstitutionIDByName = [];

    foreach($FinancialInstitutionDetails as $Details){

        $FinancialInstitutionIDByName[$Details['Name']] = $Details['ID'];

    }

    unset($FinancialInstitutionDetails);

    $LinesToAdd = [];

    foreach($Lines as $Index => $Line){

        $LinesToAdd[] = [
            'ExchangeTradedAssetID' => $AssetDetails[$Line['Ticker']]['ID'],
            'Date' => $Line['Date'],
            'FinancialInstitutionID' => $FinancialInstitutionIDByName[$Line['FinancialInstitution']],
            'Quantity' => $Line['Quantity'],
            'Price' => $Line['Price'],
            'OtherCosts' => $Line['OtherCosts']
        ];

        unset($Lines[$Index]);

    }

    unset($Lines);

    DatabaseHelper::connect('kernel', 'kernel');
    $UserDetails = UserRepository::retrieveUserDetailsByID($UserID, ['ID', 'CustomerServerID']);
    DatabaseHelper::disconnect('kernel');

    $CustomerServer = 'customers-server-'.$UserDetails['CustomerServerID'];
    $CustomerDatabase = 'c_'.$UserDetails['ID'];

    DatabaseHelper::connect($CustomerServer, $CustomerDatabase);
    ExchangeTradedAssetsOperationsRepository::setDatabase($CustomerDatabase);

    foreach($LinesToAdd as $Index => $Line){

        $Result = ExchangeTradedAssetsOperationsRepository::insert($Line);

        if(empty($Result))
            throw new Exception("It was not possible to add the operation on line $Index!");

    }

    DatabaseHelper::disconnect($CustomerDatabase);


} catch (Exception $Exception) {

    echo $Exception->getMessage()."\n";

}