@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $greska)
                <li>{{ $greska }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mb-3">
    <label class="form-label" for="name">Ime i prezime</label>
    <input type="text" id="name" name="name" class="form-control" value="{{ old('name', $korisnik->name) }}" required>
</div>

<div class="mb-3">
    <label class="form-label" for="email">Mejl</label>
    <input type="email" id="email" name="email" class="form-control" value="{{ old('email', $korisnik->email) }}" required>
</div>

<div class="mb-3">
    <label class="form-label" for="uloga">Uloga</label>
    <select id="uloga" name="uloga" class="form-select">
        <option value="nastavnik" @selected(old('uloga', $korisnik->uloga) === 'nastavnik')>nastavnik</option>
        <option value="admin" @selected(old('uloga', $korisnik->uloga) === 'admin')>admin</option>
    </select>
</div>

<div class="d-flex gap-2">
    <button type="submit" class="btn btn-primary">Sačuvaj</button>
    <a href="{{ route('admin.user.index') }}" class="btn btn-secondary">Odustani</a>
</div>
