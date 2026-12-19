<?php

namespace App\Controllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Services\ApiBase;
use App\Repositories\UserRepository;
use App\Repositories\SessionRepository;
use App\Repositories\ResetPasswordRequestRepository;
use App\Helpers\ResetPasswordRequestHelper;
use App\Helpers\DatabaseHelper;
use App\Services\Password;

class ResetPasswordController extends ApiBase {

    public function create(Request $Request, Response $Response) {

        $Data = self::formatBody($Request->getBody()->getContents());

        if(!isset($Data['Email']))
            return self::buildResponse($Response, ['Email field is mandatory!'], 400, true);

        if(!filter_var($Data['Email'], FILTER_VALIDATE_EMAIL))
            return self::buildResponse($Response, ['Invalid email!'], 400, true);

        DatabaseHelper::connect('kernel', 'kernel');

        $UserDetails = UserRepository::retrieveUserDetailsByEmail($Data['Email'], ['ID','Email','Name']);

        if(empty($UserDetails))
            return self::buildResponse($Response, ['Unable to fetch data!'], 500, true);

        $Token = ResetPasswordRequestRepository::create($UserDetails['ID']);

        DatabaseHelper::disconnect('kernel');

        if(empty($Token))
            return self::buildResponse($Response, ['Unable to start a password reset!'], 500, true);

        $Result = ResetPasswordRequestHelper::sendResponse($Token, $UserDetails['Email'], $UserDetails['Name']);

        if(empty($Result))
            return self::buildResponse($Response, ['Unable to send a password reset response!'], 500, true);

        return self::buildResponse($Response, ['Password reset process initiated!']);

    }

    public function get(Request $Request, Response $Response) {

        $Data = self::formatBody($Request->getBody()->getContents());

        if(!isset($Data['Token']))
            return self::buildResponse($Response, ['Token field is mandatory!'], 400, true);

        DatabaseHelper::connect('kernel', 'kernel');

        $ResetPasswordDetails = ResetPasswordRequestRepository::get($Data['Token'], false);

        if(empty($ResetPasswordDetails['UserID']))
            return self::buildResponse($Response, ['Unable to fetch token data!'], 500, true);

        $UserDetails = UserRepository::retrieveUserDetailsByID((int) $ResetPasswordDetails['UserID'], ['Email']);

        if(empty($UserDetails))
            return self::buildResponse($Response, ['Unable to fetch user data!'], 500, true);

        $UserDetails['ExpiresAt'] = $ResetPasswordDetails['ExpiresAt'];
        $UserDetails['UsedAt'] = $ResetPasswordDetails['UsedAt'];

        DatabaseHelper::disconnect('kernel');

        return self::buildResponse($Response, $UserDetails);

    }

    public function execute(Request $Request, Response $Response) {

        $Data = self::formatBody($Request->getBody()->getContents());

        if(empty($Data['Token']))
            return self::buildResponse($Response, ['Token field is mandatory!'], 400, true);

        $Data['Token'] = trim($Data['Token']);

        if(empty($Data['Email']))
            return self::buildResponse($Response, ['Email field is mandatory!'], 400, true);

        $Data['Email'] = trim($Data['Email']);

        if(!filter_var($Data['Email'], FILTER_VALIDATE_EMAIL))
            return self::buildResponse($Response, ['Invalid email!'], 400, true);

        if(empty($Data['Password']))
            return self::buildResponse($Response, ['Password field is mandatory!'], 400, true);

        $Data['Password'] = trim($Data['Password']);

        $PasswordMinimumPasswordSecurityResult = Password::validateMinimumPasswordSecurity($Data['Password']);

        if(!empty($PasswordMinimumPasswordSecurityResult))
            return self::buildResponse($Response, $PasswordMinimumPasswordSecurityResult, 400, true);

        if(empty($Data['PasswordConfirmation']))
            return self::buildResponse($Response, ['Password confirmation field is mandatory!'], 400, true);

        $Data['PasswordConfirmation'] = trim($Data['PasswordConfirmation']);

        if($Data['Password'] != $Data['PasswordConfirmation'])
            return self::buildResponse($Response, ["The passwords don't match!"], 400, true);

        DatabaseHelper::connect('kernel', 'kernel');

        $ResetPasswordDetails = ResetPasswordRequestRepository::get($Data['Token'], false);

        if(empty($ResetPasswordDetails))
            return self::buildResponse($Response, ['Unable to fetch token data!'], 500, true);

        if($ResetPasswordDetails["ExpiresAt"] < time())
            return self::buildResponse($Response, ["Password change request expired!"], 400, true);

        if(!empty($ResetPasswordDetails["UsedAt"]))
            return self::buildResponse($Response, ["Reset password request has already been used!"], 400, true);

        $UserDetails = UserRepository::retrieveUserDetailsByID((int) $ResetPasswordDetails['UserID'], ['Email']);

        if($UserDetails['Email'] != $Data['Email'])
            return self::buildResponse($Response, ["The emails don't match!"], 400, true);

        $UpdatePasswordResponse = UserRepository::updatePassword($ResetPasswordDetails['UserID'], $Data['Password']);

        if(empty($UpdatePasswordResponse))
            return self::buildResponse($Response, ["Unable to update password!"], 500, true);

        $SetAsUsedResult = ResetPasswordRequestRepository::setAsUsed($Data['Token']);

        SessionRepository::deleteAllSessionsFromUser($ResetPasswordDetails['UserID']);

        DatabaseHelper::disconnect('kernel');

        if(empty($SetAsUsedResult))
            return self::buildResponse($Response, ["Unable to set password reset request as used!"], 500, true);

        return self::buildResponse($Response, ['Password reset successfully!']);

    }

}