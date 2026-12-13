@php
    $isModelTranslatable = false;
@endphp

@extends('voyager::master')

@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
    </style>
@stop

@section('page_title', $config['title'])

@section('page_header')
    <h1 class="page-title visible hidden-xs">
        <i class="voyager-wallet"></i> {{ $config['title'] }}
    </h1>
    @include('voyager::multilingual.language-selector')
@stop

@section('content')
<div class="page-content browse container-fluid">
    @include('voyager::alerts')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered visible hidden-xs">
                <div class="panel-body">

                    <div class="row">
                        @if($config['list_header'] ?? false)
                            @include($config['list_header'])
                        @endif
                    </div>

                    <div class="row">
                        <form method="get" class="form-search col-md-6 col-lg-4 col-12">
                            @if($config['filter'] ?? false)
                                @include($config['filter'])
                            @endif
                            @if (Request::has('sort_order') && Request::has('order_by'))
                                <input type="hidden" name="sort_order" value="{{ Request::get('sort_order') }}">
                                <input type="hidden" name="order_by" value="{{ Request::get('order_by') }}">
                            @endif
                        </form>
                    </div>

                    <div class="table-responsive">
                        <table id="dataTable" class="table table-hover">
                            <thead>
                                <tr>
                                    @if($showCheckboxColumn ?? false)
                                        <th class="dt-not-orderable">
                                            <input type="checkbox" class="select_all">
                                        </th>
                                    @endif
                                    @if($config['rowNumber'] ?? false)
                                        <th class="dt-not-orderable">
                                            #
                                        </th>
                                    @endif
                                    @foreach($config['headers'] ?? [] as $field)
                                    <th>
                                        @if ($isServerSide && in_array($row->field, $sortableColumns))
                                            <a href="{{ $row->sortByUrl($orderBy, $sortOrder) }}">
                                        @endif
                                        {{ __('shm.field.' . $field) }}
                                        @if ($isServerSide)
                                            @if ($row->isCurrentSortField($orderBy))
                                                @if ($sortOrder == 'asc')
                                                    <i class="voyager-angle-up pull-right"></i>
                                                @else
                                                    <i class="voyager-angle-down pull-right"></i>
                                                @endif
                                            @endif
                                            </a>
                                        @endif
                                    </th>
                                    @endforeach
                                    @if($config['actions'] ?? false)
                                        <th class="actions text-right dt-not-orderable" style="width: 1%;">{{ __('voyager::generic.actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($list ?? [] as $rowNumber => $data)
                                <tr class="data-row">
                                    @if($showCheckboxColumn ?? false)
                                        <td>
                                            <input type="checkbox" name="row_id" id="checkbox_{{ $data->getKey() }}" value="{{ $data->getKey() }}">
                                        </td>
                                    @endif
                                    @if($config['rowNumber'] ?? false)
                                        <th class="dt-not-orderable">
                                            {{ $rowNumber + 1 }}
                                        </th>
                                    @endif
                                    @foreach($config['headers'] ?? [] as $field)
                                        <td>
                                            @if(isset($data->$field))
                                                {{ $data->$field }}
                                            @endif
                                        </td>
                                    @endforeach
                                    @if($config['actions'] ?? false)
                                        <td class="no-sort no-click bread-actions" nowrap>
                                            @foreach($config['actions'] ?? [] as $action)
                                                @if (1 or !method_exists($action, 'massAction'))
                                                    @include('admin.generic.actions', ['action' => $action])
                                                @endif
                                            @endforeach
                                        </td>
                                    @endif
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="{{ count($config['headers'] ?? []) +
                                                    ($showCheckboxColumn ?? false ? 1:0) + 
                                                    ($config['rowNumber'] ?? false ? 1:0) + 
                                                    ($config['actions'] ?? false ? 1:0) }}">
                                        <div class="alert alert-info">
                                            {{ __('voyager::generic.no_results') }}
                                        </div>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="hidden visible-xs row">
                @if($config['list_header'] ?? false)
                <div class="row text-center alert alert-success m-0">
                    @include($config['list_header'])
                </div>
                @endif
            @forelse($list ?? [] as $rowNumber => $data)
                @if($config['custom-mobile-view'] ?? false)
                    @include($config['custom-mobile-view'], ['rowNumber' => $rowNumber, 'data' => $data, 'config' => $config])

                    <div class="modal fade" id="expandModal" tabindex="-1" role="dialog" aria-labelledby="expandModalLabel" aria-hidden="true">
                        <div class="modal-dialog" role="document">
                            <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="expandModalLabel" style="display: inline-block; font-size: 1.3rem">Modal title</h5>
                                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="line-height: 0; font-size: 2.3rem; padding: 16px 4px;">
                                <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                            <div class="modal-body p-0" style="border-top: 1px solid #abc;">
                                
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('shm.action.close') }}</button>
                                <!--button type="button" class="btn btn-primary">{{ __('shm.button.pay') }}</button-->
                            </div>
                            </div>
                        </div>
                    </div>

                @else

                <div class="panel panel-default mb-1">
                    <div class="panel-heading"></div>
                    <ul class="list-group">
                        @foreach($config['headers'] ?? [] as $field)
                        <li class="list-group-item">
                            <h4 class="list-group-item-heading text-info">{{ __('shm.field.' . $field) }}</h4>
                            <p class="list-group-item-text">
                                @if(isset($data->$field))
                                    {{ $data->$field }}
                                @endif
                            </p>
                        </li>
                        @endforeach
                    </ul>
                </div>
                @endif
            @empty
                <div class="alert alert-info">
                    {{ __('voyager::generic.no_results') }}
                </div>
            @endforelse
            </div>

        </div>
    </div>
</div>
@stop

@section('javascript')
    @if($config['script'] ?? false)
        @include($config['script'])
    @endif
@stop