<?php

require dirname(__DIR__, 1).'/config.php';

use App\Services\MariaDB;

try{

    $Connection = new MariaDB('customers-server-1');

    $Queries = [
        "CREATE DATABASE c_1",
        "USE c_1",
        "CREATE TABLE exchange_traded_assets_operations (
            ID SERIAL PRIMARY KEY,
            ExchangeTradedAssetID BIGINT UNSIGNED NOT NULL,
            Date DATE NOT NULL,
            FinancialInstitutionID BIGINT UNSIGNED NOT NULL,
            Quantity DECIMAL(20,8) NOT NULL DEFAULT 0,
            Price DECIMAL(20,8) NOT NULL DEFAULT 0,
            OtherCosts DECIMAL(20,8) NOT NULL DEFAULT 0
        )",
        "CREATE INDEX IDX_ExchangeTradedAssetID ON exchange_traded_assets_operations (ExchangeTradedAssetID)",
    ];

    foreach($Queries as $Sql){

        $Stmt = $Connection->prepare($Sql);
        $Result = $Stmt->execute();

    }

} catch (Exception $Exception) {

    echo $Exception->getMessage()."\n";

} finally {

    $Connection->close();

}