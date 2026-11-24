@extends('layouts.app')

@section('title', 'Izmena korisnika')

@section('content')
    <h2>Izmena korisnika</h2>

    <div class="card" style="max-width: 640px;">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.user.update', $korisnik) }}">
                @csrf
                @method('PUT')
                @include('admin.user._forma')
            </form>
        </div>
    </div>
@endsection
