<?php

require dirname(__DIR__, 1).'/config.php';

use App\Repositories\UserRepository;
use App\Constants\UsersConstants;
use App\Helpers\DatabaseHelper;

try {

    $DefaultRootCredentials = UsersConstants::getDefaultRootData();

    DatabaseHelper::connect('kernel', 'kernel');

    $UserDetails = UserRepository::retrieveUserDetailsByEmail($DefaultRootCredentials['Email'],['Type']);

    if(empty($UserDetails)){

        $Result = UserRepository::create($DefaultRootCredentials['Email'], $DefaultRootCredentials['Password']);

        if(empty($Result))
            exit("User creation failed!\n");

        echo "User created successfully!\n";

    } else {

        echo "Default root user already created\n";

        if($UserDetails['Type'] == 'ADMIN')
            exit("Default root user already is admin!\n");

    }

    $UserDetails = UserRepository::retrieveUserDetailsByEmail($DefaultRootCredentials['Email'], ['ID']);

    $Result = UserRepository::activate($UserDetails['ID']);

    if(!$Result)
        exit("User activation failed!\n");

    echo "Root is activated!\n";

    $Result = UserRepository::changeUserType($UserDetails['ID'],'ADMIN');

    if(!$Result)
        exit("User type change failed!\n");

    echo "Root now is admin!\n";

    $Result = UserRepository::changeUserName($UserDetails['ID'], $DefaultRootCredentials['Name']);

    if(!$Result)
        exit("User name change failed!\n");

    echo "Root name changed!\n";

    $Result = UserRepository::changeUserIdentifier($UserDetails['ID'], $DefaultRootCredentials['Identifier']);

    if(!$Result)
        exit("User identifier change failed!\n");

    echo "Root identifier changed!\n";

} catch (Exception $Exception) {

    echo $Exception->getMessage()."\n";

} finally {

    DatabaseHelper::disconnect('kernel');

}
