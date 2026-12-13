@if($data)

    <a href="{{ empty($action['route']) ? '#' : route($action['route']) }}" title="{{ $action['title'] ?? '' }}"
        {!! isset($action['js']) ? "onclick='{$action['js']}(" . json_encode($data) . ", this); return false;'" : '' !!}
        {!! $action['attr'] ?? '' !!}>
        <i class="{{ $action['icon'] ?? 'voyager-file-text' }}"></i> <span class="hidden-xs hidden-sm">{{ $action['title'] ?? '' }}</span>
    </a>

@elseif (method_exists($action, 'massAction'))

    <form method="post" action="{{ route('voyager.'.$dataType->slug.'.action') }}" style="display:inline">
        {{ csrf_field() }}
        <button type="submit" {!! $action->convertAttributesToHtml() !!}><i class="{{ $action->getIcon() }}"></i>  {{ $action->getTitle() }}</button>
        <input type="hidden" name="action" value="{{ get_class($action) }}">
        <input type="hidden" name="ids" value="" class="selected_ids">
    </form>

@endif