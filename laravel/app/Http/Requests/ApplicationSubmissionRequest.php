<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ApplicationSubmissionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $consentRaw = strtolower(trim((string) ($this->input('consent') ?? $this->input('declaration') ?? $this->input('consent_accepted') ?? '')));

        $highestEducation = trim((string) ($this->input('highestEducation') ?: $this->input('educationLevel', '')));
        $institution = trim((string) $this->input('institution', ''));
        $completionYear = trim((string) $this->input('completionYear', ''));
        if ($institution !== '') {
            $highestEducation = trim($highestEducation . ' — ' . $institution . ($completionYear !== '' ? " ({$completionYear})" : ''));
        }

        $emergencyContact = trim((string) ($this->input('emergencyContact') ?: $this->input('emergencyName', '')));
        $emergencyRelation = trim((string) $this->input('emergencyRelation', ''));
        if ($emergencyContact !== '' && $emergencyRelation !== '' && !str_contains($emergencyContact, $emergencyRelation)) {
            $emergencyContact .= " ({$emergencyRelation})";
        }

        $address = trim((string) $this->input('address', ''));
        $city = trim((string) $this->input('city', ''));
        $county = trim((string) $this->input('county', ''));
        $locationParts = array_values(array_filter([$address, $city, $county], static fn (string $v): bool => $v !== ''));
        $mergedAddress = implode(', ', array_unique($locationParts));

        $statement = trim((string) ($this->input('message') ?: $this->input('statement', '')));
        $extraNotes = [];
        if (($middleName = trim((string) $this->input('middleName', ''))) !== '') {
            $extraNotes[] = "Middle Name: {$middleName}";
        }
        if (($intake = trim((string) $this->input('intake', ''))) !== '') {
            $extraNotes[] = "Preferred Intake: {$intake}";
        }
        if (($altProgram = trim((string) $this->input('alternativeProgram', ''))) !== '') {
            $extraNotes[] = "Alternative Program: {$altProgram}";
        }
        if (($priorExp = trim((string) $this->input('priorExperience', ''))) !== '') {
            $extraNotes[] = "Prior Experience: {$priorExp}";
        }
        if (($sponsor = trim((string) $this->input('sponsorName', ''))) !== '') {
            $extraNotes[] = "Sponsor: {$sponsor}";
        }
        if (($support = trim((string) $this->input('supportNeeds', ''))) !== '') {
            $extraNotes[] = "Support Needs: {$support}";
        }
        $mergedMessage = $statement;
        if ($extraNotes !== []) {
            $mergedMessage = trim($statement . "\n\n" . implode(' | ', $extraNotes));
        }

        $rawPrograms = $this->input('programs');
        $rawProgram = $this->input('program');

        $programsList = [];
        if (is_array($rawPrograms)) {
            $programsList = array_values(array_unique(array_filter(array_map('trim', $rawPrograms))));
        } elseif (is_string($rawPrograms) && $rawPrograms !== '') {
            $programsList = array_values(array_unique(array_filter(array_map('trim', explode(',', $rawPrograms)))));
        }

        if ($programsList === [] && is_string($rawProgram) && trim($rawProgram) !== '') {
            $programsList = array_values(array_unique(array_filter(array_map('trim', explode(',', $rawProgram)))));
        }

        $primaryProgram = $programsList[0] ?? (is_string($rawProgram) ? trim($rawProgram) : '');
        $combinedProgramName = implode(', ', $programsList);

        $this->merge([
            'programs' => $programsList,
            'program' => $combinedProgramName !== '' ? $combinedProgramName : $primaryProgram,
            'email' => strtolower(trim((string) $this->input('email', ''))),
            'highestEducation' => mb_substr($highestEducation, 0, 180),
            'emergencyContact' => mb_substr($emergencyContact, 0, 180),
            'address' => mb_substr($mergedAddress, 0, 500),
            'message' => mb_substr($mergedMessage, 0, 3000),
            'consent_accepted' => in_array($consentRaw, ['1', 'true', 'yes', 'on', 'accepted'], true),
        ]);
    }

    public function rules(): array
    {
        return [
            'website' => ['nullable', 'string', 'max:255'],
            'firstName' => ['required', 'string', 'max:120'],
            'lastName' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180'],
            'phone' => ['required', 'string', 'max:80'],
            'gender' => ['nullable', 'string', Rule::in(config('smartedge.genders', []))],
            'dob' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'applicantType' => ['required', 'string', Rule::in(config('smartedge.applicant_types', []))],
            'programCategory' => ['nullable', 'string', 'max:120'],
            'programs' => ['nullable', 'array', 'min:1'],
            'programs.*' => ['string', 'max:180'],
            'program' => ['required', 'string', 'max:500'],
            'cohort_id' => ['nullable', 'integer', 'exists:cohorts,id'],
            'cohort' => ['nullable', 'string', 'max:120'],
            'awardLevel' => ['nullable', 'string', 'max:120'],
            'deliveryMode' => ['required', 'string', Rule::in(config('smartedge.delivery_modes', []))],
            'studySchedule' => ['nullable', 'string', Rule::in(config('smartedge.study_schedules', []))],
            'fundingType' => ['nullable', 'string', Rule::in(config('smartedge.funding_types', []))],
            'highestEducation' => ['nullable', 'string', 'max:180'],
            'emergencyContact' => ['nullable', 'string', 'max:180'],
            'emergencyPhone' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:500'],
            'message' => ['nullable', 'string', 'max:3000'],
            'consent_accepted' => ['accepted'],
            'transcript_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'id_document_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
            'passport_photo_file' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'consent_accepted.accepted' => 'You must accept the application privacy and accuracy statement.',
            'email.email' => 'Enter a valid email address.',
            'dob.date_format' => 'Enter a valid date of birth.',
            'dob.before_or_equal' => 'Enter a valid date of birth.',
            'transcript_file.max' => 'Academic transcript file size cannot exceed 5 MB.',
            'id_document_file.max' => 'National ID / Passport document size cannot exceed 5 MB.',
            'passport_photo_file.max' => 'Passport photo size cannot exceed 5 MB.',
            'passport_photo_file.mimes' => 'Passport photo must be a JPG or PNG image.',
        ];
    }
}
