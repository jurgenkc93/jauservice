<dialog id="dialog" aria-labelledby="dialog-title">
    <form id="edit-form">
        <div class="dialog-head row">
            <h2 id="dialog-title"></h2>
            <button type="button" class="icon" data-action="close" aria-label="Cerrar">×</button>
        </div>
        <div class="form-content">
            <fieldset id="section-fields">
                <label>Nombre de la sección<input name="heading" required maxlength="100" placeholder="Certificaciones"></label>
                <label>Ubicación
                    <select name="zone">
                        @foreach (\App\Support\PortfolioDocument::ZONES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Presentación
                    <select name="style">
                        @foreach (\App\Support\PortfolioDocument::STYLES as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <p class="hint">Las secciones vacías se ocultan al publicar.</p>
            </fieldset>
            <fieldset id="block-fields">
                <label id="destination">Sección<select name="destination"></select></label>
                <div class="pair">
                    <label><span id="title-label">Título o puesto</span><input name="title" maxlength="160"></label>
                    <label><span id="subtitle-label">Empresa o subtítulo</span><input name="subtitle" maxlength="180"></label>
                </div>
                <label><span id="meta-label">Periodo o detalle</span><input name="meta" maxlength="100"></label>
                <div>
                    <div class="row">
                        <label for="html-source">Descripción HTML</label>
                        <button type="button" class="link" data-action="render">Ver resultado</button>
                    </div>
                    <div class="format" role="group" aria-label="Formato HTML">
                        <button type="button" data-tag="strong" title="Negrita" aria-label="Negrita"><b>B</b></button>
                        <button type="button" data-tag="em" title="Cursiva" aria-label="Cursiva"><i>I</i></button>
                        <button type="button" data-tag="u" title="Subrayado" aria-label="Subrayado"><u>U</u></button>
                        <button type="button" data-tag="h3" title="Título">Título</button>
                        <button type="button" data-tag="h4" title="Subtítulo">Subtítulo</button>
                        <button type="button" data-tag="p" title="Párrafo">¶</button>
                        <button type="button" data-tag="ul" title="Lista con viñetas">• Lista</button>
                        <button type="button" data-tag="ol" title="Lista numerada">1. Lista</button>
                        <button type="button" data-tag="a" title="Enlace">Enlace</button>
                        <button type="button" data-tag="br" title="Salto de línea">↵ Salto</button>
                        <button type="button" data-tag="hr" title="Línea horizontal">― Línea</button>
                    </div>
                    <textarea id="html-source" name="html" maxlength="20000" rows="6" spellcheck="true" placeholder="Escribe texto o pega código HTML. Selecciona texto para darle formato."></textarea>
                    <div id="result" class="rich" hidden></div>
                    <small class="hint">Se conservan el formato básico y los enlaces. Se quitan scripts, estilos e incrustaciones.</small>
                </div>
                <div class="pair">
                    <label>Enlace<input type="text" inputmode="url" name="url" maxlength="2048" placeholder="https://…"></label>
                    <label>Texto del enlace<input name="label" maxlength="100" placeholder="Ver proyecto"></label>
                </div>
                <label>Imagen · JPG, PNG o WebP, hasta 5 MB
                    <input type="file" name="photo" accept="image/jpeg,image/png,image/webp">
                </label>
                <div id="image-settings" hidden>
                    <div class="row">
                        <img id="thumbnail" alt="Vista previa de la imagen">
                        <button type="button" class="link danger" data-action="remove-photo">Quitar imagen</button>
                    </div>
                    <label>Texto alternativo<input name="alt" maxlength="180"></label>
                </div>
            </fieldset>
            <fieldset id="share-fields">
                <div id="public-link">
                    <label>Enlace público
                        <input name="address" readonly>
                    </label>
                    <div class="row">
                        <button type="button" class="link" data-action="copy">Copiar enlace</button>
                        <a class="link" href="{{ route('portfolio.show') }}" target="_blank" rel="noopener">Abrir página ↗</a>
                    </div>
                </div>
                <p id="publish-help" class="hint"></p>
                <label><span id="password-label">Contraseña de acceso</span>
                    <input name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" placeholder="Mínimo 8 caracteres">
                </label>
                <label class="check"><input type="checkbox" id="reveal">Mostrar contraseña</label>
                <small class="hint">Comparte la contraseña por separado. Cambiarla cierra el acceso anterior.</small>
            </fieldset>
            <p id="confirm-message" hidden></p>
            <div class="feedback" id="error" role="alert" hidden></div>
        </div>
        <div class="dialog-foot">
            <button type="button" data-action="delete" class="link danger" hidden>Eliminar</button>
            <button type="button" data-action="close" class="button">Cancelar</button>
            <button type="submit" id="submit" class="button primary">Guardar</button>
        </div>
    </form>
</dialog>
