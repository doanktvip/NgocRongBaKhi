<?php

namespace App\Contracts;

interface MailerInterface
{
    public function sendMail(string $toEmail, string $subject, string $htmlBody): bool;
}
