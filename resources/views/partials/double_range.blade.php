@php
    // Create unique id
    $rangeId = uniqid();
    $minInputId = "range_min_".$rangeId;
    $maxInputId = "range_max_".$rangeId;
    $minValueId = $minInputId.'_value';
    $maxValueId = $maxInputId.'_value';
@endphp

<div class="d-flex flex-row justify-content-between align-items-center mb-1">
    <div class="form-label mb-1">{{ $label }}</div>
    <div class="hstack gap-2 font-monospace text-secondary">
        <span>[</span>
        <label for="{{ $minInputId }}" class="form-label small mb-0">
            {{ $range[0] }}
        </label>
        <span>&rarr;</span>
        <label for="{{ $maxInputId }}" class="form-label small mb-0">
            {{ $range[1] }}
        </label>
        <span>]</span>
    </div>
</div>


<div class="hstack gap-1 mb-1">
    <input type="range" class="form-range" id="{{ $minInputId }}" name="{{ $minName }}" min="{{ $range[0] }}" max="{{ $range[1] }}" step="{{ $step }}" value="{{ $minValue }}">
    <input type="text" id="{{ $minValueId }}" class="form-control form-control-sm p-1 text-center" style="width: 50px;" value="{{ $minValue }}" disabled />
</div>
<div class="hstack gap-1 mb-1">
    <input type="range" class="form-range" id="{{ $maxInputId }}" name="{{ $maxName }}" min="{{ $range[0] }}" max="{{ $range[1] }}" step="{{ $step }}" value="{{ $maxValue }}">
    <input type="text" id="{{ $maxValueId }}" class="form-control form-control-sm p-1 text-center" style="width: 50px;" value="{{ $maxValue }}" disabled />
</div>


@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const minInput = document.getElementById('{{ $minInputId }}');
        const maxInput = document.getElementById('{{ $maxInputId }}');
        const minValue = document.getElementById('{{ $minValueId }}');
        const maxValue = document.getElementById('{{ $maxValueId }}');

        let rangeActive = false;

        // Keep min and max from crossing each other.
        function clampRange(changedInput) {
            if (Number(minInput.value) > Number(maxInput.value)) {
                if (changedInput === minInput) {
                    maxInput.value = minInput.value;
                } else {
                    minInput.value = maxInput.value;
                }
            }
        }

        // Keep inputs and labels in-sync
        function syncRangeLabels() {
            console.log("minInput: ", minInput.value, " maxValue: ", maxInput.value);
            minValue.value = minInput.value;
            maxValue.value = maxInput.value;
        }

        if(minInput) {
            minInput.addEventListener('input', () => {
                rangeActive = true;
                clampRange(minInput);
                syncRangeLabels();
            });
        }

        if(maxInput) {
            maxInput.addEventListener('input', () => {
                rangeActive = true;
                clampRange(maxInput);
                syncRangeLabels();
            });
        }
    });
</script>
@endpush
