@extends('layouts.tenant')

@section('title', $title)

@section('content')
    <h1 class="text-2xl font-bold">{{ $title }}</h1>
    <p class="rounded-2xl border border-ui-border bg-white p-5 text-sm text-ui-muted">{{ $description }}</p>
@endsection
