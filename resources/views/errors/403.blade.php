@extends('errors.layout')

{{-- A policy, gate or can: middleware said no. Signed in: say which role they have and who can help. --}}
@section('code', '403')
@section('heading', "You don't have access to this")

@section('message')
    @php($reason = $exception->getMessage())
    <p>{{ $reason !== '' && $reason !== 'This action is unauthorized.' ? $reason : "Your role doesn't include this page or action." }}</p>
    @if ($role = auth()->user()?->role)
        <p>You're signed in as <strong class="font-semibold text-ink">{{ $role->label() }}</strong>. If you need this for your work, ask an admin to change your role.</p>
    @endif
@endsection
