<?php

require dirname(__DIR__, 1).'/config.php';

use App\Services\MariaDB;

try{

    $KernelConnection = new MariaDB('kernel');

    $Queries = [
        "DROP DATABASE IF EXISTS kernel"
    ];

    foreach($Queries as $Sql){

        $Stmt = $KernelConnection->prepare($Sql);
        $Result = $Stmt->execute();

    }

    $CommonInformationConnection = new MariaDB('common-information');

    $Queries = [
        "DROP DATABASE IF EXISTS common_information"
    ];

    foreach($Queries as $Sql){

        $Stmt = $CommonInformationConnection->prepare($Sql);
        $Result = $Stmt->execute();

    }

    $CustomerConnection = new MariaDB('customers-server-1');

    $Sql = "SELECT SCHEMA_NAME AS Customers FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME LIKE 'c\_%'";
    $Stmt = $CustomerConnection->prepare($Sql);
    $Result = $Stmt->execute();

    $Customers = [];

    if($Result && $Stmt->rowCount() > 0){

        while($Row = $Stmt->fetch()){

            $Customers[] = $Row['Customers'];

        }

    }

    foreach($Customers as $Customer){

        $Sql = "DROP DATABASE $Customer";
        $Stmt = $CustomerConnection->prepare($Sql);
        $Result = $Stmt->execute();

    }

    $KernelConnection->close();
    $CommonInformationConnection->close();
    $CustomerConnection->close();

} catch (Exception $Exception) {

    echo $Exception->getMessage()."\n";

}