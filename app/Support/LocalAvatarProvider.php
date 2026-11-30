<?php

namespace App\Support;

use Filament\AvatarProviders\Contracts\AvatarProvider;
use Filament\Facades\Filament;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;

/** Avatares con iniciales generados en el servidor: no se envían nombres a terceros. */
class LocalAvatarProvider implements AvatarProvider
{
    public function get(Model|Authenticatable $record): string
    {
        $name = $record instanceof Model ? Filament::getNameForDefaultAvatar($record) : 'Usuario';

        return Avatar::dataUri($name, '#1D4ED8');
    }
}
