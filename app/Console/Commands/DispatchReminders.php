<?php

namespace App\Console\Commands;

use App\Enums\AppointmentStatus;
use App\Enums\MessageTemplate;
use App\Jobs\SendAppointmentMessage;
use App\Models\Appointment;
use App\Models\Business;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('recordatorios:enviar')]
#[Description('Encola los recordatorios de WhatsApp (24 h y 2 h antes) que ya toca enviar')]
class DispatchReminders extends Command
{
    public function handle(): int
    {
        $count = $this->dispatch24h() + $this->dispatch2h();

        $this->info("Recordatorios encolados: {$count}");

        return self::SUCCESS;
    }

    /** 24 h antes (con botones Confirmar / Cancelar). Si se reservó con poca anticipación, no se manda. */
    protected function dispatch24h(): int
    {
        return $this->dispatchWhere(
            column: 'reminder_24h_sent_at',
            template: MessageTemplate::Reminder24h,
            from: now()->addHours(3),
            to: now()->addHours(24),
        );
    }

    protected function dispatch2h(): int
    {
        return $this->dispatchWhere(
            column: 'reminder_2h_sent_at',
            template: MessageTemplate::Reminder2h,
            from: now(),
            to: now()->addHours(2),
            only2hEnabled: true,
        );
    }

    protected function dispatchWhere(string $column, MessageTemplate $template, $from, $to, bool $only2hEnabled = false): int
    {
        $count = 0;

        Appointment::withoutGlobalScopes()
            // Solo se recuerdan citas que el negocio ya confirmó; una solicitud pendiente no es una cita.
            ->where('status', AppointmentStatus::Confirmed->value)
            ->whereNull($column)
            ->where('starts_at', '>', $from)
            ->where('starts_at', '<=', $to)
            // Recién reservada: ya recibió la confirmación, no saturar.
            ->where('created_at', '<=', now()->subMinutes(30))
            ->with('business')
            ->chunkById(200, function ($appointments) use ($column, $template, $only2hEnabled, &$count) {
                foreach ($appointments as $appointment) {
                    /** @var Business $business */
                    $business = $appointment->business;

                    if ($only2hEnabled && ! $business->setting('reminder_2h_enabled', true)) {
                        continue;
                    }

                    // Marcar antes de encolar evita duplicados si el comando corre dos veces.
                    $updated = Appointment::withoutGlobalScopes()
                        ->whereKey($appointment->id)
                        ->whereNull($column)
                        ->update([$column => now()]);

                    if ($updated) {
                        SendAppointmentMessage::dispatch($appointment->id, $template);
                        $count++;
                    }
                }
            });

        return $count;
    }
}
