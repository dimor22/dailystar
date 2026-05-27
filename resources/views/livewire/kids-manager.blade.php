<div class="space-y-6 grid grid-cols-1 lg:grid-cols-2 gap-4">

    <div class="kid-card h-fit lg:sticky lg:top-6">
        <h1 class="kid-title">Manage Kids</h1>
        <p class="mt-1 text-slate-600">Add, edit, or remove kid profiles.</p>

        <form wire:submit="{{ $editingKidId ? 'updateKid' : 'createKid' }}" autocomplete="off" class="mt-6 grid gap-4 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">Name</label>
                <input wire:model.live="formName" type="text" name="kid_name" autocomplete="off" class="w-full rounded-xl border border-slate-300 px-3 py-2" placeholder="Kid name">
                @error('formName') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">PIN (4 digits)</label>
                <input wire:model.live="formPin" type="text" name="kid_pin" autocomplete="off" maxlength="4" inputmode="numeric" class="w-full rounded-xl border border-slate-300 px-3 py-2" placeholder="1234">
                @error('formPin') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">Avatar</label>
                <select wire:model.live="formAvatar" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    @foreach($avatarOptions as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                @error('formAvatar') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">Avatar Image (Optional)</label>
                <input wire:model.live="formAvatarImage" type="file" accept=".jpeg,.jpg,.png,.webp,.avif,image/jpeg,image/png,image/webp,image/avif" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                <p class="mt-1 text-xs text-slate-500">Accepted: jpeg, jpg, png, webp · Max 1MB</p>
                @error('formAvatarImage') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

                @if($formAvatarImage || $currentAvatarImagePath)
                    <div class="mt-3 flex items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3">
                        <img
                            src="{{ $formAvatarImage ? $formAvatarImage->temporaryUrl() : \Illuminate\Support\Facades\Storage::url($currentAvatarImagePath) }}"
                            alt="Avatar preview"
                            class="h-14 w-14 rounded-full object-cover bg-white p-1"
                        >
                        <div class="min-w-0">
                            <p class="text-xs font-semibold text-slate-500">Avatar image preview</p>
                            <button
                                type="button"
                                wire:click="removeAvatarImage"
                                class="mt-1 rounded-lg border border-red-300 px-2 py-1 text-xs font-bold text-red-600"
                            >
                                Remove image
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            @if($formAvatarImage || $currentAvatarImagePath)
                <div>
                    <label class="mb-1 block text-sm font-semibold text-slate-700">Show As</label>
                    <select wire:model.live="formAvatarDisplayMode" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                        <option value="emoji">Emoji</option>
                        <option value="image">Image</option>
                    </select>
                    @error('formAvatarDisplayMode') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endif

            <div>
                <label class="mb-1 block text-sm font-semibold text-slate-700">Color</label>
                <select wire:model.live="formColor" class="w-full rounded-xl border border-slate-300 px-3 py-2">
                    @foreach($colorOptions as $option)
                        <option value="{{ $option['class'] }}">{{ $option['label'] }}</option>
                    @endforeach
                </select>
                @error('formColor') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="md:col-span-2 flex flex-wrap gap-3">
                <button type="submit" class="kid-btn kid-btn-primary">
                    {{ $editingKidId ? 'Update Kid' : 'Add Kid' }}
                </button>

                @if($editingKidId)
                    <button type="button" wire:click="cancelEdit" class="kid-btn kid-btn-warn">Cancel</button>
                @endif
            </div>

            <div class="md:col-span-2">
                <label class="mb-2 block text-sm font-semibold text-slate-700">Assigned Tasks</label>
                <p class="mb-2 text-xs text-slate-500">New task assignments default to Mon-Fri. You can customize days per task below.</p>

                @if($editingKidId)
                    <div class="grid gap-2 rounded-xl border border-slate-200 p-3 sm:grid-cols-2">
                        @forelse($availableTasks as $task)
                            <div class="rounded-lg border border-slate-200 px-3 py-2 text-sm font-semibold text-slate-700">
                                <label class="inline-flex items-center gap-2">
                                    <input wire:model.live="assignedTaskIds" type="checkbox" value="{{ $task->id }}" class="h-4 w-4 rounded border-slate-300">
                                    <span>{{ $task->title }} ({{ $task->points }} pts)</span>
                                </label>

                                @if(in_array($task->id, $assignedTaskIds, true))
                                    <div class="mt-2">
                                        <p class="text-xs uppercase tracking-wide text-slate-500">Show on days</p>
                                        <div class="mt-1 flex flex-wrap gap-2">
                                            @foreach($weekDays as $day)
                                                <label class="inline-flex items-center gap-1 rounded-md border border-slate-200 px-2 py-1 text-xs font-semibold text-slate-700">
                                                    <input
                                                        type="checkbox"
                                                        wire:model.live="assignedTaskDays.{{ $task->id }}"
                                                        value="{{ $day }}"
                                                        class="h-3.5 w-3.5 rounded border-slate-300"
                                                    >
                                                    <span>{{ ucfirst(substr($day, 0, 3)) }}</span>
                                                </label>
                                            @endforeach
                                        </div>

                                        @error('assignedTaskDays.'.$task->id)
                                            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                        @enderror

                                        @if(in_array($task->id, $completedTaskIdsToday, true))
                                            <button
                                                type="button"
                                                wire:click="resetTaskForKid({{ $task->id }})"
                                                class="mt-2 rounded-lg bg-slate-700 px-2 py-1 text-xs font-bold text-white"
                                            >
                                                Reset Today
                                            </button>
                                        @endif
                                    </div>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-slate-500">No tasks available yet. Create tasks first.</p>
                        @endforelse
                    </div>
                    @error('assignedTaskIds') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    @error('assignedTaskIds.*') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                @else
                    <p class="rounded-xl border border-slate-200 px-3 py-2 text-sm text-slate-500">Select "Edit" on a kid to manage task assignments.</p>
                @endif
            </div>
        </form>
    </div>

    <div class="kid-card !m-0">
        <h2 class="text-kid-xl font-bold text-slate-800">Current Kids</h2>

        <div class="mt-4 grid gap-4 grid-cols-1 2xl:grid-cols-2">
            @forelse($kids as $kid)
                <div class="rounded-2xl border border-slate-200 p-4">
                    <div class="rounded-2xl p-4 text-center text-white {{ $kid->color }}">
                        @if($kid->avatar_display_mode === 'image' && $kid->avatar_image_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::url($kid->avatar_image_path) }}" alt="{{ $kid->name }} avatar" class="mx-auto h-16 w-16 rounded-full object-cover bg-white p-1" />
                        @else
                            <div class="text-4xl">{{ $kid->avatar }}</div>
                        @endif
                        <p class="mt-2 text-lg font-bold">{{ $kid->name }}</p>
                    </div>
                    <p class="mt-3 text-sm text-slate-600">Points: {{ $kid->points }}</p>

                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Task Schedule</p>
                        @if(!empty($kidSchedules[$kid->id] ?? []))
                            <div class="mt-2 space-y-1">
                                @foreach(($kidSchedules[$kid->id] ?? []) as $schedule)
                                    <p class="text-sm text-slate-700">{{ $schedule['task'] }} — {{ $schedule['days'] }}</p>
                                @endforeach
                            </div>
                        @else
                            <p class="mt-1 text-sm text-slate-500">No tasks assigned.</p>
                        @endif
                    </div>

                    <div class="mt-3 rounded-xl border border-slate-200 bg-slate-50 p-2">
                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Share Link</p>
                        <a href="{{ route('kid.shared-login', ['publicId' => $kid->public_id]) }}" class="mt-1 block truncate text-sm font-semibold text-blue-600">
                            {{ route('kid.shared-login', ['publicId' => $kid->public_id]) }}
                        </a>
                        <button
                            type="button"
                            class="mt-2 rounded-lg bg-slate-800 px-2 py-1 text-xs font-bold text-white"
                            onclick="navigator.clipboard.writeText('{{ route('kid.shared-login', ['publicId' => $kid->public_id]) }}').then(() => window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Link copied.', type: 'success' } }))).catch(() => window.dispatchEvent(new CustomEvent('toast', { detail: { message: 'Unable to copy link.', type: 'error' } })))"
                        >
                            Copy Link
                        </button>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2">
                        <button type="button" wire:click.prevent="loginAsKid({{ $kid->id }})" class="rounded-xl bg-emerald-500 px-3 py-2 text-sm font-bold text-white w-full max-w-[48%]">Login as Kid</button>
                        <button type="button" wire:click.prevent="openRewardsEditor({{ $kid->id }})" class="rounded-xl bg-violet-500 px-3 py-2 text-sm font-bold text-white w-full max-w-[48%]">Edit Points/Stars</button>
                        <button type="button" wire:click.prevent="editKid({{ $kid->id }})" class="rounded-xl bg-blue-500 px-3 py-2 text-sm font-bold text-white w-full max-w-[48%]">Edit</button>
                        <button type="button" wire:click.prevent="deleteKid({{ $kid->id }})" wire:confirm="Delete {{ $kid->name }}?" class="rounded-xl bg-red-500 px-3 py-2 text-sm font-bold text-white w-full max-w-[48%]">Delete</button>

                    </div>
                </div>
            @empty
                <p class="text-slate-600">No kids yet. Add one above.</p>
            @endforelse
        </div>
    </div>

    @if($editingRewardsKidId)
        <div class="fixed inset-0 z-50 grid place-items-center bg-slate-900/50 p-4" wire:click.self="closeRewardsEditor">
            <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h3 class="text-kid-xl font-bold text-slate-800">Edit Points & Stars</h3>
                <p class="mt-1 text-sm text-slate-500">{{ $editingRewardsKidName }}</p>
                <p class="mt-1 text-xs text-slate-500">You can update points, stars, and current streak days independently.</p>

                <div class="mt-4 grid gap-4">
                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Points</label>
                        <input wire:model.live="formRewardPoints" type="number" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
                        @error('formRewardPoints') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Stars</label>
                        <input wire:model.live="formRewardStars" type="number" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
                        @error('formRewardStars') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="mb-1 block text-sm font-semibold text-slate-700">Streak Days</label>
                        <input wire:model.live="formRewardStreakDays" type="number" min="0" class="w-full rounded-xl border border-slate-300 px-3 py-2" />
                        @error('formRewardStreakDays') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-5 flex gap-3">
                    <button type="button" wire:click="saveRewardsEditor" class="kid-btn kid-btn-primary w-full">Save</button>
                    <button type="button" wire:click="closeRewardsEditor" class="kid-btn kid-btn-warn w-full">Cancel</button>
                </div>
            </div>
        </div>
    @endif
</div>
