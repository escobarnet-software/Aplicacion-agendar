<?php

use App\Enums\UserRole;
use App\Filament\Admin\Resources\ClientAccounts\Pages\ManageClientAccounts;
use App\Filament\Admin\Resources\Users\Pages\ManageUsers;
use App\Filament\App\Pages\CompleteName;
use App\Livewire\Client\ClientAuth;
use App\Models\ClientAccount;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::create(['name' => 'Admin', 'email' => 'root@escobarnet.test', 'password' => 'password123', 'role' => UserRole::SuperAdmin, 'email_verified_at' => now()]);
    $this->client = ClientAccount::create(['name' => 'Ana Rivas', 'email' => 'ana@correo.test', 'phone' => '+50370001234', 'password' => 'password123'])->markVerified();
    $this->business = business();
    $this->owner = user($this->business, UserRole::Owner, ['email' => 'dueno@negocio.test']);
});

function asAdmin($test): void
{
    $test->actingAs($test->admin);
    Filament::setCurrentPanel('admin');
}

it('el admin restringe a un cliente por días: no entra y ve hasta cuándo; luego le quita la sanción', function () {
    asAdmin($this);
    Livewire::test(ManageClientAccounts::class)
        ->callTableAction('restrict', $this->client, ['duration' => '7', 'reason' => 'Reservas sin presentarse'])
        ->assertHasNoTableActionErrors();

    expect($this->client->fresh()->isSuspended())->toBeTrue();

    Auth::guard('web')->logout();
    Livewire::test(ClientAuth::class)->set('identifier', 'ana@correo.test')->set('password', 'password123')->call('login')
        ->assertHasErrors(['identifier']);
    expect(Auth::guard('client')->check())->toBeFalse();

    // Pasado el tiempo, vuelve a entrar solo.
    $this->travel(8)->days();
    expect($this->client->fresh()->isRestricted())->toBeFalse();
});

it('el admin banea para siempre: no puede entrar ni registrarse otra vez con el mismo correo o teléfono', function () {
    asAdmin($this);
    Livewire::test(ManageClientAccounts::class)
        ->callTableAction('ban', $this->client, ['reason' => 'Fraude'])
        ->assertHasNoTableActionErrors();

    $c = $this->client->fresh();
    expect($c->isBanned())->toBeTrue()->and($c->restrictionMessage())->toContain('permanente')->toContain('Fraude');

    Auth::guard('web')->logout();
    Livewire::test(ClientAuth::class)->set('mode', 'register')
        ->set('name', 'Ana Otra Rivas')->set('phone', '7000-1234')->set('email', 'ana@correo.test')
        ->set('password', 'clave1234')->set('password_confirmation', 'clave1234')
        ->call('register')->assertHasErrors(['email', 'phone']);

    asAdmin($this);
    Livewire::test(ManageClientAccounts::class)->callTableAction('lift', $c);
    expect($c->fresh()->isRestricted())->toBeFalse();
});

it('si ya tenía la sesión abierta, se cierra en el siguiente clic', function () {
    $this->actingAs($this->client, 'client');
    $this->get('/mi/citas')->assertOk();

    $this->client->restrictUntil(now()->addDay(), 'Prueba');
    $this->get('/mi/citas')->assertRedirect('/mi/entrar');
    expect(Auth::guard('client')->check())->toBeFalse();
});

it('el admin restringe y banea usuarios de negocios; no pueden entrar al panel y ven el motivo', function () {
    asAdmin($this);
    Livewire::test(ManageUsers::class)
        ->callTableAction('ban', $this->owner, ['reason' => 'Cuenta compartida'])
        ->assertHasNoTableActionErrors();

    expect($this->owner->fresh()->isBanned())->toBeTrue();

    auth()->logout();
    $this->actingAs($this->owner->fresh());
    $this->get('/app/'.$this->business->slug)->assertRedirect('/app/login')->assertSessionHas('restricted');
});

it('el admin elimina cuentas, pero no a sí mismo', function () {
    asAdmin($this);
    Livewire::test(ManageClientAccounts::class)->callTableAction('delete', $this->client);
    expect(ClientAccount::find($this->client->id))->toBeNull();

    Livewire::test(ManageUsers::class)->assertTableActionHidden('delete', $this->admin)
        ->callTableAction('delete', $this->owner);
    expect(User::find($this->owner->id))->toBeNull();
});

it('acciones en lote: restringir varios a la vez', function () {
    $other = ClientAccount::create(['name' => 'Luis', 'email' => 'luis@correo.test', 'phone' => '+50370009999', 'password' => 'password123']);
    asAdmin($this);

    Livewire::test(ManageClientAccounts::class)
        ->callTableBulkAction('restrictMany', [$this->client, $other], ['duration' => '3', 'reason' => 'Spam']);

    expect($this->client->fresh()->isSuspended())->toBeTrue()->and($other->fresh()->isSuspended())->toBeTrue();
    Livewire::test(ManageClientAccounts::class)->filterTable('access', 'restringido')->assertCanSeeTableRecords([$this->client, $other]);
});

it('usuarios del panel con apodo deben completar su nombre antes de seguir', function () {
    $this->owner->forceFill(['name' => 'Juanjo'])->save();
    $this->actingAs($this->owner);

    $this->get('/app/'.$this->business->slug)->assertRedirect('/app/'.$this->business->slug.'/completar-nombre');
    $this->get('/app/'.$this->business->slug.'/completar-nombre')->assertOk()->assertSee('Complete su nombre');

    Filament::setCurrentPanel('app');
    Filament::setTenant($this->business);
    Livewire::test(CompleteName::class)->fillForm(['name' => 'Juanjo'])->call('save')->assertHasFormErrors(['name']);
    Livewire::test(CompleteName::class)->fillForm(['name' => 'juan josé ramírez'])->call('save')->assertHasNoFormErrors();

    expect($this->owner->fresh()->name)->toBe('Juan José Ramírez');
    $this->get('/app/'.$this->business->slug)->assertOk();
});

it('el admin filtra clientes con nombre incompleto', function () {
    $nick = ClientAccount::create(['name' => 'Juanjo', 'email' => 'jj@correo.test', 'phone' => '+50370008888', 'password' => 'password123']);
    asAdmin($this);

    Livewire::test(ManageClientAccounts::class)->filterTable('incomplete_name')
        ->assertCanSeeTableRecords([$nick])->assertCanNotSeeTableRecords([$this->client]);
});
