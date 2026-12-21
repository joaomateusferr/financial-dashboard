<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Services\ApiBase;
use App\Repositories\UserRepository;
use App\Repositories\SessionRepository;
use App\Services\Password;
use App\Helpers\DatabaseHelper;

class SessionController extends ApiBase {

    public function set(Request $Request, Response $Response) : Response {

        $Data = self::formatBody($Request->getBody()->getContents());

        if(!isset($Data['Email']))
            return self::buildResponse($Response, ['Email field is mandatory!'], 400, true);

        if(!filter_var($Data['Email'], FILTER_VALIDATE_EMAIL))
            return self::buildResponse($Response, ['Invalid email!'], 400, true);

        if(!isset($Data['Password']))
            return self::buildResponse($Response, ['Password field is mandatory!'], 400, true);

        $Data['Remember'] = isset($Data['Remember']) ? (bool) $Data['Remember'] : false;

        DatabaseHelper::connect('kernel', 'kernel');

        $UserDetails = UserRepository::retrieveUserDetailsByEmail($Data['Email'], ['ID','PasswordHash']);

        if(is_null($UserDetails))
            return self::buildResponse($Response, ['Unable to fetch user data!'], 500, true);

        if(empty($UserDetails))
            return self::buildResponse($Response, ['Invalid user!'], 401, true);

        if(!Password::verifyPasswordHash($Data['Password'], $UserDetails['PasswordHash']))
            return self::buildResponse($Response, ['Invalid password!'], 401, true);

        if(empty($_SERVER['HTTP_USER_AGENT']))
            $_SERVER['HTTP_USER_AGENT'] = 'unknown';

        $Session = SessionRepository::set($UserDetails['ID'], $_SERVER['HTTP_USER_AGENT'], $Data['Remember']);

        DatabaseHelper::disconnect('kernel');

        if(empty($Session))
            return self::buildResponse($Response, ['Invalid session!'], 401, true);

       setcookie('sid', $Session['SID'], $Session['ExpiresAt'], '/', '', true, true);

       return self::buildResponse($Response, ['Logged in successfully!']);

    }

    public function delete(Request $Request, Response $Response) : Response {

        SessionRepository::delete($_COOKIE['sid']);
        setcookie('sid', '', time() - 3600, '/', '', true, true);
        return self::buildResponse($Response, ['Logout successfully!']);


    }

}