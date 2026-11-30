<?php

use Illuminate\Support\Facades\Schedule;

// Recordatorios de WhatsApp (24 h y 2 h antes): revisa cada 5 minutos.
Schedule::command('recordatorios:enviar')->everyFiveMinutes()->withoutOverlapping()->onOneServer();

// Avisos de suscripción por vencer.
Schedule::command('suscripciones:avisar')->dailyAt('08:00')->timezone('America/El_Salvador')->onOneServer();

// Copias de seguridad diarias de la base de datos (spatie/laravel-backup).
Schedule::command('backup:clean')->dailyAt('01:30')->timezone('America/El_Salvador');
Schedule::command('backup:run --only-db')->dailyAt('02:00')->timezone('America/El_Salvador');
Schedule::command('backup:monitor')->dailyAt('09:00')->timezone('America/El_Salvador');

// Limpieza de trabajos fallidos viejos.
Schedule::command('queue:prune-failed --hours=720')->weekly();
