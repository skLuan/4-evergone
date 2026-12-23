@php
    $path = $getContainer()->getStatePath();
@endphp
<div
    x-data="sectionWorkspace({ url: @js(route('sections.preview', absolute: false)), type: @js($getBlockType()), path: @js($path) })"
    x-on:section-preview-toggle="setMode(isPreviewing ? 'edit' : 'split')"
    x-on:section-mode-all.window="setMode($event.detail, false)"
    data-section-workspace
>
    <div class="sw-bar" wire:ignore>
        <div class="sw-group" role="group" aria-label="View">
            @foreach (['edit' => 'Edit', 'split' => 'Split', 'preview' => 'Preview'] as $mode => $name)
                <button type="button" class="sw-button" x-on:click="setMode('{{ $mode }}')" x-bind:aria-pressed="mode === '{{ $mode }}'">{{ $name }}</button>
            @endforeach
        </div>
        <div class="sw-group" role="group" aria-label="Preview size" x-show="isPreviewing" x-cloak>
            @foreach (['mobile' => 'Mobile', 'tablet' => 'Tablet', 'desktop' => 'Desktop'] as $device => $name)
                <button type="button" class="sw-button" x-on:click="setDevice('{{ $device }}')" x-bind:aria-pressed="device === '{{ $device }}'">{{ $name }}</button>
            @endforeach
        </div>
        <div class="sw-group" x-show="isPreviewing" x-cloak>
            <button type="button" class="sw-button" x-on:click="show()">Replay</button>
        </div>
        <span class="sw-status" role="status" x-show="isLoading" x-cloak>Updating…</span>
    </div>

    <div class="sw-panes" x-bind:data-mode="mode">
        <div x-show="mode !== 'preview'">
            {{ $getChildSchema() }}
        </div>

        <div class="sw-preview" x-show="isPreviewing" x-cloak wire:ignore>
            <div class="sw-stage" x-ref="stage" x-bind:style="stageStyle">
                <div class="sw-frame-box" x-bind:style="frameBoxStyle">
                    {{-- Sin allow-same-origin a propósito: el JS del borrador no debe ver la sesión del panel (ADR-0015). --}}
                    <iframe class="sw-frame" title="Section preview" sandbox="allow-scripts" x-ref="frame" x-bind:style="frameStyle"></iframe>
                </div>
            </div>
            <ul class="sw-notes">
                <template x-if="error"><li class="sw-note-error" x-text="error"></li></template>
                <template x-for="message in scriptErrors" :key="message"><li class="sw-note-error" x-text="'Script error: ' + message"></li></template>
                <template x-for="message in warnings" :key="message"><li x-text="message"></li></template>
            </ul>
        </div>
    </div>
</div>
