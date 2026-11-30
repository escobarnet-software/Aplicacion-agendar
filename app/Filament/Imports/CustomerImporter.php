<?php

namespace App\Filament\Imports;

use App\Models\Customer;
use App\Support\Phone;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;

/**
 * Importa clientes desde CSV. Columnas: nombre, telefono, email, notas.
 * Si el teléfono ya existe en el negocio, se actualizan los datos.
 */
class CustomerImporter extends Importer
{
    protected static ?string $model = Customer::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')
                ->label('Nombre')
                ->guess(['nombre', 'name', 'cliente', 'paciente'])
                ->requiredMapping()
                ->rules(['required', 'max:120']),
            ImportColumn::make('phone')
                ->label('Teléfono')
                ->guess(['telefono', 'teléfono', 'celular', 'whatsapp', 'phone'])
                ->requiredMapping()
                ->rules(['required']),
            ImportColumn::make('email')
                ->label('Correo')
                ->guess(['correo', 'email', 'e-mail'])
                ->rules(['nullable', 'email', 'max:255']),
            ImportColumn::make('notes')
                ->label('Notas')
                ->guess(['notas', 'observaciones', 'notes']),
        ];
    }

    public function resolveRecord(): Customer
    {
        $phone = Phone::normalize((string) ($this->data['phone'] ?? ''));

        if ($phone === null) {
            throw new RowImportFailedException('Teléfono inválido: debe ser un número de El Salvador de 8 dígitos.');
        }

        $this->data['phone'] = $phone;
        $businessId = $this->options['business_id'] ?? null;

        return Customer::withoutGlobalScopes()->firstOrNew([
            'business_id' => $businessId,
            'phone' => $phone,
        ]);
    }

    public static function getOptionsFormComponents(): array
    {
        return [];
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Se importaron '.Number::format($import->successful_rows).' '.str('cliente')->plural($import->successful_rows).'.';

        if ($failed = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failed).' '.str('fila')->plural($failed).' no se pudieron importar.';
        }

        return $body;
    }
}
