<div class="panel panel-default mb-1 data-row">
    <div class="panel-heading"></div>
    <ul class="list-group" 
        @if($config['actions']['expand'] ?? false)
            data-toggle="modal" data-target="#expandModal" onclick='expandSummaryModel(@json($data), this)'
        @endif>
        <li class="list-group-item" style="background-color: #fcfefc">
            <div class="row">
                <div class="col-xs-12 m-0">
                    <div class="text-big">{{ $data->expense_category_name }}</div>
                    <div class="small">{{ implode(' / ', array_filter([$data->floor_name, $data->block_name, $data->unit_name])) }}</div>
                </div>
            </div>
        </li>
        <li class="list-group-item">
            <div class="row">
                <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                    <span class="inline-white">{{ __('shm.field.expense_fee_sum') }}:</span>
                </i>
                <i class="col-xs-6 p-0 m-0 text-danger">
                    <span class="">{{ $data->expense_fee_sum }}</span>
                </i>
            </div>
            <div class="row">
                <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                    <span class="inline-white">{{ __('shm.field.fund_fee_sum') }}:</span>
                </i>
                <i class="col-xs-6 p-0 m-0 text-success">
                    <span class="">{{ $data->fund_fee_sum }}</span>
                </i>
            </div>
            <div class="row">
                <i class="col-xs-6 p-0 m-0 icon voyager-angle-{{ __('shm.css.right') }}">
                    <span class="inline-white">{{ __('shm.field.related_to') }}:</span>
                </i>
                <i class="col-xs-6 p-0 m-0">
                    <span class="">{{ $data->related_to }}</span>
                </i>
            </div>
        </li>
    </ul>
</div>