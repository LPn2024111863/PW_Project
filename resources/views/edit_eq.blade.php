@extends('layouts.main')

@section('content')
    <h1>Formulário de Edição de Equipamentos</h1>
    <a href="/dashboard">Voltar ao Dashboard</a>

    <form class="styled-form" action="/equipamentos/{{ $equipement->id }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="form-component">
            <label for="nome">Nome do Equipamento:</label>
            <input type="text" id="nome" name="nome" value="{{ old('nome', $equipement->nome) }}" required><br>
            @error('nome') <small style="color:red">{{ $message }}</small> @enderror
        </div>

        <div class="form-component">
            <label for="fabricante">Fabricante do Equipamento:</label>
            <input type="text" id="fabricante" name="fabricante" value="{{ old('fabricante', $equipement->fabricante) }}" required><br>
            @error('fabricante') <small style="color:red">{{ $message }}</small> @enderror
        </div>

        <div class="form-component">
            <label for="descricaoEquipamento">Descrição do Equipamento:</label>
            <input type="text" id="descricaoEquipamento" name="descricaoEquipamento" value="{{ old('descricaoEquipamento', $equipement->descricaoEquipamento) }}" required><br>
            @error('descricaoEquipamento') <small style="color:red">{{ $message }}</small> @enderror
        </div>

        <div class="form-component">
            <p>Imagem atual:</p>
            @if($equipement->imagem)
                <img src="{{ Storage::url($equipement->imagem) }}" alt="{{ $equipement->nome }}" class="equipment-img">
            @else
                <img src="{{ asset('images/placeholder-equipamento.jpeg') }}" alt="{{ $equipement->nome }}" class="equipment-img">
            @endif

            <label for="imagem">Nova Imagem do Equipamento (opcional):</label>
            <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp"><br>
            @error('imagem') <small style="color:red">{{ $message }}</small> @enderror
        </div>

        <div class="form-component">
            <label for="stock">Stock Disponível do Equipamento:</label>
            <input type="number" id="stock" name="stock" value="{{ old('stock', $equipement->stock) }}" min="0" required><br>
            @error('stock') <small style="color:red">{{ $message }}</small> @enderror
        </div>

        <div class="form-component">
            <label for="disponivel">O Equipamento está disponível?</label>
            <input type="checkbox" id="disponivel" name="disponivel" value="1" {{ old('disponivel', $equipement->disponivel) ? 'checked' : '' }}><br>
        </div>

        <button type="submit">Terminar Edição</button>
    </form>
@endsection
