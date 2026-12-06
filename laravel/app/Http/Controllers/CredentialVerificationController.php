<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\StudentProfile;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class CredentialVerificationController extends Controller
{
    /**
     * Verify official student enrollment credential and badge status.
     */
    public function verify(Request $request, string $studentNumber): InertiaResponse
    {
        $cleanNumber = strtoupper(trim($studentNumber));

        $student = StudentProfile::query()
            ->where('student_number', $cleanNumber)
            ->first();

        $verificationHash = null;
        $studentPayload = null;
        if ($student) {
            $verificationHash = strtoupper(hash('sha256', $student->student_number . '|' . $student->created_at?->timestamp . '|SmartEdgeVerified'));
            $studentPayload = [
                'id' => $student->id,
                'student_number' => $student->student_number,
                'full_name' => $student->full_name,
                'program_name' => $student->program_name,
                'cohort' => $student->cohort,
                'photo_url' => $student->photo_url,
                'status' => $student->status,
                'created_at' => $student->created_at?->format('F d, Y'),
            ];
        }

        return Inertia::render('Public/VerifyCredential', [
            'student' => $studentPayload,
            'studentNumber' => $cleanNumber,
            'isVerified' => $student !== null,
            'statusBadge' => $student?->isGraduated() ? 'Verified Alumnus / Graduate' : ($student ? 'Active Enrolled Student' : 'Not Found'),
            'verifiedLearnerBanner' => 'Officially Verified Learner',
            'credentialStanding' => $student?->isGraduated() ? 'Degree / Credential Conferred' : 'In Progress',
            'verificationHash' => $verificationHash,
            'verifiedAt' => now(),
            'title' => ($student ? 'Verified Credential: ' . $student->full_name : 'Credential Not Found') . ' | SmartEdge Tech Academy',
        ]);
    }
}
