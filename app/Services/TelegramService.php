<?php

namespace App\Services;

use App\Models\TelegramAlerts;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Support\Facades\Log;

class TelegramService
{
    private $client;
    private $botToken;
    private $apiUrl;
    private $defaultChatId;

    public function __construct()
    {
        $this->client = new Client([
            'timeout' => 30,
            'connect_timeout' => 10,
        ]);

        $this->botToken = config('services.telegram.bot_token');
        $this->apiUrl = config('services.telegram.api_url');
        $this->defaultChatId = config('services.telegram.default_chat_id');
    }

    /**
     * Send an alert message to Telegram
     *
     * @param string $message
     * @param string $alertType
     * @param string|null $chatId
     * @return array
     */
    public function sendAlert(string $message, string $alertType = TelegramAlerts::TYPE_INFO, ?string $chatId = null): array
    {
        $chatId = $chatId ?? $this->defaultChatId;

        if (!$this->botToken) {
            return [
                'success' => false,
                'error' => 'Telegram bot token not configured'
            ];
        }

        if (!$chatId) {
            return [
                'success' => false,
                'error' => 'Chat ID not provided'
            ];
        }

        // Create alert record
        $alert = TelegramAlerts::create([
            'chat_id' => $chatId,
            'message' => $message,
            'alert_type' => $alertType,
            'status' => TelegramAlerts::STATUS_PENDING,
        ]);

        try {
            // Format message with emoji based on alert type
            $formattedMessage = $this->formatMessage($message, $alertType);

            $response = $this->client->post($this->apiUrl . $this->botToken . '/sendMessage', [
                'json' => [
                    'chat_id' => $chatId,
                    'text' => $formattedMessage,
                    'parse_mode' => 'Markdown',
                ],
            ]);

            $responseData = json_decode($response->getBody()->getContents(), true);

            if ($responseData['ok']) {
                // Update alert as sent
                $alert->update([
                    'status' => TelegramAlerts::STATUS_SENT,
                    'sent_at' => now(),
                ]);

                return [
                    'success' => true,
                    'message_id' => $responseData['result']['message_id'],
                    'alert_id' => $alert->id
                ];
            } else {
                // Handle specific error cases
                $errorDescription = $responseData['description'] ?? 'Unknown error';
                $errorMessage = $errorDescription;

                // Check if it's a supergroup upgrade error
                if (str_contains($errorDescription, 'group chat was upgraded to a supergroup chat')) {
                    $newChatId = $this->handleSupergroupUpgrade($chatId);

                    if ($newChatId) {
                        // Retry with the new chat ID
                        return $this->sendAlert($message, $alertType, $newChatId);
                    } else {
                        $errorMessage = 'Group was upgraded to supergroup. Please update your chat ID manually.';
                    }
                }

                // Update alert as failed
                $alert->update([
                    'status' => TelegramAlerts::STATUS_FAILED,
                    'error_message' => $errorMessage,
                ]);

                return [
                    'success' => false,
                    'error' => $errorMessage
                ];
            }

        } catch (RequestException $e) {
            $errorMessage = $e->getMessage();

            // Check if it's a supergroup upgrade error in the exception
            if (str_contains($errorMessage, 'group chat was upgraded to a supergroup chat')) {
                $newChatId = $this->handleSupergroupUpgrade($chatId);

                if ($newChatId) {
                    // Retry with the new chat ID
                    return $this->sendAlert($message, $alertType, $newChatId);
                } else {
                    $errorMessage = 'Group was upgraded to supergroup. Please update your chat ID manually.';
                }
            }

            // Update alert as failed
            $alert->update([
                'status' => TelegramAlerts::STATUS_FAILED,
                'error_message' => $errorMessage,
            ]);

            Log::error('Telegram API Error: ' . $errorMessage);

            return [
                'success' => false,
                'error' => 'Failed to send message: ' . $errorMessage
            ];
        }
    }

    /**
     * Handle supergroup upgrade by trying to get the new chat ID
     *
     * @param string $oldChatId
     * @return string|null
     */
    private function handleSupergroupUpgrade(string $oldChatId): ?string
    {
        try {
            // Try to get chat information which might return the new chat ID
            $response = $this->client->get($this->apiUrl . $this->botToken . '/getChat', [
                'query' => ['chat_id' => $oldChatId]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['ok'] && isset($data['result']['id'])) {
                $newChatId = $data['result']['id'];

                // Log the new chat ID for manual update
                Log::info("Group upgraded to supergroup. Old ID: {$oldChatId}, New ID: {$newChatId}");

                return (string) $newChatId;
            }
        } catch (RequestException $e) {
            Log::error('Failed to get new chat ID after supergroup upgrade: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Get chat information and help identify supergroup issues
     *
     * @param string|null $chatId
     * @return array
     */
    public function getChatInfo(?string $chatId = null): array
    {
        $chatId = $chatId ?? $this->defaultChatId;

        if (!$this->botToken) {
            return [
                'success' => false,
                'error' => 'Bot token not configured'
            ];
        }

        if (!$chatId) {
            return [
                'success' => false,
                'error' => 'Chat ID not provided'
            ];
        }

        try {
            $response = $this->client->get($this->apiUrl . $this->botToken . '/getChat', [
                'query' => ['chat_id' => $chatId]
            ]);

            $data = json_decode($response->getBody()->getContents(), true);

            if ($data['ok']) {
                $chatInfo = $data['result'];

                return [
                    'success' => true,
                    'chat_info' => [
                        'id' => $chatInfo['id'],
                        'type' => $chatInfo['type'],
                        'title' => $chatInfo['title'] ?? null,
                        'username' => $chatInfo['username'] ?? null,
                        'is_supergroup' => $chatInfo['type'] === 'supergroup',
                        'can_send_messages' => $chatInfo['can_send_messages'] ?? false,
                    ]
                ];
            } else {
                return [
                    'success' => false,
                    'error' => $data['description'] ?? 'Failed to get chat info'
                ];
            }
        } catch (RequestException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Send a quick alert with predefined format
     *
     * @param string $title
     * @param string $message
     * @param string $alertType
     * @param string|null $chatId
     * @return array
     */
    public function sendQuickAlert(string $title, string $message, string $alertType = TelegramAlerts::TYPE_INFO, ?string $chatId = null): array
    {
        $formattedMessage = "*{$title}*\n\n{$message}";
        return $this->sendAlert($formattedMessage, $alertType, $chatId);
    }

    /**
     * Format message with emoji based on alert type
     *
     * @param string $message
     * @param string $alertType
     * @return string
     */
    private function formatMessage(string $message, string $alertType): string
    {
        $emoji = match ($alertType) {
            TelegramAlerts::TYPE_ERROR => '🚨',
            TelegramAlerts::TYPE_WARNING => '⚠️',
            TelegramAlerts::TYPE_SUCCESS => '✅',
            TelegramAlerts::TYPE_INFO => 'ℹ️',
            default => 'ℹ️',
        };

        $timestamp = now()->format('Y-m-d H:i:s');

        return "{$emoji} *Alert - " . ucfirst($alertType) . "*\n\n{$message}\n\n📅 {$timestamp}";
    }

    /**
     * Get bot information
     *
     * @return array
     */
    public function getBotInfo(): array
    {
        if (!$this->botToken) {
            return [
                'success' => false,
                'error' => 'Bot token not configured'
            ];
        }

        try {
            $response = $this->client->get($this->apiUrl . $this->botToken . '/getMe');
            $data = json_decode($response->getBody()->getContents(), true);

            return [
                'success' => true,
                'bot_info' => $data['result']
            ];
        } catch (RequestException $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Test connection to Telegram API
     *
     * @return array
     */
    public function testConnection(): array
    {
        return $this->getBotInfo();
    }
}
