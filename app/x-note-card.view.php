<?php
/**
 * A single note card, as shown in a friend's notes list.
 *
 * Pass `:oob="'afterbegin:#notes-list'"` (fresh note) or `:oob="'outerHTML'"`
 * (in-place update) to render the card with a matching `hx-swap-oob`
 * attribute for htmx responses; omit or pass `null` in static renders.
 * The conditional attribute is expressed as `:hx-swap-oob="$oob"` because
 * raw PHP inside a component's root tag is not preserved by the compiler.
 *
 * @var \App\Features\FriendProfile\ProfileNote $item
 * @var string|null $oob
 */
?>

<div id="note-{{ $item->note->id->value }}" class="card bg-base-200 border border-base-300 shadow-sm" :hx-swap-oob="$oob">
    <div class="card-body p-3">
        <p class="text-sm whitespace-pre-wrap">{{ $item->note->body }}</p>
        <p class="text-[0.65rem] text-base-content/40 mt-1">{{ $item->time }}</p>
    </div>
</div>
