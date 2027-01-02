<?php

require dirname(__DIR__,4).'/config.php';

use TestDependencies\HTTP\HTTPResponseTest;
use App\Constants\UsersConstants;
use App\Helpers\APIRequestHelper;

final class GetTwoValidFinancialInstitutionsTest extends HTTPResponseTest {

    public static function setUpBeforeClass(): void {

        $DefaultRootCredentials = UsersConstants::getDefaultRootData();
        $Cookie = self::login($DefaultRootCredentials['Email'], $DefaultRootCredentials['Password']);
        APIRequestHelper::sendRequest(self::getUserAgent(), 'POST','/common-information/financial-institutions',['Name' => 'BTG PACTUAL US CAPITAL, LLC.'],["Content-type: application/json", "Cookie: $Cookie"]);
        self::logout($Cookie);


        $Curl = curl_init();
        $Url = self::getApiBase()."/common-information/financial-institutions";
        curl_setopt($Curl, CURLOPT_URL, $Url);
        curl_setopt($Curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($Curl, CURLOPT_CUSTOMREQUEST, 'GET');
        curl_setopt($Curl, CURLOPT_POSTFIELDS, json_encode(['Filter'=> ['BANCO BTG PACTUAL S/A.','BTG PACTUAL US CAPITAL, LLC.']]));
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
        $this->assertSame($ResponseArray['result']['1']['ID'], 2);
        $this->assertSame($ResponseArray['result']['1']['Name'], 'BTG PACTUAL US CAPITAL, LLC.');
        $this->assertSame(count($ResponseArray['result']), 2);

    }

}
