<?php

namespace App\Filament\App\Pages\Auth;

use App\Enums\BusinessType;
use App\Enums\UserRole;
use App\Models\Business;
use App\Models\User;
use App\Rules\SalvadoranPhone;
use App\Services\SubscriptionService;
use App\Support\Phone;
use Filament\Auth\Pages\Register;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use SensitiveParameter;

/**
 * Registro en un solo paso: crea el negocio (con 14 días de prueba) y su dueño.
 */
class RegisterBusiness extends Register
{
    public function getTitle(): string|Htmlable
    {
        return 'Crear cuenta';
    }

    public function getHeading(): string|Htmlable|null
    {
        return 'Pruebe '.config('saas.name').' gratis por '.config('saas.trial_days').' días';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return new HtmlString('Sin tarjeta. ¿Ya tiene cuenta? '.$this->loginAction->toHtml());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Su negocio')
                ->compact()
                ->schema([
                    TextInput::make('business_name')
                        ->label('Nombre del negocio')
                        ->placeholder('Restaurante La Terraza')
                        ->required()
                        ->maxLength(120)
                        ->autofocus(),
                    Select::make('business_type')
                        ->label('Tipo de negocio')
                        ->options(BusinessType::groupedOptions())
                        ->searchable()
                        ->required()
                        ->live()
                        ->helperText(fn ($get) => ($t = BusinessType::tryFrom((string) $get('business_type')))
                            ? $t->mode()->getLabel().': '.$t->mode()->getDescription()
                            : 'Clínicas, restaurantes, hoteles, canchas, comida para llevar y más.')
                        ->native(false),
                    TextInput::make('phone')
                        ->label('WhatsApp del negocio')
                        ->prefix('+503')
                        ->placeholder('7000-1234')
                        ->tel()
                        ->required()
                        ->rule(new SalvadoranPhone),
                ]),
            Section::make('Sus datos de acceso')
                ->compact()
                ->schema([
                    $this->getNameFormComponent()->label('Su nombre'),
                    $this->getEmailFormComponent()->label('Correo electrónico'),
                    $this->getPasswordFormComponent()->label('Contraseña')
                        ->helperText('Mínimo 8 caracteres, con letras y números.'),
                    $this->getPasswordConfirmationFormComponent()->label('Repita la contraseña'),
                ]),
            Checkbox::make('terms')
                ->label(new HtmlString('Acepto los <a href="'.route('legal.terms').'" target="_blank" class="underline">términos de uso</a> y la <a href="'.route('legal.privacy').'" target="_blank" class="underline">política de privacidad</a>.'))
                ->accepted()
                ->validationMessages(['accepted' => 'Debe aceptar los términos para continuar.'])
                ->dehydrated(false),
        ]);
    }

    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        $business = Business::create([
            'name' => $data['business_name'],
            'type' => $data['business_type'],
            'phone' => Phone::normalize($data['phone']),
            'email' => $data['email'],
            'timezone' => 'America/El_Salvador',
        ]);

        app(SubscriptionService::class)->startTrial($business);

        return User::create([
            'business_id' => $business->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => Phone::normalize($data['phone']),
            'password' => $data['password'],
            'role' => UserRole::Owner,
            'email_verified_at' => config('saas.demo') ? now() : null,
        ]);
    }
}
