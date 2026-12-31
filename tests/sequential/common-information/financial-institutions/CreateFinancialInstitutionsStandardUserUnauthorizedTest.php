<?php

require dirname(__DIR__,4).'/config.php';

use TestDependencies\HTTP\HTTPResponseTest;
use App\Constants\UsersConstants;

final class CreateFinancialInstitutionsStandardUserUnauthorizedTest extends HTTPResponseTest {

    public static function setUpBeforeClass(): void {

        $Email = 'joao.ferreira@'.$_SERVER['DOMAIN'];
        $Password = 'TestPassword1401!';
        $Cookie = self::login($Email, $Password);

        $Curl = curl_init();
        $Url = self::getApiBase()."/common-information/financial-institutions";
        curl_setopt($Curl, CURLOPT_URL, $Url);
        curl_setopt($Curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json", "Cookie: $Cookie"]);
        curl_setopt($Curl, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($Curl, CURLOPT_POSTFIELDS, json_encode(['Name'=> 'BANCO BTG PACTUAL S/A.']));
        curl_setopt($Curl, CURLOPT_RETURNTRANSFER, true);
        self::$Response = curl_exec($Curl);
        self::$HttpCode = curl_getinfo($Curl, CURLINFO_HTTP_CODE);

        self::logout($Cookie);

    }

    public function testResponseHttpCodeIs401(): void {

        $this->assertSame(self::$HttpCode, 401);

    }

    public function testResponseDefaultExpectedValues(): void {

        $ResponseArray = json_decode(self::$Response,true);
        $this->assertTrue(isset($ResponseArray['error']));
        $this->assertSame($ResponseArray['result']['0'], 'Unauthorized!');

    }

}
