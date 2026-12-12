<?php

namespace App\Repositories;

use \Exception;
use App\Services\Log;
use App\Helpers\ResetPasswordRequestHelper;
use App\Helpers\DatabaseHelper;

class ResetPasswordRequestRepository {

    public static function create(int $UserID) : ?string {

        $Time = time();
        $ExpiresAt = $Time + ResetPasswordRequestHelper::getStandardDuration();
        $Token = ResetPasswordRequestHelper::generateToken();

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $Sql = 'INSERT INTO reset_password_requests (Token, UserID, CreatedAt, ExpiresAt) VALUES (:Token, :UserID, :CreatedAt, :ExpiresAt)';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':Token', $Token);
            $Stmt->bindValue(':UserID', $UserID);
            $Stmt->bindValue(':CreatedAt', time());
            $Stmt->bindValue(':ExpiresAt', $ExpiresAt);
            $Stmt->execute();

            return $Token;

        }catch (Exception $Exception){

            Log::add('ALERT','create-reset-password-request', $Exception->getMessage());
            return null;

        }

    }

    public static function get(string $Token, bool $ValidOnly = true) : ?array {

        try {

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $Sql = 'SELECT UserID, ExpiresAt, UsedAt FROM reset_password_requests WHERE Token = :Token';

            if($ValidOnly)
                $Sql .= ' AND ExpiresAt > :Time AND UsedAt IS NULL';

            $Stmt = $KernelConnection->prepare($Sql);

            $Stmt->bindValue(':Token', $Token);

            if($ValidOnly)
                $Stmt->bindValue(':Time', time());

            $Result = $Stmt->execute();


            if($Result && $Stmt->rowCount() > 0)
                return $Stmt->fetch();


        } catch (Exception $Exception) {

            Log::add('ALERT','get-reset-password-request', $Exception->getMessage());
            return null;

        }

        return null;

    }

    public static function setAsUsed(string $Token) : ?bool {

        try {

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $Sql = 'UPDATE reset_password_requests SET UsedAt = :UsedAt WHERE Token = :Token';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':UsedAt', time());
            $Stmt->bindValue(':Token', $Token);
            $Result = $Stmt->execute();


            if($Result)
                return true;


        } catch (Exception $Exception) {

            Log::add('ALERT','set-as-used-reset-password-request', $Exception->getMessage());
            return null;

        }

        return null;

    }

    public static function getAllFromAUser(string $UserID, bool $ValidOnly = true) : ?array {

        try {

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $Sql = 'SELECT ID, Token FROM reset_password_requests WHERE UserID = :UserID';

            if($ValidOnly)
                $Sql .= ' AND ExpiresAt > :Time AND UsedAt IS NULL';

            $Stmt = $KernelConnection->prepare($Sql);

            $Stmt->bindValue(':UserID', $UserID);

            if($ValidOnly)
                $Stmt->bindValue(':Time', time());

            $Result = $Stmt->execute();

            $Lines = [];

            if($Result && $Stmt->rowCount() > 0){

                while($Row = $Stmt->fetch()){

                    $Lines[] = $Row;

                }

            }

            return $Lines;


        } catch (Exception $Exception) {

            Log::add('ALERT','get-reset-password-requests-from-user', $Exception->getMessage());
            return null;

        }

    }

}