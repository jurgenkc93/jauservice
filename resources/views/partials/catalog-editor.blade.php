<script type="application/json" id="editor-data">{!! Illuminate\Support\Js::encode(compact('families', 'revision')) !!}</script>
<dialog id="catalog-editor" closedby="any" aria-labelledby="edit-title" data-url="{{ route('catalog.index') }}">
    <form id="edit-form">
        <div class="editor-top">
            <div>
                <p class="eyebrow" id="edit-context"></p>
                <h2 id="edit-title"></h2>
            </div>
            <button type="button" class="close" data-cancel aria-label="Cerrar">×</button>
        </div>
        <div class="editor-body">
            <div id="preview" aria-hidden="true">
                <svg><use id="preview-art" href="#icon-sitios"/></svg>
                <div><strong></strong><p></p><b></b></div>
            </div>
            <fieldset id="fields-family" hidden disabled>
                <div class="pair">
                    <label>Nombre del catálogo<input name="label" maxlength="65" required placeholder="Ej. Páginas Estáticas"></label>
                    <label>Título de sección <small>Opcional</small><input name="heading" maxlength="100" placeholder="Se usará el nombre"></label>
                </div>
                <fieldset class="themes">
                    <legend>Estilo de las tarjetas</legend>
                    @foreach ($themes as $key => $caption)
                        <label class="{{ $key }}"><input type="radio" name="theme" value="{{ $key }}">{{ $caption }}</label>
                    @endforeach
                </fieldset>
                <label>Acceso en la portada<input name="goal" required maxlength="90" placeholder="Ej. Mostrar lo que ofreces"></label>
                <label>Etiqueta de la sección <small>Opcional</small><input name="purpose" maxlength="90" placeholder="Ej. Para mostrar lo que haces"></label>
                <label>Introducción<textarea name="intro" required maxlength="700" rows="3"></textarea></label>
                <h3>Servicios adicionales</h3>
                <p class="hint">Los servicios de instalación y mantenimiento se pueden vincular a los paquetes de este catálogo.</p>
                @foreach ($catalog['groups'] as $group => $title)
                    <details data-group="{{ $group }}">
                        <summary>{{ $title }} <span></span></summary>
                        @if ($group === 'setup')
                            <label>Nombre del grupo<input name="setupLabel" maxlength="60" placeholder="Instalación"></label>
                        @endif
                        <div class="rows"></div>
                        <button type="button" data-add-service>＋ Añadir servicio</button>
                        <label>Nota del grupo <small>Opcional</small><textarea rows="2" maxlength="700" name="note-{{ $group }}"></textarea></label>
                    </details>
                @endforeach
            </fieldset>
            <fieldset id="fields-package" hidden disabled>
                <label class="check visibility-option">
                    <input type="checkbox" name="visible" checked>
                    <span>Mostrar en la portada <small>Si lo ocultas, seguirá disponible para editar y cotizar.</small></span>
                </label>
                <div class="pair">
                    <label>Nombre del paquete<input name="name" maxlength="100" required></label>
                    <label>Icono<select name="icon">
                        <option value="">Del catálogo</option>
                        @foreach ($icons as $key => $caption)
                            <option value="{{ $key }}">{{ $caption }}</option>
                        @endforeach
                    </select></label>
                </div>
                <label>Qué recibe el cliente<textarea name="result" required rows="3" maxlength="700"></textarea></label>
                <div class="pair">
                    <label>Tipo de precio<select name="pricing">
                        <option value="price">Precio o rango</option>
                        <option value="modes">Por modalidad</option>
                        <option value="quote">Bajo cotización</option>
                    </select></label>
                    <label>Plazo estimado <small>Opcional</small><input name="term" maxlength="100" placeholder="Ej. 1–2 semanas"></label>
                </div>
                <fieldset id="single-rate" class="pair">
                    <label>Precio en MXN<input name="price" required maxlength="70" placeholder="Ej. Desde $4,900"></label>
                    <label>Etiqueta del precio <small>Opcional</small><input name="priceLabel" maxlength="60" placeholder="Ej. Primera fase"></label>
                </fieldset>
                <fieldset id="mode-rates">
                    <legend>Modalidades de entrega</legend>
                    <div class="rows"></div>
                    <button type="button" data-add-mode>＋ Añadir modalidad</button>
                </fieldset>
                <h3>Alcance y condiciones</h3>
                <p class="hint">Escribe un punto por línea en cada campo.</p>
                <label>Límites visibles en la tarjeta<textarea name="limits" rows="2" placeholder="Hasta 3 secciones"></textarea></label>
                <label>Qué incluye<textarea name="scope" rows="3" required></textarea></label>
                <label>Exclusiones <small>Opcional</small><textarea name="exclusions" rows="2"></textarea></label>
                <label>Publicación o instalación<select name="setup"></select></label>
                <fieldset id="plans"><legend>Mantenimiento opcional</legend><div></div></fieldset>
            </fieldset>
            <fieldset id="fields-delete" disabled hidden>
                <p id="delete-message"></p>
                <label class="check"><input name="confirm" type="checkbox" required>Confirmo que quiero eliminarlo de la portada.</label>
            </fieldset>
        </div>
        <div class="editor-bottom">
            <p class="error" role="alert" hidden></p>
            <button type="button" data-cancel>Cancelar</button>
            <button type="submit" class="btn primary">Guardar cambios</button>
        </div>
    </form>
</dialog>
<template id="edit-row">
    <div class="entry">
        <div class="pair">
            <label>Nombre<input data-field="name" maxlength="140" required></label>
            <label>Precio en MXN<input data-field="price" maxlength="80" placeholder="Ej. $590/mes"></label>
        </div>
        <label>Descripción<textarea data-field="detail" rows="2" required maxlength="1800"></textarea></label>
        <button class="danger" type="button" data-remove>Quitar</button>
    </div>
</template>
