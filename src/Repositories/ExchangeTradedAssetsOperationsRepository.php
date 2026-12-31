<?php

namespace App\Repositories;

use \Exception;
use App\Services\Log;
use App\Helpers\DatabaseHelper;

class ExchangeTradedAssetsOperationsRepository {

    private static string $Database;

    public static function setDatabase(string $Database) : void {
        self::$Database = $Database;
    }

    public static function insert(array $Line) : ?bool {

        try{

            if(empty(self::$Database))
                return null;

            $Connection = DatabaseHelper::getConnection(self::$Database);

            if(empty($Connection))
                return null;

            $Sql = 'INSERT INTO exchange_traded_assets_operations (ExchangeTradedAssetID, Date, FinancialInstitutionID, Quantity, Price, OtherCosts) VALUES (:ExchangeTradedAssetID, :Date, :FinancialInstitutionID, :Quantity, :Price, :OtherCosts)';
            $Stmt = $Connection->prepare($Sql);
            return $Stmt->execute($Line);

        }catch (Exception $Exception){

            Log::add('ALERT','insert-exchange-traded-assets-operations-repository', $Exception->getMessage());
            return null;

        }

    }

}