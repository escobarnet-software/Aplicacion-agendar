<?php

namespace App\Filament\App\Pages;

use App\Models\ScheduleRequest;
use App\Models\Staff;
use App\Models\WorkingHour;
use App\Services\ScheduleService;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/** El profesional ve su horario y propone uno nuevo al dueño. */
class MySchedule extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Agenda';

    protected static ?string $navigationLabel = 'Mi horario';

    protected static ?string $title = 'Mi horario';

    protected static ?string $slug = 'mi-horario';

    protected static ?int $navigationSort = 40;

    protected string $view = 'filament.app.pages.my-schedule';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isProfessional() && auth()->user()->staffProfile !== null;
    }

    public function staff(): Staff
    {
        return auth()->user()->staffProfile;
    }

    public function mount(): void
    {
        $this->form->fill([
            'blocks' => $this->staff()->workingHours()->get(['day_of_week', 'starts_at', 'ends_at'])
                ->map(fn ($h) => ['day_of_week' => $h->day_of_week, 'starts_at' => substr($h->starts_at, 0, 5), 'ends_at' => substr($h->ends_at, 0, 5)])->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make('Proponer un horario')
                ->description('Su propuesta le llega al dueño del negocio. Mientras no la apruebe, se mantiene su horario actual.')
                ->schema([
                    Repeater::make('blocks')
                        ->hiddenLabel()
                        ->addActionLabel('Agregar horario')
                        ->reorderable(false)
                        ->minItems(1)
                        ->columns(3)
                        ->schema([
                            Select::make('day_of_week')->label('Día')->options(WorkingHour::DAYS)->required()->native(false),
                            TimePicker::make('starts_at')->label('Desde')->seconds(false)->required()->native(false)->minutesStep(5),
                            TimePicker::make('ends_at')->label('Hasta')->seconds(false)->required()->native(false)->minutesStep(5)->after('starts_at'),
                        ]),
                    Textarea::make('message')->label('Mensaje para el dueño (opcional)')->rows(2)->maxLength(250),
                ]),
        ]);
    }

    public function submit(): void
    {
        $data = $this->form->getState();

        try {
            app(ScheduleService::class)->propose($this->staff(), $data['blocks'], $data['message'] ?? null, auth()->user());
        } catch (\InvalidArgumentException $e) {
            Notification::make()->danger()->title('Revise su horario')->body($e->getMessage())->send();

            return;
        }

        Notification::make()->success()->title('Propuesta enviada')->body('Le avisaremos cuando el dueño la revise.')->send();
    }

    protected function getViewData(): array
    {
        $staff = $this->staff();

        return [
            'current' => ScheduleService::describe($staff->workingHours()->get()->toArray()),
            'mode' => $staff->usesBusinessHours() ? 'Horario del negocio' : 'Horario personalizado',
            'requests' => ScheduleRequest::where('staff_id', $staff->id)->latest()->limit(5)->get(),
        ];
    }
}
