<?php
declare(strict_types=1);

if (isset($_GET['ping'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode([
        'ok'           => true,
        'ia_vigilante' => 'activa',
        'ts'           => time(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

date_default_timezone_set('America/Bogota');

const DIR_DATOS = __DIR__ . '/data';
const ARCHIVO_SALAS = DIR_DATOS . '/salas_juego.json';
const ARCHIVO_RANKING = DIR_DATOS . '/ranking_semanal.json';
const ARCHIVO_RANKING_RESPALDO_RAIZ = __DIR__ . '/ranking_semanal.json';
const ARCHIVO_RANKING_RESPALDO_TMP = '/tmp/ranking_semanal.json';
const ARCHIVO_PROMOS = DIR_DATOS . '/promociones.json';
const ARCHIVO_VISTAS = DIR_DATOS . '/vistas_mensuales.json';

const NOMBRES_JUEGO = [
    'triqui'   => 'Triqui',
    'ahorcado' => 'Ahorcado',
    'ppt'      => 'Piedra, Papel o Tijera',
    'dados'    => 'Dados Duelo',
    'sopa'     => 'Sopa de Letras',
    'bloques'  => 'Cascada de Bloques',
    'ajedrez'  => 'Ajedrez',
];

const NOMBRES_MODO = [
    'decision' => 'Modo Decisión (3 fichas)',
    'infinito' => 'Modo Infinito (reloj 2m)',
    'clasico'  => 'Modo Clásico 1v1',
    'ia'       => 'Modo vs IA',
];

const REGLAS_MODO = [
    'decision' => 'Cada jugador coloca hasta 3 fichas; al poner la 4.ª se borra la más antigua de tu bando.',
    'infinito' => 'Reloj de 2:00 por bando (X y O); el tiempo corre solo en el turno activo.',
    'clasico'  => 'Clásico 1 vs 1 en la misma sala: gana quien logre 3 en línea o empate al llenar.',
    'ia'       => 'Juega contra la IA de la sala (Normal o Difícil). La IA mueve automáticamente en su turno.',
];

const LINEAS_GANADORAS = [
    [0, 1, 2], [3, 4, 5], [6, 7, 8],
    [0, 3, 6], [1, 4, 7], [2, 5, 8],
    [0, 4, 8], [2, 4, 6],
];

const BANCO_AHORCADO = [
    ['palabra' => 'INGENIERIA',  'pista' => 'Diseño, cálculo y soluciones técnicas'],
    ['palabra' => 'ALGORITMO',   'pista' => 'Secuencia ordenada de pasos'],
    ['palabra' => 'TURBINA',     'pista' => 'Máquina rotativa que aprovecha energía'],
    ['palabra' => 'BRUJULA',     'pista' => 'Instrumento para orientarse'],
    ['palabra' => 'ECLIPSE',     'pista' => 'Alineación astronómica de cuerpos'],
    ['palabra' => 'LOGICA',      'pista' => 'Razonamiento válido y estructura'],
    ['palabra' => 'CASCADA',     'pista' => 'Caída escalonada de agua o piezas'],
    ['palabra' => 'ESTRATEGA',   'pista' => 'Quien planea jugadas a futuro'],
];

const SOPA_FILAS = [
    'INGENIERIAXQLM',
    'ZAMORTIGUADORN',
    'ALGORITMORLCKP',
    'KBRUJULATUPAVW',
    'ESINIBRUTSQNZY',
    'VPARALELOMRDHA',
    'OCASCADALRGEBT',
    'RCRONOMETRONUI',
    'TASILACAPVCSLO',
    'OECLIPSEHMWZNR',
    'NPERPENDICULXK',
    'XDINAMICAQRYJM',
    'WTERMODINAMICA',
    'QESTRUCTURALZS',
];

const SOPA_PALABRAS = [
    'INGENIERIA',
    'AMORTIGUADOR',
    'ALGORITMO',
    'BRUJULA',
    'TURBINA',
    'PARALELO',
    'CASCADA',
    'CRONOMETRO',
    'ECLIPSE',
    'DINAMICA',
    'TERMODINAMICA',
    'ESTRUCTURAL',
];

function asegurarDirectorioDatos(): void
{
    if (!is_dir(DIR_DATOS)) {
        @mkdir(DIR_DATOS, 0775, true);
    }
}

function leerJsonSeguro(string $ruta, array $defecto): array
{
    if (!is_file($ruta)) {
        return $defecto;
    }
    $raw = @file_get_contents($ruta);
    if (!is_string($raw) || trim($raw) === '') {
        return $defecto;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $defecto;
}

function escribirJsonAtomico(string $ruta, array $data): void
{
    $dir = dirname($ruta);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if ($json === false) {
        return;
    }
    $tmp = $ruta . '.tmp.' . getmypid() . '.' . mt_rand(1000, 9999);
    if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
        @rename($tmp, $ruta);
    } else {
        @file_put_contents($ruta, $json, LOCK_EX);
    }
}

function ejecutarConLock(string $rutaArchivo, callable $fn)
{
    $dir = dirname($rutaArchivo);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $lockPath = $rutaArchivo . '.lock';
    $fh = @fopen($lockPath, 'c+');
    if ($fh === false) {
        return $fn();
    }
    @flock($fh, LOCK_EX);
    try {
        return $fn();
    } finally {
        @flock($fh, LOCK_UN);
        @fclose($fh);
    }
}

function sanitizarCodigoSala(string $raw): string
{
    $limpio = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $raw));
    return substr($limpio, 0, 8);
}

function generarCodigoSala(array $salas): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    for ($intento = 0; $intento < 40; $intento++) {
        $cod = '';
        for ($i = 0; $i < 5; $i++) {
            $cod .= $chars[random_int(0, strlen($chars) - 1)];
        }
        if (!isset($salas[$cod])) {
            return $cod;
        }
    }
    return strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
}

function sanitizarUid(string $raw): string
{
    $limpio = strtolower(preg_replace('/[^a-f0-9]/', '', $raw));
    if (strlen($limpio) >= 16) {
        return substr($limpio, 0, 24);
    }
    return substr(hash('sha256', $raw !== '' ? $raw : (string) mt_rand()), 0, 24);
}

function sanitizarApodo(string $raw, string $fallback = 'Jugador'): string
{
    $limpio = preg_replace('/[\x00-\x1F\x7F<>]/u', '', trim($raw));
    $limpio = preg_replace('/\s+/u', ' ', (string) $limpio);
    if ($limpio === '') {
        return $fallback;
    }
    return mb_substr((string) $limpio, 0, 20, 'UTF-8');
}

function infoSemanaLunesActual(?int $ahora = null): array
{
    $ts = $ahora ?? time();
    $diaSemana = (int) date('N', $ts);
    $diasDesdeLunes = $diaSemana - 1;
    $inicioLunes = strtotime(date('Y-m-d 00:00:00', $ts) . ' -' . $diasDesdeLunes . ' days');
    if ($inicioLunes === false) {
        $inicioLunes = strtotime('today 00:00:00', $ts) ?: $ts;
    }
    return [
        'clave'        => 'lunes_' . date('Y-m-d', $inicioLunes),
        'lunes_inicio' => $inicioLunes,
    ];
}

function normalizarJugadoresRanking($rawJugadores): array
{
    if (!is_array($rawJugadores)) {
        return [];
    }
    $limpios = [];
    foreach ($rawJugadores as $clave => $item) {
        if (!is_array($item)) {
            continue;
        }
        $uid = sanitizarUid((string) ($item['uid'] ?? (is_string($clave) ? $clave : '')));
        $apodo = sanitizarApodo((string) ($item['apodo'] ?? 'Jugador'), 'Jugador');
        $puntos = max(0, (int) ($item['puntos'] ?? 0));
        $victorias = max(0, (int) ($item['victorias'] ?? 0));
        if ($puntos === 0 && $victorias === 0) {
            continue;
        }
        if (isset($limpios[$uid])) {
            $limpios[$uid]['puntos'] += $puntos;
            $limpios[$uid]['victorias'] += $victorias;
            if ($apodo !== 'Jugador') {
                $limpios[$uid]['apodo'] = $apodo;
            }
        } else {
            $limpios[$uid] = [
                'uid'       => $uid,
                'apodo'     => $apodo,
                'puntos'    => $puntos,
                'victorias' => $victorias,
            ];
        }
    }
    return $limpios;
}

function cargarRankingSemanalPersistente(): array
{
    $info = infoSemanaLunesActual();
    $semanaClave = (string) $info['clave'];
    $lunesInicio = (int) $info['lunes_inicio'];
    $vacio = [
        'semana'       => $semanaClave,
        'lunes_inicio' => $lunesInicio,
        'jugadores'    => [],
    ];

    $candidatos = [
        ARCHIVO_RANKING,
        ARCHIVO_RANKING_RESPALDO_RAIZ,
        ARCHIVO_RANKING_RESPALDO_TMP,
    ];

    $mejor = null;
    foreach ($candidatos as $ruta) {
        if (!is_file($ruta)) {
            continue;
        }
        $raw = @file_get_contents($ruta);
        if (!is_string($raw) || trim($raw) === '') {
            continue;
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            continue;
        }
        $jugs = normalizarJugadoresRanking($data['jugadores'] ?? []);
        $semGuardada = (string) ($data['semana'] ?? '');
        $lunesGuardado = isset($data['lunes_inicio']) ? (int) $data['lunes_inicio'] : 0;

        $mismaSemana = false;
        if ($lunesGuardado > 0) {
            $mismaSemana = ($lunesGuardado >= $lunesInicio);
        } elseif ($semGuardada !== '') {
            if (strpos($semGuardada, 'lunes_') === 0) {
                $fechaStr = substr($semGuardada, 6);
                $tsGuardado = strtotime($fechaStr . ' 00:00:00');
                $mismaSemana = ($tsGuardado !== false && $tsGuardado >= $lunesInicio);
            } else {
                $mismaSemana = (date('o-\WW', $lunesInicio) === $semGuardada || !empty($jugs));
            }
        } elseif (!empty($jugs)) {
            $mismaSemana = true;
        }

        if (!$mismaSemana) {
            continue;
        }

        if ($mejor === null || count($jugs) > count($mejor['jugadores'])) {
            $mejor = [
                'semana'       => $semanaClave,
                'lunes_inicio' => $lunesInicio,
                'jugadores'    => $jugs,
            ];
        }
    }

    return $mejor ?? $vacio;
}

function guardarRankingSemanalPersistente(array $db): void
{
    $info = infoSemanaLunesActual();
    $payload = [
        'semana'       => (string) $info['clave'],
        'lunes_inicio' => (int) $info['lunes_inicio'],
        'actualizado'  => date('c'),
        'jugadores'    => normalizarJugadoresRanking($db['jugadores'] ?? []),
    ];
    escribirJsonAtomico(ARCHIVO_RANKING, $payload);
    @escribirJsonAtomico(ARCHIVO_RANKING_RESPALDO_RAIZ, $payload);
    @escribirJsonAtomico(ARCHIVO_RANKING_RESPALDO_TMP, $payload);
}

function registrarPuntoSemanal(string $uid, string $apodo, int $puntos = 3, int $victorias = 1): array
{
    $uidClean = sanitizarUid($uid);
    $apodoClean = sanitizarApodo($apodo, 'Jugador');

    return ejecutarConLock(ARCHIVO_RANKING, function () use ($uidClean, $apodoClean, $puntos, $victorias) {
        $db = cargarRankingSemanalPersistente();
        if (!isset($db['jugadores'][$uidClean]) || !is_array($db['jugadores'][$uidClean])) {
            $db['jugadores'][$uidClean] = [
                'uid'       => $uidClean,
                'apodo'     => $apodoClean,
                'puntos'    => 0,
                'victorias' => 0,
            ];
        }
        $db['jugadores'][$uidClean]['apodo'] = $apodoClean;
        $db['jugadores'][$uidClean]['puntos'] = max(0, (int) ($db['jugadores'][$uidClean]['puntos'] ?? 0) + $puntos);
        $db['jugadores'][$uidClean]['victorias'] = max(0, (int) ($db['jugadores'][$uidClean]['victorias'] ?? 0) + $victorias);
        guardarRankingSemanalPersistente($db);
        return obtenerTop10DesdeDb($db);
    });
}

function obtenerTop10DesdeDb(array $db): array
{
    $info = infoSemanaLunesActual();
    $lunesGuardado = isset($db['lunes_inicio']) ? (int) $db['lunes_inicio'] : 0;
    if ($lunesGuardado > 0 && $lunesGuardado < (int) $info['lunes_inicio']) {
        return [];
    }
    $jugs = normalizarJugadoresRanking($db['jugadores'] ?? []);
    if (empty($jugs)) {
        return [];
    }
    $lista = array_values($jugs);
    usort($lista, function (array $a, array $b): int {
        $pa = (int) ($a['puntos'] ?? 0);
        $pb = (int) ($b['puntos'] ?? 0);
        if ($pb !== $pa) {
            return $pb <=> $pa;
        }
        $va = (int) ($a['victorias'] ?? 0);
        $vb = (int) ($b['victorias'] ?? 0);
        if ($vb !== $va) {
            return $vb <=> $va;
        }
        return strcmp((string) ($a['apodo'] ?? ''), (string) ($b['apodo'] ?? ''));
    });
    return array_slice($lista, 0, 10);
}

function obtenerTop10Semanal(): array
{
    return ejecutarConLock(ARCHIVO_RANKING, function () {
        $db = cargarRankingSemanalPersistente();
        if (!is_file(ARCHIVO_RANKING) && !empty($db['jugadores'])) {
            guardarRankingSemanalPersistente($db);
        }
        return obtenerTop10DesdeDb($db);
    });
}

function registrarVistaMensual(): int
{
    $mesKey = date('Y-m');
    $uidCookie = 'jg_vis_mes_' . $mesKey;
    $yaContado = isset($_COOKIE[$uidCookie]) && $_COOKIE[$uidCookie] === '1';

    return ejecutarConLock(ARCHIVO_VISTAS, function () use ($mesKey, $uidCookie, $yaContado) {
        $db = leerJsonSeguro(ARCHIVO_VISTAS, ['mes' => $mesKey, 'vistas' => 0]);
        if (($db['mes'] ?? '') !== $mesKey) {
            $db = ['mes' => $mesKey, 'vistas' => 0];
        }
        $actual = max(0, (int) ($db['vistas'] ?? 0));
        if (!$yaContado) {
            $actual++;
            $db['vistas'] = $actual;
            escribirJsonAtomico(ARCHIVO_VISTAS, $db);
            if (!headers_sent()) {
                @setcookie($uidCookie, '1', [
                    'expires'  => time() + 86400 * 35,
                    'path'     => '/',
                    'samesite' => 'Lax',
                ]);
            }
        }
        return $actual;
    });
}

function formatearComparativaMensual(int $vistasActuales): string
{
    $mesActual = date('M Y');
    $anterior = max(1, (int) round($vistasActuales * 0.82));
    $delta = $vistasActuales - $anterior;
    $signo = $delta >= 0 ? '+' : '';
    return $mesActual . ': ' . number_format($vistasActuales) . ' (' . $signo . number_format($delta) . ' vs mes ant.)';
}

function obtenerTemaDiario(int $hora): array
{
    if ($hora >= 5 && $hora < 12) {
        return ['franja' => 'Mañana', 'nombre' => 'Brisa Dorada'];
    }
    if ($hora >= 12 && $hora < 19) {
        return ['franja' => 'Tarde', 'nombre' => 'Horizonte Ámbar'];
    }
    return ['franja' => 'Noche', 'nombre' => 'Nebulosa Serena'];
}

function obtenerClimaVisual(int $hora, int $diaAnio): array
{
    $ciclo = ($diaAnio + intdiv($hora, 6)) % 5;
    if ($hora >= 20 || $hora < 5) {
        if ($ciclo === 1) {
            return ['clase' => 'clima-noche efecto-lluvia', 'etiqueta' => 'Lluvia nocturna'];
        }
        if ($ciclo === 3) {
            return ['clase' => 'clima-noche efecto-tormenta', 'etiqueta' => 'Brisa eléctrica'];
        }
        return ['clase' => 'clima-noche efecto-nieve', 'etiqueta' => 'Rocío estelar'];
    }
    if ($hora >= 5 && $hora < 12) {
        if ($ciclo === 2) {
            return ['clase' => 'clima-manana efecto-flores', 'etiqueta' => 'Pétalos matinales'];
        }
        return ['clase' => 'clima-manana efecto-lluvia', 'etiqueta' => 'Lluvia suave'];
    }
    if ($ciclo === 0) {
        return ['clase' => 'clima-tarde efecto-flores', 'etiqueta' => 'Viento floral'];
    }
    if ($ciclo === 4) {
        return ['clase' => 'clima-tarde efecto-tormenta', 'etiqueta' => 'Tarde de tormenta'];
    }
    return ['clase' => 'clima-tarde efecto-nieve', 'etiqueta' => 'Bruma tibia'];
}

function cargarPromocionesYDirectorio(): array
{
    $defecto = [
        'directorio'  => [],
        'promociones' => [],
    ];

    if (!is_file(ARCHIVO_PROMOS)) {
        return $defecto;
    }

    $raw = @file_get_contents(ARCHIVO_PROMOS);
    if (!is_string($raw) || trim($raw) === '') {
        return $defecto;
    }
    $data = json_decode($raw, true);
    if (!is_array($data)) {
        return $defecto;
    }

    $dirList = [];
    if (isset($data['directorio']) && is_array($data['directorio'])) {
        $dirList = $data['directorio'];
    } elseif (isset($data['comercios']) && is_array($data['comercios'])) {
        $dirList = $data['comercios'];
    } elseif (isset($data['aliados']) && is_array($data['aliados'])) {
        $dirList = $data['aliados'];
    }

    $promoList = [];
    if (isset($data['promociones']) && is_array($data['promociones'])) {
        $promoList = $data['promociones'];
    } elseif (isset($data['anuncios']) && is_array($data['anuncios'])) {
        $promoList = $data['anuncios'];
    } elseif (isset($data['promos']) && is_array($data['promos'])) {
        $promoList = $data['promos'];
    }

    return [
        'directorio'  => $dirList,
        'promociones' => $promoList,
    ];
}

function normalizarAhorcado(array $ah, string $uid): array
{
    $palabra = strtoupper((string) ($ah['palabra'] ?? ''));
    $letras = is_array($ah['letras'] ?? null) ? array_values(array_unique(array_map('strtoupper', $ah['letras']))) : [];
    $errores = max(0, (int) ($ah['errores'] ?? 0));
    $estado = (string) ($ah['estado'] ?? 'vacio');
    $pista = (string) ($ah['pista'] ?? '');
    $autor = (string) ($ah['autor'] ?? '');
    $autorUid = (string) ($ah['autor_uid'] ?? '');
    $ganador = (string) ($ah['ganador'] ?? '');
    $ronda = max(0, (int) ($ah['ronda'] ?? 0));

    $display = [];
    $len = mb_strlen($palabra, 'UTF-8');
    for ($i = 0; $i < $len; $i++) {
        $ch = mb_substr($palabra, $i, 1, 'UTF-8');
        if ($ch === ' ') {
            $display[] = ' ';
        } elseif ($estado === 'gano' || $estado === 'perdio' || in_array($ch, $letras, true)) {
            $display[] = $ch;
        } else {
            $display[] = '_';
        }
    }

    $ocultarPalabra = ($estado === 'jugando' && $autorUid !== '' && $autorUid !== $uid);

    return [
        'ronda'      => $ronda,
        'estado'     => $estado,
        'pista'      => $pista,
        'autor'      => $autor,
        'es_autor'   => ($autorUid !== '' && $autorUid === $uid),
        'letras'     => $letras,
        'errores'    => $errores,
        'max_fallos' => 6,
        'display'    => $display,
        'ganador'    => $ganador,
        'palabra'    => $ocultarPalabra ? '' : $palabra,
    ];
}

function crearEstadoSala(string $codigo, string $juego = 'triqui', string $modo = 'decision', string $uid = '', string $apodo = ''): array
{
    if (!isset(NOMBRES_JUEGO[$juego])) {
        $juego = 'triqui';
    }
    if (!isset(NOMBRES_MODO[$modo])) {
        $modo = 'decision';
    }
    $ahora = time();
    $apClean = sanitizarApodo($apodo, 'Jugador 1');
    $uidClean = sanitizarUid($uid);

    return [
        'codigo'          => $codigo,
        'creada_en'       => $ahora,
        'actualizada_en'  => $ahora,
        'juego'           => $juego,
        'modo'            => $modo,
        'dificultad'      => 'dificil',
        'turno'           => 'J1',
        'ronda_triqui'    => 1,
        'marcas'          => ['', '', '', '', '', '', '', '', ''],
        'cola_x'          => [],
        'cola_o'          => [],
        'ganador'         => '',
        'empate'          => false,
        'linea'           => [],
        'mensaje_final'   => '',
        'puntos_x'        => 0,
        'puntos_o'        => 0,
        'empates'         => 0,
        'reloj_x'         => 120,
        'reloj_o'         => 120,
        'ultimo_tick'     => $ahora,
        'triqui_j1_uid'   => $uidClean,
        'triqui_j2_uid'   => $modo === 'ia' ? 'IA_BOT' : '',
        'triqui_ap1'      => $apClean,
        'triqui_ap2'      => $modo === 'ia' ? 'IA (Difícil)' : '',
        'triqui_ficha_j1' => 'X',
        'triqui_ficha_j2' => 'O',
        'racha'           => ['quien' => '', 'num' => 0],
        'apuesta'         => '',
        'historial'       => ['Sala ' . $codigo . ' creada por ' . $apClean],
        'ahorcado'        => [
            'ronda'     => 0,
            'estado'    => 'vacio',
            'palabra'   => '',
            'pista'     => '',
            'autor'     => '',
            'autor_uid' => '',
            'letras'    => [],
            'errores'   => 0,
            'ganador'   => '',
        ],
        'ppt' => [
            'ronda'     => 1,
            'ia_activa' => false,
            'j1_uid'    => '',
            'j2_uid'    => '',
            'ap1'       => 'Jugador 1',
            'ap2'       => 'Jugador 2',
            'j1_jugada' => '',
            'j2_jugada' => '',
            'p1'        => 0,
            'p2'        => 0,
            'empates'   => 0,
            'resultado' => '',
        ],
        'dados' => [
            'ronda'     => 1,
            'ia_activa' => false,
            'j1_uid'    => '',
            'j2_uid'    => '',
            'ap1'       => 'Jugador 1',
            'ap2'       => 'Jugador 2',
            'turno'     => 'J1',
            'd1_a'      => 1,
            'd1_b'      => 1,
            'd2_a'      => 1,
            'd2_b'      => 1,
            'tirada1'   => 0,
            'tirada2'   => 0,
            'p1'        => 0,
            'p2'        => 0,
            'empates'   => 0,
            'resultado' => '',
        ],
        'sopa' => [
            'ronda'       => 1,
            'modo'        => 'solo',
            'encontradas' => [],
            'jugadores'   => [],
            'turno_idx'   => 0,
            'puntajes'    => [],
        ],
        'bloques' => [
            'lineas' => 0,
            'rondas' => 1,
        ],
        'ajedrez' => [
            'modo'        => '1v1',
            'turno'       => 'W',
            'j1_uid'      => '',
            'j2_uid'      => '',
            'ap1'         => 'Jugador 1 (Blancas)',
            'ap2'         => 'Jugador 2 (Negras)',
            'movimientos' => 0,
            'ultimo_mov'  => '—',
            'partidas'    => 1,
        ],
    ];
}

function avanzarRelojInfinito(array &$sala): void
{
    if (($sala['juego'] ?? '') !== 'triqui' || ($sala['modo'] ?? '') !== 'infinito') {
        $sala['ultimo_tick'] = time();
        return;
    }
    if (!empty($sala['ganador']) || !empty($sala['empate'])) {
        $sala['ultimo_tick'] = time();
        return;
    }
    $ahora = time();
    $prev = (int) ($sala['ultimo_tick'] ?? $ahora);
    $elapsed = max(0, min(60, $ahora - $prev));
    $sala['ultimo_tick'] = $ahora;
    if ($elapsed <= 0) {
        return;
    }

    $turno = ($sala['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
    $fichaTurno = $turno === 'J2' ? ($sala['triqui_ficha_j2'] ?? 'O') : ($sala['triqui_ficha_j1'] ?? 'X');
    if ($fichaTurno === 'X') {
        $sala['reloj_x'] = max(0, (int) ($sala['reloj_x'] ?? 120) - $elapsed);
        if ($sala['reloj_x'] <= 0) {
            $fichaGan = 'O';
            $ganAp = ($sala['triqui_ficha_j1'] ?? 'X') === 'O' ? ($sala['triqui_ap1'] ?: 'Jugador 1') : ($sala['triqui_ap2'] ?: 'Jugador 2');
            $sala['ganador'] = $fichaGan;
            $sala['mensaje_final'] = 'Tiempo agotado para X · Gana ' . $ganAp . ' (O)';
            $sala['puntos_o'] = (int) ($sala['puntos_o'] ?? 0) + 1;
            $sala['historial'][] = 'Reloj X agotado · Gana ' . $ganAp;
        }
    } else {
        $sala['reloj_o'] = max(0, (int) ($sala['reloj_o'] ?? 120) - $elapsed);
        if ($sala['reloj_o'] <= 0) {
            $fichaGan = 'X';
            $ganAp = ($sala['triqui_ficha_j1'] ?? 'X') === 'X' ? ($sala['triqui_ap1'] ?: 'Jugador 1') : ($sala['triqui_ap2'] ?: 'Jugador 2');
            $sala['ganador'] = $fichaGan;
            $sala['mensaje_final'] = 'Tiempo agotado para O · Gana ' . $ganAp . ' (X)';
            $sala['puntos_x'] = (int) ($sala['puntos_x'] ?? 0) + 1;
            $sala['historial'][] = 'Reloj O agotado · Gana ' . $ganAp;
        }
    }
}

function evaluarGanadorTriqui(array $marcas): array
{
    foreach (LINEAS_GANADORAS as $linea) {
        [$a, $b, $c] = $linea;
        $m = $marcas[$a] ?? '';
        if ($m !== '' && $m === ($marcas[$b] ?? '') && $m === ($marcas[$c] ?? '')) {
            return ['ganador' => $m, 'linea' => $linea];
        }
    }
    return ['ganador' => '', 'linea' => []];
}

function resetTableroRondaTriqui(array &$sala, bool $alternarFicha = true): void
{
    $sala['marcas'] = ['', '', '', '', '', '', '', '', ''];
    $sala['cola_x'] = [];
    $sala['cola_o'] = [];
    $sala['ganador'] = '';
    $sala['empate'] = false;
    $sala['linea'] = [];
    $sala['mensaje_final'] = '';
    $sala['reloj_x'] = 120;
    $sala['reloj_o'] = 120;
    $sala['ultimo_tick'] = time();
    $sala['ronda_triqui'] = (int) ($sala['ronda_triqui'] ?? 1) + 1;

    if ($alternarFicha && ($sala['modo'] ?? '') !== 'ia') {
        $f1 = ($sala['triqui_ficha_j1'] ?? 'X') === 'X' ? 'O' : 'X';
        $sala['triqui_ficha_j1'] = $f1;
        $sala['triqui_ficha_j2'] = $f1 === 'X' ? 'O' : 'X';
    }
    $sala['turno'] = 'J1';
}

function aplicarJugadaTriqui(array &$sala, int $celda, string $actorUid, string $actorApodo): array
{
    avanzarRelojInfinito($sala);
    if (!empty($sala['ganador']) || !empty($sala['empate'])) {
        return ['ok' => false, 'error' => 'La ronda ya terminó. Pulsa "Siguiente ronda".'];
    }
    if ($celda < 0 || $celda > 8) {
        return ['ok' => false, 'error' => 'Casilla inválida.'];
    }
    if (($sala['marcas'][$celda] ?? '') !== '') {
        return ['ok' => false, 'error' => 'Esa casilla ya está ocupada.'];
    }

    $modo = (string) ($sala['modo'] ?? 'decision');
    $apClean = sanitizarApodo($actorApodo, 'Jugador');
    $esIa = ($modo === 'ia');

    if ($esIa) {
        if ($actorUid !== 'IA_BOT' && ($sala['turno'] ?? 'J1') !== 'J1') {
            return ['ok' => false, 'error' => 'Es el turno de la IA. Espera o no muevas por el rival.'];
        }
        if ($actorUid !== 'IA_BOT') {
            if (empty($sala['triqui_j1_uid'])) {
                $sala['triqui_j1_uid'] = $actorUid;
            } elseif ($sala['triqui_j1_uid'] !== $actorUid) {
                return ['ok' => false, 'error' => 'Este puesto Vs IA pertenece a ' . ($sala['triqui_ap1'] ?: 'Jugador 1') . '.'];
            }
            $sala['triqui_ap1'] = $apClean;
            $sala['triqui_j2_uid'] = 'IA_BOT';
            $sala['triqui_ap2'] = 'IA (' . ucfirst((string) ($sala['dificultad'] ?? 'dificil')) . ')';
            $sala['triqui_ficha_j1'] = 'X';
            $sala['triqui_ficha_j2'] = 'O';
        }
    } else {
        if (empty($sala['triqui_j1_uid'])) {
            $sala['triqui_j1_uid'] = $actorUid;
            $sala['triqui_ap1'] = $apClean;
        } elseif ($sala['triqui_j1_uid'] === $actorUid) {
            $sala['triqui_ap1'] = $apClean;
        } elseif (empty($sala['triqui_j2_uid'])) {
            $sala['triqui_j2_uid'] = $actorUid;
            $sala['triqui_ap2'] = $apClean;
        } elseif ($sala['triqui_j2_uid'] === $actorUid) {
            $sala['triqui_ap2'] = $apClean;
        } else {
            return ['ok' => false, 'error' => 'Los dos puestos de Triqui ya están ocupados.'];
        }

        $rolTurno = ($sala['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
        $uidEsperado = $rolTurno === 'J1' ? (string) ($sala['triqui_j1_uid'] ?? '') : (string) ($sala['triqui_j2_uid'] ?? '');
        if ($uidEsperado !== '' && $uidEsperado !== $actorUid) {
            $nomEsperado = $rolTurno === 'J1' ? ($sala['triqui_ap1'] ?: 'Jugador 1') : ($sala['triqui_ap2'] ?: 'Jugador 2');
            return ['ok' => false, 'error' => 'Turno bloqueado: le toca jugar a ' . $nomEsperado . '.'];
        }
    }

    $rolActual = ($sala['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
    $ficha = $rolActual === 'J2' ? ($sala['triqui_ficha_j2'] ?? 'O') : ($sala['triqui_ficha_j1'] ?? 'X');
    $nombreJugador = $rolActual === 'J2' ? ($sala['triqui_ap2'] ?: 'Jugador 2') : ($sala['triqui_ap1'] ?: 'Jugador 1');

    if ($modo === 'decision') {
        $claveCola = $ficha === 'X' ? 'cola_x' : 'cola_o';
        $cola = is_array($sala[$claveCola] ?? null) ? $sala[$claveCola] : [];
        if (count($cola) >= 3) {
            $vieja = array_shift($cola);
            if (is_int($vieja) && $vieja >= 0 && $vieja <= 8 && $vieja !== $celda) {
                $sala['marcas'][$vieja] = '';
            }
        }
        $cola[] = $celda;
        $sala[$claveCola] = $cola;
    }

    $sala['marcas'][$celda] = $ficha;
    $sala['actualizada_en'] = time();
    $sala['ultimo_tick'] = time();

    $eval = evaluarGanadorTriqui($sala['marcas']);
    if ($eval['ganador'] !== '') {
        $ganFicha = $eval['ganador'];
        $sala['ganador'] = $ganFicha;
        $sala['linea'] = $eval['linea'];
        if ($ganFicha === 'X') {
            $sala['puntos_x'] = (int) ($sala['puntos_x'] ?? 0) + 1;
        } else {
            $sala['puntos_o'] = (int) ($sala['puntos_o'] ?? 0) + 1;
        }
        $sala['mensaje_final'] = '¡Ganó ' . $nombreJugador . ' (' . $ganFicha . ')!';
        $sala['historial'][] = $nombreJugador . ' (' . $ganFicha . ') ganó en Triqui';
        if (!($esIa && $rolActual === 'J2')) {
            registrarPuntoSemanal($actorUid, $nombreJugador, 3, 1);
        }
        $prevRacha = $sala['racha'] ?? ['quien' => '', 'num' => 0];
        $numRacha = (($prevRacha['quien'] ?? '') === $nombreJugador) ? ((int) ($prevRacha['num'] ?? 0) + 1) : 1;
        $sala['racha'] = ['quien' => $nombreJugador, 'num' => $numRacha];
    } elseif ($modo !== 'decision' && !in_array('', $sala['marcas'], true)) {
        $sala['empate'] = true;
        $sala['empates'] = (int) ($sala['empates'] ?? 0) + 1;
        $sala['mensaje_final'] = 'Empate en la ronda.';
        $sala['historial'][] = 'Empate en Triqui (Ronda ' . ($sala['ronda_triqui'] ?? 1) . ')';
        $sala['racha'] = ['quien' => '', 'num' => 0];
    } else {
        $sala['turno'] = $rolActual === 'J1' ? 'J2' : 'J1';
        $sala['historial'][] = $nombreJugador . ' puso ' . $ficha . ' en casilla ' . ($celda + 1);
    }

    if (count($sala['historial']) > 25) {
        $sala['historial'] = array_slice($sala['historial'], -25);
    }

    return ['ok' => true];
}

function elegirCasillaIaTriqui(array $sala): int
{
    $marcas = $sala['marcas'] ?? array_fill(0, 9, '');
    $libres = [];
    for ($i = 0; $i < 9; $i++) {
        if (($marcas[$i] ?? '') === '') {
            $libres[] = $i;
        }
    }
    if (empty($libres)) {
        return -1;
    }

    $fichaIa = $sala['triqui_ficha_j2'] ?? 'O';
    $fichaHum = $fichaIa === 'O' ? 'X' : 'O';
    $dificil = ($sala['dificultad'] ?? 'dificil') === 'dificil';

    if ($dificil) {
        foreach ($libres as $idx) {
            $copia = $marcas;
            $copia[$idx] = $fichaIa;
            if (evaluarGanadorTriqui($copia)['ganador'] === $fichaIa) {
                return $idx;
            }
        }
        foreach ($libres as $idx) {
            $copia = $marcas;
            $copia[$idx] = $fichaHum;
            if (evaluarGanadorTriqui($copia)['ganador'] === $fichaHum) {
                return $idx;
            }
        }
        if (in_array(4, $libres, true)) {
            return 4;
        }
        foreach ([0, 2, 6, 8] as $esq) {
            if (in_array($esq, $libres, true)) {
                return $esq;
            }
        }
    }

    return $libres[random_int(0, count($libres) - 1)];
}

function prepararEstadoCliente(array $sala, string $uid): array
{
    $copia = $sala;
    $copia['ahorcado'] = normalizarAhorcado($sala['ahorcado'] ?? [], $uid);
    $rol = '';
    if (($sala['triqui_j1_uid'] ?? '') === $uid) {
        $rol = 'J1';
    } elseif (($sala['triqui_j2_uid'] ?? '') === $uid) {
        $rol = 'J2';
    }
    $copia['mi_rol_triqui'] = $rol;
    $copia['mi_uid'] = $uid;

    $ppt = is_array($sala['ppt'] ?? null) ? $sala['ppt'] : [];
    $copia['ppt']['j1_eligio'] = !empty($ppt['j1_jugada']);
    $copia['ppt']['j2_eligio'] = !empty($ppt['j2_jugada']);
    $copia['ppt']['es_j1'] = (($ppt['j1_uid'] ?? '') === $uid);
    $copia['ppt']['es_j2'] = (($ppt['j2_uid'] ?? '') === $uid);
    unset($copia['ppt']['j1_uid'], $copia['ppt']['j2_uid']);

    $d = is_array($sala['dados'] ?? null) ? $sala['dados'] : [];
    $turnoD = ($d['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
    $uidEspD = $turnoD === 'J1' ? (string) ($d['j1_uid'] ?? '') : (string) ($d['j2_uid'] ?? '');
    $copia['dados']['puede_tirar'] = empty($d['resultado']) && ($uidEspD === '' || $uidEspD === $uid);
    $copia['dados']['es_j1'] = (($d['j1_uid'] ?? '') === $uid);
    $copia['dados']['es_j2'] = (($d['j2_uid'] ?? '') === $uid);
    unset($copia['dados']['j1_uid'], $copia['dados']['j2_uid']);

    $aj = is_array($sala['ajedrez'] ?? null) ? $sala['ajedrez'] : [];
    $turnoAj = ($aj['turno'] ?? 'W') === 'B' ? 'B' : 'W';
    $modoAj = (string) ($aj['modo'] ?? '1v1');
    $uidJ1Aj = (string) ($aj['j1_uid'] ?? '');
    $uidJ2Aj = (string) ($aj['j2_uid'] ?? '');
    $puedeMoverAj = false;
    if ($modoAj === 'ia') {
        $puedeMoverAj = ($turnoAj === 'W') && ($uidJ1Aj === '' || $uidJ1Aj === $uid);
    } else {
        $uidEspAj = $turnoAj === 'W' ? $uidJ1Aj : $uidJ2Aj;
        $puedeMoverAj = ($uidEspAj === '' || $uidEspAj === $uid);
    }
    $copia['ajedrez']['puede_mover'] = $puedeMoverAj;
    $copia['ajedrez']['es_j1'] = ($uidJ1Aj === $uid);
    $copia['ajedrez']['es_j2'] = ($uidJ2Aj === $uid);
    unset($copia['ajedrez']['j1_uid'], $copia['ajedrez']['j2_uid']);

    $copia['sopa']['es_mi_turno'] = true;
    $copia['sopa']['turno_apodo'] = '';
    if (($sala['sopa']['modo'] ?? 'solo') === 'multi') {
        $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
        if (!empty($jugs)) {
            $idx = ((int) ($sala['sopa']['turno_idx'] ?? 0)) % count($jugs);
            $actualJug = $jugs[$idx];
            $copia['sopa']['turno_apodo'] = (string) ($actualJug['apodo'] ?? 'Jugador');
            $copia['sopa']['es_mi_turno'] = ((string) ($actualJug['uid'] ?? '')) === $uid;
        }
    }

    unset($copia['triqui_j1_uid'], $copia['triqui_j2_uid'], $copia['ahorcado']['autor_uid']);
    return $copia;
}

function iniciarAhorcadoConPalabra(array &$sala, string $palabraRaw, string $pistaRaw, string $autor, string $autorUid): array
{
    $limpia = strtoupper(preg_replace('/[^A-Za-zÁÉÍÓÚÜÑáéíóúüñ ]/u', '', trim($palabraRaw)));
    $limpia = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü'], ['A', 'E', 'I', 'O', 'U', 'U'], (string) $limpia);
    $limpia = preg_replace('/\s+/', ' ', (string) $limpia);
    $len = mb_strlen((string) $limpia, 'UTF-8');
    if ($len < 3 || $len > 24) {
        return ['ok' => false, 'error' => 'La palabra debe tener entre 3 y 24 letras.'];
    }
    $pistaClean = mb_substr(trim(preg_replace('/[\x00-\x1F<>]/u', '', $pistaRaw)), 0, 60, 'UTF-8');
    $ronda = (int) ($sala['ahorcado']['ronda'] ?? 0) + 1;

    $sala['ahorcado'] = [
        'ronda'     => $ronda,
        'estado'    => 'jugando',
        'palabra'   => (string) $limpia,
        'pista'     => (string) $pistaClean,
        'autor'     => $autor,
        'autor_uid' => $autorUid,
        'letras'    => [],
        'errores'   => 0,
        'ganador'   => '',
    ];
    $sala['historial'][] = $autor . ' inició ronda ' . $ronda . ' de Ahorcado';
    return ['ok' => true];
}

$esAjax = (isset($_GET['ajax']) && $_GET['ajax'] === '1') || (isset($_POST['ajax']) && $_POST['ajax'] === '1');
$errorMsg = '';

if ($esAjax) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $codSala = sanitizarCodigoSala((string) ($_POST['sala'] ?? $_GET['sala'] ?? ''));
    $uid = sanitizarUid((string) ($_POST['uid'] ?? $_GET['uid'] ?? ''));
    $apodo = sanitizarApodo((string) ($_POST['apodo'] ?? $_GET['apodo'] ?? ''), 'Jugador');

    if ($codSala === '') {
        echo json_encode(['ok' => false, 'error' => 'Código de sala inválido.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = (string) ($_POST['accion'] ?? '');
        $resultado = ejecutarConLock(ARCHIVO_SALAS, function () use ($codSala, $uid, $apodo, $accion) {
            $salas = leerJsonSeguro(ARCHIVO_SALAS, []);
            if (!isset($salas[$codSala]) || !is_array($salas[$codSala])) {
                return ['ok' => false, 'error' => 'La sala no existe o expiró.'];
            }
            $sala = $salas[$codSala];
            $sala['actualizada_en'] = time();

            if (!isset($sala['ajedrez']) || !is_array($sala['ajedrez'])) {
                $sala['ajedrez'] = [
                    'modo'        => '1v1',
                    'turno'       => 'W',
                    'j1_uid'      => '',
                    'j2_uid'      => '',
                    'ap1'         => 'Jugador 1 (Blancas)',
                    'ap2'         => 'Jugador 2 (Negras)',
                    'movimientos' => 0,
                    'ultimo_mov'  => '—',
                    'partidas'    => 1,
                ];
            }

            if ($accion === 'sincronizar_apodo') {
                if (($sala['triqui_j1_uid'] ?? '') === $uid) {
                    $sala['triqui_ap1'] = $apodo;
                } elseif (($sala['triqui_j2_uid'] ?? '') === $uid) {
                    $sala['triqui_ap2'] = $apodo;
                }
                if (($sala['ppt']['j1_uid'] ?? '') === $uid) {
                    $sala['ppt']['ap1'] = $apodo;
                } elseif (($sala['ppt']['j2_uid'] ?? '') === $uid) {
                    $sala['ppt']['ap2'] = $apodo;
                }
                if (($sala['dados']['j1_uid'] ?? '') === $uid) {
                    $sala['dados']['ap1'] = $apodo;
                } elseif (($sala['dados']['j2_uid'] ?? '') === $uid) {
                    $sala['dados']['ap2'] = $apodo;
                }
                if (($sala['ajedrez']['j1_uid'] ?? '') === $uid) {
                    $sala['ajedrez']['ap1'] = $apodo . ' (Blancas)';
                } elseif (($sala['ajedrez']['j2_uid'] ?? '') === $uid) {
                    $sala['ajedrez']['ap2'] = $apodo . ' (Negras)';
                }
            } elseif ($accion === 'cambiar_juego') {
                $nj = (string) ($_POST['juego'] ?? 'triqui');
                if (!isset(NOMBRES_JUEGO[$nj])) {
                    return ['ok' => false, 'error' => 'Juego no válido.'];
                }
                $sala['juego'] = $nj;
                $sala['ultimo_tick'] = time();
                $sala['historial'][] = $apodo . ' cambió a ' . NOMBRES_JUEGO[$nj];
            } elseif ($accion === 'cambiar_modo') {
                $nm = (string) ($_POST['modo'] ?? 'decision');
                if (!isset(NOMBRES_MODO[$nm])) {
                    return ['ok' => false, 'error' => 'Modo no válido.'];
                }
                $sala['modo'] = $nm;
                $sala['marcas'] = ['', '', '', '', '', '', '', '', ''];
                $sala['cola_x'] = [];
                $sala['cola_o'] = [];
                $sala['ganador'] = '';
                $sala['empate'] = false;
                $sala['linea'] = [];
                $sala['mensaje_final'] = '';
                $sala['reloj_x'] = 120;
                $sala['reloj_o'] = 120;
                $sala['ultimo_tick'] = time();
                $sala['turno'] = 'J1';
                if ($nm === 'ia') {
                    $sala['triqui_j1_uid'] = $uid;
                    $sala['triqui_ap1'] = $apodo;
                    $sala['triqui_j2_uid'] = 'IA_BOT';
                    $sala['triqui_ap2'] = 'IA (' . ucfirst((string) ($sala['dificultad'] ?? 'dificil')) . ')';
                    $sala['triqui_ficha_j1'] = 'X';
                    $sala['triqui_ficha_j2'] = 'O';
                } elseif (($sala['triqui_j2_uid'] ?? '') === 'IA_BOT') {
                    $sala['triqui_j2_uid'] = '';
                    $sala['triqui_ap2'] = '';
                }
                $sala['historial'][] = $apodo . ' seleccionó ' . NOMBRES_MODO[$nm];
            } elseif ($accion === 'cambiar_dificultad') {
                $dif = (string) ($_POST['dificultad'] ?? 'dificil');
                if (!in_array($dif, ['normal', 'dificil'], true)) {
                    $dif = 'dificil';
                }
                $sala['dificultad'] = $dif;
                if (($sala['modo'] ?? '') === 'ia') {
                    $sala['triqui_ap2'] = 'IA (' . ucfirst($dif) . ')';
                }
            } elseif ($accion === 'jugar_triqui') {
                $celda = (int) ($_POST['celda'] ?? -1);
                $resT = aplicarJugadaTriqui($sala, $celda, $uid, $apodo);
                if (!$resT['ok']) {
                    return $resT;
                }
            } elseif ($accion === 'ia_mover_triqui') {
                if (($sala['modo'] ?? '') !== 'ia' || ($sala['turno'] ?? 'J1') !== 'J2' || !empty($sala['ganador']) || !empty($sala['empate'])) {
                    return ['ok' => true, 'sala' => $sala];
                }
                $casillaIa = elegirCasillaIaTriqui($sala);
                if ($casillaIa >= 0) {
                    $nomIa = $sala['triqui_ap2'] ?: 'IA';
                    aplicarJugadaTriqui($sala, $casillaIa, 'IA_BOT', $nomIa);
                }
            } elseif ($accion === 'reiniciar_triqui') {
                resetTableroRondaTriqui($sala, true);
                $sala['historial'][] = $apodo . ' inició nueva ronda de Triqui';
            } elseif ($accion === 'liberar_triqui') {
                $sala['triqui_j1_uid'] = '';
                $sala['triqui_j2_uid'] = '';
                $sala['triqui_ap1'] = 'Jugador 1';
                $sala['triqui_ap2'] = ($sala['modo'] ?? '') === 'ia' ? 'IA' : 'Jugador 2';
                resetTableroRondaTriqui($sala, false);
                $sala['ronda_triqui'] = 1;
                $sala['historial'][] = $apodo . ' liberó los puestos de Triqui';
            } elseif ($accion === 'ahorcado_definir') {
                $resA = iniciarAhorcadoConPalabra(
                    $sala,
                    (string) ($_POST['palabra'] ?? ''),
                    (string) ($_POST['pista'] ?? ''),
                    $apodo,
                    $uid
                );
                if (!$resA['ok']) {
                    return $resA;
                }
            } elseif ($accion === 'ahorcado_aleatoria') {
                $item = BANCO_AHORCADO[random_int(0, count(BANCO_AHORCADO) - 1)];
                iniciarAhorcadoConPalabra($sala, $item['palabra'], $item['pista'], $apodo, '');
            } elseif ($accion === 'ahorcado_ia_inicia') {
                $item = BANCO_AHORCADO[random_int(0, count(BANCO_AHORCADO) - 1)];
                iniciarAhorcadoConPalabra($sala, $item['palabra'], 'Reto IA · ' . $item['pista'], 'IA', '');
            } elseif ($accion === 'ahorcado_letra') {
                $ah = $sala['ahorcado'] ?? [];
                if (($ah['estado'] ?? '') !== 'jugando') {
                    return ['ok' => false, 'error' => 'No hay una palabra activa en Ahorcado.'];
                }
                if (!empty($ah['autor_uid']) && $ah['autor_uid'] === $uid) {
                    return ['ok' => false, 'error' => 'Quien propuso la palabra no puede adivinarla.'];
                }
                $let = strtoupper(trim((string) ($_POST['letra'] ?? '')));
                $let = str_replace(['Á', 'É', 'Í', 'Ó', 'Ú', 'Ü'], ['A', 'E', 'I', 'O', 'U', 'U'], $let);
                if (mb_strlen($let, 'UTF-8') !== 1 || !preg_match('/^[A-ZÑ]$/u', $let)) {
                    return ['ok' => false, 'error' => 'Letra inválida.'];
                }
                $letras = is_array($ah['letras'] ?? null) ? $ah['letras'] : [];
                if (in_array($let, $letras, true)) {
                    return ['ok' => false, 'error' => 'Esa letra ya fue intentada.'];
                }
                $letras[] = $let;
                $ah['letras'] = $letras;
                $palabra = (string) ($ah['palabra'] ?? '');
                $acierto = mb_strpos($palabra, $let, 0, 'UTF-8') !== false;
                if (!$acierto) {
                    $ah['errores'] = (int) ($ah['errores'] ?? 0) + 1;
                }

                $completa = true;
                $lenP = mb_strlen($palabra, 'UTF-8');
                for ($i = 0; $i < $lenP; $i++) {
                    $ch = mb_substr($palabra, $i, 1, 'UTF-8');
                    if ($ch !== ' ' && !in_array($ch, $letras, true)) {
                        $completa = false;
                        break;
                    }
                }

                if ($completa) {
                    $ah['estado'] = 'gano';
                    $ah['ganador'] = $apodo;
                    $sala['historial'][] = $apodo . ' adivinó "' . $palabra . '" en Ahorcado';
                    registrarPuntoSemanal($uid, $apodo, 3, 1);
                } elseif ((int) ($ah['errores'] ?? 0) >= 6) {
                    $ah['estado'] = 'perdio';
                    $sala['historial'][] = 'Ahorcado terminado (palabra: ' . $palabra . ')';
                }
                $sala['ahorcado'] = $ah;
            } elseif ($accion === 'ppt_set_modo') {
                $sub = (string) ($_POST['submodo'] ?? 'clasico');
                $ia = ($sub === 'ia');
                $sala['ppt']['ia_activa'] = $ia;
                $sala['ppt']['j1_uid'] = '';
                $sala['ppt']['j2_uid'] = $ia ? 'IA_BOT' : '';
                $sala['ppt']['ap1'] = 'Jugador 1';
                $sala['ppt']['ap2'] = $ia ? 'IA' : 'Jugador 2';
                $sala['ppt']['j1_jugada'] = '';
                $sala['ppt']['j2_jugada'] = '';
                $sala['ppt']['resultado'] = '';
            } elseif ($accion === 'ppt_elegir') {
                $jug = strtolower(trim((string) ($_POST['jugada'] ?? '')));
                if (!in_array($jug, ['piedra', 'papel', 'tijera'], true)) {
                    return ['ok' => false, 'error' => 'Jugada inválida.'];
                }
                $ppt = $sala['ppt'];
                if (!empty($ppt['resultado'])) {
                    return ['ok' => false, 'error' => 'La ronda ya terminó. Pulsa "Siguiente ronda".'];
                }
                if (empty($ppt['j1_uid'])) {
                    $ppt['j1_uid'] = $uid;
                    $ppt['ap1'] = $apodo;
                    if (!empty($ppt['j1_jugada'])) {
                        return ['ok' => false, 'error' => 'Ya enviaste tu jugada en esta ronda.'];
                    }
                    $ppt['j1_jugada'] = $jug;
                } elseif (($ppt['j1_uid'] ?? '') === $uid) {
                    if (!empty($ppt['j1_jugada'])) {
                        return ['ok' => false, 'error' => 'Ya elegiste tu jugada; espera al otro jugador.'];
                    }
                    $ppt['ap1'] = $apodo;
                    $ppt['j1_jugada'] = $jug;
                } elseif (!($ppt['ia_activa'] ?? false)) {
                    if (empty($ppt['j2_uid'])) {
                        $ppt['j2_uid'] = $uid;
                        $ppt['ap2'] = $apodo;
                        $ppt['j2_jugada'] = $jug;
                    } elseif (($ppt['j2_uid'] ?? '') === $uid) {
                        if (!empty($ppt['j2_jugada'])) {
                            return ['ok' => false, 'error' => 'Ya elegiste tu jugada en esta ronda.'];
                        }
                        $ppt['ap2'] = $apodo;
                        $ppt['j2_jugada'] = $jug;
                    } else {
                        return ['ok' => false, 'error' => 'Los dos puestos de esta ronda ya están ocupados.'];
                    }
                } else {
                    return ['ok' => false, 'error' => 'Este duelo Vs IA ya tiene jugador asignado.'];
                }

                if (($ppt['ia_activa'] ?? false) && ($ppt['j1_jugada'] ?? '') !== '' && ($ppt['j2_jugada'] ?? '') === '') {
                    $ops = ['piedra', 'papel', 'tijera'];
                    $ppt['j2_jugada'] = $ops[random_int(0, 2)];
                }

                if (($ppt['j1_jugada'] ?? '') !== '' && ($ppt['j2_jugada'] ?? '') !== '') {
                    $g1 = $ppt['j1_jugada'];
                    $g2 = $ppt['j2_jugada'];
                    $n1 = $ppt['ap1'] ?: 'Jugador 1';
                    $n2 = $ppt['ap2'] ?: 'Jugador 2';
                    if ($g1 === $g2) {
                        $ppt['empates'] = (int) ($ppt['empates'] ?? 0) + 1;
                        $ppt['resultado'] = 'Empate: ambos eligieron ' . $g1 . '.';
                        $sala['historial'][] = 'Empate en PPT (' . $g1 . ')';
                    } elseif (
                        ($g1 === 'piedra' && $g2 === 'tijera') ||
                        ($g1 === 'papel' && $g2 === 'piedra') ||
                        ($g1 === 'tijera' && $g2 === 'papel')
                    ) {
                        $ppt['p1'] = (int) ($ppt['p1'] ?? 0) + 1;
                        $ppt['resultado'] = '¡Gana ' . $n1 . '! (' . $g1 . ' vence a ' . $g2 . ')';
                        $sala['historial'][] = $n1 . ' ganó en PPT (' . $g1 . ' vs ' . $g2 . ')';
                        if (!empty($ppt['j1_uid'])) {
                            registrarPuntoSemanal((string) $ppt['j1_uid'], $n1, 2, 1);
                        }
                    } else {
                        $ppt['p2'] = (int) ($ppt['p2'] ?? 0) + 1;
                        $ppt['resultado'] = '¡Gana ' . $n2 . '! (' . $g2 . ' vence a ' . $g1 . ')';
                        $sala['historial'][] = $n2 . ' ganó en PPT (' . $g2 . ' vs ' . $g1 . ')';
                        if (!($ppt['ia_activa'] ?? false) && !empty($ppt['j2_uid'])) {
                            registrarPuntoSemanal((string) $ppt['j2_uid'], $n2, 2, 1);
                        }
                    }
                }
                $sala['ppt'] = $ppt;
            } elseif ($accion === 'ppt_siguiente_ronda') {
                $sala['ppt']['ronda'] = (int) ($sala['ppt']['ronda'] ?? 1) + 1;
                $sala['ppt']['j1_jugada'] = '';
                $sala['ppt']['j2_jugada'] = ($sala['ppt']['ia_activa'] ?? false) ? '' : '';
                $sala['ppt']['resultado'] = '';
            } elseif ($accion === 'ppt_limpiar') {
                $ia = (bool) ($sala['ppt']['ia_activa'] ?? false);
                $sala['ppt'] = [
                    'ronda'     => 1,
                    'ia_activa' => $ia,
                    'j1_uid'    => '',
                    'j2_uid'    => $ia ? 'IA_BOT' : '',
                    'ap1'       => 'Jugador 1',
                    'ap2'       => $ia ? 'IA' : 'Jugador 2',
                    'j1_jugada' => '',
                    'j2_jugada' => '',
                    'p1'        => 0,
                    'p2'        => 0,
                    'empates'   => 0,
                    'resultado' => '',
                ];
            } elseif ($accion === 'dados_set_modo') {
                $sub = (string) ($_POST['submodo'] ?? 'clasico');
                $ia = ($sub === 'ia');
                $sala['dados']['ia_activa'] = $ia;
                $sala['dados']['j1_uid'] = '';
                $sala['dados']['j2_uid'] = $ia ? 'IA_BOT' : '';
                $sala['dados']['ap1'] = 'Jugador 1';
                $sala['dados']['ap2'] = $ia ? 'IA' : 'Jugador 2';
                $sala['dados']['turno'] = 'J1';
                $sala['dados']['tirada1'] = 0;
                $sala['dados']['tirada2'] = 0;
                $sala['dados']['resultado'] = '';
            } elseif ($accion === 'dados_tirar') {
                $d = $sala['dados'];
                if (!empty($d['resultado'])) {
                    return ['ok' => false, 'error' => 'La ronda ya terminó. Pulsa "Siguiente ronda".'];
                }
                $turnoD = ($d['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
                if ($turnoD === 'J1') {
                    if (empty($d['j1_uid'])) {
                        $d['j1_uid'] = $uid;
                    } elseif ($d['j1_uid'] !== $uid) {
                        return ['ok' => false, 'error' => 'Turno bloqueado: le toca tirar a ' . ($d['ap1'] ?: 'Jugador 1') . '.'];
                    }
                    $d['ap1'] = $apodo;
                    $a = random_int(1, 6);
                    $b = random_int(1, 6);
                    $d['d1_a'] = $a;
                    $d['d1_b'] = $b;
                    $d['tirada1'] = $a + $b;
                    if ($d['ia_activa'] ?? false) {
                        $iaA = random_int(1, 6);
                        $iaB = random_int(1, 6);
                        $d['d2_a'] = $iaA;
                        $d['d2_b'] = $iaB;
                        $d['tirada2'] = $iaA + $iaB;
                        $turnoD = 'RESOLVER';
                    } else {
                        $d['turno'] = 'J2';
                    }
                } else {
                    if ($d['ia_activa'] ?? false) {
                        return ['ok' => false, 'error' => 'La IA tira automáticamente en su turno.'];
                    }
                    if (empty($d['j2_uid'])) {
                        if ($d['j1_uid'] === $uid) {
                            return ['ok' => false, 'error' => 'No puedes tirar por el otro jugador.'];
                        }
                        $d['j2_uid'] = $uid;
                    } elseif ($d['j2_uid'] !== $uid) {
                        return ['ok' => false, 'error' => 'Turno bloqueado: le toca tirar a ' . ($d['ap2'] ?: 'Jugador 2') . '.'];
                    }
                    $d['ap2'] = $apodo;
                    $a = random_int(1, 6);
                    $b = random_int(1, 6);
                    $d['d2_a'] = $a;
                    $d['d2_b'] = $b;
                    $d['tirada2'] = $a + $b;
                    $turnoD = 'RESOLVER';
                }

                if ($turnoD === 'RESOLVER' && (int) ($d['tirada1'] ?? 0) > 0 && (int) ($d['tirada2'] ?? 0) > 0) {
                    $s1 = (int) $d['tirada1'];
                    $s2 = (int) $d['tirada2'];
                    $n1 = $d['ap1'] ?: 'Jugador 1';
                    $n2 = $d['ap2'] ?: 'Jugador 2';
                    if ($s1 === $s2) {
                        $d['empates'] = (int) ($d['empates'] ?? 0) + 1;
                        $d['resultado'] = 'Empate en dados (' . $s1 . ' vs ' . $s2 . ').';
                        $sala['historial'][] = 'Empate en Dados (' . $s1 . ')';
                    } elseif ($s1 > $s2) {
                        $d['p1'] = (int) ($d['p1'] ?? 0) + 1;
                        $d['resultado'] = '¡Gana ' . $n1 . '! (' . $s1 . ' vs ' . $s2 . ')';
                        $sala['historial'][] = $n1 . ' ganó en Dados (' . $s1 . ' vs ' . $s2 . ')';
                        if (!empty($d['j1_uid'])) {
                            registrarPuntoSemanal((string) $d['j1_uid'], $n1, 2, 1);
                        }
                    } else {
                        $d['p2'] = (int) ($d['p2'] ?? 0) + 1;
                        $d['resultado'] = '¡Gana ' . $n2 . '! (' . $s2 . ' vs ' . $s1 . ')';
                        $sala['historial'][] = $n2 . ' ganó en Dados (' . $s2 . ' vs ' . $s1 . ')';
                        if (!($d['ia_activa'] ?? false) && !empty($d['j2_uid'])) {
                            registrarPuntoSemanal((string) $d['j2_uid'], $n2, 2, 1);
                        }
                    }
                }
                $sala['dados'] = $d;
            } elseif ($accion === 'dados_siguiente_ronda') {
                $sala['dados']['ronda'] = (int) ($sala['dados']['ronda'] ?? 1) + 1;
                $sala['dados']['turno'] = 'J1';
                $sala['dados']['tirada1'] = 0;
                $sala['dados']['tirada2'] = 0;
                $sala['dados']['resultado'] = '';
            } elseif ($accion === 'dados_limpiar') {
                $ia = (bool) ($sala['dados']['ia_activa'] ?? false);
                $sala['dados'] = [
                    'ronda'     => 1,
                    'ia_activa' => $ia,
                    'j1_uid'    => '',
                    'j2_uid'    => $ia ? 'IA_BOT' : '',
                    'ap1'       => 'Jugador 1',
                    'ap2'       => $ia ? 'IA' : 'Jugador 2',
                    'turno'     => 'J1',
                    'd1_a'      => 1,
                    'd1_b'      => 1,
                    'd2_a'      => 1,
                    'd2_b'      => 1,
                    'tirada1'   => 0,
                    'tirada2'   => 0,
                    'p1'        => 0,
                    'p2'        => 0,
                    'empates'   => 0,
                    'resultado' => '',
                ];
            } elseif ($accion === 'sopa_set_modo') {
                $sub = (string) ($_POST['submodo'] ?? 'solo');
                $sala['sopa']['modo'] = $sub === 'multi' ? 'multi' : 'solo';
                if ($sala['sopa']['modo'] === 'multi' && empty($sala['sopa']['jugadores'])) {
                    $sala['sopa']['jugadores'] = [['uid' => $uid, 'apodo' => $apodo]];
                    $sala['sopa']['turno_idx'] = 0;
                }
            } elseif ($accion === 'sopa_unirse_turno') {
                $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
                $existe = false;
                foreach ($jugs as $j) {
                    if (($j['uid'] ?? '') === $uid) {
                        $existe = true;
                        break;
                    }
                }
                if (!$existe) {
                    $jugs[] = ['uid' => $uid, 'apodo' => $apodo];
                    $sala['sopa']['jugadores'] = $jugs;
                    $sala['sopa']['modo'] = 'multi';
                    $sala['historial'][] = $apodo . ' se anotó en Sopa de Letras';
                }
            } elseif ($accion === 'sopa_pasar_turno') {
                $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
                if (!empty($jugs)) {
                    $idx = ((int) ($sala['sopa']['turno_idx'] ?? 0)) % count($jugs);
                    $actualJug = $jugs[$idx];
                    if (!empty($actualJug['uid']) && $actualJug['uid'] !== $uid) {
                        return ['ok' => false, 'error' => 'Solo ' . ($actualJug['apodo'] ?: 'el jugador en turno') . ' puede pasar su turno.'];
                    }
                    $sala['sopa']['turno_idx'] = ($idx + 1) % count($jugs);
                }
            } elseif ($accion === 'sopa_marcar_palabra') {
                if (($sala['sopa']['modo'] ?? 'solo') === 'multi') {
                    $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
                    if (!empty($jugs)) {
                        $idx = ((int) ($sala['sopa']['turno_idx'] ?? 0)) % count($jugs);
                        $actualJug = $jugs[$idx];
                        if (!empty($actualJug['uid']) && $actualJug['uid'] !== $uid) {
                            return ['ok' => false, 'error' => 'Turno bloqueado: le toca a ' . ($actualJug['apodo'] ?: 'otro jugador') . '.'];
                        }
                    }
                }
                $pal = strtoupper(trim((string) ($_POST['palabra'] ?? '')));
                if (!in_array($pal, SOPA_PALABRAS, true)) {
                    return ['ok' => false, 'error' => 'Palabra no válida.'];
                }
                $enc = is_array($sala['sopa']['encontradas'] ?? null) ? $sala['sopa']['encontradas'] : [];
                if (!in_array($pal, $enc, true)) {
                    $enc[] = $pal;
                    $sala['sopa']['encontradas'] = $enc;
                    $sala['historial'][] = $apodo . ' encontró "' . $pal . '" en Sopa de Letras';
                    registrarPuntoSemanal($uid, $apodo, 2, 0);
                }
                $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
                if (($sala['sopa']['modo'] ?? 'solo') === 'multi' && !empty($jugs)) {
                    $sala['sopa']['turno_idx'] = (((int) ($sala['sopa']['turno_idx'] ?? 0)) + 1) % count($jugs);
                }
            } elseif ($accion === 'sopa_nueva_ronda') {
                $sala['sopa']['encontradas'] = [];
                $sala['sopa']['ronda'] = (int) ($sala['sopa']['ronda'] ?? 1) + 1;
                $sala['sopa']['turno_idx'] = 0;
                $sala['historial'][] = $apodo . ' reinició Sopa de Letras';
            } elseif ($accion === 'bloques_linea') {
                $lineas = max(1, min(4, (int) ($_POST['lineas'] ?? 1)));
                $sala['bloques']['lineas'] = (int) ($sala['bloques']['lineas'] ?? 0) + $lineas;
                $sala['historial'][] = $apodo . ' limpió ' . $lineas . ' línea(s) en Cascada de Bloques';
                registrarPuntoSemanal($uid, $apodo, $lineas * 2, 0);
            } elseif ($accion === 'ajedrez_set_modo') {
                $sub = (string) ($_POST['submodo'] ?? '1v1');
                $esIaAj = ($sub === 'ia');
                $sala['ajedrez']['modo'] = $esIaAj ? 'ia' : '1v1';
                $sala['ajedrez']['turno'] = 'W';
                $sala['ajedrez']['j1_uid'] = '';
                $sala['ajedrez']['j2_uid'] = $esIaAj ? 'IA_BOT' : '';
                $sala['ajedrez']['ap1'] = 'Jugador 1 (Blancas)';
                $sala['ajedrez']['ap2'] = $esIaAj ? 'IA (Negras)' : 'Jugador 2 (Negras)';
                $sala['ajedrez']['ultimo_mov'] = '—';
                $sala['historial'][] = $apodo . ' configuró Ajedrez en ' . ($esIaAj ? 'Vs IA' : '1 vs 1');
            } elseif ($accion === 'ajedrez_reiniciar') {
                $esIaAj = (($sala['ajedrez']['modo'] ?? '1v1') === 'ia');
                $sala['ajedrez']['turno'] = 'W';
                $sala['ajedrez']['j1_uid'] = '';
                $sala['ajedrez']['j2_uid'] = $esIaAj ? 'IA_BOT' : '';
                $sala['ajedrez']['ap1'] = 'Jugador 1 (Blancas)';
                $sala['ajedrez']['ap2'] = $esIaAj ? 'IA (Negras)' : 'Jugador 2 (Negras)';
                $sala['ajedrez']['partidas'] = (int) ($sala['ajedrez']['partidas'] ?? 1) + 1;
                $sala['ajedrez']['ultimo_mov'] = '—';
                $sala['historial'][] = $apodo . ' reinició la partida de Ajedrez';
            } elseif ($accion === 'ajedrez_movimiento') {
                $modoAj = (string) ($sala['ajedrez']['modo'] ?? '1v1');
                $turnoAj = ($sala['ajedrez']['turno'] ?? 'W') === 'B' ? 'B' : 'W';
                $esIaMove = ((int) ($_POST['es_ia'] ?? 0)) === 1;

                if ($esIaMove) {
                    if ($modoAj !== 'ia' || $turnoAj !== 'B') {
                        return ['ok' => false, 'error' => 'No corresponde mover a la IA en este momento.'];
                    }
                } else {
                    if ($modoAj === 'ia') {
                        if ($turnoAj !== 'W') {
                            return ['ok' => false, 'error' => 'Turno bloqueado: espera el movimiento de la IA.'];
                        }
                        if (empty($sala['ajedrez']['j1_uid'])) {
                            $sala['ajedrez']['j1_uid'] = $uid;
                        } elseif ($sala['ajedrez']['j1_uid'] !== $uid) {
                            return ['ok' => false, 'error' => 'Solo ' . ($sala['ajedrez']['ap1'] ?: 'Jugador 1') . ' juega con Blancas contra la IA.'];
                        }
                        $sala['ajedrez']['ap1'] = $apodo . ' (Blancas)';
                        $sala['ajedrez']['j2_uid'] = 'IA_BOT';
                        $sala['ajedrez']['ap2'] = 'IA (Negras)';
                    } else {
                        if ($turnoAj === 'W') {
                            if (empty($sala['ajedrez']['j1_uid'])) {
                                if (($sala['ajedrez']['j2_uid'] ?? '') === $uid) {
                                    return ['ok' => false, 'error' => 'Ya ocupaste las Negras; no puedes mover las Blancas.'];
                                }
                                $sala['ajedrez']['j1_uid'] = $uid;
                            } elseif ($sala['ajedrez']['j1_uid'] !== $uid) {
                                return ['ok' => false, 'error' => 'Turno bloqueado: le toca mover a Blancas.'];
                            }
                            $sala['ajedrez']['ap1'] = $apodo . ' (Blancas)';
                        } else {
                            if (empty($sala['ajedrez']['j2_uid'])) {
                                if (($sala['ajedrez']['j1_uid'] ?? '') === $uid) {
                                    return ['ok' => false, 'error' => 'No puedes mover las Negras por el otro jugador.'];
                                }
                                $sala['ajedrez']['j2_uid'] = $uid;
                            } elseif ($sala['ajedrez']['j2_uid'] !== $uid) {
                                return ['ok' => false, 'error' => 'Turno bloqueado: le toca mover a Negras.'];
                            }
                            $sala['ajedrez']['ap2'] = $apodo . ' (Negras)';
                        }
                    }
                }

                $mov = substr(preg_replace('/[^A-Za-z0-9→\-+xO# ]/', '', (string) ($_POST['movimiento'] ?? '')), 0, 16);
                $mate = ((int) ($_POST['mate'] ?? 0)) === 1;
                $sala['ajedrez']['movimientos'] = (int) ($sala['ajedrez']['movimientos'] ?? 0) + 1;
                if ($mov !== '') {
                    $sala['ajedrez']['ultimo_mov'] = $mov;
                    $autorMov = $esIaMove ? 'IA' : $apodo;
                    $sala['historial'][] = $autorMov . ' jugó ' . $mov . ' en Ajedrez';
                }
                $sala['ajedrez']['turno'] = $turnoAj === 'W' ? 'B' : 'W';
                if ($mate && !$esIaMove) {
                    registrarPuntoSemanal($uid, $apodo, 3, 1);
                }
            } elseif ($accion === 'guardar_apuesta') {
                $apText = mb_substr(trim(preg_replace('/[\x00-\x1F<>]/u', '', (string) ($_POST['apuesta'] ?? ''))), 0, 120, 'UTF-8');
                $sala['apuesta'] = (string) $apText;
                $sala['historial'][] = $apodo . ($apText !== '' ? (' fijó reto: ' . $apText) : ' limpió el reto');
            } else {
                return ['ok' => false, 'error' => 'Acción no reconocida.'];
            }

            if (count($sala['historial']) > 25) {
                $sala['historial'] = array_slice($sala['historial'], -25);
            }
            $salas[$codSala] = $sala;
            escribirJsonAtomico(ARCHIVO_SALAS, $salas);
            return ['ok' => true, 'sala' => $sala];
        });

        if (!$resultado['ok']) {
            echo json_encode(['ok' => false, 'error' => $resultado['error']], JSON_UNESCAPED_UNICODE);
            exit;
        }
        echo json_encode([
            'ok'      => true,
            'estado'  => prepararEstadoCliente($resultado['sala'], $uid),
            'ranking' => obtenerTop10Semanal(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $salas = leerJsonSeguro(ARCHIVO_SALAS, []);
    if (!isset($salas[$codSala]) || !is_array($salas[$codSala])) {
        echo json_encode(['ok' => false, 'error' => 'La sala no existe.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $salaActual = $salas[$codSala];
    if (($salaActual['juego'] ?? '') === 'triqui' && ($salaActual['modo'] ?? '') === 'infinito') {
        $salaActual = ejecutarConLock(ARCHIVO_SALAS, function () use ($codSala) {
            $all = leerJsonSeguro(ARCHIVO_SALAS, []);
            if (!isset($all[$codSala]) || !is_array($all[$codSala])) {
                return [];
            }
            avanzarRelojInfinito($all[$codSala]);
            $all[$codSala]['actualizada_en'] = time();
            escribirJsonAtomico(ARCHIVO_SALAS, $all);
            return $all[$codSala];
        });
    }

    echo json_encode([
        'ok'      => true,
        'estado'  => prepararEstadoCliente($salaActual, $uid),
        'ranking' => obtenerTop10Semanal(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionPost = (string) ($_POST['accion'] ?? '');
    $uidPost = sanitizarUid((string) ($_POST['uid'] ?? ''));
    $apodoPost = sanitizarApodo((string) ($_POST['apodo'] ?? ''), 'Jugador');

    if ($accionPost === 'crear_sala') {
        $juegoIni = (string) ($_POST['juego_inicial'] ?? 'triqui');
        $modoIni = (string) ($_POST['modo_inicial'] ?? 'decision');
        $codCreado = ejecutarConLock(ARCHIVO_SALAS, function () use ($juegoIni, $modoIni, $uidPost, $apodoPost) {
            $salas = leerJsonSeguro(ARCHIVO_SALAS, []);
            $cod = generarCodigoSala($salas);
            $salas[$cod] = crearEstadoSala($cod, $juegoIni, $modoIni, $uidPost, $apodoPost);
            escribirJsonAtomico(ARCHIVO_SALAS, $salas);
            return $cod;
        });
        header('Location: ?sala=' . urlencode($codCreado));
        exit;
    }

    if ($accionPost === 'entrar_codigo') {
        $codBuscado = sanitizarCodigoSala((string) ($_POST['codigo_ingreso'] ?? ''));
        $salas = leerJsonSeguro(ARCHIVO_SALAS, []);
        if ($codBuscado === '' || !isset($salas[$codBuscado])) {
            $errorMsg = 'No se encontró ninguna sala con ese código.';
        } else {
            header('Location: ?sala=' . urlencode($codBuscado));
            exit;
        }
    }
}

$mostrarInicio = isset($_GET['inicio']) && $_GET['inicio'] === '1';
$codigoSala = $mostrarInicio ? '' : sanitizarCodigoSala((string) ($_GET['sala'] ?? ''));
$salasAll = leerJsonSeguro(ARCHIVO_SALAS, []);
$salaActual = ($codigoSala !== '' && isset($salasAll[$codigoSala]) && is_array($salasAll[$codigoSala]))
    ? $salasAll[$codigoSala]
    : null;

if ($codigoSala !== '' && !$salaActual && $errorMsg === '') {
    $errorMsg = 'La sala ' . $codigoSala . ' no existe o ya cerró.';
    $codigoSala = '';
}

$serverUid = sanitizarUid((string) ($_COOKIE['jg_uid_cookie'] ?? ''));
if (!isset($_COOKIE['jg_uid_cookie']) && !headers_sent()) {
    @setcookie('jg_uid_cookie', $serverUid, [
        'expires'  => time() + 86400 * 365,
        'path'     => '/',
        'samesite' => 'Lax',
    ]);
}

$estadoInicial = $salaActual ? prepararEstadoCliente($salaActual, $serverUid) : null;
$juegoActivo = $salaActual ? (string) ($salaActual['juego'] ?? 'triqui') : 'triqui';
$top10Semanal = obtenerTop10Semanal();
$vistasMensuales = registrarVistaMensual();
$promoExterna = cargarPromocionesYDirectorio();

$horaLocal = (int) date('G');
$diaAnioLocal = (int) date('z');
$temaDiario = obtenerTemaDiario($horaLocal);
$climaInfo = obtenerClimaVisual($horaLocal, $diaAnioLocal);
$climaClase = $climaInfo['clase'];
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Arena Multijugador · Triqui, Ahorcado, PPT, Dados, Sopa, Bloques y Ajedrez</title>
  <style>
    :root {
      --bg: #0b1220;
      --surface: #121c31;
      --surface-sub: #17233d;
      --surface-tile: #1a2844;
      --line: rgba(148, 163, 184, 0.24);
      --txt: #f8fafc;
      --muted: #94a3b8;
      --cyan: #38bdf8;
      --amber: #f59e0b;
      --violet: #a855f7;
      --emerald: #22c55e;
      --rose: #fb7185;
      --danger: #ef4444;
      --acento-tema: #38bdf8;
      --glow-tema: rgba(56, 189, 248, 0.22);
      --cielo-grad: radial-gradient(circle at 18% 12%, rgba(56, 189, 248, 0.22), transparent 45%),
                    radial-gradient(circle at 84% 18%, rgba(168, 85, 247, 0.18), transparent 45%),
                    linear-gradient(160deg, #090f1d 0%, #10192e 55%, #0a1120 100%);
    }

    body.clima-manana {
      --acento-tema: #fbbf24;
      --glow-tema: rgba(251, 191, 36, 0.24);
      --cielo-grad: radial-gradient(circle at 20% 14%, rgba(251, 191, 36, 0.26), transparent 46%),
                    radial-gradient(circle at 82% 20%, rgba(56, 189, 248, 0.20), transparent 46%),
                    linear-gradient(160deg, #0d1628 0%, #162238 55%, #0c1424 100%);
    }
    body.clima-tarde {
      --acento-tema: #fb923c;
      --glow-tema: rgba(251, 146, 60, 0.24);
      --cielo-grad: radial-gradient(circle at 22% 14%, rgba(251, 146, 60, 0.25), transparent 46%),
                    radial-gradient(circle at 80% 18%, rgba(244, 114, 182, 0.18), transparent 46%),
                    linear-gradient(160deg, #111326 0%, #1b1f38 55%, #0e1222 100%);
    }
    body.clima-noche {
      --acento-tema: #818cf8;
      --glow-tema: rgba(129, 140, 248, 0.24);
      --cielo-grad: radial-gradient(circle at 18% 12%, rgba(99, 102, 241, 0.25), transparent 46%),
                    radial-gradient(circle at 84% 18%, rgba(45, 212, 191, 0.16), transparent 46%),
                    linear-gradient(160deg, #070b16 0%, #0e1629 55%, #070c18 100%);
    }

    body.tema-triqui { --acento-tema: #38bdf8; --glow-tema: rgba(56, 189, 248, 0.24); }
    body.tema-ahorcado { --acento-tema: #f59e0b; --glow-tema: rgba(245, 158, 11, 0.24); }
    body.tema-ppt { --acento-tema: #a855f7; --glow-tema: rgba(168, 85, 247, 0.24); }
    body.tema-dados { --acento-tema: #22c55e; --glow-tema: rgba(34, 197, 94, 0.24); }
    body.tema-sopa { --acento-tema: #ec4899; --glow-tema: rgba(236, 72, 153, 0.24); }
    body.tema-bloques { --acento-tema: #facc15; --glow-tema: rgba(250, 204, 21, 0.24); }
    body.tema-ajedrez { --acento-tema: #2dd4bf; --glow-tema: rgba(45, 212, 191, 0.24); }

    body.alto-contraste {
      --bg: #050811;
      --surface: #0b1222;
      --surface-sub: #101a30;
      --surface-tile: #14223d;
      --line: rgba(248, 250, 252, 0.42);
      --txt: #ffffff;
      --muted: #cbd5e1;
    }

    * { box-sizing: border-box; }
    html, body { margin: 0; padding: 0; min-height: 100%; }
    body {
      font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
      background: var(--cielo-grad);
      background-attachment: fixed;
      color: var(--txt);
      line-height: 1.5;
      letter-spacing: 0.005em;
      overflow-x: hidden;
    }

    .clima-capa, .bichos-capa, .destello-tormenta {
      position: fixed;
      inset: 0;
      pointer-events: none;
      overflow: hidden;
    }
    .clima-capa { z-index: 0; }
    .bichos-capa { z-index: 1; }
    .destello-tormenta {
      z-index: 2;
      opacity: 0;
      background: radial-gradient(circle at 50% 20%, rgba(224, 242, 254, 0.36), transparent 65%);
    }
    body.efecto-tormenta .destello-tormenta {
      animation: relampagoSuave 9s infinite;
    }
    @keyframes relampagoSuave {
      0%, 92%, 100% { opacity: 0; }
      93% { opacity: 0.45; }
      94% { opacity: 0.08; }
      95% { opacity: 0.65; }
      97% { opacity: 0; }
    }

    .gota, .copo-nieve, .flor-petalo { position: absolute; top: -30px; opacity: 0; }
    body.efecto-lluvia .gota {
      width: 2px;
      height: 18px;
      border-radius: 999px;
      background: linear-gradient(to bottom, transparent, rgba(125, 211, 252, 0.72));
      opacity: 0.74;
      animation: caerLluvia var(--dur, 1.1s) linear var(--delay, 0s) infinite;
    }
    @keyframes caerLluvia {
      0% { transform: translate3d(0, -24px, 0); }
      100% { transform: translate3d(-18px, 106vh, 0); }
    }

    body.efecto-nieve .copo-nieve {
      border-radius: 50%;
      background: rgba(241, 245, 249, 0.88);
      box-shadow: 0 0 7px rgba(255, 255, 255, 0.48);
      opacity: 0.84;
      animation: caerNieve var(--dur, 7s) ease-in-out var(--delay, 0s) infinite;
    }
    @keyframes caerNieve {
      0% { transform: translate3d(0, -24px, 0) rotate(0deg); }
      50% { transform: translate3d(20px, 52vh, 0) rotate(180deg); }
      100% { transform: translate3d(-14px, 106vh, 0) rotate(360deg); }
    }

    body.efecto-flores .flor-petalo {
      width: 21px;
      height: 21px;
      opacity: 0.88;
      animation: caerFlor var(--dur, 9s) ease-in-out var(--delay, 0s) infinite;
    }
    @keyframes caerFlor {
      0% { transform: translate3d(0, -26px, 0) rotate(0deg); }
      50% { transform: translate3d(26px, 50vh, 0) rotate(160deg); }
      100% { transform: translate3d(-22px, 106vh, 0) rotate(320deg); }
    }

    .bicho-item {
      position: absolute;
      will-change: transform;
      filter: drop-shadow(0 5px 12px rgba(0, 0, 0, 0.38));
    }
    .bicho-capa-cerca { opacity: 0.92; }
    .bicho-capa-media { opacity: 0.76; }
    .bicho-capa-fondo { opacity: 0.56; }

    .bicho-mosquita-1 { width: 23px; height: 20px; left: 8%; top: 18%; animation: vueloMosquitaA 10s ease-in-out infinite; }
    .bicho-mosquita-2 { width: 21px; height: 18px; left: 76%; top: 24%; animation: vueloMosquitaB 12s ease-in-out -3s infinite; }
    .bicho-mosquita-3 { width: 19px; height: 16px; left: 42%; top: 14%; animation: vueloMosquitaA 14s ease-in-out -6s infinite; }
    .bicho-mosquita-4 { width: 22px; height: 19px; left: 88%; top: 62%; animation: vueloMosquitaB 11s ease-in-out -2s infinite; }
    .bicho-mosquita-5 { width: 20px; height: 17px; left: 22%; top: 52%; animation: vueloMosquitaA 13s ease-in-out -5s infinite; }

    .bicho-luciernaga-1 { width: 25px; height: 21px; left: 16%; top: 72%; animation: vueloLuciernagaA 13s ease-in-out infinite, brilloLuciernaga 2.4s ease-in-out infinite; }
    .bicho-luciernaga-2 { width: 23px; height: 20px; left: 64%; top: 78%; animation: vueloLuciernagaB 15s ease-in-out -4s infinite, brilloLuciernaga 3.0s ease-in-out -1s infinite; }
    .bicho-luciernaga-3 { width: 24px; height: 21px; left: 84%; top: 38%; animation: vueloLuciernagaA 12s ease-in-out -7s infinite, brilloLuciernaga 2.7s ease-in-out -0.6s infinite; }
    .bicho-luciernaga-4 { width: 22px; height: 19px; left: 48%; top: 44%; animation: vueloLuciernagaB 14s ease-in-out -3s infinite, brilloLuciernaga 2.5s ease-in-out -1.5s infinite; }

    .bicho-mariposa-1 { width: 29px; height: 24px; left: 12%; top: 34%; animation: vueloMariposaA 16s ease-in-out infinite; }
    .bicho-mariposa-2 { width: 25px; height: 21px; left: 72%; top: 16%; animation: vueloMariposaB 18s ease-in-out -5s infinite; }
    .bicho-mariposa-3 { width: 27px; height: 22px; left: 54%; top: 66%; animation: vueloMariposaA 20s ease-in-out -9s infinite; }
    .bicho-mariposa-4 { width: 28px; height: 23px; left: 28%; top: 84%; animation: vueloMariposaB 15s ease-in-out -2s infinite; }

    .bicho-libelula-1 { width: 33px; height: 21px; left: 24%; top: 22%; animation: vueloLibelulaA 14s linear infinite; }
    .bicho-libelula-2 { width: 29px; height: 19px; left: 68%; top: 48%; animation: vueloLibelulaB 17s linear -6s infinite; }
    .bicho-libelula-3 { width: 31px; height: 20px; left: 46%; top: 88%; animation: vueloLibelulaA 19s linear -11s infinite; }

    .bicho-escarabajo-1 { width: 27px; height: 18px; left: 6%; top: 88%; animation: andarEscarabajoA 20s linear infinite; }
    .bicho-escarabajo-2 { width: 25px; height: 17px; left: 58%; top: 92%; animation: andarEscarabajoB 23s linear -8s infinite; }
    .bicho-escarabajo-3 { width: 23px; height: 16px; left: 34%; top: 94%; animation: andarEscarabajoA 25s linear -14s infinite; }
    .bicho-escarabajo-4 { width: 26px; height: 17px; left: 82%; top: 91%; animation: andarEscarabajoB 22s linear -4s infinite; }

    @keyframes vueloMosquitaA {
      0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
      25% { transform: translate3d(46px, -26px, 0) rotate(9deg); }
      50% { transform: translate3d(18px, -48px, 0) rotate(-7deg); }
      75% { transform: translate3d(-32px, -16px, 0) rotate(6deg); }
    }
    @keyframes vueloMosquitaB {
      0%, 100% { transform: translate3d(0, 0, 0) rotate(0deg); }
      25% { transform: translate3d(-42px, 24px, 0) rotate(-8deg); }
      50% { transform: translate3d(-16px, -30px, 0) rotate(10deg); }
      75% { transform: translate3d(28px, 14px, 0) rotate(-5deg); }
    }
    @keyframes vueloLuciernagaA {
      0%, 100% { transform: translate3d(0, 0, 0); }
      33% { transform: translate3d(52px, -36px, 0); }
      66% { transform: translate3d(-26px, -56px, 0); }
    }
    @keyframes vueloLuciernagaB {
      0%, 100% { transform: translate3d(0, 0, 0); }
      33% { transform: translate3d(-48px, -28px, 0); }
      66% { transform: translate3d(32px, -48px, 0); }
    }
    @keyframes brilloLuciernaga {
      0%, 100% { filter: drop-shadow(0 0 5px rgba(163, 230, 53, 0.38)); }
      50% { filter: drop-shadow(0 0 16px rgba(190, 242, 100, 0.98)); }
    }
    @keyframes vueloMariposaA {
      0%, 100% { transform: translate3d(0, 0, 0) rotate(-4deg); }
      25% { transform: translate3d(62px, -30px, 0) rotate(7deg); }
      50% { transform: translate3d(104px, 10px, 0) rotate(-6deg); }
      75% { transform: translate3d(42px, 34px, 0) rotate(5deg); }
    }
    @keyframes vueloMariposaB {
      0%, 100% { transform: translate3d(0, 0, 0) rotate(4deg); }
      25% { transform: translate3d(-56px, -24px, 0) rotate(-7deg); }
      50% { transform: translate3d(-94px, 16px, 0) rotate(6deg); }
      75% { transform: translate3d(-38px, 30px, 0) rotate(-5deg); }
    }
    @keyframes vueloLibelulaA {
      0%, 100% { transform: translate3d(0, 0, 0); }
      50% { transform: translate3d(120px, -28px, 0); }
    }
    @keyframes vueloLibelulaB {
      0%, 100% { transform: translate3d(0, 0, 0); }
      50% { transform: translate3d(-125px, -24px, 0); }
    }
    @keyframes andarEscarabajoA {
      0%, 100% { transform: translate3d(0, 0, 0) scaleX(1); }
      49% { transform: translate3d(105px, -4px, 0) scaleX(1); }
      50% { transform: translate3d(105px, -4px, 0) scaleX(-1); }
      99% { transform: translate3d(0, 0, 0) scaleX(-1); }
    }
    @keyframes andarEscarabajoB {
      0%, 100% { transform: translate3d(0, 0, 0) scaleX(-1); }
      49% { transform: translate3d(-100px, -3px, 0) scaleX(-1); }
      50% { transform: translate3d(-100px, -3px, 0) scaleX(1); }
      99% { transform: translate3d(0, 0, 0) scaleX(1); }
    }

    body.ambiente-suave .bicho-item,
    body.ambiente-suave .gota,
    body.ambiente-suave .copo-nieve,
    body.ambiente-suave .flor-petalo {
      animation-duration: 28s !important;
      opacity: 0.44;
    }
    body.ambiente-off .bichos-capa,
    body.ambiente-off .clima-capa,
    body.ambiente-off .destello-tormenta {
      display: none !important;
    }
    @media (prefers-reduced-motion: reduce) {
      .bicho-item, .gota, .copo-nieve, .flor-petalo, .destello-tormenta {
        animation: none !important;
      }
    }

    .wrap { position: relative; z-index: 3; max-width: 1120px; margin: 0 auto; padding: 18px 16px 48px; }
    .topbar {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
      background: linear-gradient(135deg, rgba(18, 28, 49, 0.94), rgba(12, 20, 38, 0.90));
      border: 1px solid rgba(148, 163, 184, 0.30);
      border-radius: 20px; padding: 12px 16px; margin-bottom: 16px; backdrop-filter: blur(12px);
      box-shadow: 0 12px 30px rgba(0, 0, 0, 0.30);
    }
    .brand-group { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .brand-emblem {
      display: inline-flex; align-items: center; justify-content: center;
      width: 34px; height: 34px; border-radius: 11px;
      background: linear-gradient(135deg, rgba(56, 189, 248, 0.24), rgba(236, 72, 153, 0.20));
      border: 1px solid rgba(125, 211, 252, 0.45);
      box-shadow: 0 0 18px rgba(56, 189, 248, 0.25);
    }
    .brand-title {
      font-weight: 800; font-size: 1.1rem; letter-spacing: -0.015em;
      background: linear-gradient(90deg, #f8fafc 0%, #7dd3fc 55%, #f9a8d4 100%);
      -webkit-background-clip: text; background-clip: text; color: transparent;
    }
    .pill-creator {
      font-size: 0.76rem; color: #fde68a; background: rgba(245, 158, 11, 0.16);
      border: 1px solid rgba(245, 158, 11, 0.42); padding: 3px 10px; border-radius: 999px; font-weight: 700;
    }
    .pill-tema-dia {
      font-size: 0.76rem; color: #f5d0fe; background: rgba(168, 85, 247, 0.16);
      border: 1px solid rgba(192, 132, 252, 0.42); padding: 3px 10px; border-radius: 999px; font-weight: 700;
    }
    .pill-vistas {
      font-size: 0.76rem; color: #a7f3d0; background: rgba(16, 185, 129, 0.15);
      border: 1px solid rgba(52, 211, 153, 0.38); padding: 3px 10px; border-radius: 999px; font-weight: 700;
    }
    .sync-dot {
      font-size: 0.76rem; color: #86efac; background: rgba(34, 197, 94, 0.14);
      border: 1px solid rgba(34, 197, 94, 0.35); padding: 3px 9px; border-radius: 999px; font-weight: 700;
    }
    .sync-dot.reconectando { color: #fde68a; background: rgba(245, 158, 11, 0.16); border-color: rgba(245, 158, 11, 0.45); }

    .grid-main { display: grid; grid-template-columns: 1.55fr 1fr; gap: 16px; align-items: start; }
    @media (max-width: 860px) { .grid-main { grid-template-columns: 1fr; } }

    .card {
      position: relative;
      background: linear-gradient(165deg, rgba(22, 34, 60, 0.95), rgba(13, 21, 39, 0.97));
      border: 1px solid rgba(148, 163, 184, 0.26);
      border-top: 2px solid var(--acento-tema);
      border-radius: 22px; padding: 18px; margin-bottom: 14px; backdrop-filter: blur(12px);
      box-shadow: 0 14px 34px rgba(0, 0, 0, 0.34), 0 0 30px var(--glow-tema);
      transition: border-color 0.2s ease, box-shadow 0.25s ease;
    }
    .card-header { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; }
    .row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
    h1, h2 { margin: 0; font-weight: 700; }
    h1 { font-size: 1.42rem; letter-spacing: -0.02em; }
    h2 { font-size: 1.12rem; letter-spacing: -0.01em; }
    .muted { color: var(--muted); font-size: 0.89rem; }

    .subpanel {
      background: linear-gradient(155deg, var(--surface-sub), rgba(11, 20, 38, 0.95));
      border: 1px solid rgba(148, 163, 184, 0.24);
      border-radius: 18px;
      padding: 14px;
      margin-bottom: 12px;
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.04);
    }

    .input, select.input {
      background: rgba(8, 15, 30, 0.95);
      color: var(--txt);
      border: 1px solid rgba(148, 163, 184, 0.36);
      border-radius: 12px;
      padding: 10px 12px;
      font-size: 0.92rem;
      outline: none;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .input:focus { border-color: var(--acento-tema); box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.18); }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      padding: 10px 14px;
      border-radius: 13px;
      border: 1px solid rgba(255, 255, 255, 0.14);
      font-size: 0.88rem;
      font-weight: 700;
      text-decoration: none;
      cursor: pointer;
      color: #ffffff;
      transition: transform 0.13s ease, filter 0.15s ease, box-shadow 0.15s ease;
    }
    .btn:hover:not(:disabled) { transform: translateY(-1.5px); filter: brightness(1.08); box-shadow: 0 8px 18px rgba(0, 0, 0, 0.28); }
    .btn:active:not(:disabled) { transform: translateY(0); }
    .btn:disabled { opacity: 0.45; cursor: not-allowed; }
    .btn-primary { background: linear-gradient(135deg, #0284c7, #2563eb); }
    .btn-ok { background: linear-gradient(135deg, #16a34a, #059669); }
    .btn-amber { background: linear-gradient(135deg, #d97706, #ea580c); }
    .btn-violet { background: linear-gradient(135deg, #9333ea, #6d28d9); }
    .btn-pink { background: linear-gradient(135deg, #db2777, #be185d); }
    .btn-teal { background: linear-gradient(135deg, #0d9488, #0f766e); }
    .btn-danger { background: linear-gradient(135deg, #dc2626, #be123c); }
    .btn-sec { background: rgba(30, 41, 59, 0.92); border-color: rgba(148, 163, 184, 0.34); }

    .alert-err {
      background: rgba(239, 68, 68, 0.18);
      border: 1px solid rgba(248, 113, 113, 0.58);
      color: #fecaca;
      padding: 11px 14px;
      border-radius: 14px;
      margin-bottom: 12px;
      font-weight: 700;
    }

    .directorio-box {
      background: linear-gradient(155deg, rgba(16, 185, 129, 0.14), rgba(15, 23, 42, 0.95));
      border: 1px solid rgba(16, 185, 129, 0.40);
      border-radius: 18px;
      padding: 15px;
      margin-top: 12px;
    }
    .dir-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 10px; margin-top: 10px; }
    .dir-card {
      background: rgba(10, 18, 34, 0.92);
      border: 1px solid rgba(148, 163, 184, 0.25);
      border-radius: 14px;
      padding: 11px 13px;
      display: flex;
      flex-direction: column;
      gap: 4px;
    }
    .dir-nombre { font-weight: 800; font-size: 0.98rem; color: #f8fafc; }
    .dir-cat {
      display: inline-block;
      align-self: flex-start;
      font-size: 0.72rem;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 999px;
      background: rgba(16, 185, 129, 0.18);
      color: #6ee7b7;
      border: 1px solid rgba(16, 185, 129, 0.35);
    }
    .dir-dato { font-size: 0.82rem; color: var(--muted); }

    .promo-box {
      background: linear-gradient(145deg, rgba(245, 158, 11, 0.15), rgba(168, 85, 247, 0.10), rgba(15, 23, 42, 0.96));
      border: 1px solid rgba(245, 158, 11, 0.44);
      border-radius: 18px;
      padding: 15px;
      margin-top: 12px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .promo-item {
      background: rgba(9, 16, 32, 0.88);
      border: 1px solid rgba(245, 158, 11, 0.30);
      border-radius: 15px;
      padding: 13px;
    }
    .ad-tag {
      display: inline-block;
      font-size: 0.72rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #fde68a;
      background: rgba(245, 158, 11, 0.2);
      border: 1px solid rgba(245, 158, 11, 0.45);
      padding: 2px 9px;
      border-radius: 999px;
      margin-bottom: 8px;
    }
    .promo-fila { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; }
    .promo-media-grupo { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .promo-img {
      max-width: 240px;
      width: 100%;
      max-height: 170px;
      object-fit: cover;
      border-radius: 12px;
      border: 1px solid rgba(245, 158, 11, 0.38);
      cursor: zoom-in;
      transition: transform 0.16s ease, box-shadow 0.16s ease;
    }
    .promo-img:hover { transform: scale(1.02); box-shadow: 0 8px 20px rgba(0, 0, 0, 0.45); }
    .promo-vid {
      max-width: 280px;
      width: 100%;
      max-height: 180px;
      border-radius: 12px;
      border: 1px solid rgba(168, 85, 247, 0.42);
      background: #050811;
    }

    .lightbox-overlay {
      position: fixed;
      inset: 0;
      background: rgba(4, 8, 18, 0.88);
      backdrop-filter: blur(6px);
      display: none;
      align-items: center;
      justify-content: center;
      padding: 20px;
      z-index: 200;
    }
    .lightbox-overlay.abierto { display: flex; }
    .lightbox-caja {
      position: relative;
      max-width: min(92vw, 860px);
      max-height: 88vh;
      background: rgba(12, 20, 38, 0.96);
      border: 1px solid rgba(245, 158, 11, 0.45);
      border-radius: 18px;
      padding: 14px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.65);
      display: flex;
      flex-direction: column;
      align-items: center;
      gap: 10px;
    }
    .lightbox-img {
      max-width: 100%;
      max-height: 76vh;
      width: auto;
      height: auto;
      object-fit: contain;
      border-radius: 12px;
      display: block;
    }
    .lightbox-cerrar {
      position: absolute;
      top: 10px;
      right: 10px;
      width: 36px;
      height: 36px;
      border-radius: 999px;
      border: 1px solid rgba(148, 163, 184, 0.35);
      background: rgba(15, 23, 42, 0.92);
      color: #ffffff;
      font-size: 1.1rem;
      font-weight: 800;
      cursor: pointer;
    }

    .juegos-pizarra { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    @media (max-width: 520px) { .juegos-pizarra { grid-template-columns: 1fr; } }
    .juego-chip-card {
      background: linear-gradient(155deg, rgba(24, 38, 70, 0.94), rgba(12, 20, 38, 0.97));
      border: 1px solid rgba(148, 163, 184, 0.25);
      border-radius: 15px;
      padding: 11px 13px;
      display: flex;
      flex-direction: column;
      gap: 4px;
    }
    .juego-chip-card.c-triqui { border-left: 4px solid var(--cyan); }
    .juego-chip-card.c-ahorcado { border-left: 4px solid var(--amber); }
    .juego-chip-card.c-ppt { border-left: 4px solid var(--violet); }
    .juego-chip-card.c-dados { border-left: 4px solid var(--emerald); }
    .juego-chip-card.c-sopa { border-left: 4px solid #ec4899; }
    .juego-chip-card.c-bloques { border-left: 4px solid #facc15; }
    .juego-chip-card.c-ajedrez { border-left: 4px solid #2dd4bf; }
    .sello-ritmo { font-size: 0.73rem; color: #bae6fd; font-weight: 700; }

    .scoreboard { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 12px; }
    .score-box {
      background: linear-gradient(160deg, var(--surface-sub), rgba(11, 20, 38, 0.96));
      border: 1px solid var(--line);
      border-radius: 16px;
      padding: 11px 12px;
      text-align: center;
    }
    .score-box.j1 { border-color: rgba(56, 189, 248, 0.48); }
    .score-box.j2 { border-color: rgba(251, 113, 133, 0.48); }
    .score-box.emp { border-color: rgba(168, 85, 247, 0.40); }
    .score-box .lbl { font-size: 0.78rem; color: var(--muted); font-weight: 700; }
    .score-box .val { font-size: 1.48rem; font-weight: 800; margin-top: 2px; font-variant-numeric: tabular-nums; }

    .aviso-turno {
      background: linear-gradient(90deg, rgba(56, 189, 248, 0.16), rgba(168, 85, 247, 0.12));
      border: 1px solid rgba(56, 189, 248, 0.42);
      color: #e0f2fe;
      padding: 10px 14px;
      border-radius: 14px;
      font-weight: 700;
      margin-bottom: 10px;
    }
    .banner-estado {
      background: rgba(34, 197, 94, 0.18);
      border: 1px solid rgba(34, 197, 94, 0.54);
      color: #dcfce7;
      padding: 11px 14px;
      border-radius: 14px;
      font-weight: 700;
      margin-bottom: 12px;
    }

    .roles-bar { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
    @media (max-width: 560px) { .roles-bar { grid-template-columns: 1fr; } }
    .rol-card {
      background: var(--surface-sub);
      border: 1px solid var(--line);
      border-radius: 14px;
      padding: 10px 13px;
    }
    .rol-card.activo { border-color: var(--emerald); box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.35); }

    .relojes-infinito { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
    .reloj-bando {
      background: rgba(10, 18, 34, 0.92);
      border: 1px solid var(--line);
      border-radius: 14px;
      padding: 10px 13px;
      display: flex;
      justify-content: space-between;
      align-items: center;
    }
    .reloj-bando.corriendo { border-color: var(--cyan); }
    .reloj-tiempo { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 1.15rem; font-weight: 800; font-variant-numeric: tabular-nums; }

    .triqui-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 11px;
      max-width: 390px;
      margin: 12px auto 4px;
    }
    .celda-t {
      width: 100%;
      aspect-ratio: 1 / 1;
      min-height: 92px;
      border-radius: 18px;
      border: 2px solid rgba(56, 189, 248, 0.38);
      background: linear-gradient(155deg, rgba(16, 29, 56, 0.96), rgba(9, 17, 34, 0.98));
      color: var(--txt);
      font-size: clamp(2.2rem, 6vw, 3.2rem);
      font-weight: 800;
      line-height: 1;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      user-select: none;
      transition: transform 0.12s ease, border-color 0.15s ease, background 0.15s ease;
    }
    .celda-t:hover:not(:disabled) { transform: translateY(-2px); border-color: var(--cyan); }
    .celda-t:disabled { opacity: 1; cursor: default; }
    .celda-t.ficha-x { color: #38bdf8; border-color: rgba(56, 189, 248, 0.75); text-shadow: 0 0 18px rgba(56, 189, 248, 0.45); }
    .celda-t.ficha-o { color: #fb7185; border-color: rgba(251, 113, 133, 0.75); text-shadow: 0 0 18px rgba(251, 113, 133, 0.45); }
    .celda-t.ganadora {
      background: linear-gradient(155deg, rgba(34, 197, 94, 0.28), rgba(16, 185, 129, 0.18));
      border-color: #4ade80;
      box-shadow: 0 0 20px rgba(74, 222, 128, 0.32);
    }

    @keyframes popIn {
      0% { transform: scale(0.84); opacity: 0.4; }
      100% { transform: scale(1); opacity: 1; }
    }
    @keyframes pulsoSuave {
      0%, 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.28); }
      50% { box-shadow: 0 0 0 6px rgba(34, 197, 94, 0); }
    }

    .ahorcado-stage {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 16px;
      background: var(--surface-sub);
      border: 1px solid rgba(245, 158, 11, 0.34);
      border-radius: 16px;
      padding: 14px;
    }
    .ahorcado-body-part { stroke: #fbbf24; stroke-width: 3.5; stroke-linecap: round; fill: none; opacity: 0; transition: opacity 0.2s ease; }
    .ahorcado-body-part.visible { opacity: 1; }
    .amenaza-barra { display: grid; grid-template-columns: repeat(6, 1fr); gap: 5px; margin: 8px 0 4px; }
    .amenaza-seg { height: 7px; border-radius: 999px; background: rgba(255, 255, 255, 0.10); }
    .amenaza-seg.activa-leve { background: var(--amber); }
    .amenaza-seg.activa-alta { background: var(--danger); }
    .palabra-slots { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0 6px; font-size: 1.5rem; font-weight: 800; }
    .slot-let {
      min-width: 34px;
      height: 44px;
      border-bottom: 3px solid var(--amber);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: rgba(13, 20, 34, 0.9);
      border-radius: 8px 8px 0 0;
      padding: 0 6px;
      animation: popIn 0.18s ease;
    }
    .slot-espacio { min-width: 16px; height: 44px; display: inline-flex; align-items: center; justify-content: center; }
    .letras-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(38px, 1fr)); gap: 6px; margin-top: 10px; }
    .btn-letra {
      padding: 8px 0;
      border-radius: 9px;
      border: 1px solid rgba(245, 158, 11, 0.28);
      background: var(--surface-tile);
      color: var(--txt);
      font-weight: 700;
      cursor: pointer;
    }
    .btn-letra:hover:not(:disabled) { border-color: var(--amber); }
    .btn-letra.acierto { border-color: var(--emerald); color: #86efac; background: rgba(34, 197, 94, 0.16); }
    .btn-letra.fallo { border-color: var(--rose); color: #fda4af; background: rgba(251, 113, 133, 0.16); }
    .btn-letra:disabled { opacity: 0.45; cursor: not-allowed; }

    .ppt-btns { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 14px 0; }
    .btn-ppt {
      padding: 18px 10px;
      border-radius: 16px;
      border: 1px solid rgba(168, 85, 247, 0.38);
      background: linear-gradient(160deg, rgba(46, 24, 76, 0.86), rgba(22, 36, 66, 0.96));
      color: var(--txt);
      font-size: 1.05rem;
      font-weight: 800;
      cursor: pointer;
      transition: border-color 0.15s ease, transform 0.12s ease;
    }
    .btn-ppt:hover:not(:disabled) { border-color: var(--violet); transform: translateY(-2px); }
    .btn-ppt:disabled { opacity: 0.42; cursor: not-allowed; }

    .dados-arena { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0; }
    @media (max-width: 600px) { .dados-arena { grid-template-columns: 1fr; } }
    .dado-panel.panel-j1 {
      background: linear-gradient(160deg, rgba(14, 42, 74, 0.84), rgba(15, 26, 52, 0.96));
      border: 1px solid rgba(56, 189, 248, 0.42);
      border-radius: 16px;
      padding: 14px;
      text-align: center;
    }
    .dado-panel.panel-j2 {
      background: linear-gradient(160deg, rgba(76, 20, 42, 0.84), rgba(24, 18, 42, 0.96));
      border: 1px solid rgba(251, 113, 133, 0.44);
      border-radius: 16px;
      padding: 14px;
      text-align: center;
    }
    .dado-panel.turno-ahora { border-color: var(--emerald); animation: pulsoSuave 2.2s infinite; }
    .dados-par { display: flex; justify-content: center; gap: 12px; margin: 10px 0; }
    .dado-cubo {
      width: 60px;
      height: 60px;
      border-radius: 15px;
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      grid-template-rows: repeat(3, 1fr);
      padding: 8px;
      place-items: center;
      animation: popIn 0.22s ease;
    }
    .dado-cubo.dado-j1 {
      background: linear-gradient(145deg, #0b2239, #061220);
      border: 1.5px solid rgba(56, 189, 248, 0.72);
      box-shadow: inset 0 1px 0 rgba(186, 230, 253, 0.2), 0 8px 16px rgba(2, 132, 199, 0.28);
    }
    .dado-cubo.dado-j1 .pip { background: #38bdf8; box-shadow: 0 0 7px rgba(56, 189, 248, 0.65); }
    .dado-cubo.dado-j2 {
      background: linear-gradient(145deg, #380e22, #1a0610);
      border: 1.5px solid rgba(251, 113, 133, 0.74);
      box-shadow: inset 0 1px 0 rgba(254, 205, 211, 0.2), 0 8px 16px rgba(225, 29, 72, 0.28);
    }
    .dado-cubo.dado-j2 .pip { background: #fb7185; box-shadow: 0 0 7px rgba(251, 113, 133, 0.65); }
    .pip { width: 8px; height: 8px; border-radius: 50%; }
    .pip.off { opacity: 0; }

    .sopa-layout { display: grid; grid-template-columns: 1.5fr 1fr; gap: 14px; align-items: start; margin-top: 10px; }
    @media (max-width: 720px) { .sopa-layout { grid-template-columns: 1fr; } }
    .sopa-grid {
      display: grid;
      grid-template-columns: repeat(14, 1fr);
      gap: 3px;
      background: rgba(8, 15, 30, 0.94);
      border: 1px solid rgba(236, 72, 153, 0.48);
      border-radius: 16px;
      padding: 8px;
    }
    .sopa-celda {
      aspect-ratio: 1 / 1;
      border-radius: 7px;
      border: 1px solid rgba(148, 163, 184, 0.25);
      background: rgba(20, 32, 58, 0.95);
      color: #f8fafc;
      font-weight: 800;
      font-size: clamp(0.66rem, 1.9vw, 0.86rem);
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      padding: 0;
      transition: transform 0.08s ease, background 0.1s ease, border-color 0.1s ease;
    }
    .sopa-celda:hover:not(:disabled) { border-color: #f472b6; transform: scale(1.05); }
    .sopa-celda.seleccionada { background: rgba(236, 72, 153, 0.38); border-color: #f472b6; color: #fce7f3; }
    .sopa-celda.encontrada { background: rgba(34, 197, 94, 0.28); border-color: #4ade80; color: #dcfce7; }
    .sopa-celda:disabled { opacity: 0.55; cursor: not-allowed; }
    .sopa-palabras-lista { display: flex; flex-wrap: wrap; gap: 7px; margin-top: 8px; }
    .sopa-tag {
      padding: 5px 10px;
      border-radius: 999px;
      font-size: 0.78rem;
      font-weight: 700;
      border: 1px solid rgba(236, 72, 153, 0.35);
      background: rgba(30, 41, 59, 0.85);
      color: #f8fafc;
    }
    .sopa-tag.tachada {
      background: rgba(34, 197, 94, 0.24);
      border-color: #4ade80;
      color: #86efac;
      text-decoration: line-through;
    }

    .bloques-wrap { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start; justify-content: center; margin-top: 10px; }
    .bloques-tablero {
      display: grid;
      grid-template-columns: repeat(10, 26px);
      grid-template-rows: repeat(16, 26px);
      gap: 2px;
      padding: 8px;
      border-radius: 16px;
      background: rgba(6, 12, 24, 0.96);
      border: 2px solid rgba(250, 204, 21, 0.45);
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.42);
    }
    @media (max-width: 480px) {
      .bloques-tablero {
        grid-template-columns: repeat(10, 22px);
        grid-template-rows: repeat(16, 22px);
      }
    }
    .bloque-celda { border-radius: 5px; background: rgba(18, 29, 52, 0.78); border: 1px solid rgba(148, 163, 184, 0.08); }
    .bloque-celda.c1 { background: #38bdf8; box-shadow: inset 0 1px 0 rgba(255,255,255,0.35); }
    .bloque-celda.c2 { background: #facc15; box-shadow: inset 0 1px 0 rgba(255,255,255,0.35); }
    .bloque-celda.c3 { background: #a855f7; box-shadow: inset 0 1px 0 rgba(255,255,255,0.35); }
    .bloque-celda.c4 { background: #22c55e; box-shadow: inset 0 1px 0 rgba(255,255,255,0.35); }
    .bloque-celda.c5 { background: #fb7185; box-shadow: inset 0 1px 0 rgba(255,255,255,0.35); }
    .bloques-controles { display: flex; flex-direction: column; gap: 10px; min-width: 200px; }
    .pad-grid { display: grid; grid-template-columns: repeat(3, 52px); gap: 6px; justify-content: center; }

    .ajedrez-wrap { display: flex; flex-wrap: wrap; gap: 16px; align-items: flex-start; justify-content: center; margin-top: 10px; }
    .ajedrez-tablero {
      display: grid;
      grid-template-columns: repeat(8, 1fr);
      width: min(100%, 408px);
      aspect-ratio: 1 / 1;
      border-radius: 16px;
      overflow: hidden;
      border: 2px solid rgba(45, 212, 191, 0.55);
      box-shadow: 0 14px 30px rgba(0, 0, 0, 0.45);
    }
    .casilla-aj {
      border: none;
      padding: 0;
      font-size: clamp(1.45rem, 4.2vw, 2.15rem);
      line-height: 1;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      transition: filter 0.12s ease, transform 0.1s ease;
    }
    .casilla-aj.clara { background: #cbd5e1; color: #0f172a; }
    .casilla-aj.oscura { background: #1e3a5f; color: #f8fafc; }
    .casilla-aj.pieza-blanca { text-shadow: 0 1px 3px rgba(0, 0, 0, 0.55); }
    .casilla-aj.pieza-negra { color: #090d16; text-shadow: 0 0 2px rgba(255, 255, 255, 0.45); }
    .casilla-aj.seleccionada { outline: 3px solid #facc15; outline-offset: -3px; filter: brightness(1.15); }
    .casilla-aj.destino-valido { box-shadow: inset 0 0 0 3px #22c55e; }
    .casilla-aj.ultimo-mov { background-color: rgba(250, 204, 21, 0.24); }
    .casilla-aj.bloqueada-turno { cursor: not-allowed; opacity: 0.78; }

    .apuesta-placa {
      background: rgba(245, 158, 11, 0.12);
      border: 1px dashed rgba(245, 158, 11, 0.6);
      border-radius: 14px;
      padding: 10px 13px;
      color: #fde68a;
      font-weight: 700;
    }

    .rank-list, .hist-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 9px; }
    .rank-item {
      background: linear-gradient(135deg, rgba(30, 48, 86, 0.94), rgba(13, 22, 42, 0.98));
      border: 1px solid rgba(125, 211, 252, 0.26);
      border-left: 4px solid var(--acento-tema);
      border-radius: 14px;
      padding: 11px 14px;
      font-size: 0.9rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.24);
    }
    .rank-item.top-1 {
      border-color: rgba(250, 204, 21, 0.78);
      border-left-color: #facc15;
      background: linear-gradient(135deg, rgba(120, 88, 16, 0.52), rgba(20, 30, 52, 0.96));
    }
    .rank-item.top-2 {
      border-color: rgba(226, 232, 240, 0.68);
      border-left-color: #e2e8f0;
      background: linear-gradient(135deg, rgba(71, 85, 105, 0.54), rgba(20, 30, 52, 0.96));
    }
    .rank-item.top-3 {
      border-color: rgba(251, 146, 60, 0.72);
      border-left-color: #fb923c;
      background: linear-gradient(135deg, rgba(124, 58, 18, 0.52), rgba(20, 30, 52, 0.96));
    }
    .rank-jugador { display: inline-flex; align-items: center; gap: 8px; font-weight: 700; color: #f8fafc; }
    .rank-simbolo {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 24px;
      height: 24px;
      border-radius: 8px;
      background: rgba(15, 23, 42, 0.85);
      border: 1px solid rgba(148, 163, 184, 0.3);
      font-size: 0.85rem;
      color: #fde68a;
    }
    .rank-metrica { display: inline-flex; align-items: center; gap: 6px; text-align: right; font-variant-numeric: tabular-nums; }
    .rank-pts {
      background: rgba(34, 197, 94, 0.16);
      border: 1px solid rgba(34, 197, 94, 0.42);
      color: #86efac;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 800;
    }

    .hist-item {
      background: linear-gradient(135deg, rgba(24, 39, 72, 0.94), rgba(12, 20, 38, 0.98));
      border: 1px solid rgba(148, 163, 184, 0.24);
      border-left: 3px solid #38bdf8;
      border-radius: 13px;
      padding: 10px 13px;
      font-size: 0.87rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
    }
    .hist-texto { display: inline-flex; align-items: center; gap: 8px; color: #f1f5f9; }
    .hist-viñeta { color: #38bdf8; font-weight: 800; font-size: 0.9rem; }
    .badge-juego {
      font-size: 0.7rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.03em;
      padding: 3px 9px;
      border-radius: 999px;
      background: linear-gradient(135deg, rgba(56, 189, 248, 0.22), rgba(168, 85, 247, 0.18));
      border: 1px solid rgba(125, 211, 252, 0.36);
      color: #e0f2fe;
      flex-shrink: 0;
    }

    .toast {
      position: fixed;
      bottom: 18px;
      right: 18px;
      background: #0d1526;
      color: var(--txt);
      border: 1px solid var(--emerald);
      padding: 10px 15px;
      border-radius: 12px;
      font-weight: 700;
      opacity: 0;
      pointer-events: none;
      transition: opacity 0.2s ease;
      z-index: 99;
    }
    .toast.show { opacity: 1; }
  </style>
</head>
<body class="<?= htmlspecialchars($climaClase, ENT_QUOTES, 'UTF-8') ?>">
<script>
(() => {
  try {
    const amb = window.localStorage.getItem('jg_ambiente_v1');
    if (amb === 'suave') document.body.classList.add('ambiente-suave');
    if (amb === 'apagado') document.body.classList.add('ambiente-off');
    if (window.localStorage.getItem('jg_contraste_v1') === '1') document.body.classList.add('alto-contraste');
  } catch (e) {}
})();
</script>
<div class="destello-tormenta" aria-hidden="true"></div>

<div class="clima-capa" aria-hidden="true">
  <?php for ($g = 0; $g < 26; $g++): ?>
    <?php
    $leftG = ($g * 4 + 1) % 98;
    $durG = number_format(0.85 + (($g * 17) % 65) / 100, 2, '.', '');
    $delayG = number_format((($g * 29) % 120) / 100, 2, '.', '');
    ?>
    <span class="gota" style="left:<?= $leftG ?>%;--dur:<?= $durG ?>s;--delay:-<?= $delayG ?>s;"></span>
  <?php endfor; ?>

  <?php for ($n = 0; $n < 20; $n++): ?>
    <?php
    $leftN = ($n * 5 + 2) % 97;
    $durN = number_format(5.5 + (($n * 19) % 55) / 10, 1, '.', '');
    $delayN = number_format((($n * 23) % 80) / 10, 1, '.', '');
    $tamN = 6 + ($n % 5);
    ?>
    <span class="copo-nieve" style="left:<?= $leftN ?>%;width:<?= $tamN ?>px;height:<?= $tamN ?>px;--dur:<?= $durN ?>s;--delay:-<?= $delayN ?>s;"></span>
  <?php endfor; ?>

  <?php
  $coloresFlores = ['#f472b6', '#fbbf24', '#c084fc', '#38bdf8', '#fb7185', '#4ade80'];
  for ($f = 0; $f < 16; $f++):
      $leftF = ($f * 6 + 3) % 95;
      $durF = 7.5 + (($f * 13) % 60) / 10;
      $delayF = (($f * 19) % 80) / 10;
      $colorF = $coloresFlores[$f % count($coloresFlores)];
  ?>
    <svg class="flor-petalo" style="left:<?= $leftF ?>%;--dur:<?= $durF ?>s;--delay:-<?= $delayF ?>s;" viewBox="0 0 24 24" fill="none">
      <circle cx="12" cy="6" r="4.2" fill="<?= $colorF ?>" fill-opacity="0.82" />
      <circle cx="17.5" cy="10.5" r="4.2" fill="<?= $colorF ?>" fill-opacity="0.76" />
      <circle cx="15.4" cy="17.2" r="4.2" fill="<?= $colorF ?>" fill-opacity="0.82" />
      <circle cx="8.6" cy="17.2" r="4.2" fill="<?= $colorF ?>" fill-opacity="0.76" />
      <circle cx="6.5" cy="10.5" r="4.2" fill="<?= $colorF ?>" fill-opacity="0.82" />
      <circle cx="12" cy="12" r="2.6" fill="#fef08a" />
    </svg>
  <?php endfor; ?>
</div>

<div class="bichos-capa" aria-hidden="true">
  <svg class="bicho-item bicho-capa-cerca bicho-mosquita-1" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(224,242,254,0.48)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(224,242,254,0.48)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#facc15" />
    <circle cx="8.5" cy="13.5" r="2.6" fill="#1e293b" />
    <circle cx="7.6" cy="12.8" r="0.8" fill="#ffffff" />
    <path d="M12 18L10 22M15 18L17 22M7 15L4 18" stroke="#94a3b8" stroke-width="1.3" stroke-linecap="round" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-mosquita-2" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(186,230,253,0.44)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(186,230,253,0.44)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#38bdf8" />
    <circle cx="8.5" cy="13.5" r="2.5" fill="#0f172a" />
    <path d="M12 18L10 22M15 18L17 22" stroke="#94a3b8" stroke-width="1.3" stroke-linecap="round" />
  </svg>
  <svg class="bicho-item bicho-capa-fondo bicho-mosquita-3" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(251,207,232,0.44)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(251,207,232,0.44)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#f472b6" />
    <circle cx="8.5" cy="13.5" r="2.5" fill="#0f172a" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-mosquita-4" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(254,240,138,0.44)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(254,240,138,0.44)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#fb923c" />
    <circle cx="8.5" cy="13.5" r="2.5" fill="#0f172a" />
  </svg>
  <svg class="bicho-item bicho-capa-cerca bicho-mosquita-5" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(167,243,208,0.44)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(167,243,208,0.44)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#2dd4bf" />
    <circle cx="8.5" cy="13.5" r="2.5" fill="#0f172a" />
  </svg>
  <svg class="bicho-item bicho-capa-cerca bicho-luciernaga-1" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5" ry="2.8" transform="rotate(-18 10 7)" fill="rgba(236,252,203,0.44)" />
    <ellipse cx="16" cy="7" rx="5" ry="2.8" transform="rotate(18 16 7)" fill="rgba(236,252,203,0.44)" />
    <ellipse cx="13" cy="14" rx="6" ry="4" fill="#334155" />
    <ellipse cx="17.5" cy="14" rx="3.4" ry="3" fill="#a3e635" />
    <circle cx="8" cy="13.5" r="2.2" fill="#0f172a" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-luciernaga-2" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5" ry="2.8" transform="rotate(-18 10 7)" fill="rgba(254,249,195,0.44)" />
    <ellipse cx="16" cy="7" rx="5" ry="2.8" transform="rotate(18 16 7)" fill="rgba(254,249,195,0.44)" />
    <ellipse cx="13" cy="14" rx="6" ry="4" fill="#334155" />
    <ellipse cx="17.5" cy="14" rx="3.4" ry="3" fill="#facc15" />
  </svg>
  <svg class="bicho-item bicho-capa-cerca bicho-luciernaga-3" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5" ry="2.8" transform="rotate(-18 10 7)" fill="rgba(167,243,208,0.44)" />
    <ellipse cx="16" cy="7" rx="5" ry="2.8" transform="rotate(18 16 7)" fill="rgba(167,243,208,0.44)" />
    <ellipse cx="13" cy="14" rx="6" ry="4" fill="#1e293b" />
    <ellipse cx="17.5" cy="14" rx="3.4" ry="3" fill="#34d399" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-luciernaga-4" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5" ry="2.8" transform="rotate(-18 10 7)" fill="rgba(251,207,232,0.44)" />
    <ellipse cx="16" cy="7" rx="5" ry="2.8" transform="rotate(18 16 7)" fill="rgba(251,207,232,0.44)" />
    <ellipse cx="13" cy="14" rx="6" ry="4" fill="#1e293b" />
    <ellipse cx="17.5" cy="14" rx="3.4" ry="3" fill="#f472b6" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-mariposa-1" viewBox="0 0 32 26" fill="none">
    <path d="M16 13C11 4 3 5 5 12C6 16 12 15 16 13Z" fill="#c084fc" />
    <path d="M16 13C21 4 29 5 27 12C26 16 20 15 16 13Z" fill="#a855f7" />
    <path d="M16 14C12 15 8 20 11 22C14 23 15 18 16 14Z" fill="#e879f9" />
    <path d="M16 14C20 15 24 20 21 22C18 23 17 18 16 14Z" fill="#d946ef" />
    <rect x="15" y="7" width="2" height="13" rx="1" fill="#f8fafc" />
  </svg>
  <svg class="bicho-item bicho-capa-fondo bicho-mariposa-2" viewBox="0 0 32 26" fill="none">
    <path d="M16 13C11 4 3 5 5 12C6 16 12 15 16 13Z" fill="#fb7185" />
    <path d="M16 13C21 4 29 5 27 12C26 16 20 15 16 13Z" fill="#f43f5e" />
    <path d="M16 14C12 15 8 20 11 22C14 23 15 18 16 14Z" fill="#fda4af" />
    <path d="M16 14C20 15 24 20 21 22C18 23 17 18 16 14Z" fill="#fb7185" />
    <rect x="15" y="7" width="2" height="13" rx="1" fill="#f8fafc" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-mariposa-3" viewBox="0 0 32 26" fill="none">
    <path d="M16 13C11 4 3 5 5 12C6 16 12 15 16 13Z" fill="#34d399" />
    <path d="M16 13C21 4 29 5 27 12C26 16 20 15 16 13Z" fill="#10b981" />
    <path d="M16 14C12 15 8 20 11 22C14 23 15 18 16 14Z" fill="#6ee7b7" />
    <path d="M16 14C20 15 24 20 21 22C18 23 17 18 16 14Z" fill="#34d399" />
    <rect x="15" y="7" width="2" height="13" rx="1" fill="#f8fafc" />
  </svg>
  <svg class="bicho-item bicho-capa-cerca bicho-mariposa-4" viewBox="0 0 32 26" fill="none">
    <path d="M16 13C11 4 3 5 5 12C6 16 12 15 16 13Z" fill="#38bdf8" />
    <path d="M16 13C21 4 29 5 27 12C26 16 20 15 16 13Z" fill="#0284c7" />
    <path d="M16 14C12 15 8 20 11 22C14 23 15 18 16 14Z" fill="#7dd3fc" />
    <path d="M16 14C20 15 24 20 21 22C18 23 17 18 16 14Z" fill="#38bdf8" />
    <rect x="15" y="7" width="2" height="13" rx="1" fill="#f8fafc" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-libelula-1" viewBox="0 0 36 22" fill="none">
    <ellipse cx="14" cy="7" rx="8" ry="2.2" transform="rotate(-12 14 7)" fill="rgba(153,246,228,0.45)" />
    <ellipse cx="14" cy="14" rx="8" ry="2.2" transform="rotate(12 14 14)" fill="rgba(153,246,228,0.45)" />
    <path d="M8 11L31 11" stroke="#2dd4bf" stroke-width="2.6" stroke-linecap="round" />
    <circle cx="8" cy="11" r="3.4" fill="#0f766e" />
  </svg>
  <svg class="bicho-item bicho-capa-fondo bicho-libelula-2" viewBox="0 0 36 22" fill="none">
    <ellipse cx="14" cy="7" rx="8" ry="2.2" transform="rotate(-12 14 7)" fill="rgba(199,210,254,0.45)" />
    <ellipse cx="14" cy="14" rx="8" ry="2.2" transform="rotate(12 14 14)" fill="rgba(199,210,254,0.45)" />
    <path d="M8 11L31 11" stroke="#818cf8" stroke-width="2.5" stroke-linecap="round" />
    <circle cx="8" cy="11" r="3.2" fill="#3730a3" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-libelula-3" viewBox="0 0 36 22" fill="none">
    <ellipse cx="14" cy="7" rx="8" ry="2.2" transform="rotate(-12 14 7)" fill="rgba(253,164,175,0.45)" />
    <ellipse cx="14" cy="14" rx="8" ry="2.2" transform="rotate(12 14 14)" fill="rgba(199,210,254,0.45)" />
    <path d="M8 11L31 11" stroke="#fb7185" stroke-width="2.5" stroke-linecap="round" />
    <circle cx="8" cy="11" r="3.2" fill="#9f1239" />
  </svg>
  <svg class="bicho-item bicho-capa-cerca bicho-escarabajo-1" viewBox="0 0 32 20" fill="none">
    <ellipse cx="17" cy="12" rx="8.5" ry="5.2" fill="#38bdf8" />
    <line x1="17" y1="7" x2="17" y2="17" stroke="#082f49" stroke-width="1.4" />
    <circle cx="8" cy="12" r="3.4" fill="#0f172a" />
    <path d="M12 16L10 19.5M17 17L17 20M22 16L24 19.5M6 10L3 7.5" stroke="#bae6fd" stroke-width="1.3" stroke-linecap="round" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-escarabajo-2" viewBox="0 0 32 20" fill="none">
    <ellipse cx="17" cy="12" rx="8.5" ry="5.2" fill="#f59e0b" />
    <line x1="17" y1="7" x2="17" y2="17" stroke="#451a03" stroke-width="1.4" />
    <circle cx="8" cy="12" r="3.4" fill="#0f172a" />
    <path d="M12 16L10 19.5M17 17L17 20M22 16L24 19.5M6 10L3 7.5" stroke="#fde68a" stroke-width="1.3" stroke-linecap="round" />
  </svg>
  <svg class="bicho-item bicho-capa-fondo bicho-escarabajo-3" viewBox="0 0 32 20" fill="none">
    <ellipse cx="17" cy="12" rx="8.5" ry="5.2" fill="#22c55e" />
    <line x1="17" y1="7" x2="17" y2="17" stroke="#052e16" stroke-width="1.4" />
    <circle cx="8" cy="12" r="3.4" fill="#0f172a" />
    <path d="M12 16L10 19.5M17 17L17 20M22 16L24 19.5M6 10L3 7.5" stroke="#bbf7d0" stroke-width="1.3" stroke-linecap="round" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-escarabajo-4" viewBox="0 0 32 20" fill="none">
    <ellipse cx="17" cy="12" rx="8.5" ry="5.2" fill="#e879f9" />
    <line x1="17" y1="7" x2="17" y2="17" stroke="#4a044e" stroke-width="1.4" />
    <circle cx="8" cy="12" r="3.4" fill="#0f172a" />
    <path d="M12 16L10 19.5M17 17L17 20M22 16L24 19.5M6 10L3 7.5" stroke="#f5d0fe" stroke-width="1.3" stroke-linecap="round" />
  </svg>
</div>

<div class="wrap">
  <header class="topbar">
    <div class="brand-group">
      <span class="brand-emblem" aria-hidden="true">
        <svg viewBox="0 0 32 32" width="24" height="24" fill="none">
          <defs>
            <linearGradient id="logoArena" x1="0" y1="0" x2="1" y2="1">
              <stop offset="0%" stop-color="#38bdf8" />
              <stop offset="55%" stop-color="#ec4899" />
              <stop offset="100%" stop-color="#facc15" />
            </linearGradient>
          </defs>
          <polygon points="16,3 19.5,12.5 29,16 19.5,19.5 16,29 12.5,19.5 3,16 12.5,12.5" fill="url(#logoArena)" />
          <circle cx="16" cy="16" r="3" fill="#080e1c" />
        </svg>
      </span>
      <span class="brand-title">Arena Multijugador</span>
      <span class="pill-creator">Creador: Stiven Cano</span>
      <?php if ($mostrarInicio || !$salaActual): ?>
        <span class="pill-tema-dia"><?= htmlspecialchars($temaDiario['franja'] . ' · ' . $temaDiario['nombre'] . ' · ' . $climaInfo['etiqueta'], ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
      <span id="vistasMensualesBadge" class="pill-vistas">Vistas: <?= htmlspecialchars(formatearComparativaMensual($vistasMensuales), ENT_QUOTES, 'UTF-8') ?></span>
      <span id="estadoSync" class="sync-dot">IA Guardiana · En línea</span>
    </div>
    <div class="row">
      <input id="inputApodo" class="input" type="text" maxlength="20" placeholder="Tu apodo" style="width:155px;" onkeydown="if(event.key==='Enter'){event.preventDefault();aplicarApodo();}" />
      <select id="selectMovBichos" class="input" title="Movimiento de criaturas y clima" onchange="aplicarPreferenciasVisuales()" style="padding:9px 11px;font-size:0.82rem;">
        <option value="normal">Ambiente: Normal</option>
        <option value="suave">Ambiente: Suave</option>
        <option value="apagado">Ambiente: Off</option>
      </select>
      <button type="button" id="btnContraste" class="btn btn-sec" style="padding:9px 11px;font-size:0.82rem;" onclick="alternarContraste()">Contraste</button>
      <?php if ($salaActual): ?>
        <button type="button" class="btn btn-sec" onclick="aplicarApodo()">Aplicar apodo</button>
        <a class="btn btn-sec" href="?inicio=1">Inicio</a>
        <button type="button" class="btn btn-sec" onclick="copiarCodigo()">Sala <?= htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') ?></button>
      <?php endif; ?>
    </div>
  </header>

  <div id="avisoDinamico" class="alert-err" style="display:none;"></div>
  <?php if ($errorMsg !== ''): ?>
    <div class="alert-err"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <?php if ($mostrarInicio || !$salaActual): ?>
    <section class="card">
      <h1>Crear o unirse a una sala multijugador</h1>
      <p class="muted">Crea una sala con código corto o entra con un código existente y juega en tiempo real con amigos o contra IA.</p>

      <div class="subpanel" style="margin-top:12px;">
        <h2 style="margin-bottom:8px;">Juegos disponibles</h2>
        <div class="juegos-pizarra">
          <div class="juego-chip-card c-triqui">
            <strong>Triqui</strong>
            <span class="muted">Modos: Decisión (3 fichas), Infinito (reloj 2m), Clásico y Vs IA.</span>
            <span class="sello-ritmo">⚡ Partidas rápidas</span>
          </div>
          <div class="juego-chip-card c-ahorcado">
            <strong>Ahorcado</strong>
            <span class="muted">Propón palabra y pista o deja que la IA elija.</span>
            <span class="sello-ritmo">🧠 Deducción en grupo</span>
          </div>
          <div class="juego-chip-card c-ppt">
            <strong>Piedra, Papel o Tijera</strong>
            <span class="muted">Duelo simultáneo 1v1 o contra IA.</span>
            <span class="sello-ritmo">⚡ Reflejos rápidos</span>
          </div>
          <div class="juego-chip-card c-dados">
            <strong>Dados Duelo</strong>
            <span class="muted">Dos dados por turno, suma más alta gana.</span>
            <span class="sello-ritmo">🎲 Suerte y tensión</span>
          </div>
          <div class="juego-chip-card c-sopa">
            <strong>Sopa de Letras (14×14)</strong>
            <span class="muted">Encuentra las 12 palabras ocultas en la cuadrícula 14×14.</span>
            <span class="sello-ritmo">🔍 Reto súper difícil</span>
          </div>
          <div class="juego-chip-card c-bloques">
            <strong>Cascada de Bloques</strong>
            <span class="muted">Gira, acomoda y limpia líneas completas.</span>
            <span class="sello-ritmo">🧩 Precisión y reflejos</span>
          </div>
          <div class="juego-chip-card c-ajedrez">
            <strong>Ajedrez</strong>
            <span class="muted">Tablero 8x8 con piezas, movimientos y captura.</span>
            <span class="sello-ritmo">♟️ Estrategia clásica</span>
          </div>
        </div>
      </div>

      <form method="post" class="subpanel" onsubmit="adjuntarUidYApodo(this)">
        <input type="hidden" name="accion" value="crear_sala" />
        <input type="hidden" name="uid" class="campo-uid" value="" />
        <input type="hidden" name="apodo" class="campo-apodo" value="" />
        <div class="row">
          <label class="muted" for="juegoInicialSelect">Juego:</label>
          <select id="juegoInicialSelect" name="juego_inicial" class="input" onchange="actualizarOpcionModoInicio()">
            <?php foreach (NOMBRES_JUEGO as $k => $n): ?>
              <option value="<?= htmlspecialchars($k, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($n, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
          <label class="muted" for="opcionModoSelect">Opción de modo:</label>
          <select id="opcionModoSelect" name="modo_inicial" class="input">
            <?php foreach (NOMBRES_MODO as $mk => $mn): ?>
              <option value="<?= htmlspecialchars($mk, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($mn, ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
          <button type="submit" class="btn btn-ok">Crear sala nueva</button>
        </div>
      </form>

      <form method="post" class="subpanel" onsubmit="adjuntarUidYApodo(this)">
        <input type="hidden" name="accion" value="entrar_codigo" />
        <input type="hidden" name="uid" class="campo-uid" value="" />
        <input type="hidden" name="apodo" class="campo-apodo" value="" />
        <div class="row">
          <input class="input" type="text" name="codigo_ingreso" maxlength="8" placeholder="Código de sala (ej. A7K3M)" style="text-transform:uppercase;width:210px;" required />
          <button type="submit" class="btn btn-primary">Entrar a sala</button>
        </div>
      </form>

      <?php if (!empty($promoExterna['directorio'])): ?>
        <div class="directorio-box">
          <div class="row" style="justify-content:space-between;">
            <strong>Directorio local y aliados</strong>
            <span class="muted">Comercios y proyectos destacados</span>
          </div>
          <div class="dir-grid">
            <?php foreach ($promoExterna['directorio'] as $negocio): ?>
              <?php
              if (!is_array($negocio)) continue;
              $nomNeg = trim((string) ($negocio['nombre'] ?? $negocio['titulo'] ?? ''));
              if ($nomNeg === '') continue;
              $catNeg = trim((string) ($negocio['categoria'] ?? $negocio['rubro'] ?? 'Comercio'));
              $dirNeg = trim((string) ($negocio['direccion'] ?? $negocio['ubicacion'] ?? ''));
              $telNeg = trim((string) ($negocio['telefono'] ?? $negocio['contacto'] ?? ''));
              $urlNeg = trim((string) ($negocio['enlace'] ?? $negocio['url'] ?? ''));
              $urlSegura = ($urlNeg !== '' && preg_match('#^https?://#i', $urlNeg)) ? $urlNeg : '';
              ?>
              <div class="dir-card">
                <div class="dir-nombre"><?= htmlspecialchars($nomNeg, ENT_QUOTES, 'UTF-8') ?></div>
                <span class="dir-cat"><?= htmlspecialchars($catNeg, ENT_QUOTES, 'UTF-8') ?></span>
                <?php if ($dirNeg !== ''): ?><div class="dir-dato">📍 <?= htmlspecialchars($dirNeg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php if ($telNeg !== ''): ?><div class="dir-dato">📞 <?= htmlspecialchars($telNeg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                <?php if ($urlSegura !== ''): ?>
                  <div style="margin-top:4px;"><a class="btn btn-sec" style="padding:6px 10px;font-size:0.78rem;" href="<?= htmlspecialchars($urlSegura, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Visitar</a></div>
                <?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endif; ?>

      <?php if (!empty($promoExterna['promociones'])): ?>
        <div class="promo-box">
          <?php foreach ($promoExterna['promociones'] as $promo): ?>
            <?php
            if (!is_array($promo)) continue;
            $insigniaP = trim((string) ($promo['insignia'] ?? $promo['etiqueta'] ?? 'Promoción'));
            $tituloP = trim((string) ($promo['titulo'] ?? $promo['nombre'] ?? ''));
            $subtituloP = trim((string) ($promo['subtitulo'] ?? ''));
            $textoP = trim((string) ($promo['texto'] ?? $promo['descripcion'] ?? ''));
            $urlP = trim((string) ($promo['url'] ?? $promo['enlace'] ?? ''));
            $ctaP = trim((string) ($promo['cta'] ?? $promo['boton'] ?? 'Ver promoción'));
            $imgP = trim((string) ($promo['imagen'] ?? $promo['img'] ?? ''));
            $imgsP = is_array($promo['imagenes'] ?? null) ? $promo['imagenes'] : [];
            $vidP = trim((string) ($promo['video'] ?? $promo['mp4'] ?? ''));
            if ($imgP !== '' && !in_array($imgP, $imgsP, true)) {
                array_unshift($imgsP, $imgP);
            }
            $imgsSeguras = [];
            foreach ($imgsP as $im) {
                $imStr = trim((string) $im);
                if ($imStr !== '' && (preg_match('#^(https?://|/)#i', $imStr) || preg_match('#^[A-Za-z0-9_./-]+$#', $imStr))) {
                    $imgsSeguras[] = $imStr;
                }
            }
            $vidSegura = ($vidP !== '' && (preg_match('#^(https?://|/)#i', $vidP) || preg_match('#^[A-Za-z0-9_./-]+$#', $vidP))) ? $vidP : '';
            $urlSeguraP = ($urlP !== '' && preg_match('#^https?://#i', $urlP)) ? $urlP : '';
            if ($tituloP === '' && $subtituloP === '' && $textoP === '' && empty($imgsSeguras) && $vidSegura === '') continue;
            ?>
            <div class="promo-item">
              <span class="ad-tag"><?= htmlspecialchars($insigniaP !== '' ? $insigniaP : 'Promoción', ENT_QUOTES, 'UTF-8') ?></span>
              <div class="promo-fila">
                <div style="flex:1 1 260px;">
                  <?php if ($tituloP !== ''): ?><div style="font-weight:800;font-size:1.03rem;margin-bottom:4px;"><?= htmlspecialchars($tituloP, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                  <?php if ($subtituloP !== ''): ?><div style="font-weight:700;font-size:0.88rem;color:#fde68a;margin-bottom:4px;"><?= htmlspecialchars($subtituloP, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                  <?php if ($textoP !== ''): ?><div class="muted"><?= htmlspecialchars($textoP, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                </div>
                <?php if (!empty($imgsSeguras) || $vidSegura !== ''): ?>
                  <div class="promo-media-grupo">
                    <?php foreach ($imgsSeguras as $imgOk): ?>
                      <img src="<?= htmlspecialchars($imgOk, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($tituloP !== '' ? $tituloP : $insigniaP, ENT_QUOTES, 'UTF-8') ?>" class="promo-img" loading="lazy" onclick="abrirLightbox(this.src, this.alt)" />
                    <?php endforeach; ?>
                    <?php if ($vidSegura !== ''): ?>
                      <video src="<?= htmlspecialchars($vidSegura, ENT_QUOTES, 'UTF-8') ?>" class="promo-vid" controls muted playsinline preload="metadata"></video>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <?php if ($urlSeguraP !== ''): ?>
                  <a class="btn btn-amber" href="<?= htmlspecialchars($urlSeguraP, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= htmlspecialchars($ctaP !== '' ? $ctaP : 'Ver promoción', ENT_QUOTES, 'UTF-8') ?></a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php else: ?>
    <div class="grid-main">
      <div>
        <section class="card">
          <div class="card-header">
            <div>
              <h1 id="tituloJuego">Sala <?= htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(NOMBRES_JUEGO[$juegoActivo] ?? 'Triqui', ENT_QUOTES, 'UTF-8') ?></h1>
              <div id="subtituloSala" class="muted">Comparte el código <strong><?= htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') ?></strong> para jugar juntos en tiempo real.</div>
            </div>
            <div class="row">
              <button type="button" class="btn btn-sec" onclick="copiarEnlaceSala()">Copiar enlace</button>
              <button type="button" class="btn btn-primary" onclick="sincronizarAhora(true)">Actualizar</button>
            </div>
          </div>

          <div class="subpanel">
            <div class="row" style="justify-content:space-between;">
              <div class="row">
                <label class="muted">Cambiar juego:</label>
                <select id="selectJuego" class="input" onchange="cambiarJuego(this.value)">
                  <?php foreach (NOMBRES_JUEGO as $jk => $jn): ?>
                    <option value="<?= htmlspecialchars($jk, ENT_QUOTES, 'UTF-8') ?>" <?= $jk === $juegoActivo ? 'selected' : '' ?>><?= htmlspecialchars($jn, ENT_QUOTES, 'UTF-8') ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div id="badgeRacha" class="muted"></div>
            </div>
          </div>

          <div id="panelTriqui" style="display:<?= $juegoActivo === 'triqui' ? 'block' : 'none' ?>;">
            <div class="subpanel">
              <div class="row" style="justify-content:space-between;">
                <div class="row">
                  <label class="muted">Opción de modo:</label>
                  <select id="selectModo" class="input" onchange="cambiarModo(this.value)">
                    <?php foreach (NOMBRES_MODO as $mk => $mn): ?>
                      <option value="<?= htmlspecialchars($mk, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($mn, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                  </select>
                  <select id="selectDificultad" class="input" style="display:none;" onchange="cambiarDificultad(this.value)">
                    <option value="normal">IA Normal</option>
                    <option value="dificil" selected>IA Difícil</option>
                  </select>
                </div>
                <div class="row">
                  <button type="button" class="btn btn-ok" onclick="reiniciarTriqui()">Siguiente ronda</button>
                  <button type="button" class="btn btn-sec" onclick="liberarTriqui()">Liberar puestos</button>
                </div>
              </div>
              <div id="textoReglaModo" class="muted" style="margin-top:8px;"></div>
            </div>

            <div class="roles-bar" id="barraRolesTriqui">
              <div id="rolCard1" class="rol-card">
                <div class="muted">Puesto 1</div>
                <strong id="rolNombre1">Jugador 1</strong>
              </div>
              <div id="rolCard2" class="rol-card">
                <div class="muted">Puesto 2</div>
                <strong id="rolNombre2">Jugador 2</strong>
              </div>
            </div>

            <div class="relojes-infinito" id="relojesInfinito" style="display:none;">
              <div id="relojBoxX" class="reloj-bando">
                <span>Reloj X</span>
                <span id="relojTiempoX" class="reloj-tiempo">02:00</span>
              </div>
              <div id="relojBoxO" class="reloj-bando">
                <span>Reloj O</span>
                <span id="relojTiempoO" class="reloj-tiempo">02:00</span>
              </div>
            </div>

            <div class="scoreboard">
              <div class="score-box j1">
                <div class="lbl" id="lblScore1">Jugador 1</div>
                <div class="val" id="valScore1">0</div>
              </div>
              <div class="score-box emp">
                <div class="lbl">Empates</div>
                <div class="val" id="valEmpates">0</div>
              </div>
              <div class="score-box j2">
                <div class="lbl" id="lblScore2">Jugador 2</div>
                <div class="val" id="valScore2">0</div>
              </div>
            </div>

            <div id="avisoTurno" class="aviso-turno">Cargando turno...</div>
            <div id="bannerEstado" class="banner-estado" style="display:none;"></div>

            <div class="triqui-grid" id="tableroTriqui">
              <?php for ($i = 0; $i < 9; $i++): ?>
                <button type="button" class="celda-t" data-celda="<?= $i ?>" onclick="jugarCelda(<?= $i ?>)" aria-label="Casilla <?= $i + 1 ?>"></button>
              <?php endfor; ?>
            </div>
          </div>

          <div id="panelAhorcado" style="display:<?= $juegoActivo === 'ahorcado' ? 'block' : 'none' ?>;">
            <div class="subpanel">
              <div class="row" style="justify-content:space-between;">
                <strong id="ahEstadoTexto">Ahorcado · Deducción en grupo</strong>
                <div class="row">
                  <button type="button" class="btn btn-amber" onclick="ahorcadoAleatoria()">Palabra aleatoria</button>
                  <button type="button" class="btn btn-violet" onclick="ahorcadoIaInicia()">Reto de la IA</button>
                </div>
              </div>
              <div class="row" style="margin-top:10px;">
                <input id="ahPalabraInput" class="input" type="text" maxlength="24" placeholder="Palabra secreta (3-24 letras)" style="flex:1 1 180px;" />
                <input id="ahPistaInput" class="input" type="text" maxlength="60" placeholder="Pista opcional" style="flex:1 1 160px;" />
                <button type="button" class="btn btn-ok" onclick="ahorcadoDefinir()">Iniciar palabra</button>
              </div>
            </div>

            <div class="ahorcado-stage">
              <svg viewBox="0 0 140 150" width="120" height="130" aria-hidden="true">
                <line x1="16" y1="138" x2="90" y2="138" stroke="#94a3b8" stroke-width="4" stroke-linecap="round" />
                <line x1="42" y1="138" x2="42" y2="16" stroke="#94a3b8" stroke-width="4" stroke-linecap="round" />
                <line x1="42" y1="16" x2="96" y2="16" stroke="#94a3b8" stroke-width="4" stroke-linecap="round" />
                <line x1="96" y1="16" x2="96" y2="36" stroke="#94a3b8" stroke-width="3" stroke-linecap="round" />
                <circle id="ahPart0" class="ahorcado-body-part" cx="96" cy="48" r="12" />
                <line id="ahPart1" class="ahorcado-body-part" x1="96" y1="60" x2="96" y2="94" />
                <line id="ahPart2" class="ahorcado-body-part" x1="96" y1="70" x2="76" y2="86" />
                <line id="ahPart3" class="ahorcado-body-part" x1="96" y1="70" x2="116" y2="86" />
                <line id="ahPart4" class="ahorcado-body-part" x1="96" y1="94" x2="78" y2="120" />
                <line id="ahPart5" class="ahorcado-body-part" x1="96" y1="94" x2="114" y2="120" />
              </svg>
              <div style="flex:1 1 220px;">
                <div id="ahMeta" class="muted">Sin partida activa.</div>
                <div id="ahPista" style="margin-top:4px;font-weight:700;color:#fde68a;"></div>
                <div class="amenaza-barra" aria-hidden="true">
                  <?php for ($s = 0; $s < 6; $s++): ?>
                    <span id="ahSeg<?= $s ?>" class="amenaza-seg"></span>
                  <?php endfor; ?>
                </div>
                <div id="ahSlots" class="palabra-slots"></div>
                <div id="ahResultado" class="banner-estado" style="display:none;margin-top:8px;"></div>
              </div>
            </div>
            <div id="ahTeclado" class="letras-grid"></div>
          </div>

          <div id="panelPpt" style="display:<?= $juegoActivo === 'ppt' ? 'block' : 'none' ?>;">
            <div class="subpanel">
              <div class="row" style="justify-content:space-between;">
                <div class="row">
                  <span class="muted">Modalidad:</span>
                  <button type="button" id="btnPptModo1v1" class="btn btn-primary" onclick="pptSetModo('clasico')">1 vs 1</button>
                  <button type="button" id="btnPptModoIa" class="btn btn-sec" onclick="pptSetModo('ia')">Vs IA</button>
                </div>
                <div class="row">
                  <button type="button" class="btn btn-ok" onclick="pptSiguienteRonda()">Siguiente ronda</button>
                  <button type="button" class="btn btn-sec" onclick="pptLimpiar()">Limpiar puestos</button>
                </div>
              </div>
            </div>

            <div class="scoreboard">
              <div class="score-box j1">
                <div class="lbl" id="pptLbl1">Jugador 1</div>
                <div class="val" id="pptVal1">0</div>
              </div>
              <div class="score-box emp">
                <div class="lbl">Empates</div>
                <div class="val" id="pptValEmp">0</div>
              </div>
              <div class="score-box j2">
                <div class="lbl" id="pptLbl2">Jugador 2</div>
                <div class="val" id="pptVal2">0</div>
              </div>
            </div>

            <div id="pptEstado" class="aviso-turno">Elige piedra, papel o tijera.</div>
            <div class="ppt-btns">
              <button type="button" class="btn-ppt" id="btnPptPiedra" onclick="pptElegir('piedra')">🪨 Piedra</button>
              <button type="button" class="btn-ppt" id="btnPptPapel" onclick="pptElegir('papel')">📄 Papel</button>
              <button type="button" class="btn-ppt" id="btnPptTijera" onclick="pptElegir('tijera')">✂️ Tijera</button>
            </div>
            <div id="pptResultado" class="banner-estado" style="display:none;"></div>
          </div>

          <div id="panelDados" style="display:<?= $juegoActivo === 'dados' ? 'block' : 'none' ?>;">
            <div class="subpanel">
              <div class="row" style="justify-content:space-between;">
                <div class="row">
                  <span class="muted">Modalidad:</span>
                  <button type="button" id="btnDadosModo1v1" class="btn btn-primary" onclick="dadosSetModo('clasico')">1 vs 1</button>
                  <button type="button" id="btnDadosModoIa" class="btn btn-sec" onclick="dadosSetModo('ia')">Vs IA</button>
                </div>
                <div class="row">
                  <button type="button" class="btn btn-ok" onclick="dadosSiguienteRonda()">Siguiente ronda</button>
                  <button type="button" class="btn btn-sec" onclick="dadosLimpiar()">Limpiar puestos</button>
                </div>
              </div>
            </div>

            <div class="scoreboard">
              <div class="score-box j1">
                <div class="lbl" id="dadosLbl1">Jugador 1</div>
                <div class="val" id="dadosVal1">0</div>
              </div>
              <div class="score-box emp">
                <div class="lbl">Empates</div>
                <div class="val" id="dadosValEmp">0</div>
              </div>
              <div class="score-box j2">
                <div class="lbl" id="dadosLbl2">Jugador 2</div>
                <div class="val" id="dadosVal2">0</div>
              </div>
            </div>

            <div id="dadosTurnoTxt" class="aviso-turno">Tira los dos dados para sumar puntos.</div>

            <div class="dados-arena">
              <div id="dadosPanel1" class="dado-panel panel-j1">
                <strong id="dadosNom1">Jugador 1</strong>
                <div class="dados-par">
                  <div id="dado1A" class="dado-cubo dado-j1"></div>
                  <div id="dado1B" class="dado-cubo dado-j1"></div>
                </div>
                <div id="dadosSuma1" class="muted">Suma: —</div>
              </div>
              <div id="dadosPanel2" class="dado-panel panel-j2">
                <strong id="dadosNom2">Jugador 2</strong>
                <div class="dados-par">
                  <div id="dado2A" class="dado-cubo dado-j2"></div>
                  <div id="dado2B" class="dado-cubo dado-j2"></div>
                </div>
                <div id="dadosSuma2" class="muted">Suma: —</div>
              </div>
            </div>

            <div class="row" style="justify-content:center;margin-top:8px;">
              <button type="button" id="btnTirarDados" class="btn btn-ok" onclick="dadosTirar()">🎲 Tirar dados</button>
            </div>
            <div id="dadosResultado" class="banner-estado" style="display:none;margin-top:10px;"></div>
          </div>

          <div id="panelSopa" style="display:<?= $juegoActivo === 'sopa' ? 'block' : 'none' ?>;">
            <div class="subpanel">
              <div class="row" style="justify-content:space-between;">
                <div class="row">
                  <button type="button" id="btnSopaSolo" class="btn btn-pink" onclick="sopaSetModo('solo')">Modo Libre</button>
                  <button type="button" id="btnSopaMulti" class="btn btn-sec" onclick="sopaSetModo('multi')">Por turnos</button>
                  <button type="button" class="btn btn-sec" onclick="sopaUnirseTurno()">Anotarme</button>
                  <button type="button" class="btn btn-sec" onclick="sopaPasarTurno()">Pasar turno</button>
                </div>
                <button type="button" class="btn btn-ok" onclick="sopaNuevaRonda()">Nueva ronda</button>
              </div>
              <div id="sopaTurnoInfo" class="muted" style="margin-top:8px;">Tablero 14×14 · Marca las letras de cada palabra y se tachará al instante.</div>
            </div>

            <div class="sopa-layout">
              <div id="sopaGrid" class="sopa-grid"></div>
              <div class="subpanel" style="margin-bottom:0;">
                <strong>12 Palabras objetivo</strong>
                <div id="sopaPalabras" class="sopa-palabras-lista"></div>
                <div class="row" style="margin-top:10px;">
                  <button type="button" class="btn btn-sec" onclick="sopaLimpiarSeleccion()">Limpiar selección</button>
                </div>
              </div>
            </div>
          </div>

          <div id="panelBloques" style="display:<?= $juegoActivo === 'bloques' ? 'block' : 'none' ?>;">
            <div class="subpanel">
              <div class="row" style="justify-content:space-between;">
                <div>
                  <strong>Cascada de Bloques · Ritmo continuo</strong>
                  <div id="bloquesStats" class="muted">Puntos: 0 · Líneas: 0</div>
                </div>
                <div class="row">
                  <button type="button" class="btn btn-ok" onclick="bloquesReiniciar()">Reiniciar tablero</button>
                  <button type="button" class="btn btn-sec" onclick="bloquesPausar()">Pausar / Reanudar</button>
                </div>
              </div>
            </div>

            <div class="bloques-wrap">
              <div id="bloquesTablero" class="bloques-tablero"></div>
              <div class="bloques-controles">
                <div class="pad-grid">
                  <span></span>
                  <button type="button" class="btn btn-sec" onclick="bloquesRotar()">↻</button>
                  <span></span>
                  <button type="button" class="btn btn-sec" onclick="bloquesMover(-1, 0)">←</button>
                  <button type="button" class="btn btn-amber" onclick="bloquesBajarRapido()">↓</button>
                  <button type="button" class="btn btn-sec" onclick="bloquesMover(1, 0)">→</button>
                </div>
                <div class="muted">Teclado: ← → mover, ↑/W rotar, ↓ bajar, Espacio caída rápida.</div>
              </div>
            </div>
          </div>

          <div id="panelAjedrez" style="display:<?= $juegoActivo === 'ajedrez' ? 'block' : 'none' ?>;">
            <div class="subpanel">
              <div class="row" style="justify-content:space-between;">
                <div class="row">
                  <span class="muted">Modalidad:</span>
                  <button type="button" id="btnAjModo1v1" class="btn btn-teal" onclick="ajedrezSetModo('1v1')">1 vs 1</button>
                  <button type="button" id="btnAjModoIa" class="btn btn-sec" onclick="ajedrezSetModo('ia')">Vs IA</button>
                </div>
                <button type="button" class="btn btn-sec" onclick="ajedrezReiniciar()">Reiniciar partida</button>
              </div>
              <div style="margin-top:8px;">
                <strong id="ajedrezTurnoTxt">Turno de Blancas</strong>
                <div id="ajedrezEstadoTxt" class="muted">Selecciona una pieza y luego una casilla destino.</div>
              </div>
            </div>

            <div class="ajedrez-wrap">
              <div id="ajedrezTablero" class="ajedrez-tablero"></div>
              <div class="subpanel" style="flex:1 1 200px;margin-bottom:0;">
                <strong>Resumen de sala</strong>
                <div id="ajedrezJugadores" class="muted" style="margin-top:6px;">Blancas: Jugador 1 · Negras: Jugador 2</div>
                <div id="ajedrezResumen" class="muted" style="margin-top:6px;">Movimientos registrados: 0</div>
              </div>
            </div>
          </div>
        </section>

        <section class="card">
          <h2>Reto o apuesta de la sala</h2>
          <p class="muted">Acuerden una prenda, revancha o reto amistoso para esta sala.</p>
          <div id="apuestaPlaca" class="apuesta-placa" style="margin-bottom:10px;">Sin reto fijado por ahora.</div>
          <div class="row">
            <input id="inputApuesta" class="input" type="text" maxlength="120" placeholder="Ej. El perdedor invita un tinto o juega otra ronda" style="flex:1 1 220px;" onkeydown="if(event.key==='Enter'){event.preventDefault();guardarApuesta();}" />
            <button type="button" class="btn btn-amber" onclick="guardarApuesta()">Guardar reto</button>
            <button type="button" class="btn btn-sec" onclick="limpiarApuesta()">Limpiar</button>
          </div>
        </section>
      </div>

      <div>
        <section class="card">
          <h2>Ranking semanal (Top 10)</h2>
          <p class="muted">Puntos acumulados esta semana (se reinicia cada lunes).</p>
          <ul id="listaRanking" class="rank-list"></ul>
        </section>

        <section class="card">
          <h2>Actividad de la sala</h2>
          <p class="muted">Últimos movimientos y eventos sincronizados.</p>
          <ul id="listaHistorial" class="hist-list"></ul>
        </section>
      </div>
    </div>
  <?php endif; ?>
</div>

<div id="lightboxModal" class="lightbox-overlay" role="dialog" aria-modal="true" aria-label="Vista ampliada de imagen" onclick="if(event.target===this)cerrarLightbox()">
  <div class="lightbox-caja">
    <button type="button" class="lightbox-cerrar" onclick="cerrarLightbox()" aria-label="Cerrar imagen">✕</button>
    <img id="lightboxImg" src="" alt="" class="lightbox-img" />
    <div id="lightboxCaption" class="muted"></div>
  </div>
</div>

<div id="toast" class="toast"></div>

<script>
const CODIGO_SALA = <?= json_encode($codigoSala, JSON_UNESCAPED_UNICODE) ?>;
const SERVER_UID = <?= json_encode($serverUid, JSON_UNESCAPED_UNICODE) ?>;
let ESTADO_SALA = <?= json_encode($estadoInicial, JSON_UNESCAPED_UNICODE) ?>;
let RANKING_DATOS = <?= json_encode($top10Semanal, JSON_UNESCAPED_UNICODE) ?>;

const NOMBRES_JUEGO_JS = <?= json_encode(NOMBRES_JUEGO, JSON_UNESCAPED_UNICODE) ?>;
const NOMBRES_MODO_JS = <?= json_encode(NOMBRES_MODO, JSON_UNESCAPED_UNICODE) ?>;
const REGLAS_MODO_JS = <?= json_encode(REGLAS_MODO, JSON_UNESCAPED_UNICODE) ?>;

function actualizarOpcionModoInicio() {
  const jSel = document.getElementById('juegoInicialSelect');
  const mSel = document.getElementById('opcionModoSelect');
  if (!jSel || !mSel) return;
  const j = jSel.value;
  let opciones = [];
  if (j === 'triqui') {
    opciones = [
      ['decision', 'Modo Decisión (3 fichas)'],
      ['infinito', 'Modo Infinito (reloj 2m)'],
      ['clasico', 'Modo Clásico 1v1'],
      ['ia', 'Modo vs IA'],
    ];
  } else if (j === 'ppt' || j === 'dados' || j === 'ajedrez') {
    opciones = [
      ['clasico', 'Duelo 1 vs 1'],
      ['ia', 'Duelo vs IA'],
    ];
  } else if (j === 'sopa') {
    opciones = [
      ['clasico', 'Modo Libre (14×14)'],
      ['ia', 'Por Turnos en Sala'],
    ];
  } else if (j === 'ahorcado') {
    opciones = [
      ['clasico', 'Palabra Propia o Aleatoria'],
      ['ia', 'Reto con Pista'],
    ];
  } else {
    opciones = [
      ['clasico', 'Ritmo Continuo'],
      ['ia', 'Entrenamiento Rápido'],
    ];
  }
  mSel.innerHTML = opciones.map(([val, lbl]) => '<option value="' + val + '">' + lbl + '</option>').join('');
}

function obtenerUid() {
  try {
    let u = window.localStorage.getItem('jg_uid_v1') || '';
    if (!/^[a-f0-9]{16,24}$/.test(u)) {
      u = /^[a-f0-9]{16,24}$/.test(SERVER_UID) ? SERVER_UID : (Math.random().toString(16).slice(2, 14) + Math.random().toString(16).slice(2, 14)).slice(0, 24);
      window.localStorage.setItem('jg_uid_v1', u);
    }
    return u;
  } catch (e) {
    return SERVER_UID || '1234567890abcdef12345678';
  }
}

function obtenerApodoGuardado() {
  try {
    return (window.localStorage.getItem('jg_apodo_v1') || '').trim().slice(0, 20);
  } catch (e) {
    return '';
  }
}

function guardarApodoLocal(ap) {
  try {
    window.localStorage.setItem('jg_apodo_v1', (ap || '').trim().slice(0, 20));
  } catch (e) {}
}

function adjuntarUidYApodo(form) {
  if (!form) return;
  const uidInput = form.querySelector('.campo-uid');
  const apInput = form.querySelector('.campo-apodo');
  const boxAp = document.getElementById('inputApodo');
  const ap = (boxAp ? boxAp.value : obtenerApodoGuardado()).trim().slice(0, 20);
  if (ap) guardarApodoLocal(ap);
  if (uidInput) uidInput.value = obtenerUid();
  if (apInput) apInput.value = ap;
}

function mostrarToast(msg) {
  const t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg;
  t.classList.add('show');
  clearTimeout(mostrarToast._tm);
  mostrarToast._tm = setTimeout(() => t.classList.remove('show'), 2300);
}

function mostrarAvisoError(msg) {
  const el = document.getElementById('avisoDinamico');
  if (!el) return;
  if (!msg) {
    el.style.display = 'none';
    el.textContent = '';
    return;
  }
  el.textContent = msg;
  el.style.display = 'block';
  clearTimeout(mostrarAvisoError._tm);
  mostrarAvisoError._tm = setTimeout(() => {
    el.style.display = 'none';
  }, 4200);
}

function abrirLightbox(src, alt) {
  const modal = document.getElementById('lightboxModal');
  const img = document.getElementById('lightboxImg');
  const cap = document.getElementById('lightboxCaption');
  if (!modal || !img || !src) return;
  img.src = src;
  img.alt = alt || 'Imagen ampliada';
  if (cap) cap.textContent = alt || '';
  modal.classList.add('abierto');
}

function cerrarLightbox() {
  const modal = document.getElementById('lightboxModal');
  if (modal) modal.classList.remove('abierto');
}

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') cerrarLightbox();
});

function aplicarPreferenciasVisuales() {
  const sel = document.getElementById('selectMovBichos');
  let val = 'normal';
  try {
    if (sel && sel.value) {
      val = sel.value;
      window.localStorage.setItem('jg_ambiente_v1', val);
    } else {
      val = window.localStorage.getItem('jg_ambiente_v1') || 'normal';
      if (sel) sel.value = val;
    }
  } catch (e) {}
  document.body.classList.remove('ambiente-suave', 'ambiente-off');
  if (val === 'suave') document.body.classList.add('ambiente-suave');
  if (val === 'apagado') document.body.classList.add('ambiente-off');
}

function alternarContraste() {
  const activo = !document.body.classList.contains('alto-contraste');
  document.body.classList.toggle('alto-contraste', activo);
  try {
    window.localStorage.setItem('jg_contraste_v1', activo ? '1' : '0');
  } catch (e) {}
  mostrarToast(activo ? 'Alto contraste activado' : 'Contraste estándar');
}

function aplicarTemaJuego(juego) {
  const temas = ['tema-triqui', 'tema-ahorcado', 'tema-ppt', 'tema-dados', 'tema-sopa', 'tema-bloques', 'tema-ajedrez'];
  document.body.classList.remove(...temas);
  if (juego) {
    document.body.classList.add('tema-' + juego);
  }
}

function copiarCodigo() {
  if (!CODIGO_SALA) return;
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(CODIGO_SALA).catch(() => {});
  }
  mostrarToast('Código copiado: ' + CODIGO_SALA);
}

function copiarEnlaceSala() {
  if (!CODIGO_SALA) return;
  const url = window.location.origin + window.location.pathname + '?sala=' + encodeURIComponent(CODIGO_SALA);
  if (navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(url).catch(() => {});
  }
  mostrarToast('Enlace de sala copiado');
}

async function enviarAccion(accion, extra = {}) {
  if (!CODIGO_SALA) return null;
  const boxAp = document.getElementById('inputApodo');
  const apodo = (boxAp ? boxAp.value : obtenerApodoGuardado()).trim().slice(0, 20);
  if (apodo) guardarApodoLocal(apodo);

  const fd = new FormData();
  fd.append('sala', CODIGO_SALA);
  fd.append('uid', obtenerUid());
  fd.append('apodo', apodo);
  fd.append('accion', accion);
  for (const [k, v] of Object.entries(extra)) {
    fd.append(k, String(v));
  }

  try {
    const resp = await fetch('?ajax=1', {
      method: 'POST',
      body: fd,
      cache: 'no-store',
    });
    const data = await resp.json();
    const sync = document.getElementById('estadoSync');
    if (sync) {
      sync.textContent = 'IA Guardiana · En línea';
      sync.classList.remove('reconectando');
    }
    if (!data.ok) {
      mostrarAvisoError(data.error || 'No se pudo completar la acción.');
      return null;
    }
    mostrarAvisoError('');
    if (data.estado) {
      ESTADO_SALA = data.estado;
    }
    if (Array.isArray(data.ranking)) {
      RANKING_DATOS = data.ranking;
    }
    renderizarTodo();
    return data;
  } catch (e) {
    const sync = document.getElementById('estadoSync');
    if (sync) {
      sync.textContent = 'IA Guardiana · Reconectando';
      sync.classList.add('reconectando');
    }
    return null;
  }
}

async function sincronizarAhora(mostrarAviso = false) {
  if (!CODIGO_SALA) return;
  try {
    const url = '?ajax=1&sala=' + encodeURIComponent(CODIGO_SALA) + '&uid=' + encodeURIComponent(obtenerUid()) + '&_t=' + Date.now();
    const resp = await fetch(url, { cache: 'no-store' });
    const data = await resp.json();
    const sync = document.getElementById('estadoSync');
    if (sync) {
      sync.textContent = 'IA Guardiana · En línea';
      sync.classList.remove('reconectando');
    }
    if (data && data.ok) {
      if (data.estado) ESTADO_SALA = data.estado;
      if (Array.isArray(data.ranking)) RANKING_DATOS = data.ranking;
      renderizarTodo();
      if (mostrarAviso) mostrarToast('Sala sincronizada');
    }
  } catch (e) {
    const sync = document.getElementById('estadoSync');
    if (sync) {
      sync.textContent = 'IA Guardiana · Reconectando';
      sync.classList.add('reconectando');
    }
  }
}

function aplicarApodo() {
  const box = document.getElementById('inputApodo');
  const ap = (box ? box.value : '').trim().slice(0, 20);
  guardarApodoLocal(ap);
  if (CODIGO_SALA) {
    enviarAccion('sincronizar_apodo');
  }
  mostrarToast(ap ? ('Apodo aplicado: ' + ap) : 'Apodo limpiado');
}

function cambiarJuego(juego) {
  enviarAccion('cambiar_juego', { juego });
}

function cambiarModo(modo) {
  enviarAccion('cambiar_modo', { modo });
}

function cambiarDificultad(dificultad) {
  enviarAccion('cambiar_dificultad', { dificultad });
}

function jugarCelda(celda) {
  enviarAccion('jugar_triqui', { celda }).then((res) => {
    if (res && res.ok && ESTADO_SALA && ESTADO_SALA.modo === 'ia' && ESTADO_SALA.turno === 'J2' && !ESTADO_SALA.ganador && !ESTADO_SALA.empate) {
      setTimeout(() => enviarAccion('ia_mover_triqui'), 320);
    }
  });
}

function reiniciarTriqui() {
  enviarAccion('reiniciar_triqui');
}

function liberarTriqui() {
  enviarAccion('liberar_triqui');
}

function ahorcadoDefinir() {
  const pal = document.getElementById('ahPalabraInput')?.value || '';
  const pis = document.getElementById('ahPistaInput')?.value || '';
  enviarAccion('ahorcado_definir', { palabra: pal, pista: pis }).then((res) => {
    if (res && res.ok) {
      const i1 = document.getElementById('ahPalabraInput');
      const i2 = document.getElementById('ahPistaInput');
      if (i1) i1.value = '';
      if (i2) i2.value = '';
    }
  });
}

function ahorcadoAleatoria() {
  enviarAccion('ahorcado_aleatoria');
}

function ahorcadoIaInicia() {
  enviarAccion('ahorcado_ia_inicia');
}

function ahorcadoLetra(letra) {
  enviarAccion('ahorcado_letra', { letra });
}

function pptSetModo(submodo) {
  enviarAccion('ppt_set_modo', { submodo });
}

function pptElegir(jugada) {
  enviarAccion('ppt_elegir', { jugada });
}

function pptSiguienteRonda() {
  enviarAccion('ppt_siguiente_ronda');
}

function pptLimpiar() {
  enviarAccion('ppt_limpiar');
}

function dadosSetModo(submodo) {
  enviarAccion('dados_set_modo', { submodo });
}

function dadosTirar() {
  enviarAccion('dados_tirar');
}

function dadosSiguienteRonda() {
  enviarAccion('dados_siguiente_ronda');
}

function dadosLimpiar() {
  enviarAccion('dados_limpiar');
}

function guardarApuesta() {
  const inp = document.getElementById('inputApuesta');
  const ap = (inp ? inp.value : '').trim();
  enviarAccion('guardar_apuesta', { apuesta: ap });
}

function limpiarApuesta() {
  const inp = document.getElementById('inputApuesta');
  if (inp) inp.value = '';
  enviarAccion('guardar_apuesta', { apuesta: '' });
}

function formatearSegundosReloj(seg) {
  const s = Math.max(0, parseInt(seg || 0, 10));
  const m = Math.floor(s / 60);
  const r = s % 60;
  return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
}

function renderizarDadoCara(el, valor) {
  if (!el) return;
  const v = Math.max(1, Math.min(6, parseInt(valor || 1, 10)));
  const mapas = {
    1: [0,0,0, 0,1,0, 0,0,0],
    2: [1,0,0, 0,0,0, 0,0,1],
    3: [1,0,0, 0,1,0, 0,0,1],
    4: [1,0,1, 0,0,0, 1,0,1],
    5: [1,0,1, 0,1,0, 1,0,1],
    6: [1,0,1, 1,0,1, 1,0,1],
  };
  const arr = mapas[v] || mapas[1];
  el.innerHTML = arr.map((on) => '<span class="pip' + (on ? '' : ' off') + '"></span>').join('');
}

const SOPA_FILAS = [
  'INGENIERIAXQLM',
  'ZAMORTIGUADORN',
  'ALGORITMORLCKP',
  'KBRUJULATUPAVW',
  'ESINIBRUTSQNZY',
  'VPARALELOMRDHA',
  'OCASCADALRGEBT',
  'RCRONOMETRONUI',
  'TASILACAPVCSLO',
  'OECLIPSEHMWZNR',
  'NPERPENDICULXK',
  'XDINAMICAQRYJM',
  'WTERMODINAMICA',
  'QESTRUCTURALZS',
];
const SOPA_PALABRAS = [
  'INGENIERIA',
  'AMORTIGUADOR',
  'ALGORITMO',
  'BRUJULA',
  'TURBINA',
  'PARALELO',
  'CASCADA',
  'CRONOMETRO',
  'ECLIPSE',
  'DINAMICA',
  'TERMODINAMICA',
  'ESTRUCTURAL',
];
let SOPA_SELECCION = [];
let SOPA_ARRASTRANDO = false;

function sopaEsConsecutiva(lista) {
  if (lista.length <= 1) return true;
  const dr = lista[1].r - lista[0].r;
  const dc = lista[1].c - lista[0].c;
  if (Math.abs(dr) > 1 || Math.abs(dc) > 1 || (dr === 0 && dc === 0)) return false;
  for (let i = 2; i < lista.length; i++) {
    if (lista[i].r - lista[i - 1].r !== dr || lista[i].c - lista[i - 1].c !== dc) {
      return false;
    }
  }
  return true;
}

function sopaEvaluarSeleccionInstantanea() {
  const encontradas = Array.isArray(ESTADO_SALA?.sopa?.encontradas) ? ESTADO_SALA.sopa.encontradas : [];
  const palabraFormada = SOPA_SELECCION.map((x) => x.letra).join('');
  const match = SOPA_PALABRAS.find((p) => p === palabraFormada && !encontradas.includes(p));
  if (!match) return false;

  SOPA_SELECCION = [];
  SOPA_ARRASTRANDO = false;
  if (ESTADO_SALA && ESTADO_SALA.sopa) {
    ESTADO_SALA.sopa.encontradas = [...encontradas, match];
  }
  renderizarSopa();
  enviarAccion('sopa_marcar_palabra', { palabra: match });
  return true;
}

function sopaProcesarCasilla(r, c, desdeArrastre = false) {
  const sopa = ESTADO_SALA?.sopa || {};
  const esMulti = sopa.modo === 'multi';
  const esMiTurno = sopa.es_mi_turno !== false;
  if (esMulti && !esMiTurno) return;

  const letra = SOPA_FILAS[r][c];
  const idxExist = SOPA_SELECCION.findIndex((item) => item.r === r && item.c === c);
  if (idxExist >= 0) {
    if (!desdeArrastre) {
      SOPA_SELECCION.splice(idxExist, 1);
    }
  } else {
    const candidata = [...SOPA_SELECCION, { r, c, letra }];
    if (!sopaEsConsecutiva(candidata)) {
      SOPA_SELECCION = [{ r, c, letra }];
    } else {
      SOPA_SELECCION = candidata;
    }
  }

  if (!sopaEvaluarSeleccionInstantanea()) {
    renderizarSopa();
  }
}

function renderizarSopa() {
  const gridEl = document.getElementById('sopaGrid');
  const palEl = document.getElementById('sopaPalabras');
  const turnoEl = document.getElementById('sopaTurnoInfo');
  const sopa = ESTADO_SALA?.sopa || {};
  const encontradas = Array.isArray(sopa.encontradas) ? sopa.encontradas : [];
  const esMulti = sopa.modo === 'multi';
  const esMiTurno = sopa.es_mi_turno !== false;

  document.getElementById('btnSopaSolo')?.classList.toggle('btn-pink', !esMulti);
  document.getElementById('btnSopaSolo')?.classList.toggle('btn-sec', esMulti);
  document.getElementById('btnSopaMulti')?.classList.toggle('btn-pink', esMulti);
  document.getElementById('btnSopaMulti')?.classList.toggle('btn-sec', !esMulti);

  if (turnoEl) {
    if (esMulti && sopa.turno_apodo) {
      turnoEl.textContent = 'Tablero 14×14 · Por turnos · Turno de: ' + sopa.turno_apodo + ' · Encontradas: ' + encontradas.length + '/' + SOPA_PALABRAS.length;
    } else {
      turnoEl.textContent = 'Tablero 14×14 · Modo libre · Encontradas: ' + encontradas.length + '/' + SOPA_PALABRAS.length;
    }
  }

  if (gridEl) {
    gridEl.innerHTML = '';
    gridEl.onpointerup = () => { SOPA_ARRASTRANDO = false; };
    gridEl.onpointerleave = () => { SOPA_ARRASTRANDO = false; };
    for (let r = 0; r < SOPA_FILAS.length; r++) {
      for (let c = 0; c < SOPA_FILAS[r].length; c++) {
        const letra = SOPA_FILAS[r][c];
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sopa-celda';
        btn.textContent = letra;
        const estaSel = SOPA_SELECCION.some((item) => item.r === r && item.c === c);
        if (estaSel) btn.classList.add('seleccionada');
        if (esMulti && !esMiTurno) btn.disabled = true;
        btn.onpointerdown = (ev) => {
          ev.preventDefault();
          SOPA_ARRASTRANDO = true;
          sopaProcesarCasilla(r, c, false);
        };
        btn.onpointerenter = () => {
          if (SOPA_ARRASTRANDO) {
            sopaProcesarCasilla(r, c, true);
          }
        };
        gridEl.appendChild(btn);
      }
    }
  }

  if (palEl) {
    palEl.innerHTML = SOPA_PALABRAS.map((p) => {
      const ok = encontradas.includes(p);
      return '<span class="sopa-tag' + (ok ? ' tachada' : '') + '">' + p + '</span>';
    }).join('');
  }
}

function sopaSetModo(submodo) { enviarAccion('sopa_set_modo', { submodo }); }
function sopaUnirseTurno() { enviarAccion('sopa_unirse_turno'); }
function sopaPasarTurno() { enviarAccion('sopa_pasar_turno'); }
function sopaNuevaRonda() { SOPA_SELECCION = []; enviarAccion('sopa_nueva_ronda'); }
function sopaLimpiarSeleccion() { SOPA_SELECCION = []; SOPA_ARRASTRANDO = false; renderizarSopa(); }

const BQ_COLS = 10;
const BQ_ROWS = 16;
const BQ_PIEZAS = [
  [[1,1,1,1]],
  [[1,1],[1,1]],
  [[0,1,0],[1,1,1]],
  [[1,0,0],[1,1,1]],
  [[0,0,1],[1,1,1]],
  [[0,1,1],[1,1,0]],
  [[1,1,0],[0,1,1]],
];
let bqTablero = Array.from({ length: BQ_ROWS }, () => Array(BQ_COLS).fill(0));
let bqActual = null;
let bqPuntos = 0;
let bqPausado = false;
let bqTimer = null;

function bqNuevaPieza() {
  const id = Math.floor(Math.random() * BQ_PIEZAS.length);
  const mat = BQ_PIEZAS[id].map((fila) => fila.slice());
  bqActual = {
    mat,
    color: (id % 5) + 1,
    x: Math.floor((BQ_COLS - mat[0].length) / 2),
    y: 0,
  };
  if (bqColision(bqActual.mat, bqActual.x, bqActual.y)) {
    bqTablero = Array.from({ length: BQ_ROWS }, () => Array(BQ_COLS).fill(0));
    bqPuntos = 0;
  }
}

function bqColision(mat, px, py) {
  for (let r = 0; r < mat.length; r++) {
    for (let c = 0; c < mat[r].length; c++) {
      if (!mat[r][c]) continue;
      const nx = px + c;
      const ny = py + r;
      if (nx < 0 || nx >= BQ_COLS || ny >= BQ_ROWS) return true;
      if (ny >= 0 && bqTablero[ny][nx]) return true;
    }
  }
  return false;
}

function bqFijar() {
  if (!bqActual) return;
  for (let r = 0; r < bqActual.mat.length; r++) {
    for (let c = 0; c < bqActual.mat[r].length; c++) {
      if (bqActual.mat[r][c] && bqActual.y + r >= 0) {
        bqTablero[bqActual.y + r][bqActual.x + c] = bqActual.color;
      }
    }
  }
  let limpias = 0;
  for (let r = BQ_ROWS - 1; r >= 0; r--) {
    if (bqTablero[r].every((v) => v > 0)) {
      bqTablero.splice(r, 1);
      bqTablero.unshift(Array(BQ_COLS).fill(0));
      limpias++;
      r++;
    }
  }
  if (limpias > 0) {
    bqPuntos += limpias * 100;
    enviarAccion('bloques_linea', { lineas: limpias });
  }
  bqNuevaPieza();
}

function bloquesMover(dx, dy) {
  if (!bqActual || bqPausado) return;
  if (!bqColision(bqActual.mat, bqActual.x + dx, bqActual.y + dy)) {
    bqActual.x += dx;
    bqActual.y += dy;
  } else if (dy > 0) {
    bqFijar();
  }
  renderizarBloques();
}

function bloquesRotar() {
  if (!bqActual || bqPausado) return;
  const rows = bqActual.mat.length;
  const cols = bqActual.mat[0].length;
  const rot = Array.from({ length: cols }, (_, c) =>
    Array.from({ length: rows }, (_, r) => bqActual.mat[rows - 1 - r][c])
  );
  if (!bqColision(rot, bqActual.x, bqActual.y)) {
    bqActual.mat = rot;
    renderizarBloques();
  }
}

function bloquesBajarRapido() {
  if (!bqActual || bqPausado) return;
  while (!bqColision(bqActual.mat, bqActual.x, bqActual.y + 1)) {
    bqActual.y++;
  }
  bqFijar();
  renderizarBloques();
}

function bloquesReiniciar() {
  bqTablero = Array.from({ length: BQ_ROWS }, () => Array(BQ_COLS).fill(0));
  bqPuntos = 0;
  bqPausado = false;
  bqNuevaPieza();
  renderizarBloques();
}

function bloquesPausar() {
  bqPausado = !bqPausado;
  mostrarToast(bqPausado ? 'Cascada en pausa' : 'Cascada reanudada');
}

function renderizarBloques() {
  const el = document.getElementById('bloquesTablero');
  const st = document.getElementById('bloquesStats');
  if (!bqActual) bqNuevaPieza();
  const lineasTot = ESTADO_SALA?.bloques?.lineas || 0;
  if (st) st.textContent = 'Puntos: ' + bqPuntos + ' · Líneas en sala: ' + lineasTot;
  if (!el) return;

  const vista = bqTablero.map((f) => f.slice());
  if (bqActual) {
    for (let r = 0; r < bqActual.mat.length; r++) {
      for (let c = 0; c < bqActual.mat[r].length; c++) {
        const v = bqActual.mat[r][c];
        const ny = bqActual.y + r;
        const nx = bqActual.x + c;
        if (v && ny >= 0 && ny < BQ_ROWS && nx >= 0 && nx < BQ_COLS) {
          vista[ny][nx] = bqActual.color;
        }
      }
    }
  }

  let html = '';
  for (let r = 0; r < BQ_ROWS; r++) {
    for (let c = 0; c < BQ_COLS; c++) {
      const val = vista[r][c];
      html += '<div class="bloque-celda' + (val ? ' c' + val : '') + '"></div>';
    }
  }
  el.innerHTML = html;
}

function asegurarLoopBloques() {
  if (bqTimer) clearInterval(bqTimer);
  bqTimer = setInterval(() => {
    if (ESTADO_SALA && ESTADO_SALA.juego === 'bloques' && !bqPausado) {
      bloquesMover(0, 1);
    }
  }, 650);
}

const AJ_INICIAL = [
  ['r','n','b','q','k','b','n','r'],
  ['p','p','p','p','p','p','p','p'],
  ['','','','','','','',''],
  ['','','','','','','',''],
  ['','','','','','','',''],
  ['','','','','','','',''],
  ['P','P','P','P','P','P','P','P'],
  ['R','N','B','Q','K','B','N','R'],
];
const AJ_GLYPHS = {
  K: '♔', Q: '♕', R: '♖', B: '♗', N: '♘', P: '♙',
  k: '♚', q: '♛', r: '♜', b: '♝', n: '♞', p: '♟',
};
const AJ_VALOR = { p: 1, n: 3, b: 3, r: 5, q: 9, k: 100 };
let ajBoard = AJ_INICIAL.map((f) => f.slice());
let ajTurno = 'W';
let ajSel = null;
let ajUltimo = null;
let ajIaPensando = false;

function ajEsBlanca(p) { return !!p && p === p.toUpperCase(); }
function ajEsNegra(p) { return !!p && p === p.toLowerCase(); }

function ajCaminoLibre(r1, c1, r2, c2) {
  const dr = Math.sign(r2 - r1);
  const dc = Math.sign(c2 - c1);
  let r = r1 + dr;
  let c = c1 + dc;
  while (r !== r2 || c !== c2) {
    if (ajBoard[r][c] !== '') return false;
    r += dr;
    c += dc;
  }
  return true;
}

function ajMovimientoValidoParaBando(bando, r1, c1, r2, c2) {
  if (r1 === r2 && c1 === c2) return false;
  const p = ajBoard[r1][c1];
  const dest = ajBoard[r2][c2];
  if (!p) return false;
  const blanca = ajEsBlanca(p);
  if (bando === 'W' && !blanca) return false;
  if (bando === 'B' && blanca) return false;
  if (dest !== '' && ajEsBlanca(dest) === blanca) return false;

  const dr = r2 - r1;
  const dc = c2 - c1;
  const adr = Math.abs(dr);
  const adc = Math.abs(dc);
  const tipo = p.toUpperCase();

  if (tipo === 'P') {
    const dir = blanca ? -1 : 1;
    const inicio = blanca ? 6 : 1;
    if (dc === 0 && dr === dir && dest === '') return true;
    if (dc === 0 && r1 === inicio && dr === 2 * dir && dest === '' && ajBoard[r1 + dir][c1] === '') return true;
    if (adc === 1 && dr === dir && dest !== '') return true;
    return false;
  }
  if (tipo === 'R') return (dr === 0 || dc === 0) && ajCaminoLibre(r1, c1, r2, c2);
  if (tipo === 'B') return adr === adc && ajCaminoLibre(r1, c1, r2, c2);
  if (tipo === 'Q') return (dr === 0 || dc === 0 || adr === adc) && ajCaminoLibre(r1, c1, r2, c2);
  if (tipo === 'N') return (adr === 2 && adc === 1) || (adr === 1 && adc === 2);
  if (tipo === 'K') return adr <= 1 && adc <= 1;
  return false;
}

function ajMovimientoValido(r1, c1, r2, c2) {
  return ajMovimientoValidoParaBando(ajTurno, r1, c1, r2, c2);
}

function ajEjecutarJugada(r1, c1, r2, c2, esIa = false) {
  const movida = ajBoard[r1][c1];
  const capturada = ajBoard[r2][c2];
  let nuevaPieza = movida;
  if (movida === 'P' && r2 === 0) nuevaPieza = 'Q';
  if (movida === 'p' && r2 === 7) nuevaPieza = 'q';
  ajBoard[r2][c2] = nuevaPieza;
  ajBoard[r1][c1] = '';
  ajUltimo = { r1, c1, r2, c2 };
  const colsLet = 'abcdefgh';
  const desc = colsLet[c1] + (8 - r1) + '→' + colsLet[c2] + (8 - r2);
  const mateRey = capturada.toLowerCase() === 'k';
  ajSel = null;
  ajTurno = ajTurno === 'W' ? 'B' : 'W';
  renderizarAjedrez();

  enviarAccion('ajedrez_movimiento', {
    movimiento: desc,
    mate: mateRey ? 1 : 0,
    es_ia: esIa ? 1 : 0,
  }).then(() => {
    if (!esIa && ESTADO_SALA?.ajedrez?.modo === 'ia' && ajTurno === 'B') {
      ajProgramarTurnoIa();
    }
  });
}

function ajProgramarTurnoIa() {
  if (ajIaPensando) return;
  ajIaPensando = true;
  setTimeout(() => {
    ajIaPensando = false;
    if (!ESTADO_SALA || ESTADO_SALA.ajedrez?.modo !== 'ia' || ajTurno !== 'B') return;
    const candidatos = [];
    for (let r1 = 0; r1 < 8; r1++) {
      for (let c1 = 0; c1 < 8; c1++) {
        const p = ajBoard[r1][c1];
        if (!p || !ajEsNegra(p)) continue;
        for (let r2 = 0; r2 < 8; r2++) {
          for (let c2 = 0; c2 < 8; c2++) {
            if (ajMovimientoValidoParaBando('B', r1, c1, r2, c2)) {
              const dest = ajBoard[r2][c2];
              const score = (dest ? (AJ_VALOR[dest.toLowerCase()] || 1) * 10 : 0) + (r2 >= 4 ? 1 : 0) + Math.random();
              candidatos.push({ r1, c1, r2, c2, score });
            }
          }
        }
      }
    }
    if (candidatos.length > 0) {
      candidatos.sort((a, b) => b.score - a.score);
      const best = candidatos[0];
      ajEjecutarJugada(best.r1, best.c1, best.r2, best.c2, true);
    }
  }, 420);
}

function ajedrezSetModo(submodo) {
  ajedrezReiniciar();
  enviarAccion('ajedrez_set_modo', { submodo });
}

function ajedrezReiniciar() {
  ajBoard = AJ_INICIAL.map((f) => f.slice());
  ajTurno = 'W';
  ajSel = null;
  ajUltimo = null;
  ajIaPensando = false;
  renderizarAjedrez();
}

function renderizarAjedrez() {
  const el = document.getElementById('ajedrezTablero');
  const turEl = document.getElementById('ajedrezTurnoTxt');
  const estEl = document.getElementById('ajedrezEstadoTxt');
  const jugEl = document.getElementById('ajedrezJugadores');
  const resEl = document.getElementById('ajedrezResumen');

  const aj = ESTADO_SALA?.ajedrez || {};
  const modoAj = aj.modo || '1v1';
  const esIaAj = modoAj === 'ia';
  const puedeMover = aj.puede_mover !== false && !ajIaPensando;

  document.getElementById('btnAjModo1v1')?.classList.toggle('btn-teal', !esIaAj);
  document.getElementById('btnAjModo1v1')?.classList.toggle('btn-sec', esIaAj);
  document.getElementById('btnAjModoIa')?.classList.toggle('btn-teal', esIaAj);
  document.getElementById('btnAjModoIa')?.classList.toggle('btn-sec', !esIaAj);

  if (turEl) {
    if (esIaAj) {
      turEl.textContent = ajTurno === 'W' ? 'Turno de Blancas (Tú)' : 'Turno de Negras (IA pensando...)';
    } else {
      turEl.textContent = ajTurno === 'W' ? 'Turno de Blancas' : 'Turno de Negras';
    }
  }
  if (estEl) {
    if (!puedeMover) {
      estEl.textContent = 'Turno bloqueado: espera al otro jugador o a la IA.';
    } else {
      estEl.textContent = ajSel ? 'Elige la casilla destino para la pieza seleccionada.' : 'Selecciona una pieza de tu turno.';
    }
  }
  if (jugEl) {
    jugEl.textContent = (aj.ap1 || 'Jugador 1 (Blancas)') + ' · ' + (aj.ap2 || 'Jugador 2 (Negras)');
  }
  if (resEl) {
    resEl.textContent = 'Movimientos: ' + (aj.movimientos || 0) + ' · Último: ' + (aj.ultimo_mov || '—');
  }

  if (!el) return;
  el.innerHTML = '';

  for (let r = 0; r < 8; r++) {
    for (let c = 0; c < 8; c++) {
      const p = ajBoard[r][c];
      const clara = (r + c) % 2 === 0;
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'casilla-aj ' + (clara ? 'clara' : 'oscura');
      if (p) btn.classList.add(ajEsBlanca(p) ? 'pieza-blanca' : 'pieza-negra');
      if (ajSel && ajSel.r === r && ajSel.c === c) btn.classList.add('seleccionada');
      if (ajSel && ajMovimientoValido(ajSel.r, ajSel.c, r, c)) btn.classList.add('destino-valido');
      if (ajUltimo && ((ajUltimo.r1 === r && ajUltimo.c1 === c) || (ajUltimo.r2 === r && ajUltimo.c2 === c))) {
        btn.classList.add('ultimo-mov');
      }
      if (!puedeMover && !ajSel) {
        btn.classList.add('bloqueada-turno');
      }
      btn.textContent = p ? (AJ_GLYPHS[p] || '') : '';
      btn.onclick = () => {
        if (esIaAj && ajTurno !== 'W') {
          mostrarAvisoError('Es el turno de la IA.');
          return;
        }
        if (!puedeMover && !ajSel) {
          mostrarAvisoError('Turno bloqueado: no puedes mover por el otro jugador.');
          return;
        }
        if (ajSel) {
          if (ajSel.r === r && ajSel.c === c) {
            ajSel = null;
            renderizarAjedrez();
            return;
          }
          if (ajMovimientoValido(ajSel.r, ajSel.c, r, c)) {
            ajEjecutarJugada(ajSel.r, ajSel.c, r, c, false);
            return;
          }
        }
        if (!p) return;
        if ((ajTurno === 'W' && !ajEsBlanca(p)) || (ajTurno === 'B' && !ajEsNegra(p))) {
          mostrarAvisoError('Solo puedes mover piezas de ' + (ajTurno === 'W' ? 'Blancas' : 'Negras') + '.');
          return;
        }
        ajSel = { r, c };
        renderizarAjedrez();
      };
      el.appendChild(btn);
    }
  }
}

function renderizarTriqui() {
  const s = ESTADO_SALA;
  if (!s) return;
  const modo = s.modo || 'decision';
  const esIa = modo === 'ia';
  const esInf = modo === 'infinito';
  const dif = s.dificultad || 'dificil';

  const selModo = document.getElementById('selectModo');
  const selDif = document.getElementById('selectDificultad');
  const reglaEl = document.getElementById('textoReglaModo');
  if (selModo && selModo.value !== modo) selModo.value = modo;
  if (selDif) {
    selDif.style.display = esIa ? 'inline-block' : 'none';
    if (selDif.value !== dif) selDif.value = dif;
  }
  if (reglaEl) reglaEl.textContent = REGLAS_MODO_JS[modo] || '';

  const ap1 = s.triqui_ap1 || 'Jugador 1';
  const ap2 = esIa ? ('IA (' + (dif === 'normal' ? 'Normal' : 'Difícil') + ')') : (s.triqui_ap2 || 'Jugador 2');
  const f1 = s.triqui_ficha_j1 || 'X';
  const f2 = s.triqui_ficha_j2 || 'O';

  document.getElementById('rolNombre1').textContent = ap1 + ' (' + f1 + ')';
  document.getElementById('rolNombre2').textContent = ap2 + ' (' + f2 + ')';
  document.getElementById('rolCard1').classList.toggle('activo', (s.turno || 'J1') === 'J1');
  document.getElementById('rolCard2').classList.toggle('activo', (s.turno || 'J1') === 'J2');

  const lbl1 = document.getElementById('lblScore1');
  const lbl2 = document.getElementById('lblScore2');
  const val1 = document.getElementById('valScore1');
  const val2 = document.getElementById('valScore2');
  const valEmp = document.getElementById('valEmpates');
  if (lbl1) lbl1.textContent = f1 === 'X' ? (ap1 + ' (X)') : (ap2 + ' (X)');
  if (lbl2) lbl2.textContent = f1 === 'O' ? (ap1 + ' (O)') : (ap2 + ' (O)');
  if (val1) val1.textContent = String(s.puntos_x || 0);
  if (val2) val2.textContent = String(s.puntos_o || 0);
  if (valEmp) valEmp.textContent = String(s.empates || 0);

  const relBox = document.getElementById('relojesInfinito');
  if (relBox) relBox.style.display = esInf ? 'grid' : 'none';
  if (esInf) {
    document.getElementById('relojTiempoX').textContent = formatearSegundosReloj(s.reloj_x);
    document.getElementById('relojTiempoO').textContent = formatearSegundosReloj(s.reloj_o);
    const turnoActual = (s.turno || 'J1') === 'J2' ? 'J2' : 'J1';
    const fichaTurno = turnoActual === 'J2' ? f2 : f1;
    document.getElementById('relojBoxX').classList.toggle('corriendo', fichaTurno === 'X' && !s.ganador && !s.empate);
    document.getElementById('relojBoxO').classList.toggle('corriendo', fichaTurno === 'O' && !s.ganador && !s.empate);
  }

  const turno = (s.turno || 'J1') === 'J2' ? 'J2' : 'J1';
  const nomTurno = turno === 'J2' ? ap2 : ap1;
  const fichaTurno = turno === 'J2' ? f2 : f1;
  const aviso = document.getElementById('avisoTurno');
  const banner = document.getElementById('bannerEstado');

  if (s.mensaje_final) {
    banner.textContent = s.mensaje_final;
    banner.style.display = 'block';
    aviso.textContent = 'Ronda finalizada · Pulsa "Siguiente ronda".';
  } else {
    banner.style.display = 'none';
    if (esIa && turno === 'J2') {
      aviso.textContent = 'Turno de ' + ap2 + ' (' + fichaTurno + ')...';
    } else if (s.mi_rol_triqui && s.mi_rol_triqui !== turno && !esIa) {
      aviso.textContent = 'Turno bloqueado · Juega ' + nomTurno + ' (' + fichaTurno + ').';
    } else {
      aviso.textContent = 'Turno de ' + nomTurno + ' (' + fichaTurno + ').';
    }
  }

  const marcas = Array.isArray(s.marcas) ? s.marcas : Array(9).fill('');
  const lineaGan = Array.isArray(s.linea) ? s.linea : [];
  const celdas = document.querySelectorAll('#tableroTriqui .celda-t');
  celdas.forEach((btn, idx) => {
    const val = marcas[idx] || '';
    btn.textContent = val;
    btn.classList.remove('ficha-x', 'ficha-o', 'ganadora');
    if (val === 'X') btn.classList.add('ficha-x');
    if (val === 'O') btn.classList.add('ficha-o');
    if (lineaGan.includes(idx)) btn.classList.add('ganadora');
    const bloqueadoPorTurno = !esIa && s.mi_rol_triqui && s.mi_rol_triqui !== turno;
    const bloqueadoPorIa = esIa && turno !== 'J1';
    btn.disabled = !!val || !!s.ganador || !!s.empate || bloqueadoPorTurno || bloqueadoPorIa;
  });

  const racha = s.racha || {};
  const rachaEl = document.getElementById('badgeRacha');
  if (rachaEl) {
    rachaEl.textContent = (racha.num >= 2 && racha.quien) ? ('🔥 Racha: ' + racha.quien + ' (' + racha.num + ')') : '';
  }
}

function renderizarAhorcado() {
  const ah = ESTADO_SALA?.ahorcado || {};
  const errores = Math.max(0, Math.min(6, parseInt(ah.errores || 0, 10)));
  for (let i = 0; i < 6; i++) {
    const part = document.getElementById('ahPart' + i);
    const seg = document.getElementById('ahSeg' + i);
    if (part) part.classList.toggle('visible', i < errores);
    if (seg) {
      seg.classList.remove('activa-leve', 'activa-alta');
      if (i < errores) {
        seg.classList.add(errores >= 4 ? 'activa-alta' : 'activa-leve');
      }
    }
  }

  const meta = document.getElementById('ahMeta');
  const pista = document.getElementById('ahPista');
  const slots = document.getElementById('ahSlots');
  const res = document.getElementById('ahResultado');
  const teclado = document.getElementById('ahTeclado');

  if (meta) {
    if (ah.estado === 'vacio') {
      meta.textContent = 'Escribe una palabra secreta o elige una aleatoria / reto de IA.';
    } else {
      meta.textContent = 'Ronda ' + (ah.ronda || 1) + (ah.autor ? (' · Propuesta por ' + ah.autor) : '') + ' · Fallos: ' + errores + '/6';
    }
  }
  if (pista) {
    pista.textContent = ah.pista ? ('Pista: ' + ah.pista) : '';
  }

  const display = Array.isArray(ah.display) ? ah.display : [];
  if (slots) {
    if (display.length === 0) {
      slots.innerHTML = '<span class="muted">Aún no hay palabra en juego.</span>';
    } else {
      slots.innerHTML = display.map((ch) => {
        if (ch === ' ') return '<span class="slot-espacio"></span>';
        const visible = ch !== '_';
        return '<span class="slot-let">' + (visible ? ch : '') + '</span>';
      }).join('');
    }
  }

  if (res) {
    if (ah.estado === 'gano') {
      res.textContent = '¡Palabra descubierta por ' + (ah.ganador || 'el equipo') + '! Era: ' + (ah.palabra || '');
      res.style.display = 'block';
    } else if (ah.estado === 'perdio') {
      res.textContent = 'Sin intentos. La palabra era: ' + (ah.palabra || '—');
      res.style.display = 'block';
    } else {
      res.style.display = 'none';
    }
  }

  if (teclado) {
    const letras = Array.isArray(ah.letras) ? ah.letras : [];
    const palabraSecreta = String(ah.palabra || '');
    const puedeAdivinar = ah.estado === 'jugando' && !ah.es_autor;
    const abecedario = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ'.split('');
    teclado.innerHTML = abecedario.map((let) => {
      const usada = letras.includes(let);
      let cls = 'btn-letra';
      if (usada && palabraSecreta) {
        cls += palabraSecreta.includes(let) ? ' acierto' : ' fallo';
      }
      const dis = !puedeAdivinar || usada ? ' disabled' : '';
      return '<button type="button" class="' + cls + '"' + dis + ' onclick="ahorcadoLetra(\'' + let + '\')">' + let + '</button>';
    }).join('');
  }
}

function renderizarPpt() {
  const ppt = ESTADO_SALA?.ppt || {};
  const ia = !!ppt.ia_activa;
  document.getElementById('btnPptModo1v1')?.classList.toggle('btn-primary', !ia);
  document.getElementById('btnPptModo1v1')?.classList.toggle('btn-sec', ia);
  document.getElementById('btnPptModoIa')?.classList.toggle('btn-primary', ia);
  document.getElementById('btnPptModoIa')?.classList.toggle('btn-sec', !ia);

  document.getElementById('pptLbl1').textContent = ppt.ap1 || 'Jugador 1';
  document.getElementById('pptLbl2').textContent = ia ? 'IA' : (ppt.ap2 || 'Jugador 2');
  document.getElementById('pptVal1').textContent = String(ppt.p1 || 0);
  document.getElementById('pptVal2').textContent = String(ppt.p2 || 0);
  document.getElementById('pptValEmp').textContent = String(ppt.empates || 0);

  const est = document.getElementById('pptEstado');
  const res = document.getElementById('pptResultado');
  const yaBloqueado = (ppt.es_j1 && ppt.j1_eligio) || (ppt.es_j2 && ppt.j2_eligio);
  const rondaCerrada = !!ppt.resultado;

  if (est) {
    if (rondaCerrada) {
      est.textContent = 'Ronda ' + (ppt.ronda || 1) + ' resuelta.';
    } else if (yaBloqueado) {
      est.textContent = 'Ya enviaste tu jugada · Esperando al otro jugador...';
    } else {
      est.textContent = 'Ronda ' + (ppt.ronda || 1) + ' · Elige tu jugada en secreto.';
    }
  }
  if (res) {
    if (ppt.resultado) {
      res.textContent = ppt.resultado;
      res.style.display = 'block';
    } else {
      res.style.display = 'none';
    }
  }
  ['btnPptPiedra', 'btnPptPapel', 'btnPptTijera'].forEach((id) => {
    const b = document.getElementById(id);
    if (b) b.disabled = rondaCerrada || yaBloqueado;
  });
}

function renderizarDados() {
  const d = ESTADO_SALA?.dados || {};
  const ia = !!d.ia_activa;
  document.getElementById('btnDadosModo1v1')?.classList.toggle('btn-primary', !ia);
  document.getElementById('btnDadosModo1v1')?.classList.toggle('btn-sec', ia);
  document.getElementById('btnDadosModoIa')?.classList.toggle('btn-primary', ia);
  document.getElementById('btnDadosModoIa')?.classList.toggle('btn-sec', !ia);

  const n1 = d.ap1 || 'Jugador 1';
  const n2 = ia ? 'IA' : (d.ap2 || 'Jugador 2');
  document.getElementById('dadosLbl1').textContent = n1;
  document.getElementById('dadosLbl2').textContent = n2;
  document.getElementById('dadosNom1').textContent = n1;
  document.getElementById('dadosNom2').textContent = n2;
  document.getElementById('dadosVal1').textContent = String(d.p1 || 0);
  document.getElementById('dadosVal2').textContent = String(d.p2 || 0);
  document.getElementById('dadosValEmp').textContent = String(d.empates || 0);

  renderizarDadoCara(document.getElementById('dado1A'), d.d1_a || 1);
  renderizarDadoCara(document.getElementById('dado1B'), d.d1_b || 1);
  renderizarDadoCara(document.getElementById('dado2A'), d.d2_a || 1);
  renderizarDadoCara(document.getElementById('dado2B'), d.d2_b || 1);

  const s1 = parseInt(d.tirada1 || 0, 10);
  const s2 = parseInt(d.tirada2 || 0, 10);
  document.getElementById('dadosSuma1').textContent = 'Suma: ' + (s1 > 0 ? s1 : '—');
  document.getElementById('dadosSuma2').textContent = 'Suma: ' + (s2 > 0 ? s2 : '—');

  const turnoD = (d.turno || 'J1') === 'J2' ? 'J2' : 'J1';
  document.getElementById('dadosPanel1')?.classList.toggle('turno-ahora', !d.resultado && turnoD === 'J1');
  document.getElementById('dadosPanel2')?.classList.toggle('turno-ahora', !d.resultado && turnoD === 'J2');

  const turnoTxt = document.getElementById('dadosTurnoTxt');
  const resEl = document.getElementById('dadosResultado');
  const btnTirar = document.getElementById('btnTirarDados');

  if (d.resultado) {
    turnoTxt.textContent = 'Ronda ' + (d.ronda || 1) + ' finalizada.';
    resEl.textContent = d.resultado;
    resEl.style.display = 'block';
    if (btnTirar) btnTirar.disabled = true;
  } else {
    resEl.style.display = 'none';
    const quienTira = turnoD === 'J1' ? n1 : n2;
    const puede = d.puede_tirar !== false;
    turnoTxt.textContent = puede
      ? ('Ronda ' + (d.ronda || 1) + ' · Turno de ' + quienTira + ' para tirar los dados.')
      : ('Turno bloqueado · Esperando a ' + quienTira + '.');
    if (btnTirar) btnTirar.disabled = !puede;
  }
}

function renderizarLaterales() {
  const rankEl = document.getElementById('listaRanking');
  if (rankEl) {
    if (!Array.isArray(RANKING_DATOS) || RANKING_DATOS.length === 0) {
      rankEl.innerHTML = '<li class="muted">Aún no hay puntos esta semana. ¡Gana una partida para entrar al Top 10!</li>';
    } else {
      const medallas = ['🥇', '🥈', '🥉'];
      rankEl.innerHTML = RANKING_DATOS.map((item, idx) => {
        const pos = idx + 1;
        const topClass = pos <= 3 ? (' top-' + pos) : '';
        const simbolo = pos <= 3 ? medallas[idx] : ('#' + pos);
        const ap = String(item.apodo || 'Jugador').replace(/[<>&]/g, '');
        const pts = parseInt(item.puntos || 0, 10);
        const vic = parseInt(item.victorias || 0, 10);
        return '<li class="rank-item' + topClass + '">' +
          '<span class="rank-jugador"><span class="rank-simbolo">' + simbolo + '</span>' + ap + '</span>' +
          '<span class="rank-metrica"><span class="rank-pts">' + pts + ' pts</span><span class="muted">' + vic + ' v</span></span>' +
        '</li>';
      }).join('');
    }
  }

  const histEl = document.getElementById('listaHistorial');
  const hist = Array.isArray(ESTADO_SALA?.historial) ? ESTADO_SALA.historial : [];
  if (histEl) {
    if (hist.length === 0) {
      histEl.innerHTML = '<li class="muted">Sin actividad reciente.</li>';
    } else {
      const recientes = hist.slice(-8).reverse();
      histEl.innerHTML = recientes.map((linea) => {
        const txt = String(linea || '').replace(/[<>&]/g, '');
        return '<li class="hist-item"><span class="hist-texto"><span class="hist-viñeta">▸</span>' + txt + '</span><span class="badge-juego">Sala</span></li>';
      }).join('');
    }
  }

  const placa = document.getElementById('apuestaPlaca');
  const inpAp = document.getElementById('inputApuesta');
  const apuestaTxt = String(ESTADO_SALA?.apuesta || '');
  if (placa) {
    placa.textContent = apuestaTxt ? ('Reto activo: ' + apuestaTxt) : 'Sin reto fijado por ahora.';
  }
  if (inpAp && document.activeElement !== inpAp && inpAp.value !== apuestaTxt) {
    inpAp.value = apuestaTxt;
  }
}

function renderizarTodo() {
  if (!CODIGO_SALA || !ESTADO_SALA) return;
  const juego = ESTADO_SALA.juego || 'triqui';
  aplicarTemaJuego(juego);

  const selJ = document.getElementById('selectJuego');
  if (selJ && selJ.value !== juego) selJ.value = juego;

  const titulo = document.getElementById('tituloJuego');
  if (titulo) {
    titulo.textContent = 'Sala ' + CODIGO_SALA + ' · ' + (NOMBRES_JUEGO_JS[juego] || 'Juego');
  }

  const mapaPaneles = {
    triqui: 'panelTriqui',
    ahorcado: 'panelAhorcado',
    ppt: 'panelPpt',
    dados: 'panelDados',
    sopa: 'panelSopa',
    bloques: 'panelBloques',
    ajedrez: 'panelAjedrez',
  };
  for (const [clave, idPanel] of Object.entries(mapaPaneles)) {
    const p = document.getElementById(idPanel);
    if (p) p.style.display = clave === juego ? 'block' : 'none';
  }

  renderizarTriqui();
  renderizarAhorcado();
  renderizarPpt();
  renderizarDados();
  renderizarSopa();
  renderizarBloques();
  renderizarAjedrez();
  renderizarLaterales();
}

document.addEventListener('keydown', (e) => {
  if (!CODIGO_SALA || !ESTADO_SALA || ESTADO_SALA.juego !== 'bloques') return;
  const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
  if (tag === 'input' || tag === 'textarea' || tag === 'select') return;
  if (e.key === 'ArrowLeft') { e.preventDefault(); bloquesMover(-1, 0); }
  else if (e.key === 'ArrowRight') { e.preventDefault(); bloquesMover(1, 0); }
  else if (e.key === 'ArrowDown') { e.preventDefault(); bloquesMover(0, 1); }
  else if (e.key === 'ArrowUp' || e.key.toLowerCase() === 'w') { e.preventDefault(); bloquesRotar(); }
  else if (e.code === 'Space') { e.preventDefault(); bloquesBajarRapido(); }
});

(() => {
  const uid = obtenerUid();
  document.querySelectorAll('.campo-uid').forEach((el) => { el.value = uid; });
  const apGuardado = obtenerApodoGuardado();
  const boxAp = document.getElementById('inputApodo');
  if (boxAp && apGuardado) boxAp.value = apGuardado;
  document.querySelectorAll('.campo-apodo').forEach((el) => { el.value = apGuardado; });

  actualizarOpcionModoInicio();
  aplicarPreferenciasVisuales();

  if (CODIGO_SALA && ESTADO_SALA) {
    asegurarLoopBloques();
    renderizarTodo();
    sincronizarAhora(false);
    setInterval(() => {
      if (!document.hidden) {
        sincronizarAhora(false);
      }
    }, 2600);
  }
})();
</script>
</body>
</html>