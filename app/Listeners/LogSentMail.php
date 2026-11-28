<?php

namespace App\Listeners;

use App\Models\EmailLog;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Str;
use Throwable;

/** Keeps a simple record of every email the application sent, for support questions. */
class LogSentMail
{
    public function handle(MessageSent $event): void
    {
        try {
            $message = $event->message;
            $to = collect($message->getTo())->map(fn ($address) => $address->getAddress())->implode(', ');
            $notification = $event->data['__laravel_notification'] ?? null;

            EmailLog::create([
                'recipient' => Str::limit($to, 250, ''),
                'subject' => Str::limit((string) $message->getSubject(), 250, ''),
                'notification' => $notification ? class_basename($notification) : null,
                'status' => 'sent',
            ]);
        } catch (Throwable $e) {
            report($e); // logging must never stop an email
        }
    }
}
