<?php

declare(strict_types=1);

namespace App\Events;

use App\Models\Application;
use App\Models\FinanceRecord;
use App\Models\StudentProfile;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ApplicantAdmitted
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Application $application,
        public readonly StudentProfile $student,
        public readonly FinanceRecord $invoice
    ) {}
}
