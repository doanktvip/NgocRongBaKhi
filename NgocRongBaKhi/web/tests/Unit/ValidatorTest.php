<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Core\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testPassesWithValidRules(): void
    {
        $validator = Validator::make([
            'username' => 'player_01',
            'email' => 'player@example.com',
            'age' => '20',
            'role' => 'user',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], [
            'username' => 'required|alpha_num|min:4|max:20',
            'email' => 'required|email',
            'age' => 'required|int|min:18|max:99',
            'role' => 'in:user,mod',
            'password' => 'required|min:6|confirmed',
        ]);

        $this->assertTrue($validator->passes());
        $this->assertFalse($validator->fails());
        $this->assertSame([], $validator->errors());
    }

    public function testFailsOnInvalidAndBoundaryInputs(): void
    {
        $validator = Validator::make([
            'username' => 'a!',
            'email' => 'not-an-email',
            'age' => '15',
            'code' => 'abc',
            'role' => 'admin',
            'password' => 'secret123',
            'password_confirmation' => 'mismatch',
        ], [
            'username' => 'required|alpha_num|min:4',
            'email' => 'email',
            'age' => 'int|min:18',
            'code' => 'regex:/^\d{6}$/',
            'role' => 'in:user,mod',
            'password' => 'confirmed',
        ], [
            'username' => 'Tên đăng nhập',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertNotNull($validator->first('username'));
        $this->assertNotNull($validator->first('email'));
        $this->assertNotNull($validator->first('age'));
        $this->assertNotNull($validator->first('code'));
        $this->assertNotNull($validator->first('role'));
        $this->assertNotNull($validator->first('password'));
    }

    public function testRejectsArrayValuesForScalarRules(): void
    {
        $validator = Validator::make([
            'email' => ['a@b.com'],
            'age' => ['20'],
            'name' => ['abc'],
        ], [
            'email' => 'email',
            'age' => 'int',
            'name' => 'min:2|max:10',
        ]);

        $this->assertTrue($validator->fails());
        $this->assertCount(3, $validator->errors());
    }
}
