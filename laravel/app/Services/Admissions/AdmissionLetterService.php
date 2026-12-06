<?php

declare(strict_types=1);

namespace App\Services\Admissions;

use App\Models\Application;
use App\Models\FinanceRecord;
use App\Models\Setting;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class AdmissionLetterService
{
    public const TEMPLATE_DISK = 'local';
    public const TEMPLATE_DIR = 'templates/admission_letter';

    /**
     * Supported dynamic placeholders for uploaded .docx / .html / .txt templates and the built-in PDF generator.
     *
     * @return array<int, array{token: string, description: string, sample: string}>
     */
    public static function supportedPlaceholders(): array
    {
        return [
            ['token' => '{{student_name}}', 'description' => 'Full name of admitted student', 'sample' => 'Massa Tarnue'],
            ['token' => '{{first_name}}', 'description' => 'Applicant first name', 'sample' => 'Massa'],
            ['token' => '{{last_name}}', 'description' => 'Applicant surname', 'sample' => 'Tarnue'],
            ['token' => '{{index_number}}', 'description' => 'Generated official Student Index Number', 'sample' => 'SEA-26-SWE-0042'],
            ['token' => '{{student_email}}', 'description' => 'Generated domain student email ({indexnumber}@domain)', 'sample' => 'sea-26-swe-0042@smartedgetech-academy.net'],
            ['token' => '{{application_reference}}', 'description' => 'Original application tracking code', 'sample' => 'SEA-2026-79ADF1'],
            ['token' => '{{program_name}}', 'description' => 'Admitted program or course track', 'sample' => 'Software Engineering'],
            ['token' => '{{cohort}}', 'description' => 'Assigned cohort name', 'sample' => 'SWE-2026-DAY-A1'],
            ['token' => '{{award_level}}', 'description' => 'Credential award level', 'sample' => 'Certificate of Completion'],
            ['token' => '{{delivery_mode}}', 'description' => 'Instructional delivery mode', 'sample' => 'In-person'],
            ['token' => '{{study_schedule}}', 'description' => 'Daily study shift / schedule', 'sample' => 'Day Intensive'],
            ['token' => '{{admission_date}}', 'description' => 'Official date admission was conferred', 'sample' => now()->format('F d, Y')],
            ['token' => '{{invoice_number}}', 'description' => 'Initial tuition invoice number', 'sample' => 'INV-2026-00042'],
            ['token' => '{{tuition_amount}}', 'description' => 'Formatted tuition amount', 'sample' => '450.00'],
            ['token' => '{{currency}}', 'description' => 'Billing currency code', 'sample' => 'USD'],
            ['token' => '{{due_date}}', 'description' => 'Tuition payment due date', 'sample' => now()->addDays(30)->format('F d, Y')],
            ['token' => '{{institution_name}}', 'description' => 'Academy official name', 'sample' => 'SmartEdge Tech Academy'],
            ['token' => '{{campus_address}}', 'description' => 'Campus street location', 'sample' => 'Paynesville Commercial Center, Monrovia Bypass, Liberia'],
            ['token' => '{{registrar_signatory}}', 'description' => 'Registrar signatory line', 'sample' => 'Office of the Registrar'],
            ['token' => '{{director_signatory}}', 'description' => 'Academic Director signatory line', 'sample' => 'Academic Director & Dean'],
        ];
    }

    /**
     * Return active uploaded template metadata (if file exists in private storage).
     *
     * @return array<string, mixed>|null
     */
    public function getActiveTemplateMeta(): ?array
    {
        $meta = Setting::get('admission_letter_template_meta', []);
        if (! is_array($meta) || empty($meta['path'])) {
            return null;
        }

        $disk = (string) ($meta['disk'] ?? self::TEMPLATE_DISK);
        if (! Storage::disk($disk)->exists((string) $meta['path'])) {
            return null;
        }

        return $meta;
    }

    /**
     * Return full admin configuration payload for UI portals.
     *
     * @return array<string, mixed>
     */
    public function getConfigurationPayload(): array
    {
        $meta = $this->getActiveTemplateMeta();

        return [
            'hasUploadedTemplate' => $meta !== null,
            'uploadedTemplate' => $meta ? [
                'originalName' => $meta['original_name'] ?? basename((string) $meta['path']),
                'extension' => strtolower((string) ($meta['extension'] ?? 'pdf')),
                'sizeBytes' => (int) ($meta['size'] ?? 0),
                'uploadedBy' => $meta['uploaded_by'] ?? 'Administrator',
                'uploadedAt' => $meta['uploaded_at'] ?? null,
                'isDynamicMerge' => in_array(strtolower((string) ($meta['extension'] ?? '')), ['docx', 'html', 'htm', 'txt', 'md'], true),
            ] : null,
            'bodyTemplate' => (string) Setting::get('admission_letter_body_template', $this->defaultBodyTemplate()),
            'registrarSignatory' => (string) Setting::get('admission_letter_registrar_signatory', 'Office of the Registrar'),
            'directorSignatory' => (string) Setting::get('admission_letter_director_signatory', 'Academic Director & Dean'),
            'indexNumberFormat' => (string) Setting::get('index_number_format', IndexNumberGenerator::FORMAT_PROGRAM_HYPHEN),
            'indexFormats' => IndexNumberGenerator::availableFormats(),
            'placeholders' => self::supportedPlaceholders(),
        ];
    }

    public function defaultBodyTemplate(): string
    {
        return "Dear {{student_name}},\n\n"
            . "On behalf of the Academic Admissions Committee and Faculty of {{institution_name}}, we are delighted to extend this Formal Offer of Admission to you for the {{program_name}} practical training track ({{cohort}}).\n\n"
            . "Your submitted dossier and academic prerequisites have been vetted and approved by the Office of the Registrar. You have been assigned official Student Index Number {{index_number}} under the {{study_schedule}} ({{delivery_mode}}) schedule.\n\n"
            . "Please download and retain this Official Admission Letter for campus clearance, workstation seat assignment, and bursary registration (Invoice: {{invoice_number}} · Tuition: {{currency}} {{tuition_amount}} · Due: {{due_date}}).";
    }

    /**
     * Validate and store an admin-uploaded admission letter template (.docx, .pdf, .html, .txt, .md).
     *
     * @return array<string, mixed>
     */
    public function storeUploadedTemplate(UploadedFile $file, User $actor): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['docx', 'pdf', 'html', 'htm', 'txt', 'md'], true)) {
            throw new RuntimeException('Unsupported template format. Please upload a .docx, .pdf, .html, or .txt template.');
        }

        $raw = (string) file_get_contents($file->getRealPath());
        if ($raw === '') {
            throw new RuntimeException('Uploaded template file is empty.');
        }

        if ($ext === 'pdf' && ! str_starts_with($raw, '%PDF-')) {
            throw new RuntimeException('Invalid PDF file header.');
        }

        if ($ext === 'docx') {
            $entries = $this->readZipEntries($raw);
            if (! isset($entries['word/document.xml'])) {
                throw new RuntimeException('Invalid .docx file: missing word/document.xml structure.');
            }
        }

        // Remove any previously stored template file
        $existing = $this->getActiveTemplateMeta();
        if ($existing && ! empty($existing['path'])) {
            Storage::disk((string) ($existing['disk'] ?? self::TEMPLATE_DISK))->delete((string) $existing['path']);
        }

        $storedName = 'official_admission_template_' . now()->format('Ymd_His') . '.' . $ext;
        $storedPath = self::TEMPLATE_DIR . '/' . $storedName;

        Storage::disk(self::TEMPLATE_DISK)->put($storedPath, $raw);

        $meta = [
            'disk' => self::TEMPLATE_DISK,
            'path' => $storedPath,
            'original_name' => $file->getClientOriginalName(),
            'extension' => $ext,
            'mime_type' => $file->getClientMimeType() ?: 'application/octet-stream',
            'size' => strlen($raw),
            'uploaded_by' => $actor->full_name ?: $actor->email,
            'uploaded_at' => now()->format('M d, Y H:i'),
        ];

        Setting::set('admission_letter_template_meta', $meta, (int) $actor->id);

        return $meta;
    }

    /**
     * Remove the active uploaded template file and fall back to dynamic PDF template text.
     */
    public function removeUploadedTemplate(?User $actor = null): void
    {
        $existing = $this->getActiveTemplateMeta();
        if ($existing && ! empty($existing['path'])) {
            Storage::disk((string) ($existing['disk'] ?? self::TEMPLATE_DISK))->delete((string) $existing['path']);
        }

        Setting::set('admission_letter_template_meta', [], $actor?->id ? (int) $actor->id : null);
    }

    /**
     * Build placeholder replacement map for a given admitted student.
     *
     * @return array<string, string>
     */
    public function buildVariables(Application $application, StudentProfile $student, ?FinanceRecord $finance = null): array
    {
        $contact = Setting::getContact();
        $firstName = trim((string) ($student->first_name ?: $application->first_name));
        $lastName = trim((string) ($student->last_name ?: $application->last_name));
        $fullName = trim($firstName . ' ' . $lastName);
        $admissionDate = $student->created_at?->format('F d, Y') ?? now()->format('F d, Y');

        $tuitionAmount = number_format((float) ($finance?->total_amount ?? 450.00), 2);
        $currency = (string) ($finance?->currency ?: Setting::get('tuition_currency', 'USD'));
        $dueDate = $finance?->due_date?->format('F d, Y') ?? now()->addDays(30)->format('F d, Y');
        $invoiceNumber = (string) ($finance?->invoice_number ?: ('INV-' . now()->format('Y') . '-' . str_pad((string) $application->id, 5, '0', STR_PAD_LEFT)));

        return [
            'student_name' => $fullName,
            'full_name' => $fullName,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'index_number' => (string) $student->student_number,
            'student_number' => (string) $student->student_number,
            'student_email' => (string) $student->email,
            'institutional_email' => (string) $student->email,
            'personal_email' => (string) ($student->personal_email ?: $application->email),
            'application_reference' => (string) $application->application_reference,
            'program_name' => (string) ($student->program_name ?: $application->program_name),
            'cohort' => (string) ($student->cohort ?: (now()->format('Y') . ' Academic Cohort')),
            'award_level' => (string) ($application->award_level ?: 'Certificate of Completion'),
            'delivery_mode' => (string) ($application->delivery_mode ?: 'In-person'),
            'study_schedule' => (string) ($application->study_schedule ?: 'Day Intensive'),
            'admission_date' => $admissionDate,
            'invoice_number' => $invoiceNumber,
            'tuition_amount' => $tuitionAmount,
            'currency' => $currency,
            'due_date' => $dueDate,
            'institution_name' => (string) ($contact['name'] ?? 'SmartEdge Tech Academy'),
            'campus_address' => (string) ($contact['address'] ?? 'Paynesville Commercial Center, Monrovia Bypass, Liberia'),
            'registrar_signatory' => (string) Setting::get('admission_letter_registrar_signatory', 'Office of the Registrar'),
            'director_signatory' => (string) Setting::get('admission_letter_director_signatory', 'Academic Director & Dean'),
        ];
    }

    /**
     * Render plain-text paragraphs for on-screen portal preview using active template or body setting.
     *
     * @return array{paragraphs: array<int, string>, registrarSignatory: string, directorSignatory: string, downloadFormat: string, templateFileName: string|null}
     */
    public function buildPortalLetterPreview(Application $application, StudentProfile $student, ?FinanceRecord $finance = null): array
    {
        $vars = $this->buildVariables($application, $student, $finance);
        $meta = $this->getActiveTemplateMeta();
        $ext = strtolower((string) ($meta['extension'] ?? ''));

        $rawText = (string) Setting::get('admission_letter_body_template', $this->defaultBodyTemplate());

        if ($meta && ! empty($meta['path'])) {
            $disk = (string) ($meta['disk'] ?? self::TEMPLATE_DISK);
            $content = (string) Storage::disk($disk)->get((string) $meta['path']);
            if ($ext === 'docx') {
                $extracted = $this->extractPlainTextFromDocx($content);
                if (trim($extracted) !== '') {
                    $rawText = $extracted;
                }
            } elseif (in_array($ext, ['txt', 'md'], true)) {
                $rawText = $content;
            } elseif (in_array($ext, ['html', 'htm'], true)) {
                $stripped = trim( html_entity_decode(strip_tags(preg_replace('/<br\s*\/?>|<\/p>|<\/div>/i', "\n\n", $content) ?? $content), ENT_QUOTES | ENT_HTML5, 'UTF-8') );
                if ($stripped !== '') {
                    $rawText = $stripped;
                }
            }
        }

        $merged = $this->replacePlaceholdersPlain($rawText, $vars);
        $paragraphs = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $merged) ?: []), static fn (string $p): bool => $p !== ''));

        $downloadFormat = $ext === 'docx' ? 'docx' : 'pdf';

        return [
            'paragraphs' => $paragraphs,
            'registrarSignatory' => $vars['registrar_signatory'],
            'directorSignatory' => $vars['director_signatory'],
            'downloadFormat' => $downloadFormat,
            'templateFileName' => $meta['original_name'] ?? null,
        ];
    }

    /**
     * Stream/download the personalized Official Admission Letter for an admitted student.
     */
    public function buildDownloadResponse(
        Application $application,
        StudentProfile $student,
        ?FinanceRecord $finance = null,
        ?string $requestedFormat = null
    ): Response {
        $vars = $this->buildVariables($application, $student, $finance);
        $safeIndex = preg_replace('/[^A-Za-z0-9\-_]/', '_', $student->student_number) ?: 'Student';
        $meta = $this->getActiveTemplateMeta();
        $ext = strtolower((string) ($meta['extension'] ?? ''));

        // 1. Admin uploaded a Word (.docx) template -> dynamically merge {{placeholders}} into the .docx
        if ($meta && $ext === 'docx' && $requestedFormat !== 'pdf') {
            $rawDocx = (string) Storage::disk((string) ($meta['disk'] ?? self::TEMPLATE_DISK))->get((string) $meta['path']);
            $mergedDocx = $this->mergeDocxTemplate($rawDocx, $vars);
            $filename = "SmartEdge_Admission_Letter_{$safeIndex}.docx";

            return response($mergedDocx, 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Content-Length' => (string) strlen($mergedDocx),
                'Cache-Control' => 'private, no-store',
            ]);
        }

        // 2. Admin uploaded an Official PDF (.pdf) template -> stream directly unless personalized_pdf slip requested
        if ($meta && $ext === 'pdf' && $requestedFormat !== 'personalized_pdf') {
            $rawPdf = (string) Storage::disk((string) ($meta['disk'] ?? self::TEMPLATE_DISK))->get((string) $meta['path']);
            $filename = "SmartEdge_Admission_Letter_{$safeIndex}.pdf";

            return response($rawPdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Content-Length' => (string) strlen($rawPdf),
                'Cache-Control' => 'private, no-store',
            ]);
        }

        // 3. Admin uploaded .html / .htm and explicitly requested html download
        if ($meta && in_array($ext, ['html', 'htm'], true) && $requestedFormat === 'html') {
            $rawHtml = (string) Storage::disk((string) ($meta['disk'] ?? self::TEMPLATE_DISK))->get((string) $meta['path']);
            $mergedHtml = $this->replacePlaceholdersHtml($rawHtml, $vars);
            $filename = "SmartEdge_Admission_Letter_{$safeIndex}.html";

            return response($mergedHtml, 200, [
                'Content-Type' => 'text/html; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="' . $filename . '"',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        // 4. Generate Official Personalized PDF (from uploaded .txt/.md/.html/.docx text or configured body template)
        $preview = $this->buildPortalLetterPreview($application, $student, $finance);
        $pdfBinary = $this->generateOfficialPdf($vars, $preview['paragraphs']);
        $filename = "SmartEdge_Admission_Letter_{$safeIndex}.pdf";

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Content-Length' => (string) strlen($pdfBinary),
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Build a ready-to-edit Sample .docx Admission Letter Template containing {{placeholders}} for admins.
     */
    public function generateSampleDocxTemplate(): string
    {
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
            . '</Types>';

        $rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
            . '</Relationships>';

        $docRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"></Relationships>';

        $paragraphs = [
            ['text' => '{{institution_name}}', 'bold' => true, 'size' => 32, 'color' => '061C39'],
            ['text' => 'Office of Academic Admissions & Student Registration · {{campus_address}}', 'bold' => false, 'size' => 19, 'color' => '475569'],
            ['text' => 'OFFICIAL OFFER OF ADMISSION & MATRICULATION', 'bold' => true, 'size' => 24, 'color' => '0284C7'],
            ['text' => 'Date Conferred: {{admission_date}}   |   Student Index Number: {{index_number}}', 'bold' => true, 'size' => 21, 'color' => '0F172A'],
            ['text' => 'Application Ref: {{application_reference}}   |   Program: {{program_name}} ({{cohort}})', 'bold' => false, 'size' => 20, 'color' => '334155'],
            ['text' => 'Dear {{student_name}},', 'bold' => true, 'size' => 22, 'color' => '0F172A'],
            ['text' => 'Congratulations! On behalf of the Academic Admissions Committee and Faculty of {{institution_name}}, we are delighted to extend this Formal Offer of Admission to you for the {{program_name}} practical training track ({{cohort}}).', 'bold' => false, 'size' => 22, 'color' => '1E293B'],
            ['text' => 'Your submitted dossier and academic prerequisites have been vetted and approved by our Registrar. You have been assigned official Student Index Number {{index_number}} under the {{study_schedule}} ({{delivery_mode}}) laboratory schedule toward your {{award_level}}.', 'bold' => false, 'size' => 22, 'color' => '1E293B'],
            ['text' => 'Tuition & Bursary Registration: Invoice {{invoice_number}} for {{currency}} {{tuition_amount}} (Due: {{due_date}}). Please present this letter and your Student Index Number during campus clearance and workstation seat assignment.', 'bold' => false, 'size' => 22, 'color' => '1E293B'],
            ['text' => 'Signed: ___________________________                    ___________________________', 'bold' => false, 'size' => 20, 'color' => '475569'],
            ['text' => '{{registrar_signatory}}                                      {{director_signatory}}', 'bold' => true, 'size' => 20, 'color' => '061C39'],
        ];

        $bodyXml = '';
        foreach ($paragraphs as $p) {
            $escaped = htmlspecialchars($p['text'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $bTag = $p['bold'] ? '<w:b/>' : '';
            $bodyXml .= '<w:p><w:pPr><w:spacing w:after="180"/></w:pPr>'
                . '<w:r><w:rPr>' . $bTag . '<w:color w:val="' . $p['color'] . '"/><w:sz w:val="' . $p['size'] . '"/></w:rPr>'
                . '<w:t xml:space="preserve">' . $escaped . '</w:t></w:r></w:p>';
        }

        $documentXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main">'
            . '<w:body>' . $bodyXml
            . '<w:sectPr><w:pgSz w:w="11906" w:h="16838"/><w:pgMar w:top="1134" w:right="1134" w:bottom="1134" w:left="1134"/></w:sectPr>'
            . '</w:body></w:document>';

        return $this->buildZipArchive([
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rels,
            'word/_rels/document.xml.rels' => $docRels,
            'word/document.xml' => $documentXml,
        ]);
    }

    /**
     * Merge {{placeholders}} into all Word XML parts inside a .docx archive.
     *
     * @param array<string, string> $variables
     */
    public function mergeDocxTemplate(string $docxBinary, array $variables): string
    {
        $entries = $this->readZipEntries($docxBinary);
        if ($entries === []) {
            throw new RuntimeException('Unable to read .docx archive structure.');
        }

        foreach ($entries as $name => $content) {
            if (preg_match('#^word/(document|header\d*|footer\d*)\.xml$#i', $name)) {
                // Collapse split XML runs inside {{...}} tags caused by Word spellcheck/formatting runs
                $normalized = preg_replace_callback('/\{\{(?:<[^>]+>|[^{}])*\}\}/u', static function (array $m): string {
                    return strip_tags($m[0]);
                }, $content) ?? $content;

                $entries[$name] = $this->replacePlaceholdersXml($normalized, $variables);
            }
        }

        return $this->buildZipArchive($entries);
    }

    /**
     * @param array<string, string> $variables
     */
    public function replacePlaceholdersPlain(string $template, array $variables): string
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', static function (array $m) use ($variables): string {
            $key = strtolower($m[1]);

            return $variables[$key] ?? $m[0];
        }, $template) ?? $template;
    }

    /**
     * @param array<string, string> $variables
     */
    private function replacePlaceholdersXml(string $xml, array $variables): string
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', static function (array $m) use ($variables): string {
            $key = strtolower($m[1]);
            if (! array_key_exists($key, $variables)) {
                return $m[0];
            }

            return htmlspecialchars($variables[$key], ENT_XML1 | ENT_QUOTES, 'UTF-8');
        }, $xml) ?? $xml;
    }

    /**
     * @param array<string, string> $variables
     */
    private function replacePlaceholdersHtml(string $html, array $variables): string
    {
        return preg_replace_callback('/\{\{\s*([a-zA-Z0-9_]+)\s*\}\}/', static function (array $m) use ($variables): string {
            $key = strtolower($m[1]);
            if (! array_key_exists($key, $variables)) {
                return $m[0];
            }

            return htmlspecialchars($variables[$key], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }, $html) ?? $html;
    }

    private function extractPlainTextFromDocx(string $docxBinary): string
    {
        try {
            $entries = $this->readZipEntries($docxBinary);
            if (! isset($entries['word/document.xml'])) {
                return '';
            }
            $xml = $entries['word/document.xml'];
            $xml = preg_replace_callback('/\{\{(?:<[^>]+>|[^{}])*\}\}/u', static function (array $m): string {
                return strip_tags($m[0]);
            }, $xml) ?? $xml;
            $withBreaks = str_replace(['</w:p>', '<w:br/>', '<w:br />'], ["\n\n", "\n", "\n"], $xml);

            return trim(html_entity_decode(strip_tags($withBreaks), ENT_XML1 | ENT_QUOTES, 'UTF-8'));
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * Pure-PHP PKZIP reader using Central Directory + zlib gzinflate (no ext-zip required).
     *
     * @return array<string, string>
     */
    private function readZipEntries(string $bin): array
    {
        $len = strlen($bin);
        if ($len < 22) {
            return [];
        }

        // Locate End of Central Directory (PK\x05\x06)
        $searchStart = max(0, $len - 65557);
        $eocdPos = strrpos(substr($bin, $searchStart), "PK\x05\x06");
        if ($eocdPos === false) {
            return [];
        }
        $eocdOffset = $searchStart + $eocdPos;
        $eocd = unpack('vdisk/vcdDisk/vdiskEntries/vtotalEntries/VcdSize/VcdOffset', substr($bin, $eocdOffset + 4, 16));
        if (! is_array($eocd)) {
            return [];
        }

        $entries = [];
        $pos = (int) $eocd['cdOffset'];
        $total = (int) $eocd['totalEntries'];

        for ($i = 0; $i < $total && $pos + 46 <= $len; $i++) {
            if (substr($bin, $pos, 4) !== "PK\x01\x02") {
                break;
            }
            $hdr = unpack('vverMade/vverNeed/vflags/vmethod/vmodTime/vmodDate/Vcrc/VcompSize/VuncompSize/vnameLen/vextraLen/vcommentLen/vdiskStart/vintAttr/VextAttr/VlocalOffset', substr($bin, $pos + 4, 42));
            if (! is_array($hdr)) {
                break;
            }

            $name = substr($bin, $pos + 46, (int) $hdr['nameLen']);
            $pos += 46 + (int) $hdr['nameLen'] + (int) $hdr['extraLen'] + (int) $hdr['commentLen'];

            $localOffset = (int) $hdr['localOffset'];
            if ($localOffset + 30 > $len || substr($bin, $localOffset, 4) !== "PK\x03\x04") {
                continue;
            }

            $localLens = unpack('vnameLen/vextraLen', substr($bin, $localOffset + 26, 4));
            if (! is_array($localLens)) {
                continue;
            }

            $dataStart = $localOffset + 30 + (int) $localLens['nameLen'] + (int) $localLens['extraLen'];
            $compData = substr($bin, $dataStart, (int) $hdr['compSize']);

            $method = (int) $hdr['method'];
            if ($method === 0) {
                $entries[$name] = $compData;
            } elseif ($method === 8) {
                $inflated = @gzinflate($compData);
                if ($inflated !== false) {
                    $entries[$name] = $inflated;
                }
            }
        }

        return $entries;
    }

    /**
     * Pure-PHP PKZIP builder using zlib gzdeflate (no ext-zip required).
     *
     * @param array<string, string> $entries
     */
    private function buildZipArchive(array $entries): string
    {
        $localParts = '';
        $centralParts = '';
        $offset = 0;
        $count = 0;

        foreach ($entries as $name => $raw) {
            $uncompLen = strlen($raw);
            $crc = crc32($raw);
            $comp = gzdeflate($raw, 6);
            if ($comp === false) {
                $comp = $raw;
                $method = 0;
            } else {
                $method = 8;
            }
            $compLen = strlen($comp);
            $nameLen = strlen($name);

            $localHeader = "PK\x03\x04"
                . pack('vvvvvVVVvv', 20, 0, $method, 0, 0x5621, $crc, $compLen, $uncompLen, $nameLen, 0)
                . $name;

            $centralHeader = "PK\x01\x02"
                . pack('vvvvvvVVVvvvvvVV', 20, 20, 0, $method, 0, 0x5621, $crc, $compLen, $uncompLen, $nameLen, 0, 0, 0, 0, 32, $offset)
                . $name;

            $localParts .= $localHeader . $comp;
            $centralParts .= $centralHeader;
            $offset += strlen($localHeader) + $compLen;
            $count++;
        }

        $cdSize = strlen($centralParts);
        $eocd = "PK\x05\x06" . pack('vvvvVVv', 0, 0, $count, $count, $cdSize, $offset, 0);

        return $localParts . $centralParts . $eocd;
    }

    /**
     * Generate a clean, formal A4 Official Admission Letter in native PDF 1.4 format.
     *
     * @param array<string, string> $vars
     * @param array<int, string>    $paragraphs
     */
    public function generateOfficialPdf(array $vars, array $paragraphs): string
    {
        $s = [];

        // Outer decorative institutional border
        $s[] = '0.024 0.110 0.224 RG 1.5 w 28 28 539.28 785.89 re S';
        $s[] = '0.851 0.467 0.024 RG 0.75 w 33 33 529.28 775.89 re S';

        // Top Navy Institutional Banner
        $s[] = '0.024 0.110 0.224 rg 33 718 529.28 90.89 re f';
        $s[] = '0.851 0.467 0.024 rg 33 714 529.28 4 re f';

        // Header Titles inside Banner
        $s[] = $this->pdfText(52, 782, 'F2', 17, [1, 1, 1], strtoupper($vars['institution_name']));
        $s[] = $this->pdfText(52, 764, 'F2', 10.5, [0.576, 0.773, 0.992], 'OFFICE OF ACADEMIC ADMISSIONS & STUDENT REGISTRATION');
        $s[] = $this->pdfText(52, 748, 'F1', 8.5, [0.796, 0.835, 0.882], $vars['campus_address']);
        $s[] = $this->pdfText(52, 731, 'F2', 9, [0.988, 0.827, 0.302], 'OFFICIAL OFFER OF ADMISSION & MATRICULATION LETTER');

        // Student Matriculation & Index Metadata Box
        $s[] = '0.961 0.976 0.996 rg 0.796 0.835 0.882 RG 0.8 w 48 614 499.28 84 re B';
        $s[] = $this->pdfText(62, 680, 'F2', 8.5, [0.392, 0.455, 0.545], 'STUDENT INDEX NUMBER:');
        $s[] = $this->pdfText(182, 680, 'F3', 11, [0.008, 0.518, 0.780], $vars['index_number']);

        $s[] = $this->pdfText(325, 680, 'F2', 8.5, [0.392, 0.455, 0.545], 'DATE CONFERRED:');
        $s[] = $this->pdfText(415, 680, 'F2', 9.5, [0.059, 0.090, 0.165], $vars['admission_date']);

        $s[] = $this->pdfText(62, 658, 'F2', 8.5, [0.392, 0.455, 0.545], 'ADMITTED PROGRAM:');
        $s[] = $this->pdfText(182, 658, 'F2', 9.5, [0.059, 0.090, 0.165], $this->truncateText($vars['program_name'], 56));

        $s[] = $this->pdfText(62, 638, 'F2', 8.5, [0.392, 0.455, 0.545], 'ASSIGNED COHORT:');
        $s[] = $this->pdfText(182, 638, 'F1', 9.5, [0.059, 0.090, 0.165], $this->truncateText($vars['cohort'], 26));

        $s[] = $this->pdfText(325, 638, 'F2', 8.5, [0.392, 0.455, 0.545], 'APPLICATION REF:');
        $s[] = $this->pdfText(415, 638, 'F3', 9.5, [0.059, 0.090, 0.165], $vars['application_reference']);

        $s[] = $this->pdfText(62, 621, 'F2', 8.5, [0.392, 0.455, 0.545], 'STUDENT DOMAIN EMAIL:');
        $s[] = $this->pdfText(182, 621, 'F3', 9.2, [0.008, 0.518, 0.780], $this->truncateText($vars['student_email'], 52));

        // Letter Body Paragraphs
        $y = 584.0;
        foreach ($paragraphs as $idx => $para) {
            $lines = explode("\n", wordwrap(preg_replace('/\s+/', ' ', $para) ?? $para, 84, "\n", true));
            $isSalutation = ($idx === 0 && str_starts_with(strtolower($para), 'dear '));

            foreach ($lines as $line) {
                if ($y < 215.0) {
                    break 2;
                }
                $font = $isSalutation ? 'F2' : 'F1';
                $size = $isSalutation ? 11.0 : 10.2;
                $s[] = $this->pdfText(52, $y, $font, $size, [0.118, 0.161, 0.231], $line);
                $y -= 15.5;
            }
            $y -= 9.0;
        }

        // Tuition & Bursary Summary Strip
        $boxY = max(145.0, min(195.0, $y - 44.0));
        $s[] = "0.941 0.992 0.957 rg 0.525 0.937 0.675 RG 0.8 w 48 {$boxY} 499.28 40 re B";
        $s[] = $this->pdfText(62, $boxY + 23, 'F2', 8.5, [0.086, 0.396, 0.204], 'TUITION & BURSARY REGISTRATION SUMMARY');
        $s[] = $this->pdfText(
            62,
            $boxY + 9,
            'F1',
            9,
            [0.082, 0.502, 0.239],
            "Invoice: {$vars['invoice_number']}   |   Total Fee: {$vars['currency']} {$vars['tuition_amount']}   |   Due Date: {$vars['due_date']}"
        );

        // Dual Signatories
        $sigY = 92.0;
        $s[] = "0.200 0.255 0.333 RG 0.8 w 52 {$sigY} m 232 {$sigY} l S";
        $s[] = $this->pdfText(52, $sigY - 14, 'F2', 9.5, [0.024, 0.110, 0.224], $vars['registrar_signatory']);
        $s[] = $this->pdfText(52, $sigY - 26, 'F1', 8, [0.392, 0.455, 0.545], $vars['institution_name']);

        $s[] = "0.200 0.255 0.333 RG 0.8 w 345 {$sigY} m 535 {$sigY} l S";
        $s[] = $this->pdfText(345, $sigY - 14, 'F2', 9.5, [0.024, 0.110, 0.224], $vars['director_signatory']);
        $s[] = $this->pdfText(345, $sigY - 26, 'F1', 8, [0.392, 0.455, 0.545], 'Division of Practical Technology Training');

        // Verification Footer
        $verifyUrl = url('/verify-credential/' . urlencode($vars['index_number']));
        $s[] = $this->pdfText(52, 42, 'F1', 7.5, [0.45, 0.52, 0.61], "Verify official enrollment standing online: {$verifyUrl}");

        $contentStream = implode("\n", $s);

        return $this->assembleSinglePagePdf($contentStream);
    }

    /**
     * @param array{0: float|int, 1: float|int, 2: float|int} $rgb
     */
    private function pdfText(float $x, float $y, string $font, float $size, array $rgb, string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $clean = $converted !== false ? $converted : preg_replace('/[^\x20-\x7E]/', ' ', $text);
        $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $clean);

        return sprintf(
            'BT %.3f %.3f %.3f rg /%s %.2f Tf %.2f %.2f Td (%s) Tj ET',
            $rgb[0],
            $rgb[1],
            $rgb[2],
            $font,
            $size,
            $x,
            $y,
            $escaped
        );
    }

    private function truncateText(string $text, int $max): string
    {
        return strlen($text) > $max ? substr($text, 0, $max - 3) . '...' : $text;
    }

    private function assembleSinglePagePdf(string $stream): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595.28 841.89] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R >> >> /Contents 7 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold /Encoding /WinAnsiEncoding >>',
            7 => "<< /Length " . strlen($stream) . " >>\nstream\n{$stream}\nendstream",
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $count = count($objects) + 1;
        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
