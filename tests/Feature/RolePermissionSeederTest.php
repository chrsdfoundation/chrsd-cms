<?php

namespace Tests\Feature;

use App\Models\BusinessCard;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Regression: the production deploy runs shield:generate (which only creates
 * permission rows) but never re-syncs role grants. Business Cards and Official
 * Letters were therefore invisible to HR managers on live. RolePermissionSeeder
 * is the source of role grants and must be run after shield:generate.
 */
class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_hr_manager_is_granted_business_card_and_official_letter_permissions(): void
    {
        foreach ([
            'view_any_business_card', 'view_business_card', 'create_business_card',
            'view_any_official_letter', 'view_official_letter', 'create_official_letter',
        ] as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        $this->seed(RolePermissionSeeder::class);

        $hrManager = Role::where('name', 'hr_manager')->where('guard_name', 'web')->firstOrFail();

        $this->assertTrue($hrManager->hasPermissionTo('view_any_business_card'));
        $this->assertTrue($hrManager->hasPermissionTo('view_business_card'));
        $this->assertTrue($hrManager->hasPermissionTo('view_any_official_letter'));
    }

    public function test_hr_manager_user_can_view_any_business_cards_after_sync(): void
    {
        Permission::firstOrCreate(['name' => 'view_any_business_card', 'guard_name' => 'web']);
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('hr_manager');

        $this->assertTrue($user->can('viewAny', BusinessCard::class));
    }
}
