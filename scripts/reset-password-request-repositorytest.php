<?php

require dirname(__DIR__, 1).'/config.php';

use App\Helpers\DatabaseHelper;
use App\Repositories\ResetPasswordRequestRepository;

try{

    DatabaseHelper::connect('kernel', 'kernel');

    $ResetPasswordRequests = ResetPasswordRequestRepository::getAllFromAUser(1);

    DatabaseHelper::disconnect('kernel');

    var_dump($ResetPasswordRequests);

} catch (Exception $Ex) {

    echo$Ex->getMessage();

}
