@props(['name', 'title', 'width'])
{{-- Panel movible del editor. Se abre con $dispatch('page-panel', name). El evento "expand" lo lanza Filament si un campo de adentro tiene un error. --}}
<section
    x-data="floatingPanel({ name: @js($name), width: @js($width) })"
    x-show="isOpen"
    x-cloak
    x-on:page-panel.window="if ($event.detail === name) toggle()"
    x-on:expand="open()"
    x-on:pointerdown="raise()"
    x-on:keydown.escape="if (! $event.defaultPrevented) close()"
    x-on:resize.window="place()"
    x-bind:style="panelStyle"
    wire:ignore.self
    class="pe-panel"
    role="dialog"
    aria-label="{{ $title }}"
>
    <header class="pe-panel-header" x-on:pointerdown="grab($event)">
        <button
            type="button"
            class="pe-panel-title"
            x-ref="handle"
            aria-label="{{ $title }}. Use the arrow keys to move this panel."
            x-on:keydown.up.prevent="nudge(0, -24)"
            x-on:keydown.down.prevent="nudge(0, 24)"
            x-on:keydown.left.prevent="nudge(-24, 0)"
            x-on:keydown.right.prevent="nudge(24, 0)"
        >{{ $title }}</button>
        <button type="button" class="pe-panel-close" aria-label="Close {{ $title }}" x-on:click="close()" x-on:pointerdown.stop>×</button>
    </header>
    <div class="pe-panel-content">{{ $slot }}</div>
</section>
