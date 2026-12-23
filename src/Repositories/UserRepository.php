<?php

namespace App\Repositories;

use \Exception;
use App\Services\Log;
use App\Services\Random;
use App\Services\Password;
use App\Repositories\SessionRepository;
use App\Constants\ServersConstants;
use App\Constants\UsersConstants;
use App\Helpers\DatabaseHelper;

class UserRepository {

    public static function create(string $Email, string $Password) : ?bool {

        $User = [
            'Email' => $Email,
            'PasswordHash' => Password::generatePasswordHash($Password),
            'Type' => UsersConstants::getDefaultType(),
            'ActivationToken' => Random::generateToken(),
            'CreatedAt' => time(),
            'CustomerServerID' => ServersConstants::getCurrentCustomerServerID(),
        ];

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return false;

            $Sql = 'INSERT INTO users (Email, PasswordHash, Type, ActivationToken, CreatedAt, CustomerServerID) VALUES (:Email, :PasswordHash, :Type, :ActivationToken, :CreatedAt, :CustomerServerID)';
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($User);
            return true;

        }catch (Exception $Exception){

            Log::add('ALERT','create-user', $Exception->getMessage());
            return false;

        }

    }

    public static function retrieveUserDetailsByEmail(string $Email, array $Fields = []) : ?array {

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $FieldsString = '*';

            if(!empty($Fields))
                $FieldsString = implode(', ', $Fields);

            $UserDetails = [];

            $Filter = ['Email' => $Email];

            $Sql = "SELECT $FieldsString FROM users WHERE Email = :Email";  
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($Filter);

            if($Result && $Stmt->rowCount() > 0)
                $UserDetails = $Stmt->fetch();

        } catch (Exception $Exception){

           Log::add('ALERT','create-user', $Exception->getMessage());
           return null;

        }

        return $UserDetails;

    }

    public static function changeUserType(int $ID, string $Type) : ?bool {

        if(!in_array($Type, UsersConstants::getSupportedTypes()))
            return false;

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return false;

            $Sql = 'UPDATE users SET Type = :Type, UpdatedAt = :UpdatedAt WHERE ID = :ID';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':Type', $Type);
            $Stmt->bindValue(':UpdatedAt', time());
            $Stmt->bindValue(':ID', $ID);
            $Result = $Stmt->execute();

            if($Result)
                return true;

        }catch (Exception $Exception){

            Log::add('ALERT','change-user-type', $Exception->getMessage());
            return null;

        }

        return false;

    }

    public static function changeUserName(int $ID, string $NewName) : ?bool {

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return false;

            $Sql = 'UPDATE users SET Name = :Name, UpdatedAt = :UpdatedAt WHERE ID = :ID';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':Name', $NewName);
            $Stmt->bindValue(':UpdatedAt', time());
            $Stmt->bindValue(':ID', $ID);
            $Result = $Stmt->execute();

            if($Result)
                return true;

        }catch (Exception $Exception){

            Log::add('ALERT','change-user-name', $Exception->getMessage());
            return null;

        }

        return false;

    }

    public static function changeUserIdentifier(int $ID, string $NewIdentifier) : ?bool {

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $Sql = 'UPDATE users SET Identifier = :Identifier, UpdatedAt = :UpdatedAt WHERE ID = :ID';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':Identifier', $NewIdentifier);
            $Stmt->bindValue(':UpdatedAt', time());
            $Stmt->bindValue(':ID', $ID);
            $Result = $Stmt->execute();

            if($Result)
                return true;

        }catch (Exception $Exception){

            Log::add('ALERT','change-user-name', $Exception->getMessage());
            return null;

        }

        return false;

    }

    public static function retrieveUserDetailsBySID(string $SID) : bool | array  {

        $Session = SessionRepository::get($SID, ['UserID']);
        $UserDetails = self::retrieveUserDetailsByID((int) $Session['UserID'], ['ID', 'Name', 'Identifier', 'Email', 'Type', 'CustomerServerID']);
        return $UserDetails;

    }

    public static function retrieveUserDetailsByID(int $ID, array $Fields = []) : ?array  {

        $FieldsString = '*';

        if(!empty($Fields))
            $FieldsString = implode(', ', $Fields);

        $UserDetails = [];

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $Sql = "SELECT $FieldsString FROM users WHERE ID = :ID";
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':ID', $ID);
            $Result = $Stmt->execute();

            if($Result && $Stmt->rowCount() > 0)
                $UserDetails = $Stmt->fetch();

        } catch (Exception $Exception){

           Log::add('ALERT','retrieve-user-details-by-id', $Exception->getMessage());
           return null;

        }

        return $UserDetails;

    }

    public static function updatePassword(string $ID, string $NewPassword) : ?bool  {

        $PasswordHash = Password::generatePasswordHash($NewPassword);

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $Time = time();

            $Sql = 'UPDATE users SET PasswordHash = :PasswordHash, UpdatedAt = :UpdatedAt WHERE ID = :ID';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':PasswordHash', $PasswordHash);
            $Stmt->bindValue(':UpdatedAt', $Time);
            $Stmt->bindValue(':ID', $ID);
            $Result = $Stmt->execute();

            if($Result)
                return true;

        }catch (Exception $Exception){

            Log::add('ALERT','update-user-password-hash', $Exception->getMessage());
            return null;

        }

        return false;

    }

    public static function activate(int $ID) : ?bool {

        try{

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return false;

            $Sql = 'UPDATE users SET ActivationToken = :ActivationToken, UpdatedAt = :UpdatedAt WHERE ID = :ID';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':ActivationToken', null);
            $Stmt->bindValue(':UpdatedAt', time());
            $Stmt->bindValue(':ID', $ID);
            $Result = $Stmt->execute();

            if($Result)
                return true;

        }catch (Exception $Exception){

            Log::add('ALERT','activate-user', $Exception->getMessage());
            return null;

        }

        return false;

    }

}