<?php

require dirname(__DIR__,3).'/config.php';

use App\Helpers\DatabaseHelper;
use App\Repositories\ResetPasswordRequestRepository;
use TestDependencies\HTTP\HTTPResponseTest;

final class GetUsedResetPasswordTest extends HTTPResponseTest {

    public static function setUpBeforeClass(): void {

        DatabaseHelper::connect('kernel', 'kernel');

        $ResetPasswordRequests = ResetPasswordRequestRepository::getAllFromAUser(2, false);
        $Token = $ResetPasswordRequests[array_key_last($ResetPasswordRequests)]['Token'];

        DatabaseHelper::disconnect('kernel');

        $Curl = curl_init();
        $Url = self::getApiBase()."/reset-password";
        curl_setopt($Curl, CURLOPT_URL, $Url);
        curl_setopt($Curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($Curl, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($Curl, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($Curl, CURLOPT_POSTFIELDS, json_encode(['Token' => $Token]));
        curl_setopt($Curl, CURLOPT_RETURNTRANSFER, true);
        self::$Response = curl_exec($Curl);
        self::$HttpCode = curl_getinfo($Curl, CURLINFO_HTTP_CODE);

    }

    public function testResponseHttpCodeIs200(): void {

        $this->assertSame(self::$HttpCode, 200);

    }

    public function testResponseDefaultExpectedValues(): void {

        $ResponseArray = json_decode(self::$Response,true);
        $this->assertFalse(isset($ResponseArray['error']));
        $this->assertTrue(isset($ResponseArray['result']['Email']));
        $this->assertSame($ResponseArray['result']['Email'], 'joao.ferreira@'.$_SERVER['DOMAIN']);
        $this->assertTrue(isset($ResponseArray['result']['ExpiresAt']));
        $this->assertTrue(isset($ResponseArray['result']['UsedAt']));

    }

}
