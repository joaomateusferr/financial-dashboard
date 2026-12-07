<?php

namespace App\UiControllers;

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use App\Services\UiBase;
use App\Helpers\APIRequestHelper;

class HomeController extends UiBase {

    public function logs(Request $Request, Response $Response) {

        return self::buildResponse($Response, 'logs.php');

    }

    public function logsList(Request $Request, Response $Response) {

        return self::buildResponse($Response, 'logs-list.php');

    }

    public function signin(Request $Request, Response $Response) {

        return self::buildResponse($Response, 'signin.php');

    }

    public function home(Request $Request, Response $Response) {

        return self::buildResponse($Response, 'home.php');

    }

    public function login(Request $Request, Response $Response) {

        return self::buildResponse($Response, 'login.php');

    }

    public function startResetPassword(Request $Request, Response $Response) {

        return self::buildResponse($Response, 'start-reset-password.php');

    }

    public function resetPassword(Request $Request, Response $Response, array $Args) {

        $Token = !empty($Args['Token']) ? $Args['Token'] : '';

        if(empty($Token))
            return self::buildResponse($Response, 'generic-result.php', ['Title' => 'Error:', 'Description' => 'Empty Token!', 'Footer' => 'Do you want to try again? <a href="/start-reset-password">Reset Password</a>']);

        $Result = APIRequestHelper::sendRequest($_SERVER['HTTP_USER_AGENT'], 'GET','/reset-password',['Token' => $Token],["Content-type: application/json"]);

        if($Result === false)
            $Result = ['error' => true, 'result' => ['Request issue!']];

        if(!empty($Result['error'])){

            $Description = !empty($Result['result']) ? $Result['result'][0] : '';
            return self::buildResponse($Response, 'generic-result.php', ['Title' => 'Error:', 'Description' => $Description, 'Footer' => 'Do you want to try again? <a href="/start-reset-password">Reset Password</a>']);

        } else {

            if(empty($Result['result']['Email']))
                return self::buildResponse($Response, 'generic-result.php', ['Title' => 'Error:', 'Description' => 'Empty Email!', 'Footer' => 'Do you want to try again? <a href="/start-reset-password">Reset Password</a>']);

            if(empty($Result['result']['ExpiresAt']))
                return self::buildResponse($Response, 'generic-result.php', ['Title' => 'Error:', 'Description' => 'Empty expires at!', 'Footer' => 'Do you want to try again? <a href="/start-reset-password">Reset Password</a>']);

            if($Result['result']['ExpiresAt'] <= time())
                return self::buildResponse($Response, 'generic-result.php', ['Title' => 'Error:', 'Description' => 'Reset password request expired!', 'Footer' => 'Do you want to try again? <a href="/start-reset-password">Reset Password</a>']);

            if(!empty($Result['result']['UsedAt']))
                return self::buildResponse($Response, 'generic-result.php', ['Title' => 'Error:', 'Description' => 'Reset password request has already been used!', 'Footer' => 'Do you want to try again? <a href="/start-reset-password">Reset Password</a>']);

            return self::buildResponse($Response, 'reset-password.php', ['Email' => $Result['result']['Email'], 'Token' => $Token, 'ExpiresAt' => $Result['result']['ExpiresAt']]);

        }

    }

    public function resetPasswordExpired(Request $Request, Response $Response) {

        return self::buildResponse($Response, 'generic-result.php', ['Title' => 'Error:', 'Description' => 'Reset password request expired!', 'Footer' => 'Do you want to try again? <a href="/start-reset-password">Reset Password</a>']);

    }

}