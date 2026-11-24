@extends('layouts.app')

@section('title', 'Novi uvoz rasporeda')

@section('content')
    @if ($tip === null)
        <h2>Novi uvoz rasporeda</h2>
        <p>Izaberite vrstu rasporeda koji uvozite.</p>

        <div class="row g-3" style="max-width: 800px;">
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">Raspored nastave</h5>
                        <p class="card-text text-muted">Semestralni raspored časova</p>
                        <a href="{{ route('rasporedi.create', ['tip' => 'nastava']) }}" class="btn btn-primary mt-auto">Izaberi</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-body d-flex flex-column">
                        <h5 class="card-title">Raspored testiranja</h5>
                        <p class="card-text text-muted">Kolokvijumi i ispiti</p>
                        <a href="{{ route('rasporedi.create', ['tip' => 'testiranje']) }}" class="btn btn-primary mt-auto">Izaberi</a>
                    </div>
                </div>
            </div>
        </div>

        <a href="{{ route('rasporedi.index') }}" class="btn btn-secondary mt-3">Odustani</a>
    @else
        <h2>Novi uvoz – {{ $tip === 'nastava' ? 'raspored nastave' : 'raspored testiranja' }}</h2>

        <div class="card" style="max-width: 640px;">
            <div class="card-body">
                @if (session('greske_uvoza'))
                    <div class="alert alert-danger">
                        <strong>Raspored nije uvezen.</strong> U fajlovima je pronađeno grešaka: {{ count(session('greske_uvoza')) }}.
                        Ispravite ih i ponovo izaberite fajlove.
                        <ul class="mb-0 mt-2" style="max-height: 300px; overflow-y: auto;">
                            @foreach (session('greske_uvoza') as $greska)
                                <li>{{ $greska }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            @foreach ($errors->all() as $greska)
                                <li>{{ $greska }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('rasporedi.store') }}" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="tip" value="{{ $tip }}">

                    <div class="mb-3">
                        <label class="form-label" for="naziv">Naziv</label>
                        <input type="text" id="naziv" name="naziv" class="form-control"
                               value="{{ old('naziv') }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="fajl_raspored">Raspored (CSV)</label>
                        <input type="file" id="fajl_raspored" name="fajl_raspored" class="form-control" accept=".csv" required>
                    </div>

                    @if ($tip === 'nastava')
                        <div class="mb-3">
                            <label class="form-label" for="fajl_dani">Datumi po danima (CSV)</label>
                            <input type="file" id="fajl_dani" name="fajl_dani" class="form-control" accept=".csv" required>
                        </div>
                    @endif

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">Sačuvaj</button>
                        <a href="{{ route('rasporedi.create') }}" class="btn btn-secondary">Nazad</a>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endsection
