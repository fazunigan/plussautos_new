<?php

namespace App\Support;

/**
 * Pauta de la revisión precompra.
 *
 * Es más larga que la hoja de inspección del stock propio (InspectionChecklist)
 * porque es lo que el cliente paga: un auto ajeno, de un vendedor desconocido,
 * que hay que leer entero en una visita. Los puntos se agrupan como se recorre
 * el auto en la práctica: papeles, por fuera, por dentro, bajo el capó, por
 * debajo y en la calle. Así la toma en el celular sigue el orden físico.
 *
 * Las mediciones (espesor de pintura, profundidad de neumáticos, batería,
 * escáner) no son puntos de esta lista: tienen campos propios en la revisión.
 */
final class RevisionChecklist
{
    /** @var array<string, array{label: string, intro: string, points: list<string>}> */
    private const SECTIONS = [
        'documentacion' => [
            'label' => 'Documentación',
            'intro' => 'Que el auto sea el de los papeles y que los papeles estén limpios.',
            'points' => [
                'Padrón coincide con el vehículo',
                'VIN del chasis coincide con el padrón',
                'Número de motor coincide con el padrón',
                'Permiso de circulación vigente',
                'Revisión técnica y gases vigentes',
                'SOAP vigente',
                'Certificado de anotaciones sin prendas ni prohibiciones',
                'Sin encargo por robo',
                'Sin multas impagas (RMNP)',
                'Historial de mantenciones (libro o facturas)',
                'Campañas de llamado (recall) resueltas',
                'Kilometraje coherente con el desgaste y el historial',
            ],
        ],
        'carroceria' => [
            'label' => 'Carrocería',
            'intro' => 'Panel por panel, con luz rasante. Choques, repintes y descuadres.',
            'points' => [
                'Capó',
                'Techo',
                'Maleta o portalón',
                'Puertas lado izquierdo',
                'Puertas lado derecho',
                'Tapabarros delanteros',
                'Costados traseros',
                'Parachoques delantero',
                'Parachoques trasero',
                'Pisaderas y zócalos',
                'Ajuste y separación entre paneles',
                'Diferencias de tono de pintura',
                'Pernos de capó, tapabarros y bisagras sin manipular',
                'Óxido o corrosión visible',
                'Molduras, emblemas y manillas',
            ],
        ],
        'vidrios_luces' => [
            'label' => 'Vidrios y luces',
            'intro' => 'Trizaduras, grabado de patente y todas las luces encendidas.',
            'points' => [
                'Parabrisas (trizaduras e impactos)',
                'Vidrios laterales y luneta',
                'Patente grabada en los vidrios',
                'Plumillas y lavaparabrisas',
                'Focos delanteros (bajas y altas)',
                'Neblineros',
                'Luces traseras y de freno',
                'Intermitentes y balizas',
                'Luces de retroceso y de patente',
                'Espejos laterales (ajuste y abatimiento)',
            ],
        ],
        'interior' => [
            'label' => 'Interior y equipamiento',
            'intro' => 'Todo lo que se toca, se enciende o se mueve dentro del auto.',
            'points' => [
                'Asientos y tapicería',
                'Correderas y ajustes de asientos',
                'Cinturones de seguridad',
                'Techo interior',
                'Alfombras y humedad en el piso',
                'Olores (humedad, humo, quemado)',
                'Desgaste de volante, palanca y pedales',
                'Tablero sin testigos encendidos',
                'Instrumentos y computador de a bordo',
                'Testigo de airbag (SRS)',
                'Bocina',
                'Aire acondicionado',
                'Calefacción y desempañador',
                'Ventilador en todas sus velocidades',
                'Alzavidrios',
                'Cierre centralizado y control remoto',
                'Radio, pantalla y parlantes',
                'Cámara y sensores de retroceso',
                'Tomas USB y de 12 V',
                'Luces interiores',
                'Sunroof',
                'Freno de mano o de estacionamiento eléctrico',
                'Rueda de repuesto, gata y llave de ruedas',
                'Kit de seguridad (triángulos y chaleco)',
            ],
        ],
        'motor' => [
            'label' => 'Motor',
            'intro' => 'Con el motor frío primero. Fugas, ruidos, humo y lo que dice el aceite.',
            'points' => [
                'Partida en frío',
                'Ralentí estable',
                'Ruidos de motor (golpeteo, taqués, cadena)',
                'Color del humo de escape',
                'Fugas de aceite',
                'Fugas de refrigerante',
                'Tapa de aceite sin emulsión',
                'Estado y nivel del aceite',
                'Nivel de refrigerante',
                'Nivel de líquido de frenos',
                'Nivel de líquido de dirección',
                'Correa de accesorios',
                'Distribución (registro de cambio)',
                'Mangueras y abrazaderas',
                'Radiador y electroventilador',
                'Soportes de motor',
                'Filtro de aire',
                'Turbo',
                'Inyectores',
                'Sistema de escape y catalítico',
                'Batería y bornes',
                'Cableado sin empalmes ni intervenciones',
            ],
        ],
        'transmision' => [
            'label' => 'Transmisión',
            'intro' => 'Caja, embrague y tracción. Se confirma después en la prueba en ruta.',
            'points' => [
                'Cambios suaves y sin ruidos',
                'Embrague (corte, patinaje y ruido)',
                'Caja automática (cambios sin tirones)',
                'Fugas de caja y diferencial',
                'Homocinéticas y fuelles',
                'Cardán y crucetas',
                'Tracción 4x4 o AWD',
                'Reductora',
            ],
        ],
        'frenos' => [
            'label' => 'Frenos',
            'intro' => 'Discos, pastillas, líquido y cañerías, rueda por rueda.',
            'points' => [
                'Discos delanteros',
                'Pastillas delanteras',
                'Discos o tambores traseros',
                'Pastillas o balatas traseras',
                'Cálipers y pasadores',
                'Flexibles y cañerías sin fugas',
                'Pedal de freno (firmeza y recorrido)',
                'Sistema ABS',
            ],
        ],
        'suspension' => [
            'label' => 'Suspensión y dirección',
            'intro' => 'Con el auto levantado: juegos, bujes y fugas de amortiguador.',
            'points' => [
                'Amortiguadores delanteros',
                'Amortiguadores traseros',
                'Espirales, resortes o paquetes de hojas',
                'Bandejas y bujes',
                'Rótulas',
                'Terminales y axiales de dirección',
                'Fuelles de cremallera',
                'Cremallera o caja de dirección',
                'Asistencia de dirección',
                'Barra estabilizadora y bieletas',
                'Rodamientos de rueda',
                'Cazoletas',
            ],
        ],
        'neumaticos' => [
            'label' => 'Neumáticos y llantas',
            'intro' => 'La profundidad y la fecha de cada neumático se anotan aparte.',
            'points' => [
                'Desgaste parejo (sin desgaste por alineación)',
                'Sin cortes, globos ni parches',
                'Misma marca y medida por eje',
                'Llantas sin golpes ni fisuras',
                'Neumático de repuesto',
                'Llave de pernos de seguridad',
            ],
        ],
        'bajos' => [
            'label' => 'Bajos y chasis',
            'intro' => 'Lo que el vendedor no muestra: estructura, óxido y señales de inundación.',
            'points' => [
                'Largueros y chasis sin reparaciones',
                'Piso sin óxido ni perforaciones',
                'Protecciones y cubrecárter',
                'Sin señales de inundación',
                'Sin soldaduras ni cortes fuera de fábrica',
                'Estanque y cañerías de combustible',
            ],
        ],
        'ruta' => [
            'label' => 'Prueba en ruta',
            'intro' => 'En calle y, si se puede, en autopista. Lo que solo aparece en movimiento.',
            'points' => [
                'Aceleración y respuesta del motor',
                'Cambios en marcha',
                'Frenado recto, sin vibración ni ruidos',
                'Dirección centrada, sin tirar hacia un lado',
                'Sin vibraciones a velocidad',
                'Suspensión sin ruidos en irregularidades',
                'Sin ruidos de carrocería ni interiores',
                'Temperatura de motor estable',
                'Control crucero',
                'Sin testigos durante la marcha',
            ],
        ],
    ];

    /** @return array<string, string> clave => etiqueta, en el orden de la toma */
    public static function sections(): array
    {
        return array_map(fn (array $section) => $section['label'], self::SECTIONS);
    }

    public static function label(string $section): string
    {
        return self::SECTIONS[$section]['label'] ?? $section;
    }

    public static function intro(string $section): string
    {
        return self::SECTIONS[$section]['intro'] ?? '';
    }

    public static function order(string $section): int
    {
        $index = array_search($section, array_keys(self::SECTIONS), true);

        return $index === false ? PHP_INT_MAX : $index;
    }

    /** @return list<string> */
    public static function pointsFor(string $section): array
    {
        return self::SECTIONS[$section]['points'] ?? [];
    }

    /** @return list<array{section: string, label: string, sort_order: int}> */
    public static function template(): array
    {
        $items = [];
        $order = 0;

        foreach (self::SECTIONS as $section => $data) {
            foreach ($data['points'] as $label) {
                $items[] = ['section' => $section, 'label' => $label, 'sort_order' => $order++];
            }
        }

        return $items;
    }

    public static function totalPoints(): int
    {
        return array_sum(array_map(fn (array $section) => count($section['points']), self::SECTIONS));
    }

    /**
     * Paneles que se miden con el medidor de espesor, en el orden en que se
     * recorre el auto y con su lugar en el diagrama del informe.
     *
     * @return array<string, string>
     */
    public static function paintPanels(): array
    {
        return [
            'capo' => 'Capó',
            'techo' => 'Techo',
            'maleta' => 'Maleta',
            'tapabarro_di' => 'Tapabarro del. izq.',
            'puerta_di' => 'Puerta del. izq.',
            'puerta_ti' => 'Puerta tras. izq.',
            'costado_ti' => 'Costado tras. izq.',
            'tapabarro_dd' => 'Tapabarro del. der.',
            'puerta_dd' => 'Puerta del. der.',
            'puerta_td' => 'Puerta tras. der.',
            'costado_td' => 'Costado tras. der.',
        ];
    }

    /** @return array<string, string> */
    public static function tirePositions(): array
    {
        return [
            'di' => 'Delantero izquierdo',
            'dd' => 'Delantero derecho',
            'ti' => 'Trasero izquierdo',
            'td' => 'Trasero derecho',
            'repuesto' => 'Repuesto',
        ];
    }
}
