<div>
    @if (! config('services.marketing.contact_form_enabled'))
        <p class="marketing-copy mt-5">Our contact form is temporarily unavailable. Please try again later. Thank you for your patience.</p>
    @else
        @if ($submitted)
            <div class="mt-5 rounded-2xl border border-emerald-300 bg-emerald-50 px-4 py-3 font-semibold text-emerald-800" role="status">
                Thanks for reaching out. I read every message and will reply soon.
            </div>
        @endif

        <form wire:submit="submit" class="mt-6 grid gap-4">
            <div hidden aria-hidden="true">
                <label for="contact-website">Website</label>
                <input id="contact-website" name="website" type="text" wire:model="website" tabindex="-1" autocomplete="off">
            </div>

            @error('rateLimit') <p class="marketing-error" role="alert">{{ $message }}</p> @enderror

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="name" class="marketing-label">Name</label>
                    <input id="name" type="text" wire:model="name" class="marketing-input" required maxlength="100">
                    @error('name') <p class="marketing-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="email" class="marketing-label">Email</label>
                    <input id="email" type="email" wire:model="email" class="marketing-input" required maxlength="120">
                    @error('email') <p class="marketing-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="subject" class="marketing-label">Subject</label>
                <input id="subject" type="text" wire:model="subject" class="marketing-input" required maxlength="140">
                @error('subject') <p class="marketing-error">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="message" class="marketing-label">Message</label>
                <textarea id="message" wire:model="message" rows="7" class="marketing-input" required maxlength="3000"></textarea>
                @error('message') <p class="marketing-error">{{ $message }}</p> @enderror
            </div>

            <div class="pt-1">
                <button type="submit" wire:loading.attr="disabled" wire:target="submit" class="marketing-btn marketing-btn-primary">Send Message</button>
            </div>
        </form>
    @endif
</div>
