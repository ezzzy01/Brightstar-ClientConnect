@extends('errors.layout')

{{-- Never the exception's message: it can contain SQL, file paths or data. The details go to the log. --}}
@section('code', '500')
@section('heading', 'Something went wrong on our side')

@section('message')
    <p>The error has been logged for the admins. Try again in a minute; if it keeps happening, tell an admin what you were doing.</p>
@endsection
