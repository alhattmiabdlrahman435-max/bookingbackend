<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;

class SendPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $userId,
        public string $title,
        public string $body,
        public array $data = []
    ) {}

    public function handle(): void
    {
        $user = User::find($this->userId);
        
        if (!$user || empty($user->fcm_token)) {
            return;
        }

        try {
            if (!app()->bound(Messaging::class)) {
                Log::info("[FCM Simulation] To: {$user->phone} - Title: {$this->title} - Body: {$this->body}");
                return;
            }

            $messaging = app(Messaging::class);
            
            // Format data values as string for FCM compatibility
            $formattedData = [];
            foreach ($this->data as $key => $value) {
                $formattedData[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value);
            }

            $message = CloudMessage::new()
                ->withNotification(Notification::create($this->title, $this->body))
                ->withData($formattedData)
                ->toToken($user->fcm_token);

            $messaging->send($message);
        } catch (\Throwable $e) {
            Log::warning("[FCM Error] Failed to send push notification to user {$this->userId}: " . $e->getMessage());
        }
    }
}
