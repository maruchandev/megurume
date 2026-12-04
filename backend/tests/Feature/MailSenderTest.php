<?php

namespace Tests\Feature;

use App\Services\MailSender;
use Illuminate\Support\Facades\Mail;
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
}
