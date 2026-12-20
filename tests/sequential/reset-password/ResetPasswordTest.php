<?php

require dirname(__DIR__,3).'/config.php';

use App\Helpers\APIRequestHelper;
use App\Helpers\DatabaseHelper;
use App\Repositories\UserRepository;
use App\Repositories\SessionRepository;
use App\Repositories\ResetPasswordRequestRepository;
use TestDependencies\HTTP\HTTPResponseTest;

final class ResetPasswordTest extends HTTPResponseTest {

    private static int $SessionsBefore;
    private static int $SessionsAfter;

    public static function setUpBeforeClass(): void {

        DatabaseHelper::connect('kernel', 'kernel');

        $ResetPasswordRequests = ResetPasswordRequestRepository::getAllFromAUser(2);
        $Token = $ResetPasswordRequests[array_key_last($ResetPasswordRequests)]['Token'];
        $ResetPasswordRequest = ResetPasswordRequestRepository::get($Token);
        $UserDetails = UserRepository::retrieveUserDetailsByID((int) $ResetPasswordRequest['UserID'], ['Email']);

        //log in to test whether the session is cleared after changing the password
        APIRequestHelper::sendRequest('Testes', 'POST','/session',['Email' => $UserDetails['Email'], 'Password' => 'Test1401!'],["Content-type: application/json"]);
        self::$SessionsBefore = count(SessionRepository::getSessionsFromUser(2,['ID']));

        $NewPassword = 'TestPassword1401!';

        $Body = [
            'Email' => $UserDetails['Email'],
            'Token' => $Token,
            'Password' => $NewPassword,
            'PasswordConfirmation' => $NewPassword
        ];

        $Curl = curl_init();
        $Url = self::getApiBase()."/reset-password";
        curl_setopt($Curl, CURLOPT_URL, $Url);
        curl_setopt($Curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($Curl, CURLOPT_CUSTOMREQUEST, 'PATCH');
        curl_setopt($Curl, CURLOPT_POSTFIELDS, json_encode($Body));
        curl_setopt($Curl, CURLOPT_RETURNTRANSFER, true);
        self::$Response = curl_exec($Curl);
        self::$HttpCode = curl_getinfo($Curl, CURLINFO_HTTP_CODE);

        self::$SessionsAfter = count(SessionRepository::getSessionsFromUser(2,['ID']));
        DatabaseHelper::disconnect('kernel');

    }

    public function testResponseHttpCodeIs200(): void {

        $this->assertSame(self::$HttpCode, 200);

    }

    public function testResponseDefaultExpectedValues(): void {

        $ResponseArray = json_decode(self::$Response,true);
        $this->assertFalse(isset($ResponseArray['error']));
        $this->assertSame($ResponseArray['result']['0'], 'Password reset successfully!');

    }

    public function testLoginBeforeResettingPassword(): void {

        $this->assertSame(self::$SessionsBefore, 1);

    }

    public function testSessionsRemovedAfterPasswordReset(): void {

        $this->assertSame(self::$SessionsAfter, 0);

    }

}
