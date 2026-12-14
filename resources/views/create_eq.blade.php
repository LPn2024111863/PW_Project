@extends('layouts.main')

@section('content')
    <div class="contact-header">
        <div>
            <h1>Formulário de Criação de Equipamentos</h1>
            <p>Adicione um novo equipamento ao catálogo.</p>
        </div>
        <a href="/dashboard" class="button-link">Voltar ao Dashboard</a>
    </div>

    <div class="contact-form-card">
        <form class="styled-form" action="/equipamentos" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="form-row">
                <div class="form-group">
                    <label for="nome">Nome do Equipamento:</label>
                    <input
                        type="text"
                        id="nome"
                        name="nome"
                        class="form-control"
                        value="{{ old('nome') }}"
                        placeholder="Ex.: Betoneira Elétrica 350L"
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
                        value="{{ old('fabricante') }}"
                        placeholder="Ex.: Bosch, Makita..."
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
                    placeholder="Descreva as características principais e uso recomendado..."
                    required
                >{{ old('descricaoEquipamento') }}</textarea>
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
                        value="{{ old('stock', 1) }}"
                        min="0"
                        required
                    >
                    @error('stock') <p class="form-error">{{ $message }}</p> @enderror
                </div>

                <div class="form-group">
                    <label for="imagem">Imagem do Equipamento (opcional):</label>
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
                <label style="display: inline-flex; align-items: center; gap: 0.5rem; cursor: pointer;">
                    <input
                        type="checkbox"
                        id="disponivel"
                        name="disponivel"
                        value="1"
                        {{ old('disponivel', true) ? 'checked' : '' }}
                    >
                    <span>O Equipamento está disponível?</span>
                </label>
            </div>

            <button type="submit" class="btn-amber">Criar Equipamento</button>
        </form>
    </div>
@endsection
