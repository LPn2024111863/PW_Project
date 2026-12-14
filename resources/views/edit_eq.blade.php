@extends('layouts.main')

@section('content')
    <div class="contact-header">
        <div>
            <h1>Formulário de Edição de Equipamentos</h1>
            <p>Atualize os dados, stock, disponibilidade ou imagem de <strong>{{ $equipement->nome }}</strong>.</p>
        </div>

        <div class="equipment-actions" style="margin-top: 0;">
            <a href="/equipamentos/{{ $equipement->id }}" class="button-link">Ver Equipamento</a>
            <a href="/dashboard" class="button-link">Voltar ao Dashboard</a>
        </div>
    </div>

    <div class="contact-form-card">
        <form class="styled-form" action="/equipamentos/{{ $equipement->id }}" method="POST" enctype="multipart/form-data">
            @csrf
            @method('PUT')

            <div class="form-row">
                <div class="form-group">
                    <label for="nome">Nome do Equipamento:</label>
                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        class="form-control"
                        value="{{ old('nome', $equipement->nome) }}"
                        required
                    >
                    @error('nome') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="fabricante">Fabricante do Equipamento:</label>
                    <input
                        type="text"
                        id="fabricante"
                        name="fabricante"
                        class="form-control"
                        value="{{ old('fabricante', $equipement->fabricante) }}"
                        required
                    >
                    @error('fabricante') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="form-group">
                <label for="descricaoEquipamento">Descrição do Equipamento:</label>
                <textarea
                    id="descricaoEquipamento"
                    name="descricaoEquipamento"
                    rows="3"
                    class="form-control"
                    required
                >{{ old('descricaoEquipamento', $equipement->descricaoEquipamento) }}</textarea>
                @error('descricaoEquipamento') <p class="form-error">{{ $message }}</p> @enderror
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="stock">Stock Total do Equipamento (unidades):</label>
                    <input
                        type="number"
                        id="stock"
                        name="stock"
                        class="form-control"
                        value="{{ old('stock', $equipement->stock) }}"
                        min="0"
                        required
                    >
                    @error('stock') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="imagem">Substituir Imagem do Equipamento (opcional):</label>
                    <input
                        type="file"
                        id="imagem"
                        name="imagem"
                        class="form-control"
                        accept="image/jpeg,image/png,image/webp"
                    >
                    @error('imagem') <p class="form-error">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="form-group">
                <span class="form-group label" style="display: block; font-size: 0.875rem; font-weight: 500; color: #1e293b; margin-bottom: 0.35rem;">
                    Imagem Atual:
                </span>
                @if($equipement->imagem)
                    <img
                        src="{{ Storage::url($equipement->imagem) }}"
                        alt="{{ $equipement->nome }}"
                        class="equipment-img"
                        style="max-width: 240px;"
                    >
                @else
                    <img
                        src="{{ asset('images/placeholder-equipamento.jpeg') }}"
                        alt="{{ $equipement->nome }}"
                        class="equipment-img"
                        style="max-width: 240px;"
                    >
                @endif
            </div>

            <div class="form-group">
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input
                        type="checkbox"
                        id="disponivel"
                        name="disponivel"
                        value="1"
                        {{ old('disponivel', $equipement->disponivel) ? 'checked' : '' }}
                    >
                    <span>O Equipamento está disponível?</span>
                </label>
            </div>

            <div class="equipment-actions" style="margin-top: 0.5rem;">
                <button type="submit" class="btn-amber">Terminar Edição</button>
                <a href="/dashboard" class="button-link">Cancelar</a>
            </div>
        </form>
    </div>
@endsection
