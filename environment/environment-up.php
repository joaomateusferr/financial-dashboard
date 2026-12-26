<?php

require __DIR__ . '/../vendor/autoload.php';

use Composer\Autoload\ClassLoader;
use App\Services\Password;

$Mode = isset($argv[1]) ? $argv[1] : 'CI';

$SupportedModes = ['CI', 'DEV', 'PROD'];
$DatabaseNetwork = 'network-db';
$DatabaseNetworkAlias = 'db';

if(!in_array($Mode, $SupportedModes))
    exit(1);    //Mode not supported

$ProjectRoot = dirname((new ReflectionClass(ClassLoader::class))->getFileName(), 3);
$EnvPath = $ProjectRoot.'/.env';

if(file_exists($EnvPath))
    unlink($EnvPath);

$DatabasePassword = Password::generateRandomPassword(30);

if(empty($DatabasePassword))
    exit(2);    //Unable to generate database password

$DatabaseUser = 'root';

$Output = [];
$ResultCode = 0;

exec("hostname -I | awk '{print $2}'", $Output, $ResultCode);

if(!empty($ResultCode) || !isset($Output[0]))
    exit(3);    //Unable to get database host

$DatabaseHost = empty($Output[0]) ? $DatabaseNetworkAlias : trim($Output[0]);
$DatabasePort = 3306;

$Domain = '';

$RootUserPassword = Password::generateRandomPassword(30);

if(empty($RootUserPassword))
    exit(4);    //Unable to generate root password

$EmailServiceHost = '';
$EmailServicePort = '';
$EmailServiceUser = '';
$EmailServicePassword = '';

if($Mode != 'PROD'){

    $Domain = 'test.io';

    $EmailServiceHost = $DatabaseHost;
    $EmailServicePort = '1025';

    $MailCatcherApiPort = '1080';
    $MailCatcherApiUrl = "http://$EmailServiceHost:$MailCatcherApiPort";

    $Output = [];
    $ResultCode = 0;

    exec("docker run --name mailcatcher --restart unless-stopped -d -p $MailCatcherApiPort:$MailCatcherApiPort -p $EmailServicePort:$EmailServicePort sj26/mailcatcher", $Output, $ResultCode);

    if(!empty($ResultCode))
        exit(5);    //Unable to run mailcatcher container

}

$Output = [];
$ResultCode = 0;

exec("docker network create $DatabaseNetwork", $Output, $ResultCode);

if(!empty($ResultCode))
    exit(6);    //Unable to create database network

$Output = [];
$ResultCode = 0;

exec("docker run --name mariadb --restart unless-stopped -d --network $DatabaseNetwork --network-alias $DatabaseNetworkAlias -e MYSQL_ROOT_PASSWORD='$DatabasePassword' -e MYSQL_DATABASE=system -p 3306:3306 mariadb:latest", $Output, $ResultCode);

if(!empty($ResultCode))
    exit(7);    //Unable to run mariadb container

if($Mode != 'CI'){

    $Output = [];
    $ResultCode = 0;

    exec("docker run --name phpmyadmin --restart unless-stopped -d --network $DatabaseNetwork -p 8080:80 -e PMA_HOST=$DatabaseNetworkAlias -e PMA_PORT=3306 phpmyadmin:latest", $Output, $ResultCode);

    if(!empty($ResultCode))
        exit(8);    //Unable to run phpmyadmin container

}

echo "Database:";

while (true) {

    echo '.';
    $Result = testDatabase(['Host' => $DatabaseHost, 'Port' => $DatabasePort, 'User' => $DatabaseUser, 'Password' => $DatabasePassword]);

    sleep(1);

    if(!is_null($Result))
        break;

}

echo "\n";


$Output = [];
$ResultCode = 0;

exec("openssl rand -base64 45 | tr -dc 'A-Za-z0-9-().!@?#,/;+' | head -c32", $Output, $ResultCode); //Creating a cryptographically strong random key

if(!empty($ResultCode) || !isset($Output[0]))
    exit(9);    //Unable to generate random key

$JwtKey = trim($Output[0]);

$EnvVariables = [
    'DOMAIN' => $Domain,
    'ROOT_USER_PASSWORD' => $RootUserPassword,
    'KERNEL_DB_HOST' => $DatabaseHost,
    'KERNEL_DB_PORT' => $DatabasePort,
    'COMMON_INFORMATION_DB_HOST' => $DatabaseHost,
    'COMMON_INFORMATION_DB_PORT' => $DatabasePort,
    'CUSTOMERS_SERVER_1_DB_HOST' => $DatabaseHost,
    'CUSTOMERS_SERVER_1_DB_PORT' => $DatabasePort,
    'DB_USER' => $DatabaseUser,
    'DB_PASSWORD' => $DatabasePassword,
    'JWT_KEY' => $JwtKey,
    'API_BASE_URL' => 'http://localhost:8888', //default value for the development environment
    'UI_API_REQUEST_TIMEOUT' => 10,
    'LOG_FILES_PATH' => '/logs',
    'EMAIL_SERVICE_HOST' => $EmailServiceHost,
    'EMAIL_SERVICE_PORT' => $EmailServicePort,
    'EMAIL_SERVICE_USER' => $EmailServiceUser,
    'EMAIL_SERVICE_PASSWORD' => $EmailServicePassword,
];

if(!empty($MailCatcherApiUrl))
    $EnvVariables['MAIL_CATCHER_API_URL'] = $MailCatcherApiUrl;

$EnvContent = '';

foreach($EnvVariables as $Key => $Value){
    $EnvContent .="$Key=$Value\n";
}

$EnvContent = substr($EnvContent, 0, -1);
$EnvResult = file_put_contents($EnvPath, $EnvContent);

if(empty($EnvResult))
    exit(9); //Unable to load credentials

sleep(1);

function testDatabase(array $Options) : ?int {

    $PDOOptions = [
        PDO::ATTR_PERSISTENT => false,
        PDO::ATTR_TIMEOUT => 1,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC // Make the default fetch be an associative array
    ];

    $Result = null;

    try {

        $DSN = 'mysql:host='.$Options['Host'].';port='.$Options['Port'].';charset=utf8';
        $PDO = new PDO($DSN, $Options['User'], $Options['Password'], $PDOOptions);
        $Sql = "SELECT 1 AS Result";
        $Stmt = $PDO->prepare($Sql);
        $Result = $Stmt->execute();

        if($Result && $Stmt->rowCount() > 0){
            $Result = $Stmt->fetch()['Result'];
        }

    } catch (Exception $Exception) {

        //this will generate an error anyway

    } finally {

        if(!empty($PDO)){

            try{
                $PDO->query('KILL CONNECTION_ID()');
            } catch (Exception $Exception){
                //this will generate an error anyway we only handle the error when killing the connection
            }

            $PDO = null;

        }

    }

    return $Result;

}
