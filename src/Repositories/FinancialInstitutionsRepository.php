<?php

namespace App\Repositories;

use \Exception;
use App\Services\Log;
use App\Helpers\DatabaseHelper;

class FinancialInstitutionsRepository {

    public static function create(string $Name) : ?bool {

        try{

            $KernelConnection = DatabaseHelper::getConnection('common_information');

            if(empty($KernelConnection))
                return null;

            $Sql = 'INSERT INTO financial_institutions (Name) VALUES (:Name)';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':Name', $Name);
            return $Stmt->execute();

        }catch (Exception $Exception){

            Log::add('ALERT','create-financial-institution', $Exception->getMessage());
            return null;

        }

    }

    public static function getByName(array $Names, array $Fields = []) : ?array {

        try{

            $KernelConnection = DatabaseHelper::getConnection('common_information');

            if(empty($KernelConnection))
                return null;


            $FieldsString = empty($Fields) ? '*' : implode(', ', $Fields);

            $Sql = "SELECT $FieldsString FROM financial_institutions WHERE Name IN (".implode(',', array_fill(0, count($Names), '?')).")";
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($Names);

            $FinancialInstitutions = [];

            if($Result && $Stmt->rowCount() > 0){

                while($Row = $Stmt->fetch()){

                    $FinancialInstitutions[] = $Row;

                }

            }

            return $FinancialInstitutions;

        }catch (Exception $Exception){

            Log::add('ALERT','create-financial-institution', $Exception->getMessage());
            return null;

        }

    }

    public static function searchByName(string $SearchTerm, array $Fields = []) : ?array {

        try{

            $KernelConnection = DatabaseHelper::getConnection('common_information');

            if(empty($KernelConnection))
                return null;


            $FieldsString = empty($Fields) ? '*' : implode(', ', $Fields);

            $Sql = "SELECT $FieldsString FROM financial_institutions WHERE MATCH(Name) AGAINST(:SearchTerm)";
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':SearchTerm', $SearchTerm);
            $Result = $Stmt->execute();

            $FinancialInstitutions = [];

            if($Result && $Stmt->rowCount() > 0){

                while($Row = $Stmt->fetch()){

                    $FinancialInstitutions[] = $Row;

                }

            }

            return $FinancialInstitutions;

        }catch (Exception $Exception){

            Log::add('ALERT','search-by-name-financial-institution', $Exception->getMessage());
            return null;

        }

    }

}