@extends('errors.layout')

{{-- php artisan down (maintenance mode) shows this. --}}
@section('code', '503')
@section('heading', 'Back in a few minutes')

@section('message')
    <p>ClientConnect is being updated. Your data is safe; try again shortly.</p>
@endsection
