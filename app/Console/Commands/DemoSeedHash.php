<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Guarda/lee la huella de los seeders para no volver a sembrar en cada arranque del servidor. */
class DemoSeedHash extends Command
{
    protected $signature = 'demo:seed-hash {hash?}';

    protected $description = 'Lee o guarda la huella de los datos de demostración ya cargados';

    public function handle(): int
    {
        if (! Schema::hasTable('cache')) {
            return self::SUCCESS;
        }

        $key = 'demo_seed_hash';

        if ($hash = $this->argument('hash')) {
            DB::table('cache')->upsert([['key' => $key, 'value' => $hash, 'expiration' => 2147483647]], ['key'], ['value', 'expiration']);

            return self::SUCCESS;
        }

        $this->line((string) DB::table('cache')->where('key', $key)->value('value'));

        return self::SUCCESS;
    }
}
