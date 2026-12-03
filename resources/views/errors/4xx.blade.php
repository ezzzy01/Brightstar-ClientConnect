@extends('errors.layout')

{{-- Any other 4xx, e.g. 405 when /logout is typed into the address bar (it only accepts POST). --}}
@section('code', $exception->getStatusCode())
@section('heading', "That request didn't work")

@section('message')
    <p>The address or the form asked for something ClientConnect can't do. Check the link, or go back and try again.</p>
@endsection
