@extends('layouts.app')

@section('title', 'Novi korisnik')

@section('content')
    <h2>Novi korisnik</h2>

    <div class="card" style="max-width: 640px;">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.user.store') }}">
                @csrf
                @include('admin.user._forma')
            </form>
        </div>
    </div>
@endsection
