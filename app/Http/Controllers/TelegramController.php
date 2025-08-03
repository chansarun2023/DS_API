<?php

namespace App\Http\Controllers;

use App\Models\TelegramAlerts;
use App\Services\TelegramService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\Rule;

class TelegramController extends Controller
{
    private $telegramService;

    public function __construct(TelegramService $telegramService)
    {
        $this->telegramService = $telegramService;
    }

    /**
     * Send a custom alert message
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendAlert(Request $request): JsonResponse
    {
        $request->validate([
            'message' => 'required|string|max:4096',
            'alert_type' => [
                'nullable',
                'string',
                Rule::in([
                    TelegramAlerts::TYPE_INFO,
                    TelegramAlerts::TYPE_WARNING,
                    TelegramAlerts::TYPE_ERROR,
                    TelegramAlerts::TYPE_SUCCESS
                ])
            ],
            'chat_id' => 'nullable|string',
        ]);

        $result = $this->telegramService->sendAlert(
            $request->input('message'),
            $request->input('alert_type', TelegramAlerts::TYPE_INFO),
            $request->input('chat_id')
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Send a quick alert with title and message
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function sendQuickAlert(Request $request): JsonResponse
    {
        $request->validate([

            'name' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:50',
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:4096',
            'alert_type' => [
                'nullable',
                'string',
                Rule::in([
                    TelegramAlerts::TYPE_INFO,
                    TelegramAlerts::TYPE_WARNING,
                    TelegramAlerts::TYPE_ERROR,
                    TelegramAlerts::TYPE_SUCCESS
                ])
            ],
            'chat_id' => 'nullable|string',
        ]);

        // Build a formatted message with contact details
        $formattedMessage = $request->input('message');

        // Add contact information if provided
        $contactDetails = [];
        if ($request->filled('name')) {
            $contactDetails[] = "👤 *Name:* " . $request->input('name');
        }
        if ($request->filled('email')) {
            $contactDetails[] = "📧 *Email:* " . $request->input('email');
        }
        if ($request->filled('phone')) {
            $contactDetails[] = "📱 *Phone:* " . $request->input('phone');
        }

        if (!empty($contactDetails)) {
            $formattedMessage .= "\n\n" . implode("\n", $contactDetails);
        }

        $result = $this->telegramService->sendQuickAlert(
            $request->input('title'),
            $formattedMessage,
            $request->input('alert_type', TelegramAlerts::TYPE_INFO),
            $request->input('chat_id')
        );

        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Get bot information
     *
     * @return JsonResponse
     */
    public function getBotInfo(): JsonResponse
    {
        $result = $this->telegramService->getBotInfo();
        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Test Telegram connection
     *
     * @return JsonResponse
     */
    public function testConnection(): JsonResponse
    {
        $result = $this->telegramService->testConnection();
        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Get chat information
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getChatInfo(Request $request): JsonResponse
    {
        $result = $this->telegramService->getChatInfo($request->input('chat_id'));
        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * Get alert history
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function getAlertHistory(Request $request): JsonResponse
    {
        $request->validate([
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
            'status' => [
                'nullable',
                'string',
                Rule::in([
                    TelegramAlerts::STATUS_PENDING,
                    TelegramAlerts::STATUS_SENT,
                    TelegramAlerts::STATUS_FAILED
                ])
            ],
            'alert_type' => [
                'nullable',
                'string',
                Rule::in([
                    TelegramAlerts::TYPE_INFO,
                    TelegramAlerts::TYPE_WARNING,
                    TelegramAlerts::TYPE_ERROR,
                    TelegramAlerts::TYPE_SUCCESS
                ])
            ],
        ]);

        $query = TelegramAlerts::query();

        // Filter by status if provided
        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        // Filter by alert type if provided
        if ($request->has('alert_type')) {
            $query->where('alert_type', $request->input('alert_type'));
        }

        // Order by latest first
        $query->orderBy('created_at', 'desc');

        // Paginate results
        $perPage = $request->input('per_page', 15);
        $alerts = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $alerts->items(),
            'pagination' => [
                'current_page' => $alerts->currentPage(),
                'last_page' => $alerts->lastPage(),
                'per_page' => $alerts->perPage(),
                'total' => $alerts->total(),
            ]
        ]);
    }

    /**
     * Get alert statistics
     *
     * @return JsonResponse
     */
    public function getStatistics(): JsonResponse
    {
        $stats = [
            'total_alerts' => TelegramAlerts::count(),
            'sent_alerts' => TelegramAlerts::where('status', TelegramAlerts::STATUS_SENT)->count(),
            'failed_alerts' => TelegramAlerts::where('status', TelegramAlerts::STATUS_FAILED)->count(),
            'pending_alerts' => TelegramAlerts::where('status', TelegramAlerts::STATUS_PENDING)->count(),
            'alerts_by_type' => [
                'info' => TelegramAlerts::where('alert_type', TelegramAlerts::TYPE_INFO)->count(),
                'warning' => TelegramAlerts::where('alert_type', TelegramAlerts::TYPE_WARNING)->count(),
                'error' => TelegramAlerts::where('alert_type', TelegramAlerts::TYPE_ERROR)->count(),
                'success' => TelegramAlerts::where('alert_type', TelegramAlerts::TYPE_SUCCESS)->count(),
            ],
            'recent_alerts' => TelegramAlerts::latest()->take(5)->get(['id', 'alert_type', 'status', 'created_at']),
        ];

        return response()->json([
            'success' => true,
            'statistics' => $stats
        ]);
    }
}
