<?php

namespace App\Http\Controllers\Api\V1\Finance;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Finance\PaymentResource;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Finance\Models\Fee;
use App\Models\Domain\Finance\Models\Payment;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'enrollment_id' => ['sometimes', 'uuid', Rule::exists('enrollments', 'id')->where('school_id', $school->getKey())],
            'status' => ['sometimes', Rule::in(['validated', 'cancelled'])],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $query = Payment::query()->where('school_id', $school->getKey())->with(['allocations.fee', 'allocations.enrollment'])
            ->when(isset($filters['status']), fn ($builder) => $builder->where('status', $filters['status']))
            ->when(isset($filters['from']), fn ($builder) => $builder->whereDate('paid_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn ($builder) => $builder->whereDate('paid_at', '<=', $filters['to']))
            ->when(isset($filters['enrollment_id']), fn ($builder) => $builder->whereHas('allocations', fn ($allocations) => $allocations->where('enrollment_id', $filters['enrollment_id'])))
            ->latest('paid_at');

        return response()->json(PaymentResource::collection($query->paginate($filters['per_page'] ?? 25))->response()->getData(true));
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'method' => ['sometimes', Rule::in(['cash', 'bank_transfer', 'cheque', 'mobile_money', 'other'])],
            'paid_at' => ['sometimes', 'date'],
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.enrollment_id' => ['required', 'uuid', Rule::exists('enrollments', 'id')->where('school_id', $school->getKey())],
            'allocations.*.fee_id' => ['required', 'uuid', Rule::exists('fees', 'id')->where('school_id', $school->getKey())->where('is_active', true)],
            'allocations.*.amount' => ['required', 'integer', 'min:1'],
        ]);

        $payment = DB::transaction(function () use ($data, $request, $school): Payment {
            $amount = collect($data['allocations'])->sum('amount');
            $payment = Payment::query()->create([
                'school_id' => $school->getKey(),
                'reference' => 'PAY-'.Str::upper(Str::random(12)),
                'receipt_number' => 'REC-'.now()->format('Ymd').'-'.Str::upper(Str::random(8)),
                'amount' => $amount,
                'currency' => 'XOF',
                'status' => 'validated',
                'method' => $data['method'] ?? 'cash',
                'paid_at' => $data['paid_at'] ?? now(),
                'recorded_by_user_id' => $request->user()?->getKey(),
            ]);

            foreach ($data['allocations'] as $allocation) {
                $enrollment = Enrollment::query()->where('school_id', $school->getKey())->findOrFail($allocation['enrollment_id']);
                $fee = Fee::query()->where('school_id', $school->getKey())->where('is_active', true)->findOrFail($allocation['fee_id']);
                abort_if($fee->school_class_id !== null && $fee->school_class_id !== $enrollment->school_class_id, 422, 'Ce frais ne s’applique pas à la classe de cette inscription.');
                abort_if($fee->academic_year_id !== null && $fee->academic_year_id !== $enrollment->academic_year_id, 422, 'Ce frais ne s’applique pas à l’année de cette inscription.');
                abort_if($fee->currency !== 'XOF', 422, 'La devise du paiement doit correspondre à celle du frais.');

                $alreadyPaid = DB::table('payment_allocations')->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
                    ->where('payment_allocations.fee_id', $fee->getKey())->where('payment_allocations.enrollment_id', $enrollment->getKey())
                    ->where('payments.status', 'validated')->sum('payment_allocations.amount');
                abort_if($fee->amount < $allocation['amount'] + $alreadyPaid, 422, 'Le montant affecté dépasse le solde restant de ce frais.');

                $payment->allocations()->create([...$allocation]);
            }
            $payment->auditEvents()->create([
                'user_id' => $request->user()?->getKey(), 'event' => 'validated',
                'details' => ['amount' => $amount, 'allocation_count' => count($data['allocations'])], 'occurred_at' => now(),
            ]);

            return $payment;
        });

        return response()->json(PaymentResource::make($payment->load(['allocations.fee', 'allocations.enrollment'])), 201);
    }

    public function show(School $school, string $paymentId): JsonResponse
    {
        $payment = Payment::query()->where('school_id', $school->getKey())->with(['allocations.fee', 'allocations.enrollment', 'auditEvents'])->findOrFail($paymentId);

        return response()->json(PaymentResource::make($payment));
    }

    public function cancel(Request $request, School $school, string $paymentId): JsonResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:1000']]);
        $payment = DB::transaction(function () use ($data, $request, $school, $paymentId): Payment {
            $payment = Payment::query()->where('school_id', $school->getKey())->lockForUpdate()->findOrFail($paymentId);
            abort_if($payment->status !== 'validated', 409, 'Seul un paiement validé peut être annulé.');
            $payment->update([
                'status' => 'cancelled', 'cancelled_by_user_id' => $request->user()?->getKey(),
                'cancelled_at' => now(), 'cancellation_reason' => $data['reason'],
            ]);
            $payment->auditEvents()->create([
                'user_id' => $request->user()?->getKey(), 'event' => 'cancelled',
                'details' => ['reason' => $data['reason']], 'occurred_at' => now(),
            ]);

            return $payment;
        });

        return response()->json(PaymentResource::make($payment->load(['allocations.fee', 'allocations.enrollment', 'auditEvents'])));
    }

    public function balance(School $school, string $enrollmentId): JsonResponse
    {
        $enrollment = Enrollment::query()->where('school_id', $school->getKey())->findOrFail($enrollmentId);
        $fees = Fee::query()->where('school_id', $school->getKey())->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('school_class_id')->orWhere('school_class_id', $enrollment->school_class_id))
            ->where(fn (Builder $query) => $query->whereNull('academic_year_id')->orWhere('academic_year_id', $enrollment->academic_year_id))
            ->get();
        $items = $fees->map(function (Fee $fee) use ($enrollment): array {
            $paid = DB::table('payment_allocations')->join('payments', 'payments.id', '=', 'payment_allocations.payment_id')
                ->where('payment_allocations.fee_id', $fee->getKey())->where('payment_allocations.enrollment_id', $enrollment->getKey())
                ->where('payments.status', 'validated')->sum('payment_allocations.amount');

            return ['fee_id' => $fee->getKey(), 'name' => $fee->name, 'type' => $fee->type, 'amount' => $fee->amount, 'paid' => (int) $paid, 'balance' => max(0, $fee->amount - $paid), 'currency' => $fee->currency, 'due_at' => $fee->due_at?->toDateString()];
        });

        return response()->json(['enrollment_id' => $enrollment->getKey(), 'total_due' => $items->sum('amount'), 'total_paid' => $items->sum('paid'), 'balance' => $items->sum('balance'), 'currency' => 'XOF', 'fees' => $items]);
    }

    public function report(Request $request, School $school): JsonResponse
    {
        $filters = $request->validate([
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);
        $payments = Payment::query()->where('school_id', $school->getKey())
            ->when(isset($filters['from']), fn ($query) => $query->whereDate('paid_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn ($query) => $query->whereDate('paid_at', '<=', $filters['to']));
        $validated = (clone $payments)->where('status', 'validated');
        $byMethod = (clone $validated)->selectRaw('method, COUNT(*) as payment_count, SUM(amount) as amount')
            ->groupBy('method')->orderBy('method')->get();

        return response()->json([
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'currency' => 'XOF',
            'received_amount' => (int) (clone $validated)->sum('amount'),
            'validated_payment_count' => (clone $validated)->count(),
            'cancelled_amount' => (int) (clone $payments)->where('status', 'cancelled')->sum('amount'),
            'cancelled_payment_count' => (clone $payments)->where('status', 'cancelled')->count(),
            'by_method' => $byMethod,
        ]);
    }
}
