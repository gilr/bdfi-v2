<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\UserResource\Pages\CreateUser;
use App\Filament\Resources\UserResource\Pages\EditUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/** Fiche d'un inscrit dans Filament : rôle et mot de passe */
class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
    }

    public function test_role_is_changed_without_password_and_nothing_else_is_lost(): void
    {
        $user = User::factory()->role(UserRole::USER)->create();
        $user->forceFill(['password' => Hash::make('ancien-secret'), 'two_factor_secret' => 'abc', 'two_factor_recovery_codes' => 'def'])->save();

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['role' => UserRole::MEMBER->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $user = User::find($user->id);
        $this->assertSame(UserRole::MEMBER, $user->role);
        $this->assertTrue(Hash::check('ancien-secret', $user->password));
        $this->assertSame('abc', $user->two_factor_secret);
        $this->assertSame('def', $user->two_factor_recovery_codes);
    }

    public function test_a_new_password_is_stored_hashed(): void
    {
        $user = User::factory()->role(UserRole::USER)->create();

        Livewire::test(EditUser::class, ['record' => $user->getRouteKey()])
            ->fillForm(['password' => 'nouveau-secret'])->call('save')->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('nouveau-secret', User::find($user->id)->password));
    }

    public function test_password_is_still_required_to_create_a_user(): void
    {
        $form = ['name' => 'Nouveau', 'email' => 'nouveau@example.test', 'role' => UserRole::USER->value];

        Livewire::test(CreateUser::class)->fillForm($form)->call('create')->assertHasFormErrors(['password' => 'required']);
        Livewire::test(CreateUser::class)->fillForm($form + ['password' => 'mon-secret'])->call('create')->assertHasNoFormErrors();
        $this->assertTrue(Hash::check('mon-secret', User::firstWhere('email', 'nouveau@example.test')->password));
    }

    public function test_only_a_system_administrator_gives_or_removes_that_role(): void
    {
        $user = User::factory()->role(UserRole::USER)->create();
        $other = User::factory()->role(UserRole::SYSADMIN)->create();
        $edit = fn (User $record) => Livewire::test(EditUser::class, ['record' => $record->getRouteKey()]);

        $admin = User::factory()->role(UserRole::ADMIN)->create();
        $this->actingAs($admin);
        foreach ([$user, $admin] as $record) {
            $edit($record)->fillForm(['role' => UserRole::SYSADMIN->value])->call('save')->assertHasFormErrors(['role']);
        }
        $this->assertSame(UserRole::USER, $user->fresh()->role);
        $this->assertSame(UserRole::ADMIN, $admin->fresh()->role);
        $edit($user)->fillForm(['role' => UserRole::ADMIN->value])->call('save')->assertHasNoFormErrors();
        $this->assertSame(UserRole::ADMIN, $user->fresh()->role);
        $edit($other)->assertForbidden();
        $this->assertFalse($admin->can('delete', $other));
        $this->assertTrue($admin->can('delete', $user));

        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
        $edit($user)->fillForm(['role' => UserRole::SYSADMIN->value])->call('save')->assertHasNoFormErrors();
        $this->assertSame(UserRole::SYSADMIN, $user->fresh()->role);
        $edit($other)->fillForm(['role' => UserRole::MEMBER->value])->call('save')->assertHasNoFormErrors();
        $this->assertSame(UserRole::MEMBER, $other->fresh()->role);
    }
}
