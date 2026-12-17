<?php

namespace Tests\Unit;

use App\Enums\UserRole;
use PHPUnit\Framework\TestCase;

class UserRoleTest extends TestCase
{
    public function test_user_role_panel_access_matches_permissions(): void
    {
        $this->assertTrue(UserRole::Admin->canAccessPanel());
        $this->assertTrue(UserRole::Editor->canAccessPanel());
        $this->assertFalse(UserRole::Viewer->canAccessPanel());
    }

    public function test_user_role_labels_are_human_readable(): void
    {
        $this->assertSame('Administrator', UserRole::Admin->label());
        $this->assertSame('Editor', UserRole::Editor->label());
        $this->assertSame('Viewer', UserRole::Viewer->label());
    }
}
