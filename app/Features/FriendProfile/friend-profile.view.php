<?php
use App\Features\CreateNote\CreateNoteController;
use App\Features\FriendList\FriendListController;

use function Tempest\Router\uri;

/**
 * @var \App\Features\FriendProfile\FriendProfile $profile
 */
?>

<x-base :title="$profile->friend->name">
    <main class="mx-auto w-full max-w-md min-h-dvh">
        {{-- Hero header on an accent wash --}}
        <section class="px-4 pt-6 pb-8 bg-gradient-to-b {{ $profile->accent->soft }} to-transparent">
            <div class="flex items-center gap-3">
                <a href="{{ uri(FriendListController::class) }}" class="btn btn-circle btn-ghost btn-sm" aria-label="Back to friends">‹</a>
                <div class="avatar avatar-placeholder">
                    <div class="w-14 rounded-full text-white {{ $profile->accent->solid }} text-lg font-bold shadow-lg">{{ $profile->initials() }}</div>
                </div>
                <div class="flex-1 min-w-0">
                    <h1 class="text-xl font-bold truncate">{{ $profile->friend->name }}</h1>
                    <div class="flex flex-wrap gap-1.5 mt-1" :if="$profile->friend->groups !== []">
                        <span :foreach="$profile->friend->groups as $group" class="badge badge-sm {{ $profile->accent->solid }} text-white border-0">{{ $group->name }}</span>
                    </div>
                </div>
            </div>
        </section>

        <section class="px-4 -mt-3 space-y-4">
            {{-- Lifetime summary --}}
            <div :if="$profile->friend->summary !== null" class="card bg-gradient-to-br {{ $profile->accent->soft }} to-base-200 border {{ $profile->accent->border }} shadow-sm overflow-hidden">
                <div class="card-body p-4">
                    <div class="flex items-center gap-2">
                        <h2 class="text-xs font-bold uppercase tracking-wider text-base-content/50">Lifetime summary</h2>
                        <span :if="$profile->friend->summary_generated_at !== null" class="badge badge-primary badge-xs ml-auto">AI-generated</span>
                    </div>
                    <p class="text-sm leading-relaxed mt-2">{{ $profile->friend->summary }}</p>
                </div>
            </div>

            {{-- Structured facts --}}
            <div class="card bg-base-200 border border-base-300">
                <div class="card-body p-4">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-base-content/50">Facts</h2>
                    <dl class="divide-y divide-base-300 mt-1">
                        <div :foreach="$profile->friend->facts as $fact" class="flex items-baseline justify-between gap-4 py-1.5">
                            <dt class="flex items-center gap-2 text-xs text-base-content/60 shrink-0">
                                <span class="w-2 h-2 rounded-full {{ $profile->accent->dot }}"></span>{{ $fact->key }}
                            </dt>
                            <dd class="text-sm font-medium text-right">{{ $fact->value }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            {{-- Notes, newest first --}}
            <div class="pb-10">
                <h2 class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider px-1 {{ $profile->accent->text }}">
                    <span class="w-1 h-3.5 rounded {{ $profile->accent->dot }}"></span>Notes
                </h2>

                {{-- Auto-save composer (issue #10) --}}
                <form class="card bg-base-200 border border-base-300 mt-2">
                    <div class="card-body p-3">
                        <div id="composer-status" class="flex items-center gap-2 h-5 text-xs text-base-content/50">
                            <span class="htmx-indicator text-primary font-medium">Saving…</span>
                            <span id="composer-status-chip"></span>
                        </div>
                        <textarea id="note-body" name="body" rows="2" placeholder="Add a note… (auto-saves after a pause)"
                                  class="textarea textarea-bordered w-full text-sm resize-none mt-1"
                                  hx-post="{{ uri(CreateNoteController::class, id: $profile->friend->id->value) }}"
                                  hx-trigger="input changed delay:1500ms"
                                  hx-target="#composer-status-chip"
                                  hx-swap="innerHTML"
                                  hx-indicator="#composer-status"></textarea>
                        <input type="hidden" id="note-id-field" name="note_id" value=""/>
                        <input type="hidden" id="updated-at-field" name="updated_at" value=""/>
                    </div>
                </form>

                <div id="notes-list" class="mt-2 space-y-2" :if="$profile->notes !== []">
                    <x-note-card :foreach="$profile->notes as $note" :item="$note" :oob="null"/>
                </div>
                <p id="notes-empty" :else class="px-1 mt-2 text-sm text-base-content/50">No notes yet.</p>
            </div>
        </section>
    </main>
</x-base>
