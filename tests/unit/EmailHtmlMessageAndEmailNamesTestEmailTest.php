<?php

declare(strict_types=1);

require dirname(__DIR__,2).'/config.php';

use PHPUnit\Framework\TestCase;
use App\Services\EmailSender;
use App\Services\EmailContent;
use App\Helpers\EmailHelper;
use App\Constants\UsersConstants;
use TestDependencies\Email\MailCatcherHelper;

final class EmailHtmlMessageAndEmailNamesTestEmailTest extends TestCase {

    private static array $Messages;
    private const ExtraTestEmail = 'test@example.com';
    private const TestName = 'Test Recipient';

    public static function setUpBeforeClass(): void {

        $EmailProvider = EmailHelper::buildProvider();
        $EmailContent = new EmailContent('Subject', 'Simple body', true, '<p><strong>HTML body.</strong></p>');
        $Email = UsersConstants::getDefaultContactEmail();
        $RootEmail = UsersConstants::getDefaultRootData()['Email'];

        $MailCatcherHelper = new MailCatcherHelper();
        $MailCatcherHelper->clearMessages();

        $Recipients = [['Email' => $RootEmail, 'Name' => 'Root'], ['Email' => self::ExtraTestEmail, 'Name' => self::TestName]];
        $EmailSender = new EmailSender($EmailProvider, ['Email' => $Email, 'Name' => 'Contact'], $Recipients, $EmailContent);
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
            $this->assertNotEmpty($Message['alias']['from'][UsersConstants::getDefaultContactEmail()]);
            $this->assertSame('Contact', $Message['alias']['from'][UsersConstants::getDefaultContactEmail()]);
        }

    }

    public function testVerifyMessageRecipients(): void {

        $this->assertNotEmpty(self::$Messages[0]['recipients']);
        $this->assertNotEmpty(self::$Messages[0]['alias']['to'][UsersConstants::getDefaultRootData()['Email']]);
        $this->assertSame([UsersConstants::getDefaultRootData()['Email']], self::$Messages[0]['recipients']);
        $this->assertSame('Root', self::$Messages[0]['alias']['to'][UsersConstants::getDefaultRootData()['Email']]);
        $this->assertNotEmpty(self::$Messages[1]['recipients']);
        $this->assertNotEmpty(self::$Messages[1]['alias']['to'][self::ExtraTestEmail]);
        $this->assertSame([self::ExtraTestEmail], self::$Messages[1]['recipients']);
        $this->assertSame(self::TestName, self::$Messages[1]['alias']['to'][self::ExtraTestEmail]);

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
            $this->assertSame('multipart/alternative', $Message['type']);
        }

    }

    public function testVerifyMessageBody(): void {

        foreach(self::$Messages as $Message){
            $this->assertNotEmpty($Message['content']['html']);
            $this->assertSame('Simple body', $Message['content']['html']);
            $this->assertNotEmpty($Message['content']['plain']);
            $this->assertSame('<p><strong>HTML body.</strong></p>', $Message['content']['plain']);
        }

    }

}
