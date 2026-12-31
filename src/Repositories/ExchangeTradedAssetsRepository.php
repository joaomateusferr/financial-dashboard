<?php

namespace App\Repositories;

use App\Services\MariaDB;
use App\Services\Log;
use App\Helpers\AssetDataHelper;
use App\Helpers\DatabaseHelper;
use \Exception;

class ExchangeTradedAssetsRepository {

    public static function get(array $Assets) : ?array {

        $AssetsDetails = [];

        try{

            $KernelConnection = DatabaseHelper::getConnection('common_information');

            if(empty($KernelConnection))
                return null;

            $Sql = "SELECT ID, Ticker, AssetQualificationID, ExchangeID, MarketPrice, UpdateDate, AverageAnnualDividend, AssetTypeID, AssetSubtypeID, IsoCode FROM exchange_traded_assets WHERE Ticker IN (".implode(',', array_fill(0, count($Assets), '?')).")";
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($Assets);

            if($Result && $Stmt->rowCount() > 0){

                while($Row = $Stmt->fetch()){

                    foreach($Row as $Field => $Value){

                        if(is_null($Value))
                            unset($Row[$Field]);

                    }

                    $Ticker = $Row['Ticker'];

                    if(!empty($Row['AssetQualificationID']))
                        $Ticker .= $Row['AssetQualificationID'];

                    $AssetsDetails[$Ticker] = $Row;

                }

            }

        } catch (Exception $Exception){

            Log::add('ALERT','get-exchange-traded-assets', $Exception->getMessage());
            return null;

        }

        return $AssetsDetails;

    }

    public static function insert(array $Assets) : array {

        try{

            $KernelConnection = new MariaDB('kernel', 'common_information');

            $AssetsToUpdate = [];

            foreach($Assets as $Asset){

                $AssetQualificationStrng = empty($Asset['AssetQualificationID']) ? "AssetQualificationID IS NULL" : "AssetQualificationID = :AssetQualificationID";

                $Sql = "SELECT ID FROM exchange_traded_assets WHERE Ticker = :Ticker AND $AssetQualificationStrng";
                $Stmt = $KernelConnection->prepare($Sql);
                $Stmt->bindValue(':Ticker', $Asset['Ticker']);

                if(!empty($Asset['AssetQualificationID']))
                    $Stmt->bindValue(':AssetQualificationID', $Asset['AssetQualificationID']);

                $Result = $Stmt->execute();

                if($Result && $Stmt->rowCount() > 0){

                    $AssetsToUpdate[] = ['Ticker' => $Asset['Ticker'], 'AssetQualificationID' => $Asset['AssetQualificationID']];
                    continue;

                }

                $Sql = "INSERT INTO exchange_traded_assets (Ticker, AssetQualificationID, ExchangeID, UpdateDate, AssetTypeID, AssetSubtypeID, IsoCode) VALUES (:Ticker, :AssetQualificationID, :ExchangeID, :UpdateDate, :AssetTypeID, :AssetSubtypeID, :IsoCode)";
                $Stmt = $KernelConnection->prepare($Sql);
                $Result = $Stmt->execute($Asset);

                if($Result)
                    $AssetsToUpdate[] = ['Ticker' => $Asset['Ticker'], 'AssetQualificationID' => $Asset['AssetQualificationID']];

            }

            return $AssetsToUpdate;

        } catch (Exception $Exception){

            return[];
           //add logs here

        } finally {

            $KernelConnection->close();

        }

    }

    public static function update(array $AssetsToUpdate) : array {

        try{

            $KernelConnection = new MariaDB('kernel', 'common_information');

            $Assets = [];
            $ExchangeIDByAssetID = [];

            foreach($AssetsToUpdate as $Asset){

                $AssetDetails = [];

                $AssetQualificationStrng = empty($Asset['AssetQualificationID']) ? "AssetQualificationID IS NULL" : "AssetQualificationID = :AssetQualificationID";

                $Sql = "SELECT ID, ExchangeID FROM exchange_traded_assets WHERE Ticker = :Ticker AND $AssetQualificationStrng";
                $Stmt = $KernelConnection->prepare($Sql);
                $Stmt->bindValue(':Ticker', $Asset['Ticker']);

                if(!empty($Asset['AssetQualificationID']))
                    $Stmt->bindValue(':AssetQualificationID', $Asset['AssetQualificationID']);

                $Result = $Stmt->execute();

                $FullTicker = $Asset['Ticker'];

                if(!empty($Asset['AssetQualificationID']))
                    $FullTicker .= $Asset['AssetQualificationID'];

                if($Result && $Stmt->rowCount() > 0){

                    $AssetDetails = $Stmt->fetch();
                    $Assets[$AssetDetails['ID']] = ['FullTicker' => $FullTicker, 'ExchangeID' => $AssetDetails['ExchangeID']];
                    $ExchangeIDByAssetID[$AssetDetails['ID']] = $AssetDetails['ExchangeID'];

                }

            }

            $ExchangeIDs = array_unique($ExchangeIDByAssetID);
            $ExchangeIDs = array_values(array_filter($ExchangeIDs, fn($Value) => $Value !== null));

            $ExchangeYFinanceAliasByID = [];

            if(!empty($ExchangeIDs)){

                $Sql = "SELECT ID, YFinanceAlias FROM exchanges WHERE ID IN (".implode(',', array_fill(0, count($ExchangeIDs), '?')).") AND YFinanceAlias IS NOT NULL";
                $Stmt = $KernelConnection->prepare($Sql);
                $Result = $Stmt->execute($ExchangeIDs);

                if($Result && $Stmt->rowCount() > 0){

                    while($Row = $Stmt->fetch()){

                        $ExchangeYFinanceAliasByID[$Row['ID']] = $Row['YFinanceAlias'];

                    }

                }

            }

            $Tickers = [];

            foreach($Assets as $ID => $Asset){

                $Ticker = $Asset['FullTicker'];

                if(!empty($Asset['ExchangeID']) && !empty($ExchangeYFinanceAliasByID[$Asset['ExchangeID']]))
                    $Ticker .= '.'.$ExchangeYFinanceAliasByID[$Asset['ExchangeID']];

                $Tickers[] = $Ticker;

            }

            $AssetsData = AssetDataHelper::get($Tickers);

            $AssetsResult = ['Failure' => [], 'Success' => []];

            foreach($Assets as $ID => $Asset){


                if(isset($AssetsData[$Asset['FullTicker']])){

                    $Sql = 'UPDATE exchange_traded_assets SET MarketPrice = :MarketPrice, AverageAnnualDividend = :AverageAnnualDividend, UpdateDate = :UpdateDate WHERE ID = :ID';
                    $Stmt = $KernelConnection->prepare($Sql);
                    $Stmt->bindValue(':MarketPrice', $AssetsData[$Asset['FullTicker']]['MarketPrice']);
                    $Stmt->bindValue(':AverageAnnualDividend', $AssetsData[$Asset['FullTicker']]['AnnualPayment']);
                    $Stmt->bindValue(':UpdateDate', time());
                    $Stmt->bindValue(':ID', $ID);
                    $Result = $Stmt->execute();

                    if($Result)
                        $AssetsResult['Success'][] = $Asset['FullTicker'];
                    else
                        $AssetsResult['Failure'][] = $Asset['FullTicker'];

                } else {

                    $AssetsResult['Failure'][] = $Asset['FullTicker'];

                }

            }

            return $AssetsResult;

        } catch (Exception $Exception){

            return[];
           //add logs here

        } finally {

            $KernelConnection->close();

        }

    }

}