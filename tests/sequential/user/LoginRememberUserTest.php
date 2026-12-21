<?php

require dirname(__DIR__,3).'/config.php';

use TestDependencies\HTTP\HTTPResponseTest;
use App\Repositories\SessionRepository;
use App\Helpers\SessionHelper;


final class LoginRememberUserTest extends HTTPResponseTest {

    protected static array $Cookies;

    public static function setUpBeforeClass(): void {

        require dirname(__DIR__,3).'/config.php';

        $Curl = curl_init();
        $Url = self::getApiBase()."/session";
        curl_setopt($Curl, CURLOPT_URL, $Url);
        curl_setopt($Curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($Curl, CURLOPT_POST, true);
        curl_setopt($Curl, CURLOPT_POSTFIELDS, json_encode(['Email' => 'joao.ferreira@'.$_SERVER['DOMAIN'], 'Password' => 'Test1401!', 'Remember' => true]));
        curl_setopt($Curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($Curl, CURLOPT_HEADER, true);
        curl_setopt($Curl, CURLOPT_USERAGENT, 'Testes');
        $Response = curl_exec($Curl);
        self::$HttpCode = curl_getinfo($Curl, CURLINFO_HTTP_CODE);
        $HeaderSize = curl_getinfo($Curl, CURLINFO_HEADER_SIZE);

        preg_match_all('/^Set-Cookie:\s*([^;]*)/mi', $Response,  $MatchFound);

        $Cookies = [];

        foreach($MatchFound[1] as $Item) {

            parse_str($Item,  $Cookie);
            $Cookies = array_merge($Cookies,  $Cookie);

        }

        self::$Cookies = $Cookies;
        self::$Response = substr($Response, $HeaderSize);

    }

    public function testResponseHttpCodeIs200(): void {

        $this->assertSame(self::$HttpCode, 200);

    }

    public function testResponseDefaultExpectedMessage(): void {

        $ResponseArray = json_decode(self::$Response,true);
        $this->assertFalse(isset($ResponseArray['error']));
        $this->assertSame($ResponseArray['result']['0'], 'Logged in successfully!');

    }

    public function testSessionIdExistence(): void {

        $this->assertTrue(isset(self::$Cookies['sid']));

    }

    public function testSessionDuration(): void {

        if(isset(self::$Cookies['sid'])){

            $Session = SessionRepository::get(self::$Cookies['sid'],['CreatedAt','ExpiresAt']);

            if(!empty($Session)){

                $Duration = $Session['ExpiresAt'] - $Session['CreatedAt'];
                $this->assertSame(SessionHelper::getRememberDuration(), $Duration);

            }

        }

    }

}
