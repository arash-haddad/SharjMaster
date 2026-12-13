@if (is_array($data))
    @php $data = (object) $data; @endphp
@endif
<div class="panel panel-default mb-1">
    <div class="panel-heading"></div>
    <ul class="list-group">
        <li class="list-group-item">
            <div class="row">
                <div class="col-xs-7 m-0 p-0">
                    <i class="icon voyager-categories">
                        <span class="small">{{ $data->debt_category_name ?? '' }}</span>
                    </i>                    
                </div>
                <div class="col-xs-5 m-0 p-0">
                    <i class="icon voyager-calendar">
                        <span class="small">{{ $data->cycle_name ?? '' }}</span>
                    </i>
                </div>
            </div>
        </li>
        <li class="list-group-item">
            <div class="row">
                <i class="col-xs-7 p-0 m-0 icon voyager-angle-right">
                    <span class="inline-white">{{ __('shm.field.price') }}:</span>
                </i>
                <i class="col-xs-5 p-0 m-0 icon {{ (float)$data->debtor ? 'voyager-sort-desc text-danger' : 'voyager-sort-asc text-success' }}">
                    <span class="text-big">{{ (float)$data->debtor ? _N($data->debtor) : _N($data->creditor) }}</span>
                </i>
            </div>
            <div class="row">
                <i class="col-xs-7 p-0 m-0 icon voyager-angle-right">
                    <span class="inline-white">{{ __('shm.field.balance') }}:</span>
                </i>
                <i class="col-xs-5 p-0 m-0 icon voyager-angle-right {{ (float)$data->balance < 0 ? 'text-danger' : 'text-success' }}">
                    <span class="">{{ _N($data->balance) }}</span>
                </i>
            </div>
        </li>
        <li class="list-group-item">
            <div class="row">
                <i class="col-xs-12 p-0 m-0 icon voyager-dot">
                    {{ __('shm.label.description') }}: {{ implode(' / ', array_filter([$data->floor_name, $data->block_name, $data->unit_name, (float)$data->creditor ? _D($data->debt_start) : null])) }}
                </i>
            </div>
        </li>
    </ul>
</div>