<?php

namespace Tests\Feature;

use App\Services\MailSender;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

class MailSenderTest extends TestCase
{
    public function test_it_sends_the_given_recipient_subject_and_plain_text_body(): void
    {
        config(['mail.default' => 'array']);

        app(MailSender::class)->send(
            'employee@example.com',
            'メグルメからのお知らせ',
            "1行目\n2行目",
        );

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages->sole()->getOriginalMessage();
        $this->assertSame('employee@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('メグルメからのお知らせ', $email->getSubject());
        $this->assertSame("1行目\n2行目", $email->getTextBody());
        $this->assertNull($email->getHtmlBody());
    }

    public function test_it_sends_html_as_the_email_body(): void
    {
        config(['mail.default' => 'array']);

        $html = '<h1>メグルメからのお知らせ</h1><p>内容をご確認ください。</p>';
        app(MailSender::class)->sendHtml('employee@example.com', 'お知らせ', $html);

        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $this->assertCount(1, $messages);
        $email = $messages->sole()->getOriginalMessage();
        $this->assertSame('employee@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('お知らせ', $email->getSubject());
        $this->assertSame($html, $email->getHtmlBody());
        $this->assertNull($email->getTextBody());
    }

    public function test_it_reports_when_laravel_cancels_sending(): void
    {
        config(['mail.default' => 'array']);
        Event::listen(MessageSending::class, fn (): bool => false);

        try {
            app(MailSender::class)->send('employee@example.com', 'お知らせ', '本文');
            $this->fail('取り消されたメールの送信が成功扱いになりました。');
        } catch (RuntimeException $exception) {
            $this->assertSame('メール送信が取り消されました。', $exception->getMessage());
        }

        $this->assertCount(0, Mail::mailer('array')->getSymfonyTransport()->messages());
    }

    public function test_branded_email_includes_sender_name_logo_and_both_body_formats(): void
    {
        config([
            'mail.default' => 'array',
            'mail.from.name' => 'メグルメ',
            'mail.brand_logo_url' => 'https://example.com/logo.png',
        ]);

        $body = "1行目\n<script>2行目</script>";
        app(MailSender::class)->sendBranded('employee@example.com', 'お知らせ', $body);

        $email = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertSame('employee@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('メグルメ', $email->getFrom()[0]->getName());
        $this->assertSame('お知らせ', $email->getSubject());
        $this->assertSame($body, $email->getTextBody());
        $this->assertStringContainsString('src="https://example.com/logo.png"', $email->getHtmlBody());
        $this->assertStringContainsString("1行目<br />\n&lt;script&gt;2行目&lt;/script&gt;", $email->getHtmlBody());
        $this->assertStringNotContainsString('<script>', $email->getHtmlBody());
    }

    public function test_branded_email_displays_the_name_without_a_public_https_logo(): void
    {
        config([
            'mail.default' => 'array',
            'mail.brand_logo_url' => 'http://localhost/logo.png',
        ]);

        app(MailSender::class)->sendBranded('employee@example.com', 'お知らせ', '本文');

        $email = Mail::mailer('array')->getSymfonyTransport()->messages()->sole()->getOriginalMessage();
        $this->assertStringContainsString('メグルメ', $email->getHtmlBody());
        $this->assertStringNotContainsString('<img', $email->getHtmlBody());
    }
}
