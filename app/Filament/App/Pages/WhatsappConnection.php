<?php

namespace App\Filament\App\Pages;

use App\Messaging\WhatsAppCloudChannel;
use App\Models\Business;
use App\Models\WhatsappAccount;
use App\Services\AuditLogger;
use App\Services\PlanLimitService;
use App\Support\WebhookToken;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Validation\Rule;
use UnitEnum;

class WhatsappConnection extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static string|UnitEnum|null $navigationGroup = 'Cuenta';

    protected static ?string $navigationLabel = 'WhatsApp';

    protected static ?string $title = 'Conectar WhatsApp';

    protected static ?string $slug = 'whatsapp';

    protected static ?int $navigationSort = 15;

    protected string $view = 'filament.app.pages.whatsapp-connection';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public function getAccount(): ?WhatsappAccount
    {
        return WhatsappAccount::where('business_id', Filament::getTenant()->getKey())->first();
    }

    public function mount(): void
    {
        $account = $this->getAccount();

        $this->form->fill([
            'phone_number_id' => $account?->phone_number_id,
            'waba_id' => $account?->waba_id,
            'template_language' => $account?->template_language ?? config('whatsapp.default_language'),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        $account = $this->getAccount();

        return $schema->statePath('data')->components([
            Section::make('Datos de su número en Meta')
                ->description('Los encuentra en developers.facebook.com → su app → WhatsApp → Configuración de la API.')
                ->columns(['default' => 1, 'md' => 2])
                ->schema([
                    TextInput::make('phone_number_id')
                        ->label('Identificador del número de teléfono')
                        ->placeholder('123456789012345')
                        ->required()
                        ->numeric()
                        ->rule(Rule::unique('whatsapp_accounts', 'phone_number_id')->ignore($account?->id))
                        ->validationMessages(['unique' => 'Ese número ya está conectado a otro negocio.']),
                    TextInput::make('waba_id')
                        ->label('Identificador de la cuenta de WhatsApp Business')
                        ->placeholder('109876543210987')
                        ->numeric(),
                    TextInput::make('access_token')
                        ->label('Token de acceso permanente')
                        ->password()
                        ->revealable()
                        ->required(! $account)
                        ->placeholder($account ? '•••••••• (guardado; escriba uno nuevo para reemplazarlo)' : 'EAAG…')
                        ->helperText('Use un token de usuario del sistema, no el temporal de 24 horas. Se guarda cifrado.')
                        ->columnSpanFull(),
                    Select::make('template_language')
                        ->label('Idioma de las plantillas')
                        ->options(['es' => 'Español (es)', 'es_MX' => 'Español México (es_MX)', 'es_ES' => 'Español España (es_ES)'])
                        ->required()
                        ->native(false),
                    TextInput::make('app_secret')
                        ->label('Secreto de su app de Meta (solo si usa su propia app)')
                        ->password()
                        ->revealable()
                        ->helperText('Déjelo vacío si Escobar Net administra la app.'),
                ]),
        ]);
    }

    public function connect(): void
    {
        $data = $this->form->getState();
        /** @var Business $business */
        $business = Filament::getTenant();
        $account = $this->getAccount() ?? new WhatsappAccount(['business_id' => $business->id]);
        $token = filled($data['access_token'] ?? null) ? $data['access_token'] : $account->access_token;

        $check = app(WhatsAppCloudChannel::class)->verifyCredentials($data['phone_number_id'], (string) $token);

        $account->fill([
            'phone_number_id' => $data['phone_number_id'],
            'waba_id' => $data['waba_id'] ?? null,
            'template_language' => $data['template_language'],
            'access_token' => $token,
        ]);

        if (filled($data['app_secret'] ?? null)) {
            $account->app_secret = $data['app_secret'];
        }

        if ($check['ok']) {
            $account->fill([
                'status' => WhatsappAccount::STATUS_CONNECTED,
                'display_phone' => $check['display_phone'] ?? null,
                'verified_at' => now(),
                'last_error' => null,
            ]);
        } else {
            $account->fill(['status' => WhatsappAccount::STATUS_ERROR, 'last_error' => $check['error']]);
        }

        $account->business_id = $business->id;
        $account->save();

        app(AuditLogger::class)->log('whatsapp.conectar', $account, ['resultado' => $check['ok'] ? 'ok' : 'error'], $business);

        $this->data['access_token'] = null;
        $this->data['app_secret'] = null;

        $check['ok']
            ? Notification::make()->success()->title('¡WhatsApp conectado!')->body('Desde ahora sus clientes recibirán confirmaciones y recordatorios.')->send()
            : Notification::make()->danger()->title('No pudimos conectar')->body($check['error'])->persistent()->send();
    }

    public function disconnectAction(): Action
    {
        return Action::make('disconnect')
            ->label('Desconectar')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalDescription('Dejarán de enviarse confirmaciones y recordatorios. Las citas siguen funcionando.')
            ->visible(fn () => $this->getAccount() !== null)
            ->action(function () {
                $this->getAccount()?->delete();
                app(AuditLogger::class)->log('whatsapp.desconectar', Filament::getTenant());
                $this->mount();
                Notification::make()->success()->title('WhatsApp desconectado')->send();
            });
    }

    public function getUsage(): array
    {
        $business = Filament::getTenant();
        $limits = app(PlanLimitService::class);

        return ['used' => $limits->messagesUsed($business), 'limit' => $limits->messageLimit($business)];
    }

    public function getWebhookInfo(): array
    {
        return [
            'url' => route('webhooks.whatsapp'),
            'token' => WebhookToken::for(Filament::getTenant()),
        ];
    }
}
