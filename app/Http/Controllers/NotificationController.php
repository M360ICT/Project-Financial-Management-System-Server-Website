<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    public function markAsRead(Request $request, string $id): RedirectResponse
    {
        $user = $request->user();

        /** @var DatabaseNotification|null $notification */
        $notification = DatabaseNotification::query()->find($id);

        if ($notification === null) {
            abort(404);
        }

        if (
            (int) $notification->notifiable_id !== (int) $user->id
            || $notification->notifiable_type !== $user->getMorphClass()
        ) {
            abort(403, 'You do not have permission to modify this notification.');
        }

        $notification->markAsRead();

        return redirect()
            ->back()
            ->with('success', 'Notification marked as read.');
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        $request->user()
            ->unreadNotifications()
            ->update(['read_at' => now()]);

        return redirect()
            ->back()
            ->with('success', 'All notifications marked as read.');
    }
}
