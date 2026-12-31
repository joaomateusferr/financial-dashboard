<?php

require dirname(__DIR__,4).'/config.php';

use TestDependencies\HTTP\HTTPResponseTest;

final class CreateFinancialInstitutionsNoAuthTest extends HTTPResponseTest {

    public static function setUpBeforeClass(): void {

        $Curl = curl_init();
        $Url = self::getApiBase()."/common-information/financial-institutions";
        curl_setopt($Curl, CURLOPT_URL, $Url);
        curl_setopt($Curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($Curl, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($Curl, CURLOPT_POSTFIELDS, json_encode(['Name'=> 'BANCO BTG PACTUAL S/A.']));
        curl_setopt($Curl, CURLOPT_RETURNTRANSFER, true);
        self::$Response = curl_exec($Curl);
        self::$HttpCode = curl_getinfo($Curl, CURLINFO_HTTP_CODE);

    }

    public function testResponseHttpCodeIs401(): void {

        $this->assertSame(self::$HttpCode, 401);

    }

    public function testResponseDefaultExpectedValues(): void {

        $ResponseArray = json_decode(self::$Response,true);
        $this->assertTrue(isset($ResponseArray['error']));
        $this->assertSame($ResponseArray['result']['0'], 'Unauthorized');

    }

}
