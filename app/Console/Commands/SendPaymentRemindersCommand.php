<?php

namespace App\Console\Commands;

use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Finance\Models\Fee;
use App\Models\User;
use App\Support\Notifications\NotificationService;
use Illuminate\Console\Command;

class SendPaymentRemindersCommand extends Command
{
    protected $signature = 'finance:send-payment-reminders {--days=7 : Nombre de jours d’anticipation}';

    protected $description = 'Envoie les rappels des frais scolaires impayés';

    public function handle(NotificationService $notifications): int
    {
        $days = max(0, min(60, (int) $this->option('days')));
        $dueBefore = today()->addDays($days);
        $sent = 0;
        $fees = Fee::query()->where('is_active', true)->whereNotNull('due_at')->whereDate('due_at', '<=', $dueBefore)
            ->with('school')->get();

        foreach ($fees as $fee) {
            $enrollments = Enrollment::query()->where('school_id', $fee->school_id)->where('status', 'active')
                ->when($fee->school_class_id, fn ($query) => $query->where('school_class_id', $fee->school_class_id))
                ->when($fee->academic_year_id, fn ($query) => $query->where('academic_year_id', $fee->academic_year_id))
                ->with('student.parentLinks.parentProfile.user')->get();

            foreach ($enrollments as $enrollment) {
                $paid = $fee->allocations()->where('enrollment_id', $enrollment->getKey())
                    ->whereHas('payment', fn ($query) => $query->where('status', 'validated'))->sum('amount');
                $balance = max(0, $fee->amount - (int) $paid);
                if ($balance === 0) {
                    continue;
                }

                $links = $enrollment->student?->parentLinks ?? collect();
                $links = $links->filter(function ($link) use ($fee): bool {
                    $user = $link->parentProfile?->user;
                    if (! $user instanceof User) {
                        return false;
                    }

                    return ! $user->notifications()->where('data->type', 'payment_reminder')
                        ->where('data->fee_id', $fee->getKey())->whereDate('created_at', today())->exists();
                });
                if ($links->isEmpty()) {
                    continue;
                }

                $notifications->notifyParents($links, $fee->school, 'finance', [
                    'type' => 'payment_reminder', 'fee_id' => $fee->getKey(), 'enrollment_id' => $enrollment->getKey(),
                    'fee_name' => $fee->name, 'due_at' => $fee->due_at?->toDateString(), 'balance' => $balance,
                    'currency' => $fee->currency, 'message' => "Rappel : le solde de {$fee->name} est de {$balance} {$fee->currency}.",
                ], 'finance');
                $sent++;
            }
        }

        $this->info("Rappels envoyés pour {$sent} inscription(s).");

        return self::SUCCESS;
    }
}
