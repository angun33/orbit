<?php
use App\Features\FriendProfile\FriendProfileController;

use function Tempest\Router\uri;

/**
 * @var \App\Features\FriendList\FriendList $list
 */
?>

<x-base title="Friends">
    <main class="mx-auto w-full max-w-md min-h-dvh">
        <header class="px-4 pt-6 pb-2">
            <h1 class="text-2xl font-bold">Friends</h1>
            <p class="text-xs text-base-content/50">{{ $list->total }} {{ $list->total === 1 ? 'friend' : 'friends' }}</p>
        </header>

        <div class="px-4 py-2">
            <div :foreach="$list->sections as $section" class="mt-4">
                <h2 class="font-semibold text-xs uppercase tracking-wider text-base-content/50 px-1">{{ $section->name ?? 'Ungrouped' }}</h2>
                <div :foreach="$section->friends as $item" class="mt-2">
                    <a href="{{ uri(FriendProfileController::class, id: $item->friend->id) }}" class="block">
                        <div class="card bg-base-200 border border-base-300 shadow-sm">
                            <div class="card-body p-3 flex-row items-center gap-3">
                                <div class="avatar avatar-placeholder">
                                    <div class="w-12 rounded-full text-white {{ $item->accent['solid'] }} text-sm font-bold">{{ $item->initials() }}</div>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="font-semibold truncate">{{ $item->friend->name }}</p>
                                    <div class="flex flex-wrap gap-1 mt-0.5" :if="$item->friend->groups !== []">
                                        <span :foreach="$item->friend->groups as $group" class="badge badge-ghost badge-xs">{{ $group->name }}</span>
                                    </div>
                                    <p class="text-xs text-base-content/60 line-clamp-2" :if="$item->friend->summary !== null">{{ $item->friend->summary }}</p>
                                    <p class="text-xs text-base-content/40 italic" :else>No summary yet</p>
                                    <p class="text-[0.65rem] text-base-content/40" :if="$item->lastContact !== null">Talked {{ $item->lastContact }}</p>
                                </div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </main>
</x-base>
