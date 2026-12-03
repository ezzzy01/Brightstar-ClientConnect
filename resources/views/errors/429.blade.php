@extends('errors.layout')

@section('code', '429')
@section('heading', 'Too many requests')

@section('message')
    <p>That happened too often in a short time, so ClientConnect is holding off for a moment. Wait a minute, then try again.</p>
@endsection
