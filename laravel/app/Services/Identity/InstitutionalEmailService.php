<?php

declare(strict_types=1);

namespace App\Services\Identity;

use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\StaffProfile;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Throwable;

class InstitutionalEmailService
{
    public function studentDomain(): string
    {
        $configured = strtolower(trim((string) Setting::get('institutional_student_email_domain', '')));
        $clean = ltrim($configured, '@');

        return $clean !== '' ? $clean : $this->extractPrimaryDomain();
    }

    public function staffDomain(): string
    {
        $configured = strtolower(trim((string) Setting::get('institutional_staff_email_domain', '')));
        $clean = ltrim($configured, '@');

        return $clean !== '' ? $clean : $this->extractPrimaryDomain();
    }

    /**
     * Strictly generate student email as {indexnumber}@{student_domain}.
     * Example: SEA-26-SWE-0096 -> sea-26-swe-0096@smartedgetech-academy.net
     */
    public function generateStudentEmail(string $indexNumber, ?int $excludeUserId = null): string
    {
        $domain = $this->studentDomain();
        $localBase = strtolower((string) preg_replace('/[^a-zA-Z0-9._\-]/', '', trim($indexNumber)));
        if ($localBase === '') {
            $localBase = 'stu-' . strtolower(substr(bin2hex(random_bytes(3)), 0, 6));
        }

        for ($attempt = 0; $attempt < 100; $attempt++) {
            $local = $attempt === 0 ? $localBase : "{$localBase}-{$attempt}";
            $candidate = "{$local}@{$domain}";

            if (! $this->emailExists($candidate, $excludeUserId)) {
                return $candidate;
            }
        }

        return $localBase . '-' . random_int(100, 999) . '@' . $domain;
    }

    /**
     * Strictly generate staff email as {firstname}.{lastname}@{staff_domain}.
     * Example: Grace Weah -> grace.weah@smartedgetech-academy.net
     */
    public function generateStaffEmail(
        string $firstName,
        string $lastName,
        ?int $excludeUserId = null,
        ?string $excludeStaffId = null
    ): string {
        $domain = $this->staffDomain();
        $first = $this->sanitizeNameToken($firstName);
        $last = $this->sanitizeNameToken($lastName);

        if ($first === '' && $last === '') {
            $first = 'staff';
            $last = (string) random_int(100, 999);
        } elseif ($last === '') {
            $base = $first;
        } elseif ($first === '') {
            $base = $last;
        } else {
            $base = "{$first}.{$last}";
        }

        $base = $base ?? "{$first}.{$last}";

        for ($suffix = 1; $suffix <= 200; $suffix++) {
            $local = $suffix === 1 ? $base : "{$base}{$suffix}";
            $candidate = "{$local}@{$domain}";

            if (! $this->emailExists($candidate, $excludeUserId, $excludeStaffId)) {
                return $candidate;
            }
        }

        return $base . random_int(100, 999) . '@' . $domain;
    }

    /**
     * Parse a full name into [firstName, lastName] ignoring middle initials/titles.
     *
     * @return array{0: string, 1: string}
     */
    public function splitFullName(string $fullName): array
    {
        $cleaned = preg_replace('/\b(mr|mrs|ms|dr|prof|rev|hon|eng)\.?\b/i', '', trim($fullName)) ?? trim($fullName);
        $parts = array_values(array_filter(preg_split('/\s+/', trim($cleaned)) ?: []));

        if ($parts === []) {
            return ['staff', 'member'];
        }
        if (count($parts) === 1) {
            return [$parts[0], ''];
        }

        return [$parts[0], $parts[count($parts) - 1]];
    }

    /**
     * Automatically provision the real mailbox or forwarding rule on the configured domain host.
     *
     * @return array{driver: string, provisioned: bool, detail: string}
     */
    public function provisionDomainMailbox(
        string $institutionalEmail,
        string $plainPassword,
        ?string $personalEmail,
        string $fullName,
        string $accountType = 'student',
        ?int $actorUserId = null
    ): array {
        $driver = strtolower(trim((string) Setting::get('mailbox_provisioning_driver', config('smartedge.mailbox.driver', 'none'))));
        [$localPart, $domain] = array_pad(explode('@', strtolower($institutionalEmail), 2), 2, $this->studentDomain());

        $result = ['driver' => $driver, 'provisioned' => false, 'detail' => 'Portal identity created (external mailbox driver set to none).'];

        try {
            if ($driver === 'cpanel') {
                $host = trim((string) (Setting::get('mailbox_cpanel_host') ?: config('smartedge.mailbox.cpanel_host', '')));
                $cpanelUser = trim((string) (Setting::get('mailbox_cpanel_username') ?: config('smartedge.mailbox.cpanel_username', '')));
                $token = trim((string) (Setting::get('mailbox_cpanel_token') ?: config('smartedge.mailbox.cpanel_token', '')));

                if ($host !== '' && $cpanelUser !== '' && $token !== '') {
                    $endpoint = rtrim(str_starts_with($host, 'http') ? $host : "https://{$host}:2083", '/') . '/execute/Email/add_pop';
                    $resp = Http::timeout(10)
                        ->withHeaders(['Authorization' => "cpanel {$cpanelUser}:{$token}"])
                        ->asForm()
                        ->post($endpoint, [
                            'email' => $localPart,
                            'domain' => $domain,
                            'password' => $plainPassword,
                            'quota' => $accountType === 'staff' ? 1024 : 250,
                        ]);

                    $ok = $resp->successful() && (int) ($resp->json('status') ?? 0) === 1;
                    $result = [
                        'driver' => 'cpanel',
                        'provisioned' => $ok,
                        'detail' => $ok ? 'cPanel mailbox provisioned via UAPI.' : ('cPanel UAPI response: ' . substr($resp->body(), 0, 180)),
                    ];
                } else {
                    $result['detail'] = 'cPanel driver selected, awaiting host/token credentials in Settings.';
                }
            } elseif ($driver === 'cloudflare') {
                $zoneId = trim((string) (Setting::get('mailbox_cloudflare_zone_id') ?: config('smartedge.mailbox.cloudflare_zone_id', '')));
                $token = trim((string) (Setting::get('mailbox_cloudflare_token') ?: config('smartedge.mailbox.cloudflare_token', '')));

                if ($zoneId !== '' && $token !== '' && $personalEmail && filter_var($personalEmail, FILTER_VALIDATE_EMAIL)) {
                    $resp = Http::timeout(10)
                        ->withToken($token)
                        ->post("https://api.cloudflare.com/client/v4/zones/{$zoneId}/email/routing/rules", [
                            'name' => ucfirst($accountType) . " Routing: {$fullName}",
                            'enabled' => true,
                            'matchers' => [
                                ['type' => 'literal', 'field' => 'to', 'value' => $institutionalEmail],
                            ],
                            'actions' => [
                                ['type' => 'forward', 'value' => [$personalEmail]],
                            ],
                        ]);

                    $ok = $resp->successful() && (bool) ($resp->json('success') ?? false);
                    $result = [
                        'driver' => 'cloudflare',
                        'provisioned' => $ok,
                        'detail' => $ok ? "Cloudflare Email Routing forwarded to {$personalEmail}." : ('Cloudflare API response: ' . substr($resp->body(), 0, 180)),
                    ];
                } else {
                    $result['detail'] = 'Cloudflare driver requires Zone ID, API Token, and a valid destination personal email.';
                }
            } elseif ($driver === 'webhook') {
                $webhookUrl = trim((string) (Setting::get('mailbox_webhook_url') ?: config('smartedge.mailbox.webhook_url', '')));
                if ($webhookUrl !== '') {
                    $payload = [
                        'event' => 'institutional_mailbox.provision',
                        'account_type' => $accountType,
                        'institutional_email' => $institutionalEmail,
                        'local_part' => $localPart,
                        'domain' => $domain,
                        'personal_email' => $personalEmail,
                        'full_name' => $fullName,
                        'temporary_password' => $plainPassword,
                        'timestamp' => now()->toIso8601String(),
                    ];
                    $secret = (string) (config('smartedge.mailbox.webhook_secret') ?: config('app.key'));
                    $sig = hash_hmac('sha256', (string) json_encode($payload), $secret);

                    $resp = Http::timeout(10)
                        ->withHeaders(['X-SmartEdge-Signature' => $sig])
                        ->post($webhookUrl, $payload);

                    $result = [
                        'driver' => 'webhook',
                        'provisioned' => $resp->successful(),
                        'detail' => $resp->successful() ? 'Provisioning webhook delivered.' : ('Webhook HTTP ' . $resp->status()),
                    ];
                } else {
                    $result['detail'] = 'Webhook driver selected, awaiting Webhook URL in Settings.';
                }
            }
        } catch (Throwable $e) {
            report($e);
            $result = [
                'driver' => $driver,
                'provisioned' => false,
                'detail' => 'External mailbox API error: ' . $e->getMessage(),
            ];
        }

        if ($driver !== 'none') {
            AuditLog::record(
                $result['provisioned'] ? 'domain_mailbox_provisioned' : 'domain_mailbox_deferred',
                'mailbox',
                $institutionalEmail,
                [
                    'driver' => $result['driver'],
                    'account_type' => $accountType,
                    'detail' => $result['detail'],
                ],
                $actorUserId
            );
        }

        return $result;
    }

    private function extractPrimaryDomain(): string
    {
        $primary = (string) Setting::get('contact_email_primary', 'info@smartedgetech-academy.net');
        if (str_contains($primary, '@')) {
            $domain = strtolower(trim(explode('@', $primary, 2)[1]));
            if ($domain !== '') {
                return $domain;
            }
        }

        return 'smartedgetech-academy.net';
    }

    private function sanitizeNameToken(string $raw): string
    {
        $withoutTitles = preg_replace('/^(?:mr|mrs|ms|miss|dr|prof|rev|hon|eng)\.?\s+/i', '', trim($raw)) ?? trim($raw);
        $trans = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', trim($withoutTitles));
        $ascii = $trans !== false ? $trans : $withoutTitles;
        // Take first word if compound separated by space, keep alphanumeric only
        $firstWord = explode(' ', trim((string) preg_replace('/[\-\']+/', '', $ascii)))[0] ?? '';

        return strtolower((string) preg_replace('/[^a-zA-Z0-9]/', '', $firstWord));
    }

    private function emailExists(string $email, ?int $excludeUserId = null, ?string $excludeStaffId = null): bool
    {
        $lower = strtolower($email);

        $inUsers = User::query()
            ->whereRaw('LOWER(email) = ?', [$lower])
            ->when($excludeUserId, static fn ($q) => $q->where('id', '!=', $excludeUserId))
            ->exists();
        if ($inUsers) {
            return true;
        }

        $inStudents = StudentProfile::query()
            ->whereRaw('LOWER(email) = ?', [$lower])
            ->exists();
        if ($inStudents) {
            return true;
        }

        return StaffProfile::query()
            ->whereRaw('LOWER(email) = ?', [$lower])
            ->when($excludeStaffId, static fn ($q) => $q->where('staff_id', '!=', $excludeStaffId))
            ->exists();
    }
}
