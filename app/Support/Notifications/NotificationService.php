<?php

namespace App\Support\Notifications;

use App\Models\Domain\Notifications\Models\NotificationPreference;
use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Schools\Models\School;
use App\Models\User;
use App\Notifications\PlatformNotification;
use Illuminate\Support\Collection;

class NotificationService
{
    /** @param array<string, mixed> $data */
    public function send(User $user, School $school, string $category, array $data): void
    {
        $preference = NotificationPreference::query()->where('school_id', $school->getKey())
            ->where('user_id', $user->getKey())->where('notification_type', $category)->first();
        $channels = $preference?->channels ?? ['internal'];
        $supportedChannels = array_values(array_intersect($channels, ['internal', 'email']));
        if ($supportedChannels === []) {
            return;
        }

        $data['title'] ??= match ($data['type'] ?? null) {
            'student_absence' => 'Absence enregistrée',
            'student_late' => 'Retard enregistré',
            'grade_published' => 'Nouvelle note',
            'bulletin_published' => 'Bulletin publié',
            'payment_reminder' => 'Rappel de paiement',
            'school_announcement' => 'Annonce de l’établissement',
            default => 'Nouvelle notification',
        };

        $user->notify(new PlatformNotification([...$data, 'school_id' => $school->getKey()], $supportedChannels));
    }

    /** @param iterable<ParentStudent> $links
     * @param  array<string, mixed>  $data
     */
    public function notifyParents(iterable $links, School $school, string $category, array $data, ?string $linkPermission = null): void
    {
        $notified = [];
        foreach ($links as $link) {
            $profile = $link->parentProfile;
            $user = $profile?->user;
            if ($link->status !== 'active' || ! $profile?->portal_enabled || $profile->status !== 'active' || $user === null) {
                continue;
            }
            if ($linkPermission !== null && ! $link->allows($linkPermission, $school->getKey())) {
                continue;
            }
            if (isset($notified[$user->getKey()])) {
                continue;
            }
            $this->send($user, $school, $category, $data);
            $notified[$user->getKey()] = true;
        }
    }

    /** @param Collection<int, User> $users
     * @param  array<string, mixed>  $data
     */
    public function notifyUsers(Collection $users, School $school, string $category, array $data): void
    {
        foreach ($users->unique(fn (User $user) => $user->getKey()) as $user) {
            $this->send($user, $school, $category, $data);
        }
    }
}
