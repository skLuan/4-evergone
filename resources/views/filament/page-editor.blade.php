@php
    $page = $getLivewire();
    $actions = $page->getCachedHeaderActions();
    $sections = $getSectionsField();
@endphp
<div class="pe" x-data="pageEditor">
    <div class="pe-bar" x-ref="bar">
        <div class="pe-identity">
            {{ $getChildSchema('identity') }}
            <p class="pe-status">{{ $page->getSubheading() }}</p>
        </div>
        <x-filament::actions :actions="$actions" class="pe-actions" />
    </div>

    <div class="pe-body" x-ref="body">
        {{ $getChildSchema('body') }}
    </div>

    <x-filament.floating-panel name="layers" title="Layers" :width="280">
        <div
            x-data="pageLayers({ path: @js($sections->getStatePath()), schemaComponent: @js($sections->getKey()), types: @js($getSectionTypes()) })"
            wire:ignore
        >
            <ul class="pe-layers" x-ref="list" x-sortable data-sortable-animation-duration="150" x-on:end.stop="drop()">
                <template x-for="layer in layers" :key="layer.key">
                    <li x-bind:x-sortable-item="layer.key" class="pe-layer" x-bind:class="{ 'pe-layer-active': layer.key === active }">
                        <span class="pe-layer-handle" x-sortable-handle aria-hidden="true">⠿</span>
                        <button
                            type="button"
                            class="pe-layer-button"
                            x-on:click="select(layer.key)"
                            x-on:keydown.alt.up.prevent="move(layer.key, -1)"
                            x-on:keydown.alt.down.prevent="move(layer.key, 1)"
                            x-bind:aria-current="layer.key === active"
                        >
                            <span class="pe-layer-icon" x-html="layer.icon" aria-hidden="true"></span>
                            <span class="pe-layer-text">
                                <span x-text="layer.name"></span>
                                <small x-text="layer.type" x-show="layer.type !== layer.name"></small>
                            </span>
                        </button>
                    </li>
                </template>
            </ul>
            <p class="pe-empty" x-show="! layers.length">This page has no sections yet.</p>
            <p class="pe-hint" x-show="layers.length > 1">Click to go to a section. Drag it, or press Alt + ↑ ↓, to move it.</p>
        </div>
    </x-filament.floating-panel>

    <x-filament.floating-panel name="seo" title="SEO" :width="420">
        {{ $getChildSchema('seo') }}
    </x-filament.floating-panel>
</div>
