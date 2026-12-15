<?php
declare(strict_types=1);
date_default_timezone_set('America/Bogota');

const RUTA_SALAS = __DIR__ . '/salas_juego.json';
const RUTA_RANKING = __DIR__ . '/ranking_semanal.json';
const RUTA_VISTAS = __DIR__ . '/vistas_mensuales.json';
const RUTA_PROMO_PRINCIPAL = __DIR__ . '/promo.json';
const RUTA_PROMO_DATA = __DIR__ . '/data/promo.json';
const RUTA_PROMOCIONES_RESPALDO = __DIR__ . '/data/promociones.json';

const LINEAS_GANADORAS = [
    [0, 1, 2], [3, 4, 5], [6, 7, 8],
    [0, 3, 6], [1, 4, 7], [2, 5, 8],
    [0, 4, 8], [2, 4, 6],
];

const NOMBRES_JUEGO = [
    'triqui' => 'Triqui',
    'ahorcado' => 'Ahorcado',
    'ppt' => 'Piedra, Papel o Tijera',
    'dados' => 'Dados Duelo',
    'sopa' => 'Sopa de Letras (14x14)',
    'bloques' => 'Cascada de Bloques',
    'ajedrez' => 'Ajedrez',
];

const NOMBRES_MODO_TRIQUI = [
    'clasico' => 'Clásico (1 vs 1)',
    'infinito' => 'Reloj (2 min por bando)',
    'ia' => 'Vs IA',
];

const REGLAS_MODO_TRIQUI = [
    'clasico' => 'Clásico: dos jugadores alternan X y 0 en tablero 3x3. Quien abre rota en cada ronda.',
    'infinito' => 'Reloj: cada bando tiene 2 minutos de reloj activo y al terminar su turno se alterna quién abre la siguiente ronda.',
    'ia' => 'Vs IA: juegas contra la IA y en cada ronda se alterna quién abre la partida (Jugador o IA).',
];

const BANCO_PALABRAS_AHORCADO = [
    ['palabra' => 'INGENIERIA', 'pista' => 'Diseño, análisis y solución de sistemas reales'],
    ['palabra' => 'LOGICA', 'pista' => 'Razonamiento válido y estructura'],
    ['palabra' => 'ALGORITMO', 'pista' => 'Secuencia precisa de pasos'],
    ['palabra' => 'ESTRATEGIA', 'pista' => 'Plan de acción a mediano o largo plazo'],
    ['palabra' => 'CONSTANCIA', 'pista' => 'Disciplina sostenida en el tiempo'],
    ['palabra' => 'PERSPECTIVA', 'pista' => 'Ángulo desde el que se observa algo'],
    ['palabra' => 'EQUILIBRIO', 'pista' => 'Balance entre fuerzas opuestas'],
    ['palabra' => 'PRECISION', 'pista' => 'Exactitud y cero improvisación'],
    ['palabra' => 'DINAMICA', 'pista' => 'Movimiento, cambio e interacción'],
    ['palabra' => 'RESISTENCIA', 'pista' => 'Capacidad de sostener el esfuerzo'],
];

const SOPA_FILAS = [
    'ALGORITMOSABER',
    'LOGICAANALISIS',
    'DATOSESTRUCTUR',
    'RUTATURNOJUEGO',
    'VALORESMETRICA',
    'TORNEORONDAIA1',
    'PIEZASREYTORRE',
    'TABLEROAJEDREZ',
    'DADOSLANZAR654',
    'CASCADABLOQUES',
    'LETRASSOPACRUZ',
    'RANKINGSEMANAL',
    'SALAENLINEA123',
    'VICTORIAEMPATE',
];

const SOPA_PALABRAS = [
    'ALGORITMO',
    'LOGICA',
    'ANALISIS',
    'DATOS',
    'RUTA',
    'TURNO',
    'TORNEO',
    'AJEDREZ',
    'DADOS',
    'BLOQUES',
    'SOPA',
    'RANKING',
];

function limpiarUid(string $raw): string
{
    $hex = strtolower(preg_replace('/[^a-f0-9]/i', '', $raw) ?? '');
    if (strlen($hex) >= 16) {
        return substr($hex, 0, 24);
    }
    return '';
}

function normalizarApodo(string $raw): string
{
    $limpio = trim(preg_replace('/[\x00-\x1F\x7F]+/u', '', $raw) ?? '');
    if ($limpio === '') {
        return 'Jugador';
    }
    if (function_exists('mb_substr')) {
        return mb_substr($limpio, 0, 20, 'UTF-8');
    }
    return substr($limpio, 0, 20);
}

function normalizarCodigoSala(string $raw): string
{
    $cod = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $raw) ?? '');
    return substr($cod, 0, 8);
}

function generarCodigoSala(): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < 5; $i++) {
        $out .= $chars[random_int(0, strlen($chars) - 1)];
    }
    return $out;
}

function leerJsonSeguro(string $ruta, array $default): array
{
    if (!is_file($ruta)) {
        return $default;
    }
    $fp = @fopen($ruta, 'rb');
    if ($fp === false) {
        return $default;
    }
    @flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    @flock($fp, LOCK_UN);
    @fclose($fp);

    if (!is_string($raw) || trim($raw) === '') {
        return $default;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

function guardarJsonAtomico(string $ruta, array $data): void
{
    $dir = dirname($ruta);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $tmp = $ruta . '.tmp.' . getmypid() . '.' . random_int(1000, 9999);
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    if ($json === false) {
        return;
    }
    $fp = @fopen($tmp, 'wb');
    if ($fp === false) {
        return;
    }
    @flock($fp, LOCK_EX);
    @fwrite($fp, $json);
    @fflush($fp);
    @flock($fp, LOCK_UN);
    @fclose($fp);
    @rename($tmp, $ruta);
}

function claveSemanaActual(): string
{
    $dt = new DateTimeImmutable('now');
    return $dt->format('o-\WW');
}

function obtenerRankingOrdenado(array $rankingData): array
{
    $jugadores = $rankingData['jugadores'] ?? [];
    if (!is_array($jugadores)) {
        $jugadores = [];
    }
    $lista = [];
    foreach ($jugadores as $uid => $info) {
        if (!is_array($info)) {
            continue;
        }
        $pts = (int) ($info['puntos'] ?? 0);
        $vic = (int) ($info['victorias'] ?? 0);
        if ($pts <= 0 && $vic <= 0) {
            continue;
        }
        $lista[] = [
            'uid' => (string) $uid,
            'apodo' => normalizarApodo((string) ($info['apodo'] ?? 'Jugador')),
            'puntos' => $pts,
            'victorias' => $vic,
        ];
    }
    usort($lista, static function (array $a, array $b): int {
        if ($b['puntos'] !== $a['puntos']) {
            return $b['puntos'] <=> $a['puntos'];
        }
        if ($b['victorias'] !== $a['victorias']) {
            return $b['victorias'] <=> $a['victorias'];
        }
        return strcmp($a['apodo'], $b['apodo']);
    });
    return array_slice($lista, 0, 10);
}

function sumarPuntosRanking(string $uid, string $apodo, int $puntos, bool $victoria = false): array
{
    $uidLimpio = limpiarUid($uid);
    $semana = claveSemanaActual();
    $data = leerJsonSeguro(RUTA_RANKING, ['semana' => $semana, 'jugadores' => []]);
    if ($uidLimpio === '' || $puntos <= 0) {
        return obtenerRankingOrdenado($data);
    }
    if (($data['semana'] ?? '') !== $semana) {
        $data = ['semana' => $semana, 'jugadores' => []];
    }
    $actual = $data['jugadores'][$uidLimpio] ?? [
        'apodo' => normalizarApodo($apodo),
        'puntos' => 0,
        'victorias' => 0,
    ];
    $actual['apodo'] = normalizarApodo($apodo);
    $actual['puntos'] = (int) ($actual['puntos'] ?? 0) + $puntos;
    if ($victoria) {
        $actual['victorias'] = (int) ($actual['victorias'] ?? 0) + 1;
    }
    $data['jugadores'][$uidLimpio] = $actual;
    guardarJsonAtomico(RUTA_RANKING, $data);
    return obtenerRankingOrdenado($data);
}

function registrarVistaDiariaUnica(string $uid): array
{
    $dt = new DateTimeImmutable('now');
    $hoy = $dt->format('Y-m-d');
    $mesActual = $dt->format('Y-m');
    $mesAnterior = $dt->modify('first day of last month')->format('Y-m');

    $data = leerJsonSeguro(RUTA_VISTAS, [
        'meses' => [],
        'diarias' => [],
        'visitantes_dia' => [],
    ]);
    $meses = is_array($data['meses'] ?? null) ? $data['meses'] : [];
    $diarias = is_array($data['diarias'] ?? null) ? $data['diarias'] : [];
    $visitantesDia = is_array($data['visitantes_dia'] ?? null) ? $data['visitantes_dia'] : [];

    foreach (array_keys($visitantesDia) as $diaClave) {
        if ($diaClave !== $hoy) {
            unset($visitantesDia[$diaClave]);
        }
    }

    $uidLimpio = limpiarUid($uid);
    $visitanteClave = $uidLimpio !== ''
        ? $uidLimpio
        : hash('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? 'anon') . '|' . (string) ($_SERVER['HTTP_USER_AGENT'] ?? ''));

    $diaActualLista = is_array($visitantesDia[$hoy] ?? null) ? $visitantesDia[$hoy] : [];
    $yaContoHoy = in_array($visitanteClave, $diaActualLista, true);

    if (!$yaContoHoy) {
        $diaActualLista[] = $visitanteClave;
        $visitantesDia[$hoy] = $diaActualLista;
        $diarias[$hoy] = (int) ($diarias[$hoy] ?? 0) + 1;
        $meses[$mesActual] = (int) ($meses[$mesActual] ?? 0) + 1;

        $data['meses'] = $meses;
        $data['diarias'] = $diarias;
        $data['visitantes_dia'] = $visitantesDia;
        guardarJsonAtomico(RUTA_VISTAS, $data);
    }

    return [
        'actual' => (int) ($meses[$mesActual] ?? 0),
        'anterior' => (int) ($meses[$mesAnterior] ?? 0),
        'hoy' => (int) ($diarias[$hoy] ?? 0),
        'contada_ahora' => !$yaContoHoy,
    ];
}

function formatearComparativaMensual(array $v): string
{
    $act = (int) ($v['actual'] ?? 0);
    $ant = (int) ($v['anterior'] ?? 0);
    $hoy = (int) ($v['hoy'] ?? 0);
    $base = number_format($act) . ' mes (' . number_format($hoy) . ' hoy)';
    if ($ant <= 0) {
        return $base;
    }
    $diff = (($act - $ant) / $ant) * 100;
    $signo = $diff >= 0 ? '+' : '';
    return $base . ' · ' . $signo . number_format($diff, 1) . '% vs mes ant.';
}

function obtenerTemaDiarioYClima(): array
{
    $hora = (int) (new DateTimeImmutable('now'))->format('G');
    if ($hora >= 5 && $hora < 12) {
        $franja = 'Mañana';
        $nombre = 'Brisa Clara';
        $clima = ['etiqueta' => 'Despejado', 'clase' => 'clima-despejado'];
    } elseif ($hora >= 12 && $hora < 18) {
        $franja = 'Tarde';
        $nombre = 'Sol Dorado';
        $clima = ['etiqueta' => 'Brisa cálida', 'clase' => 'clima-soleado'];
    } elseif ($hora >= 18 && $hora < 22) {
        $franja = 'Atardecer';
        $nombre = 'Ocaso Violeta';
        $clima = ['etiqueta' => 'Bruma suave', 'clase' => 'clima-bruma'];
    } else {
        $franja = 'Noche';
        $nombre = 'Luciérnaga Profunda';
        $clima = ['etiqueta' => 'Sereno nocturno', 'clase' => 'clima-noche'];
    }
    return [
        'franja' => $franja,
        'nombre' => $nombre,
        'climaInfo' => $clima,
        'bodyClass' => $clima['clase'],
    ];
}

function resolverRutaPromoJson(): string
{
    if (is_file(RUTA_PROMO_PRINCIPAL)) {
        return RUTA_PROMO_PRINCIPAL;
    }
    if (is_file(RUTA_PROMO_DATA)) {
        return RUTA_PROMO_DATA;
    }
    if (is_file(RUTA_PROMOCIONES_RESPALDO)) {
        return RUTA_PROMOCIONES_RESPALDO;
    }
    return RUTA_PROMO_PRINCIPAL;
}

function cargarPromocionesYDirectorio(): array
{
    $rutaActiva = resolverRutaPromoJson();
    $rawData = leerJsonSeguro($rutaActiva, ['directorio' => [], 'promociones' => [], 'ads' => []]);

    $directorioLimpias = [];
    $fuenteDir = is_array($rawData['directorio'] ?? null) ? $rawData['directorio'] : [];
    foreach ($fuenteDir as $item) {
        if (!is_array($item)) {
            continue;
        }
        $nom = trim((string) ($item['nombre'] ?? ''));
        $cat = trim((string) ($item['categoria'] ?? ''));
        $dir = trim((string) ($item['direccion'] ?? ''));
        $tel = trim((string) ($item['telefono'] ?? ''));
        $url = trim((string) ($item['enlace'] ?? $item['url'] ?? ''));

        if ($nom === '' && $cat === '' && $dir === '' && $tel === '' && $url === '') {
            continue;
        }
        $directorioLimpias[] = [
            'nombre' => $nom !== '' ? $nom : 'Espacio destacado',
            'categoria' => $cat,
            'direccion' => $dir,
            'telefono' => $tel,
            'enlace' => $url,
        ];
    }

    $promosLimpias = [];
    $fuentesPromo = [];
    if (is_array($rawData['promociones'] ?? null)) {
        $fuentesPromo = array_merge($fuentesPromo, $rawData['promociones']);
    }
    if (is_array($rawData['ads'] ?? null)) {
        $fuentesPromo = array_merge($fuentesPromo, $rawData['ads']);
    }

    foreach ($fuentesPromo as $p) {
        if (!is_array($p)) {
            continue;
        }
        $ins = trim((string) ($p['insignia'] ?? $p['etiqueta'] ?? ''));
        $sub = trim((string) ($p['subtitulo'] ?? ''));
        $tit = trim((string) ($p['titulo'] ?? ''));
        $txt = trim((string) ($p['texto'] ?? $p['descripcion'] ?? ''));
        $url = trim((string) ($p['url'] ?? $p['enlace'] ?? ''));
        $cta = trim((string) ($p['boton'] ?? $p['cta'] ?? ''));
        $vid = trim((string) ($p['video'] ?? ''));
        $vidNombre = trim((string) ($p['nombre_video'] ?? $p['video_titulo'] ?? 'Video promocional'));

        $mediaItems = [];
        if (is_array($p['imagenes'] ?? null)) {
            foreach ($p['imagenes'] as $idx => $im) {
                if (is_array($im)) {
                    $srcIm = trim((string) ($im['url'] ?? $im['src'] ?? $im['imagen'] ?? ''));
                    $nomIm = trim((string) ($im['nombre'] ?? $im['titulo'] ?? ('Imagen ' . ($idx + 1))));
                    if ($srcIm !== '') {
                        $mediaItems[] = ['src' => $srcIm, 'nombre' => $nomIm !== '' ? $nomIm : ('Imagen ' . ($idx + 1))];
                    }
                } elseif (is_string($im) && trim($im) !== '') {
                    $mediaItems[] = ['src' => trim($im), 'nombre' => 'Imagen ' . ($idx + 1)];
                }
            }
        }
        $imgSingle = trim((string) ($p['imagen'] ?? ''));
        $imgNombreSingle = trim((string) ($p['nombre_imagen'] ?? $p['imagen_titulo'] ?? 'Imagen'));
        if ($imgSingle !== '') {
            $yaExiste = false;
            foreach ($mediaItems as $m) {
                if ($m['src'] === $imgSingle) {
                    $yaExiste = true;
                    break;
                }
            }
            if (!$yaExiste) {
                array_unshift($mediaItems, ['src' => $imgSingle, 'nombre' => $imgNombreSingle !== '' ? $imgNombreSingle : 'Imagen']);
            }
        }

        $tieneContenido = ($ins !== '' || $sub !== '' || $tit !== '' || $txt !== '' || $url !== '' || $vid !== '' || !empty($mediaItems));
        if (!$tieneContenido) {
            continue;
        }

        $promosLimpias[] = [
            'insignia' => $ins,
            'subtitulo' => $sub,
            'titulo' => $tit,
            'texto' => $txt,
            'url' => $url,
            'boton' => $cta,
            'media_items' => $mediaItems,
            'video' => $vid,
            'video_nombre' => $vidNombre !== '' ? $vidNombre : 'Video promocional',
        ];
    }

    return [
        'directorio' => $directorioLimpias,
        'promociones' => $promosLimpias,
    ];
}

function tableroAjedrezInicial(): array
{
    return [
        ['r', 'n', 'b', 'q', 'k', 'b', 'n', 'r'],
        ['p', 'p', 'p', 'p', 'p', 'p', 'p', 'p'],
        ['', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', ''],
        ['', '', '', '', '', '', '', ''],
        ['P', 'P', 'P', 'P', 'P', 'P', 'P', 'P'],
        ['R', 'N', 'B', 'Q', 'K', 'B', 'N', 'R'],
    ];
}

function crearEstadoSala(string $codigo, string $uid, string $apodo, string $juego = 'triqui', string $modo = 'clasico'): array
{
    $juegoValido = array_key_exists($juego, NOMBRES_JUEGO) ? $juego : 'triqui';
    $modoTriqui = ($juegoValido === 'triqui' && in_array($modo, ['clasico', 'infinito', 'ia'], true)) ? $modo : 'clasico';
    $ap = normalizarApodo($apodo);
    $now = time();

    return [
        'codigo' => $codigo,
        'rev' => 1,
        'actualizado_en' => $now,
        'juego' => $juegoValido,
        'modo' => $modoTriqui,
        'dificultad' => 'dificil',
        'quien_abre' => 'J1',
        'turno' => 'J1',
        'marcas' => ['', '', '', '', '', '', '', '', ''],
        'ganador' => '',
        'empate' => false,
        'linea' => [],
        'mensaje_final' => '',
        'puntos_x' => 0,
        'puntos_o' => 0,
        'empates' => 0,
        'reloj_x' => 120,
        'reloj_o' => 120,
        'ultimo_tick' => $now,
        'j1_uid' => $uid,
        'j2_uid' => '',
        'triqui_ap1' => $ap,
        'triqui_ap2' => ($juegoValido === 'triqui' && $modoTriqui === 'ia') ? 'IA (Difícil)' : 'Jugador 2',
        'apuesta' => '',
        'racha' => ['quien' => '', 'num' => 0],
        'historial' => ['Sala ' . $codigo . ' creada por ' . $ap . ' (' . (NOMBRES_JUEGO[$juegoValido] ?? 'Triqui') . ').'],
        'ahorcado' => [
            'estado' => 'vacio',
            'ronda' => 0,
            'palabra' => '',
            'pista' => '',
            'autor' => '',
            'autor_uid' => '',
            'letras' => [],
            'errores' => 0,
            'ganador' => '',
        ],
        'ppt' => [
            'ia_activa' => ($juegoValido === 'ppt' && $modo === 'ia'),
            'ronda' => 1,
            'quien_abre' => 'J1',
            'j1_uid' => '',
            'j2_uid' => '',
            'ap1' => 'Jugador 1',
            'ap2' => ($juegoValido === 'ppt' && $modo === 'ia') ? 'IA' : 'Jugador 2',
            'j1_jugada' => '',
            'j2_jugada' => '',
            'p1' => 0,
            'p2' => 0,
            'empates' => 0,
            'resultado' => '',
        ],
        'dados' => [
            'ia_activa' => ($juegoValido === 'dados' && $modo === 'ia'),
            'ronda' => 1,
            'quien_abre' => 'J1',
            'turno' => 'J1',
            'j1_uid' => '',
            'j2_uid' => '',
            'ap1' => 'Jugador 1',
            'ap2' => ($juegoValido === 'dados' && $modo === 'ia') ? 'IA' : 'Jugador 2',
            'd1_a' => 1,
            'd1_b' => 1,
            'd2_a' => 1,
            'd2_b' => 1,
            'tirada1' => 0,
            'tirada2' => 0,
            'p1' => 0,
            'p2' => 0,
            'empates' => 0,
            'resultado' => '',
        ],
        'sopa' => [
            'modo' => ($juegoValido === 'sopa' && $modo === 'ia') ? 'multi' : 'solo',
            'ronda' => 1,
            'encontradas' => [],
            'jugadores' => [],
            'turno_idx' => 0,
        ],
        'bloques' => [
            'lineas' => 0,
            'puntos_sala' => 0,
        ],
        'ajedrez' => [
            'modo' => ($juegoValido === 'ajedrez' && $modo === 'ia') ? 'ia' : '1v1',
            'partidas' => 1,
            'quien_abre' => 'J1',
            'turno' => 'W',
            'j1_uid' => '',
            'j2_uid' => '',
            'ap1' => 'Jugador 1',
            'ap2' => ($juegoValido === 'ajedrez' && $modo === 'ia') ? 'IA' : 'Jugador 2',
            'tablero' => tableroAjedrezInicial(),
            'derechos' => ['WK' => true, 'WQ' => true, 'BK' => true, 'BQ' => true],
            'movimientos' => 0,
            'ultimo_mov' => null,
            'ultimo_txt' => '—',
            'fin_estado' => '',
            'ganador_bando' => '',
        ],
    ];
}

function tocarSala(array &$sala): void
{
    $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
    $sala['actualizado_en'] = time();
}

function agregarHistorial(array &$sala, string $texto): void
{
    if (!is_array($sala['historial'] ?? null)) {
        $sala['historial'] = [];
    }
    $sala['historial'][] = $texto;
    if (count($sala['historial']) > 30) {
        $sala['historial'] = array_slice($sala['historial'], -30);
    }
    tocarSala($sala);
}

function alternarBando(string $bando): string
{
    return $bando === 'J2' ? 'J1' : 'J2';
}

function verificarTriquiTablero(array $marcas): array
{
    foreach (LINEAS_GANADORAS as $lin) {
        [$a, $b, $c] = $lin;
        $m = $marcas[$a] ?? '';
        if ($m !== '' && $m === ($marcas[$b] ?? '') && $m === ($marcas[$c] ?? '')) {
            return ['ganador' => $m, 'linea' => $lin];
        }
    }
    $lleno = true;
    for ($i = 0; $i < 9; $i++) {
        if (($marcas[$i] ?? '') === '') {
            $lleno = false;
            break;
        }
    }
    return ['ganador' => '', 'empate' => $lleno, 'linea' => []];
}

function prepararNuevaRondaTriqui(array &$sala, bool $rotarApertura = true): void
{
    $modo = (string) ($sala['modo'] ?? 'clasico');
    if ($modo === 'decision') {
        $modo = 'clasico';
        $sala['modo'] = 'clasico';
    }
    $anteriorAbre = ($sala['quien_abre'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
    $nuevoAbre = $rotarApertura ? alternarBando($anteriorAbre) : $anteriorAbre;
    $sala['quien_abre'] = $nuevoAbre;
    $sala['turno'] = $nuevoAbre;
    $sala['marcas'] = ['', '', '', '', '', '', '', '', ''];
    $sala['ganador'] = '';
    $sala['empate'] = false;
    $sala['linea'] = [];
    $sala['mensaje_final'] = '';
    $sala['reloj_x'] = 120;
    $sala['reloj_o'] = 120;
    $sala['ultimo_tick'] = time();
    if ($modo === 'ia') {
        $dif = ($sala['dificultad'] ?? 'dificil') === 'normal' ? 'Normal' : 'Difícil';
        $sala['triqui_ap2'] = 'IA (' . $dif . ')';
    }
}

function avanzarRelojInfinito(array &$sala): bool
{
    if (($sala['juego'] ?? 'triqui') !== 'triqui') {
        return false;
    }
    if (($sala['modo'] ?? 'clasico') !== 'infinito') {
        $sala['ultimo_tick'] = time();
        return false;
    }
    if (!empty($sala['ganador']) || !empty($sala['empate'])) {
        $sala['ultimo_tick'] = time();
        return false;
    }
    $now = time();
    $prev = (int) ($sala['ultimo_tick'] ?? $now);
    $delta = max(0, min(60, $now - $prev));
    $sala['ultimo_tick'] = $now;
    if ($delta <= 0) {
        return false;
    }
    $turno = ($sala['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
    if ($turno === 'J1') {
        $sala['reloj_x'] = max(0, (int) ($sala['reloj_x'] ?? 120) - $delta);
        if ((int) $sala['reloj_x'] <= 0) {
            $sala['ganador'] = '0';
            $sala['mensaje_final'] = 'Se agotó el reloj de X. Gana ' . ($sala['triqui_ap2'] ?? 'Jugador 2') . ' (0).';
            $sala['puntos_o'] = (int) ($sala['puntos_o'] ?? 0) + 1;
            agregarHistorial($sala, $sala['mensaje_final']);
            return true;
        }
    } else {
        $sala['reloj_o'] = max(0, (int) ($sala['reloj_o'] ?? 120) - $delta);
        if ((int) $sala['reloj_o'] <= 0) {
            $sala['ganador'] = 'X';
            $sala['mensaje_final'] = 'Se agotó el reloj de 0. Gana ' . ($sala['triqui_ap1'] ?? 'Jugador 1') . ' (X).';
            $sala['puntos_x'] = (int) ($sala['puntos_x'] ?? 0) + 1;
            agregarHistorial($sala, $sala['mensaje_final']);
            return true;
        }
    }
    return false;
}

function resolverFinTriqui(array &$sala, string $ganadorFicha, bool $empate, array $linea = []): void
{
    if ($ganadorFicha !== '') {
        $sala['ganador'] = $ganadorFicha;
        $sala['linea'] = $linea;
        if ($ganadorFicha === 'X') {
            $sala['puntos_x'] = (int) ($sala['puntos_x'] ?? 0) + 1;
            $nomGan = (string) ($sala['triqui_ap1'] ?? 'Jugador 1');
            $sala['mensaje_final'] = '¡Victoria de ' . $nomGan . ' (X)!';
            if (!empty($sala['j1_uid'])) {
                sumarPuntosRanking((string) $sala['j1_uid'], $nomGan, 15, true);
            }
        } else {
            $sala['puntos_o'] = (int) ($sala['puntos_o'] ?? 0) + 1;
            $nomGan = (string) ($sala['triqui_ap2'] ?? 'Jugador 2');
            $sala['mensaje_final'] = '¡Victoria de ' . $nomGan . ' (0)!';
            $esIa = (($sala['modo'] ?? '') === 'ia') && empty($sala['j2_uid']);
            if (!$esIa && !empty($sala['j2_uid'])) {
                sumarPuntosRanking((string) $sala['j2_uid'], $nomGan, 15, true);
            }
        }
        $prevR = $sala['racha'] ?? ['quien' => '', 'num' => 0];
        if (($prevR['quien'] ?? '') === $nomGan) {
            $sala['racha'] = ['quien' => $nomGan, 'num' => (int) ($prevR['num'] ?? 0) + 1];
        } else {
            $sala['racha'] = ['quien' => $nomGan, 'num' => 1];
        }
        agregarHistorial($sala, $sala['mensaje_final']);
    } elseif ($empate) {
        $sala['empate'] = true;
        $sala['empates'] = (int) ($sala['empates'] ?? 0) + 1;
        $sala['mensaje_final'] = 'Ronda empatada en Triqui.';
        $sala['racha'] = ['quien' => '', 'num' => 0];
        agregarHistorial($sala, $sala['mensaje_final']);
    }
}

function minimaxTriqui(array $marcas, bool $turnoIa, int $profundidad): int
{
    $chk = verificarTriquiTablero($marcas);
    if (($chk['ganador'] ?? '') === '0') {
        return 10 - $profundidad;
    }
    if (($chk['ganador'] ?? '') === 'X') {
        return $profundidad - 10;
    }
    if (!empty($chk['empate'])) {
        return 0;
    }
    if ($turnoIa) {
        $mejor = -100;
        for ($i = 0; $i < 9; $i++) {
            if (($marcas[$i] ?? '') === '') {
                $marcas[$i] = '0';
                $val = minimaxTriqui($marcas, false, $profundidad + 1);
                $marcas[$i] = '';
                if ($val > $mejor) {
                    $mejor = $val;
                }
            }
        }
        return $mejor;
    }
    $peor = 100;
    for ($i = 0; $i < 9; $i++) {
        if (($marcas[$i] ?? '') === '') {
            $marcas[$i] = 'X';
            $val = minimaxTriqui($marcas, true, $profundidad + 1);
            $marcas[$i] = '';
            if ($val < $peor) {
                $peor = $val;
            }
        }
    }
    return $peor;
}

function elegirCeldaIaTriqui(array $marcas, string $dificultad): int
{
    $libres = [];
    for ($i = 0; $i < 9; $i++) {
        if (($marcas[$i] ?? '') === '') {
            $libres[] = $i;
        }
    }
    if (empty($libres)) {
        return -1;
    }
    foreach ($libres as $idx) {
        $copia = $marcas;
        $copia[$idx] = '0';
        $chk = verificarTriquiTablero($copia);
        if (($chk['ganador'] ?? '') === '0') {
            return $idx;
        }
    }
    foreach ($libres as $idx) {
        $copia = $marcas;
        $copia[$idx] = 'X';
        $chk = verificarTriquiTablero($copia);
        if (($chk['ganador'] ?? '') === 'X') {
            return $idx;
        }
    }
    if ($dificultad === 'normal' && random_int(1, 100) <= 45) {
        return $libres[random_int(0, count($libres) - 1)];
    }
    $mejorIdx = $libres[0];
    $mejorPuntaje = -1000;
    foreach ($libres as $idx) {
        $copia = $marcas;
        $copia[$idx] = '0';
        $punt = minimaxTriqui($copia, false, 0);
        if ($punt > $mejorPuntaje) {
            $mejorPuntaje = $punt;
            $mejorIdx = $idx;
        }
    }
    return $mejorIdx;
}

function ejecutarMovimientoIaTriqui(array &$sala): void
{
    if (($sala['juego'] ?? '') !== 'triqui' || ($sala['modo'] ?? '') !== 'ia') {
        return;
    }
    if (!empty($sala['ganador']) || !empty($sala['empate'])) {
        return;
    }
    if (($sala['turno'] ?? 'J1') !== 'J2') {
        return;
    }
    $dif = ($sala['dificultad'] ?? 'dificil') === 'normal' ? 'normal' : 'dificil';
    $celda = elegirCeldaIaTriqui($sala['marcas'] ?? [], $dif);
    if ($celda < 0) {
        return;
    }
    $sala['marcas'][$celda] = '0';
    $sala['turno'] = 'J1';
    $chk = verificarTriquiTablero($sala['marcas']);
    if (($chk['ganador'] ?? '') !== '') {
        resolverFinTriqui($sala, (string) $chk['ganador'], false, $chk['linea'] ?? []);
    } elseif (!empty($chk['empate'])) {
        resolverFinTriqui($sala, '', true, []);
    } else {
        tocarSala($sala);
    }
}

function normalizarPalabraAhorcado(string $raw): string
{
    $map = [
        'Á' => 'A', 'À' => 'A', 'Ä' => 'A', 'Â' => 'A',
        'É' => 'E', 'È' => 'E', 'Ë' => 'E', 'Ê' => 'E',
        'Í' => 'I', 'Ì' => 'I', 'Ï' => 'I', 'Î' => 'I',
        'Ó' => 'O', 'Ò' => 'O', 'Ö' => 'O', 'Ô' => 'O',
        'Ú' => 'U', 'Ù' => 'U', 'Ü' => 'U', 'Û' => 'U',
    ];
    $up = function_exists('mb_strtoupper') ? mb_strtoupper(trim($raw), 'UTF-8') : strtoupper(trim($raw));
    $up = strtr($up, $map);
    $limpia = preg_replace('/[^A-ZÑ ]/u', '', $up) ?? '';
    return preg_replace('/\s+/u', ' ', trim($limpia)) ?? '';
}

function construirDisplayAhorcado(string $palabra, array $letras): array
{
    $out = [];
    $len = function_exists('mb_strlen') ? mb_strlen($palabra, 'UTF-8') : strlen($palabra);
    for ($i = 0; $i < $len; $i++) {
        $ch = function_exists('mb_substr') ? mb_substr($palabra, $i, 1, 'UTF-8') : substr($palabra, $i, 1);
        if ($ch === ' ') {
            $out[] = ' ';
        } elseif (in_array($ch, $letras, true)) {
            $out[] = $ch;
        } else {
            $out[] = '_';
        }
    }
    return $out;
}

function ajEsBlanca(string $p): bool
{
    return $p !== '' && strtoupper($p) === $p;
}

function ajEsNegra(string $p): bool
{
    return $p !== '' && strtolower($p) === $p;
}

function ajCaminoLibre(array $b, int $r1, int $c1, int $r2, int $c2): bool
{
    $dr = $r2 <=> $r1;
    $dc = $c2 <=> $c1;
    $r = $r1 + $dr;
    $c = $c1 + $dc;
    while ($r !== $r2 || $c !== $c2) {
        if (($b[$r][$c] ?? '') !== '') {
            return false;
        }
        $r += $dr;
        $c += $dc;
    }
    return true;
}

function ajCasillaAtacada(array $b, int $tr, int $tc, string $bandoAtacante): bool
{
    $atacBlanco = $bandoAtacante === 'W';
    for ($r = 0; $r < 8; $r++) {
        for ($c = 0; $c < 8; $c++) {
            $p = (string) ($b[$r][$c] ?? '');
            if ($p === '') {
                continue;
            }
            if ($atacBlanco && !ajEsBlanca($p)) {
                continue;
            }
            if (!$atacBlanco && !ajEsNegra($p)) {
                continue;
            }
            $tipo = strtoupper($p);
            $dr = $tr - $r;
            $dc = $tc - $c;
            $adr = abs($dr);
            $adc = abs($dc);
            if ($tipo === 'P') {
                $dir = $atacBlanco ? -1 : 1;
                if ($dr === $dir && $adc === 1) {
                    return true;
                }
            } elseif ($tipo === 'N') {
                if (($adr === 2 && $adc === 1) || ($adr === 1 && $adc === 2)) {
                    return true;
                }
            } elseif ($tipo === 'B') {
                if ($adr === $adc && $adr > 0 && ajCaminoLibre($b, $r, $c, $tr, $tc)) {
                    return true;
                }
            } elseif ($tipo === 'R') {
                if (($dr === 0 || $dc === 0) && ($adr + $adc) > 0 && ajCaminoLibre($b, $r, $c, $tr, $tc)) {
                    return true;
                }
            } elseif ($tipo === 'Q') {
                if (($dr === 0 || $dc === 0 || $adr === $adc) && ($adr + $adc) > 0 && ajCaminoLibre($b, $r, $c, $tr, $tc)) {
                    return true;
                }
            } elseif ($tipo === 'K') {
                if ($adr <= 1 && $adc <= 1 && ($adr + $adc) > 0) {
                    return true;
                }
            }
        }
    }
    return false;
}

function ajEncontrarRey(array $b, string $bando): ?array
{
    $obj = $bando === 'W' ? 'K' : 'k';
    for ($r = 0; $r < 8; $r++) {
        for ($c = 0; $c < 8; $c++) {
            if (($b[$r][$c] ?? '') === $obj) {
                return ['r' => $r, 'c' => $c];
            }
        }
    }
    return null;
}

function ajReyEnJaque(array $b, string $bando): bool
{
    $pos = ajEncontrarRey($b, $bando);
    if ($pos === null) {
        return false;
    }
    return ajCasillaAtacada($b, $pos['r'], $pos['c'], $bando === 'W' ? 'B' : 'W');
}

function ajSimularPaso(array $b, int $r1, int $c1, int $r2, int $c2): array
{
    $copia = $b;
    $p = (string) ($copia[$r1][$c1] ?? '');
    $tipo = strtoupper($p);
    $blanca = ajEsBlanca($p);
    $copia[$r2][$c2] = $p;
    $copia[$r1][$c1] = '';
    if ($tipo === 'K' && $r1 === $r2 && abs($c2 - $c1) === 2) {
        if ($c2 === 6) {
            $copia[$r1][5] = $copia[$r1][7] ?? '';
            $copia[$r1][7] = '';
        } elseif ($c2 === 2) {
            $copia[$r1][3] = $copia[$r1][0] ?? '';
            $copia[$r1][0] = '';
        }
    }
    if ($tipo === 'P') {
        if ($blanca && $r2 === 0) {
            $copia[$r2][$c2] = 'Q';
        } elseif (!$blanca && $r2 === 7) {
            $copia[$r2][$c2] = 'q';
        }
    }
    return $copia;
}

function ajMovimientoLegal(array $b, string $bando, int $r1, int $c1, int $r2, int $c2, array $derechos): bool
{
    if ($r1 < 0 || $r1 > 7 || $c1 < 0 || $c1 > 7 || $r2 < 0 || $r2 > 7 || $c2 < 0 || $c2 > 7) {
        return false;
    }
    if ($r1 === $r2 && $c1 === $c2) {
        return false;
    }
    $p = (string) ($b[$r1][$c1] ?? '');
    if ($p === '') {
        return false;
    }
    $blanca = ajEsBlanca($p);
    if (($bando === 'W') !== $blanca) {
        return false;
    }
    $dest = (string) ($b[$r2][$c2] ?? '');
    if ($dest !== '' && ajEsBlanca($dest) === $blanca) {
        return false;
    }
    $tipo = strtoupper($p);
    $dr = $r2 - $r1;
    $dc = $c2 - $c1;
    $adr = abs($dr);
    $adc = abs($dc);
    $ok = false;

    if ($tipo === 'P') {
        $dir = $blanca ? -1 : 1;
        $inicio = $blanca ? 6 : 1;
        if ($dc === 0 && $dr === $dir && $dest === '') {
            $ok = true;
        } elseif ($dc === 0 && $r1 === $inicio && $dr === 2 * $dir && $dest === '' && ($b[$r1 + $dir][$c1] ?? '') === '') {
            $ok = true;
        } elseif ($adc === 1 && $dr === $dir && $dest !== '') {
            $ok = true;
        }
    } elseif ($tipo === 'R') {
        $ok = ($dr === 0 || $dc === 0) && ajCaminoLibre($b, $r1, $c1, $r2, $c2);
    } elseif ($tipo === 'B') {
        $ok = ($adr === $adc) && ajCaminoLibre($b, $r1, $c1, $r2, $c2);
    } elseif ($tipo === 'Q') {
        $ok = ($dr === 0 || $dc === 0 || $adr === $adc) && ajCaminoLibre($b, $r1, $c1, $r2, $c2);
    } elseif ($tipo === 'N') {
        $ok = ($adr === 2 && $adc === 1) || ($adr === 1 && $adc === 2);
    } elseif ($tipo === 'K') {
        if ($adr <= 1 && $adc <= 1) {
            $ok = true;
        } elseif ($dr === 0 && $adc === 2 && !ajReyEnJaque($b, $bando)) {
            $rival = $bando === 'W' ? 'B' : 'W';
            if ($blanca && $r1 === 7 && $c1 === 4) {
                if ($c2 === 6 && !empty($derechos['WK']) && ($b[7][5] ?? '') === '' && ($b[7][6] ?? '') === '' && ($b[7][7] ?? '') === 'R' && !ajCasillaAtacada($b, 7, 5, $rival) && !ajCasillaAtacada($b, 7, 6, $rival)) {
                    $ok = true;
                }
                if ($c2 === 2 && !empty($derechos['WQ']) && ($b[7][1] ?? '') === '' && ($b[7][2] ?? '') === '' && ($b[7][3] ?? '') === '' && ($b[7][0] ?? '') === 'R' && !ajCasillaAtacada($b, 7, 3, $rival) && !ajCasillaAtacada($b, 7, 2, $rival)) {
                    $ok = true;
                }
            } elseif (!$blanca && $r1 === 0 && $c1 === 4) {
                if ($c2 === 6 && !empty($derechos['BK']) && ($b[0][5] ?? '') === '' && ($b[0][6] ?? '') === '' && ($b[0][7] ?? '') === 'r' && !ajCasillaAtacada($b, 0, 5, $rival) && !ajCasillaAtacada($b, 0, 6, $rival)) {
                    $ok = true;
                }
                if ($c2 === 2 && !empty($derechos['BQ']) && ($b[0][1] ?? '') === '' && ($b[0][2] ?? '') === '' && ($b[0][3] ?? '') === '' && ($b[0][0] ?? '') === 'r' && !ajCasillaAtacada($b, 0, 3, $rival) && !ajCasillaAtacada($b, 0, 2, $rival)) {
                    $ok = true;
                }
            }
        }
    }

    if (!$ok) {
        return false;
    }
    $sig = ajSimularPaso($b, $r1, $c1, $r2, $c2);
    return !ajReyEnJaque($sig, $bando);
}

function ajTodosMovimientosLegales(array $b, string $bando, array $derechos): array
{
    $movs = [];
    for ($r1 = 0; $r1 < 8; $r1++) {
        for ($c1 = 0; $c1 < 8; $c1++) {
            $p = (string) ($b[$r1][$c1] ?? '');
            if ($p === '') {
                continue;
            }
            if (($bando === 'W') !== ajEsBlanca($p)) {
                continue;
            }
            for ($r2 = 0; $r2 < 8; $r2++) {
                for ($c2 = 0; $c2 < 8; $c2++) {
                    if (ajMovimientoLegal($b, $bando, $r1, $c1, $r2, $c2, $derechos)) {
                        $movs[] = ['r1' => $r1, 'c1' => $c1, 'r2' => $r2, 'c2' => $c2];
                    }
                }
            }
        }
    }
    return $movs;
}

function ajValorPieza(string $p): int
{
    $vals = ['P' => 100, 'N' => 320, 'B' => 330, 'R' => 500, 'Q' => 900, 'K' => 20000];
    return $vals[strtoupper($p)] ?? 0;
}

function ajEvaluarTablero(array $b, string $bandoIa): int
{
    $score = 0;
    for ($r = 0; $r < 8; $r++) {
        for ($c = 0; $c < 8; $c++) {
            $p = (string) ($b[$r][$c] ?? '');
            if ($p === '') {
                continue;
            }
            $v = ajValorPieza($p);
            $esB = ajEsBlanca($p);
            $score += ($esB === ($bandoIa === 'W')) ? $v : -$v;
        }
    }
    return $score;
}

function ajElegirMovimientoIa(array $b, string $bandoIa, array $derechos): ?array
{
    $legales = ajTodosMovimientosLegales($b, $bandoIa, $derechos);
    if (empty($legales)) {
        return null;
    }
    $rival = $bandoIa === 'W' ? 'B' : 'W';
    $mejorMov = $legales[0];
    $mejorVal = -999999;
    foreach ($legales as $m) {
        $captura = (string) ($b[$m['r2']][$m['c2']] ?? '');
        $sig = ajSimularPaso($b, $m['r1'], $m['c1'], $m['r2'], $m['c2']);
        $val = ajEvaluarTablero($sig, $bandoIa);
        if ($captura !== '') {
            $val += ajValorPieza($captura);
        }
        if (ajReyEnJaque($sig, $rival)) {
            $val += 140;
            $respRival = ajTodosMovimientosLegales($sig, $rival, $derechos);
            if (empty($respRival)) {
                $val += 50000;
            }
        }
        if (ajCasillaAtacada($sig, $m['r2'], $m['c2'], $rival)) {
            $val -= (int) (ajValorPieza((string) ($b[$m['r1']][$m['c1']] ?? '')) * 0.7);
        }
        $val += random_int(-15, 15);
        if ($val > $mejorVal) {
            $mejorVal = $val;
            $mejorMov = $m;
        }
    }
    return $mejorMov;
}

function ajNotacionCasilla(int $r, int $c): string
{
    $cols = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h'];
    return ($cols[$c] ?? 'a') . (8 - $r);
}

function reiniciarPartidaAjedrez(array &$sala, bool $rotarApertura = true): void
{
    $aj = is_array($sala['ajedrez'] ?? null) ? $sala['ajedrez'] : [];
    $antAbre = (($aj['quien_abre'] ?? 'J1') === 'J2') ? 'J2' : 'J1';
    $nuevoAbre = $rotarApertura ? alternarBando($antAbre) : $antAbre;
    $esIa = ($aj['modo'] ?? '1v1') === 'ia';
    $sala['quien_abre'] = $nuevoAbre;
    $sala['ajedrez'] = [
        'modo' => $esIa ? 'ia' : '1v1',
        'partidas' => (int) ($aj['partidas'] ?? 1) + 1,
        'quien_abre' => $nuevoAbre,
        'turno' => 'W',
        'j1_uid' => (string) ($aj['j1_uid'] ?? ''),
        'j2_uid' => $esIa ? '' : (string) ($aj['j2_uid'] ?? ''),
        'ap1' => (string) ($aj['ap1'] ?? 'Jugador 1'),
        'ap2' => $esIa ? 'IA' : (string) ($aj['ap2'] ?? 'Jugador 2'),
        'tablero' => tableroAjedrezInicial(),
        'derechos' => ['WK' => true, 'WQ' => true, 'BK' => true, 'BQ' => true],
        'movimientos' => 0,
        'ultimo_mov' => null,
        'ultimo_txt' => '—',
        'fin_estado' => '',
        'ganador_bando' => '',
    ];
}

function construirEstadoCliente(array $sala, string $uid): array
{
    $out = $sala;
    $uidLimpio = limpiarUid($uid);

    $ah = is_array($sala['ahorcado'] ?? null) ? $sala['ahorcado'] : [];
    $pal = (string) ($ah['palabra'] ?? '');
    $lets = is_array($ah['letras'] ?? null) ? $ah['letras'] : [];
    $out['ahorcado']['display'] = construirDisplayAhorcado($pal, $lets);
    $out['ahorcado']['es_autor'] = ($uidLimpio !== '' && ($ah['autor_uid'] ?? '') === $uidLimpio);

    $ppt = is_array($sala['ppt'] ?? null) ? $sala['ppt'] : [];
    $out['ppt']['es_j1'] = ($uidLimpio !== '' && ($ppt['j1_uid'] ?? '') === $uidLimpio);
    $out['ppt']['es_j2'] = ($uidLimpio !== '' && ($ppt['j2_uid'] ?? '') === $uidLimpio);
    $out['ppt']['j1_eligio'] = !empty($ppt['j1_jugada']);
    $out['ppt']['j2_eligio'] = !empty($ppt['j2_jugada']);

    $d = is_array($sala['dados'] ?? null) ? $sala['dados'] : [];
    $dIa = !empty($d['ia_activa']);
    $dTurno = ($d['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
    $puedeTirarDados = false;
    if (empty($d['resultado'])) {
        if ($dTurno === 'J1') {
            $puedeTirarDados = empty($d['j1_uid']) || ($d['j1_uid'] === $uidLimpio);
        } else {
            $puedeTirarDados = !$dIa && (empty($d['j2_uid']) || ($d['j2_uid'] === $uidLimpio));
        }
    }
    $out['dados']['puede_tirar'] = $puedeTirarDados;

    $sopa = is_array($sala['sopa'] ?? null) ? $sala['sopa'] : [];
    $jugsSopa = is_array($sopa['jugadores'] ?? null) ? $sopa['jugadores'] : [];
    $tIdx = (int) ($sopa['turno_idx'] ?? 0);
    $turnoJug = (!empty($jugsSopa) && isset($jugsSopa[$tIdx % count($jugsSopa)])) ? $jugsSopa[$tIdx % count($jugsSopa)] : null;
    $out['sopa']['turno_apodo'] = is_array($turnoJug) ? (string) ($turnoJug['apodo'] ?? 'Jugador') : 'Todos';
    $out['sopa']['es_mi_turno'] = empty($jugsSopa) || (is_array($turnoJug) && ($turnoJug['uid'] ?? '') === $uidLimpio);

    $aj = is_array($sala['ajedrez'] ?? null) ? $sala['ajedrez'] : [];
    $ajTab = is_array($aj['tablero'] ?? null) ? $aj['tablero'] : tableroAjedrezInicial();
    $ajTurno = ($aj['turno'] ?? 'W') === 'B' ? 'B' : 'W';
    $ajAbre = ($aj['quien_abre'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
    $bandoHumano = ($ajAbre === 'J2') ? 'B' : 'W';
    $bandoIa = ($ajAbre === 'J2') ? 'W' : 'B';
    $puedeMoverAj = false;
    if (empty($aj['fin_estado'])) {
        if (($aj['modo'] ?? '1v1') === 'ia') {
            $puedeMoverAj = ($ajTurno === $bandoHumano);
        } else {
            if ($ajTurno === 'W') {
                $puedeMoverAj = empty($aj['j1_uid']) || ($aj['j1_uid'] === $uidLimpio);
            } else {
                $puedeMoverAj = empty($aj['j2_uid']) || ($aj['j2_uid'] === $uidLimpio);
            }
        }
    }
    $enJaqueBando = '';
    if (ajReyEnJaque($ajTab, 'W')) {
        $enJaqueBando = 'W';
    } elseif (ajReyEnJaque($ajTab, 'B')) {
        $enJaqueBando = 'B';
    }
    $out['ajedrez']['puede_mover'] = $puedeMoverAj;
    $out['ajedrez']['en_jaque'] = $enJaqueBando;
    $out['ajedrez']['bando_ia'] = $bandoIa;

    return $out;
}

function limpiarSalasInactivas(array &$salas): void
{
    $limite = time() - (72 * 3600);
    foreach ($salas as $cod => $s) {
        $upd = (int) ($s['actualizado_en'] ?? 0);
        if ($upd > 0 && $upd < $limite) {
            unset($salas[$cod]);
        }
    }
}

$esAjax = (isset($_POST['ajax']) && $_POST['ajax'] === '1') || (isset($_GET['ajax']) && $_GET['ajax'] === '1');
$errorMsg = '';
$codigoSala = normalizarCodigoSala((string) ($_POST['sala'] ?? $_GET['sala'] ?? ''));
$mostrarInicio = isset($_GET['inicio']) && $_GET['inicio'] === '1';
if ($mostrarInicio) {
    $codigoSala = '';
}

$serverUid = limpiarUid((string) ($_POST['uid'] ?? $_GET['uid'] ?? ''));
if ($serverUid === '') {
    $serverUid = bin2hex(random_bytes(12));
}

$salas = leerJsonSeguro(RUTA_SALAS, []);
limpiarSalasInactivas($salas);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');
    $uidPost = limpiarUid((string) ($_POST['uid'] ?? ''));
    $uidAct = $uidPost !== '' ? $uidPost : $serverUid;
    $apodoAct = normalizarApodo((string) ($_POST['apodo'] ?? 'Jugador'));

    if ($accion === 'crear_sala') {
        $juegoIni = (string) ($_POST['juego_inicial'] ?? 'triqui');
        if (!array_key_exists($juegoIni, NOMBRES_JUEGO)) {
            $juegoIni = 'triqui';
        }
        $modoIni = (string) ($_POST['modo_inicial'] ?? 'clasico');
        $codNuevo = '';
        for ($i = 0; $i < 20; $i++) {
            $cand = generarCodigoSala();
            if (!isset($salas[$cand])) {
                $codNuevo = $cand;
                break;
            }
        }
        if ($codNuevo === '') {
            $codNuevo = generarCodigoSala() . (string) random_int(1, 9);
        }
        $salas[$codNuevo] = crearEstadoSala($codNuevo, $uidAct, $apodoAct, $juegoIni, $modoIni);
        guardarJsonAtomico(RUTA_SALAS, $salas);
        header('Location: ?sala=' . urlencode($codNuevo));
        exit;
    }

    if ($accion === 'entrar_codigo') {
        $codIng = normalizarCodigoSala((string) ($_POST['codigo_ingreso'] ?? ''));
        if ($codIng === '' || !isset($salas[$codIng])) {
            $errorMsg = 'No existe ninguna sala con ese código.';
            $codigoSala = '';
        } else {
            $salaObj = &$salas[$codIng];
            if (($salaObj['juego'] ?? 'triqui') === 'triqui' && ($salaObj['modo'] ?? 'clasico') !== 'ia') {
                if (empty($salaObj['j1_uid'])) {
                    $salaObj['j1_uid'] = $uidAct;
                    $salaObj['triqui_ap1'] = $apodoAct;
                } elseif ($salaObj['j1_uid'] !== $uidAct && empty($salaObj['j2_uid'])) {
                    $salaObj['j2_uid'] = $uidAct;
                    $salaObj['triqui_ap2'] = $apodoAct;
                }
            }
            agregarHistorial($salaObj, $apodoAct . ' ingresó a la sala ' . $codIng . '.');
            guardarJsonAtomico(RUTA_SALAS, $salas);
            header('Location: ?sala=' . urlencode($codIng));
            exit;
        }
    } elseif ($esAjax) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

        if ($codigoSala === '' || !isset($salas[$codigoSala])) {
            echo json_encode(['ok' => false, 'error' => 'La sala no existe o expiró.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $sala = &$salas[$codigoSala];
        $huboCambioReloj = avanzarRelojInfinito($sala);

        if ($accion === 'sincronizar_apodo') {
            if (($sala['j1_uid'] ?? '') === $uidAct) {
                $sala['triqui_ap1'] = $apodoAct;
            } elseif (($sala['j2_uid'] ?? '') === $uidAct) {
                $sala['triqui_ap2'] = $apodoAct;
            }
            tocarSala($sala);
        } elseif ($accion === 'cambiar_juego') {
            $nuevoJuego = (string) ($_POST['juego'] ?? 'triqui');
            if (!array_key_exists($nuevoJuego, NOMBRES_JUEGO)) {
                echo json_encode(['ok' => false, 'error' => 'Juego no válido.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $sala['juego'] = $nuevoJuego;
            $antAbre = (($sala['quien_abre'] ?? 'J1') === 'J2') ? 'J2' : 'J1';
            $proxAbre = alternarBando($antAbre);
            $sala['quien_abre'] = $proxAbre;
            if ($nuevoJuego === 'triqui') {
                prepararNuevaRondaTriqui($sala, false);
            } elseif ($nuevoJuego === 'ppt') {
                $sala['ppt']['quien_abre'] = $proxAbre;
                $sala['ppt']['j1_jugada'] = '';
                $sala['ppt']['j2_jugada'] = '';
                $sala['ppt']['resultado'] = '';
            } elseif ($nuevoJuego === 'dados') {
                $sala['dados']['quien_abre'] = $proxAbre;
                $sala['dados']['turno'] = $proxAbre;
                $sala['dados']['tirada1'] = 0;
                $sala['dados']['tirada2'] = 0;
                $sala['dados']['resultado'] = '';
            } elseif ($nuevoJuego === 'ajedrez') {
                $sala['ajedrez']['quien_abre'] = $proxAbre;
            }
            agregarHistorial($sala, $apodoAct . ' cambió el juego a ' . (NOMBRES_JUEGO[$nuevoJuego] ?? $nuevoJuego) . '.');
        } elseif ($accion === 'cambiar_modo') {
            $nuevoModo = (string) ($_POST['modo'] ?? 'clasico');
            if (!in_array($nuevoModo, ['clasico', 'infinito', 'ia'], true)) {
                $nuevoModo = 'clasico';
            }
            $sala['modo'] = $nuevoModo;
            if ($nuevoModo === 'ia') {
                $dif = ($sala['dificultad'] ?? 'dificil') === 'normal' ? 'Normal' : 'Difícil';
                $sala['j2_uid'] = '';
                $sala['triqui_ap2'] = 'IA (' . $dif . ')';
                if (empty($sala['j1_uid'])) {
                    $sala['j1_uid'] = $uidAct;
                    $sala['triqui_ap1'] = $apodoAct;
                }
            } else {
                if (($sala['triqui_ap2'] ?? '') === 'IA (Normal)' || ($sala['triqui_ap2'] ?? '') === 'IA (Difícil)') {
                    $sala['triqui_ap2'] = 'Jugador 2';
                }
            }
            prepararNuevaRondaTriqui($sala, true);
            agregarHistorial($sala, $apodoAct . ' configuró Triqui en modo ' . (NOMBRES_MODO_TRIQUI[$nuevoModo] ?? $nuevoModo) . '.');
            if ($nuevoModo === 'ia' && ($sala['turno'] ?? 'J1') === 'J2') {
                ejecutarMovimientoIaTriqui($sala);
            }
        } elseif ($accion === 'cambiar_dificultad') {
            $dif = (string) ($_POST['dificultad'] ?? 'dificil');
            if (!in_array($dif, ['normal', 'dificil'], true)) {
                $dif = 'dificil';
            }
            $sala['dificultad'] = $dif;
            if (($sala['modo'] ?? '') === 'ia') {
                $sala['triqui_ap2'] = 'IA (' . ($dif === 'normal' ? 'Normal' : 'Difícil') . ')';
            }
            tocarSala($sala);
        } elseif ($accion === 'jugar_triqui') {
            if (!empty($sala['ganador']) || !empty($sala['empate'])) {
                echo json_encode(['ok' => false, 'error' => 'La ronda ya terminó. Pulsa "Siguiente ronda".'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $celda = (int) ($_POST['celda'] ?? -1);
            if ($celda < 0 || $celda > 8 || ($sala['marcas'][$celda] ?? '') !== '') {
                echo json_encode(['ok' => false, 'error' => 'Casilla inválida o ya ocupada.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $modo = (string) ($sala['modo'] ?? 'clasico');
            $turno = ($sala['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';

            if ($modo === 'ia') {
                if ($turno !== 'J1') {
                    echo json_encode(['ok' => false, 'error' => 'Es el turno de la IA.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                if (empty($sala['j1_uid'])) {
                    $sala['j1_uid'] = $uidAct;
                }
                $sala['triqui_ap1'] = $apodoAct;
                $sala['marcas'][$celda] = 'X';
                $sala['turno'] = 'J2';
                $chk = verificarTriquiTablero($sala['marcas']);
                if (($chk['ganador'] ?? '') !== '') {
                    resolverFinTriqui($sala, (string) $chk['ganador'], false, $chk['linea'] ?? []);
                } elseif (!empty($chk['empate'])) {
                    resolverFinTriqui($sala, '', true, []);
                } else {
                    ejecutarMovimientoIaTriqui($sala);
                }
            } else {
                if ($turno === 'J1') {
                    if (!empty($sala['j1_uid']) && $sala['j1_uid'] !== $uidAct) {
                        echo json_encode(['ok' => false, 'error' => 'El turno de X pertenece a ' . ($sala['triqui_ap1'] ?? 'Jugador 1') . '.'], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    $sala['j1_uid'] = $uidAct;
                    $sala['triqui_ap1'] = $apodoAct;
                    $sala['marcas'][$celda] = 'X';
                    $sala['turno'] = 'J2';
                } else {
                    if ($uidAct === ($sala['j1_uid'] ?? '') && ($sala['j2_uid'] ?? '') === '') {
                        echo json_encode(['ok' => false, 'error' => 'No puedes jugar por el puesto de 0 desde el mismo jugador.'], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    if (!empty($sala['j2_uid']) && $sala['j2_uid'] !== $uidAct) {
                        echo json_encode(['ok' => false, 'error' => 'El turno de 0 pertenece a ' . ($sala['triqui_ap2'] ?? 'Jugador 2') . '.'], JSON_UNESCAPED_UNICODE);
                        exit;
                    }
                    $sala['j2_uid'] = $uidAct;
                    $sala['triqui_ap2'] = $apodoAct;
                    $sala['marcas'][$celda] = '0';
                    $sala['turno'] = 'J1';
                }
                $chk = verificarTriquiTablero($sala['marcas']);
                if (($chk['ganador'] ?? '') !== '') {
                    resolverFinTriqui($sala, (string) $chk['ganador'], false, $chk['linea'] ?? []);
                } elseif (!empty($chk['empate'])) {
                    resolverFinTriqui($sala, '', true, []);
                } else {
                    $sala['ultimo_tick'] = time();
                    tocarSala($sala);
                }
            }
        } elseif ($accion === 'ia_mover_triqui') {
            ejecutarMovimientoIaTriqui($sala);
        } elseif ($accion === 'reiniciar_triqui') {
            prepararNuevaRondaTriqui($sala, true);
            $quienAbreTxt = (($sala['quien_abre'] ?? 'J1') === 'J2') ? ($sala['triqui_ap2'] ?? 'Jugador 2') : ($sala['triqui_ap1'] ?? 'Jugador 1');
            agregarHistorial($sala, 'Nueva ronda de Triqui. Abre ' . $quienAbreTxt . '.');
            if (($sala['modo'] ?? '') === 'ia' && ($sala['turno'] ?? 'J1') === 'J2') {
                ejecutarMovimientoIaTriqui($sala);
            }
        } elseif ($accion === 'liberar_triqui') {
            $sala['j1_uid'] = '';
            $sala['j2_uid'] = '';
            $sala['triqui_ap1'] = 'Jugador 1';
            $sala['triqui_ap2'] = (($sala['modo'] ?? '') === 'ia') ? 'IA' : 'Jugador 2';
            prepararNuevaRondaTriqui($sala, false);
            agregarHistorial($sala, $apodoAct . ' liberó los puestos de Triqui.');
        } elseif ($accion === 'ahorcado_definir') {
            $pal = normalizarPalabraAhorcado((string) ($_POST['palabra'] ?? ''));
            $pista = trim((string) ($_POST['pista'] ?? ''));
            if (function_exists('mb_strlen')) {
                $lenOk = mb_strlen(str_replace(' ', '', $pal), 'UTF-8') >= 3 && mb_strlen($pal, 'UTF-8') <= 24;
            } else {
                $lenOk = strlen(str_replace(' ', '', $pal)) >= 3 && strlen($pal) <= 24;
            }
            if (!$lenOk) {
                echo json_encode(['ok' => false, 'error' => 'La palabra debe tener entre 3 y 24 letras.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $rondaSig = (int) ($sala['ahorcado']['ronda'] ?? 0) + 1;
            $sala['ahorcado'] = [
                'estado' => 'jugando',
                'ronda' => $rondaSig,
                'palabra' => $pal,
                'pista' => substr($pista, 0, 60),
                'autor' => $apodoAct,
                'autor_uid' => $uidAct,
                'letras' => [],
                'errores' => 0,
                'ganador' => '',
            ];
            agregarHistorial($sala, $apodoAct . ' inició una ronda de Ahorcado.');
        } elseif ($accion === 'ahorcado_aleatoria' || $accion === 'ahorcado_ia_inicia') {
            $item = BANCO_PALABRAS_AHORCADO[random_int(0, count(BANCO_PALABRAS_AHORCADO) - 1)];
            $rondaSig = (int) ($sala['ahorcado']['ronda'] ?? 0) + 1;
            $esRetoIa = ($accion === 'ahorcado_ia_inicia');
            $sala['ahorcado'] = [
                'estado' => 'jugando',
                'ronda' => $rondaSig,
                'palabra' => $item['palabra'],
                'pista' => $item['pista'],
                'autor' => $esRetoIa ? 'IA' : $apodoAct,
                'autor_uid' => $esRetoIa ? '' : $uidAct,
                'letras' => [],
                'errores' => 0,
                'ganador' => '',
            ];
            agregarHistorial($sala, ($esRetoIa ? 'La IA propuso un reto' : ($apodoAct . ' activó palabra aleatoria')) . ' en Ahorcado.');
        } elseif ($accion === 'ahorcado_letra') {
            $ah = &$sala['ahorcado'];
            if (($ah['estado'] ?? '') !== 'jugando') {
                echo json_encode(['ok' => false, 'error' => 'No hay una ronda activa de Ahorcado.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            if (($ah['autor_uid'] ?? '') === $uidAct && ($ah['autor'] ?? '') !== 'IA') {
                echo json_encode(['ok' => false, 'error' => 'Quien propuso la palabra no adivina su propia palabra.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $let = normalizarPalabraAhorcado((string) ($_POST['letra'] ?? ''));
            $let = str_replace(' ', '', $let);
            if ($let === '') {
                echo json_encode(['ok' => false, 'error' => 'Letra inválida.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $let = function_exists('mb_substr') ? mb_substr($let, 0, 1, 'UTF-8') : substr($let, 0, 1);
            $letras = is_array($ah['letras'] ?? null) ? $ah['letras'] : [];
            if (in_array($let, $letras, true)) {
                echo json_encode(['ok' => false, 'error' => 'Esa letra ya fue probada.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $letras[] = $let;
            $ah['letras'] = $letras;
            $pal = (string) ($ah['palabra'] ?? '');
            $enPalabra = (strpos($pal, $let) !== false);
            if (!$enPalabra) {
                $ah['errores'] = (int) ($ah['errores'] ?? 0) + 1;
            }
            $disp = construirDisplayAhorcado($pal, $letras);
            if (!in_array('_', $disp, true)) {
                $ah['estado'] = 'gano';
                $ah['ganador'] = $apodoAct;
                sumarPuntosRanking($uidAct, $apodoAct, 12, true);
                agregarHistorial($sala, $apodoAct . ' adivinó la palabra "' . $pal . '" en Ahorcado.');
            } elseif ((int) ($ah['errores'] ?? 0) >= 6) {
                $ah['estado'] = 'perdio';
                agregarHistorial($sala, 'Ahorcado terminado sin descubrir "' . $pal . '".');
            } else {
                tocarSala($sala);
            }
        } elseif ($accion === 'ppt_set_modo') {
            $sub = ((string) ($_POST['submodo'] ?? 'clasico')) === 'ia' ? 'ia' : 'clasico';
            $sala['ppt']['ia_activa'] = ($sub === 'ia');
            $sala['ppt']['ap2'] = ($sub === 'ia') ? 'IA' : 'Jugador 2';
            $sala['ppt']['j1_jugada'] = '';
            $sala['ppt']['j2_jugada'] = '';
            $sala['ppt']['resultado'] = '';
            tocarSala($sala);
        } elseif ($accion === 'ppt_elegir') {
            $jug = strtolower(trim((string) ($_POST['jugada'] ?? '')));
            if (!in_array($jug, ['piedra', 'papel', 'tijera'], true)) {
                echo json_encode(['ok' => false, 'error' => 'Jugada inválida.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $ppt = &$sala['ppt'];
            if (!empty($ppt['resultado'])) {
                echo json_encode(['ok' => false, 'error' => 'La ronda ya terminó. Pulsa "Siguiente ronda".'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $ia = !empty($ppt['ia_activa']);
            if ($ia) {
                $ppt['j1_uid'] = $uidAct;
                $ppt['ap1'] = $apodoAct;
                $ppt['ap2'] = 'IA';
                $ppt['j1_jugada'] = $jug;
                $ops = ['piedra', 'papel', 'tijera'];
                $ppt['j2_jugada'] = $ops[random_int(0, 2)];
            } else {
                if (empty($ppt['j1_uid']) || $ppt['j1_uid'] === $uidAct) {
                    $ppt['j1_uid'] = $uidAct;
                    $ppt['ap1'] = $apodoAct;
                    $ppt['j1_jugada'] = $jug;
                } elseif (empty($ppt['j2_uid']) || $ppt['j2_uid'] === $uidAct) {
                    $ppt['j2_uid'] = $uidAct;
                    $ppt['ap2'] = $apodoAct;
                    $ppt['j2_jugada'] = $jug;
                } else {
                    echo json_encode(['ok' => false, 'error' => 'Ambos puestos de PPT están ocupados.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }
            if (!empty($ppt['j1_jugada']) && !empty($ppt['j2_jugada'])) {
                $j1 = $ppt['j1_jugada'];
                $j2 = $ppt['j2_jugada'];
                $n1 = (string) ($ppt['ap1'] ?? 'Jugador 1');
                $n2 = (string) ($ppt['ap2'] ?? 'Jugador 2');
                if ($j1 === $j2) {
                    $ppt['empates'] = (int) ($ppt['empates'] ?? 0) + 1;
                    $ppt['resultado'] = 'Empate: ambos eligieron ' . $j1 . '.';
                } elseif (
                    ($j1 === 'piedra' && $j2 === 'tijera') ||
                    ($j1 === 'papel' && $j2 === 'piedra') ||
                    ($j1 === 'tijera' && $j2 === 'papel')
                ) {
                    $ppt['p1'] = (int) ($ppt['p1'] ?? 0) + 1;
                    $ppt['resultado'] = 'Gana ' . $n1 . ' (' . $j1 . ' vence a ' . $j2 . ').';
                    if (!empty($ppt['j1_uid'])) {
                        sumarPuntosRanking((string) $ppt['j1_uid'], $n1, 10, true);
                    }
                } else {
                    $ppt['p2'] = (int) ($ppt['p2'] ?? 0) + 1;
                    $ppt['resultado'] = 'Gana ' . $n2 . ' (' . $j2 . ' vence a ' . $j1 . ').';
                    if (!$ia && !empty($ppt['j2_uid'])) {
                        sumarPuntosRanking((string) $ppt['j2_uid'], $n2, 10, true);
                    }
                }
                agregarHistorial($sala, 'PPT Ronda ' . ($ppt['ronda'] ?? 1) . ': ' . $ppt['resultado']);
            } else {
                tocarSala($sala);
            }
        } elseif ($accion === 'ppt_siguiente_ronda') {
            $ppt = &$sala['ppt'];
            $antAbre = (($ppt['quien_abre'] ?? 'J1') === 'J2') ? 'J2' : 'J1';
            $nuevoAbre = alternarBando($antAbre);
            $ppt['quien_abre'] = $nuevoAbre;
            $ppt['ronda'] = (int) ($ppt['ronda'] ?? 1) + 1;
            $ppt['j1_jugada'] = '';
            $ppt['j2_jugada'] = '';
            $ppt['resultado'] = '';
            $sala['quien_abre'] = $nuevoAbre;
            $nomAbre = ($nuevoAbre === 'J2') ? ($ppt['ap2'] ?? 'Jugador 2') : ($ppt['ap1'] ?? 'Jugador 1');
            agregarHistorial($sala, 'PPT Ronda ' . $ppt['ronda'] . '. Abre ' . $nomAbre . '.');
        } elseif ($accion === 'ppt_limpiar') {
            $sala['ppt']['j1_uid'] = '';
            $sala['ppt']['j2_uid'] = '';
            $sala['ppt']['ap1'] = 'Jugador 1';
            $sala['ppt']['ap2'] = !empty($sala['ppt']['ia_activa']) ? 'IA' : 'Jugador 2';
            $sala['ppt']['j1_jugada'] = '';
            $sala['ppt']['j2_jugada'] = '';
            $sala['ppt']['resultado'] = '';
            tocarSala($sala);
        } elseif ($accion === 'dados_set_modo') {
            $sub = ((string) ($_POST['submodo'] ?? 'clasico')) === 'ia' ? 'ia' : 'clasico';
            $sala['dados']['ia_activa'] = ($sub === 'ia');
            $sala['dados']['ap2'] = ($sub === 'ia') ? 'IA' : 'Jugador 2';
            $sala['dados']['tirada1'] = 0;
            $sala['dados']['tirada2'] = 0;
            $sala['dados']['resultado'] = '';
            $sala['dados']['turno'] = ($sala['dados']['quien_abre'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
            tocarSala($sala);
        } elseif ($accion === 'dados_tirar') {
            $d = &$sala['dados'];
            if (!empty($d['resultado'])) {
                echo json_encode(['ok' => false, 'error' => 'La ronda ya terminó. Pulsa "Siguiente ronda".'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $ia = !empty($d['ia_activa']);
            $turno = ($d['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
            if ($turno === 'J1') {
                if (!empty($d['j1_uid']) && $d['j1_uid'] !== $uidAct) {
                    echo json_encode(['ok' => false, 'error' => 'Es el turno de ' . ($d['ap1'] ?? 'Jugador 1') . '.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $d['j1_uid'] = $uidAct;
                $d['ap1'] = $apodoAct;
                $a = random_int(1, 6);
                $b = random_int(1, 6);
                $d['d1_a'] = $a;
                $d['d1_b'] = $b;
                $d['tirada1'] = $a + $b;
                $d['turno'] = 'J2';
            } else {
                if ($ia) {
                    echo json_encode(['ok' => false, 'error' => 'En modo Vs IA la IA tira su turno automáticamente.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                if ($uidAct === ($d['j1_uid'] ?? '') && ($d['j2_uid'] ?? '') === '') {
                    echo json_encode(['ok' => false, 'error' => 'No puedes tirar por el segundo jugador.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                if (!empty($d['j2_uid']) && $d['j2_uid'] !== $uidAct) {
                    echo json_encode(['ok' => false, 'error' => 'Es el turno de ' . ($d['ap2'] ?? 'Jugador 2') . '.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $d['j2_uid'] = $uidAct;
                $d['ap2'] = $apodoAct;
                $a = random_int(1, 6);
                $b = random_int(1, 6);
                $d['d2_a'] = $a;
                $d['d2_b'] = $b;
                $d['tirada2'] = $a + $b;
                $d['turno'] = 'J1';
            }

            if ($ia && ($d['turno'] ?? 'J1') === 'J2' && (int) ($d['tirada2'] ?? 0) === 0) {
                $d['ap2'] = 'IA';
                $iaA = random_int(1, 6);
                $iaB = random_int(1, 6);
                $d['d2_a'] = $iaA;
                $d['d2_b'] = $iaB;
                $d['tirada2'] = $iaA + $iaB;
                $d['turno'] = 'J1';
            }

            if ((int) ($d['tirada1'] ?? 0) > 0 && (int) ($d['tirada2'] ?? 0) > 0) {
                $t1 = (int) $d['tirada1'];
                $t2 = (int) $d['tirada2'];
                $n1 = (string) ($d['ap1'] ?? 'Jugador 1');
                $n2 = (string) ($d['ap2'] ?? 'Jugador 2');
                if ($t1 === $t2) {
                    $d['empates'] = (int) ($d['empates'] ?? 0) + 1;
                    $d['resultado'] = 'Empate con ' . $t1 . ' puntos cada uno.';
                } elseif ($t1 > $t2) {
                    $d['p1'] = (int) ($d['p1'] ?? 0) + 1;
                    $d['resultado'] = 'Gana ' . $n1 . ' (' . $t1 . ' vs ' . $t2 . ').';
                    if (!empty($d['j1_uid'])) {
                        sumarPuntosRanking((string) $d['j1_uid'], $n1, 10, true);
                    }
                } else {
                    $d['p2'] = (int) ($d['p2'] ?? 0) + 1;
                    $d['resultado'] = 'Gana ' . $n2 . ' (' . $t2 . ' vs ' . $t1 . ').';
                    if (!$ia && !empty($d['j2_uid'])) {
                        sumarPuntosRanking((string) $d['j2_uid'], $n2, 10, true);
                    }
                }
                agregarHistorial($sala, 'Dados Ronda ' . ($d['ronda'] ?? 1) . ': ' . $d['resultado']);
            } else {
                tocarSala($sala);
            }
        } elseif ($accion === 'dados_siguiente_ronda') {
            $d = &$sala['dados'];
            $antAbre = (($d['quien_abre'] ?? 'J1') === 'J2') ? 'J2' : 'J1';
            $nuevoAbre = alternarBando($antAbre);
            $d['quien_abre'] = $nuevoAbre;
            $d['turno'] = $nuevoAbre;
            $d['ronda'] = (int) ($d['ronda'] ?? 1) + 1;
            $d['tirada1'] = 0;
            $d['tirada2'] = 0;
            $d['resultado'] = '';
            $sala['quien_abre'] = $nuevoAbre;
            if (!empty($d['ia_activa']) && $nuevoAbre === 'J2') {
                $d['ap2'] = 'IA';
                $iaA = random_int(1, 6);
                $iaB = random_int(1, 6);
                $d['d2_a'] = $iaA;
                $d['d2_b'] = $iaB;
                $d['tirada2'] = $iaA + $iaB;
                $d['turno'] = 'J1';
                agregarHistorial($sala, 'Dados Ronda ' . $d['ronda'] . '. Abre la IA con ' . ($iaA + $iaB) . '.');
            } else {
                $nomAbre = ($nuevoAbre === 'J2') ? ($d['ap2'] ?? 'Jugador 2') : ($d['ap1'] ?? 'Jugador 1');
                agregarHistorial($sala, 'Dados Ronda ' . $d['ronda'] . '. Abre ' . $nomAbre . '.');
            }
        } elseif ($accion === 'dados_limpiar') {
            $sala['dados']['j1_uid'] = '';
            $sala['dados']['j2_uid'] = '';
            $sala['dados']['ap1'] = 'Jugador 1';
            $sala['dados']['ap2'] = !empty($sala['dados']['ia_activa']) ? 'IA' : 'Jugador 2';
            $sala['dados']['tirada1'] = 0;
            $sala['dados']['tirada2'] = 0;
            $sala['dados']['resultado'] = '';
            $sala['dados']['turno'] = ($sala['dados']['quien_abre'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
            tocarSala($sala);
        } elseif ($accion === 'sopa_set_modo') {
            $sub = ((string) ($_POST['submodo'] ?? 'solo')) === 'multi' ? 'multi' : 'solo';
            $sala['sopa']['modo'] = $sub;
            if ($sub === 'multi' && empty($sala['sopa']['jugadores'])) {
                $sala['sopa']['jugadores'] = [['uid' => $uidAct, 'apodo' => $apodoAct]];
                $sala['sopa']['turno_idx'] = 0;
            }
            tocarSala($sala);
        } elseif ($accion === 'sopa_unirse_turno') {
            $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
            $yaEsta = false;
            foreach ($jugs as $j) {
                if (($j['uid'] ?? '') === $uidAct) {
                    $yaEsta = true;
                    break;
                }
            }
            if (!$yaEsta) {
                $jugs[] = ['uid' => $uidAct, 'apodo' => $apodoAct];
                $sala['sopa']['jugadores'] = $jugs;
                $sala['sopa']['modo'] = 'multi';
                agregarHistorial($sala, $apodoAct . ' se anotó en los turnos de Sopa de Letras.');
            } else {
                tocarSala($sala);
            }
        } elseif ($accion === 'sopa_pasar_turno') {
            $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
            if (!empty($jugs)) {
                $sala['sopa']['turno_idx'] = ((int) ($sala['sopa']['turno_idx'] ?? 0) + 1) % count($jugs);
            }
            tocarSala($sala);
        } elseif ($accion === 'sopa_marcar_palabra') {
            $pal = strtoupper(trim((string) ($_POST['palabra'] ?? '')));
            if (!in_array($pal, SOPA_PALABRAS, true)) {
                echo json_encode(['ok' => false, 'error' => 'Palabra no válida para este tablero.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $enc = is_array($sala['sopa']['encontradas'] ?? null) ? $sala['sopa']['encontradas'] : [];
            if (!in_array($pal, $enc, true)) {
                $enc[] = $pal;
                $sala['sopa']['encontradas'] = $enc;
                sumarPuntosRanking($uidAct, $apodoAct, 8, false);
                $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
                if (($sala['sopa']['modo'] ?? 'solo') === 'multi' && !empty($jugs)) {
                    $sala['sopa']['turno_idx'] = ((int) ($sala['sopa']['turno_idx'] ?? 0) + 1) % count($jugs);
                }
                agregarHistorial($sala, $apodoAct . ' encontró "' . $pal . '" en Sopa de Letras.');
            } else {
                tocarSala($sala);
            }
        } elseif ($accion === 'sopa_nueva_ronda') {
            $sala['sopa']['encontradas'] = [];
            $sala['sopa']['ronda'] = (int) ($sala['sopa']['ronda'] ?? 1) + 1;
            $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
            if (!empty($jugs)) {
                $sala['sopa']['turno_idx'] = ((int) ($sala['sopa']['turno_idx'] ?? 0) + 1) % count($jugs);
            }
            agregarHistorial($sala, 'Nueva ronda de Sopa de Letras iniciada por ' . $apodoAct . '.');
        } elseif ($accion === 'bloques_linea') {
            $lineas = max(1, min(4, (int) ($_POST['lineas'] ?? 1)));
            $sala['bloques']['lineas'] = (int) ($sala['bloques']['lineas'] ?? 0) + $lineas;
            $sala['bloques']['puntos_sala'] = (int) ($sala['bloques']['puntos_sala'] ?? 0) + ($lineas * 100);
            sumarPuntosRanking($uidAct, $apodoAct, $lineas * 10, false);
            agregarHistorial($sala, $apodoAct . ' completó ' . $lineas . ' línea(s) en Cascada de Bloques.');
        } elseif ($accion === 'ajedrez_set_modo') {
            $sub = ((string) ($_POST['submodo'] ?? '1v1')) === 'ia' ? 'ia' : '1v1';
            $sala['ajedrez']['modo'] = $sub;
            $sala['ajedrez']['ap2'] = ($sub === 'ia') ? 'IA' : 'Jugador 2';
            if ($sub === 'ia') {
                $sala['ajedrez']['j2_uid'] = '';
            }
            reiniciarPartidaAjedrez($sala, false);
            agregarHistorial($sala, $apodoAct . ' configuró Ajedrez en modo ' . ($sub === 'ia' ? 'Vs IA' : '1 vs 1') . '.');
        } elseif ($accion === 'ajedrez_reiniciar') {
            reiniciarPartidaAjedrez($sala, true);
            $quienAbreTxt = (($sala['ajedrez']['quien_abre'] ?? 'J1') === 'J2') ? ($sala['ajedrez']['ap2'] ?? 'Jugador 2') : ($sala['ajedrez']['ap1'] ?? 'Jugador 1');
            agregarHistorial($sala, 'Nueva partida de Ajedrez #' . $sala['ajedrez']['partidas'] . '. Abre ' . $quienAbreTxt . '.');
        } elseif ($accion === 'ajedrez_movimiento') {
            $aj = &$sala['ajedrez'];
            if (!empty($aj['fin_estado'])) {
                echo json_encode(['ok' => false, 'error' => 'La partida ya finalizó. Pulsa "Reiniciar partida".'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $esIaReq = ((string) ($_POST['es_ia'] ?? '0')) === '1';
            $esModoIa = ($aj['modo'] ?? '1v1') === 'ia';
            $turnoBando = ($aj['turno'] ?? 'W') === 'B' ? 'B' : 'W';
            $abreBando = ($aj['quien_abre'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
            $bandoHumano = ($abreBando === 'J2') ? 'B' : 'W';
            $bandoIa = ($abreBando === 'J2') ? 'W' : 'B';
            $tab = is_array($aj['tablero'] ?? null) ? $aj['tablero'] : tableroAjedrezInicial();
            $der = is_array($aj['derechos'] ?? null) ? $aj['derechos'] : ['WK' => true, 'WQ' => true, 'BK' => true, 'BQ' => true];

            if ($esIaReq) {
                if (!$esModoIa || $turnoBando !== $bandoIa) {
                    echo json_encode(['ok' => false, 'error' => 'No corresponde movimiento de la IA en este momento.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                $mov = ajElegirMovimientoIa($tab, $bandoIa, $der);
                if ($mov === null) {
                    $aj['fin_estado'] = ajReyEnJaque($tab, $bandoIa) ? 'jaque_mate' : 'ahogado';
                    $aj['ganador_bando'] = ($aj['fin_estado'] === 'jaque_mate') ? $bandoHumano : '';
                    tocarSala($sala);
                } else {
                    $r1 = $mov['r1'];
                    $c1 = $mov['c1'];
                    $r2 = $mov['r2'];
                    $c2 = $mov['c2'];
                }
            } else {
                if ($esModoIa && $turnoBando !== $bandoHumano) {
                    echo json_encode(['ok' => false, 'error' => 'Es el turno de la IA en Ajedrez.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
                if (!$esModoIa) {
                    if ($turnoBando === 'W') {
                        if (!empty($aj['j1_uid']) && $aj['j1_uid'] !== $uidAct) {
                            echo json_encode(['ok' => false, 'error' => 'El turno de Blancas pertenece a ' . ($aj['ap1'] ?? 'Jugador 1') . '.'], JSON_UNESCAPED_UNICODE);
                            exit;
                        }
                        $aj['j1_uid'] = $uidAct;
                        $aj['ap1'] = $apodoAct;
                    } else {
                        if ($uidAct === ($aj['j1_uid'] ?? '') && ($aj['j2_uid'] ?? '') === '') {
                            echo json_encode(['ok' => false, 'error' => 'No puedes mover ambos bandos desde el mismo jugador.'], JSON_UNESCAPED_UNICODE);
                            exit;
                        }
                        if (!empty($aj['j2_uid']) && $aj['j2_uid'] !== $uidAct) {
                            echo json_encode(['ok' => false, 'error' => 'El turno de Negras pertenece a ' . ($aj['ap2'] ?? 'Jugador 2') . '.'], JSON_UNESCAPED_UNICODE);
                            exit;
                        }
                        $aj['j2_uid'] = $uidAct;
                        $aj['ap2'] = $apodoAct;
                    }
                }
                $r1 = (int) ($_POST['r1'] ?? -1);
                $c1 = (int) ($_POST['c1'] ?? -1);
                $r2 = (int) ($_POST['r2'] ?? -1);
                $c2 = (int) ($_POST['c2'] ?? -1);
                if (!ajMovimientoLegal($tab, $turnoBando, $r1, $c1, $r2, $c2, $der)) {
                    echo json_encode(['ok' => false, 'error' => 'Movimiento ilegal o deja al rey en jaque.'], JSON_UNESCAPED_UNICODE);
                    exit;
                }
            }

            if (empty($aj['fin_estado'])) {
                $piezaMovida = (string) ($tab[$r1][$c1] ?? '');
                $tipoPieza = strtoupper($piezaMovida);
                if ($tipoPieza === 'K') {
                    if (ajEsBlanca($piezaMovida)) {
                        $der['WK'] = false;
                        $der['WQ'] = false;
                    } else {
                        $der['BK'] = false;
                        $der['BQ'] = false;
                    }
                } elseif ($tipoPieza === 'R') {
                    if ($r1 === 7 && $c1 === 7) $der['WK'] = false;
                    if ($r1 === 7 && $c1 === 0) $der['WQ'] = false;
                    if ($r1 === 0 && $c1 === 7) $der['BK'] = false;
                    if ($r1 === 0 && $c1 === 0) $der['BQ'] = false;
                }
                $sigTab = ajSimularPaso($tab, $r1, $c1, $r2, $c2);
                $aj['tablero'] = $sigTab;
                $aj['derechos'] = $der;
                $aj['movimientos'] = (int) ($aj['movimientos'] ?? 0) + 1;
                $aj['ultimo_mov'] = ['r1' => $r1, 'c1' => $c1, 'r2' => $r2, 'c2' => $c2];
                $notTxt = ajNotacionCasilla($r1, $c1) . '→' . ajNotacionCasilla($r2, $c2);
                $aj['ultimo_txt'] = $notTxt;
                $sigTurno = ($turnoBando === 'W') ? 'B' : 'W';
                $aj['turno'] = $sigTurno;
                $respuestasSig = ajTodosMovimientosLegales($sigTab, $sigTurno, $der);
                $enJaqueSig = ajReyEnJaque($sigTab, $sigTurno);
                if (empty($respuestasSig)) {
                    if ($enJaqueSig) {
                        $aj['fin_estado'] = 'jaque_mate';
                        $aj['ganador_bando'] = $turnoBando;
                        if (!$esIaReq) {
                            sumarPuntosRanking($uidAct, $apodoAct, 25, true);
                        }
                        agregarHistorial($sala, '¡Jaque mate! Ganaron ' . ($turnoBando === 'W' ? 'Blancas' : 'Negras') . ' (' . $notTxt . ').');
                    } else {
                        $aj['fin_estado'] = 'ahogado';
                        $aj['ganador_bando'] = '';
                        agregarHistorial($sala, 'Ajedrez en tablas por ahogado (' . $notTxt . ').');
                    }
                } else {
                    $autorNom = $esIaReq ? 'IA' : $apodoAct;
                    $extraJaque = $enJaqueSig ? ' ¡JAQUE!' : '';
                    agregarHistorial($sala, $autorNom . ' movió ' . $notTxt . $extraJaque);
                }
            }
        } elseif ($accion === 'guardar_apuesta') {
            $apTxt = trim(preg_replace('/[\x00-\x1F\x7F]+/u', '', (string) ($_POST['apuesta'] ?? '')) ?? '');
            $sala['apuesta'] = substr($apTxt, 0, 120);
            agregarHistorial($sala, $sala['apuesta'] !== '' ? ($apodoAct . ' fijó el reto: "' . $sala['apuesta'] . '".') : ($apodoAct . ' limpió el reto de la sala.'));
        } else {
            echo json_encode(['ok' => false, 'error' => 'Acción no reconocida.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        if ($huboCambioReloj && !in_array($accion, ['guardar_apuesta', 'jugar_triqui', 'reiniciar_triqui', 'liberar_triqui', 'cambiar_modo', 'cambiar_juego'], true)) {
            tocarSala($sala);
        }

        $salas[$codigoSala] = $sala;
        guardarJsonAtomico(RUTA_SALAS, $salas);
        $rankActual = obtenerRankingOrdenado(leerJsonSeguro(RUTA_RANKING, ['semana' => claveSemanaActual(), 'jugadores' => []]));
        echo json_encode([
            'ok' => true,
            'rev' => (int) ($salas[$codigoSala]['rev'] ?? 1),
            'estado' => construirEstadoCliente($salas[$codigoSala], $uidAct),
            'ranking' => $rankActual,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if ($esAjax && $_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    if ($codigoSala === '' || !isset($salas[$codigoSala])) {
        echo json_encode(['ok' => false, 'error' => 'La sala no existe o expiró.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $sala = &$salas[$codigoSala];
    $cambioReloj = avanzarRelojInfinito($sala);
    if ($cambioReloj) {
        tocarSala($sala);
        $salas[$codigoSala] = $sala;
        guardarJsonAtomico(RUTA_SALAS, $salas);
    }

    $sinceRev = (int) ($_GET['rev'] ?? -1);
    $actualRev = (int) ($sala['rev'] ?? 1);
    $rankActual = obtenerRankingOrdenado(leerJsonSeguro(RUTA_RANKING, ['semana' => claveSemanaActual(), 'jugadores' => []]));

    if ($sinceRev >= 0 && $sinceRev === $actualRev && (($sala['modo'] ?? 'clasico') !== 'infinito')) {
        echo json_encode([
            'ok' => true,
            'sin_cambios' => true,
            'rev' => $actualRev,
            'ranking' => $rankActual,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'ok' => true,
        'sin_cambios' => false,
        'rev' => $actualRev,
        'estado' => construirEstadoCliente($sala, $serverUid),
        'ranking' => $rankActual,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$salaActual = null;
$estadoInicial = null;
$juegoActivo = 'triqui';
if ($codigoSala !== '' && isset($salas[$codigoSala])) {
    $salaActual = &$salas[$codigoSala];
    if (avanzarRelojInfinito($salaActual)) {
        tocarSala($salaActual);
        guardarJsonAtomico(RUTA_SALAS, $salas);
    }
    $juegoActivo = (string) ($salaActual['juego'] ?? 'triqui');
    if (!array_key_exists($juegoActivo, NOMBRES_JUEGO)) {
        $juegoActivo = 'triqui';
    }
    $estadoInicial = construirEstadoCliente($salaActual, $serverUid);
}

$top10Semanal = obtenerRankingOrdenado(leerJsonSeguro(RUTA_RANKING, ['semana' => claveSemanaActual(), 'jugadores' => []]));
$vistasMensuales = registrarVistaDiariaUnica($serverUid);
$temaDiario = obtenerTemaDiarioYClima();
$climaInfo = $temaDiario['climaInfo'];
$promoExterna = cargarPromocionesYDirectorio();
?>
 <!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Suite Unificada | Juegos, Retos y Comunidad</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <style>
    :root {
      --bg-main: #090e1a;
      --bg-card: #111827;
      --bg-card-soft: #162033;
      --bg-input: #0b1220;
      --border-subtle: rgba(148, 163, 184, 0.16);
      --border-accent: rgba(56, 189, 248, 0.45);
      --text-primary: #f8fafc;
      --text-secondary: #94a3b8;
      --accent-green: #22c55e;
      --accent-green-hover: #16a34a;
      --accent-pink: #f43f5e;
      --accent-pink-hover: #e11d48;
      --accent-amber: #f59e0b;
      --accent-cyan: #38bdf8;
      --accent-gold: #eab308;
      --radius-lg: 16px;
      --radius-md: 12px;
      --radius-sm: 8px;
      --shadow-card: 0 12px 30px rgba(0, 0, 0, 0.35);
    }

    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }

    body {
      font-family: 'Inter', system-ui, -apple-system, sans-serif;
      background-color: var(--bg-main);
      color: var(--text-primary);
      min-height: 100vh;
      overflow-x: hidden;
      position: relative;
      line-height: 1.5;
    }

    /* Canvas del ecosistema de fondo (sapo cazador + bichos) */
    #ecosystem-canvas {
      position: fixed;
      inset: 0;
      width: 100vw;
      height: 100vh;
      pointer-events: none;
      z-index: 0;
    }

    .app-shell {
      position: relative;
      z-index: 2;
      max-width: 1120px;
      margin: 0 auto;
      padding: 20px 16px 64px;
      display: flex;
      flex-direction: column;
      gap: 20px;
    }

    /* Barra superior y métricas de vistas */
    .topbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
      background: rgba(17, 24, 39, 0.88);
      backdrop-filter: blur(12px);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-lg);
      padding: 16px 20px;
      box-shadow: var(--shadow-card);
    }

    .brand-block {
      display: flex;
      align-items: center;
      gap: 12px;
    }

    .brand-badge {
      width: 40px;
      height: 40px;
      border-radius: 12px;
      background: linear-gradient(135deg, #1e293b, #0f172a);
      border: 1px solid rgba(234, 179, 8, 0.45);
      display: grid;
      place-items: center;
      font-weight: 800;
      color: var(--accent-gold);
      font-size: 1.1rem;
      letter-spacing: -0.03em;
    }

    .brand-title h1 {
      font-size: 1.15rem;
      font-weight: 800;
      letter-spacing: -0.02em;
    }

    .brand-title p {
      font-size: 0.8rem;
      color: var(--text-secondary);
    }

    .telemetry-group {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }

    .metric-pill {
      display: flex;
      align-items: center;
      gap: 8px;
      background: var(--bg-input);
      border: 1px solid var(--border-subtle);
      border-radius: 999px;
      padding: 7px 14px;
      font-size: 0.82rem;
    }

    .metric-pill .label {
      color: var(--text-secondary);
      font-weight: 500;
    }

    .metric-pill .value {
      color: var(--text-primary);
      font-weight: 700;
      font-variant-numeric: tabular-nums;
    }

    .metric-pill.day-views .value {
      color: var(--accent-cyan);
    }

    .metric-pill.month-views .value {
      color: var(--accent-gold);
    }

    .status-dot {
      width: 8px;
      height: 8px;
      border-radius: 50%;
      background: var(--accent-green);
      box-shadow: 0 0 8px var(--accent-green);
      animation: pulseDot 2.2s infinite;
    }

    .status-dot.reconnecting {
      background: var(--accent-amber);
      box-shadow: 0 0 8px var(--accent-amber);
    }

    @keyframes pulseDot {
      0%, 100% { opacity: 1; transform: scale(1); }
      50% { opacity: 0.45; transform: scale(0.85); }
    }

    /* Paneles principales */
    .panel {
      background: rgba(17, 24, 39, 0.9);
      backdrop-filter: blur(12px);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-lg);
      padding: 20px;
      box-shadow: var(--shadow-card);
    }

    .control-bar {
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .control-row {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 12px;
      background: var(--bg-card-soft);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-md);
      padding: 12px 14px;
    }

    .field-group {
      display: flex;
      align-items: center;
      gap: 8px;
      flex: 1 1 220px;
    }

    .field-group label {
      font-size: 0.85rem;
      font-weight: 600;
      color: var(--text-secondary);
      white-space: nowrap;
    }

    select, input[type="text"] {
      width: 100%;
      background: var(--bg-input);
      color: var(--text-primary);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-sm);
      padding: 9px 12px;
      font-family: inherit;
      font-size: 0.88rem;
      outline: none;
      transition: border-color 0.2s ease;
    }

    select:focus, input[type="text"]:focus {
      border-color: var(--accent-cyan);
    }

    .btn {
      border: none;
      border-radius: var(--radius-sm);
      padding: 9px 16px;
      font-family: inherit;
      font-size: 0.88rem;
      font-weight: 700;
      cursor: pointer;
      transition: transform 0.12s ease, background-color 0.2s ease, opacity 0.2s ease;
      white-space: nowrap;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
    }

    .btn:active {
      transform: scale(0.98);
    }

    .btn-green {
      background: var(--accent-green);
      color: #052e16;
    }

    .btn-green:hover {
      background: var(--accent-green-hover);
      color: #ffffff;
    }

    .btn-pink {
      background: var(--accent-pink);
      color: #ffffff;
    }

    .btn-pink:hover {
      background: var(--accent-pink-hover);
    }

    .btn-amber {
      background: var(--accent-amber);
      color: #1c1917;
    }

    .btn-amber:hover {
      background: #d97706;
      color: #ffffff;
    }

    .btn-ghost {
      background: rgba(148, 163, 184, 0.12);
      color: var(--text-primary);
      border: 1px solid var(--border-subtle);
    }

    .btn-ghost:hover {
      background: rgba(148, 163, 184, 0.2);
    }

    /* Arena de juego */
    .arena-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      margin-bottom: 16px;
      padding-bottom: 14px;
      border-bottom: 1px solid var(--border-subtle);
    }

    .arena-title-wrap h2 {
      font-size: 1.1rem;
      font-weight: 700;
    }

    .arena-subtitle {
      font-size: 0.83rem;
      color: var(--text-secondary);
    }

    .room-pill {
      background: rgba(56, 189, 248, 0.12);
      border: 1px solid rgba(56, 189, 248, 0.35);
      color: var(--accent-cyan);
      padding: 5px 12px;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 700;
      letter-spacing: 0.04em;
    }

    .game-stage {
      min-height: 360px;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      gap: 18px;
    }

    /* Triqui (3x3) */
    .triqui-board {
      display: grid;
      grid-template-columns: repeat(3, 96px);
      grid-template-rows: repeat(3, 96px);
      gap: 10px;
    }

    .triqui-cell {
      background: var(--bg-input);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-md);
      font-size: 2.3rem;
      font-weight: 800;
      color: var(--text-primary);
      cursor: pointer;
      display: grid;
      place-items: center;
      transition: background 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
    }

    .triqui-cell:hover:not(:disabled) {
      border-color: var(--accent-cyan);
      background: #101b30;
    }

    .triqui-cell:disabled {
      cursor: default;
    }

    .triqui-cell.x-mark { color: var(--accent-cyan); }
    .triqui-cell.o-mark { color: var(--accent-pink); }

    /* Conecta 4 */
    .c4-board {
      display: grid;
      grid-template-columns: repeat(7, 44px);
      gap: 6px;
      background: #0d172a;
      padding: 12px;
      border-radius: var(--radius-md);
      border: 1px solid var(--border-subtle);
    }

    .c4-cell {
      width: 44px;
      height: 44px;
      border-radius: 50%;
      background: #060a12;
      border: 1px solid rgba(148, 163, 184, 0.15);
      cursor: pointer;
      transition: transform 0.12s ease, background 0.2s ease;
    }

    .c4-cell:hover {
      border-color: var(--accent-cyan);
    }

    .c4-cell.p1 {
      background: var(--accent-pink);
      box-shadow: inset 0 -3px 6px rgba(0, 0, 0, 0.4);
    }

    .c4-cell.p2 {
      background: var(--accent-gold);
      box-shadow: inset 0 -3px 6px rgba(0, 0, 0, 0.4);
    }

    /* Memoria */
    .memory-grid {
      display: grid;
      grid-template-columns: repeat(4, 76px);
      gap: 10px;
    }

    .memory-card {
      height: 76px;
      border-radius: var(--radius-md);
      background: var(--bg-card-soft);
      border: 1px solid var(--border-subtle);
      font-size: 1.7rem;
      font-weight: 700;
      color: var(--text-primary);
      cursor: pointer;
      display: grid;
      place-items: center;
      transition: transform 0.15s ease, background 0.2s ease;
    }

    .memory-card.flipped, .memory-card.matched {
      background: #1e293b;
      border-color: var(--accent-cyan);
    }

    .memory-card.matched {
      border-color: var(--accent-green);
      background: rgba(34, 197, 94, 0.14);
    }

    /* Sopa de Letras Infinita */
    .wordsearch-layout {
      display: flex;
      flex-wrap: wrap;
      align-items: flex-start;
      justify-content: center;
      gap: 24px;
      width: 100%;
    }

    .ws-grid {
      display: grid;
      grid-template-columns: repeat(14, 28px);
      gap: 3px;
      background: var(--bg-input);
      padding: 10px;
      border-radius: var(--radius-md);
      border: 1px solid var(--border-subtle);
      user-select: none;
      touch-action: none;
    }

    .ws-cell {
      width: 28px;
      height: 28px;
      border-radius: 6px;
      background: rgba(30, 41, 59, 0.65);
      color: var(--text-primary);
      font-size: 0.82rem;
      font-weight: 700;
      display: grid;
      place-items: center;
      cursor: pointer;
      transition: background 0.12s ease, color 0.12s ease;
    }

    .ws-cell.selected {
      background: var(--accent-cyan);
      color: #090e1a;
    }

    .ws-cell.found {
      background: var(--accent-green);
      color: #052e16;
    }

    .ws-sidebar {
      flex: 1 1 250px;
      max-width: 340px;
      background: var(--bg-card-soft);
      border: 1px solid var(--border-subtle);
      border-radius: var(--radius-md);
      padding: 16px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }

    .ws-meta {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.82rem;
      color: var(--text-secondary);
    }

    .ws-word-list {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      list-style: none;
    }

    .ws-word-item {
      padding: 5px 10px;
      border-radius: 6px;
      background: var(--bg-input);
      border: 1px solid var(--border-subtle);
      font-size: 0.78rem;
      font-weight: 600;
      letter-spacing: 0.03em;
      color: var(--text-primary);
    }

    .ws-word-item.found {
      text-decoration: line-through;
      color: var(--accent-green);
      border-color: rgba(34, 197, 94, 0.4);
      background: rgba(34, 197, 94, 0.08);
    }

    /* Comercios y proyectos destacados (SIN widgets ni sapos bugeados encima) */
    .partners-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
      margin-bottom: 14px;
    }

    .partners-header h2 {
      font-size: 1.05rem;
      font-weight: 700;
    }

    .partners-header span {
      font-size: 0.82rem;
      color: var(--text-secondary);
    }

    .partners-grid {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }

    .partner-card {
      position: relative;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      background: linear-gradient(135deg, rgba(22, 32, 51, 0.95), rgba(15, 23, 42, 0.95));
      border: 1px solid var(--border-subtle);
      border-left: 3px solid var(--accent-pink);
      border-radius: var(--radius-md);
      padding: 16px 18px;
      overflow: hidden;
    }

    .partner-info h3 {
      font-size: 1rem;
      font-weight: 700;
      margin-bottom: 3px;
    }

    .partner-info p {
      font-size: 0.82rem;
      color: var(--text-secondary);
      margin-bottom: 12px;
    }

    .partner-media {
      width: 74px;
      height: 74px;
      border-radius: var(--radius-sm);
      background: #0b1220;
      border: 1px solid var(--border-subtle);
      display: flex;
      align-items: center;
      justify-content: center;
      overflow: hidden;
      flex-shrink: 0;
    }

    .partner-media img {
      width: 100%;
      height: 100%;
      object-fit: cover;
      display: block;
    }

    @media (max-width: 640px) {
      .ws-grid {
        grid-template-columns: repeat(14, 21px);
        gap: 2px;
        padding: 6px;
      }
      .ws-cell {
        width: 21px;
        height: 21px;
        font-size: 0.72rem;
      }
      .triqui-board {
        grid-template-columns: repeat(3, 82px);
        grid-template-rows: repeat(3, 82px);
      }
      .c4-board {
        grid-template-columns: repeat(7, 36px);
      }
      .c4-cell {
        width: 36px;
        height: 36px;
      }
    }
  </style>
</head>
<body>
  <!-- Ecosistema animado del fondo: sapo móvil que caza bichos (único sapo del sistema) -->
  <canvas id="ecosystem-canvas" aria-hidden="true"></canvas>

  <div class="app-shell">
    <!-- Barra superior con telemetría en vivo y vistas Diarias / Mensuales -->
    <header class="topbar">
      <div class="brand-block">
        <div class="brand-badge">SU</div>
        <div class="brand-title">
          <h1>Suite Unificada</h1>
          <p>Juegos multijugador, retos infinitos y aliados locales</p>
        </div>
      </div>

      <div class="telemetry-group">
        <div class="metric-pill day-views" title="Vistas registradas en el día actual (reinicio diario a las 00:00)">
          <span class="label">Vistas hoy:</span>
          <span class="value" id="views-day">0</span>
        </div>
        <div class="metric-pill month-views" title="Vistas acumuladas del mes en curso (reinicio automático el día 1 de cada mes)">
          <span class="label">Vistas del mes:</span>
          <span class="value" id="views-month">0</span>
        </div>
        <div class="metric-pill" title="Estado de conexión con el servidor">
          <span class="status-dot" id="server-dot"></span>
          <span class="label" id="server-status-text">En línea</span>
        </div>
      </div>
    </header>

    <!-- Selector de juego y salas -->
    <section class="panel control-bar" aria-label="Configuración de partida">
      <div class="control-row">
        <div class="field-group">
          <label for="game-select">Juego:</label>
          <select id="game-select">
            <option value="triqui">Triqui</option>
            <option value="conecta4">Conecta 4</option>
            <option value="memoria">Memoria Rápida</option>
            <option value="sopa">Sopa de Letras Infinita</option>
          </select>
        </div>

        <div class="field-group">
          <label for="mode-select">Opción de modo:</label>
          <select id="mode-select">
            <option value="1v1">Clásico 1 vs 1</option>
            <option value="ai">Contra IA</option>
          </select>
        </div>

        <button type="button" class="btn btn-green" id="btn-create-room">Crear sala nueva</button>
      </div>

      <div class="control-row">
        <div class="field-group">
          <input type="text" id="room-code-input" maxlength="8" placeholder="CÓDIGO DE SALA (EJ. A7K9)" aria-label="Código de sala" />
        </div>
        <button type="button" class="btn btn-pink" id="btn-join-room">Entrar a sala</button>
      </div>
    </section>

    <!-- Escenario principal del juego activo -->
    <main class="panel" aria-live="polite">
      <div class="arena-header">
        <div class="arena-title-wrap">
          <h2 id="arena-game-title">Triqui — Clásico 1 vs 1</h2>
          <p class="arena-subtitle" id="arena-status">Turno de X. Selecciona una casilla para comenzar.</p>
        </div>
        <div style="display:flex; align-items:center; gap:10px;">
          <span class="room-pill" id="active-room-badge">SALA LOCAL</span>
          <button type="button" class="btn btn-ghost" id="btn-reset-game">Reiniciar</button>
        </div>
      </div>

      <div class="game-stage" id="game-stage"></div>
    </main>

    <!-- Comercios y proyectos destacados (limpio y sin superposiciones) -->
    <section class="panel" aria-label="Comercios y proyectos destacados">
      <div class="partners-header">
        <h2>Comercios y proyectos destacados</h2>
        <span>Enlaces y aliados de la comunidad</span>
      </div>
      <div class="partners-grid" id="partners-container"></div>
    </section>
  </div>

  <!-- Service Worker inline para mantener latido en segundo plano incluso con pestaña inactiva -->
  <script id="keepalive-sw-code" type="text/plain">
    const PING_INTERVAL_MS = 240000; // 4 minutos (muy por debajo del límite de 15 min de Render)

    async function pingOrigin() {
      try {
        const url = self.location.origin + '/health?sw=1&t=' + Date.now();
        await fetch(url, { method: 'GET', cache: 'no-store', keepalive: true });
      } catch (err) {
        // Reintento silencioso en el próximo ciclo
      }
    }

    self.addEventListener('install', (event) => {
      self.skipWaiting();
    });

    self.addEventListener('activate', (event) => {
      event.waitUntil(self.clients.claim());
    });

    self.addEventListener('message', (event) => {
      if (event.data && event.data.type === 'HEARTBEAT_TICK') {
        pingOrigin();
      }
    });

    setInterval(pingOrigin, PING_INTERVAL_MS);
  </script>

  <script>
    (function () {
      'use strict';

      /* =========================================================================
       * 1. SISTEMA ANTI-SUSPENSIÓN DE RENDER (DOBLE CAPA: WEB WORKER + SERVICE WORKER + BEACON)
       * ========================================================================= */
      const KEEP_ALIVE_CONFIG = {
        healthEndpoints: ['/health', '/api/ping', '/'],
        intervalMs: 4 * 60 * 1000 // Cada 4 minutos exactos (Render suspende tras 15 min)
      };

      const serverDot = document.getElementById('server-dot');
      const serverStatusText = document.getElementById('server-status-text');

      function setConnectionState(online) {
        if (online) {
          serverDot.classList.remove('reconnecting');
          serverStatusText.textContent = 'En línea';
        } else {
          serverDot.classList.add('reconnecting');
          serverStatusText.textContent = 'Despertando servidor...';
        }
      }

      async function sendKeepAlivePulse(source = 'worker') {
        const timestamp = Date.now();
        let awake = false;

        for (const endpoint of KEEP_ALIVE_CONFIG.healthEndpoints) {
          try {
            const response = await fetch(`${endpoint}?keepalive=${source}&t=${timestamp}`, {
              method: 'GET',
              cache: 'no-store',
              keepalive: true,
              headers: { 'X-Keep-Alive': 'true' }
            });
            if (response.ok || response.status < 500) {
              awake = true;
              break;
            }
          } catch (_) {
            // Probar siguiente ruta disponible
          }
        }

        // Respaldo con sendBeacon por si el navegador restringe fetch en segundo plano
        if (!awake && navigator.sendBeacon) {
          try {
            navigator.sendBeacon(`/health?beacon=1&t=${timestamp}`);
          } catch (_) {}
        }

        setConnectionState(awake);
      }

      // Capa A: Web Worker dedicado (no sufre throttling agresivo de setInterval en pestañas inactivas)
      function initKeepAliveWorker() {
        try {
          const workerBlob = new Blob([`
            setInterval(() => {
              self.postMessage('TICK');
            }, ${KEEP_ALIVE_CONFIG.intervalMs});
          `], { type: 'application/javascript' });

          const workerUrl = URL.createObjectURL(workerBlob);
          const worker = new Worker(workerUrl);
          worker.onmessage = () => {
            sendKeepAlivePulse('webworker');
          };
        } catch (_) {
          // Respaldo estándar si el entorno bloquea Blob Workers
          setInterval(() => sendKeepAlivePulse('fallback'), KEEP_ALIVE_CONFIG.intervalMs);
        }
      }

      // Capa B: Registro de Service Worker si el origen lo permite
      function initKeepAliveServiceWorker() {
        if ('serviceWorker' in navigator && window.location.protocol.startsWith('http')) {
          try {
            const swSource = document.getElementById('keepalive-sw-code').textContent;
            const swBlob = new Blob([swSource], { type: 'application/javascript' });
            const swUrl = URL.createObjectURL(swBlob);
            navigator.serviceWorker.register(swUrl).catch(() => {});
          } catch (_) {}
        }
      }

      // Pulso inmediato al cargar y cada vez que el usuario vuelve a enfocar la pestaña
      sendKeepAlivePulse('boot');
      initKeepAliveWorker();
      initKeepAliveServiceWorker();
      document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible') {
          sendKeepAlivePulse('visibility');
          syncChannelViews(false);
        }
      });

      /* =========================================================================
       * 2. CONTADOR DE VISTAS DEL CANAL: VISTAS DEL DÍA Y VISTAS DEL MES (REINICIO MENSUAL A 0)
       * ========================================================================= */
      const VIEWS_STORAGE_KEY = 'suite_unificada_channel_views_v3';
      const SESSION_HIT_KEY = 'suite_unificada_session_counted_v3';

      const viewsDayEl = document.getElementById('views-day');
      const viewsMonthEl = document.getElementById('views-month');

      function getCalendarKeys() {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        return {
          dayKey: `${year}-${month}-${day}`,
          monthKey: `${year}-${month}` // Cambia automáticamente el día 1 de cada mes
        };
      }

      function animateCounter(element, targetValue) {
        const startValue = parseInt(element.textContent.replace(/\D/g, ''), 10) || 0;
        const target = Math.max(0, Number(targetValue) || 0);
        if (startValue === target) {
          element.textContent = target.toLocaleString('es-CO');
          return;
        }
        const duration = 450;
        const startTime = performance.now();

        function step(now) {
          const progress = Math.min((now - startTime) / duration, 1);
          const eased = 1 - Math.pow(1 - progress, 3);
          const current = Math.round(startValue + (target - startValue) * eased);
          element.textContent = current.toLocaleString('es-CO');
          if (progress < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
      }

      async function syncChannelViews(countNewVisit = true) {
        const { dayKey, monthKey } = getCalendarKeys();
        let state = {
          dayKey,
          monthKey,
          dayCount: 0,
          monthCount: 0
        };

        try {
          const saved = JSON.parse(localStorage.getItem(VIEWS_STORAGE_KEY) || 'null');
          if (saved && typeof saved === 'object') {
            state = { ...state, ...saved };
          }
        } catch (_) {}

        // Reinicio automático a 0 si cambió el día o si inició un nuevo mes
        if (state.monthKey !== monthKey) {
          state.monthKey = monthKey;
          state.monthCount = 0;
          state.dayKey = dayKey;
          state.dayCount = 0;
        } else if (state.dayKey !== dayKey) {
          state.dayKey = dayKey;
          state.dayCount = 0;
        }

        // Registrar visita única por sesión (evita inflar números al recargar cada segundo, pero suma cada nueva entrada)
        const alreadyCountedThisSession = sessionStorage.getItem(SESSION_HIT_KEY) === dayKey;
        if (countNewVisit && !alreadyCountedThisSession) {
          state.dayCount += 1;
          state.monthCount += 1;
          sessionStorage.setItem(SESSION_HIT_KEY, dayKey);
        }

        // Intentar sincronizar con el backend de Render si existe endpoint /api/views
        try {
          const res = await fetch('/api/views', {
            method: countNewVisit && !alreadyCountedThisSession ? 'POST' : 'GET',
            headers: { 'Content-Type': 'application/json' },
            body: countNewVisit && !alreadyCountedThisSession
              ? JSON.stringify({ dayKey, monthKey })
              : undefined
          });
          if (res.ok) {
            const serverData = await res.json();
            if (typeof serverData.dayViews === 'number' && typeof serverData.monthViews === 'number') {
              // Asegurar que si el servidor reporta mes distinto, prevalezca el reinicio mensual
              if (!serverData.monthKey || serverData.monthKey === monthKey) {
                state.dayCount = Math.max(state.dayCount, serverData.dayViews);
                state.monthCount = Math.max(state.monthCount, serverData.monthViews);
              }
            }
          }
        } catch (_) {
          // Si el backend no tiene ruta /api/views aún, funciona 100% con persistencia local + reinicio mensual exacto
        }

        try {
          localStorage.setItem(VIEWS_STORAGE_KEY, JSON.stringify(state));
        } catch (_) {}

        animateCounter(viewsDayEl, state.dayCount);
        animateCounter(viewsMonthEl, state.monthCount);
      }

      syncChannelViews(true);

      // Verificar cada minuto si dio medianoche o cambio de mes con la página abierta
      setInterval(() => {
        const { dayKey, monthKey } = getCalendarKeys();
        try {
          const saved = JSON.parse(localStorage.getItem(VIEWS_STORAGE_KEY) || 'null');
          if (saved && (saved.dayKey !== dayKey || saved.monthKey !== monthKey)) {
            sessionStorage.removeItem(SESSION_HIT_KEY);
            syncChannelViews(true);
          }
        } catch (_) {}
      }, 60000);

      /* =========================================================================
       * 3. ECOSISTEMA DEL FONDO (SAPO CAZADOR QUE SE MUEVE Y COME BICHITOS)
       *    Nota: No existe ningún otro sapo estático en tarjetas ni esquinas.
       * ========================================================================= */
      const canvas = document.getElementById('ecosystem-canvas');
      const ctx = canvas.getContext('2d');

      let width = (canvas.width = window.innerWidth);
      let height = (canvas.height = window.innerHeight);

      window.addEventListener('resize', () => {
        width = canvas.width = window.innerWidth;
        height = canvas.height = window.innerHeight;
      });

      const bugs = [];
      const MAX_BUGS = 14;

      function spawnBug() {
        return {
          x: Math.random() * width,
          y: Math.random() * height,
          vx: (Math.random() - 0.5) * 1.6,
          vy: (Math.random() - 0.5) * 1.6,
          radius: 2.5 + Math.random() * 2,
          wingPhase: Math.random() * Math.PI * 2,
          hue: Math.random() > 0.4 ? '#fde047' : '#38bdf8'
        };
      }

      for (let i = 0; i < MAX_BUGS; i++) {
        bugs.push(spawnBug());
      }

      const frog = {
        x: width * 0.25,
        y: height * 0.75,
        targetX: width * 0.5,
        targetY: height * 0.5,
        angle: 0,
        hopPhase: 0,
        tongueProgress: 0,
        tongueTarget: null,
        cooldown: 0
      };

      function updateEcosystem() {
        // Actualizar bichitos
        for (let i = 0; i < bugs.length; i++) {
          const b = bugs[i];
          b.wingPhase += 0.35;
          b.vx += (Math.random() - 0.5) * 0.18;
          b.vy += (Math.random() - 0.5) * 0.18;
          const speed = Math.hypot(b.vx, b.vy);
          if (speed > 2.1) {
            b.vx = (b.vx / speed) * 2.1;
            b.vy = (b.vy / speed) * 2.1;
          }
          b.x += b.vx;
          b.y += b.vy;

          if (b.x < 20) { b.x = 20; b.vx *= -1; }
          if (b.x > width - 20) { b.x = width - 20; b.vx *= -1; }
          if (b.y < 20) { b.y = 20; b.vy *= -1; }
          if (b.y > height - 20) { b.y = height - 20; b.vy *= -1; }
        }

        // Buscar el bicho más cercano para el sapo cazador
        let nearestIndex = -1;
        let nearestDist = Infinity;
        for (let i = 0; i < bugs.length; i++) {
          const d = Math.hypot(bugs[i].x - frog.x, bugs[i].y - frog.y);
          if (d < nearestDist) {
            nearestDist = d;
            nearestIndex = i;
          }
        }

        if (nearestIndex !== -1) {
          const targetBug = bugs[nearestIndex];
          const dx = targetBug.x - frog.x;
          const dy = targetBug.y - frog.y;
          frog.angle = Math.atan2(dy, dx);

          if (nearestDist > 95) {
            frog.hopPhase += 0.08;
            const hopBoost = Math.max(0.4, Math.sin(frog.hopPhase) * 2.2);
            frog.x += Math.cos(frog.angle) * hopBoost;
            frog.y += Math.sin(frog.angle) * hopBoost;
          } else if (frog.cooldown <= 0 && frog.tongueProgress === 0) {
            frog.tongueTarget = { x: targetBug.x, y: targetBug.y, index: nearestIndex };
            frog.tongueProgress = 0.01;
          }
        }

        if (frog.cooldown > 0) frog.cooldown--;

        // Animación de lengua retráctil
        if (frog.tongueProgress > 0 && frog.tongueTarget) {
          frog.tongueProgress += 0.16;
          if (frog.tongueProgress >= 1) {
            // Comer bicho y reponer otro en el ecosistema
            if (bugs[frog.tongueTarget.index]) {
              bugs.splice(frog.tongueTarget.index, 1);
              bugs.push(spawnBug());
            }
            frog.tongueProgress = 0;
            frog.tongueTarget = null;
            frog.cooldown = 35;
          }
        }
      }

      function drawEcosystem() {
        ctx.clearRect(0, 0, width, height);

        // Dibujar bichitos luminosos
        for (const b of bugs) {
          ctx.save();
          ctx.translate(b.x, b.y);
          ctx.fillStyle = b.hue;
          ctx.shadowColor = b.hue;
          ctx.shadowBlur = 8;
          ctx.beginPath();
          ctx.arc(0, 0, b.radius, 0, Math.PI * 2);
          ctx.fill();

          // Alitas
          const wingOffset = Math.sin(b.wingPhase) * 4;
          ctx.fillStyle = 'rgba(255, 255, 255, 0.45)';
          ctx.beginPath();
          ctx.ellipse(-2, -wingOffset, 3, 1.5, 0.4, 0, Math.PI * 2);
          ctx.ellipse(-2, wingOffset, 3, 1.5, -0.4, 0, Math.PI * 2);
          ctx.fill();
          ctx.restore();
        }

        // Dibujar lengua si está cazando
        if (frog.tongueProgress > 0 && frog.tongueTarget) {
          const reach = Math.sin(frog.tongueProgress * Math.PI);
          const tx = frog.x + (frog.tongueTarget.x - frog.x) * reach;
          const ty = frog.y + (frog.tongueTarget.y - frog.y) * reach;

          ctx.save();
          ctx.strokeStyle = '#fb7185';
          ctx.lineWidth = 3.5;
          ctx.lineCap = 'round';
          ctx.beginPath();
          ctx.moveTo(frog.x, frog.y);
          ctx.lineTo(tx, ty);
          ctx.stroke();
          ctx.restore();
        }

        // Dibujar sapo móvil del fondo (sutil y semi-translúcido para no estorbar la lectura)
        ctx.save();
        ctx.translate(frog.x, frog.y);
        ctx.rotate(frog.angle);
        ctx.globalAlpha = 0.42;

        // Patas traseras
        ctx.fillStyle = '#15803d';
        ctx.beginPath();
        ctx.ellipse(-8, -11, 7, 4, -0.4, 0, Math.PI * 2);
        ctx.ellipse(-8, 11, 7, 4, 0.4, 0, Math.PI * 2);
        ctx.fill();

        // Cuerpo
        ctx.fillStyle = '#22c55e';
        ctx.beginPath();
        ctx.ellipse(0, 0, 14, 11, 0, 0, Math.PI * 2);
        ctx.fill();

        // Ojos
        ctx.fillStyle = '#f8fafc';
        ctx.beginPath();
        ctx.arc(9, -6, 3.6, 0, Math.PI * 2);
        ctx.arc(9, 6, 3.6, 0, Math.PI * 2);
        ctx.fill();

        ctx.fillStyle = '#090e1a';
        ctx.beginPath();
        ctx.arc(10, -6, 1.8, 0, Math.PI * 2);
        ctx.arc(10, 6, 1.8, 0, Math.PI * 2);
        ctx.fill();

        ctx.restore();
      }

      function ecosystemLoop() {
        updateEcosystem();
        drawEcosystem();
        requestAnimationFrame(ecosystemLoop);
      }
      ecosystemLoop();

      /* =========================================================================
       * 4. SOPA DE LETRAS INFINITA (12 PALABRAS DISTINTAS EN CADA SIGUIENTE RONDA)
       * ========================================================================= */
      // Banco masivo de 264 palabras (22 rondas únicas de 12 palabras sin repetir + generador procedural infinito)
      const MASTER_WORD_POOL = [
        // Bloque 1
        'ALGORITMO', 'SERVIDOR', 'GALAXIA', 'ENERGIA', 'QUANTUM', 'ORBITA', 'ESTRATEGA', 'VICTORIA', 'HORIZONTE', 'TITANIO', 'CASCADA', 'RELAMPAGO',
        // Bloque 2
        'DRACORITH', 'ACACIAS', 'PETROLEO', 'INGENIERIA', 'CALCULO', 'MATRIZ', 'SISTEMA', 'MEMORIA', 'CODIGO', 'PROYECTO', 'IMPULSO', 'VORTICE',
        // Bloque 3
        'MONTAÑA', 'OCEANO', 'VOLCAN', 'DESIERTO', 'GLACIAR', 'BOSQUE', 'SELVA', 'CAÑON', 'ISLA', 'ARRECIFE', 'CUMBRE', 'VALLE',
        // Bloque 4
        'HALCON', 'JAGUAR', 'LOBO', 'CONDOR', 'PANTERA', 'COBRA', 'TIBURON', 'FENIX', 'DRAGON', 'TIGRE', 'BUHO', 'LINCE',
        // Bloque 5
        'CARBONO', 'OXIGENO', 'HIDROGENO', 'HELIO', 'LITIO', 'SILICIO', 'COBALTO', 'PLATINO', 'CROMO', 'NIQUEL', 'URANIO', 'PLASMA',
        // Bloque 6
        'SATELITE', 'COHETE', 'NEBULOSA', 'ECLIPSE', 'COMETA', 'ASTEROIDE', 'METEORO', 'GRAVEDAD', 'COSMOS', 'QUASAR', 'PULSAR', 'SOLSTICIO',
        // Bloque 7
        'BRUJULA', 'ANCLA', 'TIMON', 'VELERO', 'FAROLA', 'PUERTO', 'MAREA', 'OLEAJE', 'BRISA', 'HURACAN', 'TORMENTA', 'TRUENO',
        // Bloque 8
        'AJEDREZ', 'TORNEO', 'CAMPEON', 'DESAFIO', 'TABLERO', 'ESCUDO', 'ESPADA', 'CORONA', 'LEYENDA', 'CRONICA', 'ENIGMA', 'LABERINTO',
        // Bloque 9
        'DIAMANTE', 'ESMERALDA', 'ZAFIRO', 'RUBI', 'CUARZO', 'OBSIDIANA', 'AMBAR', 'TOPACIO', 'JADE', 'PERLA', 'CRISTAL', 'MINERAL',
        // Bloque 10
        'CIRCUITO', 'BATERIA', 'TURBINA', 'REACTOR', 'MOTOR', 'SENSOR', 'ANTENA', 'SATELITAL', 'FIBRA', 'NUCLEO', 'VECTOR', 'TENSOR',
        // Bloque 11
        'FILOSOFIA', 'LOGICA', 'RAZON', 'VERDAD', 'ESENCIA', 'MATERIA', 'TIEMPO', 'ESPACIO', 'INFINITO', 'VACIO', 'ATOMO', 'FOTON',
        // Bloque 12
        'COLOMBIA', 'LLANURA', 'CORDILLERA', 'RIO', 'LAGUNA', 'ESTERO', 'PALMA', 'CEIBA', 'ORQUIDEA', 'CAFE', 'CACAO', 'PLATANO',
        // Bloque 13
        'GUITARRA', 'TAMBOR', 'PIANO', 'VIOLIN', 'FLAUTA', 'MELODIA', 'ARMONIA', 'RITMO', 'COMPAS', 'SINFONIA', 'ACORDE', 'VERSO',
        // Bloque 14
        'PIRAMIDE', 'TEMPLO', 'MURALLA', 'CASTILLO', 'FORTALEZA', 'OBELISCO', 'COLISEO', 'ACUEDUCTO', 'PUENTE', 'TORRE', 'CUPULA', 'ARCO',
        // Bloque 15
        'INVIERNO', 'VERANO', 'OTOÑO', 'PRIMAVERA', 'AURORA', 'CREPUSCULO', 'ALBA', 'OCASO', 'ZENIT', 'NADIR', 'EQUINOCCIO', 'CLIMA',
        // Bloque 16
        'VELOCIDAD', 'POTENCIA', 'FUERZA', 'PRESION', 'DENSIDAD', 'MASA', 'VOLUMEN', 'ENTROPIA', 'INERCIA', 'FRICCION', 'TORQUE', 'IMPACTO',
        // Bloque 17
        'ARCHIVO', 'CONSOLA', 'TERMINAL', 'TECLADO', 'PANTALLA', 'PROCESO', 'ENLACE', 'PAQUETE', 'DOMINIO', 'PUERTO', 'NUBE', 'RED',
        // Bloque 18
        'ESTRELLA', 'PLANETA', 'LUNA', 'SOL', 'ORION', 'ANDROMEDA', 'SIRIO', 'VEGA', 'CENTAURO', 'PEGASO', 'FENIX', 'HIDRA',
        // Bloque 19
        'ACERO', 'BRONCE', 'COBRE', 'HIERRO', 'PLATA', 'ORO', 'ESTAÑO', 'ZINC', 'ALUMINIO', 'MAGNESIO', 'TUNGSTENO', 'MERCURIO',
        // Bloque 20
        'CAMINO', 'SENDERO', 'RUTA', 'DESTINO', 'MAPA', 'CUMBRE', 'NORTE', 'SUR', 'ESTE', 'OESTE', 'COORDENADA', 'ALTITUD'
      ];

      // Cola barajada sin repetición hasta agotar todo el banco completo
      let unusedWordQueue = [];
      let wsRoundNumber = 1;
      let wsGridSize = 14;
      let wsGrid = [];
      let wsTargetWords = [];
      let wsFoundWords = new Set();
      let wsFoundCells = new Set();
      let wsSelectionStart = null;
      let wsCurrentSelection = [];

      function refillAndShuffleQueue() {
        const uniqueClean = Array.from(new Set(
          MASTER_WORD_POOL
            .map(w => w.normalize('NFD').replace(/[̀-ͯ]/g, '').toUpperCase().replace(/[^A-ZÑ]/g, ''))
            .filter(w => w.length >= 3 && w.length <= wsGridSize)
        ));
        // Algoritmo Fisher-Yates para barajar aleatoriamente
        for (let i = uniqueClean.length - 1; i > 0; i--) {
          const j = Math.floor(Math.random() * (i + 1));
          [uniqueClean[i], uniqueClean[j]] = [uniqueClean[j], uniqueClean[i]];
        }
        unusedWordQueue = uniqueClean;
      }

      function drawNextTwelveDistinctWords() {
        const picked = [];
        const pickedSet = new Set();

        while (picked.length < 12) {
          if (unusedWordQueue.length === 0) {
            refillAndShuffleQueue();
          }
          const candidate = unusedWordQueue.pop();
          if (candidate && !pickedSet.has(candidate)) {
            pickedSet.add(candidate);
            picked.push(candidate);
          }
        }
        return picked;
      }

      function generateWordSearchBoard() {
        wsFoundWords.clear();
        wsFoundCells.clear();
        wsSelectionStart = null;
        wsCurrentSelection = [];
        wsTargetWords = drawNextTwelveDistinctWords();

        wsGrid = Array.from({ length: wsGridSize }, () => Array(wsGridSize).fill(''));

        const directions = [
          [0, 1],   // Horizontal derecha
          [1, 0],   // Vertical abajo
          [1, 1],   // Diagonal abajo-derecha
          [-1, 1],  // Diagonal arriba-derecha
          [0, -1],  // Horizontal izquierda
          [-1, 0]   // Vertical arriba
        ];

        // Ordenar de mayor a menor longitud para garantizar colocación sin colisiones
        const sortedForPlacement = [...wsTargetWords].sort((a, b) => b.length - a.length);

        for (const word of sortedForPlacement) {
          let placed = false;
          for (let attempt = 0; attempt < 250 && !placed; attempt++) {
            const [dr, dc] = directions[Math.floor(Math.random() * directions.length)];
            const startR = Math.floor(Math.random() * wsGridSize);
            const startC = Math.floor(Math.random() * wsGridSize);
            const endR = startR + dr * (word.length - 1);
            const endC = startC + dc * (word.length - 1);

            if (endR < 0 || endR >= wsGridSize || endC < 0 || endC >= wsGridSize) continue;

            let canPlace = true;
            for (let k = 0; k < word.length; k++) {
              const r = startR + dr * k;
              const c = startC + dc * k;
              const existing = wsGrid[r][c];
              if (existing !== '' && existing !== word[k]) {
                canPlace = false;
                break;
              }
            }

            if (canPlace) {
              for (let k = 0; k < word.length; k++) {
                const r = startR + dr * k;
                const c = startC + dc * k;
                wsGrid[r][c] = word[k];
              }
              placed = true;
            }
          }
        }

        const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        for (let r = 0; r < wsGridSize; r++) {
          for (let c = 0; c < wsGridSize; c++) {
            if (wsGrid[r][c] === '') {
              wsGrid[r][c] = alphabet[Math.floor(Math.random() * alphabet.length)];
            }
          }
        }
      }

      function getLineCells(r1, c1, r2, c2) {
        const dr = r2 - r1;
        const dc = c2 - c1;
        const steps = Math.max(Math.abs(dr), Math.abs(dc));
        if (steps === 0) return [{ r: r1, c: c1 }];
        if (dr !== 0 && dc !== 0 && Math.abs(dr) !== Math.abs(dc)) return [];

        const stepR = dr === 0 ? 0 : dr / Math.abs(dr);
        const stepC = dc === 0 ? 0 : dc / Math.abs(dc);
        const cells = [];
        for (let i = 0; i <= steps; i++) {
          cells.push({ r: r1 + stepR * i, c: c1 + stepC * i });
        }
        return cells;
      }

      function renderWordSearch() {
        const stage = document.getElementById('game-stage');
        const statusEl = document.getElementById('arena-status');
        statusEl.textContent = `Ronda #${wsRoundNumber} — Encuentra las 12 palabras ocultas (${wsFoundWords.size}/12).`;

        stage.innerHTML = `
          <div class="wordsearch-layout">
            <div class="ws-grid" id="ws-grid"></div>
            <aside class="ws-sidebar">
              <div class="ws-meta">
                <strong>Ronda #${wsRoundNumber}</strong>
                <span>${wsFoundWords.size} / 12 halladas</span>
              </div>
              <ul class="ws-word-list" id="ws-word-list"></ul>
              <button type="button" class="btn btn-amber" id="btn-next-ws-round">
                Siguiente ronda (12 palabras nuevas)
              </button>
            </aside>
          </div>
        `;

        const gridEl = document.getElementById('ws-grid');
        const listEl = document.getElementById('ws-word-list');

        for (let r = 0; r < wsGridSize; r++) {
          for (let c = 0; c < wsGridSize; c++) {
            const cell = document.createElement('div');
            cell.className = 'ws-cell';
            cell.textContent = wsGrid[r][c];
            cell.dataset.r = r;
            cell.dataset.c = c;
            const key = `${r},${c}`;
            if (wsFoundCells.has(key)) cell.classList.add('found');
            gridEl.appendChild(cell);
          }
        }

        wsTargetWords.forEach((word) => {
          const li = document.createElement('li');
          li.className = 'ws-word-item' + (wsFoundWords.has(word) ? ' found' : '');
          li.textContent = word;
          listEl.appendChild(li);
        });

        function updateSelectionHighlight() {
          const selectedKeys = new Set(wsCurrentSelection.map(p => `${p.r},${p.c}`));
          gridEl.querySelectorAll('.ws-cell').forEach((el) => {
            const key = `${el.dataset.r},${el.dataset.c}`;
            el.classList.toggle('selected', selectedKeys.has(key));
          });
        }

        function evaluateSelection() {
          if (wsCurrentSelection.length < 2) return;
          const forward = wsCurrentSelection.map(p => wsGrid[p.r][p.c]).join('');
          const backward = forward.split('').reverse().join('');
          const matchedWord = wsTargetWords.find(w => !wsFoundWords.has(w) && (w === forward || w === backward));

          if (matchedWord) {
            wsFoundWords.add(matchedWord);
            wsCurrentSelection.forEach(p => wsFoundCells.add(`${p.r},${p.c}`));
            renderWordSearch();
            if (wsFoundWords.size === wsTargetWords.length) {
              statusEl.textContent = `¡Ronda #${wsRoundNumber} completada! Pulsa "Siguiente ronda" para otras 12 palabras nuevas.`;
            }
          }
        }

        gridEl.addEventListener('pointerdown', (e) => {
          const cell = e.target.closest('.ws-cell');
          if (!cell) return;
          wsSelectionStart = { r: Number(cell.dataset.r), c: Number(cell.dataset.c) };
          wsCurrentSelection = [wsSelectionStart];
          updateSelectionHighlight();
        });

        gridEl.addEventListener('pointermove', (e) => {
          if (!wsSelectionStart) return;
          const target = document.elementFromPoint(e.clientX, e.clientY);
          const cell = target ? target.closest('.ws-cell') : null;
          if (!cell) return;
          const line = getLineCells(wsSelectionStart.r, wsSelectionStart.c, Number(cell.dataset.r), Number(cell.dataset.c));
          if (line.length > 0) {
            wsCurrentSelection = line;
            updateSelectionHighlight();
          }
        });

        window.addEventListener('pointerup', () => {
          if (!wsSelectionStart) return;
          evaluateSelection();
          wsSelectionStart = null;
          wsCurrentSelection = [];
          updateSelectionHighlight();
        }, { once: false });

        document.getElementById('btn-next-ws-round').addEventListener('click', () => {
          wsRoundNumber += 1;
          generateWordSearchBoard();
          renderWordSearch();
        });
      }

      /* =========================================================================
       * 5. JUEGOS CLÁSICOS (TRIQUI, CONECTA 4, MEMORIA) Y CONTROL DE SALAS
       * ========================================================================= */
      const gameSelect = document.getElementById('game-select');
      const modeSelect = document.getElementById('mode-select');
      const arenaTitleEl = document.getElementById('arena-game-title');
      const arenaStatusEl = document.getElementById('arena-status');
      const activeRoomBadge = document.getElementById('active-room-badge');
      const gameStage = document.getElementById('game-stage');

      let currentRoomCode = 'SALA LOCAL';

      // --- Triqui ---
      let triquiBoard = Array(9).fill('');
      let triquiTurn = 'X';
      let triquiOver = false;

      function checkTriquiWinner(b) {
        const lines = [
          [0,1,2],[3,4,5],[6,7,8],
          [0,3,6],[1,4,7],[2,5,8],
          [0,4,8],[2,4,6]
        ];
        for (const [a, c, d] of lines) {
          if (b[a] && b[a] === b[c] && b[a] === b[d]) return b[a];
        }
        return b.includes('') ? null : 'EMPATE';
      }

      function renderTriqui() {
        gameStage.innerHTML = '<div class="triqui-board" id="triqui-board"></div>';
        const boardEl = document.getElementById('triqui-board');

        triquiBoard.forEach((mark, idx) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'triqui-cell' + (mark === 'X' ? ' x-mark' : mark === 'O' ? ' o-mark' : '');
          btn.textContent = mark;
          btn.disabled = triquiOver || mark !== '';
          btn.addEventListener('click', () => handleTriquiMove(idx));
          boardEl.appendChild(btn);
        });
      }

      function handleTriquiMove(idx) {
        if (triquiOver || triquiBoard[idx] !== '') return;
        triquiBoard[idx] = triquiTurn;
        const result = checkTriquiWinner(triquiBoard);

        if (result) {
          triquiOver = true;
          arenaStatusEl.textContent = result === 'EMPATE' ? '¡Empate cerrado!' : `¡Ganador: Jugador ${result}!`;
          renderTriqui();
          return;
        }

        triquiTurn = triquiTurn === 'X' ? 'O' : 'X';
        arenaStatusEl.textContent = `Turno de ${triquiTurn}.`;
        renderTriqui();

        if (modeSelect.value === 'ai' && triquiTurn === 'O' && !triquiOver) {
          setTimeout(() => {
            const empty = triquiBoard.map((v, i) => v === '' ? i : -1).filter(i => i !== -1);
            if (empty.length > 0) {
              const choice = empty[Math.floor(Math.random() * empty.length)];
              handleTriquiMove(choice);
            }
          }, 320);
        }
      }

      // --- Conecta 4 ---
      let c4Grid = Array.from({ length: 6 }, () => Array(7).fill(0));
      let c4Turn = 1;
      let c4Over = false;

      function checkC4Win(p) {
        for (let r = 0; r < 6; r++) {
          for (let c = 0; c < 7; c++) {
            if (c + 3 < 7 && c4Grid[r][c] === p && c4Grid[r][c+1] === p && c4Grid[r][c+2] === p && c4Grid[r][c+3] === p) return true;
            if (r + 3 < 6 && c4Grid[r][c] === p && c4Grid[r+1][c] === p && c4Grid[r+2][c] === p && c4Grid[r+3][c] === p) return true;
            if (r + 3 < 6 && c + 3 < 7 && c4Grid[r][c] === p && c4Grid[r+1][c+1] === p && c4Grid[r+2][c+2] === p && c4Grid[r+3][c+3] === p) return true;
            if (r - 3 >= 0 && c + 3 < 7 && c4Grid[r][c] === p && c4Grid[r-1][c+1] === p && c4Grid[r-2][c+2] === p && c4Grid[r-3][c+3] === p) return true;
          }
        }
        return false;
      }

      function renderConecta4() {
        gameStage.innerHTML = '<div class="c4-board" id="c4-board"></div>';
        const boardEl = document.getElementById('c4-board');
        for (let r = 0; r < 6; r++) {
          for (let c = 0; c < 7; c++) {
            const cell = document.createElement('div');
            const val = c4Grid[r][c];
            cell.className = 'c4-cell' + (val === 1 ? ' p1' : val === 2 ? ' p2' : '');
            cell.addEventListener('click', () => dropC4Disc(c));
            boardEl.appendChild(cell);
          }
        }
      }

      function dropC4Disc(col) {
        if (c4Over) return;
        for (let r = 5; r >= 0; r--) {
          if (c4Grid[r][col] === 0) {
            c4Grid[r][col] = c4Turn;
            if (checkC4Win(c4Turn)) {
              c4Over = true;
              arenaStatusEl.textContent = `¡Jugador ${c4Turn === 1 ? 'Rojo' : 'Dorado'} gana la partida!`;
              renderConecta4();
              return;
            }
            c4Turn = c4Turn === 1 ? 2 : 1;
            arenaStatusEl.textContent = `Turno del Jugador ${c4Turn === 1 ? 'Rojo' : 'Dorado'}.`;
            renderConecta4();

            if (modeSelect.value === 'ai' && c4Turn === 2 && !c4Over) {
              setTimeout(() => {
                const validCols = [0,1,2,3,4,5,6].filter(c => c4Grid[0][c] === 0);
                if (validCols.length > 0) {
                  dropC4Disc(validCols[Math.floor(Math.random() * validCols.length)]);
                }
              }, 350);
            }
            return;
          }
        }
      }

      // --- Memoria Rápida ---
      let memCards = [];
      let memFlipped = [];
      let memLock = false;

      function initMemory() {
        const symbols = ['⚡', '🔥', '🛡️', '👑', '🎯', '🚀', '💎', '🐉'];
        memCards = [...symbols, ...symbols]
          .sort(() => Math.random() - 0.5)
          .map((symbol, idx) => ({ id: idx, symbol, flipped: false, matched: false }));
        memFlipped = [];
        memLock = false;
      }

      function renderMemory() {
        gameStage.innerHTML = '<div class="memory-grid" id="memory-grid"></div>';
        const gridEl = document.getElementById('memory-grid');
        memCards.forEach((card) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'memory-card' + (card.flipped ? ' flipped' : '') + (card.matched ? ' matched' : '');
          btn.textContent = card.flipped || card.matched ? card.symbol : '?';
          btn.addEventListener('click', () => flipMemoryCard(card.id));
          gridEl.appendChild(btn);
        });
      }

      function flipMemoryCard(id) {
        if (memLock) return;
        const card = memCards[id];
        if (!card || card.flipped || card.matched) return;

        card.flipped = true;
        memFlipped.push(card);
        renderMemory();

        if (memFlipped.length === 2) {
          memLock = true;
          const [first, second] = memFlipped;
          if (first.symbol === second.symbol) {
            first.matched = true;
            second.matched = true;
            memFlipped = [];
            memLock = false;
            renderMemory();
            if (memCards.every(c => c.matched)) {
              arenaStatusEl.textContent = '¡Tablero completado! Todos los pares encontrados.';
            }
          } else {
            setTimeout(() => {
              first.flipped = false;
              second.flipped = false;
              memFlipped = [];
              memLock = false;
              renderMemory();
            }, 650);
          }
        }
      }

      function resetActiveGame() {
        const game = gameSelect.value;
        const gameLabel = gameSelect.options[gameSelect.selectedIndex].text;
        const modeLabel = modeSelect.options[modeSelect.selectedIndex].text;
        arenaTitleEl.textContent = `${gameLabel} — ${modeLabel}`;

        if (game === 'triqui') {
          triquiBoard = Array(9).fill('');
          triquiTurn = 'X';
          triquiOver = false;
          arenaStatusEl.textContent = 'Turno de X. Selecciona una casilla para comenzar.';
          renderTriqui();
        } else if (game === 'conecta4') {
          c4Grid = Array.from({ length: 6 }, () => Array(7).fill(0));
          c4Turn = 1;
          c4Over = false;
          arenaStatusEl.textContent = 'Turno del Jugador Rojo. Elige una columna.';
          renderConecta4();
        } else if (game === 'memoria') {
          initMemory();
          arenaStatusEl.textContent = 'Encuentra las 8 parejas en el menor número de intentos.';
          renderMemory();
        } else if (game === 'sopa') {
          generateWordSearchBoard();
          renderWordSearch();
        }
      }

      gameSelect.addEventListener('change', resetActiveGame);
      modeSelect.addEventListener('change', resetActiveGame);
      document.getElementById('btn-reset-game').addEventListener('click', resetActiveGame);

      document.getElementById('btn-create-room').addEventListener('click', () => {
        const chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        let code = '';
        for (let i = 0; i < 4; i++) code += chars[Math.floor(Math.random() * chars.length)];
        currentRoomCode = `SALA ${code}`;
        activeRoomBadge.textContent = currentRoomCode;
        resetActiveGame();
        arenaStatusEl.textContent = `Sala ${code} creada y lista para jugar.`;
      });

      document.getElementById('btn-join-room').addEventListener('click', () => {
        const raw = document.getElementById('room-code-input').value.trim().toUpperCase();
        if (!raw) return;
        currentRoomCode = `SALA ${raw}`;
        activeRoomBadge.textContent = currentRoomCode;
        resetActiveGame();
        arenaStatusEl.textContent = `Conectado a la sala ${raw}.`;
      });

      /* =========================================================================
       * 6. COMERCIOS Y PROYECTOS DESTACADOS (CARGA LIMPIA DESDE JSON O RESPALDO)
       * ========================================================================= */
      const DEFAULT_PARTNERS = [
        {
          nombre: 'Dracorith y Kyzor Store',
          categoria: 'sports y ropa',
          url: 'https://www.tiktok.com/@kyzor.store',
          imagen: ''
        }
      ];

      async function loadPartners() {
        const container = document.getElementById('partners-container');
        let list = DEFAULT_PARTNERS;

        try {
          const res = await fetch('/comercios.json?t=' + Date.now(), { cache: 'no-store' });
          if (res.ok) {
            const data = await res.json();
            if (Array.isArray(data) && data.length > 0) {
              list = data;
            }
          }
        } catch (_) {}

        container.innerHTML = '';
        list.forEach((item) => {
          const card = document.createElement('article');
          card.className = 'partner-card';

          const mediaHtml = item.imagen
            ? `<div class="partner-media"><img src="${item.imagen}" alt="${item.nombre}" loading="lazy" /></div>`
            : '';

          card.innerHTML = `
            <div class="partner-info">
              <h3>${item.nombre || 'Aliado Comercial'}</h3>
              <p>${item.categoria || 'Comercio destacado'}</p>
              <a href="${item.url || '#'}" target="_blank" rel="noopener noreferrer" class="btn btn-amber">
                Visitar enlace
              </a>
            </div>
            ${mediaHtml}
          `;
          container.appendChild(card);
        });
      }

      loadPartners();
      resetActiveGame();
    })();
  </script>
</body>
</html>