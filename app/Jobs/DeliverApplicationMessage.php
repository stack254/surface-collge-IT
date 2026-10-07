<?php

namespace App\Jobs;

use App\Mail\ApplicationUpdateMail;
use App\Models\ApplicationMessage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Throwable;

class DeliverApplicationMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [30, 120, 300];

    public function __construct(public int $messageId) {}

    public function handle(): void
    {
        $message = ApplicationMessage::with('application')->findOrFail($this->messageId);
        if ($message->delivery_status === 'sent') {
            return;
        }
        Mail::to($message->application->email)->send(new ApplicationUpdateMail($message));
        $message->delivery_status = 'sent';
        $message->sent_at = now();
        $message->save();
    }

    public function failed(?Throwable $exception): void
    {
        ApplicationMessage::whereKey($this->messageId)->update(['delivery_status' => 'failed']);
    }
}
