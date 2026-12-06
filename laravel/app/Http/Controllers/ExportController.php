<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\DepartmentAssignment;
use App\Models\User;
use App\Models\WorkflowCase;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportController extends Controller
{
    public function exportCsv(Request $request): Response|StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $role = $user->primaryRoleSlug();
        $type = (string) $request->query('type', 'cases');
        $departmentSlug = trim((string) $request->query('department', ''));

        if ($type === 'assignments') {
            if (! $user->can('export', DepartmentAssignment::class)) {
                return response()->json(['ok' => false, 'error' => 'Not authorized.'], 403);
            }

            AuditLog::record('assignment_export', 'export', 'assignments', [], (int) $user->id, $request);

            return response()->streamDownload(static function (): void {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['Department', 'Staff ID', 'Name', 'Position', 'Assigned Role', 'Assignment Type', 'Assigned At']);

                $rows = DepartmentAssignment::query()
                    ->with(['department', 'staff'])
                    ->where('status', 'active')
                    ->get()
                    ->sortBy(static fn (DepartmentAssignment $a): string => ($a->department?->name ?? '') . '|' . ($a->staff?->full_name ?? ''));

                foreach ($rows as $row) {
                    fputcsv($out, self::sanitizeCsvRow([
                        $row->department?->name ?? '',
                        $row->staff_id,
                        $row->staff?->full_name ?? '',
                        $row->staff?->position ?? '',
                        $row->assigned_role,
                        $row->assignment_type,
                        $row->assigned_at?->toDateTimeString() ?? '',
                    ]));
                }
                fclose($out);
            }, 'smartedge-staff-assignments.csv', [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Cache-Control' => 'private, no-store',
            ]);
        }

        if (! $user->can('export', WorkflowCase::class)) {
            return response()->json(['ok' => false, 'error' => 'Not authorized.'], 403);
        }

        if ($role === 'admissions_leadership') {
            $departmentSlug = 'admissions-enrollment';
        } elseif (! $user->can('viewAll', \App\Models\Department::class)) {
            $departmentSlug = (string) $user->primaryDepartmentSlug();
        }

        $caseQuery = WorkflowCase::query()->with(['department', 'assignedStaff']);
        if ($departmentSlug !== '') {
            $caseQuery->whereHas('department', static function ($q) use ($departmentSlug): void {
                $q->where('slug', $departmentSlug);
            });
        }
        if ($role === 'super_admin') {
            $caseQuery->where('confidentiality', 'standard');
        }

        AuditLog::record('case_export', 'export', $departmentSlug ?: 'all', [], (int) $user->id, $request);

        return response()->streamDownload(static function () use ($caseQuery): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Case ID', 'Department', 'Title', 'Requester', 'Status', 'Stage', 'Assigned', 'Priority', 'Updated']);

            foreach ($caseQuery->orderByDesc('updated_at')->cursor() as $case) {
                fputcsv($out, self::sanitizeCsvRow([
                    $case->case_id,
                    $case->department?->name ?? '',
                    $case->title,
                    $case->requester_type,
                    $case->status,
                    $case->stage,
                    $case->assignedStaff?->full_name ?? ($case->assigned_name ?: 'Unassigned'),
                    $case->priority,
                    $case->updated_at?->toDateTimeString() ?? '',
                ]));
            }
            fclose($out);
        }, 'smartedge-workflow-cases.csv', [
            'Content-Type' => 'text/csv; charset=utf-8',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function downloadStaffRegister(Request $request): Response|BinaryFileResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->can('export', DepartmentAssignment::class)) {
            return response('Not authorized to download the staff register.', 403);
        }

        $file = storage_path('app/private/downloads/SmartEdge_Department_Staff_Assignments.xlsx');

        if (! is_file($file)) {
            return response('The staff register is not available.', 404);
        }

        AuditLog::record(
            'staff_register_download',
            'file',
            'SmartEdge_Department_Staff_Assignments.xlsx',
            [],
            (int) $user->id,
            $request
        );

        return response()->download($file, 'SmartEdge_Department_Staff_Assignments.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Prevent CSV formula injection by neutralizing characters that trigger spreadsheet execution.
     */
    public static function sanitizeCsvRow(array $row): array
    {
        return array_map(static function ($val): mixed {
            if (! is_string($val)) {
                return $val;
            }
            if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                return "'" . $val;
            }
            return $val;
        }, $row);
    }
}
