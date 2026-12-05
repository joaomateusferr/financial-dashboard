<?php

declare(strict_types=1);

require dirname(__DIR__,2).'/config.php';

use PHPUnit\Framework\TestCase;
use App\Services\EmailSender;
use App\Services\EmailContent;
use App\Helpers\EmailHelper;
use App\Constants\UsersConstants;
use TestDependencies\Email\MailCatcherHelper;

final class EmailSimpleMessageTestEmailTest extends TestCase {

    private static array $Messages;
    private const ExtraTestEmail = 'test@example.com';

    public static function setUpBeforeClass(): void {

        $EmailProvider = EmailHelper::buildProvider();
        $EmailContent = new EmailContent('Subject', 'Simple body');
        $Email = UsersConstants::getDefaultContactEmail();
        $RootEmail = UsersConstants::getDefaultRootData()['Email'];

        $MailCatcherHelper = new MailCatcherHelper();
        $MailCatcherHelper->clearMessages();

        $EmailSender = new EmailSender($EmailProvider, $Email, [$RootEmail, self::ExtraTestEmail], $EmailContent);
        $EmailSender->sendOneByOne();

        self::$Messages = $MailCatcherHelper->getAllMessages();
        $MailCatcherHelper->clearMessages();

    }

    public function testMessageIsNotEmpty(): void {

        $this->assertCount(2, self::$Messages);
        $this->assertNotEmpty(self::$Messages[0]);
        $this->assertNotEmpty(self::$Messages[1]);

    }

    public function testVerifyMessageSender(): void {

        foreach(self::$Messages as $Message){
            $this->assertNotEmpty($Message['sender']);
            $this->assertSame(UsersConstants::getDefaultContactEmail(), $Message['sender']);
        }

    }

    public function testVerifyMessageRecipientsWithoutNames(): void {

        $this->assertNotEmpty(self::$Messages[0]['recipients']);
        $this->assertNotEmpty(self::$Messages[1]['recipients']);
        $this->assertSame([UsersConstants::getDefaultRootData()['Email']], self::$Messages[0]['recipients']);
        $this->assertSame([self::ExtraTestEmail], self::$Messages[1]['recipients']);
        $this->assertArrayNotHasKey('to', self::$Messages[0]['alias'] ?? []);
        $this->assertArrayNotHasKey('to', self::$Messages[1]['alias'] ?? []);

    }

    public function testVerifyMessageSubject(): void {

        foreach(self::$Messages as $Message){
            $this->assertNotEmpty($Message['subject']);
            $this->assertSame('Subject', $Message['subject']);
        }

    }

    public function testVerifyMessageType(): void {

        foreach(self::$Messages as $Message){
            $this->assertNotEmpty($Message['type']);
            $this->assertSame('text/plain', $Message['type']);
        }

    }

    public function testVerifyMessageBody(): void {

        foreach(self::$Messages as $Message){
            $this->assertNotEmpty($Message['content']['plain']);
            $this->assertSame('Simple body', $Message['content']['plain']);
        }

    }

}
