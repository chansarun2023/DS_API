# Telegram Bot API Setup Guide

This guide will help you set up the Telegram Bot API for sending alerts in your Laravel application.

## 🚀 Quick Setup

### 1. Create a Telegram Bot

1. Open Telegram and search for `@BotFather`
2. Send `/start` to begin
3. Send `/newbot` to create a new bot
4. Follow the prompts to name your bot
5. Copy the **Bot Token** provided by BotFather

### 2. Get Your Chat ID

To send messages to yourself or a group:

**For personal chat:**

1. Send a message to your bot
2. Visit: `https://api.telegram.org/bot<YourBOTToken>/getUpdates`
3. Look for the `chat` object and copy the `id`

**For group chat:**

1. Add your bot to the group
2. Send a message mentioning the bot
3. Visit the same URL as above
4. Copy the group chat `id` (usually negative)

### 3. Environment Configuration

Add these variables to your `.env` file:

```env
# Telegram Bot Configuration
TELEGRAM_BOT_TOKEN=1234567890:ABCdefGHIjklMNOpqrsTUVwxyz
TELEGRAM_API_URL=https://api.telegram.org/bot
TELEGRAM_DEFAULT_CHAT_ID=123456789
```

### 4. Database Migration

Run the migration to create the telegram_alerts table:

```bash
php artisan migrate
```

## 📡 API Endpoints

### Send Custom Alert

```http
POST /api/telegram/send-alert
Content-Type: application/json

{
    "message": "Your alert message here",
    "alert_type": "error",
    "chat_id": "optional_specific_chat_id"
}
```

### Send Quick Alert

```http
POST /api/telegram/send-quick-alert
Content-Type: application/json

{
    "title": "System Alert",
    "message": "Server is running low on disk space",
    "alert_type": "warning",
    "chat_id": "optional_specific_chat_id"
}
```

### Get Bot Information

```http
GET /api/telegram/bot-info
```

### Test Connection

```http
GET /api/telegram/test-connection
```

### Get Alert History

```http
GET /api/telegram/alerts?page=1&per_page=20&status=sent&alert_type=error
```

### Get Statistics

```http
GET /api/telegram/statistics
```

## 🎯 Alert Types

-   `info` - ℹ️ Informational messages
-   `warning` - ⚠️ Warning messages
-   `error` - 🚨 Error messages
-   `success` - ✅ Success messages

## 📊 Usage Examples

### PHP (using Laravel)

```php
use App\Services\TelegramService;

$telegram = new TelegramService();

// Send simple alert
$telegram->sendAlert('Database backup completed!', 'success');

// Send quick alert with title
$telegram->sendQuickAlert(
    'Server Alert',
    'CPU usage is at 95%',
    'warning'
);
```

### cURL Examples

**Send Alert:**

```bash
curl -X POST http://yourapp.com/api/telegram/send-alert \
  -H "Content-Type: application/json" \
  -d '{
    "message": "System maintenance completed",
    "alert_type": "success"
  }'
```

**Send Quick Alert:**

```bash
curl -X POST http://yourapp.com/api/telegram/send-quick-alert \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Security Alert",
    "message": "Failed login attempt detected",
    "alert_type": "error"
  }'
```

**Test Connection:**

```bash
curl http://yourapp.com/api/telegram/test-connection
```

## 🔒 Security Notes

1. Keep your bot token secure - never commit it to version control
2. Use environment variables for sensitive configuration
3. Consider adding authentication middleware to your API routes
4. Monitor your bot's message rate limits

## 🛠️ Troubleshooting

### Bot not receiving messages?

-   Check if the bot token is correct
-   Ensure you've started a chat with the bot
-   Verify the chat ID is correct

### Getting "Forbidden" errors?

-   Make sure the bot is added to the group (if using group chat)
-   Check if the bot has permission to send messages

### Connection timeouts?

-   Verify your server can reach api.telegram.org
-   Check firewall settings

## 📚 Features

✅ Send custom alerts with different types  
✅ Format messages with emojis and timestamps  
✅ Track alert history and statistics  
✅ Test connection and bot information  
✅ Support for both personal and group chats  
✅ Error handling and logging  
✅ Database persistence for all alerts  
✅ Pagination for alert history

---

**Need help?** Check the Laravel logs in `storage/logs/laravel.log` for detailed error messages.
