<?php

declare(strict_types=1);

namespace App\Services\Academic;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\CourseSection;
use App\Models\StudentProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ExcelGradebookService
{
    /**
     * Generate a styled OpenXML (.xlsx) Grade Entry Workbook for a Course (optionally scoped to a CourseSection).
     * Uses pure-PHP PKZIP + zlib (no ext-zip or ext-dom required) with frozen headers, Excel data validation, and live formulas.
     *
     * @return array{filename: string, content: string, mime: string}
     */
    public function generateTemplateWorkbook(Course $course, ?CourseSection $section = null, ?string $tutorName = null): array
    {
        $assessments = Assessment::query()
            ->where('course_id', $course->id)
            ->orderBy('id')
            ->get();

        $enrollmentsQuery = CourseEnrollment::query()
            ->with('student')
            ->where('course_id', $course->id);

        if ($section !== null) {
            $enrollmentsQuery->where(function ($q) use ($section): void {
                $q->where('course_section_id', $section->id)
                    ->orWhereNull('course_section_id');
            });
        }

        $enrollments = $enrollmentsQuery->orderBy('id')->get();
        $studentIds = $enrollments->pluck('student_id')->filter()->all();

        $existingResults = ($studentIds !== [] && $assessments->isNotEmpty())
            ? AssessmentResult::query()
                ->whereIn('student_id', $studentIds)
                ->whereIn('assessment_id', $assessments->pluck('id')->all())
                ->get()
                ->groupBy('student_id')
            : collect();

        $scopeCode = $section ? $section->section_code : $course->code;
        $safeScope = preg_replace('/[^A-Za-z0-9_-]/', '_', $scopeCode) ?: 'Course';
        $filename = sprintf('SmartEdge_Grade_Template_%s_%s.xlsx', $safeScope, now()->format('Ymd'));

        $sheet1Xml = $this->buildGradeEntryWorksheetXml($course, $section, $assessments, $enrollments, $existingResults);
        $sheet2Xml = $this->buildInstructionsWorksheetXml($course, $section, $assessments, $tutorName);

        $entries = [
            '[Content_Types].xml' => $this->buildContentTypesXml(),
            '_rels/.rels' => $this->buildRootRelsXml(),
            'xl/workbook.xml' => $this->buildWorkbookXml(),
            'xl/_rels/workbook.xml.rels' => $this->buildWorkbookRelsXml(),
            'xl/styles.xml' => $this->buildStylesXml(),
            'xl/worksheets/sheet1.xml' => $sheet1Xml,
            'xl/worksheets/sheet2.xml' => $sheet2Xml,
        ];

        return [
            'filename' => $filename,
            'content' => $this->packPkzipArchive($entries),
            'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ];
    }

    /**
     * Parse an uploaded .xlsx or .csv grade sheet into the PublishGradesAction matrix:
     * [student_id => [assessment_id => ['score' => float, 'feedback' => ?string]]]
     *
     * @return array{
     *   grades_matrix: array<int, array<int, array{score: float, feedback: ?string}>>,
     *   matched_students: int,
     *   score_cells_found: int,
     *   skipped_rows: int
     * }
     *
     * @throws ValidationException
     */
    public function parseUploadedGradebook(Course $course, UploadedFile $file): array
    {
        $assessments = Assessment::query()
            ->where('course_id', $course->id)
            ->orderBy('id')
            ->get();

        if ($assessments->isEmpty()) {
            throw ValidationException::withMessages([
                'grade_file' => "No official gradebook assessment columns exist for {$course->code} yet. Add at least one Assessment column first, then download and upload the template.",
            ]);
        }

        $rawBytes = file_get_contents($file->getRealPath());
        if ($rawBytes === false || $rawBytes === '') {
            throw ValidationException::withMessages([
                'grade_file' => 'The uploaded spreadsheet file could not be read or is empty.',
            ]);
        }

        $isXlsx = str_starts_with($rawBytes, "\x50\x4b\x03\x04");
        try {
            $rows = $isXlsx
                ? $this->extractRowsFromXlsxBinary($rawBytes)
                : $this->extractRowsFromCsvString($rawBytes);
        } catch (\Throwable $e) {
            throw ValidationException::withMessages([
                'grade_file' => 'Could not parse spreadsheet file: ' . $e->getMessage(),
            ]);
        }

        if (count($rows) < 2) {
            throw ValidationException::withMessages([
                'grade_file' => 'The uploaded spreadsheet contains no student grade rows.',
            ]);
        }

        // Locate the header row (supports Row 1 plain CSV exports or Row 3 styled .xlsx templates)
        $headerRowIndex = null;
        $studentNumberCol = null;

        foreach ($rows as $rIdx => $rowCells) {
            if ($rIdx > 12) {
                break;
            }
            foreach ($rowCells as $cIdx => $cellVal) {
                $norm = strtolower(preg_replace('/\s+/', ' ', trim((string) $cellVal)) ?? '');
                if (in_array($norm, ['student index number', 'student number', 'student id', 'index number', 'student_number'], true)) {
                    $headerRowIndex = $rIdx;
                    $studentNumberCol = $cIdx;
                    break 2;
                }
            }
        }

        if ($headerRowIndex === null || $studentNumberCol === null) {
            throw ValidationException::withMessages([
                'grade_file' => 'Could not find a "Student Index Number" (or "Student Number") column header in the first 12 rows. Please use the downloaded SmartEdge Excel template.',
            ]);
        }

        $headerCells = $rows[$headerRowIndex];
        $assessmentsById = $assessments->keyBy('id');

        /** @var array<int, int> $scoreColsMap colIndex => assessmentId */
        $scoreColsMap = [];
        /** @var array<int, int> $feedbackColsMap colIndex => assessmentId */
        $feedbackColsMap = [];

        foreach ($headerCells as $colIdx => $rawHeader) {
            if ($colIdx === $studentNumberCol) {
                continue;
            }
            $headerText = trim((string) $rawHeader);
            if ($headerText === '') {
                continue;
            }

            $lowerHeader = strtolower($headerText);
            // Skip computed summary columns
            if (
                str_starts_with($lowerHeader, 'total ')
                || str_starts_with($lowerHeader, 'percentage')
                || str_starts_with($lowerHeader, 'letter grade')
                || str_starts_with($lowerHeader, 'gpa ')
                || str_starts_with($lowerHeader, 'standing')
                || str_starts_with($lowerHeader, 'pass /')
            ) {
                continue;
            }

            $isFeedbackCol = str_contains($lowerHeader, 'feedback');

            // 1. Primary exact match via embedded [#ID] tag from generated Excel template
            if (preg_match('/\[#(\d+)\]/', $headerText, $m)) {
                $aid = (int) $m[1];
                if ($assessmentsById->has($aid)) {
                    if ($isFeedbackCol) {
                        $feedbackColsMap[$colIdx] = $aid;
                    } else {
                        $scoreColsMap[$colIdx] = $aid;
                    }
                    continue;
                }
            }

            // 2. Secondary match by Assessment Title (supports CSV exports & custom headers)
            foreach ($assessments as $ass) {
                $cleanTitle = strtolower(trim((string) $ass->title));
                if ($cleanTitle === '') {
                    continue;
                }

                if ($isFeedbackCol && (
                    $lowerHeader === "{$cleanTitle} feedback"
                    || str_starts_with($lowerHeader, "{$cleanTitle} - feedback")
                )) {
                    $feedbackColsMap[$colIdx] = (int) $ass->id;
                    break;
                }

                if (! $isFeedbackCol && (
                    $lowerHeader === $cleanTitle
                    || str_starts_with($lowerHeader, "{$cleanTitle} (max")
                    || str_starts_with($lowerHeader, "{$cleanTitle} [max")
                )) {
                    $scoreColsMap[$colIdx] = (int) $ass->id;
                    break;
                }
            }
        }

        if ($scoreColsMap === []) {
            $expectedNames = $assessments->pluck('title')->implode(', ');
            throw ValidationException::withMessages([
                'grade_file' => "None of the spreadsheet columns matched {$course->code}'s assessments ({$expectedNames}). Download a fresh Excel template for this course and enter scores there.",
            ]);
        }

        // Load enrolled students (plus course-compatible fallback lookup by student_number)
        $enrolledStudents = StudentProfile::query()
            ->whereIn(
                'id',
                CourseEnrollment::query()->where('course_id', $course->id)->pluck('student_id')
            )
            ->get();

        $studentsByIndex = [];
        foreach ($enrolledStudents as $stu) {
            $studentsByIndex[strtoupper(trim((string) $stu->student_number))] = $stu;
        }

        // Map reverse lookup of assessmentId => feedbackColIndex
        $feedbackColByAssessment = array_flip($feedbackColsMap);

        $gradesMatrix = [];
        $validationErrors = [];
        $matchedStudents = 0;
        $scoreCellsFound = 0;
        $skippedRows = 0;

        $totalRows = count($rows);
        for ($r = $headerRowIndex + 1; $r < $totalRows; $r++) {
            $row = $rows[$r];
            $excelRowNumber = $r + 1;
            $rawIndexNumber = strtoupper(trim((string) ($row[$studentNumberCol] ?? '')));

            if ($rawIndexNumber === '' || str_starts_with($rawIndexNumber, '---') || str_starts_with(strtolower($rawIndexNumber), 'note:')) {
                $skippedRows++;
                continue;
            }

            $student = $studentsByIndex[$rawIndexNumber] ?? null;
            if (! $student) {
                $validationErrors[] = "Row {$excelRowNumber}: Student Index Number '{$rawIndexNumber}' is not enrolled in {$course->code}.";
                continue;
            }

            $studentEntries = [];
            foreach ($scoreColsMap as $scoreColIdx => $assessmentId) {
                /** @var Assessment $ass */
                $ass = $assessmentsById->get($assessmentId);
                $rawScoreCell = trim((string) ($row[$scoreColIdx] ?? ''));

                if ($rawScoreCell === '' || $rawScoreCell === '—' || $rawScoreCell === '-') {
                    continue;
                }

                // Strip accidental trailing 'pts' or '%' only if numeric prefix
                $cleanedScore = preg_replace('/\s*pts$/i', '', $rawScoreCell) ?? $rawScoreCell;
                if (! is_numeric($cleanedScore)) {
                    $validationErrors[] = "Row {$excelRowNumber} ({$rawIndexNumber}): Score '{$rawScoreCell}' for '{$ass->title}' must be numeric.";
                    continue;
                }

                $numericScore = round((float) $cleanedScore, 2);
                $maxPts = (float) $ass->maximum_score;

                if ($numericScore < 0 || $numericScore > $maxPts) {
                    $validationErrors[] = "Row {$excelRowNumber} ({$rawIndexNumber}): Score {$numericScore} for '{$ass->title}' exceeds range 0 – {$maxPts} pts.";
                    continue;
                }

                $feedbackText = null;
                if (isset($feedbackColByAssessment[$assessmentId])) {
                    $fbColIdx = $feedbackColByAssessment[$assessmentId];
                    $rawFb = trim((string) ($row[$fbColIdx] ?? ''));
                    $feedbackText = $rawFb !== '' ? mb_substr($rawFb, 0, 1000) : null;
                }

                $studentEntries[$assessmentId] = [
                    'score' => $numericScore,
                    'feedback' => $feedbackText,
                ];
                $scoreCellsFound++;
            }

            if ($studentEntries !== []) {
                $gradesMatrix[(int) $student->id] = $studentEntries;
                $matchedStudents++;
            }
        }

        if ($validationErrors !== []) {
            throw ValidationException::withMessages([
                'grade_file' => implode(' | ', array_slice($validationErrors, 0, 6))
                    . (count($validationErrors) > 6 ? ' (+' . (count($validationErrors) - 6) . ' more error(s))' : ''),
            ]);
        }

        if ($scoreCellsFound === 0) {
            throw ValidationException::withMessages([
                'grade_file' => 'No numeric scores were filled in the uploaded template. Enter at least one student score in the assessment column(s) and upload again.',
            ]);
        }

        return [
            'grades_matrix' => $gradesMatrix,
            'matched_students' => $matchedStudents,
            'score_cells_found' => $scoreCellsFound,
            'skipped_rows' => $skippedRows,
        ];
    }

    /**
     * Build Sheet 1 XML: Official Grade Entry Sheet with styles, column widths, frozen top rows, live SUM/% formulas, and Excel data validations.
     *
     * @param  Collection<int, Assessment>  $assessments
     * @param  Collection<int, CourseEnrollment>  $enrollments
     * @param  Collection<int, Collection<int, AssessmentResult>>  $existingResults
     */
    private function buildGradeEntryWorksheetXml(
        Course $course,
        ?CourseSection $section,
        Collection $assessments,
        Collection $enrollments,
        Collection $existingResults
    ): string {
        $assessmentCount = $assessments->count();
        // Columns:
        // 0: Student Index Number
        // 1: Student Full Name
        // 2: Cohort / Section
        // Then 2 cols per assessment: Score, Feedback
        // Then 3 summary cols: Total Earned, Percentage %, Standing
        $totalCols = 3 + ($assessmentCount * 2) + ($assessmentCount > 0 ? 3 : 0);
        $lastColLetter = $this->colIndexToLetters(max(3, $totalCols - 1));

        $totalMaxScore = (float) $assessments->sum('maximum_score');
        if ($totalMaxScore <= 0) {
            $totalMaxScore = 100.0;
        }

        // Column widths
        $colsXml = '<cols>';
        $colsXml .= '<col min="1" max="1" width="23" customWidth="1"/>';
        $colsXml .= '<col min="2" max="2" width="28" customWidth="1"/>';
        $colsXml .= '<col min="3" max="3" width="22" customWidth="1"/>';

        $colNum = 4;
        foreach ($assessments as $ignored) {
            $colsXml .= sprintf('<col min="%d" max="%d" width="26" customWidth="1"/>', $colNum, $colNum);
            $colNum++;
            $colsXml .= sprintf('<col min="%d" max="%d" width="30" customWidth="1"/>', $colNum, $colNum);
            $colNum++;
        }
        if ($assessmentCount > 0) {
            $colsXml .= sprintf('<col min="%d" max="%d" width="20" customWidth="1"/>', $colNum, $colNum);
            $colsXml .= sprintf('<col min="%d" max="%d" width="16" customWidth="1"/>', $colNum + 1, $colNum + 1);
            $colsXml .= sprintf('<col min="%d" max="%d" width="18" customWidth="1"/>', $colNum + 2, $colNum + 2);
        }
        $colsXml .= '</cols>';

        $rowsXml = '';

        // Row 1: Institutional Title Banner (Style 1 = Navy Banner)
        $scopeTitle = $section
            ? "{$course->code}: {$course->title} — Section {$section->section_code}"
            : "{$course->code}: {$course->title} — Official Course Gradebook";
        $rowsXml .= '<row r="1" ht="28" customHeight="1">';
        $rowsXml .= $this->inlineStrCell('A1', "SmartEdge Tech Academy · Official Tutor Grade Entry Sheet ({$scopeTitle})", 1);
        for ($c = 1; $c < max(4, $totalCols); $c++) {
            $rowsXml .= sprintf('<c r="%s1" s="1"/>', $this->colIndexToLetters($c));
        }
        $rowsXml .= '</row>';

        // Row 2: Instructions Ribbon (Style 2 = Soft Info Ribbon)
        $instructionNote = $assessmentCount > 0
            ? 'INSTRUCTIONS: Enter numeric marks in the highlighted Score columns (leave blank to skip). Do NOT alter Student Index Numbers or [#ID] tags in Row 3. Save and upload back in the Instructor Portal.'
            : 'NOTE: No official Assessment columns have been added to this course yet. Add an Assessment column in the Instructor Gradebook first, then re-download this template.';
        $rowsXml .= '<row r="2" ht="22" customHeight="1">';
        $rowsXml .= $this->inlineStrCell('A2', $instructionNote, 2);
        for ($c = 1; $c < max(4, $totalCols); $c++) {
            $rowsXml .= sprintf('<c r="%s2" s="2"/>', $this->colIndexToLetters($c));
        }
        $rowsXml .= '</row>';

        // Row 3: Column Headers (Style 3 = Dark Slate Column Header, Style 4 = Accent Score Column Header)
        $rowsXml .= '<row r="3" ht="26" customHeight="1">';
        $rowsXml .= $this->inlineStrCell('A3', 'Student Index Number', 3);
        $rowsXml .= $this->inlineStrCell('B3', 'Student Full Name', 3);
        $rowsXml .= $this->inlineStrCell('C3', 'Cohort / Section', 3);

        $cIdx = 3;
        $scoreColLetters = [];
        /** @var array<int, array{colLetter: string, max: float, title: string}> $validationSpecs */
        $validationSpecs = [];

        foreach ($assessments as $ass) {
            $scoreLetter = $this->colIndexToLetters($cIdx);
            $scoreColLetters[] = $scoreLetter;
            $maxFormatted = rtrim(rtrim(number_format((float) $ass->maximum_score, 2, '.', ''), '0'), '.');
            $rowsXml .= $this->inlineStrCell(
                "{$scoreLetter}3",
                "{$ass->title} (Max {$maxFormatted}) [#{$ass->id}]",
                4
            );
            $validationSpecs[] = [
                'colLetter' => $scoreLetter,
                'max' => (float) $ass->maximum_score,
                'title' => (string) $ass->title,
            ];
            $cIdx++;

            $fbLetter = $this->colIndexToLetters($cIdx);
            $rowsXml .= $this->inlineStrCell(
                "{$fbLetter}3",
                "{$ass->title} Feedback [#{$ass->id}]",
                3
            );
            $cIdx++;
        }

        $totalColLetter = null;
        $pctColLetter = null;
        $standingColLetter = null;

        if ($assessmentCount > 0) {
            $totalColLetter = $this->colIndexToLetters($cIdx++);
            $pctColLetter = $this->colIndexToLetters($cIdx++);
            $standingColLetter = $this->colIndexToLetters($cIdx++);

            $maxTotalFmt = rtrim(rtrim(number_format($totalMaxScore, 2, '.', ''), '0'), '.');
            $rowsXml .= $this->inlineStrCell("{$totalColLetter}3", "Total Score (Max {$maxTotalFmt})", 3);
            $rowsXml .= $this->inlineStrCell("{$pctColLetter}3", 'Percentage (%)', 3);
            $rowsXml .= $this->inlineStrCell("{$standingColLetter}3", 'Pass / Standing', 3);
        }
        $rowsXml .= '</row>';

        // Rows 4..N: Student Roster Rows
        $rowNum = 4;
        foreach ($enrollments as $enr) {
            $stu = $enr->student;
            if (! $stu) {
                continue;
            }
            $stuResults = $existingResults->get($stu->id, collect())->keyBy('assessment_id');
            $cohortText = $section
                ? ($section->section_code . ($stu->cohort ? " · {$stu->cohort}" : ''))
                : ($stu->cohort ?: $course->code);

            $rowsXml .= sprintf('<row r="%d" ht="20" customHeight="1">', $rowNum);
            $rowsXml .= $this->inlineStrCell("A{$rowNum}", (string) $stu->student_number, 5);
            $rowsXml .= $this->inlineStrCell("B{$rowNum}", (string) $stu->full_name, 5);
            $rowsXml .= $this->inlineStrCell("C{$rowNum}", (string) $cohortText, 5);

            $colCursor = 3;
            foreach ($assessments as $ass) {
                $sLetter = $this->colIndexToLetters($colCursor++);
                $fLetter = $this->colIndexToLetters($colCursor++);

                /** @var AssessmentResult|null $existing */
                $existing = $stuResults->get($ass->id);

                // Style 6 = Editable Score Input Cell (light yellow/amber tint + border)
                if ($existing && $existing->score !== null) {
                    $rowsXml .= $this->numberCell("{$sLetter}{$rowNum}", (float) $existing->score, 6);
                } else {
                    $rowsXml .= sprintf('<c r="%s%d" s="6"/>', $sLetter, $rowNum);
                }

                // Style 7 = Editable Feedback Cell
                if ($existing && $existing->feedback !== null && trim($existing->feedback) !== '') {
                    $rowsXml .= $this->inlineStrCell("{$fLetter}{$rowNum}", (string) $existing->feedback, 7);
                } else {
                    $rowsXml .= sprintf('<c r="%s%d" s="7"/>', $fLetter, $rowNum);
                }
            }

            if ($assessmentCount > 0 && $totalColLetter && $pctColLetter && $standingColLetter) {
                $cellRefs = array_map(static fn (string $ltr): string => "{$ltr}{$rowNum}", $scoreColLetters);
                $refsCsv = implode(',', $cellRefs);

                $sumFormula = "IF(COUNT({$refsCsv})=0,\"\",SUM({$refsCsv}))";
                $pctFormula = "IF(COUNT({$refsCsv})=0,\"\",ROUND(({$totalColLetter}{$rowNum}/{$totalMaxScore})*100,1))";
                $standingFormula = "IF(COUNT({$refsCsv})=0,\"Pending\",IF({$pctColLetter}{$rowNum}>=70,\"PASS\",\"BELOW PASS\"))";

                // Style 8 = Computed Read-Only Formula Cell
                $rowsXml .= $this->formulaCell("{$totalColLetter}{$rowNum}", $sumFormula, 8);
                $rowsXml .= $this->formulaCell("{$pctColLetter}{$rowNum}", $pctFormula, 8);
                $rowsXml .= $this->formulaCell("{$standingColLetter}{$rowNum}", $standingFormula, 8);
            }

            $rowsXml .= '</row>';
            $rowNum++;
        }

        $lastStudentRow = max(4, $rowNum - 1);
        $validationEndRow = max($lastStudentRow + 25, 50);

        $mergeXml = sprintf(
            '<mergeCells count="2"><mergeCell ref="A1:%s1"/><mergeCell ref="A2:%s2"/></mergeCells>',
            $lastColLetter,
            $lastColLetter
        );

        $dataValidationsXml = '';
        if ($validationSpecs !== []) {
            $dvItems = '';
            foreach ($validationSpecs as $spec) {
                $ltr = $spec['colLetter'];
                $maxStr = rtrim(rtrim(number_format($spec['max'], 2, '.', ''), '0'), '.');
                $safeTitle = $this->xmlEscape(mb_substr($spec['title'], 0, 28));
                $dvItems .= sprintf(
                    '<dataValidation type="decimal" operator="between" allowBlank="1" showInputMessage="1" showErrorMessage="1" errorTitle="Invalid Score" error="Enter a numeric score between 0 and %s points." promptTitle="%s" prompt="Allowed range: 0 to %s pts" sqref="%s4:%s%d"><formula1>0</formula1><formula2>%s</formula2></dataValidation>',
                    $maxStr,
                    $safeTitle,
                    $maxStr,
                    $ltr,
                    $ltr,
                    $validationEndRow,
                    $maxStr
                );
            }
            $dataValidationsXml = sprintf('<dataValidations count="%d">%s</dataValidations>', count($validationSpecs), $dvItems);
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="3" topLeftCell="A4" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="19"/>'
            . $colsXml
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . $mergeXml
            . $dataValidationsXml
            . '</worksheet>';
    }

    /**
     * Build Sheet 2 XML: Tutor Instructions, Assessment Reference IDs & Institutional Grading Scale.
     *
     * @param  Collection<int, Assessment>  $assessments
     */
    private function buildInstructionsWorksheetXml(
        Course $course,
        ?CourseSection $section,
        Collection $assessments,
        ?string $tutorName
    ): string {
        $lines = [
            ['SmartEdge Tech Academy — Offline Excel Grading Guide', ''],
            ['Course', "{$course->code} — {$course->title}"],
            ['Section / Scope', $section ? $section->section_code : 'All Course Enrollments'],
            ['Prepared For', $tutorName ?: 'Course Instructor'],
            ['Generated At (UTC)', now()->toDateTimeString()],
            ['', ''],
            ['HOW TO USE THIS TEMPLATE', ''],
            ['Step 1', 'Open the "Grade Entry Sheet" tab (Sheet 1). Enrolled students and any existing grades are already filled in.'],
            ['Step 2', 'Type numeric scores into the yellow-tinted Score columns (between 0 and the column Max score).'],
            ['Step 3', 'Optionally add individual remarks in the matching Feedback column next to each score.'],
            ['Step 4', 'Leave a Score cell blank if you do not wish to grade or change that assessment yet.'],
            ['Step 5', 'Save the file (.xlsx or .csv) and click "Import Excel Grades" in the Instructor Portal or LMS Studio.'],
            ['', ''],
            ['OFFICIAL COURSE ASSESSMENTS', 'MAX POINTS'],
        ];

        foreach ($assessments as $ass) {
            $lines[] = [
                "[#{$ass->id}] {$ass->title}",
                (string) $ass->maximum_score . ' pts',
            ];
        }

        $lines[] = ['', ''];
        $lines[] = ['INSTITUTIONAL GRADING SCALE', 'GPA POINTS'];
        $lines[] = ['A (90% – 100%) · Distinction', '4.0'];
        $lines[] = ['B+ (85% – 89%) · Very Good', '3.5'];
        $lines[] = ['B (80% – 84%) · Good', '3.0'];
        $lines[] = ['C+ (75% – 79%) · Satisfactory Pass', '2.5'];
        $lines[] = ['C (70% – 74%) · Minimum Competency Pass', '2.0'];
        $lines[] = ['Below 70% · Remediation / Retake Required', '0.0 – 1.0'];

        $rowsXml = '';
        foreach ($lines as $idx => $pair) {
            $r = $idx + 1;
            $isHeader = in_array($r, [1, 7, 14, count($lines) - 6], true);
            $style = $r === 1 ? 1 : ($isHeader ? 3 : 5);
            $rowsXml .= sprintf('<row r="%d" ht="%d" customHeight="1">', $r, $r === 1 ? 26 : 20);
            $rowsXml .= $this->inlineStrCell("A{$r}", $pair[0], $style);
            $rowsXml .= $this->inlineStrCell("B{$r}", $pair[1], $style);
            $rowsXml .= '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols><col min="1" max="1" width="46" customWidth="1"/><col min="2" max="2" width="68" customWidth="1"/></cols>'
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }

    private function buildContentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function buildRootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function buildWorkbookXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="Grade Entry Sheet" sheetId="1" r:id="rId1"/>'
            . '<sheet name="Instructions &amp; Rubric" sheetId="2" r:id="rId2"/>'
            . '</sheets>'
            . '</workbook>';
    }

    private function buildWorkbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /**
     * Stylesheet indices (s="0" .. s="8"):
     * 0: Default
     * 1: Navy Title Banner (#0F172A bg, Bold White 12pt)
     * 2: Soft Info Subtitle (#EFF6FF bg, Navy 9.5pt)
     * 3: Column Header (#1E293B bg, Bold White 10pt, Thin Border)
     * 4: Score Column Header (#0369A1 bg, Bold White 10pt, Thin Border)
     * 5: Read-Only Identity Cell (#F8FAFC bg, Thin Border)
     * 6: Editable Score Input Cell (#FEFCE8 soft yellow bg, Bold Navy, Centered, 0.00 format, Thin Border)
     * 7: Editable Feedback Input Cell (#FFFFFF bg, Thin Border)
     * 8: Formula Summary Cell (#F1F5F9 bg, Bold Slate, Centered, Thin Border)
     */
    private function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1">'
            . '<numFmt numFmtId="164" formatCode="0.##"/>'
            . '</numFmts>'
            . '<fonts count="5">'
            . '<font><sz val="10"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><sz val="9.5"/><color rgb="FF1E3A8A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10.5"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="9">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFEFF6FF"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0369A1"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFEFCE8"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF1F5F9"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="9">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="5" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="6" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="7" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="4" fillId="8" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function inlineStrCell(string $cellRef, string $value, int $styleIdx): string
    {
        return sprintf(
            '<c r="%s" s="%d" t="inlineStr"><is><t xml:space="preserve">%s</t></is></c>',
            $cellRef,
            $styleIdx,
            $this->xmlEscape($value)
        );
    }

    private function numberCell(string $cellRef, float $value, int $styleIdx): string
    {
        $formatted = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return sprintf('<c r="%s" s="%d"><v>%s</v></c>', $cellRef, $styleIdx, $formatted);
    }

    private function formulaCell(string $cellRef, string $formula, int $styleIdx): string
    {
        return sprintf('<c r="%s" s="%d"><f>%s</f></c>', $cellRef, $styleIdx, $this->xmlEscape($formula));
    }

    private function xmlEscape(string $value): string
    {
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function colIndexToLetters(int $index): string
    {
        $letters = '';
        $n = $index;
        while ($n >= 0) {
            $letters = chr(65 + ($n % 26)) . $letters;
            $n = intdiv($n, 26) - 1;
        }

        return $letters;
    }

    private function colLettersToIndex(string $letters): int
    {
        $upper = strtoupper(trim($letters));
        $idx = 0;
        $len = strlen($upper);
        for ($i = 0; $i < $len; $i++) {
            $idx = ($idx * 26) + (ord($upper[$i]) - 64);
        }

        return max(0, $idx - 1);
    }

    /**
     * Extract 2D array of rows from an OpenXML .xlsx binary without requiring ext-zip or ext-dom.
     *
     * @return array<int, array<int, string>>
     */
    private function extractRowsFromXlsxBinary(string $binary): array
    {
        $files = $this->unpackPkzipEntries($binary);

        // Parse sharedStrings.xml if present (Excel stores repeated strings here when saved)
        $sharedStrings = [];
        if (isset($files['xl/sharedStrings.xml'])) {
            $ssXml = $files['xl/sharedStrings.xml'];
            if (preg_match_all('/<si\b[^>]*>(.*?)<\/si>/s', $ssXml, $siMatches)) {
                foreach ($siMatches[1] as $siInner) {
                    if (preg_match_all('/<t(?:\s+[^>]*)?>(.*?)<\/t>/s', $siInner, $tMatches)) {
                        $joined = '';
                        foreach ($tMatches[1] as $fragment) {
                            $joined .= html_entity_decode($fragment, ENT_QUOTES | ENT_XML1, 'UTF-8');
                        }
                        $sharedStrings[] = $joined;
                    } else {
                        $sharedStrings[] = '';
                    }
                }
            }
        }

        $sheetXml = $files['xl/worksheets/sheet1.xml'] ?? null;
        if ($sheetXml === null) {
            foreach ($files as $path => $content) {
                if (str_starts_with($path, 'xl/worksheets/sheet') && str_ends_with($path, '.xml')) {
                    $sheetXml = $content;
                    break;
                }
            }
        }

        if ($sheetXml === null) {
            throw new RuntimeException('No worksheet XML found inside uploaded .xlsx file.');
        }

        $rows = [];
        if (! preg_match_all('/<row\b[^>]*>(.*?)<\/row>/s', $sheetXml, $rowMatches)) {
            return [];
        }

        foreach ($rowMatches[1] as $rowInner) {
            $rowCells = [];
            $fallbackCol = 0;

            // Match both self-closing <c .../> and <c ...>...</c>
            if (preg_match_all('/<c\b([^>]*?)(?:\/>|>(.*?)<\/c>)/s', $rowInner, $cMatches, PREG_SET_ORDER)) {
                foreach ($cMatches as $cMatch) {
                    $attrs = $cMatch[1] ?? '';
                    $inner = $cMatch[2] ?? '';

                    $colIdx = $fallbackCol;
                    if (preg_match('/\br="([A-Za-z]+)\d+"/', $attrs, $refMatch)) {
                        $colIdx = $this->colLettersToIndex($refMatch[1]);
                    }
                    $fallbackCol = $colIdx + 1;

                    if ($inner === '') {
                        $rowCells[$colIdx] = '';
                        continue;
                    }

                    $cellType = '';
                    if (preg_match('/\bt="([^"]+)"/', $attrs, $typeMatch)) {
                        $cellType = $typeMatch[1];
                    }

                    $value = '';
                    if ($cellType === 's') {
                        if (preg_match('/<v>(.*?)<\/v>/s', $inner, $vMatch)) {
                            $ssIdx = (int) trim($vMatch[1]);
                            $value = $sharedStrings[$ssIdx] ?? '';
                        }
                    } elseif ($cellType === 'inlineStr') {
                        if (preg_match_all('/<t(?:\s+[^>]*)?>(.*?)<\/t>/s', $inner, $tMatches)) {
                            foreach ($tMatches[1] as $frag) {
                                $value .= html_entity_decode($frag, ENT_QUOTES | ENT_XML1, 'UTF-8');
                            }
                        }
                    } else {
                        if (preg_match('/<v>(.*?)<\/v>/s', $inner, $vMatch)) {
                            $value = html_entity_decode(trim($vMatch[1]), ENT_QUOTES | ENT_XML1, 'UTF-8');
                        } elseif (preg_match_all('/<t(?:\s+[^>]*)?>(.*?)<\/t>/s', $inner, $tMatches)) {
                            foreach ($tMatches[1] as $frag) {
                                $value .= html_entity_decode($frag, ENT_QUOTES | ENT_XML1, 'UTF-8');
                            }
                        }
                    }

                    $rowCells[$colIdx] = $value;
                }
            }

            $rows[] = $rowCells;
        }

        return $rows;
    }

    /**
     * Extract 2D array of rows from a UTF-8 CSV upload.
     *
     * @return array<int, array<int, string>>
     */
    private function extractRowsFromCsvString(string $rawCsv): array
    {
        // Strip UTF-8 BOM if present
        if (str_starts_with($rawCsv, "\xEF\xBB\xBF")) {
            $rawCsv = substr($rawCsv, 3);
        }

        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            return [];
        }
        fwrite($stream, $rawCsv);
        rewind($stream);

        $rows = [];
        while (($parsed = fgetcsv($stream)) !== false) {
            if ($parsed === [null]) {
                continue;
            }
            $rows[] = array_map(static fn ($v): string => (string) ($v ?? ''), $parsed);
        }
        fclose($stream);

        return $rows;
    }

    /**
     * Pack an associative map of relative file paths => XML contents into a valid PKZIP (.xlsx) binary.
     *
     * @param  array<string, string>  $entries
     */
    private function packPkzipArchive(array $entries): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $count = 0;

        foreach ($entries as $name => $content) {
            $compressed = gzdeflate($content, 6);
            if ($compressed === false) {
                throw new RuntimeException("Failed to compress XLSX entry {$name}.");
            }

            $crc = crc32($content);
            $compLen = strlen($compressed);
            $uncompLen = strlen($content);
            $nameLen = strlen($name);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034B50,
                20,
                0,
                8,
                0,
                0x5982,
                $crc,
                $compLen,
                $uncompLen,
                $nameLen,
                0
            ) . $name;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014B50,
                20,
                20,
                0,
                8,
                0,
                0x5982,
                $crc,
                $compLen,
                $uncompLen,
                $nameLen,
                0,
                0,
                0,
                0,
                32,
                $offset
            ) . $name;

            $localData .= $localHeader . $compressed;
            $centralDir .= $centralHeader;
            $offset += strlen($localHeader) + $compLen;
            $count++;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054B50,
            0,
            0,
            $count,
            $count,
            strlen($centralDir),
            $offset,
            0
        );

        return $localData . $centralDir . $eocd;
    }

    /**
     * Unpack PKZIP archive entries into [entryPath => inflatedString].
     *
     * @return array<string, string>
     */
    private function unpackPkzipEntries(string $binary): array
    {
        $eocdPos = strrpos($binary, "\x50\x4b\x05\x06");
        if ($eocdPos === false) {
            throw new RuntimeException('Invalid .xlsx archive header.');
        }

        $eocd = unpack('vdisk/vstart/ventries_disk/ventries/Vsize/Voffset', substr($binary, $eocdPos + 4, 16));
        if (! is_array($eocd)) {
            throw new RuntimeException('Corrupted .xlsx directory.');
        }

        $pos = (int) $eocd['offset'];
        $count = (int) $eocd['entries'];
        $entries = [];

        for ($i = 0; $i < $count; $i++) {
            if (substr($binary, $pos, 4) !== "\x50\x4b\x01\x02") {
                break;
            }
            $hdr = unpack('vver/vver_need/vflags/vmethod/vtime/vdate/Vcrc/Vcomp_size/Vuncomp_size/vname_len/vextra_len/vcomment_len/vdisk/vinternal/Vexternal/Vlocal_offset', substr($binary, $pos + 4, 42));
            if (! is_array($hdr)) {
                break;
            }
            $name = substr($binary, $pos + 46, (int) $hdr['name_len']);
            $pos += 46 + (int) $hdr['name_len'] + (int) $hdr['extra_len'] + (int) $hdr['comment_len'];

            // Only inflate XML / RELS files we actually inspect
            if (! str_ends_with($name, '.xml') && ! str_ends_with($name, '.rels')) {
                continue;
            }

            $localPos = (int) $hdr['local_offset'];
            if (substr($binary, $localPos, 4) !== "\x50\x4b\x03\x04") {
                continue;
            }
            $lhdr = unpack('vver/vflags/vmethod/vtime/vdate/Vcrc/Vcomp_size/Vuncomp_size/vname_len/vextra_len', substr($binary, $localPos + 4, 26));
            if (! is_array($lhdr)) {
                continue;
            }

            $dataStart = $localPos + 30 + (int) $lhdr['name_len'] + (int) $lhdr['extra_len'];
            $compData = substr($binary, $dataStart, (int) $hdr['comp_size']);

            if ((int) $hdr['method'] === 0) {
                $entries[$name] = $compData;
            } elseif ((int) $hdr['method'] === 8) {
                $inflated = @gzinflate($compData);
                if ($inflated !== false) {
                    $entries[$name] = $inflated;
                }
            }
        }

        return $entries;
    }
}
