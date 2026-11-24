@extends('layouts.app')

@section('title', 'Korisnici')

@section('content')
    <div class="d-flex align-items-center justify-content-between">
        <h2>Korisnici</h2>
        <a href="{{ route('admin.user.create') }}" class="btn btn-primary">Novi korisnik</a>
    </div>

    @if (session('poruka'))
        <div class="alert alert-success">{{ session('poruka') }}</div>
    @endif

    @if (session('greska'))
        <div class="alert alert-danger">{{ session('greska') }}</div>
    @endif

    <form method="GET" action="{{ route('admin.user.index') }}" class="d-flex gap-2 mb-3" style="max-width: 500px;">
        <input type="text" name="pretraga" class="form-control" value="{{ $pretraga }}" placeholder="Pretraga po imenu ili mejlu">
        <button type="submit" class="btn btn-outline-primary">Traži</button>
        @if ($pretraga !== '')
            <a href="{{ route('admin.user.index') }}" class="btn btn-outline-secondary">Poništi</a>
        @endif
    </form>

    @if ($korisnici->isEmpty())
        <div class="alert alert-info">Nema korisnika.</div>
    @else
        <table class="table table-striped table-hover align-middle bg-white">
            <thead>
                <tr>
                    <th>Ime i prezime</th>
                    <th>Mejl</th>
                    <th>Uloga</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($korisnici as $korisnik)
                    <tr>
                        <td>{{ $korisnik->name }}</td>
                        <td>{{ $korisnik->email }}</td>
                        <td>{{ $korisnik->uloga }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.user.edit', $korisnik) }}" class="btn btn-outline-primary btn-sm">Izmeni</a>
                            <form method="POST" action="{{ route('admin.user.destroy', $korisnik) }}" class="d-inline"
                                  onsubmit="return confirm('Obrisati korisnika „{{ $korisnik->name }}“?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Obriši</button>
                            </form>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $korisnici->links() }}
    @endif
@endsection
