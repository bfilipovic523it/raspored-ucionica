@extends('layouts.app')

@section('title', 'Termini na čekanju')

@section('content')
    <h2>Termini na čekanju</h2>

    <div id="prazno" class="alert alert-info {{ $termini->isEmpty() ? '' : 'd-none' }}">
        Nema termina koji čekaju potvrdu.
    </div>

    @if ($termini->isNotEmpty())
        <table class="table table-hover align-middle bg-white" id="tabela-na-cekanju">
            <thead>
                <tr>
                    <th>Datum</th>
                    <th>Vreme</th>
                    <th>Učionica</th>
                    <th>Naziv</th>
                    <th>Opis</th>
                    <th>Nastavnik</th>
                    <th>Poslato</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($termini as $termin)
                    <tr data-termin="{{ $termin->id }}" class="{{ $termin->datum->isPast() && ! $termin->datum->isToday() ? 'table-secondary' : '' }}">
                        <td class="text-nowrap">
                            {{ $termin->datum->format('d.m.Y.') }}
                            @if ($termin->datum->isPast() && ! $termin->datum->isToday())
                                <span class="badge bg-secondary">prošao</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ substr($termin->vreme_pocetka, 0, 5) }}–{{ substr($termin->vreme_kraja, 0, 5) }}</td>
                        <td>{{ $termin->ucionica->naziv }}</td>
                        <td>{{ $termin->naziv }}</td>
                        <td>{{ $termin->opis ?: '—' }}</td>
                        <td>{{ $termin->nastavnici->pluck('name')->implode(', ') }}</td>
                        <td class="text-nowrap">{{ $termin->created_at->format('d.m.Y. H:i') }}</td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-success btn-sm" data-status="potvrdjen">Potvrdi</button>
                            <button type="button" class="btn btn-secondary btn-sm" data-status="odbijen">Odbij</button>
                            <div class="text-danger small mt-1 d-none poruka"></div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        {{ $termini->links() }}
    @endif
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('#tabela-na-cekanju [data-status]').forEach(function (dugme) {
            dugme.addEventListener('click', async function () {
                const red = dugme.closest('tr');
                const poruka = red.querySelector('.poruka');
                poruka.classList.add('d-none');

                const odgovor = await fetch('{{ url('/raspored/termini') }}/' + red.dataset.termin + '/status', {
                    method: 'PATCH',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({ status: dugme.dataset.status }),
                });

                if (odgovor.ok) {
                    red.remove();

                    if (!document.querySelector('#tabela-na-cekanju tbody tr')) {
                        document.getElementById('tabela-na-cekanju').classList.add('d-none');
                        document.getElementById('prazno').classList.remove('d-none');
                    }
                } else {
                    const podaci = await odgovor.json();
                    poruka.textContent = podaci.message;
                    poruka.classList.remove('d-none');
                }
            });
        });
    </script>
@endpush
