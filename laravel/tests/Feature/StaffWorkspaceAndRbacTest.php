<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase;
use Inertia\Testing\AssertableInertia as Assert;

class StaffWorkspaceAndRbacTest extends TestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/workspace');
        $response->assertRedirect('/login');

        $responseAudit = $this->get('/workspace/audit');
        $responseAudit->assertRedirect('/login');
    }

    public function test_pure_student_is_forbidden_from_staff_workspace(): void
    {
        $studentUser = User::whereHas('roles', function ($q): void {
            $q->where('slug', 'student');
        })->whereDoesntHave('roles', function ($q): void {
            $q->whereIn('slug', ['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'finance', 'department_officer', 'instructor']);
        })->first();

        if ($studentUser) {
            $response = $this->actingAs($studentUser)->get('/workspace');
            $response->assertStatus(403);
        } else {
            $this->markTestSkipped('No student-only user found in database.');
        }
    }

    public function test_staff_can_view_unified_workspace(): void
    {
        $staffUser = User::whereHas('roles', function ($q): void {
            $q->whereIn('slug', ['super_admin', 'academy_director', 'admissions_leadership', 'department_lead', 'finance']);
        })->first();

        if (! $staffUser) {
            $this->markTestSkipped('No staff user found in database.');
        }

        $response = $this->actingAs($staffUser)->get('/workspace');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Staff/Workspace', false)
            ->where('headerTitle', 'Staff Workspace'));
    }

    public function test_super_admin_can_access_audit_trail_and_filter(): void
    {
        $superAdmin = User::whereHas('roles', function ($q): void {
            $q->where('slug', 'super_admin');
        })->first();

        if (! $superAdmin) {
            $this->markTestSkipped('Super admin user must exist.');
        }

        $response = $this->actingAs($superAdmin)->get('/workspace/audit');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Staff/AuditLog', false)
            ->where('auditHeading', 'System Activity & Transaction Log'));

        // Test filter
        $filterResponse = $this->actingAs($superAdmin)->get('/workspace/audit?action=momo_payment_cleared');
        $filterResponse->assertStatus(200);
        $filterResponse->assertInertia(fn (Assert $page) => $page
            ->component('Staff/AuditLog', false)
            ->where('filters.action', 'momo_payment_cleared'));
    }

    public function test_unauthorized_staff_forbidden_from_audit_trail(): void
    {
        $officer = User::whereHas('roles', function ($q): void {
            $q->where('slug', 'department_officer');
        })->whereDoesntHave('roles', function ($q): void {
            $q->whereIn('slug', ['super_admin', 'academy_director']);
        })->first();

        if ($officer) {
            $response = $this->actingAs($officer)->get('/workspace/audit');
            $response->assertStatus(403);
        } else {
            $this->markTestSkipped('No department_officer user found in database.');
        }
    }

    public function test_legacy_portals_backward_compatibility(): void
    {
        $superAdmin = User::whereHas('roles', function ($q): void {
            $q->where('slug', 'super_admin');
        })->first();

        if (! $superAdmin) {
            $this->markTestSkipped('Super admin user must exist.');
        }

        $this->actingAs($superAdmin)->get('/super-admin')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/admissions-control')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/department')->assertStatus(200);
        $this->actingAs($superAdmin)->get('/finance')->assertStatus(200);
    }
}
