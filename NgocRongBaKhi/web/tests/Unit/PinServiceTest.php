<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Config;
use App\Services\PinService;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

final class PinServiceTest extends TestCase
{
    public function testIsUnlockedWhenNoPinConfigured(): void
    {
        $this->assertTrue(PinService::isUnlocked(['id' => 1, 'pin' => '', 'is_admin' => 0, 'pin_unlocked' => 0]));
        $this->assertTrue(PinService::isUnlocked(['id' => 2, 'pin' => null, 'is_admin' => 1, 'pin_unlocked' => 0]));
    }

    public function testIsUnlockedForRegularUserUsesPinUnlockedFlag(): void
    {
        $this->assertFalse(PinService::isUnlocked(['id' => 1, 'pin' => 'pbkdf2$100000$aa$bb', 'is_admin' => 0, 'pin_unlocked' => 0]));
        $this->assertTrue(PinService::isUnlocked(['id' => 1, 'pin' => 'pbkdf2$100000$aa$bb', 'is_admin' => 0, 'pin_unlocked' => 1]));
    }

    public function testUpdatePinRejectsInvalidInputsBeforeDatabase(): void
    {
        $prop = new ReflectionProperty(Config::class, 'data');
        $prop->setAccessible(true);
        $original = $prop->getValue();

        try {
            $data = Config::all();
            $data['auth']['reject_weak_pin'] = true;
            $prop->setValue(null, $data);

            $baseAccount = [
                'id' => 10,
                'username' => 'tester',
                'is_admin' => 0,
                'server_login' => -1,
                'pin' => '',
                'password' => 'secret',
            ];

            $online = array_merge($baseAccount, ['server_login' => 1]);
            $this->assertFalse(PinService::updatePin($online, '482917', '482917', '', 'secret')['ok']);

            $this->assertFalse(PinService::updatePin($baseAccount, '12345', '12345', '', 'secret')['ok']);
            $this->assertFalse(PinService::updatePin($baseAccount, '482917', '482918', '', 'secret')['ok']);
            $this->assertFalse(PinService::updatePin($baseAccount, '123456', '123456', '', 'secret')['ok']);
            $this->assertFalse(PinService::updatePin($baseAccount, '482917', '482917', '', 'wrong')['ok']);
        } finally {
            $prop->setValue(null, $original);
        }
    }

    public function testLockAndUnlockRejectWhenRegularUserOnline(): void
    {
        $account = [
            'id' => 11,
            'username' => 'online_user',
            'is_admin' => 0,
            'server_login' => 2,
            'pin' => '482917',
        ];

        $this->assertFalse(PinService::unlock($account, '482917')['ok']);
        $this->assertFalse(PinService::lock($account)['ok']);
    }
}
