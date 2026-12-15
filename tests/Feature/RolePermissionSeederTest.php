<?php

namespace Tests\Feature;

use App\Models\BusinessCard;
use App\Models\OfficialLetter;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Regression for live access to Business Cards and Official Letters.
 *
 * Filament Shield names multi-word resources with '::' (view_any_business::card),
 * and the policies must check those exact names. The live deploy also cannot be
 * relied on to run shield:generate, so RolePermissionSeeder creates the rows itself.
 */
class RolePermissionSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_shield_named_permissions_without_shield_generate(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertDatabaseHas('permissions', ['name' => 'view_any_business::card', 'guard_name' => 'web']);
        $this->assertDatabaseHas('permissions', ['name' => 'create_official::letter', 'guard_name' => 'web']);
    }

    public function test_hr_manager_role_gets_business_card_and_official_letter_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $hrManager = Role::where('name', 'hr_manager')->where('guard_name', 'web')->firstOrFail();

        $this->assertTrue($hrManager->hasPermissionTo('view_any_business::card'));
        $this->assertTrue($hrManager->hasPermissionTo('create_business::card'));
        $this->assertTrue($hrManager->hasPermissionTo('view_any_official::letter'));
        $this->assertTrue($hrManager->hasPermissionTo('create_official::letter'));
    }

    public function test_hr_manager_user_passes_the_business_card_and_official_letter_policies(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('hr_manager');

        $this->assertTrue($user->can('viewAny', BusinessCard::class));
        $this->assertTrue($user->can('create', BusinessCard::class));
        $this->assertTrue($user->can('viewAny', OfficialLetter::class));
        $this->assertTrue($user->can('create', OfficialLetter::class));
    }

    public function test_viewer_role_can_view_but_not_create_official_letters(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('viewer');

        $this->assertTrue($user->can('viewAny', OfficialLetter::class));
        $this->assertFalse($user->can('create', OfficialLetter::class));
    }
}
