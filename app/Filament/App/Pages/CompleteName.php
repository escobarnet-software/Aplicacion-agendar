<?php

namespace App\Filament\App\Pages;

use App\Rules\ValidFullName;
use App\Support\FullName;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Usuarios con apodo o nombre incompleto: deben escribir su nombre completo antes de seguir. */
class CompleteName extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'completar-nombre';

    protected static ?string $title = 'Complete su nombre';

    protected string $view = 'filament.app.pages.complete-name';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['name' => auth()->user()->name]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make()
                ->description('Para seguir usando el panel necesitamos su nombre y apellido reales (sin apodos). Así su equipo y sus clientes saben quién es.')
                ->schema([
                    TextInput::make('name')->label('Nombre completo')->placeholder('Nombre y apellido')
                        ->helperText('Ej.: Juan José Pérez López.')
                        ->required()->maxLength(120)->rule(new ValidFullName)->autofocus(),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        auth()->user()->forceFill(['name' => FullName::normalize($data['name'])])->save();

        Notification::make()->success()->title('Gracias, su nombre quedó guardado.')->send();
        $this->redirect(Dashboard::getUrl());
    }
}
