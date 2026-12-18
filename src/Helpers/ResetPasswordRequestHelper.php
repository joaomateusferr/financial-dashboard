<?php

namespace App\Helpers;

use App\Services\Random;
use App\Services\EmailSender;
use App\Services\EmailContent;
use App\Helpers\EmailHelper;
use App\Constants\UsersConstants;

class ResetPasswordRequestHelper {

    private const StandardDuration = 600; //10 mins


    public static function generateToken() : string {

        return Random::generateToken();

    }

    public static function getStandardDuration() : int {

        return self::StandardDuration;

    }

    public static function sendResponse(string $Token, string $Email, string $Name = '') : bool {

        $ContactEmail = UsersConstants::getDefaultContactEmail();
        $Url = $_SERVER['API_BASE_URL'].'/reset-password/'.$Token;
        $Sender = ['Email' => $ContactEmail, 'Name' => 'Contact'];
        $Recipients = empty($Name) ? [['Email' => $Email, 'Name' => 'User']] : [['Email' => $Email, 'Name' => $Name]];

        $EmailProvider = EmailHelper::buildProvider();
        $EmailContent =  new EmailContent('Reset password', 'Reset your password by clicking the link: '.$Url, true, '<p><strong>Reset your password by clicking the link:</strong>'.$Url.'</p>');
        $EmailSender = new EmailSender($EmailProvider, $Sender, $Recipients, $EmailContent);
        $EmailSender->sendOneByOne();

        return true;

    }

}