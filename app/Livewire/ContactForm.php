<?php

namespace App\Livewire;

use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Throwable;

class ContactForm extends Component
{
    public string $name = '';
    public string $email = '';
    public string $subject = '';
    public string $message = '';
    public string $website = '';
    public bool $submitted = false;

    #[Locked]
    public int $startedAt;

    public function mount(): void
    {
        $this->startedAt = now()->timestamp;
    }

    public function submit(): void
    {
        if (! config('services.marketing.contact_form_enabled')) {
            return;
        }

        $this->resetErrorBag();
        $this->submitted = false;
        $ip = request()->ip() ?? 'unknown';
        $rateKey = 'contact-form:'.hash('sha256', $ip);

        try {
            $seconds = Cache::lock($rateKey.':lock', 5)->block(2, function () use ($rateKey) {
                if (RateLimiter::tooManyAttempts($rateKey, 3)) {
                    return max(1, RateLimiter::availableIn($rateKey));
                }

                RateLimiter::hit($rateKey, 600);
                return 0;
            });
        } catch (LockTimeoutException $exception) {
            $seconds = 2;
        }

        if ($seconds > 0) {
            $this->addError('rateLimit', "Too many attempts. Please try again in {$seconds} seconds.");
            return;
        }

        if ($this->website !== '' || now()->timestamp - $this->startedAt < 3) {
            $this->finish();
            return;
        }

        $this->name = trim($this->name);
        $this->email = trim($this->email);
        $this->subject = trim($this->subject);
        $this->message = trim($this->message);

        $payload = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120'],
            'subject' => ['required', 'string', 'max:140'],
            'message' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $fingerprint = hash_hmac('sha256', json_encode([$ip, $payload]), config('app.key'));
        if (! Cache::add('contact-form:duplicate:'.$fingerprint, true, 600)) {
            $this->finish();
            return;
        }

        $recipient = (string) config('services.marketing.contact_email');

        try {
            Mail::raw(
                "New DailyStars message\n\n"
                . "From: {$payload['name']} <{$payload['email']}>\n"
                . "Subject: {$payload['subject']}\n\n"
                . $payload['message'],
                fn ($mail) => $mail
                    ->to($recipient)
                    ->replyTo($payload['email'], $payload['name'])
                    ->subject('DailyStars Contact: '.$payload['subject'])
            );
        } catch (Throwable $exception) {
            Log::warning('Marketing contact email failed; message logged instead.', [
                'error' => $exception->getMessage(),
                'contact' => $payload,
            ]);

            Log::info('Marketing contact payload', $payload);
        }

        $this->finish();
    }

    private function finish(): void
    {
        $this->reset('name', 'email', 'subject', 'message', 'website');
        $this->submitted = true;
        $this->startedAt = now()->timestamp;
    }

    public function render()
    {
        return view('livewire.contact-form');
    }
}
