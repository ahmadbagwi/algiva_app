<?php

namespace App\Psb;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\HttpException;

final class GatewayFailure extends HttpException
{
    public function __construct(public readonly string $reason, string $message, int $status = 502)
    {
        parent::__construct($status, $message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['payment_error' => $this->reason, 'message' => $this->getMessage()], $this->getStatusCode());
    }
}
