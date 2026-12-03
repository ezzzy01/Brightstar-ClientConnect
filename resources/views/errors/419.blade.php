@extends('errors.layout')

{{-- The CSRF token in the form no longer matches the session (open too long, or signed out in another tab). --}}
@section('code', '419')
@section('heading', 'This page expired')

@section('message')
    <p>The form was open for a long time, or you signed out in another tab, so its security check no longer matches. Nothing was saved.</p>
    <p>Go back, refresh the page and send it again.</p>
@endsection
