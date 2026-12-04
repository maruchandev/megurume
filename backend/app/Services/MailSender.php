<?php

namespace App\Services;

use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class MailSender
{
    public function send(string $to, string $subject, string $body): void
    {
        $this->deliver($to, $subject, $body, html: false);
    }

    public function sendHtml(string $to, string $subject, string $body): void
    {
        $this->deliver($to, $subject, $body, html: true);
    }

    private function deliver(string $to, string $subject, string $body, bool $html): void
    {
        $addressMessage = function (Message $message) use ($to, $subject): void {
            $message->to($to)->subject($subject);
        };

        $sentMessage = $html
            ? Mail::html($body, $addressMessage)
            : Mail::raw($body, $addressMessage);

        if ($sentMessage === null) {
            throw new RuntimeException('メール送信が取り消されました。');
        }
    }
}
