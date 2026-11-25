<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use App\Payments\PaymentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Public, read-only endpoints for the storefront. Reads straight from the database,
 * so a method enabled in the admin panel shows up on the next request.
 * Secrets are never returned: only what each driver's instructions() chooses to expose.
 */
class PaymentApiController extends Controller
{
    public function index(): JsonResponse
    {
        $methods = PaymentMethod::where('is_active', true)
            ->orderBy('sort_order')->orderBy('id')
            ->get(['id', 'driver', 'name', 'description'])
            ->map(fn ($m) => ['id' => $m->id, 'driver' => $m->driver, 'name' => $m->name, 'description' => $m->description]);

        return $this->json(['data' => $methods]);
    }

    public function instructions(Request $request, int $id, PaymentManager $payments): JsonResponse
    {
        $validator = Validator::make($request->query(), [
            'amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'reference' => ['nullable', 'string', 'max:50', 'alpha_dash'],
        ]);
        if ($validator->fails()) {
            return $this->json(['message' => 'Invalid request', 'errors' => $validator->errors()], 422);
        }

        $method = PaymentMethod::where('is_active', true)->find($id);
        $driver = $method ? $payments->driver($method->driver) : null;
        if (!$method || !$driver) {
            return $this->json(['message' => 'Payment method not available'], 404);
        }

        $input = $validator->validated();

        return $this->json(['data' => [
            'method' => ['id' => $method->id, 'driver' => $method->driver, 'name' => $method->name],
            'payment' => $driver->instructions($method->config ?? [], (float) $input['amount'], $input['reference'] ?? null),
        ]]);
    }

    private function json(array $body, int $status = 200): JsonResponse
    {
        return response()->json($body, $status)->header('Cache-Control', 'no-store');
    }
}
