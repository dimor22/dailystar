<?php

namespace Tests\Feature;

use App\Livewire\ContactForm;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

class ContactFormTest extends TestCase
{
    private array $valid = [
        'name' => 'Jane Parent',
        'email' => 'jane@example.com',
        'subject' => 'A question',
        'message' => 'I have a question about DailyStars.',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeTime();
    }

    public function test_legitimate_submission_sends_the_existing_mail_and_resets_the_form(): void
    {
        Mail::shouldReceive('raw')->once()->withArgs(fn ($body, $callback) =>
            str_contains($body, 'From: Jane Parent <jane@example.com>') && $callback instanceof \Closure
        );

        $form = Livewire::test(ContactForm::class)->set($this->valid);
        $this->travel(3)->seconds();
        $form->call('submit')->assertHasNoErrors()->assertSet('submitted', true)->assertSet('message', '');
        $form->assertSet('startedAt', now()->timestamp);
    }

    public function test_contact_mail_retains_the_recipient_reply_to_and_subject(): void
    {
        Event::fake([MessageSent::class]);
        config(['mail.default' => 'array', 'services.marketing.contact_email' => 'contact@example.com']);
        $form = Livewire::test(ContactForm::class)->set($this->valid);
        $this->travel(3)->seconds();
        $form->call('submit')->assertHasNoErrors();

        Event::assertDispatched(MessageSent::class, function ($event) {
            return $event->message->getTo()[0]->getAddress() === 'contact@example.com'
                && $event->message->getReplyTo()[0]->getAddress() === 'jane@example.com'
                && $event->message->getSubject() === 'DailyStars Contact: A question';
        });
    }

    public function test_honeypot_is_silently_discarded(): void
    {
        Mail::shouldReceive('raw')->never();
        $form = Livewire::test(ContactForm::class)->set($this->valid)->set('website', 'spam');
        $this->travel(3)->seconds();
        $form->call('submit')->assertHasNoErrors()->assertSet('submitted', true);
    }

    public function test_submitting_too_soon_is_silently_discarded(): void
    {
        Mail::shouldReceive('raw')->never();
        $form = Livewire::test(ContactForm::class)->set($this->valid);
        $this->travel(2)->seconds();
        $form->call('submit')->assertHasNoErrors()->assertSet('submitted', true);
    }

    public function test_silent_rejections_count_toward_the_attempt_limit(): void
    {
        Mail::shouldReceive('raw')->never();
        $form = Livewire::test(ContactForm::class);
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $form->set($this->valid)->call('submit')->assertSet('submitted', true);
        }
        $form->set($this->valid)->call('submit')->assertHasErrors(['rateLimit']);
    }

    public function test_timestamp_cannot_be_changed_by_the_client(): void
    {
        Mail::shouldReceive('raw')->never();
        $this->expectException(CannotUpdateLockedPropertyException::class);
        Livewire::test(ContactForm::class)->set('startedAt', now()->subMinute()->timestamp);
    }

    public function test_attempts_are_limited_across_new_form_instances_and_expire(): void
    {
        Mail::shouldReceive('raw')->once();
        $form = Livewire::test(ContactForm::class);
        $this->travel(3)->seconds();
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $form->set($this->valid)->set('email', 'invalid')->call('submit')->assertHasErrors(['email']);
        }

        Livewire::test(ContactForm::class)->set($this->valid)->call('submit')
            ->assertHasErrors(['rateLimit'])->assertSee('600 seconds');

        $this->travel(601)->seconds();
        $form->set($this->valid)->call('submit')->assertHasNoErrors()->assertSet('submitted', true);
    }

    public function test_identical_submissions_are_silently_discarded(): void
    {
        Mail::shouldReceive('raw')->once();
        $form = Livewire::test(ContactForm::class)->set($this->valid);
        $this->travel(3)->seconds();
        $form->call('submit')->assertSet('submitted', true);
        $this->travel(3)->seconds();
        $form->set($this->valid)->call('submit')->assertHasNoErrors()->assertSet('submitted', true);
    }

    public function test_success_does_not_reset_the_attempt_limit(): void
    {
        Mail::shouldReceive('raw')->times(3);
        $form = Livewire::test(ContactForm::class);
        for ($attempt = 0; $attempt < 3; $attempt++) {
            $this->travel(3)->seconds();
            $form->set($this->valid)->set('subject', 'Question '.$attempt)->call('submit')
                ->assertHasNoErrors()->assertSet('submitted', true);
        }

        $this->travel(3)->seconds();
        $form->set($this->valid)->call('submit')->assertHasErrors(['rateLimit']);
    }

    public function test_invalid_data_and_whitespace_only_messages_do_not_send_mail(): void
    {
        Mail::shouldReceive('raw')->never();
        $form = Livewire::test(ContactForm::class);
        $this->travel(3)->seconds();
        $form->set(['name' => '', 'email' => 'invalid', 'subject' => '', 'message' => '           '])
            ->call('submit')->assertHasErrors(['name', 'email', 'subject', 'message']);
        $form->set($this->valid)->set('message', str_repeat('a', 3001))
            ->call('submit')->assertHasErrors(['message' => 'max']);
    }

    public function test_disabled_form_blocks_existing_instances_and_does_not_affect_other_mail(): void
    {
        Event::fake([MessageSent::class]);
        $form = Livewire::test(ContactForm::class)->set($this->valid);
        $this->travel(3)->seconds();
        config(['services.marketing.contact_form_enabled' => false]);

        $form->call('submit')->assertSee('Our contact form is temporarily unavailable.')
            ->assertDontSee('Send Message');
        Event::assertNotDispatched(MessageSent::class);

        Mail::raw('Unrelated notification', fn ($mail) => $mail->to('recipient@example.com')->subject('Notification'));
        Event::assertDispatchedTimes(MessageSent::class, 1);
    }

    public function test_contact_page_hides_the_form_when_disabled_and_has_no_legacy_post_endpoint(): void
    {
        config(['services.marketing.contact_form_enabled' => false]);
        $this->get('/contact')->assertOk()
            ->assertSee('Our contact form is temporarily unavailable. Please try again later. Thank you for your patience.')
            ->assertDontSee('Send Message');
        $this->post('/contact', $this->valid)->assertStatus(405);
    }
}
