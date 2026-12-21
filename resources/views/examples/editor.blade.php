@extends('examples.layout')
@section('title', $site->exists ? 'Editar demo' : 'Nueva demo')
@section('content')
<div class="heading">
    <a href="{{ route('examples.index') }}">← Sitios de ejemplo</a>
    <h1>@yield('title')</h1>
</div>
<form id="editor" method="post" enctype="multipart/form-data"
      action="{{ $site->exists ? route('examples.update', $site) : route('examples.store') }}"
      data-index="{{ route('examples.index') }}" data-preview-url="{{ route('examples.preview-changes', $site->id) }}">
    @csrf
    @if($site->exists)
        @method('PUT')
        <input type="hidden" name="revision" value="{{ $site->revision }}">
    @endif
    <div class="columns">
        <div>
            <div class="panel grid">
                <h2 class="wide">Datos de la demo</h2>
                <label>Paquete
                    <select name="package">
                        @foreach($site::PACKAGES as $key => $name)
                            <option value="{{ $key }}" data-limit="{{ $site::LIMITS[$key] }}" data-unit="{{ $site::UNITS[$key] ?? 'secciones' }}" data-conversion="{{ $site::CONVERSIONS[$key] ?? '' }}" @selected($site->package === $key)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Estado
                    <select name="status">
                        @foreach($site::STATUSES as $key => $name)
                            <option value="{{ $key }}" @selected($site->status === $key)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <p class="wide">Solo las demos visibles se pueden abrir mediante su URL pública.</p>
                <label id="conversion" class="actions wide" hidden>
                    <input type="checkbox"><span></span>
                </label>
                <input type="hidden" name="convert_from">
                <label class="wide">Nombre<input name="name" maxlength="100" value="{{ $site->name }}" required></label>
                <label class="wide">Identificador de URL
                    <span class="slug"><span>/ejemplos/</span><input name="slug" maxlength="80" value="{{ $site->slug }}" required
                        pattern="[a-z0-9]+(-[a-z0-9]+)*" title="Usa minúsculas, números y guiones"></span>
                </label>
                <label class="wide">Giro<input name="industry" maxlength="100" value="{{ $site->industry }}" required></label>
                <label class="wide">Descripción breve<textarea name="description" maxlength="280" rows="3" required>{{ $site->description }}</textarea></label>
            </div>
            <div class="panel grid">
                <h2 class="wide">Diseño</h2>
                <label>Principal<input name="primary_color" type="color" value="{{ $site->primary_color }}"></label>
                <label>Acento<input name="accent_color" type="color" value="{{ $site->accent_color }}"></label>
                <div class="grid wide" data-for="landing" hidden>
                    @foreach(['layout' => ['Composición', $site::LAYOUTS], 'font' => ['Tipografía', $site::FONTS], 'button' => ['Botones', $site::BUTTONS]] as $field => [$title, $choices])
                        <label>{{ $title }}
                            <select name="options[{{ $field }}]">
                                @foreach($choices as $key => $name)
                                    <option value="{{ $key }}" @selected(($site->options[$field] ?? null) === $key)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                </div>
                <label class="wide">Estilo e ilustración
                    <select name="illustration">
                        @foreach($site::ILLUSTRATIONS as $key => $name)
                            <option value="{{ $key }}" @selected($site->illustration === $key)>{{ $name }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="wide">Portada opcional
                    <input type="file" name="cover" accept="image/png,image/jpeg,image/webp">
                </label>
                <p class="wide">JPG, PNG o WebP de hasta 4 MB y 5000 px por lado. La portada sustituye la ilustración.</p>
                @if($site->cover)
                    <img class="thumbnail" src="{{ route('examples.preview-cover', $site) }}" alt="Portada guardada">
                    <label class="actions"><input type="checkbox" name="remove_cover" value="1"> Quitar portada</label>
                @endif
            </div>
            <div class="panel grid" data-for="landing" id="form-fields" hidden>
                <h2 class="wide">Formulario simulado</h2>
                <p class="wide">Elige de uno a cuatro campos y marca la sección donde aparecerá. La demo no guarda ni envía los datos.</p>
                @foreach($site::FIELDS as $key => $name)
                    <label class="actions"><input type="checkbox" name="options[fields][]" value="{{ $key }}"
                        @checked(in_array($key, $site->options['fields'] ?? ['name','email','message'], true))> {{ $name }}</label>
                @endforeach
            </div>
            <div class="panel grid">
                <h2 class="wide">Enlaces simulados</h2>
                <p class="wide">Escribe el texto de cada botón que quieras mostrar. Deja en blanco los demás. Ninguno envía mensajes ni inicia llamadas.</p>
                @foreach($site::CHANNELS as $key => $name)
                    <label class="wide" @if($key === 'phone') id="phone" @endif>{{ $name }}<input name="contacts[{{ $key }}]" maxlength="60" value="{{ $site->contacts[$key] ?? '' }}"></label>
                @endforeach
            </div>
        </div>
        <div class="panel">
            <div class="bar"><h2 id="item-heading">Secciones</h2><span class="pill active" id="count" aria-live="polite"></span></div>
            <p class="hint" id="item-help"></p>
            <div id="sections" data-initial="{{ json_encode($site->package === 'informativo' ? $site->informationPages() : $site->sections) }}"
                 data-block-limit="{{ $site::PAGE_SECTION_LIMIT }}" data-form-index="{{ $site->options['form_index'] ?? count($site->sections)-1 }}"
                 data-photo-url="{{ $site->exists ? route('examples.preview-photo', [$site, 'FILENAME']) : '' }}"></div>
            <button type="button" id="add-section" class="soft">+ Añadir sección</button>
        </div>
    </div>
    <div class="save-bar">
        <p id="feedback" role="alert" hidden></p>
        <div class="bar">
            <a href="{{ route('examples.index') }}">Cancelar</a>
            <div class="actions">
                <button name="intent" value="preview">Vista previa</button>
                <button name="intent" value="save" class="primary">Guardar demo</button>
            </div>
        </div>
    </div>
</form>
<template id="section-template">
    <fieldset>
        <legend></legend>
        <div class="actions">
            <button type="button" data-action="up" aria-label="Subir sección">↑</button>
            <button type="button" data-action="down" aria-label="Bajar sección">↓</button>
            <button type="button" data-action="remove" class="danger">Quitar</button>
        </div>
        <label><span class="item-title"></span><input data-key="title" maxlength="100" required></label>
        <label data-for="informativo">Ruta de página
            <span class="slug"><span>/</span><input data-key="path" maxlength="80" required pattern="[a-z0-9]+(-[a-z0-9]+)*" placeholder="ejemplo-de-ruta"></span>
        </label>
        <label><span class="item-content"></span><textarea data-key="content" rows="5" maxlength="2500" required></textarea></label>
        <div class="page-sections" data-for="informativo" hidden>
            <div class="bar">
                <strong>Secciones de la página</strong>
                <span class="pill active block-count" aria-live="polite"></span>
            </div>
            <div class="blocks"></div>
            <button type="button" class="soft" data-block-action="add">+ Añadir sección</button>
        </div>
        <label class="actions" data-for="landing"><input type="radio" name="options[form_index]" required> Mostrar aquí el formulario</label>
        <div data-for="catalogo" class="grid">
            <label class="wide">Precio en MXN (opcional)<input data-key="price" type="number" min="0" max="99999999.99" step="0.01" placeholder="Consultar precio"></label>
            <input type="hidden" data-key="photo">
            <label class="wide">Foto de la ficha (opcional)<input type="file" accept="image/png,image/jpeg,image/webp" data-key="upload"></label>
            <img class="thumbnail" alt="Foto guardada" hidden>
            <label class="actions remove-photo" hidden><input type="checkbox"> Quitar foto</label>
        </div>
    </fieldset>
</template>
<template id="page-block-template">
    <div class="page-block">
        <div class="bar">
            <strong></strong>
            <div class="actions">
                <button type="button" data-block-action="up" aria-label="Subir sección">↑</button>
                <button type="button" data-block-action="down" aria-label="Bajar sección">↓</button>
                <button type="button" data-block-action="remove" class="danger">Quitar</button>
            </div>
        </div>
        <label>Título de sección (opcional)<input maxlength="100"></label>
        <label>Contenido<textarea rows="4" maxlength="2500" required></textarea></label>
    </div>
</template>
@endsection
