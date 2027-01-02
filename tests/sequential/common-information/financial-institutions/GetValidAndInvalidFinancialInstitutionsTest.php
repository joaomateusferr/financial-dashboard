<?php

require dirname(__DIR__,4).'/config.php';

use TestDependencies\HTTP\HTTPResponseTest;

final class GetValidAndInvalidFinancialInstitutionsTest extends HTTPResponseTest {

    public static function setUpBeforeClass(): void {

        $Curl = curl_init();
        $Url = self::getApiBase()."/common-information/financial-institutions";
        curl_setopt($Curl, CURLOPT_URL, $Url);
        curl_setopt($Curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($Curl, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($Curl, CURLOPT_POSTFIELDS, json_encode(['Filter'=> ['INVALID S/A.', 'BANCO BTG PACTUAL S/A.']]));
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
        $this->assertTrue(isset($ResponseArray['result']));
        $this->assertSame($ResponseArray['result']['0']['ID'], 1);
        $this->assertSame($ResponseArray['result']['0']['Name'], 'BANCO BTG PACTUAL S/A.');
        $this->assertSame(count($ResponseArray['result']), 1);

    }

}
