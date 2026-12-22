<x-dynamic-component :component="$getFieldWrapperView()" :field="$field" label-tag="div">
    <div
        wire:ignore
        wire:key="{{ $getLivewireKey() }}.section-code"
        x-data="sectionCodeEditor({ state: $wire.$entangle(@js($getStatePath())), label: @js($getLabel()) })"
        class="sce"
    >
        <div class="sce-parts" role="group" aria-label="Go to">
            @foreach (['css' => 'CSS', 'html' => 'HTML', 'js' => 'JS'] as $part => $name)
                <button type="button" class="sw-button" x-on:click="focus('{{ $part }}')" x-bind:aria-pressed="part === '{{ $part }}'">{{ $name }}</button>
            @endforeach
        </div>
        <div x-ref="editor"></div>
    </div>
</x-dynamic-component>
