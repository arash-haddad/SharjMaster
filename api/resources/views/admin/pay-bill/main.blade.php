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
        <i class="voyager-credit-cards"></i> {{ $config['title'] }}
    </h1>
    @include('voyager::multilingual.language-selector')
@stop

@section('content')
<div class="page-content browse container-fluid">
    @include('voyager::alerts')
    <div class="row">
        <div class="col-md-12">
            <div class="panel panel-bordered">
                <div class="panel-body text-center" style="min-height: 70vh;">
                    <img src="{{ asset('images/lock-icon.png') }}" alt="دسترسی غیرفعال" style="width: 256px; max-width: 80vw;">
                    <h2>دسترسی غیرفعال است</h2>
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