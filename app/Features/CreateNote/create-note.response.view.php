<?php
/**
 * htmx fragment returned by the auto-save composer.
 *
 * The Saved chip replaces the composer's status; the hidden fields hand the
 * created note's id + updated_at token back to the composer so the next write
 * updates it in place; the note card lands in the notes list (prepended on a
 * fresh note, swapped in place on an update); the empty-state placeholder is
 * removed once the first note exists.
 *
 * @var \App\Features\FriendProfile\ProfileNote|null $item
 * @var bool $isNew
 * @var int|null $noteId
 * @var int|null $updatedAt
 */
?>

<span :if="$item !== null" class="inline-flex items-center gap-1 text-emerald-600 text-xs font-medium">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/>
    </svg>
    Saved
</span>

<input type="hidden" id="note-id-field" name="note_id" value="{{ $noteId ?? '' }}" hx-swap-oob="outerHTML"/>

<input type="hidden" id="updated-at-field" name="updated_at" value="{{ $updatedAt ?? '' }}" hx-swap-oob="outerHTML"/>

<x-note-card :if="$item !== null" :item="$item" :oob="($isNew ? 'afterbegin:#notes-list' : 'outerHTML')"/>

<span :if="$item !== null" hx-swap-oob="delete:#notes-empty"></span>
