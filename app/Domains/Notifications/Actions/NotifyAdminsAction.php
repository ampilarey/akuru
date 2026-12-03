<?php

namespace App\Domains\Notifications\Actions;

use App\Domains\Identity\Actions\ListUsersWithRoleAction;
use App\Domains\Notifications\Notifications\NewAdmissionApplication;
use App\Domains\Notifications\Notifications\NewContactMessage;
use Illuminate\Notifications\Notification as BaseNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Tell the administrators about something a visitor sent (NEXT_WORK_PLAN
 * H7c, moved out of the website's admission and contact controllers).
 */
class NotifyAdminsAction
{
    /** The admission application just submitted. */
    public function ofAdmissionApplication(object $application): void
    {
        $this->send(new NewAdmissionApplication($application));
    }

    /** The contact message just sent. */
    public function ofContactMessage(object $message): void
    {
        $this->send(new NewContactMessage($message));
    }

    private function send(BaseNotification $notification): void
    {
        $adminUsers = app(ListUsersWithRoleAction::class)->users('admin');
        if ($adminUsers->count() > 0) {
            Notification::send($adminUsers, $notification);
        }
    }
}
