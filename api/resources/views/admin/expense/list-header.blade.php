@if ($user->credit ?? false)
<div class="col-12 col-xs-12 m-0">
    {!!  __('shm.title.credit', ['amount' => '<b>' . _N($user->credit) . '</b>']) . ' ' . __('shm.currency.' . $user->building->currency) !!}
</div>
@endif