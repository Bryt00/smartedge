<?php

declare(strict_types=1);

namespace App\Enums;

enum ApplicationStatus: string
{
    case New = 'new';
    case UnderReview = 'under_review';
    case Approved = 'approved';
    case Denied = 'denied';
    case Waitlisted = 'waitlisted';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New Submission',
            self::UnderReview => 'Under Review',
            self::Approved => 'Officially Admitted',
            self::Denied => 'Application Denied',
            self::Waitlisted => 'Waitlisted (Cohort at Capacity)',
        };
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::New => 'badge-new',
            self::UnderReview => 'badge-review',
            self::Approved => 'badge-approved',
            self::Denied => 'badge-denied',
            self::Waitlisted => 'badge-pending',
        };
    }
}
