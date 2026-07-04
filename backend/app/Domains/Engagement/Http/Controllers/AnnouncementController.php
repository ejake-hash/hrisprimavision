<?php

namespace App\Domains\Engagement\Http\Controllers;

use App\Domains\Engagement\Models\Announcement;
use App\Domains\Ess\Services\Notifier;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Company announcements (FR-ESS-7). Everyone reads published ones; engagement.manage authors them. */
class AnnouncementController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('engagement.view'), 403);

        $query = Announcement::query()->orderByDesc('id');
        if (! $request->user()->can('engagement.manage')) {
            $query->published();
        }

        return response()->json(['data' => $query->get()]);
    }

    public function store(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('engagement.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'audience' => ['nullable', 'string', 'max:32'],
            'publish' => ['boolean'],
        ]);

        $announcement = Announcement::create([
            'title' => $data['title'],
            'body' => $data['body'],
            'audience' => $data['audience'] ?? 'all',
            'created_by' => $request->user()->id,
            'published_at' => ($data['publish'] ?? true) ? now() : null,
        ]);

        if ($announcement->published_at) {
            $this->notifier->toApprovers($request->user()->tenant_id, 'engagement.view', 'announcement.published',
                $announcement->title, 'Pengumuman baru dari perusahaan', ['announcement_id' => $announcement->id, 'url' => '/engagement']);
        }

        return response()->json(['data' => $announcement], 201);
    }

    public function publish(Request $request, Announcement $announcement): JsonResponse
    {
        abort_unless($request->user()->can('engagement.manage'), 403);

        if ($announcement->published_at === null) {
            $announcement->update(['published_at' => now()]);
            $this->notifier->toApprovers($request->user()->tenant_id, 'engagement.view', 'announcement.published',
                $announcement->title, 'Pengumuman baru dari perusahaan', ['announcement_id' => $announcement->id, 'url' => '/engagement']);
        }

        return response()->json(['data' => $announcement->refresh()]);
    }
}
