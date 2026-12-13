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
        <i class="voyager-pie-chart"></i> {{ $config['title'] }}
    </h1>
    @include('voyager::multilingual.language-selector')
@stop

@section('content')
<div class="page-content browse container-fluid">
    @include('voyager::alerts')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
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

                    <div class="chart-wrapper" id="chart-byCategory" style="min-height: 80vh"></div>
                    <hr style="border-top: 4px solid #eee">
                    <div class="chart-wrapper" id="chart-byIncome" style="margin-top: 60px; min-height: 80vh"></div>
                </div>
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