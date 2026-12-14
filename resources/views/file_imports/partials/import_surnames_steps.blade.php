@php
$steps = [
    1 => "Import",
    2 => "Duplicates",
    3 => 'Similar'
];
@endphp
<div class="hstack gap-2 justify-content-end text-end">
    <div>Import Steps: </div>
    @foreach($steps as $stepKey => $stepLabel)
        <div>
            <a href="{{ route('file_imports.surnames_steps', [ 'fileUploadId' => $file->id, 'stepId' => $stepKey]) }}"
                class="{!! ($stepId ?? null) == $stepKey ? "link-dark" : "" !!}"
                >
                {{ $stepKey }} {{ $stepLabel }}
            </a>
            @if(count($steps) != $stepKey)
                <span class="ms-2 me-1">/</span>
            @endif
        </div>
    @endforeach
</div>
