<?php

namespace App\Services;

use App\Models\EmailLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Sends customer-facing e-mail and keeps an audit trail against the record it
 * relates to, so staff can see exactly what a customer was sent and when.
 * A mail failure never breaks the admin action that triggered it.
 */
class LoggedMailer
{
    public function send(Model $about, string $type, ?string $to, Mailable $mail): bool
    {
        if (! $to || ! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        $subject = $mail->envelope()->subject ?? $type;

        try {
            Mail::to($to)->send($mail);
            $this->log($about, $type, $to, $subject, 'sent');

            return true;
        } catch (\Throwable $e) {
            Log::error("E-mail [{$type}] to {$to} failed", ['exception' => $e]);
            $this->log($about, $type, $to, $subject, 'failed', $e->getMessage());

            return false;
        }
    }

    /** Internal alert to the dealership inbox — not logged against the record. */
    public function notifyDealer(Mailable $mail): void
    {
        $to = config('motoworld.notify_email') ?: config('motoworld.email');
        try {
            Mail::to($to)->send($mail);
        } catch (\Throwable $e) {
            Log::warning('Dealer alert e-mail failed', ['exception' => $e]);
        }
    }

    private function log(Model $about, string $type, string $to, string $subject, string $status, ?string $error = null): void
    {
        EmailLog::create([
            'emailable_type' => $about->getMorphClass(),
            'emailable_id' => $about->getKey(),
            'type' => $type,
            'recipient' => $to,
            'subject' => $subject,
            'status' => $status,
            'error' => $error ? mb_substr($error, 0, 1000) : null,
            'sent_by' => Auth::id(),
        ]);
    }
}
