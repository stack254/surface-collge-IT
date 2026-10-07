<?php

namespace App\Actions\Admissions;

use App\Jobs\DeliverApplicationMessage;
use App\Models\ApplicationMessage;
use App\Models\CollegeApplication;
use App\Models\User;

class SendApplicationMessage
{
    public function handle(CollegeApplication $application, string $subject, string $body, string $kind = 'message', ?User $author = null): ApplicationMessage
    {
        $message = $application->messages()->create(['user_id' => $author?->id, 'subject' => $subject, 'body' => $body, 'kind' => $kind]);
        DeliverApplicationMessage::dispatch($message->id)->afterCommit();

        return $message;
    }
}
