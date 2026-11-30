<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ShipmentExceptionResource;
use App\Models\ShipmentException;
use App\Services\ExceptionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExceptionApiController extends Controller
{
    /**
     * Update/Resolve an exception (Admin/Operator only).
     */
    public function update(Request $request, int $id, ExceptionService $exceptionService): JsonResponse
    {
        if ($request->user()->isCustomer()) {
            abort(403, 'Customer tidak memiliki otorisasi untuk mengubah status exception.');
        }

        $exception = ShipmentException::findOrFail($id);

        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['OPEN', 'INVESTIGATING', 'RESOLVED'])],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
            'severity' => ['nullable', 'string', Rule::in(['LOW', 'MEDIUM', 'HIGH', 'CRITICAL'])],
        ]);

        if (isset($validated['status']) && $validated['status'] === 'RESOLVED') {
            $exception = $exceptionService->resolveException(
                $exception,
                $validated['resolution_notes'] ?? $exception->resolution_notes,
                $request->user()->id
            );
        } else {
            $exception->update(array_filter([
                'status' => $validated['status'] ?? null,
                'resolution_notes' => $validated['resolution_notes'] ?? null,
                'severity' => $validated['severity'] ?? null,
            ]));
        }

        return (new ShipmentExceptionResource($exception))
            ->response()
            ->setStatusCode(200);
    }
}
