<?php

require dirname(__DIR__,3).'/config.php';

use TestDependencies\HTTP\HTTPResponseTest;
use TestDependencies\Email\MailCatcherHelper;
use App\Constants\UsersConstants;

final class StartResetPasswordUserWithNameTest extends HTTPResponseTest {

    private static array $Message;

    public static function setUpBeforeClass(): void {

        $Email = UsersConstants::getDefaultRootData()['Email'];

        $MailCatcherHelper = new MailCatcherHelper();
        $MailCatcherHelper->clearMessages();

        $Curl = curl_init();
        $Url = self::getApiBase()."/reset-password";
        curl_setopt($Curl, CURLOPT_URL, $Url);
        curl_setopt($Curl, CURLOPT_HTTPHEADER, ["Content-Type: application/json"]);
        curl_setopt($Curl, CURLOPT_CUSTOMREQUEST, 'POST');
        curl_setopt($Curl, CURLOPT_POSTFIELDS, json_encode(['Email'=> $Email]));
        curl_setopt($Curl, CURLOPT_RETURNTRANSFER, true);
        self::$Response = curl_exec($Curl);
        self::$HttpCode = curl_getinfo($Curl, CURLINFO_HTTP_CODE);

        self::$Message = $MailCatcherHelper->getLastMessage();
        $MailCatcherHelper->clearMessages();

    }

    public function testResponseHttpCodeIs200(): void {

        $this->assertSame(self::$HttpCode, 200);

    }

    public function testResponseDefaultExpectedValues(): void {

        $ResponseArray = json_decode(self::$Response,true);
        $this->assertFalse(isset($ResponseArray['error']));
        $this->assertSame($ResponseArray['result']['0'], 'Password reset process initiated!');

    }

    public function testMessageIsNotEmpty(): void {

        $this->assertFalse(empty(self::$Message));

    }

    public function testVerifyMessageSender(): void {

        $Email = UsersConstants::getDefaultContactEmail();
        $this->assertFalse(empty(self::$Message['sender']));
        $this->assertSame(self::$Message['sender'], $Email);
        $this->assertFalse(empty(self::$Message['alias']['from'][$Email]));
        $this->assertSame(self::$Message['alias']['from'][$Email], 'Contact');

    }

    public function testVerifyMessageRecipients(): void {

        $Email = UsersConstants::getDefaultRootData()['Email'];
        $this->assertFalse(empty(self::$Message['recipients']));
        $this->assertSame(self::$Message['recipients'][0], $Email);
        $this->assertFalse(empty(self::$Message['alias']['to'][$Email]));
        $this->assertSame(self::$Message['alias']['to'][$Email], 'Root');

    }

    public function testVerifyMessageSubject(): void {

        $this->assertFalse(empty(self::$Message['subject']));
        $this->assertSame(self::$Message['subject'], 'Reset password');

    }

    public function testVerifyMessageType(): void {

        $this->assertFalse(empty(self::$Message['type']));
        $this->assertSame(self::$Message['type'], 'multipart/alternative');

    }

    public function testVerifyMessageBody(): void {

        $this->assertFalse(empty(self::$Message['content']['html']));
        $this->assertFalse(empty(self::$Message['content']['plain']));
        $this->assertTrue(str_contains(self::$Message['content']['html'], 'Reset your password by clicking the link: '));

    }

}
