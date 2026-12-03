@extends('errors.layout')

@section('code', $exception->getStatusCode())
@section('heading', 'Something went wrong on our side')

@section('message')
    <p>The error has been logged for the admins. Try again in a minute; if it keeps happening, tell an admin what you were doing.</p>
@endsection
