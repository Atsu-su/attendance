@extends('layouts.base')
@section('title', 'システムエラー')
@section('header')
  @include('components.header')
@endsection
@section('content')
  <div id="system-error" class="cmn-page">
    <div class="l-container-60 container">
      <p class="message">現在、勤怠管理システムを利用することはできません</p>
    </div>
  </div>
@endsection