<?php

namespace App\Repositories;

use \Exception;
use App\Services\Log;
use App\Helpers\DatabaseHelper;

class FinancialInstitutionsRepository {

    public static function create(string $Name, string $Alias) : ?bool {

        try{

            $KernelConnection = DatabaseHelper::getConnection('common_information');

            if(empty($KernelConnection))
                return null;

            $Sql = 'INSERT INTO financial_institutions (Name, Alias) VALUES (:Name, :Alias)';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':Name', $Name);
            $Stmt->bindValue(':Alias', $Alias);
            return $Stmt->execute();

        }catch (Exception $Exception){

            Log::add('ALERT','create-financial-institution', $Exception->getMessage());
            return null;

        }

    }

}