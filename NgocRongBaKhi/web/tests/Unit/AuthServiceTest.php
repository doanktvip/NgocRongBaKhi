<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Services\AuthService;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class AuthServiceTest extends TestCase
{
    public function testHashAndVerifyPbkdf2Password(): void
    {
        $password = 'StrongPass!123';
        $hash = AuthService::hashPassword($password);

        $this->assertStringStartsWith('pbkdf2$', $hash);
        $this->assertTrue(AuthService::isHashed($hash));
        $this->assertFalse(AuthService::needsRehash($hash));
        $this->assertTrue(AuthService::verifyPassword($password, $hash));
        $this->assertFalse(AuthService::verifyPassword('WrongPass!123', $hash));
    }

    public function testVerifyBcryptPasswordAndNeedsRehash(): void
    {
        $password = 'LegacyBcrypt99';
        $bcrypt = password_hash($password, PASSWORD_BCRYPT);

        $this->assertTrue(AuthService::isHashed($bcrypt));
        $this->assertTrue(AuthService::needsRehash($bcrypt));
        $this->assertTrue(AuthService::verifyPassword($password, $bcrypt));
        $this->assertFalse(AuthService::verifyPassword('OtherPass', $bcrypt));
    }

    public function testVerifyPlaintextLegacyPasswordAndNeedsRehash(): void
    {
        $this->assertFalse(AuthService::isHashed('123456'));
        $this->assertTrue(AuthService::needsRehash('123456'));
        $this->assertTrue(AuthService::verifyPassword('123456', '123456'));
        $this->assertFalse(AuthService::verifyPassword('654321', '123456'));
    }

    public function testRejectMalformedPbkdf2Formats(): void
    {
        $this->assertFalse(AuthService::verifyPassword('secret', 'pbkdf2$invalid'));
        $this->assertFalse(AuthService::verifyPassword('secret', 'pbkdf2$100$salt$' . str_repeat('a', 64)));
        $this->assertFalse(AuthService::verifyPassword('secret', 'pbkdf2$100000$$' . str_repeat('a', 64)));
        $this->assertFalse(AuthService::verifyPassword('secret', 'pbkdf2$100000$0123456789abcdef$short'));
        $this->assertFalse(AuthService::verifyPassword('secret', 'pbkdf2$100000$0123456789abcdef$' . str_repeat('z', 64)));
        $this->assertTrue(AuthService::needsRehash('pbkdf2$100000$salt$short'));
    }

    public function testIsWeakPinDetectsPatternsWhenEnabled(): void
    {
        $prop = new ReflectionProperty(Config::class, 'data');
        $prop->setAccessible(true);
        $original = $prop->getValue();

        try {
            $data = Config::all();
            $data['auth']['reject_weak_pin'] = true;
            $prop->setValue(null, $data);

            $this->assertTrue(AuthService::isWeakPin('000000'));
            $this->assertTrue(AuthService::isWeakPin('111222'));
            $this->assertTrue(AuthService::isWeakPin('121212'));
            $this->assertTrue(AuthService::isWeakPin('123123'));
            $this->assertTrue(AuthService::isWeakPin('112233'));
            $this->assertTrue(AuthService::isWeakPin('123321'));
            $this->assertTrue(AuthService::isWeakPin('012345'));
            $this->assertTrue(AuthService::isWeakPin('987654'));
            $this->assertFalse(AuthService::isWeakPin('482917'));

            $data['auth']['reject_weak_pin'] = false;
            $prop->setValue(null, $data);
            $this->assertFalse(AuthService::isWeakPin('123456'));
        } finally {
            $prop->setValue(null, $original);
        }
    }
}
