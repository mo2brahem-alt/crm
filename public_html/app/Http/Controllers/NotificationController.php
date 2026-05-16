<?php

namespace App\Http\Controllers;

use App\Services\PortalNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(
        private readonly PortalNotificationService $portalNotificationService,
    ) {
    }

    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user(), 403);

        return response()->json(
            $this->portalNotificationService->summaryFor(
                $request->user(),
                (int) max(1, min(20, $request->integer('limit') ?: 10)),
            ),
        );
    }

    public function markAsRead(Request $request, string $notification): JsonResponse
    {
        abort_unless($request->user(), 403);

        $record = $this->portalNotificationService->markAsRead($request->user(), $notification);
        abort_unless($record, 404);

        return response()->json([
            'success' => true,
        ]);
    }

    public function markAllAsRead(Request $request): JsonResponse
    {
        abort_unless($request->user(), 403);

        return response()->json([
            'success' => true,
            'marked_count' => $this->portalNotificationService->markAllAsRead($request->user()),
        ]);
    }
}
