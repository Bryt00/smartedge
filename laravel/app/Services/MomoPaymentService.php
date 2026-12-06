<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Payments\Gateways\MtnMomoGateway;

/**
 * Backward-compatible service wrapper forwarding to MtnMomoGateway.
 */
class MomoPaymentService extends MtnMomoGateway
{
}
