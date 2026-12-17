<x-dynamic-component
    :component="$getEntryWrapperView()"
    :entry="$entry"
>
    <livewire:laporan-comments :laporan-id="$record->getKey()" :key="'laporan-comments-'.$record->getKey()" />
</x-dynamic-component>
