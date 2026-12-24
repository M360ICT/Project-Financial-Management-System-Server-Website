<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use App\Models\User;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_user_role_enum_values_and_labels_are_consistent(): void
    {
        $this->assertSame('admin', UserRole::Admin->value);
        $this->assertSame('accountant', UserRole::Accountant->value);
        $this->assertSame('Admin', UserRole::Admin->label());
        $this->assertSame('Accountant', UserRole::Accountant->label());
        $this->assertSame(['admin', 'accountant'], UserRole::values());
    }

    public function test_user_role_helper_methods_identify_admin_and_accountant(): void
    {
        $admin = new User(['role' => UserRole::Admin]);
        $accountant = new User(['role' => UserRole::Accountant]);

        $this->assertInstanceOf(UserRole::class, $admin->role);
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isAccountant());

        $this->assertInstanceOf(UserRole::class, $accountant->role);
        $this->assertTrue($accountant->isAccountant());
        $this->assertFalse($accountant->isAdmin());
    }
}
