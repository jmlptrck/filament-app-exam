<?php

namespace Tests\Unit;

use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserPrivacyTest extends TestCase
{
    public function test_account_secrets_are_excluded_from_serialized_user_data(): void
    {
        $user = new User;
        $user->setRawAttributes(['name' => 'Mara', 'password' => 'private', 'remember_token' => 'session-secret']);
        $this->assertSame(['name' => 'Mara'], $user->toArray());
    }
}
