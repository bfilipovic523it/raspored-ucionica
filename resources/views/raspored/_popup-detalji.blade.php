<div class="modal fade" id="popup-detalji" tabindex="-1" data-url-termini="{{ url('/raspored/termini') }}">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="detalji-naziv"></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
            </div>
            <div class="modal-body">
                <div id="detalji-greska" class="alert alert-danger d-none"></div>

                <dl class="row mb-0">
                    <dt class="col-4">Učionica</dt>
                    <dd class="col-8" id="detalji-ucionica"></dd>

                    <dt class="col-4">Datum</dt>
                    <dd class="col-8" id="detalji-datum"></dd>

                    <dt class="col-4">Vreme</dt>
                    <dd class="col-8" id="detalji-vreme"></dd>

                    <dt class="col-4">Nastavnik</dt>
                    <dd class="col-8" id="detalji-nastavnik"></dd>

                    <dt class="col-4">Status</dt>
                    <dd class="col-8" id="detalji-status"></dd>

                    <dt class="col-4">Opis</dt>
                    <dd class="col-8 mb-0" id="detalji-opis"></dd>
                </dl>
            </div>
            <div class="modal-footer {{ auth()->user()->jeAdmin() ? 'flex-column align-items-stretch' : '' }}">
                @if (auth()->user()->jeAdmin())
                    <div class="d-flex align-items-center gap-2">
                        <span class="me-auto text-muted small">Promeni status:</span>
                        <button type="button" class="btn btn-success btn-sm" data-status="potvrdjen">Potvrdi</button>
                        <button type="button" class="btn btn-secondary btn-sm" data-status="odbijen">Odbij</button>
                        <button type="button" class="btn btn-warning btn-sm" data-status="ceka">Na čekanju</button>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="me-auto text-muted small">Izmena:</span>
                        <button type="button" class="btn btn-outline-primary btn-sm" data-izmena="jedan">Izmeni termin</button>
                        <button type="button" class="btn btn-primary btn-sm d-none samo-serija" data-izmena="sledeci">
                            Izmeni ovaj i sledeće (<span class="broj-pojava"></span>)
                        </button>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="me-auto text-muted small">Brisanje:</span>
                        <button type="button" class="btn btn-outline-danger btn-sm" data-brisanje="jedan">Obriši termin</button>
                        <button type="button" class="btn btn-danger btn-sm d-none samo-serija" data-brisanje="sledeci">
                            Obriši ovaj i sledeće (<span class="broj-pojava"></span>)
                        </button>
                    </div>
                @else
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Zatvori</button>
                @endif
            </div>
        </div>
    </div>
</div>

@if (auth()->user()->jeAdmin())
    <div class="modal fade" id="popup-izmena" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="izmena-naslov">Izmena termina</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Zatvori"></button>
                </div>
                <div class="modal-body">
                    <div id="izmena-greska" class="alert alert-danger d-none"></div>

                    <form id="forma-izmena">
                        <div class="mb-2">
                            <label class="form-label" for="izmena-naziv">Naziv</label>
                            <input type="text" id="izmena-naziv" class="form-control" required>
                        </div>

                        <div class="mb-2">
                            <label class="form-label" for="izmena-ucionica">Učionica</label>
                            <select id="izmena-ucionica" class="form-select" required>
                                @foreach ($ucionice as $ucionica)
                                    <option value="{{ $ucionica->id }}">{{ $ucionica->naziv }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-2" id="izmena-polje-datum">
                            <label class="form-label" for="izmena-datum">Datum</label>
                            <input type="date" id="izmena-datum" class="form-control">
                        </div>

                        <div class="row mb-2">
                            <div class="col">
                                <label class="form-label" for="izmena-pocetak">Početak</label>
                                <select id="izmena-pocetak" class="form-select">
                                    @for ($minut = 9 * 60; $minut < 21 * 60; $minut += 15)
                                        <option>{{ sprintf('%02d:%02d', intdiv($minut, 60), $minut % 60) }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col">
                                <label class="form-label" for="izmena-kraj">Kraj</label>
                                <select id="izmena-kraj" class="form-select">
                                    @for ($minut = 9 * 60 + 15; $minut <= 21 * 60; $minut += 15)
                                        <option>{{ sprintf('%02d:%02d', intdiv($minut, 60), $minut % 60) }}</option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label" for="izmena-opis">Opis (nije obavezan)</label>
                            <textarea id="izmena-opis" class="form-control" rows="2"></textarea>
                        </div>
                    </form>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Otkaži</button>
                    <button type="submit" form="forma-izmena" class="btn btn-primary">Sačuvaj</button>
                </div>
            </div>
        </div>
    </div>
@endif
