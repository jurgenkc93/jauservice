<?php

namespace App\Services;

/** Decisions contain only the publishable value and a fixed reason code. */
final class IntegrationText
{
    private const CREDENTIAL = '~\b(?:contrase[ñn]a|password|secreto|token|bearer|api[\s_-]*key|credencial|clave|pin\b|nip\b|passphrase|passwd|access[\s_-]?key|private[\s_-]?key)~iu';

    private const COMMERCIAL = '~\b(?:mxn|usd|eur|pesos?|precios?|cotizaci[oó]n|cotizaciones|tarifas?|importes?|costos?|montos?|presupuestos?|tel[eé]fonos?)(?!\pL)~iu';

    private const CONDITIONAL = '~\b(?:si|salvo|excepto|cuando|pero|aunque|solo|sólo|hasta|entonces|siempre|mientras|condici[oó]n|exceptuando|a\s+menos|en\s+caso|a\s+partir|de\s+lo\s+contrario)\b~iu';

    // A narrow exception for complete rules, never a deletion of a keyword or a number.
    private const RULE = '~\A(?:
        (?:no|nunca|jam[aá]s)\s+(?:inventar|publicar|mostrar|compartir|divulgar|revelar|prometer|incluir|dar|proporcionar|enviar|pedir|solicitar)
        (?:\s+ni\s+(?:inventar|publicar|compartir|revelar|solicitar))?
        \s+(?:(?:los|las|un|una)\s+)?(?:precios?|tarifas?|costos?|importes?|cotizaci[oó]n|cotizaciones|contrase[ñn]as?|credenciales|claves|tel[eé]fonos?)
        (?:\s+(?:sin\s+(?:autorizaci[oó]n|aprobaci[oó]n|confirmaci[oó]n|revisi[oó]n)(?:\s+humana)?|por\s+chat|reales|fijos|internos|privados))?
        |(?:toda|cada|la)\s+cotizaci[oó]n\s+requiere\s+(?:revisi[oó]n|aprobaci[oó]n)\s+humana
        |consultar\s+el\s+cat[aá]logo\s+vigente\s+antes\s+de\s+cotizar
    )[.!]?\z~iux';

    /** @return array{0: string|int|null, 1: string|null} */
    public function filter(mixed $value, string $field): array
    {
        if (is_int($value) && in_array($field, ['age_min', 'age_max'], true) && $value >= 0 && $value <= 120) {
            return [$value, null];
        }
        if ($value === null || (is_string($value) && trim($value) === '')) {
            return [null, 'empty'];
        }
        if (! is_string($value)) {
            return [null, 'review'];
        }
        if ($field === 'hex') {
            return preg_match('/^#[0-9a-f]{6}$/iD', $value) ? [$value, null] : [null, 'review'];
        }
        if ($field === 'weights' && preg_match('/^\h*[1-9]00(?:\h*[,;-]\h*[1-9]00)*\h*$/D', $value)) {
            return [$value, null];
        }

        $words = $field === 'forbidden_words';
        $units = $this->units($value, $words);
        if (! $units) {
            // Recognise a paragraph of complete rules only as a whole.
            $sentences = preg_split('/(?<=[.!])\h+(?=\pL)/u', trim($value));
            if (count($sentences) > 1 && ! preg_grep(self::RULE, $sentences, PREG_GREP_INVERT)) {
                return [$value, null];
            }

            return $this->safe($value, $words) ? [$value, null] : [null, preg_match(self::CONDITIONAL, $value) ? 'review' : 'protected'];
        }
        if (preg_match('/\R/u', $value)) {
            // Detect split markers across lines before deciding if pieces can stand alone.
            $joined = preg_replace('/\h*\R\h*/u', '', $value);
            if (preg_match('~(?:\d|[$€@:=])\h*\R\h*(?:\d|[$€@])|[a-z0-9_-]{10,}\h*\R\h*[a-z0-9_-]{10,}~iu', $value)
                || preg_match('/\b(?:api|access|private)\h*\R\h*key/iu', $value)
                || preg_match('/\b(?:notas?|id|nombre|contacto|direcci[oó]n)\h*\R\h*[:=#]/iu', $value)
                || preg_match('/\b(?:notas?|id)\h*\R\h*(?:internas?|privadas?|[\w-]*\d)/iu', $value)
                || (preg_match(self::CREDENTIAL, $joined) && ! preg_match(self::CREDENTIAL, $value))) {
                return [null, 'review'];
            }
        }

        [$items, $separator, $bullets] = $units;
        $kept = [];
        foreach ($items as $item) {
            $text = trim($bullets ? preg_replace('/^\h*[-*•]\h+/u', '', $item) : $item);
            if ($this->safe($text, $words)) {
                $kept[] = $item;
            }
        }
        if (count($kept) === count($items)) {
            return [$value, null];
        }
        // Never isolate a condition, a continuation or a possible split credential.
        if (preg_match(self::CREDENTIAL, $value) || preg_match(self::CONDITIONAL, $value)) {
            return [null, 'review'];
        }
        if (! $kept) {
            return [null, 'protected'];
        }
        if (! in_array($field, ['avoid', 'forbidden_words', 'commercial_restrictions', 'visual_restrictions',
            'composition', 'writing', 'description', 'interests', 'needs', 'channels'], true)) {
            return [null, 'review'];
        }
        foreach ($items as $item) {
            $text = trim(preg_replace('/^\h*[-*•]\h+/u', '', $item));
            if ($text === '' || preg_match('~^(?:y|o|e|ni|sino|sin|con|para|que|de|por|al|del|en|a)\b|(?:[:,=]|\b(?:no|nunca|sin|ni|y|o|con|para|de|sobre))$~iu', $text)) {
                return [null, 'review'];
            }
            if (! $bullets && ! $words && ! preg_match('~^(?:No|Nunca|Evitar|Usar|Consultar|Toda|Cada|Respetar|Mantener|Verificar|Incluir|Mostrar|Publicar|Solicitar|Confirmar|Revisar|Omitir|Prohibido|Precio|Tarifa|Importe|Costo)(?:\s|:)~iu', $text)) {
                return [null, 'review'];
            }
            if ($words && preg_match('~\b(?:no|nunca|ni|sin|y|o)\b~iu', $text)) {
                return [null, 'review'];
            }
        }

        return [implode($separator, $kept), 'partial'];
    }

    private function units(string $value, bool $words): ?array
    {
        if (preg_match('/\R/u', $value)) {
            $items = preg_split('/\R/u', $value);
            $bullets = count(preg_grep('/^\h*[-*•]\h+\S/u', $items)) === count($items);

            return [$items, "\n", $bullets];
        }
        if (str_contains($value, ';')) {
            return [preg_split('/\h*;\h*/u', $value), '; ', false];
        }
        // Never split decimal/thousands separators or prose on commas.
        if ($words && str_contains($value, ',') && ! preg_match('/\d\h+,\h*\d/u', $value)) {
            return [preg_split('/(?<!\d),\h*|,(?!\h*\d)\h*/u', $value), ', ', false];
        }

        return null;
    }

    private function safe(string $text, bool $words): bool
    {
        $text = trim($text);
        if ($text === '' || preg_match(self::RULE, $text)) {
            return true;
        }
        if ($words && preg_match('~\A(?:precios?|cotizaci[oó]n|cotizaciones|tarifas?|costos?|importes?|presupuestos?|montos?|pesos?)\z~iu', $text)) {
            return true;
        }

        return preg_match(self::CREDENTIAL, $text) === 0 && preg_match(self::COMMERCIAL, $text) === 0
            && preg_match('~@|://|www\.|[/\\\\]|\p{Sc}|\p{Cf}|[a-z0-9_-]{32,}
                |(?:\d[\s().,+-]*){7}|\d{3,}|\d[\s.,]+\d{2}\b
                |\b(?:https?|mailto|tel|whatsapp|wa\.me|ftp|rfc|curp|clabe|nss|ine|iban|cuenta|domicilio|celular|correo|e-?mail|cliente|identificador|folio|notas?\s+(?:privadas?|internas?))\b
                |\b(?:contacto|direcci[oó]n|clientes|id|notas?|nombre)\s*[:=#]|\b(?:id|ref)[\s_-]+\w*\d
                |\d+\s*(?:%|por\b|al\s+mes|mensuales?|quincenales?|anuales?|cada\b)|\b(?:cobrar|pagar|cuesta|desde|cobro|pago|total)\s*[:=]?\s*\d
                |\b[a-z0-9-]+\s*\.\s*(?:com|mx|net|org|io|co|app|dev|test|info|es|me|ai|xyz|local|pdf|zip|jpg|png|php)\b
                |\b[a-z0-9-]+\.[a-z]{2,24}\b
                |\b[a-z&ñ]{3,4}\d{6}[a-z0-9]{3}\b|\b[a-z0-9_-]{12,}\.[a-z0-9_-]{8,}
                |\b(?:sk|pk|ghp|xox[baprs])[-_][a-z0-9_-]{5,}
            ~iux', $text) === 0;
    }
}
