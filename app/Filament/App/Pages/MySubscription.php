<?php

namespace App\Filament\App\Pages;

use App\Models\MessageCredit;
use App\Models\MessagePack;
use App\Models\Plan;
use App\Models\SubscriptionPayment;
use App\Services\PlanLimitService;
use App\Services\SubscriptionService;
use App\Support\Phone;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class MySubscription extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Cuenta';

    protected static ?string $navigationLabel = 'Mi plan';

    protected static ?string $title = 'Mi plan';

    protected static ?string $slug = 'mi-plan';

    protected static ?int $navigationSort = 30;

    protected string $view = 'filament.app.pages.my-subscription';

    public static function canAccess(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    protected function getViewData(): array
    {
        $business = Filament::getTenant()->load('plan');
        $subscriptions = app(SubscriptionService::class);
        $limits = app(PlanLimitService::class);

        return [
            'business' => $business,
            'state' => $subscriptions->state($business),
            'endsAt' => $subscriptions->accessEndsAt($business),
            'daysLeft' => $subscriptions->daysLeft($business),
            'plans' => Plan::where('is_active', true)->orderBy('sort_order')->get(),
            'messagesUsed' => $limits->messagesUsed($business),
            'staffUsed' => $limits->activeStaffCount($business),
            'staffLimit' => $limits->staffLimit($business),
            'extraStaffPrice' => $limits->extraStaffPrice($business),
            'monthlyTotal' => $limits->monthlyTotal($business),
            'creditBalance' => $limits->creditBalance($business),
            'credits' => MessageCredit::usable()->orderBy('expires_at')->get(),
            'packs' => MessagePack::where('is_active', true)->orderBy('sort_order')->get(),
            'payments' => SubscriptionPayment::with('plan')->latest('period_end')->limit(12)->get(),
            'supportWhatsapp' => Phone::forWhatsapp(config('saas.support_whatsapp')),
            'paymentInstructions' => config('saas.payment_instructions'),
        ];
    }
}
