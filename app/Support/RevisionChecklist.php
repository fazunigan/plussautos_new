<?php

namespace App\Support;

/**
 * Pauta de la revisión precompra: 152 puntos en 7 secciones.
 *
 * Son los puntos del informe de referencia que usa el negocio (formato
 * Certifycar, revisión full), en su mismo orden, para que el inspector
 * reconozca la pauta y el cliente pueda comparar informes. Solo se quitó el
 * prefijo "Revisión" que llevaban todos: en el celular es ruido.
 *
 * Los marcados con "!" son puntos críticos de garantía: una falla ahí pesa
 * más que el resto y el informe la destaca.
 *
 * Las mediciones (espesor de pintura, neumáticos, batería, escáner) no son
 * puntos de esta lista: tienen campos propios en la revisión.
 */
final class RevisionChecklist
{
    /** @var array<string, array{label: string, intro: string, points: list<string>}> */
    private const SECTIONS = [
        'electrico' => [
            'label' => 'Sistema eléctrico y electrónico',
            'intro' => 'Escáner, partida, carga y alarma. Las lecturas de batería y alternador se anotan al final del paso.',
            'points' => [
                'Scanner (códigos de falla, almacenados, chequeo general a sistemas)',
                'Fusibles',
                'Motor de partida (varias partidas seguidas, 5 a 6)',
                'Carga batería',
                'Carga alternador',
                'Funcionamiento de alarma con sonido y con cierres',
            ],
        ],
        'motor' => [
            'label' => 'Motor',
            'intro' => 'Con el motor frío primero. Fugas, niveles, correas y ruidos.',
            'points' => [
                '!Ruidos golpe valvular o taquis',
                'Soporte motor visual y con presión',
                '!Golpeteo en inyectores en caso de ser diésel',
                '!Empaquetaduras (sin manipulación, motor sin abrir, juntas y pegamentos)',
                'Posibles ruidos o anomalías en compresor de AC',
                'Fugas de escape',
                'Nivel de coolant',
                'Nivel de aceite',
                'Escape (que no tire humo negro, blanco o azul)',
                'Nivel líquido hidráulico',
                'Correa de dirección',
                'Correa alternador',
                'Nivel de líquido de frenos',
                'Fuga de líquido de frenos',
                'Fuga de líquido hidráulico',
                'Fuga de líquido limpiaparabrisas',
                'Correa AC',
                '!Ruidos en distribución, si existe información de fecha y km',
                'Tapa de aceite libre de agua',
                '!Tapa de depósito de agua que no tenga aceite',
                'Fugas de aceite en empaquetadura de culata',
                'Fugas y óxido en tapa termostato',
                'Fugas de aceite en filtro de aceite',
                'Fugas de aceite en diferencial',
                '!Ruidos de golpeteo de motor',
                'Fugas de aceite en tapa de válvulas',
                'Fugas de aceite en retén de distribución',
                'Fugas de aceite en cárter',
                '!Fugas de aceite en retén de cola caja de cambios',
                'Fugas y óxido en sellos de agua de motor',
                'Fuga en mangueras de calefacción',
                'Fuga y óxido en tapa depósito de agua',
                'Fuga y óxido en tapa depósito radiador',
                'Fugas en mangueras de agua',
                'Fugas y óxido en radiador',
                'Fugas y óxido en carcasa termostato',
                'Fugas y óxido en bomba de agua',
                'Fugas de agua en radiador calefacción',
                'Fugas de agua en mangueras de radiador',
                '!Ruido rodamiento de empuje',
                '!Ruidos en caja de cambios',
                'Ruidos rodamientos varios',
                'Ruidos de chillidos en correas',
                'Ruidos en rodamiento de alternador',
                'Ruidos de fuga de escape',
                'Ruidos de bomba de agua',
                'Ruidos en bomba de dirección hidráulica',
                'Ruidos de fuga de aire',
            ],
        ],
        'suspension' => [
            'label' => 'Suspensión, tren delantero y frenos',
            'intro' => 'Con el auto levantado: juegos, bujes, fugas y frenos rueda por rueda. La medición de cada neumático va al final del paso.',
            'points' => [
                'Crucetas de cardán',
                'Cazoletas',
                'Desgaste de pastillas de freno',
                'Fuga de líquido de freno por flexibles',
                'Fuelles de caja de dirección',
                'Bandejas',
                'Terminales de dirección',
                'Fuelles de homocinética',
                'Cable sensor ABS',
                'Pasadores de cáliper de freno delanteros',
                'Espirales',
                'Cardán (mover para ver que no haya juego en el muñón)',
                'Zumbido en rodamientos de masa traseros',
                'Paquetes de resorte (que no estén quebrados ni tengan bujes rotos)',
                'Cardán corto cuando tiene transfer (mover que no haya juego)',
                'Amortiguadores (humedad y rebote)',
                'Pasadores de cáliper de freno traseros',
                'Cables de sensores de pastillas delanteros',
                'Bujes de bandejas',
                'Rótulas de bandejas',
                'Cables de sensores de pastillas traseros',
                'Fuga de líquido de freno por niples',
                'Discos de freno',
                'Visual neumáticos (desgaste parejo, roturas, grietas, clavos)',
                'Barras de torsión, sin fugas de aceite en diferencial trasero',
                'Zumbido en rodamientos de masa delanteros',
            ],
        ],
        'exterior' => [
            'label' => 'Exterior',
            'intro' => 'Panel por panel, con luz rasante. El espesor de pintura se anota al final del paso.',
            'points' => [
                'Parabrisas',
                'Latas',
                'Apertura, cierre y cuadratura de puertas',
                'VIN visual en chasis',
                'Alarma',
                'Molduras e insignias',
                'Espejos laterales',
                'Estado pintura',
                'Choques',
                'Dado de seguridad',
                'Ópticos y focos',
                'Antena eléctrica',
                'Vidrios de puertas',
            ],
        ],
        'general' => [
            'label' => 'General',
            'intro' => 'Documentación del vehículo.',
            'points' => [
                'Papeles al día',
            ],
        ],
        'interior' => [
            'label' => 'Interior',
            'intro' => 'Todo lo que se toca, se enciende o se mueve dentro del auto.',
            'points' => [
                'Estado llaves (controles y apertura)',
                'Arranque motor',
                'Luces y testigos del tablero apagados',
                'Vibración en ralentí (posibles bujías, bobina, cables)',
                'Botiquín',
                'Correderas asientos (manual o eléctrico)',
                'Cinturones de seguridad',
                'Neumático de repuesto',
                'Herramientas del auto',
                'Cámara de retroceso',
                'Sensores de acercamiento',
                'Eficacia freno de mano (4 a 6 dientes)',
                'Tapices',
                'Radio (USB, aux, CD y emisoras)',
                'Calefacción (que caliente)',
                'Enfriamiento AC',
                'Estado general interior',
                'Limpiaparabrisas',
                'Sapitos de agua delanteros y traseros',
                'Controles al volante',
                'Comandos de calefacción y AC',
                'Alzavidrios eléctricos',
                'Espejos eléctricos laterales',
                'Señalizadores',
                'Luces',
                'Cierre centralizado',
                'Bocina',
                'Kilometraje',
                'Pedal de aceleración (que acelere sin fallar)',
                'Capota eléctrica en caso de existir (cabrio)',
                'Sunroof',
                'Corte de embrague (muy arriba o muy abajo)',
                'Dureza en pedal de embrague',
                'Pedal de freno (que no se vaya a fondo)',
                'Ruidos de embrague',
                'Dirección (a tope, ruidos, vibración o golpes)',
                'Estado plásticos airbag (sin cortes ni roturas)',
            ],
        ],
        'ruta' => [
            'label' => 'Revisión en ruta',
            'intro' => 'Lo que solo aparece en movimiento. Anota primero cómo fue el recorrido.',
            'points' => [
                'Alineación',
                'Balanceo',
                '!Caja de cambios (que pasen sin problemas, sin asperezas ni ruidos)',
                'Embrague (que corte bien, sin ruidos de pedal o rodamiento, que no patine)',
                'Ruidos de dirección (bomba, homocinética, terminales, rodamientos de masa)',
                'Frenos (chillidos, raspado, crujido de balatas, zumbido, vibración, pedal esponjoso o largo)',
                'Temperatura motor (indicador en la mitad, sin luces de alta encendidas)',
                'Indicadores del tablero (odómetro, velocímetro, testigos, temperatura, presión de aceite, batería)',
                'Ruidos de escape (cascabeleo catalítico, escape suelto o soporte)',
                'Humo, en caso de que sea notorio',
                '!Motor (pérdida de potencia, golpeteo, tirones, se chupa o tiene explosiones)',
                'Velocidad crucero',
                'Sonidos de carrocería',
                'Eficacia de frenos (ABS o convencional)',
                'Funcionamiento de turbo (que cargue bien, sin ruido ni soplido)',
                'Cambios automáticos (según la velocidad, sin tirones al salir o bajar marchas)',
                'Ruidos de suspensión y tren delantero',
                'Cremallera de dirección (sin juego ni crujido)',
                'Funcionamiento de 4WD (manual y automática)',
                'Ruidos de crucetas, diferencial o cardán',
                'Ruidos de correas',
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

    /** @return list<string> etiquetas, sin la marca de punto crítico */
    public static function pointsFor(string $section): array
    {
        return array_map(fn (string $p) => ltrim($p, '!'), self::SECTIONS[$section]['points'] ?? []);
    }

    /** @return list<array{section: string, label: string, critical: bool, sort_order: int}> */
    public static function template(): array
    {
        $items = [];
        $order = 0;

        foreach (self::SECTIONS as $section => $data) {
            foreach ($data['points'] as $point) {
                $items[] = [
                    'section' => $section,
                    'label' => ltrim($point, '!'),
                    'critical' => str_starts_with($point, '!'),
                    'sort_order' => $order++,
                ];
            }
        }

        return $items;
    }

    public static function criticalCount(): int
    {
        return collect(self::template())->where('critical', true)->count();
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
