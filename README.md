# Puntual — agenda de citas con recordatorios por WhatsApp

SaaS de **Escobar Net** para clínicas dentales, de estética, barberías, salones, fisioterapeutas, psicólogos y veterinarias de El Salvador.
Los clientes reservan en línea las 24 horas y reciben recordatorios por WhatsApp con botones **Confirmar** y **Cancelar**; la agenda se actualiza sola.

> **Nombre provisional.** El nombre del producto sale de `APP_NAME` en `.env` (y de `config/saas.php`). Cámbielo ahí y se actualiza en paneles, landing, correos y PWA.

## Contenido

1. [Qué incluye](#qué-incluye)
2. [Stack](#stack)
3. [Instalación local](#instalación-local)
4. [Usuarios de demostración](#usuarios-de-demostración)
5. [Configurar WhatsApp Cloud API](#configurar-whatsapp-cloud-api)
6. [Planes y pagos](#planes-y-pagos)
7. [Pruebas y calidad](#pruebas-y-calidad)
8. [Despliegue en un VPS](#despliegue-en-un-vps-ubuntu--nginx--supervisor--cron)
9. [Arquitectura](#arquitectura)

## Qué incluye

| Área | Dónde |
|---|---|
| Landing comercial con planes leídos de la base de datos | `/` |
| Registro del negocio con 14 días de prueba (sin tarjeta) y asistente de 4 pasos con enlace y QR | `/app/register` |
| Panel del negocio (Filament): agenda por profesional con arrastrar y soltar, citas, clientes con importación CSV, servicios, profesionales y horarios, feriados, equipo, WhatsApp, configuración, mi plan, reportes | `/app/{slug}` |
| Página pública de reservas (Livewire, PWA, marca del negocio) | `/r/{slug}` |
| Gestión de la cita por el cliente (confirmar, cancelar, cambiar hora) | `/c/{token}` |
| Panel de súper administrador: negocios, pagos manuales, planes editables, bitácora, MRR, negocios en riesgo, entrar como un negocio | `/admin` |
| Webhook de WhatsApp (firma verificada) | `/webhooks/whatsapp` |
| Monitor de colas (solo súper admin) | `/horizon` |

**Roles:** súper administrador, dueño, profesional (solo su agenda) y recepcionista (toda la agenda, sin configuración ni facturación).

## Stack

- PHP 8.3+, **Laravel 13**, **PostgreSQL 16** (requiere la extensión `btree_gist`, incluida en PostgreSQL)
- **Filament 5** (Livewire 4) para los paneles, Livewire + Tailwind 4 para la página pública
- Colas con Redis + Horizon (driver `database` en desarrollo), Laravel Scheduler
- Pest 4, Laravel Pint, Larastan
- `guava/calendar` (agenda), `stechstudio/filament-impersonate`, `spatie/laravel-backup`, `simplesoftwareio/simple-qrcode`

## Probarla en el celular hoy (Render, gratis)

1. Entre a [render.com](https://render.com) con su cuenta de GitHub.
2. **New → Blueprint** → elija el repositorio `Aplicacion-agendar` → **Apply**. Render crea la app y la base de datos a partir de `render.yaml`.
3. Espere a que termine el primer despliegue (10 a 15 minutos) y abra la URL `https://puntual-demo-xxxx.onrender.com` en Chrome de su Android.
4. Menú ⋮ → **Instalar app** (o *Agregar a pantalla principal*).

Es una demo: el plan gratis se duerme tras 15 minutos sin uso (la primera visita tarda unos 50 segundos en despertar), la base de datos gratis vence a los 30 días y WhatsApp está en modo simulado (`WHATSAPP_FAKE=true`).

## Cuenta del cliente: correo para entrar, código al teléfono

Al crear su cuenta el cliente da **nombre completo** (nombre y apellido; no se aceptan apodos sueltos como «Juanjo»), **WhatsApp**, **correo** y contraseña. Ya no se pide DUI. Entra con **correo y contraseña**.

Recibe **un código de 6 números en su teléfono**; hasta escribirlo no puede usar la app ni reservar. El código vence en 15 minutos, acepta 5 intentos y se puede reenviar cada 60 segundos (máximo 5 por hora). Si cambia su teléfono en «Perfil», debe confirmarlo de nuevo.

Cuentas antiguas (clientes y usuarios del panel) con un nombre incompleto deben completarlo la próxima vez que entren. En el administrador hay un filtro «Nombre incompleto».

**Cómo se envía el código al teléfono** (`App\Services\ClientVerification`):

1. **WhatsApp (recomendado, ~$0.01 por código):** desde el número de Escobar Net conectado a WhatsApp Cloud API (`WHATSAPP_PLATFORM_PHONE_NUMBER_ID`, `WHATSAPP_PLATFORM_TOKEN`) con una plantilla de categoría **Autenticación** aprobada en Meta (`WHATSAPP_TPL_CODE`, por defecto `codigo_verificacion`, con botón «Copiar código»).
2. **SMS de respaldo (~$0.10 por código):** si WhatsApp no está configurado o falla, se envía por Twilio (`TWILIO_SID`, `TWILIO_TOKEN`, `TWILIO_FROM`).
3. **Demostración** (`SAAS_DEMO=true`, `WHATSAPP_FAKE=true` y sin Twilio): no se envía nada; el código aparece en pantalla.

**Comprobantes por correo:** el cliente recibe un correo en cada paso (solicitud recibida, confirmada, cancelada; pedido recibido, confirmado, listo, cancelado). Configure SMTP (`MAIL_MAILER=smtp` y datos de Brevo, Amazon SES, Mailgun o su dominio).

## Rubros: citas, mesas, espacios, hospedaje y pedidos

Al registrarse, el negocio elige su **tipo** (33 tipos agrupados). El tipo define el **modo de reserva**; el motor es el mismo (agenda sin choques), pero cambian los pasos, las palabras y lo que se pide.

| Modo | Rubros | El cliente… | En el panel se llama |
| --- | --- | --- | --- |
| Citas | Clínicas, barberías, salones, spa, veterinarias, abogados, talleres, autolavados, tutorías, fotografía… | elige servicio, profesional y hora | Servicios / Profesionales |
| Mesas | Restaurantes, cafeterías, bares | dice cuántas personas van y la hora; se aparta **la mesa más pequeña donde caben** | Tipos de reserva / Mesas |
| Espacios | Canchas, salones de eventos, coworking, estudios | elige tarifa (1 h, 2 h…), espacio y hora | Tarifas / Espacios |
| Hospedaje | Hoteles, hostales, cabañas | elige fechas de entrada y salida y huéspedes; ve habitaciones libres y el total por noches | Tipos de habitación / Habitaciones |
| Pedidos | Comida para llevar, panaderías (y restaurantes que lo activen) | arma su pedido del menú y elige la hora para recoger (con cupo cada 15 min) | Menú / Pedidos |

El asistente de configuración inicial crea todo con ejemplos del rubro (mesas de 2, 4 y 6; habitaciones por tipo; tarifas; menú).

### Anticipos (pago antes de la reserva)

La plataforma **no cobra ni toca el dinero**: el negocio pega **su propio** enlace de pago (Wompi, N1co, su banco) o sus datos de transferencia. El cliente paga, escribe el número de comprobante y el negocio marca «Anticipo recibido» y confirma. Se activa por plan (`allows_deposits`) o el administrador lo habilita por negocio (`deposits_enabled`). Porcentaje en Configuración → Anticipos, o monto fijo por servicio.

### Planes por rubro

Cada plan tiene `modes` (rubros para los que se vende; vacío = todos), `allows_deposits` y `allows_orders`. La página de precios los muestra en pestañas por rubro y la prueba gratis arranca con el primer plan del rubro del negocio.

## Flujo de una cita y reglas contra reservas a lo loco

1. **El cliente pide** la cita en la app (`/mi`) o en la página del negocio → queda **«Esperando confirmación»** (en el panel: *Por confirmar*). Recibe por WhatsApp «Solicitud recibida».
2. **El negocio confirma o rechaza** en *Lista de citas → Por confirmar*. Al confirmar, el cliente recibe «Su cita fue confirmada». **El cliente nunca puede confirmar.**
3. Un día antes llega el recordatorio con **«Sí asistiré» / «Cancelar»**. «Sí asistiré» no cambia el estado: solo avisa al negocio que el cliente viene.
4. Lo que crea el negocio (*Nueva cita* o tocando la agenda) nace confirmado. Con **«Otra hora»** puede atender fuera del horario normal; igual se evitan choques.

El cliente entra con **su teléfono o su DUI** y su contraseña (el correo es opcional).

| Regla | Para qué sirve | Dónde se cambia |
| --- | --- | --- |
| Cuenta con DUI válido (dígito verificador) y un DUI = una cuenta, un teléfono = una cuenta | Nadie crea cuentas falsas en serie | — |
| Máximo de citas activas por cliente en cada negocio (3 por defecto) | Nadie aparta media agenda | Configuración → Reservas |
| Una cita por día en el mismo negocio | Evita apartar varias horas «por si acaso» | — |
| Máximo 3 solicitudes sin confirmar en total y 5 solicitudes por día | Frena a quien pide en todos lados | `App\Services\BookingGuard` |
| Pausa de 7 días a quien cancela 4 citas en 30 días | Frena a quien aparta y suelta horarios | `App\Services\BookingGuard` |
| Bloqueo automático tras N inasistencias (3 por defecto) y bloqueo manual | El negocio deja de recibir a quien no llega | Configuración → Reservas; Clientes → Bloquear |
| 5 claves malas = 5 minutos de espera (por cuenta y por IP) | Nadie adivina contraseñas | `App\Actions\LoginClientAccount` |
| Trampa anti-robots (campo oculto + tiempo mínimo) y límite de envíos por IP | Bloquea bots | `BookingPage::book()` |
| Candado de base de datos (`appointments_no_overlap`) | Dos personas nunca obtienen la misma hora | Migración de citas |

## App de Android para clientes

La app de teléfono es **solo para clientes** (buscar negocio, reservar, ver y cancelar citas). El panel del negocio y la administración siguen en la web.
Está en `mobile/` (Capacitor) y abre `APP_URL/mi`. GitHub Actions la compila en cada cambio de `mobile/` y publica el APK en
**Releases → «App de clientes (Android)»** (`puntual-cliente.apk`). Detalles y Play Store: [`mobile/README.md`](mobile/README.md).

## Instalación local

```bash
git clone https://github.com/escobarnet-software/Aplicacion-agendar.git puntual && cd puntual
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
```

Cree la base de datos y ajuste `DB_*` en `.env`:

```bash
sudo -u postgres psql -c "CREATE USER agenda WITH PASSWORD 'agenda';" -c "CREATE DATABASE agenda OWNER agenda;"
```

```bash
php artisan migrate --seed
php artisan storage:link
composer run dev        # servidor, cola y Vite a la vez
```

La primera migración crea la extensión `btree_gist`; si el usuario de la base de datos no puede crear extensiones, ejecútela una vez como `postgres`: `CREATE EXTENSION btree_gist;`.

## Usuarios de demostración

`php artisan migrate --seed` (en `local`, o con `SEED_DEMO=true`) crea dos negocios con datos realistas de El Salvador. Todas las contraseñas son `password`.

| Usuario | Rol | Negocio |
|---|---|---|
| `admin@escobarnet.test` | Súper administrador | — (`/admin`) |
| `duena@sonrisaplena.test` | Dueña | Clínica Dental Sonrisa Plena, San Salvador (plan Clínica, pagado) |
| `recepcion@sonrisaplena.test` | Recepcionista | Clínica Dental Sonrisa Plena |
| `jhernandez@sonrisaplena.test` | Profesional | Clínica Dental Sonrisa Plena |
| `kevin@elcortefino.test` | Dueño | Barbería El Corte Fino, Soyapango (plan Pro, en prueba) |

Páginas públicas: `/r/sonrisa-plena` y `/r/el-corte-fino`. La clínica tiene 2½ meses de historial, así que el dashboard muestra la tarjeta "citas recuperadas" con datos.

## Configurar WhatsApp Cloud API

Cada negocio conecta **su propio número**. Hay dos formas de trabajar:

**A. App de Meta de Escobar Net (recomendada).** Escobar Net tiene una app en developers.facebook.com con el producto WhatsApp y el webhook apuntando a la plataforma. Cada negocio agrega su número a una cuenta de WhatsApp Business y entrega un token permanente de usuario del sistema con acceso a ella.

**B. App propia del negocio.** El negocio crea su app; en el panel pega también su *secreto de la app* y configura el webhook con la URL y el token que le muestra la pantalla **Cuenta → WhatsApp**.

### Variables de entorno

| Variable | Qué es |
|---|---|
| `WHATSAPP_APP_SECRET` | Secreto de la app de Escobar Net (Meta → Configuración de la app → Básica). Verifica la firma `X-Hub-Signature-256` de cada evento. |
| `WHATSAPP_VERIFY_TOKEN` | Texto que usted inventa y pega en Meta al registrar el webhook. |
| `WHATSAPP_GRAPH_VERSION` | Versión de la Graph API (por defecto `v23.0`). |
| `WHATSAPP_TEMPLATE_LANGUAGE` | Idioma de las plantillas aprobadas (`es`). |
| `WHATSAPP_COST_PER_MESSAGE` | Costo estimado por mensaje de utilidad en USD, para el reporte de costos. **Revise la tarifa vigente de Meta para El Salvador.** |
| `WHATSAPP_FAKE` | `true` en desarrollo: no llama a Meta, registra el mensaje en el log. |
| `WHATSAPP_TPL_CONFIRMATION`, `WHATSAPP_TPL_REMINDER_24H`, `WHATSAPP_TPL_REMINDER_2H` | Nombres de las plantillas si los cambia. |

### Webhook

En Meta → WhatsApp → Configuración → Webhook:

- **URL de devolución de llamada:** `https://SU-DOMINIO/webhooks/whatsapp`
- **Token de verificación:** el valor de `WHATSAPP_VERIFY_TOKEN`
- **Campo suscrito:** `messages`

### Plantillas (categoría *Utilidad*, idioma Español)

1. **`confirmacion_reserva`**
   `Hola {{1}}, su cita en {{2}} quedó reservada para el {{3}} a las {{4}} ({{5}}). Si necesita cancelar o cambiar la hora, toque el botón.`
   Botón *Visitar sitio web*, URL dinámica `https://SU-DOMINIO/c/{{1}}`, texto «Gestionar mi cita».
2. **`recordatorio_24h`**
   `Hola {{1}}, le recordamos su cita en {{2}} el {{3}} a las {{4}} con {{5}}. ¿Nos confirma su asistencia?`
   Dos botones de respuesta rápida, en este orden: «Confirmar» y «Cancelar».
3. **`recordatorio_2h`**
   `Hola {{1}}, su cita en {{2}} es hoy a las {{3}}. Le esperamos en {{4}}.`

Cuando el cliente toca un botón, el webhook confirma o cancela la cita (cancelar libera el horario en la página de reservas) y le responde con un texto, que no cuesta porque está dentro de la ventana de 24 horas.

### Cómo se comporta

- Los envíos van por cola (`SendAppointmentMessage`), con 3 reintentos ante errores temporales de Meta y registro en `message_logs` (enviado, entregado, leído, fallido, bloqueado por límite, omitido).
- Si WhatsApp falla, la cita se guarda igual y el error queda registrado.
- Solo se escribe a clientes con consentimiento (se guarda la fecha).
- El scheduler revisa cada 5 minutos qué recordatorios toca enviar (24 h antes; 2 h antes si el negocio lo activa).
- Al llegar al 80 % y al 100 % del cupo mensual de mensajes se avisa al dueño por correo y en el panel.
- Para agregar SMS o correo: implemente `App\Messaging\MessagingChannel` y regístrelo en `MessagingManager`.

## Planes y pagos

- Los planes (Básico $19, Pro $35, Clínica $59) se editan en **/admin → Planes**: precio, profesionales, mensajes al mes, lo que incluye, destacado. Los cambios se ven al instante en la landing y en «Mi plan».
- En la V1 los pagos se registran a mano en **/admin → Negocios → Registrar pago** (transferencia, efectivo o tarjeta). El nuevo período empieza al terminar el vigente.
- Al vencer: 5 días de gracia con aviso y después solo lectura (no se puede crear ni editar, la página pública se pausa y no salen mensajes). Nunca se borran datos.
- Pasarela en línea a futuro (por ejemplo Wompi): implemente `App\Billing\PaymentGateway` y cambie el binding en `AppServiceProvider`.

## Pruebas y calidad

```bash
./vendor/bin/pest        # requiere PostgreSQL: usa la base agenda_test (phpunit.xml)
./vendor/bin/pint
```

Cobertura de pruebas: cálculo de disponibilidad, choques de horario (incluido el bloqueo a nivel de base de datos), aislamiento entre negocios en cada modelo, roles, página pública, webhook de WhatsApp (firma, botones, estados), envíos y límites, recordatorios programados, suscripciones y vencimiento, reportes y panel de administración.

Cree la base de pruebas una vez: `CREATE DATABASE agenda_test OWNER agenda;`.

## Despliegue en un VPS (Ubuntu + Nginx + Supervisor + cron)

Probado con Ubuntu 24.04. Reemplace `app.sudominio.com` por su dominio.

### 1. Paquetes

```bash
sudo apt update && sudo apt install -y nginx postgresql redis-server supervisor git unzip \
  php8.3-fpm php8.3-cli php8.3-pgsql php8.3-redis php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-zip php8.3-bcmath php8.3-intl php8.3-gd
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
```

### 2. Base de datos

```bash
sudo -u postgres psql -c "CREATE USER puntual WITH PASSWORD 'UNA-CLAVE-LARGA';" \
  -c "CREATE DATABASE puntual OWNER puntual;"
sudo -u postgres psql -d puntual -c "CREATE EXTENSION IF NOT EXISTS btree_gist;"
```

### 3. Código

```bash
sudo mkdir -p /var/www && sudo chown $USER:www-data /var/www
cd /var/www && git clone https://github.com/escobarnet-software/Aplicacion-agendar.git puntual && cd puntual
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate
```

En `.env` de producción: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://app.sudominio.com`, los `DB_*`, `QUEUE_CONNECTION=redis`, `CACHE_STORE=redis`, `SESSION_DRIVER=redis`, el correo SMTP (`MAIL_*`), las variables de WhatsApp con `WHATSAPP_FAKE=false`, `SUPER_ADMIN_EMAIL` y `SUPER_ADMIN_PASSWORD`.

```bash
php artisan migrate --force
php artisan db:seed --force            # planes y súper administrador (sin datos demo en producción)
php artisan storage:link
php artisan filament:upgrade
php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache
```

### 4. Nginx

`/etc/nginx/sites-available/puntual`:

```nginx
server {
    listen 80;
    server_name app.sudominio.com;
    root /var/www/puntual/public;
    index index.php;
    client_max_body_size 10m;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";
    add_header Referrer-Policy "strict-origin-when-cross-origin";

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location = /sw.js { add_header Cache-Control "no-cache"; try_files $uri =404; }
    location ~* \.(css|js|png|svg|woff2?)$ { expires 30d; access_log off; try_files $uri /index.php?$query_string; }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
```

```bash
sudo ln -s /etc/nginx/sites-available/puntual /etc/nginx/sites-enabled/ && sudo nginx -t && sudo systemctl reload nginx
sudo apt install -y certbot python3-certbot-nginx && sudo certbot --nginx -d app.sudominio.com
```

HTTPS es obligatorio: Meta solo entrega el webhook por HTTPS y la PWA solo se instala con HTTPS.

### 5. Colas con Supervisor (Horizon)

`/etc/supervisor/conf.d/puntual-horizon.conf`:

```ini
[program:puntual-horizon]
process_name=%(program_name)s
command=php /var/www/puntual/artisan horizon
user=www-data
autostart=true
autorestart=true
stopwaitsecs=3600
redirect_stderr=true
stdout_logfile=/var/www/puntual/storage/logs/horizon.log
```

```bash
sudo supervisorctl reread && sudo supervisorctl update && sudo supervisorctl start puntual-horizon
```

### 6. Scheduler con cron

```bash
sudo crontab -u www-data -e
```

```cron
* * * * * cd /var/www/puntual && php artisan schedule:run >> /dev/null 2>&1
```

Programa: recordatorios cada 5 minutos, avisos de suscripción a las 8:00, copias de seguridad de la base de datos a las 2:00 (hora de El Salvador) y limpieza semanal de trabajos fallidos.

### 7. Actualizar

```bash
cd /var/www/puntual && git pull
composer install --no-dev --optimize-autoloader && npm ci && npm run build
php artisan migrate --force && php artisan optimize && php artisan horizon:terminate
```

### Copias de seguridad

`spatie/laravel-backup` guarda un `.zip` con el volcado de PostgreSQL en `storage/app/private/<APP_NAME>` cada noche y avisa por correo si falla. Para guardarlas fuera del servidor, configure un disco S3 (o compatible) en `config/filesystems.php` y ponga `BACKUP_DISKS=local,s3`.

## Arquitectura

- **Multi-negocio en una sola base de datos.** Cada tabla de un negocio lleva `business_id`; el trait `BelongsToBusiness` agrega un Global Scope que filtra por el negocio activo (panel, página pública o job) o por el negocio del usuario. Las Policies son una segunda barrera y hay pruebas automáticas de aislamiento para cada modelo.
- **Sin dobles reservas.** `BookAppointment` reserva dentro de una transacción con bloqueo de la fila del profesional, y PostgreSQL tiene un *exclusion constraint* (`btree_gist`) que hace imposible guardar dos citas traslapadas del mismo profesional.
- **Fechas en UTC.** Todo se guarda en UTC (`StoresDatesInUtc` y una conexión de PostgreSQL que normaliza las fechas de las consultas) y se muestra en `America/El_Salvador`.
- **Disponibilidad.** `AvailabilityService`: horario del profesional (varios bloques por día) − ausencias y feriados − citas con su tiempo de preparación − anticipación mínima y horizonte máximo.
- **Lógica en Actions y Services** (`app/Actions`, `app/Services`), nunca en controladores.
- **Citas recuperadas (tasa real).** `ReportService::recovered()` compara la inasistencia de las citas con recordatorio contra las que no lo tuvieron, con el historial del propio negocio. Mientras no haya 20 citas sin recordatorio para comparar, cuenta las cancelaciones por WhatsApp con 12 horas o más de anticipación, que liberan el horario.

Seguridad: CSRF, límites de intentos en login, reservas y webhook, honeypot y trampa de tiempo en la página pública, verificación de correo, tokens de WhatsApp cifrados (`encrypted` cast), firma HMAC del webhook, bitácora de acciones de soporte.
