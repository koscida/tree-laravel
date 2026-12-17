@php
    // Validate table data
    $tableError = null;
    if(!isset($tableColumns) || $tableColumns == []) {
        $tableError = "Missing table headers";
    }
    if(!isset($tableData) || $tableData == []) {
        $tableError = "Missing table data";
    }

    // Create unique id
    $tableId = "table_".uniqid();
@endphp

@if($tableError != null)
    <div>{{ $tableError }}</div>
@else
    <table id="{{  $tableId }}"></table>
    <style>
        .tabulator-row .tabulator-cell {
            overflow: visible;
        }
    </style>
@endif

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        // Check if table error
        var tableError = '{!! $tableError !!}';
        if(tableError) {
            console.log(tableError);
            return;
        }

        // Get all php vars
        var tableId = '{!! $tableId !!}';
        var tableColumns = {!! json_encode($tableColumns) !!};
        var tableData = {!! json_encode($tableData) !!};

        var groupBy = '{!! isset($groupBy) ? $groupBy : '' !!}';
        var dataTree = '{!! isset($dataTree) ? $dataTree : 0 !!}' == 1 || '{!! isset($dataTree) ? $dataTree : "false" !!}' == 'true';

        // Build the table options
        var tableOptions = {
            height: 400, // set height of table (in CSS or here), this enables the Virtual DOM and improves render speed dramatically (can be any valid css height value)
            data: tableData, //assign data to table
            layout: "fitColumns", //fit columns to width of table (optional)
            columns: tableColumns,
            dataTree: dataTree,
        }

        // Check for groupBy
        if(groupBy != '') {
            tableOptions.groupBy = groupBy;
        }

        var table = new Tabulator("#" + tableId, tableOptions);
    });
</script>
@endpush
