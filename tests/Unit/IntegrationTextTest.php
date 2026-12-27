<?php

namespace Tests\Unit;

use App\Services\IntegrationText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IntegrationTextTest extends TestCase
{
    public static function allowed(): iterable
    {
        foreach ([
            'No inventar precios', 'Consultar el catálogo vigente antes de cotizar',
            'Toda cotización requiere revisión humana', 'Nunca solicitar contraseñas por chat',
            'No publicar precios sin autorización.', "No inventar precios\nConsultar el catálogo vigente antes de cotizar",
            'Toda cotización requiere revisión humana; Nunca solicitar contraseñas por chat',
            'No inventar precios. Consultar el catálogo vigente antes de cotizar.',
            'Si no hay disponibilidad, no confirmar el pedido.', 'No usar el logotipo sobre fondos claros',
        ] as $text) {
            yield [$text, 'avoid'];
        }
        yield ['oferta, precios, cotización, descuento, GRATIS', 'forbidden_words'];
        yield ['#123456', 'hex'];
        yield ['400, 600, 700', 'weights'];
        yield [35, 'age_min'];
    }

    #[DataProvider('allowed')]
    public function test_preserves_complete_safe_units(string|int $text, string $key): void
    {
        $this->assertSame([$text, null], (new IntegrationText)->filter($text, $key));
    }

    public static function denied(): iterable
    {
        foreach ([
            'Precio $99', 'MXN 2 300,50', '1,250.00 pesos', '1.500,50', '$ 45', '450 por día', 'Desde 45',
            'tarifa: 22', 'Total 75', 'USD 9', '50% de descuento', 'EUR 12', 'Mil pesos', "85\n500.00",
            '+52 (55) 1234-5678', "55 12 34\n56 78", '5 5 1 2 3 4 5 6 7 8', '55.12.34.56.78',
            'Usuario: prueba@example.test', 'correo @ ejemplo.mx', 'https://example.test', 'www.ejemplo.mx',
            'ejemplo.com.mx', 'C:\\privado\\original.png', '../private/nota', 'file:///archivo',
            'Nota privada: reservado', 'Notas internas: demostración', 'Cliente: Persona Ficticia',
            'ID: abc', "ID\n: abc", "Nota\nprivada: ejemplo", 'RFC ABCD010101XYZ', 'CURP ABCD010101HDFZZZ01', 'CLABE 000000000000000000',
            'clave: oculta', 'API_KEY = ficticia', 'Bearer test', 'token_api: ejemplo', 'password=abc',
            "to\nken: reserva", "Clave:\nvaloroculto", "API\nKEY: muestra", "secre\nto=ejemplo",
            "abcdefghijklmnop\nqrstuvwxyzabcdef", 'Nunca solicitar contraseñas por chat: prueba',
            "No inventar precios\nsalvo si cuesta $99", 'No publicar precios; excepto $500',
            "- No compartir datos\n- Solo si el costo es $500", "No enviar\nel monto: $500",
            'Publicar solo si el precio es 99; No compartir datos', "No\npublicar precios",
        ] as $text) {
            yield [$text];
        }
    }

    #[DataProvider('denied')]
    public function test_omits_sensitive_or_ambiguous_text(string $text): void
    {
        $this->assertNull((new IntegrationText)->filter($text, 'commercial_restrictions')[0]);
    }

    public function test_independent_lists_and_ambiguous_continuations(): void
    {
        $filter = new IntegrationText;
        $this->assertSame(["- No inventar precios\n- Usar frases breves", 'partial'],
            $filter->filter("- No inventar precios\n- Oferta $1,200.00\n- Usar frases breves", 'avoid'));
        $this->assertSame(['oferta, precios, gratis', 'partial'],
            $filter->filter('oferta, precios, $1,200.00 MXN, gratis', 'forbidden_words'));
        $this->assertSame(["No inventar precios\nUsar frases breves", 'partial'],
            $filter->filter("No inventar precios\nPrecio: $1,200.00\nUsar frases breves", 'avoid'));
        $this->assertSame([null, 'review'], $filter->filter("- Empresa\n- Oferta $44", 'name'));
        $this->assertSame([null, 'review'], $filter->filter("No confirmar pagos\nexcepto si cuesta $450", 'avoid'));
        $this->assertSame([null, 'review'], $filter->filter("- Usar frases cortas\n- Token:\n- credencialficticia", 'avoid'));
        $this->assertSame([null, 'empty'], $filter->filter('  ', 'avoid'));
    }
}
