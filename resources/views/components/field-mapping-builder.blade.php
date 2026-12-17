<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    <div x-data="{ state: $wire.$entangle('{{ $getStatePath() }}') }">
        @foreach ($getChildComponents() as $childComponent)
            {{ $childComponent }}
        @endforeach
    </div>
</x-dynamic-component>
