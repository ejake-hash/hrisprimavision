<?php

namespace App\Domains\Ess\Http\Controllers;

use App\Domains\Ess\Http\Resources\NotificationResource;
use App\Domains\Ess\Models\Notification;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** The signed-in user's own notification feed (FR-ESS-5). No permission gate — every user has one. */
class NotificationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Notification::query()->where('user_id', $request->user()->id);

        if ($request->boolean('unread')) {
            $query->unread();
        }

        return NotificationResource::collection($query->orderByDesc('id')->paginate(30));
    }

    public function unreadCount(Request $request): JsonResponse
    {
        $count = Notification::query()->where('user_id', $request->user()->id)->unread()->count();

        return response()->json(['data' => ['unread' => $count]]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 403);

        $notification->update(['read_at' => now()]);

        return response()->json(['data' => new NotificationResource($notification)]);
    }

    public function markAllRead(Request $request): JsonResponse
    {
        $updated = Notification::query()
            ->where('user_id', $request->user()->id)
            ->unread()
            ->update(['read_at' => now()]);

        return response()->json(['data' => ['marked' => $updated]]);
    }
}
