<?php

declare(strict_types=1);

namespace App\Http\Controllers\Budget;

use App\Actions\Budget\PayBillAllocation;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\PayBillRequest;
use App\Models\Allocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

class BillPaymentController extends Controller
{
    public function store(
        PayBillRequest $request,
        Allocation $allocation,
        PayBillAllocation $action,
    ): RedirectResponse {
        Gate::authorize('payBill', $allocation);

        $payload = $request->payload();

        $action->handle(
            user: $request->user(),
            allocation: $allocation,
            amount: $payload['amount'],
            paymentMethod: $payload['payment_method'],
            occurredOn: $payload['occurred_on'],
            note: $payload['note'],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Tagihan berhasil ditandai dibayar.',
        ]);

        return back();
    }
}
