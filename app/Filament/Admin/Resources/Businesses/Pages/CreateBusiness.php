<?php

namespace App\Filament\Admin\Resources\Businesses\Pages;

use App\Enums\UserRole;
use App\Filament\Admin\Resources\Businesses\BusinessResource;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SubscriptionService;
use Filament\Resources\Pages\CreateRecord;

/** Escobar Net da de alta un negocio con su dueño (por ejemplo, tras una venta en persona). */
class CreateBusiness extends CreateRecord
{
    protected static string $resource = BusinessResource::class;

    protected function afterCreate(): void
    {
        $state = $this->form->getRawState();

        if (! $this->record->trial_ends_at && ! $this->record->current_period_ends_at) {
            app(SubscriptionService::class)->startTrial($this->record);
        }

        User::create([
            'business_id' => $this->record->id,
            'name' => $state['owner_name'],
            'email' => $state['owner_email'],
            'password' => $state['owner_password'],
            'role' => UserRole::Owner,
            'email_verified_at' => now(),
        ]);

        app(AuditLogger::class)->log('negocio.creado_por_admin', $this->record, ['dueño' => $state['owner_email']], $this->record);
    }
}
