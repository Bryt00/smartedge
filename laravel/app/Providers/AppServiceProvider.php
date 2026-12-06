<?php

declare(strict_types=1);

namespace App\Providers;

use App\Events\ApplicantAdmitted;
use App\Events\PaymentCleared;
use App\Events\SupportTicketSubmitted;
use App\Listeners\RecordPaymentAuditTrail;
use App\Listeners\SendAdmissionOfferEmail;
use App\Listeners\SendAdmissionOfferSms;
use App\Listeners\SendPaymentReceiptSms;
use App\Listeners\SendSupportTicketAcknowledgement;
use App\Models\User;
use App\Services\Communications\Contracts\SmsGatewayInterface;
use App\Services\Communications\Gateways\AfricasTalkingSmsGateway;
use App\Services\Communications\Gateways\LogSmsGateway;
use App\Services\Communications\Gateways\TwilioSmsGateway;
use App\Services\Payments\Contracts\PaymentGatewayInterface;
use App\Services\Payments\Gateways\MtnMomoGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Inertia\Response as InertiaResponse;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(PaymentGatewayInterface::class, MtnMomoGateway::class);

        $this->app->bind(SmsGatewayInterface::class, function () {
            $driver = (string) config('services.sms.default', 'log');

            return match ($driver) {
                'africastalking' => new AfricasTalkingSmsGateway,
                'twilio' => new TwilioSmsGateway,
                default => new LogSmsGateway,
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (str_starts_with((string) config('app.url'), 'https://') || (bool) config('smartedge.security.force_https', false)) {
            URL::forceScheme('https');
        }
        Event::listen(ApplicantAdmitted::class, SendAdmissionOfferEmail::class);
        Event::listen(ApplicantAdmitted::class, SendAdmissionOfferSms::class);
        Event::listen(PaymentCleared::class, RecordPaymentAuditTrail::class);
        Event::listen(PaymentCleared::class, SendPaymentReceiptSms::class);
        Event::listen(SupportTicketSubmitted::class, SendSupportTicketAcknowledgement::class);

        Gate::before(static function (?User $user, string $ability): ?bool {
            if ($user?->hasRole('super_admin')) {
                return true;
            }

            return null;
        });

        Gate::after(static function (User $user, string $ability, ?bool $result, array $arguments = []): ?bool {
            if ($result !== null) {
                return $result;
            }

            return $user->hasPermission($ability);
        });

        InertiaResponse::macro('render', function (?Request $request = null): string {
            $content = $this->toResponse($request ?? request())->getContent();

            return str_replace([' & ', ' &"', '\/'], [' &amp; ', ' &amp;"', '/'], $content);
        });

        InertiaResponse::macro('getData', function (): array {
            $ref = new \ReflectionProperty($this, 'props');
            return (array) $ref->getValue($this);
        });

        InertiaResponse::macro('name', function (): string {
            $ref = new \ReflectionProperty($this, 'component');
            return (string) $ref->getValue($this);
        });
    }
}
