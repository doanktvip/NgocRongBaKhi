<?php

namespace App\Contracts;

interface MailerInterface
{
    public static function send(string $toEmail, string $subject, string $htmlBody): bool;
}
