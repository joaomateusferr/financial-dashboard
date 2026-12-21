<?php

namespace App\Repositories;

use \Exception;
use App\Services\MariaDB;
use App\Services\Log;
use App\Helpers\SessionHelper;
use App\Helpers\DatabaseHelper;

class SessionRepository {

    public static function getNewestActiveSessionTokenFromUser(int $UserID) : ?string {

        try{

            $KernelConnection = new MariaDB('kernel', 'kernel');
            $Filter = ['UserID' => $UserID, 'Time' => time()];

            $Sql = 'SELECT Token FROM sessions WHERE UserID = :UserID AND ExpiresAt > :Time ORDER BY ExpiresAt DESC LIMIT 1';
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($Filter);

            $SessionID = null;

            if($Result && $Stmt->rowCount() > 0)
                $SessionID = ($Stmt->fetch())['Token'];

            return $SessionID;

        } catch (Exception $Exception){

            //add logs here
            return null;

        } finally {

            $KernelConnection->close();

        }

    }

    public static function isAdmin (string $Token) : ?bool {

        try{

            $KernelConnection = new MariaDB('kernel', 'kernel');

            $SessionDetails = [];

            $Filter = ['Token' => $Token];
            $Sql = 'SELECT UserID FROM sessions WHERE Token = :Token';
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($Filter);

            if($Result && $Stmt->rowCount() > 0)
                $SessionDetails = $Stmt->fetch();

            if(empty($SessionDetails))
                return null;

            $Sql = 'SELECT Type FROM users WHERE ID = :UserID';
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($SessionDetails);

            if($Result && $Stmt->rowCount() > 0)
                $UserDetails = $Stmt->fetch();

            return $UserDetails['Type'] === 'ADMIN';

        } catch (Exception $Exception){

            //add logs here
            return null;

        } finally {

            $KernelConnection->close();

        }

    }

    public static function get(string $Token, array $Fields = []) : array {

        try{

            $KernelConnection = new MariaDB('kernel', 'kernel');
            $Filter = ['Token' => $Token];

            $FieldsString = '*';

            if(!empty($Fields))
                $FieldsString = implode(', ', $Fields);

            $SessionDetails = [];

            $Sql = 'SELECT '.$FieldsString.' FROM sessions WHERE Token = :Token';
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($Filter);

            if($Result && $Stmt->rowCount() > 0)
                $SessionDetails = $Stmt->fetch();

            return $SessionDetails;

        } catch (Exception $Exception){

            //add logs here
            return [];

        } finally {

            $KernelConnection->close();

        }

    }

    public static function set(int $UserID, string $UserAgent, bool $Remember) : array {

        try{

            $Result = [];

            $SessionDuration = $Remember ? SessionHelper::getRememberDuration() : SessionHelper::getStandardDuration();

            $Session = [
                'Token' => SessionHelper::generateToken(),
                'UserID' => $UserID,
                'UserAgent' => $UserAgent,
                'ExpiresAt' => time() + $SessionDuration
            ];

            $KernelConnection = new MariaDB('kernel', 'kernel');
            $Sql = 'INSERT INTO sessions (Token, UserID, UserAgent, ExpiresAt) VALUES (:Token, :UserID, :UserAgent, :ExpiresAt)';
            $Stmt = $KernelConnection->prepare($Sql);
            $Result = $Stmt->execute($Session);

            if($Result)
                $Result = ['SID' => $Session['Token'], 'ExpiresAt' => $Session['ExpiresAt']];

            return $Result;

        } catch (Exception $Exception) {

            //add logs here
            return [];

        } finally {

            $KernelConnection->close();

        }

    }

    public static function delete(string $Token) : bool {

        $Session = self::get($Token, ['ID']);

        if(!empty($Session)){

            try{

                $KernelConnection = new MariaDB('kernel', 'kernel');
                $Sql = 'DELETE FROM sessions WHERE ID = :ID';
                $Stmt = $KernelConnection->prepare($Sql);
                $Result = $Stmt->execute($Session);
                return (bool) $Result;

            } catch (Exception $Exception) {

                //add logs here
                return false;

            } finally {

                $KernelConnection->close();

            }

        }

        return true;

    }

    public static function getSessionsFromUser(int $UserID, array $Fields = []) : ?array {

        try {

            $FieldsString = '*';

            if(!empty($Fields))
                $FieldsString = implode(', ', $Fields);

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $SessionsFromUser = [];

            $Sql = 'SELECT '.$FieldsString.' FROM sessions WHERE UserID = :UserID';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':UserID', $UserID);
            $Result = $Stmt->execute();

            if($Result && $Stmt->rowCount()){

                while($Row = $Stmt->fetch()){

                    $SessionsFromUser[] = $Row;

                }

            }

            return $SessionsFromUser;

        } catch (Exception $Exception) {

            Log::add('ALERT','get-sessions-from-user', $Exception->getMessage());
            return null;

        }

    }

    public static function deleteById(string $ID) : ?bool {

        try {

            $KernelConnection = DatabaseHelper::getConnection('kernel');

            if(empty($KernelConnection))
                return null;

            $Sql = 'DELETE FROM sessions WHERE ID = :ID';
            $Stmt = $KernelConnection->prepare($Sql);
            $Stmt->bindValue(':ID', $ID);
            $Result = $Stmt->execute();

            return $Result;

        } catch (Exception $Exception) {

            Log::add('ALERT','delete-sessions-by-id', $Exception->getMessage());
            return null;

        }

    }

    public static function deleteAllSessionsFromUser(int $UserID) : bool {

        $SessionsFromUser = self::getSessionsFromUser($UserID, ['ID']);

        if(empty($SessionsFromUser))
            return false;

        foreach($SessionsFromUser as $Session){

            self::deleteById($Session['ID']);

        }

        return true;

    }

}