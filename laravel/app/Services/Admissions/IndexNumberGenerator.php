<?php

declare(strict_types=1);

namespace App\Services\Admissions;

use App\Models\Application;
use App\Models\Program;
use App\Models\Setting;
use App\Models\StudentProfile;

class IndexNumberGenerator
{
    public const FORMAT_PROGRAM_HYPHEN = 'program_hyphen';
    public const FORMAT_NUMERIC_POLY = 'numeric_polytechnic';
    public const FORMAT_COHORT_SCHEDULE = 'cohort_schedule';
    public const FORMAT_CLASSIC_SERIAL = 'classic_serial';
    public const FORMAT_COMPACT_CHECK = 'compact_check';

    /**
     * Catalog of supported institutional index number formats with examples and rationale.
     *
     * @return array<int, array<string, string>>
     */
    public static function availableFormats(): array
    {
        $yr = date('Y');
        $yy = date('y');

        return [
            [
                'key' => self::FORMAT_PROGRAM_HYPHEN,
                'name' => 'Program-Scoped Hyphenated (Recommended)',
                'formula' => 'SEA-{YY}-{PROG}-{SEQ4}',
                'example' => "SEA-{$yy}-SWE-0042",
                'description' => 'Identifies academy, intake year, and department acronym at a glance; URL-safe and MoMo-friendly.',
            ],
            [
                'key' => self::FORMAT_NUMERIC_POLY,
                'name' => '10-Digit University / Polytechnic Numeric',
                'formula' => '{YYYY}{DEPT_NO}{SEQ4}',
                'example' => "{$yr}010042",
                'description' => 'Purely numeric 10-digit index ideal for USSD (*156#) Mobile Money menus and exam sheets.',
            ],
            [
                'key' => self::FORMAT_COHORT_SCHEDULE,
                'name' => 'Schedule & Intake Track Format',
                'formula' => 'SEA-{YYYY}-{SHIFT}-{SEQ4}',
                'example' => "SEA-{$yr}-DAY-0042",
                'description' => 'Embeds daily study shift (DAY / EVE / WKD) for rapid campus security and lab roster checks.',
            ],
            [
                'key' => self::FORMAT_CLASSIC_SERIAL,
                'name' => 'Program-Agnostic Institutional Serial',
                'formula' => 'SEA-STU-{YYYY}-{SEQ5}',
                'example' => "SEA-STU-{$yr}-00042",
                'description' => 'Remains neutral even if a student transfers across programs or enrolls in multiple tracks.',
            ],
            [
                'key' => self::FORMAT_COMPACT_CHECK,
                'name' => 'Compact Alphanumeric + Check Character',
                'formula' => 'SE{YY}{PROG}{SEQ3}{CHK}',
                'example' => "SE{$yy}SWE042K",
                'description' => 'Compact hyphen-free ID with a Modulo-36 check digit to catch typing mistakes on forms.',
            ],
        ];
    }

    /**
     * Generate a guaranteed unique Student Index Number for an application.
     */
    public function generate(Application $application, ?string $formatOverride = null): string
    {
        $format = $formatOverride ?: (string) Setting::get('index_number_format', self::FORMAT_PROGRAM_HYPHEN);
        $validKeys = array_column(self::availableFormats(), 'key');
        if (! in_array($format, $validKeys, true)) {
            $format = self::FORMAT_PROGRAM_HYPHEN;
        }

        $yearFull = now()->format('Y');
        $yearShort = now()->format('y');
        [$programCode, $deptDigits] = $this->resolveProgramCodes($application);
        $shiftCode = $this->resolveShiftCode($application->study_schedule);

        $baseSeq = max(
            (int) $application->id,
            StudentProfile::query()->count() + 1
        );

        for ($offset = 0; $offset < 5000; $offset++) {
            $seq = $baseSeq + $offset;
            $candidate = match ($format) {
                self::FORMAT_NUMERIC_POLY => $yearFull . $deptDigits . str_pad((string) ($seq % 10000), 4, '0', STR_PAD_LEFT),
                self::FORMAT_COHORT_SCHEDULE => "SEA-{$yearFull}-{$shiftCode}-" . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
                self::FORMAT_CLASSIC_SERIAL => "SEA-STU-{$yearFull}-" . str_pad((string) $seq, 5, '0', STR_PAD_LEFT),
                self::FORMAT_COMPACT_CHECK => $this->buildCompactWithCheck("SE{$yearShort}{$programCode}" . str_pad((string) ($seq % 1000), 3, '0', STR_PAD_LEFT)),
                default => "SEA-{$yearShort}-{$programCode}-" . str_pad((string) $seq, 4, '0', STR_PAD_LEFT),
            };

            $exists = StudentProfile::query()
                ->whereRaw('UPPER(student_number) = ?', [strtoupper($candidate)])
                ->exists();

            if (! $exists) {
                return $candidate;
            }
        }

        return "SEA-{$yearShort}-{$programCode}-" . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function resolveProgramCodes(Application $application): array
    {
        $programName = trim((string) $application->program_name);
        if ($programName === '' && $application->program_id) {
            $prog = Program::query()->find($application->program_id);
            $programName = trim((string) ($prog?->name ?? ''));
        }

        // If multiple courses were comma-joined, inspect the primary (first) program name
        if (str_contains($programName, ',')) {
            $programName = trim(explode(',', $programName)[0]);
        }

        $catalog = [
            'Software Engineering' => ['SWE', '01'],
            'Web Development' => ['WD', '02'],
            'IT Network System Administration' => ['NET', '03'],
            'Low Voltage Cabling' => ['LVC', '04'],
            'Database Systems & Data Analytics' => ['DATA', '05'],
            'Digital Foundations & Career Launch' => ['FND', '06'],
            'Cybersecurity' => ['CYB', '07'],
            'Hardware & Maintenance' => ['HW', '08'],
            'Artificial Intelligence & Productivity' => ['AI', '09'],
        ];

        foreach ($catalog as $name => $pair) {
            if (strcasecmp($programName, $name) === 0 || ($programName !== '' && stripos($programName, $name) !== false)) {
                return $pair;
            }
        }

        if ($programName !== '') {
            $words = preg_split('/[\s&+\-_]+/', $programName) ?: [];
            $stopWords = ['and', 'or', 'the', 'of', 'for', 'in', '&'];
            $initials = '';
            foreach ($words as $w) {
                if (! in_array(strtolower($w), $stopWords, true) && $w !== '') {
                    $initials .= strtoupper($w[0]);
                }
            }
            $acronym = strlen($initials) >= 2
                ? substr($initials, 0, 4)
                : strtoupper(substr((string) preg_replace('/[^A-Za-z]/', '', $programName), 0, 3));
            $deptNo = str_pad((string) ((abs(crc32(strtolower($programName))) % 89) + 10), 2, '0', STR_PAD_LEFT);

            return [$acronym ?: 'GEN', $deptNo];
        }

        return ['GEN', '10'];
    }

    private function resolveShiftCode(?string $studySchedule): string
    {
        $sched = strtoupper(trim((string) $studySchedule));
        $map = [
            'DAY' => 'DAY',
            'DAY INTENSIVE' => 'DAY',
            'MORNING' => 'DAY',
            'EVENING' => 'EVE',
            'EVENING TRACK' => 'EVE',
            'NIGHT' => 'EVE',
            'WEEKEND' => 'WKD',
            'WEEKENDS' => 'WKD',
            'SATURDAY' => 'WKD',
            'ONLINE' => 'ONL',
            'HYBRID' => 'HYB',
        ];

        return $map[$sched] ?? 'DAY';
    }

    private function buildCompactWithCheck(string $stem): string
    {
        $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $clean = strtoupper((string) preg_replace('/[^A-Z0-9]/', '', $stem));
        $sum = 0;
        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos($alphabet, $clean[$i]);
            $val = $pos === false ? 0 : $pos;
            $weight = ($i % 2 === 0) ? 2 : 1;
            $prod = $val * $weight;
            $sum += intdiv($prod, 36) + ($prod % 36);
        }
        $checkIdx = (36 - ($sum % 36)) % 36;

        return $clean . $alphabet[$checkIdx];
    }
}
