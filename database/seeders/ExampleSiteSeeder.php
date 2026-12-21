<?php

namespace Database\Seeders;

use App\Models\ExampleSite;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ExampleSiteSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local', 'testing')) {
            throw new \RuntimeException('La carga de demos solo está disponible en local y pruebas.');
        }

        foreach ($this->samples() as $slug => $sample) {
            if (ExampleSite::withTrashed()->where('sample_key', $slug)->exists()) {
                continue;
            }
            if (ExampleSite::withTrashed()->where('slug', $slug)->exists()) {
                $this->command?->warn("La URL $slug ya está ocupada. Se conservó la demo existente.");
                continue;
            }
            $sections = [];
            foreach ($sample['sections'] as $title => $value) {
                if ($sample['package'] === 'catalogo') {
                    [$content, $price, $photo] = $value;
                    $this->copyImage($photo, 'products/'.$photo);
                    $sections[] = compact('title', 'content', 'price', 'photo');
                } elseif ($sample['package'] === 'informativo') {
                    [$path, $content] = $value;
                    $blocks = [];
                    foreach ((array) $content as $heading => $text) {
                        $blocks[] = ['title' => is_string($heading) ? $heading : null, 'content' => $text];
                    }
                    $sections[] = compact('title', 'path', 'blocks');
                } else {
                    $sections[] = ['title' => $title, 'content' => $value];
                }
            }
            $sample['sections'] = $sections;
            $site = new ExampleSite($sample);
            $site->slug = $site->sample_key = $slug;
            $site->status = 'draft';
            $source = match ($slug) {
                'luz-de-estudio' => 'portrait', 'linea-norte-arquitectura' => 'linea-norte',
                'horizonte-solar', 'taller-vertice', 'punto-y-plano' => $slug,
                default => null,
            };
            if ($source) {
                $site->cover = "samples/$slug.webp";
                $this->copyImage("$source.webp", $site->cover);
            }
            $site->save();
        }
    }

    private function copyImage(string $file, string $path): void
    {
        Storage::disk('examples')->put($path, file_get_contents(database_path('seeders/fixtures/'.$file)));
    }

    private function samples(): array
    {
        return [
            'voltio-claro' => [
                'name' => 'Voltio Claro', 'industry' => 'Servicios eléctricos residenciales',
                'package' => 'express', 'illustration' => 'electric',
                'primary_color' => '#102c46', 'accent_color' => '#ffda47',
                'description' => 'Que vuelva la luz a tu casa.',
                'sections' => [
                    'Presentación' => 'Desde un apagador que falla hasta la iluminación de una terraza, revisamos tu instalación y te explicamos el trabajo antes de empezar.',
                    'Servicios' => "Detección de fallas en circuitos y contactos.\nInstalación de lámparas y ventiladores de techo.\nRevisión de tableros al renovar tu hogar.",
                    'Contacto' => 'Cuéntanos en qué habitación necesitas ayuda para preparar la visita.',
                ],
                'contacts' => ['whatsapp' => 'Solicitar una visita'],
            ],
            'cuenta-en-orden' => [
                'name' => 'Cuenta en Orden', 'industry' => 'Asesoría contable',
                'package' => 'express', 'illustration' => 'ledger',
                'primary_color' => '#124c42', 'accent_color' => '#bce9c3',
                'description' => 'Tus números, en palabras sencillas.',
                'sections' => [
                    'Presentación' => 'Acompañamos a profesionales independientes y pequeños comercios. Cada mes nos sentamos contigo para revisar qué ingresó, qué gastaste y qué viene.',
                    'Servicios' => "Organización de facturas y conciliación bancaria.\nCalendario de obligaciones fiscales.\nInforme mensual de ingresos y gastos.",
                    'Contacto' => 'En la primera conversación revisamos cómo llevas tus cuentas y acordamos por dónde empezar.',
                ],
                'contacts' => ['email' => 'Pedir una asesoría', 'phone' => 'Agendar una llamada'],
            ],
            'luz-de-estudio' => [
                'name' => 'Luz de Estudio', 'industry' => 'Fotografía de retrato',
                'package' => 'express-plus', 'illustration' => 'portrait',
                'primary_color' => '#382524', 'accent_color' => '#f5ceae',
                'description' => 'Un retrato a tu ritmo.',
                'sections' => [
                    'Presentación' => 'Luz lateral, fondos de color y tiempo para conversar. En nuestro estudio, la sesión empieza mucho antes del primer disparo.',
                    'Sesiones' => "Retrato personal con luz natural y dos cambios de vestuario.\nPerfil profesional para tu portafolio.\nSerie editorial con dirección de arte.",
                    'Galería' => 'Tres miradas de la serie «A media luz», entre la calidez de la arcilla y el silencio del blanco y negro.',
                    'Contacto' => '¿Qué te gustaría contar con tu retrato? Comparte tu idea para planear una sesión.',
                ],
                'contacts' => ['email' => 'Consultar fechas'],
            ],
            'puente-idiomas' => [
                'name' => 'Puente Idiomas', 'industry' => 'Clases de idiomas',
                'package' => 'express-plus', 'illustration' => 'language',
                'primary_color' => '#4935a1', 'accent_color' => '#ffcf78',
                'description' => 'De «hello» a toda una conversación.',
                'sections' => [
                    'Presentación' => 'Practica inglés y francés en grupos pequeños. En cada clase ensayamos una situación real, desde pedir un café hasta presentar una idea.',
                    'Clases' => "Inglés para viajar con confianza.\nFrancés desde cero con canciones y diálogos.\nClub de conversación para niveles intermedios.",
                    'Preguntas frecuentes' => "¿Cómo elijo nivel? Empezamos con una charla breve para ubicarte.\n¿Necesito un libro? Las lecturas y los audios están incluidos.",
                    'Contacto' => 'Dinos qué idioma quieres aprender y en qué momento del día prefieres estudiar.',
                ],
                'contacts' => ['whatsapp' => 'Preguntar por horarios', 'email' => 'Conocer los grupos'],
            ],
            'linea-norte-arquitectura' => [
                'name' => 'Línea Norte Arquitectura', 'industry' => 'Arquitectura residencial',
                'package' => 'landing', 'illustration' => 'abstract',
                'primary_color' => '#272e28', 'accent_color' => '#eedfc8',
                'description' => 'Casas que siguen la luz.',
                'sections' => [
                    'Inicio' => 'Proyectamos viviendas y renovaciones a partir del clima, el paisaje y la vida cotidiana de quienes las habitan.',
                    'Propuesta de valor' => 'Antes del primer trazo caminamos el terreno contigo. Observamos la orientación, las vistas y los árboles que vale la pena conservar.',
                    'Servicios' => "Vivienda nueva · Del estudio del terreno al proyecto ejecutivo.\nRemodelación · Nuevos usos para espacios existentes.\nDirección de obra · Seguimiento de detalles y acabados.",
                    'Proyectos' => "Casa Umbral · Un patio de sombra une la sala con dos pabellones de descanso.\nRefugio Sierra · Muros de piedra y un ventanal largo enmarcan la montaña.",
                    'Proceso' => "Primero acordamos necesidades y presupuesto.\nDespués comparamos alternativas en planos y maquetas.\nCon el diseño aprobado, documentamos cada detalle para la obra.",
                    'Preguntas frecuentes' => "¿Puedo consultar antes de comprar un terreno? Sí, estudiamos las posibilidades del predio.\n¿Trabajan por etapas? Podemos planear una primera fase habitable y dejar previstas las ampliaciones.",
                    'Solicitar una consulta' => 'Imagina tu próximo espacio. Prueba la solicitud con información ficticia.',
                ],
                'options' => ['layout' => 'editorial', 'font' => 'serif', 'button' => 'outline',
                    'form_index' => 6, 'fields' => ['name', 'email', 'city', 'message']],
                'contacts' => [],
            ],
            'horizonte-solar' => [
                'name' => 'Horizonte Solar', 'industry' => 'Energía fotovoltaica',
                'package' => 'landing', 'illustration' => 'electric',
                'primary_color' => '#073d50', 'accent_color' => '#ffdc4a',
                'description' => 'Pon tu techo a trabajar.',
                'sections' => [
                    'Inicio' => 'Diseñamos instalaciones solares para hogares y comercios con un plan a la medida de tu consumo.',
                    'Beneficios' => "Genera energía durante las horas de sol.\nConoce tu producción mes a mes.\nPlanea una ampliación si tus necesidades cambian.",
                    'Soluciones' => "Hogar · Aprovecha el espacio disponible en tu azotea.\nComercio · Ajusta el diseño al horario de tu negocio.\nCampo · Explora opciones para bombeo y riego.",
                    'Tipos de instalación' => "En red · Combina generación propia y suministro eléctrico.\nHíbrida · Reserva energía en baterías.\nAislada · Para espacios sin conexión a la red.",
                    'Proceso de cotización' => "Revisamos el historial de consumo.\nAnalizamos la orientación y las sombras del techo.\nPresentamos un diseño con equipos y etapas de instalación.",
                    'Preguntas frecuentes' => "¿Qué pasa en días nublados? Los paneles pueden producir menos energía.\n¿Necesito baterías? Depende de tu conexión y de las horas de respaldo que busques.",
                    'Pedir una cotización' => 'Prueba el formulario con un proyecto imaginario. No compartas recibos ni datos personales.',
                ],
                'options' => ['layout' => 'cards', 'font' => 'sans', 'button' => 'round',
                    'form_index' => 6, 'fields' => ['name', 'email', 'message']],
                'contacts' => [],
            ],
            'taller-vertice' => [
                'name' => 'Taller Vértice', 'industry' => 'Mantenimiento de bicicletas',
                'package' => 'informativo', 'illustration' => 'electric',
                'primary_color' => '#172635', 'accent_color' => '#ff9851',
                'description' => 'Tu próxima rodada empieza aquí.',
                'sections' => [
                    'Inicio' => ['inicio', 'Afinamos bicicletas urbanas, de ruta y de montaña. Revisamos contigo cada ruido y preparamos tu bici para el siguiente trayecto.'],
                    'Servicios' => ['servicios', [
                        'Ajuste urbano' => 'Revisamos frenos, cambios y presión de llantas.',
                        'Servicio completo' => 'Desmontamos, limpiamos y lubricamos la transmisión.',
                        'Ruedas y preparación' => "Centramos rines y revisamos tensión de radios.\nAntes de rodar · Inspección para salidas largas.",
                    ]],
                    'Contacto' => ['contacto', '¿Qué notas al pedalear? Para simular una cita, elige uno de los canales de demostración.'],
                ],
                'contacts' => ['whatsapp' => 'Pedir cita', 'email' => 'Consultar servicio'],
            ],
            'punto-y-plano' => [
                'name' => 'Punto y Plano', 'industry' => 'Diseño de interiores',
                'package' => 'informativo', 'illustration' => 'ledger',
                'primary_color' => '#524338', 'accent_color' => '#e8d4b6',
                'description' => 'Interiores para vivir despacio.',
                'sections' => [
                    'Inicio' => ['inicio', 'Damos forma a espacios habitados. Trabajamos con maderas naturales, textiles suaves y piezas que ya tienen una historia.'],
                    'Portafolio' => ['portafolio', [
                        'Casa Duna' => 'Una sala abierta con roble, lino y luz de poniente.',
                        'Estudio Loma' => 'Una biblioteca de nogal separa el rincón de trabajo del comedor.',
                        'Patio Nieve' => 'Cerámica artesanal y sombras vegetales en una terraza compacta.',
                    ]],
                    'Contacto' => ['contacto', 'Desde una estancia hasta una casa completa, cuéntanos qué espacio te gustaría transformar.'],
                ],
                'contacts' => ['email' => 'Platicar del proyecto'],
            ],
            'casa-trama' => [
                'name' => 'Casa Trama', 'industry' => 'Textiles para el hogar',
                'package' => 'catalogo', 'illustration' => 'portrait',
                'primary_color' => '#693c2d', 'accent_color' => '#f1d2b7',
                'description' => 'Fibras naturales para cada rincón.',
                'sections' => [
                    'Cojín Arcilla' => ['Algodón terracota con rombos tejidos en crudo.', 420, 'trama-1.webp'],
                    'Manta Nube' => ['Tejido crema con flecos para el pie de cama.', 890, 'trama-2.webp'],
                    'Camino Río' => ['Lino natural con líneas de color para la mesa.', 540, 'trama-3.webp'],
                    'Servilletas Salvia' => ['Juego de cuatro piezas de lino lavado.', 360, 'trama-4.webp'],
                    'Tapete Índigo' => ['Trama de rayas azules para espacios pequeños.', 1250, 'trama-5.webp'],
                    'Mural Nudo' => ['Macramé de algodón sobre una vara de madera.', 740, 'trama-6.webp'],
                    'Canasta Palma' => ['Cesta redonda con asas para guardar mantas.', 680, 'trama-7.webp'],
                    'Toallas Miel' => ['Juego de tres toallas de textura ligera.', 580, 'trama-8.webp'],
                ],
                'contacts' => [],
            ],
            'monte-claro-suministros' => [
                'name' => 'Monte Claro Suministros', 'industry' => 'Material de jardinería',
                'package' => 'catalogo', 'illustration' => 'abstract',
                'primary_color' => '#213f33', 'accent_color' => '#daebac',
                'description' => 'Todo empieza con una semilla.',
                'sections' => [
                    'Maceta Barro' => ['Terracota porosa para plantas de balcón.', 185, 'monte-1.webp'],
                    'Regadera Olivo' => ['Metal pintado con difusor de lluvia suave.', 390, 'monte-2.webp'],
                    'Guantes Roble' => ['Piel flexible con refuerzo en las palmas.', null, 'monte-3.webp'],
                    'Pala de trasplante' => ['Hoja estrecha de acero y mango de madera.', 155, 'monte-4.webp'],
                    'Tijeras de poda' => ['Corte de precisión para ramas finas.', 285, 'monte-5.webp'],
                    'Sustrato Huerto' => ['Mezcla para hortalizas en distintas presentaciones.', null, 'monte-6.webp'],
                    'Cordel de yute' => ['Fibra natural para sujetar tallos y guías.', 68, 'monte-7.webp'],
                    'Semillero Brote' => ['Bandeja reutilizable para germinación.', 120, 'monte-8.webp'],
                    'Tutores de bambú' => ['Varas de varias alturas para trepadoras.', null, 'monte-9.webp'],
                    'Piedra de río' => ['Cantos claros para senderos y macetones.', null, 'monte-10.webp'],
                ],
                'contacts' => [],
            ],
        ];
    }
}
