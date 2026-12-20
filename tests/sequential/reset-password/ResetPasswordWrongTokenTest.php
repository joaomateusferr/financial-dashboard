<?php

require dirname(__DIR__,3).'/config.php';

use App\Helpers\DatabaseHelper;
use App\Repositories\UserRepository;
use App\Repositories\ResetPasswordRequestRepository;
use TestDependencies\HTTP\HTTPResponseTest;

final class ResetPasswordWrongTokenTest extends HTTPResponseTest {

    public static function setUpBeforeClass(): void {

        DatabaseHelper::connect('kernel', 'kernel');

        $ResetPasswordRequests = ResetPasswordRequestRepository::getAllFromAUser(2);
        $Token = $ResetPasswordRequests[array_key_last($ResetPasswordRequests)]['Token'];
        $ResetPasswordRequest = ResetPasswordRequestRepository::get($Token);
        $UserDetails = UserRepository::retrieveUserDetailsByID((int) $ResetPasswordRequest['UserID'], ['Email']);

        DatabaseHelper::disconnect('kernel');

        $NewPassword = 'TestPassword1401!';

        $Body = [
            'Email' => $UserDetails['Email'],
            'Token' => 'a'.$Token,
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

    }

    public function testResponseHttpCodeIs500(): void {

        $this->assertSame(self::$HttpCode, 500);

    }

    public function testResponseDefaultExpectedValues(): void {

        $ResponseArray = json_decode(self::$Response,true);
        $this->assertTrue(isset($ResponseArray['error']));
        $this->assertSame($ResponseArray['result']['0'], "Unable to fetch token data!");

    }


}
