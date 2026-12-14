{{-- Confirmação pedida quando já existem reservas do equipamento no período escolhido --}}
@if(session('confirmacao'))
    @php($c = session('confirmacao'))
    <div class="equipment-card">
        <p><strong>Já existem reservas de {{ $c['nome'] }} entre
            {{ \Illuminate\Support\Carbon::parse($c['dataInicio'])->format('d/m/Y') }} e
            {{ \Illuminate\Support\Carbon::parse($c['dataFim'])->format('d/m/Y') }}.</strong></p>
        <p>Nesse período ficam disponíveis {{ $c['disponivel'] }} de {{ $c['total'] }} unidade(s).
            Queres reservar {{ $c['quantidade'] }}?</p>
        <form action="/alugueres" method="POST">
            @csrf
            <input type="hidden" name="equipments_id_equipment" value="{{ $c['equipments_id_equipment'] }}">
            <input type="hidden" name="quantidade" value="{{ $c['quantidade'] }}">
            <input type="hidden" name="dataInicio" value="{{ $c['dataInicio'] }}">
            <input type="hidden" name="dataFim" value="{{ $c['dataFim'] }}">
            <input type="hidden" name="confirmado" value="1">
            <button type="submit">Confirmar aluguer</button>
        </form>
    </div>
@endif
