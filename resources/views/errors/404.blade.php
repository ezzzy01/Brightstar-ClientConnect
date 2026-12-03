@extends('errors.layout')

@section('code', '404')
@section('heading', "We can't find that page")

@section('message')
    <p>The link may be mistyped, or the customer, ticket or interaction it points to has been deleted.</p>
@endsection
