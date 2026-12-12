<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

const VIDA_INFINITO_SEG = 15;
const PUNTOS_VICTORIA_TRIQUI = 3;
const PUNTOS_VICTORIA_AHORCADO = 3;
const PUNTOS_VICTORIA_PPT = 2;
const PUNTOS_VICTORIA_DADOS = 2;
const JUEGOS_VALIDOS = ['triqui', 'ahorcado', 'ppt', 'dados'];
const MODOS_VALIDOS = ['decision', 'infinito', 'clasico', 'ia'];
const DIFICULTADES_VALIDAS = ['normal', 'dificil'];

const NOMBRES_JUEGO = [
    'triqui' => 'Triqui',
    'ahorcado' => 'Ahorcado',
    'ppt' => 'Piedra, Papel o Tijera',
    'dados' => 'Dados Duelo',
];

const NOMBRES_MODO = [
    'decision' => 'Modo Decisión',
    'infinito' => 'Modo Infinito (15s)',
    'clasico' => 'Modo Clásico',
    'ia' => 'Vs IA',
];

const REGLAS_MODO = [
    'decision' => 'Alinea tres fichas iguales en fila, columna o diagonal. En cada ronda rota quién lleva X y quién lleva O.',
    'infinito' => 'Cada ficha dura 15 segundos en el tablero; si expira antes de cerrar línea, desaparece y libera la casilla.',
    'clasico' => 'Partida directa por turnos estrictos alternando ficha X/O y salida en cada nueva ronda.',
    'ia' => 'Duelo contra la IA: en cada ronda rota la ficha X/O y alterna quién abre.',
];

const TEMAS_DIARIOS_INICIO = [
    ['nombre' => 'Aurora Cian', 'a' => 'rgba(56, 189, 248, 0.25)', 'b' => 'rgba(129, 140, 248, 0.21)', 'c' => 'rgba(34, 197, 94, 0.10)', 'acento' => '#38bdf8'],
    ['nombre' => 'Brasa Ámbar', 'a' => 'rgba(245, 158, 11, 0.24)', 'b' => 'rgba(251, 113, 133, 0.19)', 'c' => 'rgba(56, 189, 248, 0.10)', 'acento' => '#f59e0b'],
    ['nombre' => 'Bosque Esmeralda', 'a' => 'rgba(16, 185, 129, 0.24)', 'b' => 'rgba(56, 189, 248, 0.18)', 'c' => 'rgba(250, 204, 21, 0.09)', 'acento' => '#10b981'],
    ['nombre' => 'Nebulosa Violeta', 'a' => 'rgba(168, 85, 247, 0.25)', 'b' => 'rgba(56, 189, 248, 0.20)', 'c' => 'rgba(244, 114, 182, 0.11)', 'acento' => '#a855f7'],
    ['nombre' => 'Rubí Eléctrico', 'a' => 'rgba(244, 63, 94, 0.23)', 'b' => 'rgba(245, 158, 11, 0.18)', 'c' => 'rgba(129, 140, 248, 0.11)', 'acento' => '#f43f5e'],
    ['nombre' => 'Laguna Turquesa', 'a' => 'rgba(20, 184, 166, 0.25)', 'b' => 'rgba(99, 102, 241, 0.20)', 'c' => 'rgba(52, 211, 153, 0.10)', 'acento' => '#14b8a6'],
    ['nombre' => 'Sol Dorado', 'a' => 'rgba(234, 179, 8, 0.23)', 'b' => 'rgba(56, 189, 248, 0.18)', 'c' => 'rgba(251, 146, 60, 0.12)', 'acento' => '#eab308'],
];

function obtenerTemaDiarioInicio(int $ts): array {
    $tz = new DateTimeZone(date_default_timezone_get() ?: 'America/Bogota');
    $diaAnio = (int) (new DateTimeImmutable('@' . $ts))->setTimezone($tz)->format('z');
    $idx = $diaAnio % count(TEMAS_DIARIOS_INICIO);
    return TEMAS_DIARIOS_INICIO[$idx];
}

function cargarPromoExterna(): array {
    $defecto = [
        'etiqueta' => 'Marca · Canal · Torneo',
        'titulo' => 'Espacio listo para tu marca, canal o torneo',
        'texto' => 'Edita el archivo promo.json cuando quieras cambiar este anuncio sin tocar index.php.',
        'boton' => 'Visitar',
        'url' => '',
    ];
    $rutas = [__DIR__ . '/promo.json', __DIR__ . '/data/promo.json'];
    foreach ($rutas as $ruta) {
        if (is_file($ruta) && is_readable($ruta)) {
            $raw = file_get_contents($ruta);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($data)) {
                return [
                    'etiqueta' => trim((string) ($data['etiqueta'] ?? $defecto['etiqueta'])) ?: $defecto['etiqueta'],
                    'titulo' => trim((string) ($data['titulo'] ?? $defecto['titulo'])),
                    'texto' => trim((string) ($data['texto'] ?? $defecto['texto'])),
                    'boton' => trim((string) ($data['boton'] ?? $defecto['boton'])) ?: $defecto['boton'],
                    'url' => trim((string) ($data['url'] ?? '')),
                ];
            }
        }
    }
    return $defecto;
}

function abrirBaseDatos(): PDO {
    $dataDir = getenv('SALAS_DATA_DIR') ?: (is_writable(__DIR__ . '/data') ? __DIR__ . '/data' : (is_writable(__DIR__) ? __DIR__ : sys_get_temp_dir()));
    if (!is_dir($dataDir) && is_writable(__DIR__)) {
        @mkdir($dataDir, 0775, true);
    }
    if (!is_dir($dataDir) || !is_writable($dataDir)) {
        $dataDir = sys_get_temp_dir();
    }

    $dbPath = rtrim($dataDir, '/\\') . '/arena_multijugador_v5.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 4000');

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS salas (
            codigo TEXT PRIMARY KEY,
            juego TEXT NOT NULL DEFAULT "triqui",
            privada INTEGER NOT NULL DEFAULT 1,
            modo TEXT NOT NULL DEFAULT "decision",
            dificultad TEXT NOT NULL DEFAULT "dificil",
            puntos_x INTEGER NOT NULL DEFAULT 0,
            puntos_o INTEGER NOT NULL DEFAULT 0,
            empates INTEGER NOT NULL DEFAULT 0,
            racha_juego TEXT NOT NULL DEFAULT "",
            racha_quien TEXT NOT NULL DEFAULT "",
            racha_num INTEGER NOT NULL DEFAULT 0,
            apuesta TEXT NOT NULL DEFAULT "",
            historial TEXT NOT NULL DEFAULT "[]",
            casillas TEXT NOT NULL,
            marcas TEXT NOT NULL,
            tiempos TEXT NOT NULL DEFAULT "[]",
            cola_x TEXT NOT NULL,
            cola_o TEXT NOT NULL,
            turno TEXT NOT NULL DEFAULT "J1",
            ronda_triqui INTEGER NOT NULL DEFAULT 1,
            triqui_inicia TEXT NOT NULL DEFAULT "J1",
            triqui_ficha_j1 TEXT NOT NULL DEFAULT "X",
            jugador_x_id TEXT NOT NULL DEFAULT "",
            jugador_o_id TEXT NOT NULL DEFAULT "",
            triqui_apodo1 TEXT NOT NULL DEFAULT "",
            triqui_apodo2 TEXT NOT NULL DEFAULT "",
            ganador TEXT,
            linea TEXT NOT NULL DEFAULT "[]",
            empate INTEGER NOT NULL DEFAULT 0,
            mensaje_final TEXT,
            ahorcado_palabra TEXT NOT NULL DEFAULT "",
            ahorcado_pista TEXT NOT NULL DEFAULT "",
            ahorcado_autor TEXT NOT NULL DEFAULT "",
            ahorcado_autor_id TEXT NOT NULL DEFAULT "",
            ahorcado_ganador TEXT NOT NULL DEFAULT "",
            ahorcado_perdedor TEXT NOT NULL DEFAULT "",
            ahorcado_letras TEXT NOT NULL DEFAULT "[]",
            ahorcado_errores INTEGER NOT NULL DEFAULT 0,
            ahorcado_estado TEXT NOT NULL DEFAULT "esperando",
            ahorcado_ganadas INTEGER NOT NULL DEFAULT 0,
            ahorcado_perdidas INTEGER NOT NULL DEFAULT 0,
            ppt_j1 TEXT NOT NULL DEFAULT "",
            ppt_j2 TEXT NOT NULL DEFAULT "",
            ppt_id1 TEXT NOT NULL DEFAULT "",
            ppt_id2 TEXT NOT NULL DEFAULT "",
            ppt_apodo1 TEXT NOT NULL DEFAULT "",
            ppt_apodo2 TEXT NOT NULL DEFAULT "",
            ppt_p1 INTEGER NOT NULL DEFAULT 0,
            ppt_p2 INTEGER NOT NULL DEFAULT 0,
            ppt_empates INTEGER NOT NULL DEFAULT 0,
            ppt_resultado TEXT NOT NULL DEFAULT "",
            dados_d1_a INTEGER NOT NULL DEFAULT 1,
            dados_d1_b INTEGER NOT NULL DEFAULT 1,
            dados_d2_a INTEGER NOT NULL DEFAULT 1,
            dados_d2_b INTEGER NOT NULL DEFAULT 1,
            dados_tirada1 INTEGER NOT NULL DEFAULT 0,
            dados_tirada2 INTEGER NOT NULL DEFAULT 0,
            dados_turno TEXT NOT NULL DEFAULT "J1",
            dados_id1 TEXT NOT NULL DEFAULT "",
            dados_id2 TEXT NOT NULL DEFAULT "",
            dados_apodo1 TEXT NOT NULL DEFAULT "",
            dados_apodo2 TEXT NOT NULL DEFAULT "",
            dados_p1 INTEGER NOT NULL DEFAULT 0,
            dados_p2 INTEGER NOT NULL DEFAULT 0,
            dados_empates INTEGER NOT NULL DEFAULT 0,
            dados_resultado TEXT NOT NULL DEFAULT "",
            actualizado INTEGER NOT NULL
        )
    ');

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS ranking_semanal (
            semana_key TEXT NOT NULL,
            apodo_norm TEXT NOT NULL,
            apodo TEXT NOT NULL,
            puntos INTEGER NOT NULL DEFAULT 0,
            victorias INTEGER NOT NULL DEFAULT 0,
            actualizado INTEGER NOT NULL,
            PRIMARY KEY (semana_key, apodo_norm)
        )
    ');

    $pdo->exec('
        CREATE TABLE IF NOT EXISTS visitas_mensuales (
            mes_key TEXT NOT NULL,
            visitante_hash TEXT NOT NULL,
            primera_vista INTEGER NOT NULL,
            PRIMARY KEY (mes_key, visitante_hash)
        )
    ');

    return $pdo;
}

function iniciarTransaccionSegura(PDO $pdo): void {
    $intentos = 0;
    while (true) {
        try {
            $pdo->exec('BEGIN IMMEDIATE');
            return;
        } catch (Throwable $e) {
            $intentos++;
            if ($intentos >= 6) {
                $pdo->beginTransaction();
                return;
            }
            usleep(25000 * $intentos);
        }
    }
}

function limpiarJugadorId(string $raw): string {
    $limpio = strtolower(trim($raw));
    return preg_match('/^[a-f0-9]{16,32}$/', $limpio) ? $limpio : '';
}

function obtenerJugadorId(): string {
    $raw = limpiarJugadorId((string) ($_COOKIE['jg_uid'] ?? ''));
    if ($raw !== '') {
        return $raw;
    }
    $nuevo = bin2hex(random_bytes(12));
    if (!headers_sent()) {
        setcookie('jg_uid', $nuevo, [
            'expires' => time() + 86400 * 30,
            'path' => '/',
            'samesite' => 'Lax',
            'httponly' => false,
        ]);
    }
    $_COOKIE['jg_uid'] = $nuevo;
    return $nuevo;
}

function limpiarApodo(string $raw): string {
    $limpio = preg_replace('/\s+/u', ' ', trim($raw)) ?? '';
    $limpio = preg_replace('/[^\p{L}\p{N}_\- ]/u', '', $limpio) ?? '';
    return mb_substr(trim($limpio), 0, 20);
}

function semanaActualKey(int $ts): string {
    $tz = new DateTimeZone(date_default_timezone_get() ?: 'America/Bogota');
    return (new DateTimeImmutable('@' . $ts))->setTimezone($tz)->format('o-\WW');
}

function mesActualKey(int $ts): string {
    $tz = new DateTimeZone(date_default_timezone_get() ?: 'America/Bogota');
    return (new DateTimeImmutable('@' . $ts))->setTimezone($tz)->format('Y-m');
}

function mesAnteriorKey(int $ts): string {
    $tz = new DateTimeZone(date_default_timezone_get() ?: 'America/Bogota');
    return (new DateTimeImmutable('@' . $ts))->setTimezone($tz)->modify('first day of this month')->modify('-1 month')->format('Y-m');
}

function registrarYConsultarVistasMensuales(PDO $pdo, string $uid, int $ahora, bool $registrar = true): array {
    $mesAct = mesActualKey($ahora);
    $mesAnt = mesAnteriorKey($ahora);

    if ($registrar) {
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '');
        $visitanteHash = hash('sha256', $uid . '|' . $ua . '|' . $ip);

        $pdo->prepare('
            INSERT OR IGNORE INTO visitas_mensuales (mes_key, visitante_hash, primera_vista)
            VALUES (:mes, :vh, :ts)
        ')->execute(['mes' => $mesAct, 'vh' => $visitanteHash, 'ts' => $ahora]);
    }

    $stmtCnt = $pdo->prepare('SELECT COUNT(*) FROM visitas_mensuales WHERE mes_key = :mes');
    $stmtCnt->execute(['mes' => $mesAct]);
    $actual = (int) $stmtCnt->fetchColumn();

    $stmtCnt->execute(['mes' => $mesAnt]);
    $anterior = (int) $stmtCnt->fetchColumn();

    $diff = $actual - $anterior;
    $pct = $anterior > 0 ? round(($diff / $anterior) * 100, 1) : ($actual > 0 ? 100.0 : 0.0);
    $tendencia = $diff > 0 ? 'subio' : ($diff < 0 ? 'bajo' : 'igual');

    return [
        'mes_actual' => $mesAct,
        'mes_anterior' => $mesAnt,
        'actual' => $actual,
        'anterior' => $anterior,
        'diferencia' => $diff,
        'porcentaje' => $pct,
        'tendencia' => $tendencia,
    ];
}

function casillasVacias(): array { return array_fill(0, 9, ''); }
function tiemposVacios(): array { return array_fill(0, 9, 0); }

function actualizarRacha(string $juegoActual, string $quienActual, int $numActual, string $juego, string $ganador): array {
    if ($ganador === '') return [$juego, '', 0];
    if ($juegoActual === $juego && $quienActual === $ganador) return [$juego, $ganador, $numActual + 1];
    return [$juego, $ganador, 1];
}

function agregarHistorial(array $hist, string $texto): array {
    $hist[] = $texto;
    return array_slice($hist, -12);
}

function sumarPuntosSemana(PDO $pdo, string $apodoRaw, int $puntos): void {
    $apodo = limpiarApodo($apodoRaw);
    if ($apodo === '' || $puntos <= 0) return;
    $ahora = time();
    $semana = semanaActualKey($ahora);
    $norm = mb_strtolower($apodo, 'UTF-8');

    $pdo->prepare('
        INSERT INTO ranking_semanal (semana_key, apodo_norm, apodo, puntos, victorias, actualizado)
        VALUES (:sem, :norm, :apodo, :pts, 1, :act)
        ON CONFLICT(semana_key, apodo_norm) DO UPDATE SET
            apodo = excluded.apodo,
            puntos = ranking_semanal.puntos + excluded.puntos,
            victorias = ranking_semanal.victorias + 1,
            actualizado = excluded.actualizado
    ')->execute([
        'sem' => $semana,
        'norm' => $norm,
        'apodo' => $apodo,
        'pts' => $puntos,
        'act' => $ahora,
    ]);
}

function obtenerTop10Semana(PDO $pdo): array {
    $semana = semanaActualKey(time());
    $stmt = $pdo->prepare('
        SELECT apodo, puntos, victorias
        FROM ranking_semanal
        WHERE semana_key = :sem AND puntos > 0
        ORDER BY puntos DESC, victorias DESC, actualizado ASC
        LIMIT 10
    ');
    $stmt->execute(['sem' => $semana]);
    return $stmt->fetchAll();
}

function limpiarExpiradasInfinito(array &$marcas, array &$casillas, array &$tiempos, array &$colaX, array &$colaO, int $ahora): bool {
    $cambio = false;
    for ($i = 0; $i < 9; $i++) {
        $t = (int) ($tiempos[$i] ?? 0);
        if ($marcas[$i] !== '' && $t > 0 && ($ahora - $t) >= VIDA_INFINITO_SEG) {
            $ficha = $marcas[$i];
            $marcas[$i] = '';
            $casillas[$i] = '';
            $tiempos[$i] = 0;
            if ($ficha === 'X') $colaX = array_values(array_filter($colaX, fn($v) => (int) $v !== $i));
            elseif ($ficha === 'O') $colaO = array_values(array_filter($colaO, fn($v) => (int) $v !== $i));
            $cambio = true;
        }
    }
    return $cambio;
}

function sincronizarInfinitoSala(PDO $pdo, array $sala, int $ahora): array {
    if (($sala['modo'] ?? '') !== 'infinito' || $sala['ganador'] !== null || (int) ($sala['empate'] ?? 0) === 1) {
        return $sala;
    }
    $marcas = json_decode($sala['marcas'] ?? '[]', true);
    $casillas = json_decode($sala['casillas'] ?? '[]', true);
    $tiempos = json_decode($sala['tiempos'] ?? '[]', true);
    $colaX = json_decode($sala['cola_x'] ?? '[]', true);
    $colaO = json_decode($sala['cola_o'] ?? '[]', true);
    if (!is_array($marcas) || count($marcas) !== 9) $marcas = array_fill(0, 9, '');
    if (!is_array($casillas) || count($casillas) !== 9) $casillas = casillasVacias();
    if (!is_array($tiempos) || count($tiempos) !== 9) $tiempos = tiemposVacios();
    if (!is_array($colaX)) $colaX = [];
    if (!is_array($colaO)) $colaO = [];

    if (!limpiarExpiradasInfinito($marcas, $casillas, $tiempos, $colaX, $colaO, $ahora)) {
        return $sala;
    }

    $nuevoAct = max($ahora, (int) ($sala['actualizado'] ?? 0) + 1);
    $pdo->prepare('
        UPDATE salas
        SET marcas = :mar, casillas = :cas, tiempos = :tie, cola_x = :cx, cola_o = :co, actualizado = :act
        WHERE codigo = :c
    ')->execute([
        'mar' => json_encode($marcas),
        'cas' => json_encode($casillas, JSON_UNESCAPED_UNICODE),
        'tie' => json_encode($tiempos),
        'cx' => json_encode($colaX),
        'co' => json_encode($colaO),
        'act' => $nuevoAct,
        'c' => $sala['codigo'],
    ]);

    $sala['marcas'] = json_encode($marcas);
    $sala['casillas'] = json_encode($casillas, JSON_UNESCAPED_UNICODE);
    $sala['tiempos'] = json_encode($tiempos);
    $sala['cola_x'] = json_encode($colaX);
    $sala['cola_o'] = json_encode($colaO);
    $sala['actualizado'] = $nuevoAct;
    return $sala;
}

function evaluarTablero(array $m): ?array {
    $lineas = [
        [0, 1, 2], [3, 4, 5], [6, 7, 8],
        [0, 3, 6], [1, 4, 7], [2, 5, 8],
        [0, 4, 8], [2, 4, 6],
    ];
    foreach ($lineas as $l) {
        [$a, $b, $c] = $l;
        if ($m[$a] !== '' && $m[$a] === $m[$b] && $m[$a] === $m[$c]) {
            return ['ganador' => $m[$a], 'linea' => $l];
        }
    }
    return null;
}

function minimax(array $tablero, int $prof, bool $esMax, string $fichaIa, string $fichaHum): int {
    $eval = evaluarTablero($tablero);
    if ($eval !== null) return $eval['ganador'] === $fichaIa ? (10 - $prof) : ($prof - 10);
    if (!in_array('', $tablero, true)) return 0;

    if ($esMax) {
        $mejor = -100;
        for ($i = 0; $i < 9; $i++) {
            if ($tablero[$i] === '') {
                $tablero[$i] = $fichaIa;
                $mejor = max($mejor, minimax($tablero, $prof + 1, false, $fichaIa, $fichaHum));
                $tablero[$i] = '';
            }
        }
        return $mejor;
    }

    $mejor = 100;
    for ($i = 0; $i < 9; $i++) {
        if ($tablero[$i] === '') {
            $tablero[$i] = $fichaHum;
            $mejor = min($mejor, minimax($tablero, $prof + 1, true, $fichaIa, $fichaHum));
            $tablero[$i] = '';
        }
    }
    return $mejor;
}

function calcularJugadaIA(array $tablero, string $dificultad, string $fichaIa = 'O'): int {
    $fichaIa = $fichaIa === 'X' ? 'X' : 'O';
    $fichaHum = $fichaIa === 'X' ? 'O' : 'X';
    $libres = [];
    for ($i = 0; $i < 9; $i++) {
        if ($tablero[$i] === '') $libres[] = $i;
    }
    if (empty($libres)) return -1;
    if (count($libres) === 9) {
        $aperturas = [4, 0, 2, 6, 8];
        return $aperturas[array_rand($aperturas)];
    }
    if ($dificultad === 'normal' && random_int(1, 100) <= 45) {
        return $libres[array_rand($libres)];
    }

    $mejorPuntaje = -100;
    $mejorMov = $libres[0];
    foreach ($libres as $idx) {
        $tablero[$idx] = $fichaIa;
        $puntaje = minimax($tablero, 0, false, $fichaIa, $fichaHum);
        $tablero[$idx] = '';
        if ($puntaje > $mejorPuntaje) {
            $mejorPuntaje = $puntaje;
            $mejorMov = $idx;
        }
    }
    return $mejorMov;
}

function fichaJ1PorRonda(int $ronda): string {
    return ($ronda % 2 === 1) ? 'X' : 'O';
}

function normalizarPalabraAhorcado(string $texto): string {
    $map = [
        'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U', 'Ü' => 'U',
        'á' => 'A', 'é' => 'E', 'í' => 'I', 'ó' => 'O', 'ú' => 'U', 'ü' => 'U',
        'ñ' => 'Ñ', 'Ñ' => 'Ñ',
    ];
    $upper = strtr(mb_strtoupper(trim($texto), 'UTF-8'), $map);
    return preg_replace('/[^A-ZÑ ]/u', '', $upper) ?? '';
}

function palabraAleatoriaAhorcado(): array {
    $banco = [
        ['CODIGO', 'Instrucciones que dan vida a un programa'],
        ['GALAXIA', 'Conjunto inmenso de estrellas, gas y polvo'],
        ['BRUJULA', 'Instrumento clásico para orientarse'],
        ['ECLIPSE', 'Alineación astronómica que oculta luz'],
        ['TORMENTA', 'Nubes cargadas, truenos y lluvia'],
        ['CASTILLO', 'Fortaleza medieval con murallas'],
        ['VOLCAN', 'Montaña con chimenea hacia el magma'],
        ['COMETA', 'Cuerpo helado con cola brillante al acercarse al Sol'],
    ];
    return $banco[array_rand($banco)];
}

function crearSala(PDO $pdo, string $juego = 'triqui', string $modo = 'decision', int $privada = 1): string {
    $juego = in_array($juego, JUEGOS_VALIDOS, true) ? $juego : 'triqui';
    $modo = in_array($modo, MODOS_VALIDOS, true) ? $modo : 'decision';
    $codigo = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

    $stmt = $pdo->prepare('
        INSERT INTO salas (
            codigo, juego, privada, modo, dificultad, puntos_x, puntos_o, empates,
            racha_juego, racha_quien, racha_num, apuesta, historial, casillas, marcas, tiempos, cola_x, cola_o,
            turno, ronda_triqui, triqui_inicia, triqui_ficha_j1, jugador_x_id, jugador_o_id, triqui_apodo1, triqui_apodo2,
            ganador, linea, empate, mensaje_final,
            ahorcado_palabra, ahorcado_pista, ahorcado_autor, ahorcado_autor_id, ahorcado_ganador, ahorcado_perdedor,
            ahorcado_letras, ahorcado_errores, ahorcado_estado, ahorcado_ganadas, ahorcado_perdidas,
            ppt_j1, ppt_j2, ppt_id1, ppt_id2, ppt_apodo1, ppt_apodo2, ppt_p1, ppt_p2, ppt_empates, ppt_resultado,
            dados_d1_a, dados_d1_b, dados_d2_a, dados_d2_b, dados_tirada1, dados_tirada2, dados_turno,
            dados_id1, dados_id2, dados_apodo1, dados_apodo2, dados_p1, dados_p2, dados_empates, dados_resultado,
            actualizado
        )
        VALUES (
            :c, :j, :priv, :m, "dificil", 0, 0, 0,
            "", "", 0, "", "[]", :cas, :mar, :tie, "[]", "[]",
            "J1", 1, "J1", "X", "", "", "", "",
            NULL, "[]", 0, NULL,
            "", "", "", "", "", "", "[]", 0, "esperando", 0, 0,
            "", "", "", "", "", "", 0, 0, 0, "",
            1, 1, 1, 1, 0, 0, "J1",
            "", "", "", "", 0, 0, 0, "",
            :act
        )
    ');
    $stmt->execute([
        'c' => $codigo,
        'j' => $juego,
        'priv' => $privada ? 1 : 0,
        'm' => $modo,
        'cas' => json_encode(casillasVacias(), JSON_UNESCAPED_UNICODE),
        'mar' => json_encode(array_fill(0, 9, '')),
        'tie' => json_encode(tiemposVacios()),
        'act' => time(),
    ]);
    return $codigo;
}

function construirEstadoSala(array $sala, int $ahora, string $uidActual = ''): array {
    $casillas = json_decode($sala['casillas'] ?? '[]', true);
    if (!is_array($casillas) || count($casillas) !== 9) $casillas = casillasVacias();
    $marcas = json_decode($sala['marcas'] ?? '[]', true);
    if (!is_array($marcas) || count($marcas) !== 9) $marcas = array_fill(0, 9, '');
    $tiempos = json_decode($sala['tiempos'] ?? '[]', true);
    if (!is_array($tiempos) || count($tiempos) !== 9) $tiempos = tiemposVacios();
    $linea = json_decode($sala['linea'] ?? '[]', true);
    if (!is_array($linea)) $linea = [];
    $historial = json_decode($sala['historial'] ?? '[]', true);
    if (!is_array($historial)) $historial = [];

    $juegoActivo = in_array($sala['juego'] ?? 'triqui', JUEGOS_VALIDOS, true) ? (string) $sala['juego'] : 'triqui';
    $modoActivo = in_array($sala['modo'] ?? 'decision', MODOS_VALIDOS, true) ? (string) $sala['modo'] : 'decision';
    $rachaJuego = (string) ($sala['racha_juego'] ?? '');
    $rachaQuien = (string) ($sala['racha_quien'] ?? '');
    $rachaNum = (int) ($sala['racha_num'] ?? 0);

    $jxId = (string) ($sala['jugador_x_id'] ?? '');
    $joId = (string) ($sala['jugador_o_id'] ?? '');
    $miRolTriqui = ($uidActual !== '' && $uidActual === $jxId) ? 'J1' : (($uidActual !== '' && $uidActual === $joId) ? 'J2' : '');

    $rondaT = max(1, (int) ($sala['ronda_triqui'] ?? 1));
    $fichaJ1 = (((string) ($sala['triqui_ficha_j1'] ?? '')) === 'O') ? 'O' : 'X';
    $fichaJ2 = $fichaJ1 === 'X' ? 'O' : 'X';
    $apT1 = (string) ($sala['triqui_apodo1'] ?? '') ?: 'Jugador 1';
    $apT2 = $modoActivo === 'ia' ? 'IA' : ((string) ($sala['triqui_apodo2'] ?? '') ?: 'Jugador 2');

    $ahPalabra = (string) ($sala['ahorcado_palabra'] ?? '');
    $ahLetras = json_decode($sala['ahorcado_letras'] ?? '[]', true);
    if (!is_array($ahLetras)) $ahLetras = [];
    $ahEstado = (string) ($sala['ahorcado_estado'] ?? 'esperando');
    $ahAutorId = (string) ($sala['ahorcado_autor_id'] ?? '');
    $esAutorAh = ($uidActual !== '' && $ahAutorId !== '' && $uidActual === $ahAutorId);

    $ahDisplay = [];
    if ($ahPalabra !== '') {
        $len = mb_strlen($ahPalabra, 'UTF-8');
        for ($i = 0; $i < $len; $i++) {
            $ch = mb_substr($ahPalabra, $i, 1, 'UTF-8');
            if ($ch === ' ') $ahDisplay[] = ' ';
            elseif ($ahEstado === 'perdio' || $ahEstado === 'gano' || $esAutorAh || in_array($ch, $ahLetras, true)) $ahDisplay[] = $ch;
            else $ahDisplay[] = '_';
        }
    }

    $restantes = [];
    for ($i = 0; $i < 9; $i++) {
        $tsF = (int) ($tiempos[$i] ?? 0);
        $restantes[] = ($modoActivo === 'infinito' && $marcas[$i] !== '' && $tsF > 0)
            ? max(0, VIDA_INFINITO_SEG - ($ahora - $tsF))
            : null;
    }

    $pptId1 = (string) ($sala['ppt_id1'] ?? '');
    $pptId2 = (string) ($sala['ppt_id2'] ?? '');
    $miRolPpt = ($uidActual !== '' && $uidActual === $pptId1) ? 'J1' : (($uidActual !== '' && $uidActual === $pptId2) ? 'J2' : '');

    $dadosId1 = (string) ($sala['dados_id1'] ?? '');
    $dadosId2 = (string) ($sala['dados_id2'] ?? '');
    $miRolDados = ($uidActual !== '' && $uidActual === $dadosId1) ? 'J1' : (($uidActual !== '' && $uidActual === $dadosId2) ? 'J2' : '');

    return [
        'actualizado' => (int) ($sala['actualizado'] ?? $ahora),
        'juego' => $juegoActivo,
        'modo' => $modoActivo,
        'dificultad' => in_array((string) ($sala['dificultad'] ?? 'dificil'), DIFICULTADES_VALIDAS, true)
            ? (string) $sala['dificultad'] : 'dificil',
        'turno' => (string) ($sala['turno'] ?? 'J1'),
        'ronda_triqui' => $rondaT,
        'triqui_inicia' => (string) ($sala['triqui_inicia'] ?? 'J1'),
        'triqui_ficha_j1' => $fichaJ1,
        'triqui_ficha_j2' => $fichaJ2,
        'triqui_ap1' => $apT1,
        'triqui_ap2' => $apT2,
        'triqui_ocupado1' => $jxId !== '',
        'triqui_ocupado2' => $joId !== '' || $modoActivo === 'ia',
        'mi_rol_triqui' => $miRolTriqui,
        'puntos_x' => (int) ($sala['puntos_x'] ?? 0),
        'puntos_o' => (int) ($sala['puntos_o'] ?? 0),
        'empates' => (int) ($sala['empates'] ?? 0),
        'ganador' => $sala['ganador'],
        'linea' => $linea,
        'empate' => (int) ($sala['empate'] ?? 0),
        'mensaje_final' => $sala['mensaje_final'],
        'casillas' => $casillas,
        'marcas' => $marcas,
        'restantes' => $restantes,
        'apuesta' => (string) ($sala['apuesta'] ?? ''),
        'historial' => array_values(array_reverse($historial)),
        'racha' => ($rachaJuego === $juegoActivo && $rachaQuien !== '' && $rachaNum > 0)
            ? ['quien' => $rachaQuien, 'num' => $rachaNum]
            : null,
        'ahorcado' => [
            'palabra' => ($ahEstado === 'perdio' || $ahEstado === 'gano' || $esAutorAh) ? $ahPalabra : '',
            'display' => $ahDisplay,
            'pista' => (string) ($sala['ahorcado_pista'] ?? ''),
            'autor' => (string) ($sala['ahorcado_autor'] ?? ''),
            'es_autor' => $esAutorAh,
            'ganador' => (string) ($sala['ahorcado_ganador'] ?? ''),
            'perdedor' => (string) ($sala['ahorcado_perdedor'] ?? ''),
            'letras' => $ahLetras,
            'errores' => (int) ($sala['ahorcado_errores'] ?? 0),
            'estado' => $ahEstado,
            'ganadas' => (int) ($sala['ahorcado_ganadas'] ?? 0),
            'perdidas' => (int) ($sala['ahorcado_perdidas'] ?? 0),
        ],
        'ppt' => [
            'j1_eligio' => (string) ($sala['ppt_j1'] ?? '') !== '',
            'j2_eligio' => (string) ($sala['ppt_j2'] ?? '') !== '',
            'j1_jugada' => (string) ($sala['ppt_resultado'] ?? '') !== '' ? (string) ($sala['ppt_j1'] ?? '') : '',
            'j2_jugada' => (string) ($sala['ppt_resultado'] ?? '') !== '' ? (string) ($sala['ppt_j2'] ?? '') : '',
            'ap1' => (string) ($sala['ppt_apodo1'] ?? '') ?: 'Jugador 1',
            'ap2' => (string) ($sala['ppt_apodo2'] ?? '') ?: 'Jugador 2',
            'ocupado1' => $pptId1 !== '',
            'ocupado2' => $pptId2 !== '',
            'mi_rol' => $miRolPpt,
            'p1' => (int) ($sala['ppt_p1'] ?? 0),
            'p2' => (int) ($sala['ppt_p2'] ?? 0),
            'empates' => (int) ($sala['ppt_empates'] ?? 0),
            'resultado' => (string) ($sala['ppt_resultado'] ?? ''),
        ],
        'dados' => [
            'd1_a' => (int) ($sala['dados_d1_a'] ?? 1),
            'd1_b' => (int) ($sala['dados_d1_b'] ?? 1),
            'd2_a' => (int) ($sala['dados_d2_a'] ?? 1),
            'd2_b' => (int) ($sala['dados_d2_b'] ?? 1),
            'tirada1' => (int) ($sala['dados_tirada1'] ?? 0),
            'tirada2' => (int) ($sala['dados_tirada2'] ?? 0),
            'turno' => (string) ($sala['dados_turno'] ?? 'J1'),
            'ap1' => (string) ($sala['dados_apodo1'] ?? '') ?: 'Jugador 1',
            'ap2' => (string) ($sala['dados_apodo2'] ?? '') ?: 'Jugador 2',
            'mi_rol' => $miRolDados,
            'p1' => (int) ($sala['dados_p1'] ?? 0),
            'p2' => (int) ($sala['dados_p2'] ?? 0),
            'empates' => (int) ($sala['dados_empates'] ?? 0),
            'resultado' => (string) ($sala['dados_resultado'] ?? ''),
        ],
    ];
}

$pdo = abrirBaseDatos();
$serverUid = obtenerJugadorId();
$ahoraRequest = time();
$vistasMensuales = registrarYConsultarVistasMensuales($pdo, $serverUid, $ahoraRequest, true);

$esAjax = (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_GET['ajax']) && $_GET['ajax'] === '1');
$errorMsg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string) ($_POST['accion'] ?? '');
    $uidPost = limpiarJugadorId((string) ($_POST['uid'] ?? ''));
    $uid = $uidPost !== '' ? $uidPost : $serverUid;
    $apodo = limpiarApodo((string) ($_POST['apodo'] ?? ''));
    $codigoSalaPost = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['sala'] ?? ($_GET['sala'] ?? ''))));

    try {
        if ($accion === 'crear_sala') {
            $juegoIni = (string) ($_POST['juego_inicial'] ?? 'triqui');
            $modoIni = (string) ($_POST['modo_inicial'] ?? 'decision');
            iniciarTransaccionSegura($pdo);
            $nuevoCod = crearSala($pdo, $juegoIni, $modoIni, 1);
            $pdo->commit();
            header('Location: ?sala=' . urlencode($nuevoCod));
            exit;
        }

        if ($accion === 'entrar_codigo') {
            $codBuscado = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['codigo_ingreso'] ?? '')));
            if ($codBuscado === '') throw new RuntimeException('Escribe un código de sala válido.');
            $stmt = $pdo->prepare('SELECT codigo FROM salas WHERE codigo = :c');
            $stmt->execute(['c' => $codBuscado]);
            if (!$stmt->fetch()) throw new RuntimeException('No existe una sala con ese código.');
            header('Location: ?sala=' . urlencode($codBuscado));
            exit;
        }

        if ($codigoSalaPost !== '') {
            $ahora = time();
            iniciarTransaccionSegura($pdo);
            $stmt = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
            $stmt->execute(['c' => $codigoSalaPost]);
            $sala = $stmt->fetch();
            if (!$sala) {
                $pdo->rollBack();
                throw new RuntimeException('La sala solicitada no existe.');
            }

            $sala = sincronizarInfinitoSala($pdo, $sala, $ahora);
            $juegoAct = in_array($sala['juego'] ?? 'triqui', JUEGOS_VALIDOS, true) ? (string) $sala['juego'] : 'triqui';
            $modoAct = in_array($sala['modo'] ?? 'decision', MODOS_VALIDOS, true) ? (string) $sala['modo'] : 'decision';
            $hist = json_decode($sala['historial'] ?? '[]', true);
            if (!is_array($hist)) $hist = [];
            $rachaJ = (string) ($sala['racha_juego'] ?? '');
            $rachaQ = (string) ($sala['racha_quien'] ?? '');
            $rachaN = (int) ($sala['racha_num'] ?? 0);

            if ($accion === 'sincronizar_apodo') {
                if ($apodo === '') throw new RuntimeException('Escribe un apodo antes de aplicarlo.');
                $pdo->prepare('
                    UPDATE salas SET
                        triqui_apodo1 = CASE WHEN jugador_x_id = :u THEN :ap ELSE triqui_apodo1 END,
                        triqui_apodo2 = CASE WHEN jugador_o_id = :u THEN :ap ELSE triqui_apodo2 END,
                        ppt_apodo1 = CASE WHEN ppt_id1 = :u THEN :ap ELSE ppt_apodo1 END,
                        ppt_apodo2 = CASE WHEN ppt_id2 = :u THEN :ap ELSE ppt_apodo2 END,
                        dados_apodo1 = CASE WHEN dados_id1 = :u THEN :ap ELSE dados_apodo1 END,
                        dados_apodo2 = CASE WHEN dados_id2 = :u THEN :ap ELSE dados_apodo2 END,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'u' => $uid,
                    'ap' => $apodo,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'cambiar_juego') {
                $nuevoJuego = (string) ($_POST['juego'] ?? 'triqui');
                if (!in_array($nuevoJuego, JUEGOS_VALIDOS, true)) throw new RuntimeException('Juego no válido.');
                $pdo->prepare('UPDATE salas SET juego = :j, actualizado = :act WHERE codigo = :c')
                    ->execute(['j' => $nuevoJuego, 'act' => max($ahora, (int) $sala['actualizado'] + 1), 'c' => $codigoSalaPost]);
                $pdo->commit();
            } elseif ($accion === 'guardar_apuesta') {
                $apuestaTexto = mb_substr(trim((string) ($_POST['apuesta'] ?? '')), 0, 120);
                $pdo->prepare('UPDATE salas SET apuesta = :ap, actualizado = :act WHERE codigo = :c')
                    ->execute(['ap' => $apuestaTexto, 'act' => max($ahora, (int) $sala['actualizado'] + 1), 'c' => $codigoSalaPost]);
                $pdo->commit();
            } elseif ($accion === 'cambiar_modo') {
                $nuevoModo = (string) ($_POST['modo'] ?? 'decision');
                if (!in_array($nuevoModo, MODOS_VALIDOS, true)) throw new RuntimeException('Modo no válido.');
                $pdo->prepare('
                    UPDATE salas
                    SET modo = :m, casillas = :cas, marcas = :mar, tiempos = :tie,
                        cola_x = "[]", cola_o = "[]", turno = "J1", ronda_triqui = 1, triqui_inicia = "J1", triqui_ficha_j1 = "X",
                        jugador_x_id = "", jugador_o_id = "", triqui_apodo1 = "", triqui_apodo2 = "",
                        ganador = NULL, linea = "[]", empate = 0, mensaje_final = NULL, actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'm' => $nuevoModo,
                    'cas' => json_encode(casillasVacias()),
                    'mar' => json_encode(array_fill(0, 9, '')),
                    'tie' => json_encode(tiemposVacios()),
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'cambiar_dificultad') {
                $nuevaDif = (string) ($_POST['dificultad'] ?? 'dificil');
                if (!in_array($nuevaDif, DIFICULTADES_VALIDAS, true)) throw new RuntimeException('Dificultad no válida.');
                $pdo->prepare('UPDATE salas SET dificultad = :d, actualizado = :act WHERE codigo = :c')
                    ->execute(['d' => $nuevaDif, 'act' => max($ahora, (int) $sala['actualizado'] + 1), 'c' => $codigoSalaPost]);
                $pdo->commit();
            } elseif ($accion === 'jugar_triqui') {
                if ($sala['ganador'] !== null || (int) $sala['empate'] === 1) {
                    throw new RuntimeException('La ronda ya terminó. Inicia la siguiente ronda.');
                }
                $idx = (int) ($_POST['celda'] ?? -1);
                if ($idx < 0 || $idx > 8) throw new RuntimeException('Casilla inválida.');

                $casillas = json_decode($sala['casillas'] ?? '[]', true);
                $marcas = json_decode($sala['marcas'] ?? '[]', true);
                $tiempos = json_decode($sala['tiempos'] ?? '[]', true);
                $colaX = json_decode($sala['cola_x'] ?? '[]', true);
                $colaO = json_decode($sala['cola_o'] ?? '[]', true);
                if (!is_array($casillas) || count($casillas) !== 9) $casillas = casillasVacias();
                if (!is_array($marcas) || count($marcas) !== 9) $marcas = array_fill(0, 9, '');
                if (!is_array($tiempos) || count($tiempos) !== 9) $tiempos = tiemposVacios();
                if (!is_array($colaX)) $colaX = [];
                if (!is_array($colaO)) $colaO = [];

                if ($marcas[$idx] !== '') throw new RuntimeException('Esa casilla ya está ocupada.');

                $turnoRol = (string) ($sala['turno'] ?? 'J1');
                if ($turnoRol !== 'J1' && $turnoRol !== 'J2') $turnoRol = 'J1';

                $j1Uid = (string) ($sala['jugador_x_id'] ?? '');
                $j2Uid = (string) ($sala['jugador_o_id'] ?? '');
                $apT1 = (string) ($sala['triqui_apodo1'] ?? '');
                $apT2 = (string) ($sala['triqui_apodo2'] ?? '');

                $rondaT = max(1, (int) ($sala['ronda_triqui'] ?? 1));
                $fichaJ1 = fichaJ1PorRonda($rondaT);
                $fichaJ2 = $fichaJ1 === 'X' ? 'O' : 'X';

                if ($modoAct === 'ia') {
                    if ($turnoRol !== 'J1') throw new RuntimeException('Espera el turno de la IA (J2).');
                    if ($j1Uid === '') $j1Uid = $uid;
                    elseif ($uid !== $j1Uid) throw new RuntimeException('El puesto J1 de esta partida ya está ocupado por otro jugador.');
                    if ($apodo !== '') $apT1 = $apodo;
                } else {
                    if ($turnoRol === 'J1') {
                        if ($j1Uid === '') {
                            if ($j2Uid !== '' && $uid === $j2Uid) {
                                throw new RuntimeException('Ya eres J2 en esta sala; no puedes jugar el turno de J1.');
                            }
                            $j1Uid = $uid;
                        } elseif ($uid !== $j1Uid) {
                            throw new RuntimeException('Es el turno de J1; tú no puedes jugar por el otro jugador.');
                        }
                        if ($apodo !== '') $apT1 = $apodo;
                    } else {
                        if ($j2Uid === '') {
                            if ($j1Uid !== '' && $uid === $j1Uid) {
                                throw new RuntimeException('Ya pusiste tu ficha como J1; espera a que entre otro jugador como J2.');
                            }
                            $j2Uid = $uid;
                        } elseif ($uid !== $j2Uid) {
                            throw new RuntimeException('Es el turno de J2; tú no puedes jugar por el otro jugador.');
                        }
                        if ($apodo !== '') $apT2 = $apodo;
                    }
                }

                $fichaActual = ($turnoRol === 'J1') ? $fichaJ1 : $fichaJ2;

                $marcas[$idx] = $fichaActual;
                $casillas[$idx] = $fichaActual;
                $tiempos[$idx] = $ahora;
                if ($fichaActual === 'X') $colaX[] = $idx;
                else $colaO[] = $idx;

                $nombreJ1 = $apT1 !== '' ? $apT1 : 'Jugador 1';
                $nombreJ2 = $modoAct === 'ia' ? 'IA' : ($apT2 !== '' ? $apT2 : 'Jugador 2');

                $eval = evaluarTablero($marcas);
                $ganador = null;
                $linea = $eval['linea'] ?? [];
                $empate = 0;
                $mensajeFinal = null;
                $ptsJ1 = (int) $sala['puntos_x'];
                $ptsJ2 = (int) $sala['puntos_o'];
                $empatesTot = (int) $sala['empates'];

                if ($eval !== null) {
                    $ganador = $turnoRol;
                    $nombreGan = ($ganador === 'J1') ? $nombreJ1 : $nombreJ2;
                    if ($ganador === 'J1') $ptsJ1 += PUNTOS_VICTORIA_TRIQUI;
                    else $ptsJ2 += PUNTOS_VICTORIA_TRIQUI;
                    if ($modoAct !== 'ia') sumarPuntosSemana($pdo, $nombreGan, PUNTOS_VICTORIA_TRIQUI);
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'triqui', $nombreGan);
                    $hist = agregarHistorial($hist, "Triqui (R{$rondaT}): ganó {$nombreGan} ({$fichaActual})");
                    $mensajeFinal = "¡Ganó {$nombreGan} ({$fichaActual}) en ronda {$rondaT}! +" . PUNTOS_VICTORIA_TRIQUI . ' pts';
                } elseif (!in_array('', $marcas, true) && $modoAct !== 'infinito') {
                    $empate = 1;
                    $empatesTot++;
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'triqui', '');
                    $hist = agregarHistorial($hist, "Triqui (R{$rondaT}): empate en el tablero");
                    $mensajeFinal = 'Empate en la ronda.';
                } else {
                    $turnoRol = ($turnoRol === 'J1') ? 'J2' : 'J1';
                    if ($modoAct === 'ia' && $turnoRol === 'J2') {
                        $iaIdx = calcularJugadaIA($marcas, (string) ($sala['dificultad'] ?? 'dificil'), $fichaJ2);
                        if ($iaIdx >= 0 && $marcas[$iaIdx] === '') {
                            $marcas[$iaIdx] = $fichaJ2;
                            $casillas[$iaIdx] = $fichaJ2;
                            $tiempos[$iaIdx] = $ahora;
                            if ($fichaJ2 === 'X') $colaX[] = $iaIdx;
                            else $colaO[] = $iaIdx;

                            $evalIa = evaluarTablero($marcas);
                            if ($evalIa !== null) {
                                $ganador = 'J2';
                                $linea = $evalIa['linea'];
                                $ptsJ2 += PUNTOS_VICTORIA_TRIQUI;
                                [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'triqui', 'IA (J2)');
                                $hist = agregarHistorial($hist, "Triqui (R{$rondaT}): ganó la IA ({$fichaJ2})");
                                $mensajeFinal = "La IA ({$fichaJ2}) ganó la ronda.";
                            } elseif (!in_array('', $marcas, true)) {
                                $empate = 1;
                                $empatesTot++;
                                $mensajeFinal = 'Empate contra la IA.';
                            } else {
                                $turnoRol = 'J1';
                            }
                        }
                    }
                }

                $pdo->prepare('
                    UPDATE salas
                    SET casillas = :cas, marcas = :mar, tiempos = :tie, cola_x = :cx, cola_o = :co,
                        turno = :tur, triqui_ficha_j1 = :fj1, jugador_x_id = :jx, jugador_o_id = :jo,
                        triqui_apodo1 = :ap1, triqui_apodo2 = :ap2,
                        ganador = :gan, linea = :lin, empate = :emp, mensaje_final = :msg,
                        puntos_x = :px, puntos_o = :po, empates = :empt,
                        racha_juego = :rj, racha_quien = :rq, racha_num = :rn,
                        historial = :hist, actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'cas' => json_encode($casillas, JSON_UNESCAPED_UNICODE),
                    'mar' => json_encode($marcas),
                    'tie' => json_encode($tiempos),
                    'cx' => json_encode(array_values($colaX)),
                    'co' => json_encode(array_values($colaO)),
                    'tur' => $turnoRol,
                    'fj1' => $fichaJ1,
                    'jx' => $j1Uid,
                    'jo' => $j2Uid,
                    'ap1' => $apT1,
                    'ap2' => $apT2,
                    'gan' => $ganador,
                    'lin' => json_encode($linea),
                    'emp' => $empate,
                    'msg' => $mensajeFinal,
                    'px' => $ptsJ1,
                    'po' => $ptsJ2,
                    'empt' => $empatesTot,
                    'rj' => $rachaJ,
                    'rq' => $rachaQ,
                    'rn' => $rachaN,
                    'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE),
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'reiniciar_triqui' || $accion === 'liberar_triqui') {
                $liberar = ($accion === 'liberar_triqui');
                $nuevaRonda = $liberar ? 1 : (max(1, (int) ($sala['ronda_triqui'] ?? 1)) + 1);
                $fichaJ1Sig = fichaJ1PorRonda($nuevaRonda);
                $fichaJ2Sig = $fichaJ1Sig === 'X' ? 'O' : 'X';
                $nuevoInicia = ($fichaJ1Sig === 'X') ? 'J1' : 'J2';

                $casNueva = casillasVacias();
                $marNueva = array_fill(0, 9, '');
                $tieNueva = tiemposVacios();
                $colaXNueva = [];
                $colaONueva = [];
                $turnoSiguiente = $nuevoInicia;

                if ($modoAct === 'ia' && $nuevoInicia === 'J2') {
                    $iaApertura = calcularJugadaIA($marNueva, (string) ($sala['dificultad'] ?? 'dificil'), $fichaJ2Sig);
                    if ($iaApertura >= 0) {
                        $marNueva[$iaApertura] = $fichaJ2Sig;
                        $casNueva[$iaApertura] = $fichaJ2Sig;
                        $tieNueva[$iaApertura] = $ahora;
                        if ($fichaJ2Sig === 'X') $colaXNueva[] = $iaApertura;
                        else $colaONueva[] = $iaApertura;
                        $turnoSiguiente = 'J1';
                    }
                }

                $pdo->prepare('
                    UPDATE salas
                    SET casillas = :cas, marcas = :mar, tiempos = :tie, cola_x = :cx, cola_o = :co,
                        turno = :tur, ronda_triqui = :ron, triqui_inicia = :ini, triqui_ficha_j1 = :fj1,
                        jugador_x_id = CASE WHEN :lim = 1 THEN "" ELSE jugador_x_id END,
                        jugador_o_id = CASE WHEN :lim = 1 THEN "" ELSE jugador_o_id END,
                        triqui_apodo1 = CASE WHEN :lim = 1 THEN "" ELSE triqui_apodo1 END,
                        triqui_apodo2 = CASE WHEN :lim = 1 THEN "" ELSE triqui_apodo2 END,
                        ganador = NULL, linea = "[]", empate = 0, mensaje_final = NULL, actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'cas' => json_encode($casNueva),
                    'mar' => json_encode($marNueva),
                    'tie' => json_encode($tieNueva),
                    'cx' => json_encode($colaXNueva),
                    'co' => json_encode($colaONueva),
                    'tur' => $turnoSiguiente,
                    'ron' => $nuevaRonda,
                    'ini' => $nuevoInicia,
                    'fj1' => $fichaJ1Sig,
                    'lim' => $liberar ? 1 : 0,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'ahorcado_definir' || $accion === 'ahorcado_aleatoria') {
                if ($accion === 'ahorcado_aleatoria') {
                    [$palabra, $pista] = palabraAleatoriaAhorcado();
                } else {
                    $palabra = normalizarPalabraAhorcado((string) ($_POST['palabra'] ?? ''));
                    $pista = mb_substr(trim((string) ($_POST['pista'] ?? '')), 0, 80);
                    if (mb_strlen(str_replace(' ', '', $palabra), 'UTF-8') < 2) {
                        throw new RuntimeException('Ingresa una palabra de al menos 2 letras.');
                    }
                }
                $autorNom = $apodo !== '' ? $apodo : ($accion === 'ahorcado_aleatoria' ? 'Reto del Sistema' : 'Retador');
                $pdo->prepare('
                    UPDATE salas
                    SET ahorcado_palabra = :pal, ahorcado_pista = :pis, ahorcado_autor = :aut,
                        ahorcado_autor_id = :aid, ahorcado_ganador = "", ahorcado_perdedor = "",
                        ahorcado_letras = "[]", ahorcado_errores = 0, ahorcado_estado = "jugando",
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'pal' => $palabra,
                    'pis' => $pista,
                    'aut' => $autorNom,
                    'aid' => $accion === 'ahorcado_aleatoria' ? '' : $uid,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'ahorcado_letra') {
                if ((string) ($sala['ahorcado_estado'] ?? '') !== 'jugando') {
                    throw new RuntimeException('No hay una ronda activa de Ahorcado.');
                }
                $autorId = (string) ($sala['ahorcado_autor_id'] ?? '');
                if ($autorId !== '' && $uid !== '' && $uid === $autorId) {
                    throw new RuntimeException('Tú propusiste la palabra de esta ronda; otro jugador debe adivinarla.');
                }

                $letra = normalizarPalabraAhorcado((string) ($_POST['letra'] ?? ''));
                $letra = mb_substr(str_replace(' ', '', $letra), 0, 1, 'UTF-8');
                if ($letra === '') throw new RuntimeException('Elige una letra válida.');

                $palabra = (string) ($sala['ahorcado_palabra'] ?? '');
                $letras = json_decode($sala['ahorcado_letras'] ?? '[]', true);
                if (!is_array($letras)) $letras = [];
                if (in_array($letra, $letras, true)) throw new RuntimeException('Esa letra ya fue probada.');
                $letras[] = $letra;

                $errores = (int) ($sala['ahorcado_errores'] ?? 0);
                if (mb_strpos($palabra, $letra, 0, 'UTF-8') === false) $errores++;

                $completa = true;
                $len = mb_strlen($palabra, 'UTF-8');
                for ($i = 0; $i < $len; $i++) {
                    $ch = mb_substr($palabra, $i, 1, 'UTF-8');
                    if ($ch !== ' ' && !in_array($ch, $letras, true)) {
                        $completa = false;
                        break;
                    }
                }

                $estado = 'jugando';
                $ganadas = (int) ($sala['ahorcado_ganadas'] ?? 0);
                $perdidas = (int) ($sala['ahorcado_perdidas'] ?? 0);
                $ganadorAh = '';
                $perdedorAh = '';
                $jugadorNom = $apodo !== '' ? $apodo : 'Jugador';
                $autorNom = (string) ($sala['ahorcado_autor'] ?? 'Retador');

                if ($completa) {
                    $estado = 'gano';
                    $ganadas++;
                    $ganadorAh = $jugadorNom;
                    $perdedorAh = $autorNom;
                    sumarPuntosSemana($pdo, $jugadorNom, PUNTOS_VICTORIA_AHORCADO);
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ahorcado', $ganadorAh);
                    $hist = agregarHistorial($hist, "Ahorcado: {$ganadorAh} adivinó ({$palabra})");
                } elseif ($errores >= 6) {
                    $estado = 'perdio';
                    $perdidas++;
                    $ganadorAh = $autorNom;
                    $perdedorAh = $jugadorNom;
                    if ($autorId !== '') sumarPuntosSemana($pdo, $autorNom, PUNTOS_VICTORIA_AHORCADO);
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ahorcado', $ganadorAh);
                    $hist = agregarHistorial($hist, "Ahorcado: {$jugadorNom} falló en ({$palabra})");
                }

                $pdo->prepare('
                    UPDATE salas
                    SET ahorcado_letras = :let, ahorcado_errores = :err, ahorcado_estado = :est,
                        ahorcado_ganadas = :gan, ahorcado_perdidas = :per,
                        ahorcado_ganador = :gnom, ahorcado_perdedor = :pnom,
                        racha_juego = :rj, racha_quien = :rq, racha_num = :rn,
                        historial = :hist, actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'let' => json_encode(array_values($letras), JSON_UNESCAPED_UNICODE),
                    'err' => $errores,
                    'est' => $estado,
                    'gan' => $ganadas,
                    'per' => $perdidas,
                    'gnom' => $ganadorAh,
                    'pnom' => $perdedorAh,
                    'rj' => $rachaJ,
                    'rq' => $rachaQ,
                    'rn' => $rachaN,
                    'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE),
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'ppt_elegir') {
                $jugada = strtolower(trim((string) ($_POST['jugada'] ?? '')));
                if (!in_array($jugada, ['piedra', 'papel', 'tijera'], true)) {
                    throw new RuntimeException('Jugada de PPT no válida.');
                }

                $j1 = (string) ($sala['ppt_j1'] ?? '');
                $j2 = (string) ($sala['ppt_j2'] ?? '');
                $id1 = (string) ($sala['ppt_id1'] ?? '');
                $id2 = (string) ($sala['ppt_id2'] ?? '');
                $ap1 = (string) ($sala['ppt_apodo1'] ?? '');
                $ap2 = (string) ($sala['ppt_apodo2'] ?? '');
                $nombreActual = $apodo !== '' ? $apodo : '';

                if ($id1 === '') {
                    if ($id2 !== '' && $uid === $id2) {
                        throw new RuntimeException('Ya eres J2 en esta ronda de PPT; no puedes elegir por J1.');
                    }
                    $id1 = $uid;
                    $ap1 = $nombreActual !== '' ? $nombreActual : 'Jugador 1';
                    $j1 = $jugada;
                } elseif ($id1 === $uid) {
                    if ($nombreActual !== '') $ap1 = $nombreActual;
                    if ($j1 !== '') throw new RuntimeException('Ya enviaste tu elección para esta ronda; espera al otro jugador.');
                    $j1 = $jugada;
                } elseif ($id2 === '') {
                    if ($uid === $id1) {
                        throw new RuntimeException('Ya elegiste como J1 en esta ronda; espera a otro jugador como J2.');
                    }
                    $id2 = $uid;
                    $ap2 = $nombreActual !== '' ? $nombreActual : 'Jugador 2';
                    $j2 = $jugada;
                } elseif ($id2 === $uid) {
                    if ($nombreActual !== '') $ap2 = $nombreActual;
                    if ($j2 !== '') throw new RuntimeException('Ya enviaste tu elección para esta ronda; espera al otro jugador.');
                    $j2 = $jugada;
                } else {
                    throw new RuntimeException('Los puestos J1 y J2 ya están ocupados en esta ronda.');
                }

                $p1 = (int) ($sala['ppt_p1'] ?? 0);
                $p2 = (int) ($sala['ppt_p2'] ?? 0);
                $empPpt = (int) ($sala['ppt_empates'] ?? 0);
                $resPpt = '';

                if ($j1 !== '' && $j2 !== '') {
                    $n1 = $ap1 !== '' ? $ap1 : 'Jugador 1';
                    $n2 = $ap2 !== '' ? $ap2 : 'Jugador 2';
                    if ($j1 === $j2) {
                        $empPpt++;
                        $resPpt = "Empate ({$j1} vs {$j2})";
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ppt', '');
                        $hist = agregarHistorial($hist, "PPT: empate entre {$n1} y {$n2}");
                    } elseif (
                        ($j1 === 'piedra' && $j2 === 'tijera') ||
                        ($j1 === 'tijera' && $j2 === 'papel') ||
                        ($j1 === 'papel' && $j2 === 'piedra')
                    ) {
                        $p1 += PUNTOS_VICTORIA_PPT;
                        sumarPuntosSemana($pdo, $n1, PUNTOS_VICTORIA_PPT);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ppt', $n1);
                        $resPpt = "Ganó {$n1} ({$j1} vence a {$j2})";
                        $hist = agregarHistorial($hist, "PPT: ganó {$n1} sobre {$n2}");
                    } else {
                        $p2 += PUNTOS_VICTORIA_PPT;
                        sumarPuntosSemana($pdo, $n2, PUNTOS_VICTORIA_PPT);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ppt', $n2);
                        $resPpt = "Ganó {$n2} ({$j2} vence a {$j1})";
                        $hist = agregarHistorial($hist, "PPT: ganó {$n2} sobre {$n1}");
                    }
                }

                $pdo->prepare('
                    UPDATE salas
                    SET ppt_j1 = :j1, ppt_j2 = :j2, ppt_id1 = :id1, ppt_id2 = :id2,
                        ppt_apodo1 = :ap1, ppt_apodo2 = :ap2, ppt_p1 = :p1, ppt_p2 = :p2,
                        ppt_empates = :emp, ppt_resultado = :res,
                        racha_juego = :rj, racha_quien = :rq, racha_num = :rn,
                        historial = :hist, actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'j1' => $j1,
                    'j2' => $j2,
                    'id1' => $id1,
                    'id2' => $id2,
                    'ap1' => $ap1,
                    'ap2' => $ap2,
                    'p1' => $p1,
                    'p2' => $p2,
                    'emp' => $empPpt,
                    'res' => $resPpt,
                    'rj' => $rachaJ,
                    'rq' => $rachaQ,
                    'rn' => $rachaN,
                    'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE),
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'ppt_siguiente_ronda' || $accion === 'ppt_limpiar') {
                $limpiarRoles = ($accion === 'ppt_limpiar');
                $pdo->prepare('
                    UPDATE salas
                    SET ppt_j1 = "", ppt_j2 = "", ppt_resultado = "",
                        ppt_id1 = CASE WHEN :lim = 1 THEN "" ELSE ppt_id1 END,
                        ppt_id2 = CASE WHEN :lim = 1 THEN "" ELSE ppt_id2 END,
                        ppt_apodo1 = CASE WHEN :lim = 1 THEN "" ELSE ppt_apodo1 END,
                        ppt_apodo2 = CASE WHEN :lim = 1 THEN "" ELSE ppt_apodo2 END,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'lim' => $limpiarRoles ? 1 : 0,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'dados_tirar') {
                $id1 = (string) ($sala['dados_id1'] ?? '');
                $id2 = (string) ($sala['dados_id2'] ?? '');
                $ap1 = (string) ($sala['dados_apodo1'] ?? '');
                $ap2 = (string) ($sala['dados_apodo2'] ?? '');
                $turnoD = (string) ($sala['dados_turno'] ?? 'J1');
                $d1A = (int) ($sala['dados_d1_a'] ?? 1);
                $d1B = (int) ($sala['dados_d1_b'] ?? 1);
                $d2A = (int) ($sala['dados_d2_a'] ?? 1);
                $d2B = (int) ($sala['dados_d2_b'] ?? 1);
                $t1 = (int) ($sala['dados_tirada1'] ?? 0);
                $t2 = (int) ($sala['dados_tirada2'] ?? 0);
                $nombreActual = $apodo !== '' ? $apodo : '';

                if ($turnoD === 'J1') {
                    if ($t1 > 0) throw new RuntimeException('Ya tiraste tus dados en esta ronda; espera al otro jugador.');
                    if ($id2 !== '' && $uid === $id2) {
                        throw new RuntimeException('Ya eres J2 en esta ronda de Dados; no puedes lanzar por J1.');
                    }
                    if ($id1 !== '' && $id1 !== $uid) {
                        throw new RuntimeException('Es el turno de J1; no puedes lanzar por el otro jugador.');
                    }
                    if ($id1 === '') $id1 = $uid;
                    if ($nombreActual !== '') $ap1 = $nombreActual;
                    $d1A = random_int(1, 6);
                    $d1B = random_int(1, 6);
                    $t1 = $d1A + $d1B;
                    $turnoD = 'J2';
                } else {
                    if ($t2 > 0) throw new RuntimeException('Ya tiraste tus dados en esta ronda; inicia la siguiente ronda.');
                    if ($id1 !== '' && $uid === $id1) {
                        throw new RuntimeException('Ya tiraste tus dados como J1; espera a otro jugador como J2.');
                    }
                    if ($id2 !== '' && $id2 !== $uid) {
                        throw new RuntimeException('Es el turno de J2; no puedes lanzar por el otro jugador.');
                    }
                    if ($id2 === '') $id2 = $uid;
                    if ($nombreActual !== '') $ap2 = $nombreActual;
                    $d2A = random_int(1, 6);
                    $d2B = random_int(1, 6);
                    $t2 = $d2A + $d2B;
                }

                $p1 = (int) ($sala['dados_p1'] ?? 0);
                $p2 = (int) ($sala['dados_p2'] ?? 0);
                $empD = (int) ($sala['dados_empates'] ?? 0);
                $resD = (string) ($sala['dados_resultado'] ?? '');

                if ($t1 > 0 && $t2 > 0) {
                    $n1 = $ap1 !== '' ? $ap1 : 'Jugador 1';
                    $n2 = $ap2 !== '' ? $ap2 : 'Jugador 2';
                    if ($t1 === $t2) {
                        $empD++;
                        $resD = "Empate en dados ({$t1} vs {$t2})";
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'dados', '');
                        $hist = agregarHistorial($hist, "Dados: empate {$t1} vs {$t2} ({$n1} y {$n2})");
                    } elseif ($t1 > $t2) {
                        $p1 += PUNTOS_VICTORIA_DADOS;
                        sumarPuntosSemana($pdo, $n1, PUNTOS_VICTORIA_DADOS);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'dados', $n1);
                        $resD = "Ganó {$n1} ({$t1} vs {$t2}) +" . PUNTOS_VICTORIA_DADOS . ' pts';
                        $hist = agregarHistorial($hist, "Dados: ganó {$n1} ({$t1} vs {$t2})");
                    } else {
                        $p2 += PUNTOS_VICTORIA_DADOS;
                        sumarPuntosSemana($pdo, $n2, PUNTOS_VICTORIA_DADOS);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'dados', $n2);
                        $resD = "Ganó {$n2} ({$t2} vs {$t1}) +" . PUNTOS_VICTORIA_DADOS . ' pts';
                        $hist = agregarHistorial($hist, "Dados: ganó {$n2} ({$t2} vs {$t1})");
                    }
                }

                $pdo->prepare('
                    UPDATE salas
                    SET dados_d1_a = :d1a, dados_d1_b = :d1b, dados_d2_a = :d2a, dados_d2_b = :d2b,
                        dados_tirada1 = :t1, dados_tirada2 = :t2, dados_turno = :tur,
                        dados_id1 = :id1, dados_id2 = :id2, dados_apodo1 = :ap1, dados_apodo2 = :ap2,
                        dados_p1 = :p1, dados_p2 = :p2, dados_empates = :emp, dados_resultado = :res,
                        racha_juego = :rj, racha_quien = :rq, racha_num = :rn,
                        historial = :hist, actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'd1a' => $d1A,
                    'd1b' => $d1B,
                    'd2a' => $d2A,
                    'd2b' => $d2B,
                    't1' => $t1,
                    't2' => $t2,
                    'tur' => $turnoD,
                    'id1' => $id1,
                    'id2' => $id2,
                    'ap1' => $ap1,
                    'ap2' => $ap2,
                    'p1' => $p1,
                    'p2' => $p2,
                    'emp' => $empD,
                    'res' => $resD,
                    'rj' => $rachaJ,
                    'rq' => $rachaQ,
                    'rn' => $rachaN,
                    'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE),
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'dados_siguiente_ronda' || $accion === 'dados_limpiar') {
                $limpiarRolesD = ($accion === 'dados_limpiar');
                $pdo->prepare('
                    UPDATE salas
                    SET dados_tirada1 = 0, dados_tirada2 = 0, dados_turno = "J1", dados_resultado = "",
                        dados_id1 = CASE WHEN :lim = 1 THEN "" ELSE dados_id1 END,
                        dados_id2 = CASE WHEN :lim = 1 THEN "" ELSE dados_id2 END,
                        dados_apodo1 = CASE WHEN :lim = 1 THEN "" ELSE dados_apodo1 END,
                        dados_apodo2 = CASE WHEN :lim = 1 THEN "" ELSE dados_apodo2 END,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'lim' => $limpiarRolesD ? 1 : 0,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } else {
                $pdo->rollBack();
                throw new RuntimeException('Acción no reconocida.');
            }

            if ($esAjax) {
                $stmtAct = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
                $stmtAct->execute(['c' => $codigoSalaPost]);
                $salaAct = $stmtAct->fetch();
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode([
                    'ok' => true,
                    'estado' => construirEstadoSala($salaAct, time(), $uid),
                    'ranking' => obtenerTop10Semana($pdo),
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            header('Location: ?sala=' . urlencode($codigoSalaPost) . '&juego=' . urlencode($juegoAct));
            exit;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        $errorMsg = $e->getMessage();
        if ($esAjax) {
            http_response_code(400);
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => $errorMsg], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
}

$codigoSala = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($_GET['sala'] ?? '')));
$mostrarInicio = ($codigoSala === '');
$salaActual = null;

if ($codigoSala !== '') {
    $stmt = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
    $stmt->execute(['c' => $codigoSala]);
    $salaActual = $stmt->fetch();
    if (!$salaActual) {
        $codigoSala = '';
        $mostrarInicio = true;
        $errorMsg = 'La sala no existe o el código es incorrecto.';
    } else {
        $salaActual = sincronizarInfinitoSala($pdo, $salaActual, time());
        if (isset($_GET['juego']) && in_array((string) $_GET['juego'], JUEGOS_VALIDOS, true) && (string) $_GET['juego'] !== (string) $salaActual['juego']) {
            $juegoForzado = (string) $_GET['juego'];
            $pdo->prepare('UPDATE salas SET juego = :j WHERE codigo = :c')
                ->execute(['j' => $juegoForzado, 'c' => $codigoSala]);
            $salaActual['juego'] = $juegoForzado;
        }
    }
}

if (isset($_GET['json']) && $_GET['json'] === '1' && $salaActual) {
    $uidQuery = limpiarJugadorId((string) ($_GET['uid'] ?? ''));
    $uidEfectivo = $uidQuery !== '' ? $uidQuery : $serverUid;
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'estado' => construirEstadoSala($salaActual, time(), $uidEfectivo),
        'ranking' => obtenerTop10Semana($pdo),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$top10Semanal = obtenerTop10Semana($pdo);
$estadoInicial = $salaActual ? construirEstadoSala($salaActual, time(), $serverUid) : null;
$juegoActivo = $estadoInicial['juego'] ?? 'triqui';
$temaDiario = obtenerTemaDiarioInicio($ahoraRequest);
$promoExterna = cargarPromoExterna();

function formatearComparativaMensual(array $v): string {
    $act = (int) ($v['actual'] ?? 0);
    $ant = (int) ($v['anterior'] ?? 0);
    $diff = (int) ($v['diferencia'] ?? 0);
    $pct = (float) ($v['porcentaje'] ?? 0);
    $tend = (string) ($v['tendencia'] ?? 'igual');
    $mesAct = (string) ($v['mes_actual'] ?? '');
    $mesAnt = (string) ($v['mes_anterior'] ?? '');

    if ($tend === 'subio') return "{$act} únicas ({$mesAct}) · +{$diff} (+{$pct}%) vs {$ant} en {$mesAnt}";
    if ($tend === 'bajo') return "{$act} únicas ({$mesAct}) · {$diff} ({$pct}%) vs {$ant} en {$mesAnt}";
    return "{$act} únicas ({$mesAct}) · Igual que {$mesAnt} ({$ant})";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $salaActual ? 'Sala ' . htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') . ' · Arena Multijugador' : 'Arena Multijugador' ?></title>
  <style>
    :root {
      --bg: #040711;
      --surface: rgba(13, 22, 41, 0.93);
      --surface-elevated: rgba(18, 30, 55, 0.97);
      --surface-tile: rgba(24, 39, 70, 0.95);
      --border: rgba(138, 174, 228, 0.24);
      --border-strong: rgba(56, 189, 248, 0.52);
      --txt: #f5f8fd;
      --muted: #9eb0cc;
      --cyan: #38bdf8;
      --indigo: #818cf8;
      --violet: #a855f7;
      --rose: #fb7185;
      --emerald: #22c55e;
      --amber: #f59e0b;
      --danger: #ef4444;
      --dia-a: <?= $mostrarInicio ? $temaDiario['a'] : 'rgba(56, 189, 248, 0.24)' ?>;
      --dia-b: <?= $mostrarInicio ? $temaDiario['b'] : 'rgba(129, 140, 248, 0.21)' ?>;
      --dia-c: <?= $mostrarInicio ? $temaDiario['c'] : 'rgba(34, 197, 94, 0.10)' ?>;
      --dia-acento: <?= $mostrarInicio ? $temaDiario['acento'] : '#38bdf8' ?>;
    }
    * { box-sizing: border-box; }
    @keyframes popIn {
      0% { opacity: 0; transform: scale(0.86); }
      100% { opacity: 1; transform: scale(1); }
    }
    @keyframes vueloMosquita {
      0% { transform: translate(0px, 0px) rotate(6deg); }
      25% { transform: translate(42px, -24px) rotate(-8deg); }
      50% { transform: translate(86px, 8px) rotate(10deg); }
      75% { transform: translate(34px, 26px) rotate(-6deg); }
      100% { transform: translate(0px, 0px) rotate(6deg); }
    }
    @keyframes caminataBicho {
      0% { transform: translateX(0px) scaleX(1); }
      45% { transform: translateX(64px) scaleX(1); }
      50% { transform: translateX(64px) scaleX(-1); }
      95% { transform: translateX(0px) scaleX(-1); }
      100% { transform: translateX(0px) scaleX(1); }
    }
    body {
      margin: 0;
      font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
      color: var(--txt);
      min-height: 100vh;
      overflow-x: hidden;
      background-color: var(--bg);
      background-image:
        radial-gradient(circle at 12% 8%, var(--dia-a), transparent 38%),
        radial-gradient(circle at 88% 12%, var(--dia-b), transparent 40%),
        radial-gradient(circle at 52% 94%, var(--dia-c), transparent 46%),
        linear-gradient(to right, rgba(148, 163, 184, 0.045) 1px, transparent 1px),
        linear-gradient(to bottom, rgba(148, 163, 184, 0.045) 1px, transparent 1px),
        linear-gradient(180deg, #090f1f 0%, #060a14 58%, #04070e 100%);
      background-size: auto, auto, auto, 36px 36px, 36px 36px, auto;
    }
    .bichos-capa {
      position: fixed;
      inset: 0;
      pointer-events: none;
      z-index: 2;
      overflow: hidden;
    }
    .mosquita {
      position: fixed;
      top: 118px;
      right: 12%;
      width: 26px;
      height: 22px;
      animation: vueloMosquita 9.5s ease-in-out infinite;
      filter: drop-shadow(0 0 8px rgba(250, 204, 21, 0.45));
    }
    .escarabajo {
      position: fixed;
      bottom: 24px;
      left: 7%;
      width: 28px;
      height: 18px;
      animation: caminataBicho 14s linear infinite;
      filter: drop-shadow(0 0 8px rgba(56, 189, 248, 0.35));
    }

    .wrap { max-width: 1180px; margin: 0 auto; padding: 24px 16px 64px; position: relative; z-index: 3; }
    .topbar {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
      padding: 15px 22px;
      background: var(--surface-elevated);
      border: 1px solid var(--border);
      border-top: 2px solid var(--dia-acento);
      box-shadow: 0 16px 36px rgba(0, 0, 0, 0.46);
      border-radius: 20px; margin-bottom: 22px;
    }
    .brand-group { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .brand-mark {
      width: 38px; height: 38px; border-radius: 12px;
      background: linear-gradient(135deg, var(--dia-acento), var(--indigo));
      color: #050a14; font-weight: 900; font-size: 0.98rem;
      display: inline-flex; align-items: center; justify-content: center;
      box-shadow: 0 6px 18px rgba(56, 189, 248, 0.25);
    }
    .brand-title { font-size: 1.24rem; font-weight: 800; letter-spacing: -0.01em; }
    .pill-creator {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(56, 189, 248, 0.14); border: 1px solid rgba(56, 189, 248, 0.36);
      color: #bae6fd; padding: 5px 12px; border-radius: 999px; font-size: 0.82rem; font-weight: 700;
    }
    .pill-tema-dia {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(245, 158, 11, 0.14); border: 1px solid rgba(245, 158, 11, 0.36);
      color: #fde68a; padding: 5px 12px; border-radius: 999px; font-size: 0.78rem; font-weight: 700;
    }
    .pill-vistas {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(34, 197, 94, 0.14); border: 1px solid rgba(34, 197, 94, 0.36);
      color: #bbf7d0; padding: 5px 12px; border-radius: 999px; font-size: 0.8rem; font-weight: 600;
    }
    .sync-dot {
      display: inline-flex; align-items: center; gap: 6px;
      background: rgba(148, 163, 184, 0.12); border: 1px solid var(--border);
      color: var(--muted); padding: 5px 10px; border-radius: 999px; font-size: 0.78rem; font-weight: 700;
    }
    .sync-dot::before {
      content: ""; width: 7px; height: 7px; border-radius: 50%; background: var(--emerald);
    }

    .grid-main { display: grid; grid-template-columns: 1.55fr 1fr; gap: 22px; align-items: start; }
    @media (max-width: 880px) { .grid-main { grid-template-columns: 1fr; } }

    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      box-shadow: 0 14px 32px rgba(0, 0, 0, 0.38);
      border-radius: 22px;
      padding: 22px;
      position: relative;
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }
    .card + .card { margin-top: 18px; }

    /* Identidad visual por juego */
    .card.tema-triqui {
      border-top: 3px solid var(--cyan);
      box-shadow: 0 16px 36px rgba(56, 189, 248, 0.12);
    }
    .card.tema-ahorcado {
      border-top: 3px solid var(--amber);
      box-shadow: 0 16px 36px rgba(245, 158, 11, 0.12);
    }
    .card.tema-ppt {
      border-top: 3px solid var(--violet);
      box-shadow: 0 16px 36px rgba(168, 85, 247, 0.13);
    }
    .card.tema-dados {
      border-top: 3px solid var(--emerald);
      box-shadow: 0 16px 36px rgba(34, 197, 94, 0.12);
    }

    .card-header {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
      margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px solid var(--border);
    }
    .subpanel {
      background: rgba(9, 16, 32, 0.74);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 15px;
    }
    .subpanel + .subpanel { margin-top: 12px; }

    .promo-box {
      margin-top: 18px;
      background: linear-gradient(135deg, rgba(56, 189, 248, 0.14), rgba(168, 85, 247, 0.11), rgba(245, 158, 11, 0.12));
      border: 1px solid rgba(56, 189, 248, 0.42);
      border-left: 4px solid var(--dia-acento);
      border-radius: 18px;
      padding: 16px 18px;
    }
    .promo-fila {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
      margin-top: 6px;
    }
    .ad-tag {
      display: inline-block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;
      color: #e0f2fe; background: rgba(56, 189, 248, 0.22); border: 1px solid rgba(56, 189, 248, 0.40);
      border-radius: 999px; padding: 3px 10px; margin-bottom: 6px;
    }

    .ads-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
      gap: 14px;
      margin-top: 12px;
    }
    .ad-media-card {
      background: #080e1d;
      border: 1px solid rgba(129, 140, 248, 0.34);
      border-radius: 16px;
      padding: 10px;
      overflow: hidden;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .ad-media-card img,
    .ad-media-card video {
      width: 100%;
      height: auto;
      max-height: 360px;
      border-radius: 11px;
      object-fit: contain;
      display: block;
    }

    .juegos-pizarra {
      display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px;
    }
    @media (max-width: 600px) { .juegos-pizarra { grid-template-columns: 1fr; } }
    .juego-chip-card {
      background: var(--surface-tile); border: 1px solid var(--border); border-radius: 14px; padding: 11px 13px;
    }
    .juego-chip-card.c-triqui { border-left: 3px solid var(--cyan); }
    .juego-chip-card.c-ahorcado { border-left: 3px solid var(--amber); }
    .juego-chip-card.c-ppt { border-left: 3px solid var(--violet); }
    .juego-chip-card.c-dados { border-left: 3px solid var(--emerald); }
    .juego-chip-card strong { display: block; font-size: 0.9rem; margin-bottom: 2px; }
    .juego-chip-card span { font-size: 0.8rem; color: var(--muted); }

    h1, h2, h3 { margin: 0 0 8px; }
    h1 { font-size: 1.45rem; letter-spacing: -0.01em; }
    h2 { font-size: 1.08rem; letter-spacing: -0.01em; }
    .muted { color: var(--muted); font-size: 0.9rem; line-height: 1.45; }
    .row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .input, select {
      background: var(--surface-tile); color: var(--txt); border: 1px solid var(--border);
      border-radius: 12px; padding: 10px 14px; font-size: 0.92rem; outline: none;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .input:focus, select:focus { border-color: var(--dia-acento); box-shadow: 0 0 0 3px rgba(56, 189, 248, 0.15); }
    .btn {
      border: 1px solid transparent; border-radius: 12px; padding: 10px 15px; font-size: 0.9rem;
      font-weight: 700; cursor: pointer; color: var(--txt); background: var(--surface-tile);
      text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      transition: transform 0.12s ease, filter 0.15s ease, border-color 0.15s ease;
    }
    .btn:hover:not(:disabled) { filter: brightness(1.09); border-color: rgba(255, 255, 255, 0.16); }
    .btn:active:not(:disabled) { transform: translateY(1px); }
    .btn:disabled { opacity: 0.42; cursor: not-allowed; }
    .btn-primary { background: linear-gradient(135deg, #0284c7, #4f46e5); }
    .btn-ok { background: linear-gradient(135deg, #16a34a, #059669); }
    .btn-amber { background: linear-gradient(135deg, #d97706, #b45309); }
    .btn-violet { background: linear-gradient(135deg, #7e22ce, #db2777); }
    .btn-sec { background: var(--surface-tile); border-color: var(--border); }
    .btn-danger { background: rgba(239, 68, 68, 0.16); border-color: rgba(239, 68, 68, 0.45); color: #fecaca; }

    .alert-err {
      background: rgba(239, 68, 68, 0.16); border: 1px solid rgba(239, 68, 68, 0.5);
      border-left: 4px solid var(--danger);
      color: #fecaca; padding: 12px 16px; border-radius: 14px; margin-bottom: 16px; font-size: 0.92rem;
      animation: popIn 0.16s ease;
    }
    .banner-estado {
      background: rgba(34, 197, 94, 0.14); border: 1px solid rgba(34, 197, 94, 0.45);
      border-left: 4px solid var(--emerald);
      color: #dcfce7; border-radius: 14px; padding: 12px 16px; margin-bottom: 14px; font-weight: 700;
      animation: popIn 0.2s ease;
    }
    .aviso-turno {
      background: rgba(56, 189, 248, 0.09); border: 1px solid var(--border);
      border-radius: 12px; padding: 9px 13px; margin-bottom: 12px; font-size: 0.88rem; color: #dbeafe;
    }
    .scoreboard { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 16px; }
    .score-box {
      background: var(--surface-tile); border: 1px solid var(--border); border-radius: 15px; padding: 12px; text-align: center;
    }
    .score-box.j1 { border-top: 3px solid var(--cyan); }
    .score-box.j2 { border-top: 3px solid var(--rose); }
    .score-box.emp { border-top: 3px solid var(--emerald); }
    .score-box .lbl { font-size: 0.75rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .score-box .val { font-size: 1.5rem; font-weight: 900; margin-top: 4px; }

    .roles-bar { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px; }
    .rol-card {
      background: var(--surface-tile); border: 1px solid var(--border); border-radius: 14px; padding: 11px 14px;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .rol-card.activo { border-color: var(--cyan); }
    .rol-card.turno-ahora {
      border-color: var(--emerald);
      background: rgba(34, 197, 94, 0.11);
      box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.25);
    }

    /* Triqui */
    .triqui-grid {
      display: grid; grid-template-columns: repeat(3, 1fr); gap: 11px;
      max-width: 368px; margin: 16px auto; padding: 13px;
      background: linear-gradient(160deg, rgba(14, 27, 52, 0.88), rgba(9, 15, 29, 0.88));
      border: 1px solid rgba(56, 189, 248, 0.35); border-radius: 22px;
    }
    .celda-t {
      aspect-ratio: 1 / 1; border-radius: 15px; border: 1px solid rgba(125, 211, 252, 0.24);
      background: var(--surface-tile); color: var(--txt); font-size: 2.25rem; font-weight: 900;
      cursor: pointer; position: relative; display: flex; align-items: center; justify-content: center;
      transition: border-color 0.15s ease, transform 0.12s ease, background 0.15s ease;
    }
    .celda-t:hover:not(:disabled) { border-color: var(--cyan); background: rgba(29, 52, 92, 0.96); }
    .celda-t:disabled { cursor: default; }
    .celda-t.ficha-x { color: var(--cyan); animation: popIn 0.18s ease; }
    .celda-t.ficha-o { color: var(--rose); animation: popIn 0.18s ease; }
    .celda-t.ganadora { border-color: var(--emerald); background: rgba(34, 197, 94, 0.20); box-shadow: inset 0 0 14px rgba(34, 197, 94, 0.24); }
    .ttl-chip { position: absolute; bottom: 6px; right: 9px; font-size: 0.72rem; font-weight: 800; color: var(--amber); }
    .ttl-chip.urgente { color: var(--rose); }

    /* Ahorcado */
    .ahorcado-stage {
      display: flex; flex-wrap: wrap; align-items: center; gap: 16px;
      background: linear-gradient(150deg, rgba(36, 26, 12, 0.72), rgba(18, 28, 48, 0.92));
      border: 1px solid rgba(245, 158, 11, 0.34); border-radius: 16px; padding: 15px; margin: 12px 0;
    }
    .ahorcado-svg-wrap {
      width: 140px; height: 155px; background: #090c14; border: 1px solid rgba(245, 158, 11, 0.28);
      border-radius: 13px; display: flex; align-items: center; justify-content: center;
    }
    .ahorcado-body-part {
      stroke: var(--rose); stroke-width: 3.5; stroke-linecap: round; fill: none; display: none;
    }
    .ahorcado-body-part.visible { display: inline; animation: popIn 0.2s ease; }
    .palabra-slots { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0 6px; font-size: 1.5rem; font-weight: 800; }
    .slot-let {
      min-width: 34px; height: 44px; border-bottom: 3px solid var(--amber);
      display: inline-flex; align-items: center; justify-content: center;
      background: rgba(13, 20, 34, 0.88); border-radius: 8px 8px 0 0; padding: 0 6px;
      animation: popIn 0.18s ease;
    }
    .letras-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(38px, 1fr)); gap: 6px; margin-top: 10px; }
    .btn-letra {
      padding: 8px 0; border-radius: 9px; border: 1px solid rgba(245, 158, 11, 0.24);
      background: var(--surface-tile); color: var(--txt); font-weight: 700; cursor: pointer;
    }
    .btn-letra:hover:not(:disabled) { border-color: var(--amber); }
    .btn-letra.acierto { border-color: var(--emerald); color: #86efac; background: rgba(34, 197, 94, 0.14); }
    .btn-letra.fallo { border-color: var(--rose); color: #fda4af; background: rgba(251, 113, 133, 0.14); }
    .btn-letra:disabled { opacity: 0.45; cursor: not-allowed; }

    /* PPT */
    .ppt-btns { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 14px 0; }
    .btn-ppt {
      padding: 18px 10px; border-radius: 16px; border: 1px solid rgba(168, 85, 247, 0.34);
      background: linear-gradient(160deg, rgba(42, 22, 68, 0.78), rgba(24, 39, 70, 0.95));
      color: var(--txt); font-size: 1rem; font-weight: 800; cursor: pointer;
      transition: border-color 0.15s ease, transform 0.12s ease;
    }
    .btn-ppt:hover:not(:disabled) { border-color: var(--violet); transform: translateY(-1px); }
    .btn-ppt:disabled { opacity: 0.42; cursor: not-allowed; }

    /* Dados */
    .dados-arena {
      display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0;
    }
    @media (max-width: 600px) { .dados-arena { grid-template-columns: 1fr; } }
    .dado-panel {
      background: linear-gradient(160deg, rgba(12, 42, 36, 0.68), rgba(24, 39, 70, 0.95));
      border: 1px solid rgba(34, 197, 94, 0.30); border-radius: 16px; padding: 14px; text-align: center;
      transition: border-color 0.15s ease;
    }
    .dado-panel.turno-ahora { border-color: var(--emerald); box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.25); }
    .dados-par { display: flex; justify-content: center; gap: 10px; margin: 10px 0; }
    .dado-cubo {
      width: 54px; height: 54px; border-radius: 13px;
      background: #081218; border: 1px solid rgba(34, 197, 94, 0.52);
      display: inline-flex; align-items: center; justify-content: center;
      font-size: 1.5rem; font-weight: 900; color: var(--emerald);
      animation: popIn 0.2s ease;
    }

    .rank-list, .hist-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }
    .rank-item, .hist-item {
      background: var(--surface-tile); border: 1px solid var(--border); border-radius: 12px;
      padding: 9px 12px; font-size: 0.88rem; display: flex; justify-content: space-between; gap: 8px;
    }
    .toast {
      position: fixed; bottom: 18px; right: 18px; background: #0d1526; color: var(--txt);
      border: 1px solid var(--emerald); padding: 10px 15px; border-radius: 12px; font-weight: 700;
      opacity: 0; pointer-events: none; transition: opacity 0.2s ease; z-index: 99;
    }
    .toast.show { opacity: 1; }
  </style>
</head>
<body>
<div class="bichos-capa" aria-hidden="true">
  <!-- Mosquita / luciérnaga en movimiento -->
  <svg class="mosquita" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(224,242,254,0.45)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(224,242,254,0.45)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#facc15" />
    <circle cx="8.5" cy="13.5" r="2.6" fill="#1e293b" />
    <circle cx="7.6" cy="12.8" r="0.8" fill="#ffffff" />
    <path d="M12 18L10 22M15 18L17 22M7 15L4 18" stroke="#94a3b8" stroke-width="1.3" stroke-linecap="round" />
  </svg>
  <!-- Pequeño escarabajo / bicho en movimiento -->
  <svg class="escarabajo" viewBox="0 0 32 20" fill="none">
    <ellipse cx="17" cy="12" rx="8.5" ry="5.2" fill="#38bdf8" />
    <line x1="17" y1="7" x2="17" y2="17" stroke="#082f49" stroke-width="1.4" />
    <circle cx="8" cy="12" r="3.4" fill="#0f172a" />
    <path d="M12 16L10 19.5M17 17L17 20M22 16L24 19.5M6 10L3 7.5" stroke="#bae6fd" stroke-width="1.3" stroke-linecap="round" />
  </svg>
</div>

<div class="wrap">
  <header class="topbar">
    <div class="brand-group">
      <span class="brand-mark">AM</span>
      <span class="brand-title">Arena Multijugador</span>
      <span class="pill-creator">Creador: Stiven Cano</span>
      <?php if ($mostrarInicio || !$salaActual): ?>
        <span class="pill-tema-dia">Ambiente del día: <?= htmlspecialchars($temaDiario['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
      <span id="vistasMensualesBadge" class="pill-vistas">Vistas: <?= htmlspecialchars(formatearComparativaMensual($vistasMensuales), ENT_QUOTES, 'UTF-8') ?></span>
      <?php if ($salaActual): ?>
        <span id="estadoSync" class="sync-dot">En línea</span>
      <?php endif; ?>
    </div>
    <div class="row">
      <input id="inputApodo" class="input" type="text" maxlength="20" placeholder="Tu apodo" style="width:165px;" onkeydown="if(event.key==='Enter'){event.preventDefault();aplicarApodo();}" />
      <?php if ($salaActual): ?>
        <button type="button" class="btn btn-sec" onclick="aplicarApodo()">Aplicar apodo</button>
        <a class="btn btn-sec" href="?">Inicio</a>
        <button type="button" class="btn btn-sec" onclick="copiarCodigo()">Sala <?= htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') ?></button>
      <?php endif; ?>
    </div>
  </header>

  <div id="avisoDinamico" class="alert-err" style="display:none;"></div>
  <?php if ($errorMsg !== ''): ?>
    <div class="alert-err"><?= htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8') ?></div>
  <?php endif; ?>

  <?php if ($mostrarInicio || !$salaActual): ?>
    <div class="grid-main">
      <section class="card">
        <div class="card-header">
          <div>
            <h1 style="margin-bottom:4px;">Crear o entrar a una sala</h1>
            <p class="muted" style="margin:0;">Elige juego y modo para abrir una partida o entra directo con un código.</p>
          </div>
        </div>

        <div class="subpanel">
          <div class="muted" style="margin-bottom:8px;font-weight:700;color:#e2e8f0;">Nueva sala</div>
          <form method="POST" class="row" onsubmit="return prepararForm(this);">
            <input type="hidden" name="accion" value="crear_sala" />
            <input type="hidden" name="apodo" value="" />
            <input type="hidden" name="uid" value="" />
            <select name="juego_inicial" class="input">
              <?php foreach (NOMBRES_JUEGO as $k => $nom): ?>
                <option value="<?= $k ?>"><?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
            <select name="modo_inicial" class="input">
              <?php foreach (NOMBRES_MODO as $k => $nom): ?>
                <option value="<?= $k ?>"><?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-primary">Crear sala</button>
          </form>
        </div>

        <div class="subpanel">
          <div class="muted" style="margin-bottom:8px;font-weight:700;color:#e2e8f0;">Unirse por código</div>
          <form method="POST" class="row" onsubmit="return prepararForm(this);">
            <input type="hidden" name="accion" value="entrar_codigo" />
            <input type="hidden" name="apodo" value="" />
            <input type="hidden" name="uid" value="" />
            <input type="text" name="codigo_ingreso" class="input" maxlength="8" placeholder="Código (ej. A1B2C)" style="text-transform:uppercase;width:185px;" />
            <button type="submit" class="btn btn-ok">Entrar a sala</button>
          </form>
        </div>

        <div class="promo-box">
          <span class="ad-tag"><?= htmlspecialchars($promoExterna['etiqueta'], ENT_QUOTES, 'UTF-8') ?></span>
          <div class="promo-fila">
            <div style="flex:1;min-width:210px;">
              <?php if ($promoExterna['titulo'] !== ''): ?>
                <div style="font-weight:800;font-size:1.03rem;margin-bottom:4px;"><?= htmlspecialchars($promoExterna['titulo'], ENT_QUOTES, 'UTF-8') ?></div>
              <?php endif; ?>
              <p class="muted" style="margin:0;"><?= htmlspecialchars($promoExterna['texto'], ENT_QUOTES, 'UTF-8') ?></p>
            </div>
            <?php if ($promoExterna['url'] !== '' && preg_match('#^https?://#i', $promoExterna['url'])): ?>
              <a class="btn btn-amber" href="<?= htmlspecialchars($promoExterna['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                <?= htmlspecialchars($promoExterna['boton'], ENT_QUOTES, 'UTF-8') ?>
              </a>
            <?php endif; ?>
          </div>
        </div>
      </section>

      <aside>
        <div class="card">
          <h2>Ranking Semanal (Top 10)</h2>
          <p class="muted">Puntos acumulados en la semana actual.</p>
          <?php if (empty($top10Semanal)): ?>
            <p class="muted">Aún no hay victorias registradas esta semana.</p>
          <?php else: ?>
            <ul class="rank-list">
              <?php foreach ($top10Semanal as $pos => $fila): ?>
                <li class="rank-item">
                  <span><strong>#<?= $pos + 1 ?></strong> <?= htmlspecialchars((string) $fila['apodo'], ENT_QUOTES, 'UTF-8') ?></span>
                  <span><strong><?= (int) $fila['puntos'] ?> pts</strong> <span class="muted">(<?= (int) $fila['victorias'] ?> V)</span></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <div class="card">
          <h2>Estilos de cada juego</h2>
          <div class="juegos-pizarra">
            <div class="juego-chip-card c-triqui">
              <strong>Triqui · Cian</strong>
              <span>Decisión, Infinito 15s, Clásico y Vs IA.</span>
            </div>
            <div class="juego-chip-card c-ahorcado">
              <strong>Ahorcado · Ámbar</strong>
              <span>Palabra secreta, pista y 6 intentos.</span>
            </div>
            <div class="juego-chip-card c-ppt">
              <strong>PPT · Violeta</strong>
              <span>Duelo por rondas con rol protegido.</span>
            </div>
            <div class="juego-chip-card c-dados">
              <strong>Dados · Esmeralda</strong>
              <span>Dos dados por turno al mayor total.</span>
            </div>
          </div>
        </div>
      </aside>
    </div>
  <?php else: ?>
    <div class="grid-main">
      <section id="tarjetaJuegoPrincipal" class="card tema-<?= htmlspecialchars($juegoActivo, ENT_QUOTES, 'UTF-8') ?>">
        <div class="card-header">
          <div>
            <h1 id="tituloJuegoActivo" style="margin-bottom:2px;"><?= htmlspecialchars(strtoupper(NOMBRES_JUEGO[$juegoActivo] ?? 'JUEGO'), ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="muted">
              Sala <strong><?= htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') ?></strong>
              <span id="subTurnoTriqui" style="<?= $juegoActivo === 'triqui' ? '' : 'display:none;' ?>">
                · Ronda <strong id="rondaTriquiVal"><?= (int) $estadoInicial['ronda_triqui'] ?></strong> · Turno: <strong id="turnoHeaderVal"><?= htmlspecialchars((string) $estadoInicial['turno'], ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>
          <div class="row">
            <select id="selectJuegoSala" class="input" onchange="cambiarJuegoSala(this.value)">
              <?php foreach (NOMBRES_JUEGO as $k => $nom): ?>
                <option value="<?= $k ?>" <?= $juegoActivo === $k ? 'selected' : '' ?>><?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-sec" onclick="copiarEnlace()">Copiar enlace</button>
          </div>
        </div>

        <div class="scoreboard">
          <div class="score-box j1">
            <div class="lbl" id="lblPts1">Puntos J1</div>
            <div class="val" id="ptsXVal"><?= (int) $estadoInicial['puntos_x'] ?></div>
          </div>
          <div class="score-box j2">
            <div class="lbl" id="lblPts2">Puntos J2</div>
            <div class="val" id="ptsOVal"><?= (int) $estadoInicial['puntos_o'] ?></div>
          </div>
          <div class="score-box emp">
            <div class="lbl" id="lblEmpates">Empates</div>
            <div class="val" id="empVal"><?= (int) $estadoInicial['empates'] ?></div>
          </div>
        </div>

        <div id="avisoTurnoJuego" class="aviso-turno"></div>
        <div id="bannerEstado" class="banner-estado" style="display:none;"></div>

        <!-- PANEL TRIQUI -->
        <div id="panelTriqui" style="<?= $juegoActivo === 'triqui' ? '' : 'display:none;' ?>">
          <div class="roles-bar">
            <div id="rolTriqui1" class="rol-card">
              <strong id="apTriqui1">Jugador 1 (J1)</strong>
              <div id="estTriqui1" class="muted">Ficha X</div>
            </div>
            <div id="rolTriqui2" class="rol-card">
              <strong id="apTriqui2">Jugador 2 (J2)</strong>
              <div id="estTriqui2" class="muted">Ficha O</div>
            </div>
          </div>

          <div class="row" style="justify-content:space-between;margin-bottom:8px;">
            <div class="row">
              <select id="selectModoTriqui" class="input" onchange="cambiarModoTriqui(this.value)">
                <?php foreach (NOMBRES_MODO as $k => $nom): ?>
                  <option value="<?= $k ?>" <?= ($estadoInicial['modo'] ?? '') === $k ? 'selected' : '' ?>><?= htmlspecialchars($nom, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
              <select id="selectDifTriqui" class="input" onchange="cambiarDificultadTriqui(this.value)">
                <option value="dificil" <?= ($estadoInicial['dificultad'] ?? 'dificil') === 'dificil' ? 'selected' : '' ?>>IA: Difícil</option>
                <option value="normal" <?= ($estadoInicial['dificultad'] ?? 'dificil') === 'normal' ? 'selected' : '' ?>>IA: Normal</option>
              </select>
            </div>
            <div class="row">
              <button type="button" class="btn btn-ok" onclick="enviarAccion('reiniciar_triqui', {})">Siguiente ronda</button>
              <button type="button" class="btn btn-danger" onclick="enviarAccion('liberar_triqui', {})">Liberar J1/J2</button>
            </div>
          </div>

          <div id="gridTriqui" class="triqui-grid">
            <?php for ($i = 0; $i < 9; $i++): ?>
              <button type="button" class="celda-t" data-celda="<?= $i ?>" onclick="jugarTriqui(<?= $i ?>)"></button>
            <?php endfor; ?>
          </div>
        </div>

        <!-- PANEL AHORCADO -->
        <div id="panelAhorcado" style="<?= $juegoActivo === 'ahorcado' ? '' : 'display:none;' ?>">
          <div class="row" style="margin-bottom:10px;">
            <input id="inputPalabraAh" type="text" class="input" placeholder="Palabra secreta" style="flex:1;min-width:140px;" onkeydown="if(event.key==='Enter'){event.preventDefault();definirPalabraAh();}" />
            <input id="inputPistaAh" type="text" class="input" placeholder="Pista (opcional)" style="flex:1;min-width:140px;" onkeydown="if(event.key==='Enter'){event.preventDefault();definirPalabraAh();}" />
            <button type="button" class="btn btn-amber" onclick="definirPalabraAh()">Proponer palabra</button>
            <button type="button" class="btn btn-ok" onclick="enviarAccion('ahorcado_aleatoria', {})">Aleatoria</button>
          </div>

          <div class="ahorcado-stage">
            <div class="ahorcado-svg-wrap">
              <svg viewBox="0 0 140 155" width="130" height="145" aria-label="Muñeco de Ahorcado">
                <line x1="16" y1="142" x2="88" y2="142" stroke="#98abc9" stroke-width="4" stroke-linecap="round" />
                <line x1="44" y1="142" x2="44" y2="16" stroke="#98abc9" stroke-width="4" stroke-linecap="round" />
                <line x1="44" y1="16" x2="98" y2="16" stroke="#98abc9" stroke-width="4" stroke-linecap="round" />
                <line x1="98" y1="16" x2="98" y2="34" stroke="#98abc9" stroke-width="3" stroke-linecap="round" />
                <circle id="ahPart1" class="ahorcado-body-part" cx="98" cy="48" r="14" />
                <line id="ahPart2" class="ahorcado-body-part" x1="98" y1="62" x2="98" y2="100" />
                <line id="ahPart3" class="ahorcado-body-part" x1="98" y1="72" x2="78" y2="90" />
                <line id="ahPart4" class="ahorcado-body-part" x1="98" y1="72" x2="118" y2="90" />
                <line id="ahPart5" class="ahorcado-body-part" x1="98" y1="100" x2="80" y2="126" />
                <line id="ahPart6" class="ahorcado-body-part" x1="98" y1="100" x2="116" y2="126" />
              </svg>
            </div>
            <div style="flex:1;min-width:190px;">
              <div id="infoAhorcado" class="muted"></div>
              <div id="slotsAhorcado" class="palabra-slots"></div>
            </div>
          </div>

          <div id="letrasAhorcado" class="letras-grid"></div>
        </div>

        <!-- PANEL PPT -->
        <div id="panelPpt" style="<?= $juegoActivo === 'ppt' ? '' : 'display:none;' ?>">
          <div class="roles-bar">
            <div id="rolPpt1" class="rol-card">
              <strong id="apPpt1">Jugador 1</strong>
              <div id="estPpt1" class="muted">Esperando elección...</div>
            </div>
            <div id="rolPpt2" class="rol-card">
              <strong id="apPpt2">Jugador 2</strong>
              <div id="estPpt2" class="muted">Esperando elección...</div>
            </div>
          </div>
          <div class="ppt-btns">
            <button type="button" id="btnPptPiedra" class="btn-ppt" onclick="elegirPpt('piedra')">🪨 Piedra</button>
            <button type="button" id="btnPptPapel" class="btn-ppt" onclick="elegirPpt('papel')">📄 Papel</button>
            <button type="button" id="btnPptTijera" class="btn-ppt" onclick="elegirPpt('tijera')">✂️ Tijera</button>
          </div>
          <div class="row">
            <button type="button" class="btn btn-violet" onclick="enviarAccion('ppt_siguiente_ronda', {})">Siguiente ronda</button>
            <button type="button" class="btn btn-danger" onclick="enviarAccion('ppt_limpiar', {})">Liberar J1/J2</button>
          </div>
        </div>

        <!-- PANEL DADOS DUELO -->
        <div id="panelDados" style="<?= $juegoActivo === 'dados' ? '' : 'display:none;' ?>">
          <div class="dados-arena">
            <div id="rolDados1" class="dado-panel">
              <strong id="apDados1">Jugador 1</strong>
              <div class="dados-par">
                <span id="dado1A" class="dado-cubo">1</span>
                <span id="dado1B" class="dado-cubo">1</span>
              </div>
              <div id="estDados1" class="muted">Ronda: — · Pts: 0</div>
            </div>
            <div id="rolDados2" class="dado-panel">
              <strong id="apDados2">Jugador 2</strong>
              <div class="dados-par">
                <span id="dado2A" class="dado-cubo">1</span>
                <span id="dado2B" class="dado-cubo">1</span>
              </div>
              <div id="estDados2" class="muted">Ronda: — · Pts: 0</div>
            </div>
          </div>
          <div class="row" style="justify-content:space-between;">
            <button type="button" id="btnTirarDados" class="btn btn-ok" onclick="enviarAccion('dados_tirar', {})">🎲 Tirar mis 2 dados</button>
            <div class="row">
              <button type="button" class="btn btn-primary" onclick="enviarAccion('dados_siguiente_ronda', {})">Siguiente ronda</button>
              <button type="button" class="btn btn-danger" onclick="enviarAccion('dados_limpiar', {})">Liberar J1/J2</button>
            </div>
          </div>
        </div>
      </section>

      <aside>
        <div class="card">
          <h2>Reglas y Apuesta</h2>
          <div id="reglasBox"></div>
          <div class="row" style="margin-top:12px;">
            <input id="inputApuesta" type="text" class="input" maxlength="120" placeholder="Apuesta o reto de sala..." style="flex:1;" onkeydown="if(event.key==='Enter'){event.preventDefault();guardarApuesta();}" />
            <button type="button" class="btn btn-sec" onclick="guardarApuesta()">Guardar</button>
          </div>
          <div id="apuestaDisplay" style="margin-top:10px;"></div>
          <div id="rachaBox" style="margin-top:10px;"></div>
        </div>

        <div class="card">
          <h2>Ranking Semanal (Top 10)</h2>
          <ul id="rankingSemanalLista" class="rank-list">
            <?php foreach ($top10Semanal as $pos => $fila): ?>
              <li class="rank-item">
                <span><strong>#<?= $pos + 1 ?></strong> <?= htmlspecialchars((string) $fila['apodo'], ENT_QUOTES, 'UTF-8') ?></span>
                <span><strong><?= (int) $fila['puntos'] ?> pts</strong> <span class="muted">(<?= (int) $fila['victorias'] ?> V)</span></span>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>

        <div class="card">
          <h2>Actividad reciente</h2>
          <ul id="historialBox" class="hist-list"></ul>
        </div>
      </aside>
    </div>
  <?php endif; ?>

  <?php
  $archivosAds = [];
  $dirAds = __DIR__ . '/ads';
  if (is_dir($dirAds)) {
      foreach (scandir($dirAds) as $archivo) {
          if ($archivo === '.' || $archivo === '..') continue;
          $rutaArch = $dirAds . '/' . $archivo;
          if (!is_file($rutaArch)) continue;
          $ext = strtolower(pathinfo($archivo, PATHINFO_EXTENSION));
          if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm'], true)) {
              $archivosAds[] = ['archivo' => $archivo, 'ext' => $ext];
          }
      }
  }
  ?>
  <?php if (!empty($archivosAds)): ?>
    <section class="card" style="margin-top:20px;">
      <span class="ad-tag">Publicidad</span>
      <h2 style="margin-bottom:6px;">Destacados y Multimedia</h2>
      <div class="ads-grid">
        <?php foreach ($archivosAds as $item): ?>
          <?php $urlMedia = 'ads/' . rawurlencode($item['archivo']); ?>
          <div class="ad-media-card">
            <?php if (in_array($item['ext'], ['mp4', 'webm'], true)): ?>
              <video src="<?= htmlspecialchars($urlMedia, ENT_QUOTES, 'UTF-8') ?>" controls muted loop playsinline></video>
            <?php else: ?>
              <img src="<?= htmlspecialchars($urlMedia, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($item['archivo'], ENT_QUOTES, 'UTF-8') ?>" />
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<div id="toastAviso" class="toast"></div>

<script>
(() => {
  const SALA_COD = <?= json_encode($codigoSala, JSON_UNESCAPED_UNICODE) ?>;
  const SERVER_UID = <?= json_encode($serverUid, JSON_UNESCAPED_UNICODE) ?>;
  const NOMBRES_JUEGO = <?= json_encode(NOMBRES_JUEGO, JSON_UNESCAPED_UNICODE) ?>;
  const NOMBRES_MODO = <?= json_encode(NOMBRES_MODO, JSON_UNESCAPED_UNICODE) ?>;
  const REGLAS_MODO = <?= json_encode(REGLAS_MODO, JSON_UNESCAPED_UNICODE) ?>;
  const PTS_AH = <?= PUNTOS_VICTORIA_AHORCADO ?>;
  const PTS_PPT = <?= PUNTOS_VICTORIA_PPT ?>;
  const PTS_DADOS = <?= PUNTOS_VICTORIA_DADOS ?>;

  function obtenerUidPersistente() {
    const k = 'jg_uid_estable';
    let uid = '';
    try { uid = (localStorage.getItem(k) || sessionStorage.getItem(k) || '').trim(); } catch (e) {}
    if (!/^[a-f0-9]{16,32}$/.test(uid)) {
      uid = SERVER_UID || '';
    }
    if (uid) {
      try { localStorage.setItem(k, uid); sessionStorage.setItem(k, uid); } catch (e) {}
    }
    return uid;
  }

  const miUid = obtenerUidPersistente();

  const apodoKey = 'apodo_jugador_arena';
  const inputApodo = document.getElementById('inputApodo');
  if (inputApodo) {
    try { inputApodo.value = localStorage.getItem(apodoKey) || ''; } catch (e) {}
    inputApodo.addEventListener('input', () => {
      try { localStorage.setItem(apodoKey, inputApodo.value.trim()); } catch (e) {}
    });
  }

  function obtenerApodo() {
    return (inputApodo ? inputApodo.value : '').trim();
  }

  window.prepararForm = function (form) {
    const fAp = form.querySelector('input[name="apodo"]');
    const fUid = form.querySelector('input[name="uid"]');
    if (fAp) fAp.value = obtenerApodo();
    if (fUid) fUid.value = miUid;
    return true;
  };

  function mostrarToast(msg) {
    const t = document.getElementById('toastAviso');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(() => t.classList.remove('show'), 1800);
  }

  function mostrarError(msg) {
    const box = document.getElementById('avisoDinamico');
    if (!box) return;
    if (!msg) { box.style.display = 'none'; box.textContent = ''; return; }
    box.textContent = msg;
    box.style.display = 'block';
    setTimeout(() => { if (box.textContent === msg) box.style.display = 'none'; }, 3800);
  }

  window.copiarCodigo = () => { navigator.clipboard?.writeText(SALA_COD).catch(() => {}); mostrarToast('Código ' + SALA_COD + ' copiado'); };
  window.copiarEnlace = () => { navigator.clipboard?.writeText(window.location.href).catch(() => {}); mostrarToast('Enlace copiado'); };

  if (!SALA_COD) return;

  let estadoActual = <?= json_encode($estadoInicial, JSON_UNESCAPED_UNICODE) ?>;
  let ultimoEstado = Number(estadoActual?.actualizado || 0);
  let enviandoAccion = false;
  let consultando = false;

  function setEstadoSync(texto, esError = false) {
    const el = document.getElementById('estadoSync');
    if (!el) return;
    el.textContent = texto;
    el.style.color = esError ? '#fca5a5' : 'var(--muted)';
  }

  window.enviarAccion = async function (accion, extra = {}) {
    if (enviandoAccion) return;
    enviandoAccion = true;
    mostrarError('');
    setEstadoSync('Sincronizando...');

    const fd = new FormData();
    fd.append('accion', accion);
    fd.append('sala', SALA_COD);
    fd.append('uid', miUid);
    fd.append('apodo', obtenerApodo());
    Object.entries(extra).forEach(([k, v]) => fd.append(k, String(v)));

    try {
      const res = await fetch(window.location.pathname + '?sala=' + encodeURIComponent(SALA_COD) + '&ajax=1', {
        method: 'POST',
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        body: fd,
        cache: 'no-store'
      });
      const data = await res.json();
      if (!res.ok || !data.ok) {
        mostrarError(data.error || 'No se pudo completar la acción.');
        setEstadoSync('En línea');
      } else {
        setEstadoSync('En línea');
        if (data.estado) {
          estadoActual = data.estado;
          ultimoEstado = Number(data.estado.actualizado || Date.now() / 1000);
          renderizarTodo(data.estado);
        }
        if (Array.isArray(data.ranking)) renderizarRanking(data.ranking);
      }
    } catch (e) {
      mostrarError('Error de conexión con la sala.');
      setEstadoSync('Reconectando...', true);
    } finally {
      enviandoAccion = false;
    }
  };

  window.aplicarApodo = () => enviarAccion('sincronizar_apodo', {}).then(() => {
    if (obtenerApodo() !== '') mostrarToast('Apodo actualizado');
  });
  window.cambiarJuegoSala = (j) => enviarAccion('cambiar_juego', { juego: j });
  window.cambiarModoTriqui = (m) => enviarAccion('cambiar_modo', { modo: m });
  window.cambiarDificultadTriqui = (d) => enviarAccion('cambiar_dificultad', { dificultad: d });
  window.jugarTriqui = (celda) => enviarAccion('jugar_triqui', { celda });
  window.elegirPpt = (jugada) => enviarAccion('ppt_elegir', { jugada });

  window.definirPalabraAh = function () {
    const pal = document.getElementById('inputPalabraAh')?.value || '';
    const pis = document.getElementById('inputPistaAh')?.value || '';
    enviarAccion('ahorcado_definir', { palabra: pal, pista: pis }).then(() => {
      const pEl = document.getElementById('inputPalabraAh');
      const piEl = document.getElementById('inputPistaAh');
      if (pEl) pEl.value = '';
      if (piEl) piEl.value = '';
    });
  };

  window.guardarApuesta = function () {
    const ap = document.getElementById('inputApuesta')?.value || '';
    enviarAccion('guardar_apuesta', { apuesta: ap }).then(() => mostrarToast('Apuesta guardada'));
  };

  function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, (s) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[s]));
  }

  function renderizarRanking(items) {
    const ul = document.getElementById('rankingSemanalLista');
    if (!ul) return;
    if (!items.length) {
      ul.innerHTML = '<li class="hist-item"><span class="muted">Sin puntos esta semana aún.</span></li>';
      return;
    }
    ul.innerHTML = items.map((f, idx) => `
      <li class="rank-item">
        <span><strong>#${idx + 1}</strong> ${escapeHtml(f.apodo)}</span>
        <span><strong>${Number(f.puntos)} pts</strong> <span class="muted">(${Number(f.victorias)} V)</span></span>
      </li>
    `).join('');
  }

  function renderizarTodo(data) {
    if (!data) return;
    const juego = data.juego || 'triqui';
    const modo = data.modo || 'decision';
    const dif = data.dificultad || 'dificil';

    const tarjetaJuego = document.getElementById('tarjetaJuegoPrincipal');
    if (tarjetaJuego) {
      tarjetaJuego.className = 'card tema-' + juego;
    }

    const tit = document.getElementById('tituloJuegoActivo');
    if (tit) tit.textContent = (NOMBRES_JUEGO[juego] || 'JUEGO').toUpperCase();

    const selJ = document.getElementById('selectJuegoSala');
    if (selJ && document.activeElement !== selJ) selJ.value = juego;
    const selM = document.getElementById('selectModoTriqui');
    if (selM && document.activeElement !== selM) selM.value = modo;
    const selD = document.getElementById('selectDifTriqui');
    if (selD && document.activeElement !== selD) selD.value = dif;

    const subT = document.getElementById('subTurnoTriqui');
    if (subT) subT.style.display = juego === 'triqui' ? '' : 'none';
    const rVal = document.getElementById('rondaTriquiVal');
    if (rVal) rVal.textContent = String(Number(data.ronda_triqui || 1));
    const tHdr = document.getElementById('turnoHeaderVal');
    if (tHdr) {
      const fichaTurno = data.turno === 'J1' ? (data.triqui_ficha_j1 || 'X') : (data.triqui_ficha_j2 || 'O');
      tHdr.textContent = `${data.turno || 'J1'} (${fichaTurno})`;
    }

    const ppt = data.ppt || {};
    const dd = data.dados || {};

    if (juego === 'ppt') {
      document.getElementById('lblPts1').textContent = `${ppt.ap1 || 'Jugador 1'} (PPT)`;
      document.getElementById('lblPts2').textContent = `${ppt.ap2 || 'Jugador 2'} (PPT)`;
      document.getElementById('lblEmpates').textContent = 'Empates PPT';
      document.getElementById('ptsXVal').textContent = Number(ppt.p1 || 0);
      document.getElementById('ptsOVal').textContent = Number(ppt.p2 || 0);
      document.getElementById('empVal').textContent = Number(ppt.empates || 0);
    } else if (juego === 'dados') {
      document.getElementById('lblPts1').textContent = `${dd.ap1 || 'Jugador 1'} (Dados)`;
      document.getElementById('lblPts2').textContent = `${dd.ap2 || 'Jugador 2'} (Dados)`;
      document.getElementById('lblEmpates').textContent = 'Empates Dados';
      document.getElementById('ptsXVal').textContent = Number(dd.p1 || 0);
      document.getElementById('ptsOVal').textContent = Number(dd.p2 || 0);
      document.getElementById('empVal').textContent = Number(dd.empates || 0);
    } else {
      document.getElementById('lblPts1').textContent = (juego === 'triqui' && modo === 'ia') ? 'Puntos J1 (Tú)' : 'Puntos J1 (Sala)';
      document.getElementById('lblPts2').textContent = (juego === 'triqui' && modo === 'ia') ? 'Puntos J2 (IA)' : 'Puntos J2 (Sala)';
      document.getElementById('lblEmpates').textContent = 'Empates (Sala)';
      document.getElementById('ptsXVal').textContent = Number(data.puntos_x || 0);
      document.getElementById('ptsOVal').textContent = Number(data.puntos_o || 0);
      document.getElementById('empVal').textContent = Number(data.empates || 0);
    }

    document.getElementById('panelTriqui').style.display = juego === 'triqui' ? '' : 'none';
    document.getElementById('panelAhorcado').style.display = juego === 'ahorcado' ? '' : 'none';
    document.getElementById('panelPpt').style.display = juego === 'ppt' ? '' : 'none';
    document.getElementById('panelDados').style.display = juego === 'dados' ? '' : 'none';

    const avisoTurno = document.getElementById('avisoTurnoJuego');
    if (avisoTurno) {
      let txtTurno = '';
      if (juego === 'triqui') {
        if (data.ganador || data.empate) {
          txtTurno = 'Ronda finalizada. Pulsa "Siguiente ronda" para rotar fichas y apertura.';
        } else if (modo === 'ia') {
          txtTurno = data.turno === 'J1'
            ? `Tu turno (J1 · Ficha ${data.triqui_ficha_j1 || 'X'}).`
            : 'Turno de la IA (J2).';
        } else {
          const miRol = data.mi_rol_triqui || '';
          const tocaAmiRol = miRol !== '' && miRol === data.turno;
          const puestoLibre = (data.turno === 'J1' && !data.triqui_ocupado1) || (data.turno === 'J2' && !data.triqui_ocupado2);
          if (tocaAmiRol) {
            txtTurno = `Es tu turno como ${miRol}. Solo tú puedes jugar en este turno.`;
          } else if (miRol !== '' && !tocaAmiRol) {
            txtTurno = `Es el turno de ${data.turno}. Tu rol es ${miRol}; no puedes jugar por el otro jugador.`;
          } else if (puestoLibre) {
            txtTurno = `Turno libre para tomar el rol ${data.turno}. Una vez que juegues, ese puesto quedará asignado a ti.`;
          } else {
            txtTurno = `Turno de ${data.turno} (puesto ya asignado a otro jugador).`;
          }
        }
      } else if (juego === 'ppt') {
        if (ppt.resultado) {
          txtTurno = 'Ronda resuelta. Pulsa "Siguiente ronda" para jugar de nuevo.';
        } else if (ppt.mi_rol === 'J1' && ppt.j1_eligio) {
          txtTurno = 'Ya enviaste tu jugada como J1. Espera la elección de J2.';
        } else if (ppt.mi_rol === 'J2' && ppt.j2_eligio) {
          txtTurno = 'Ya enviaste tu jugada como J2. Espera la elección de J1.';
        } else {
          txtTurno = 'Elige Piedra, Papel o Tijera. Cada jugador solo puede elegir su propio lado.';
        }
      } else if (juego === 'dados') {
        const t1v = Number(dd.tirada1 || 0);
        const t2v = Number(dd.tirada2 || 0);
        if (dd.resultado) {
          txtTurno = 'Ronda finalizada. Pulsa "Siguiente ronda" para volver a lanzar.';
        } else if (dd.mi_rol && dd.mi_rol === dd.turno) {
          txtTurno = `Es tu turno (${dd.mi_rol}) para tirar tus 2 dados.`;
        } else if (dd.mi_rol && dd.mi_rol !== dd.turno) {
          txtTurno = `Es el turno de ${dd.turno}. Tu rol es ${dd.mi_rol}; espera tu turno.`;
        } else {
          txtTurno = `Turno de ${dd.turno} para lanzar sus 2 dados.`;
        }
      } else {
        txtTurno = 'Propón una palabra o elige una aleatoria. Quien propone no adivina en esa ronda.';
      }
      avisoTurno.textContent = txtTurno;
    }

    const banner = document.getElementById('bannerEstado');
    let msgBanner = '';
    if (juego === 'triqui' && data.mensaje_final) msgBanner = data.mensaje_final;
    if (juego === 'ahorcado') {
      const ah = data.ahorcado || {};
      if (ah.estado === 'gano') msgBanner = `¡Adivinaron la palabra! Ganó ${ah.ganador} (+${PTS_AH} pts)`;
      else if (ah.estado === 'perdio') msgBanner = `Se agotaron los 6 intentos. Palabra: ${ah.palabra}. Ganó ${ah.ganador}`;
    }
    if (juego === 'ppt' && ppt.resultado) msgBanner = ppt.resultado;
    if (juego === 'dados' && dd.resultado) msgBanner = dd.resultado;

    if (msgBanner) { banner.textContent = msgBanner; banner.style.display = 'block'; }
    else { banner.style.display = 'none'; }

    const tr1 = document.getElementById('rolTriqui1');
    const tr2 = document.getElementById('rolTriqui2');
    const rondaActiva = !data.ganador && !data.empate;
    if (tr1) tr1.className = 'rol-card' + (data.mi_rol_triqui === 'J1' ? ' activo' : '') + (data.turno === 'J1' && rondaActiva ? ' turno-ahora' : '');
    if (tr2) tr2.className = 'rol-card' + (data.mi_rol_triqui === 'J2' ? ' activo' : '') + (data.turno === 'J2' && rondaActiva ? ' turno-ahora' : '');
    document.getElementById('apTriqui1').textContent = `${data.triqui_ap1 || 'Jugador 1'} (J1)` + (data.mi_rol_triqui === 'J1' ? ' · Tú' : '');
    document.getElementById('apTriqui2').textContent = `${data.triqui_ap2 || 'Jugador 2'} (J2)` + (data.mi_rol_triqui === 'J2' ? ' · Tú' : '');
    document.getElementById('estTriqui1').textContent = `Ficha ${data.triqui_ficha_j1 || 'X'}` + (data.triqui_inicia === 'J1' ? ' · Abre' : '');
    document.getElementById('estTriqui2').textContent = `Ficha ${data.triqui_ficha_j2 || 'O'}` + (data.triqui_inicia === 'J2' ? ' · Abre' : '');

    const bloqueadoPorTurnoTriqui = rondaActiva && (
      (modo === 'ia' && data.turno !== 'J1') ||
      (modo !== 'ia' && data.mi_rol_triqui !== '' && data.mi_rol_triqui !== data.turno)
    );

    const lineaSet = new Set(Array.isArray(data.linea) ? data.linea.map(Number) : []);
    document.querySelectorAll('#gridTriqui .celda-t').forEach((btn) => {
      const idx = Number(btn.getAttribute('data-celda'));
      const marca = (data.marcas && data.marcas[idx]) || '';
      const ttl = (data.restantes && data.restantes[idx] !== null && data.restantes[idx] !== undefined) ? Number(data.restantes[idx]) : null;
      btn.className = 'celda-t' + (marca === 'X' ? ' ficha-x' : (marca === 'O' ? ' ficha-o' : '')) + (lineaSet.has(idx) ? ' ganadora' : '');
      btn.disabled = !rondaActiva || marca !== '' || bloqueadoPorTurnoTriqui;
      const urgClass = (ttl !== null && ttl <= 4) ? ' urgente' : '';
      btn.innerHTML = escapeHtml(marca) + (ttl !== null ? `<span class="ttl-chip${urgClass}">${ttl}s</span>` : '');
    });

    const ah = data.ahorcado || {};
    const erroresAh = Math.max(0, Math.min(6, Number(ah.errores || 0)));
    for (let p = 1; p <= 6; p++) {
      const elPart = document.getElementById('ahPart' + p);
      if (elPart) elPart.classList.toggle('visible', p <= erroresAh);
    }
    const pistaTxt = ah.pista ? ` · Pista: "${ah.pista}"` : '';
    const autorTxt = ah.autor ? ` · Propuesta por: ${ah.autor}${ah.es_autor ? ' (Tú)' : ''}` : '';
    document.getElementById('infoAhorcado').textContent = `Errores: ${erroresAh}/6${pistaTxt}${autorTxt}`;

    const disp = Array.isArray(ah.display) ? ah.display : [];
    document.getElementById('slotsAhorcado').innerHTML = disp.length
      ? disp.map((ch) => ch === ' ' ? '<span style="width:14px;"></span>' : `<span class="slot-let">${escapeHtml(ch)}</span>`).join('')
      : '<span class="muted">Propón una palabra o genera una aleatoria para empezar.</span>';

    const usadas = new Set(Array.isArray(ah.letras) ? ah.letras : []);
    const palabraSecretaConocida = (ah.palabra || '').toUpperCase();
    const bloqueoAutor = Boolean(ah.es_autor) && ah.estado === 'jugando';
    document.getElementById('letrasAhorcado').innerHTML = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ'.split('').map((l) => {
      const yaUsada = usadas.has(l);
      const dis = yaUsada || ah.estado !== 'jugando' || bloqueoAutor;
      let extraClase = '';
      if (yaUsada && palabraSecretaConocida) {
        extraClase = palabraSecretaConocida.includes(l) ? ' acierto' : ' fallo';
      }
      return `<button type="button" class="btn-letra${extraClase}" ${dis ? 'disabled' : ''} onclick="enviarAccion('ahorcado_letra',{letra:'${l}'})">${l}</button>`;
    }).join('');

    document.getElementById('apPpt1').textContent = (ppt.ap1 || 'Jugador 1') + (ppt.mi_rol === 'J1' ? ' (Tú)' : '');
    document.getElementById('apPpt2').textContent = (ppt.ap2 || 'Jugador 2') + (ppt.mi_rol === 'J2' ? ' (Tú)' : '');
    document.getElementById('estPpt1').textContent = ppt.resultado
      ? `Eligió: ${ppt.j1_jugada || '—'} · Pts: ${Number(ppt.p1 || 0)}`
      : (ppt.j1_eligio ? 'Elección lista · Esperando al rival...' : 'Esperando...');
    document.getElementById('estPpt2').textContent = ppt.resultado
      ? `Eligió: ${ppt.j2_jugada || '—'} · Pts: ${Number(ppt.p2 || 0)}`
      : (ppt.j2_eligio ? 'Elección lista · Esperando al rival...' : 'Esperando...');

    const yaElegiPpt = Boolean(ppt.resultado)
      || (ppt.mi_rol === 'J1' && ppt.j1_eligio)
      || (ppt.mi_rol === 'J2' && ppt.j2_eligio);
    ['btnPptPiedra', 'btnPptPapel', 'btnPptTijera'].forEach((idBtn) => {
      const b = document.getElementById(idBtn);
      if (b) b.disabled = yaElegiPpt;
    });

    document.getElementById('apDados1').textContent = (dd.ap1 || 'Jugador 1') + (dd.mi_rol === 'J1' ? ' (Tú)' : '');
    document.getElementById('apDados2').textContent = (dd.ap2 || 'Jugador 2') + (dd.mi_rol === 'J2' ? ' (Tú)' : '');
    document.getElementById('dado1A').textContent = String(Number(dd.d1_a || 1));
    document.getElementById('dado1B').textContent = String(Number(dd.d1_b || 1));
    document.getElementById('dado2A').textContent = String(Number(dd.d2_a || 1));
    document.getElementById('dado2B').textContent = String(Number(dd.d2_b || 1));
    const t1Val = Number(dd.tirada1 || 0);
    const t2Val = Number(dd.tirada2 || 0);
    document.getElementById('estDados1').textContent = `Ronda: ${t1Val > 0 ? t1Val : '—'} · Pts: ${Number(dd.p1 || 0)}`;
    document.getElementById('estDados2').textContent = `Ronda: ${t2Val > 0 ? t2Val : '—'} · Pts: ${Number(dd.p2 || 0)}`;
    document.getElementById('rolDados1').className = 'dado-panel' + (!dd.resultado && dd.turno === 'J1' && t1Val === 0 ? ' turno-ahora' : '');
    document.getElementById('rolDados2').className = 'dado-panel' + (!dd.resultado && dd.turno === 'J2' && t2Val === 0 ? ' turno-ahora' : '');

    const btnTirar = document.getElementById('btnTirarDados');
    if (btnTirar) {
      const noEsMiTurnoDados = Boolean(dd.mi_rol) && dd.mi_rol !== dd.turno;
      const yaTiroMiRol = (dd.mi_rol === 'J1' && t1Val > 0) || (dd.mi_rol === 'J2' && t2Val > 0);
      btnTirar.disabled = Boolean(dd.resultado) || noEsMiTurnoDados || yaTiroMiRol || (t1Val > 0 && t2Val > 0);
    }

    const reglasBox = document.getElementById('reglasBox');
    if (reglasBox) {
      if (juego === 'ahorcado') reglasBox.innerHTML = `<p class="muted"><strong>Ahorcado (+${PTS_AH} pts):</strong> Máximo 6 errores. Quien propone la palabra no puede adivinarla en esa ronda.</p>`;
      else if (juego === 'ppt') reglasBox.innerHTML = `<p class="muted"><strong>PPT (+${PTS_PPT} pts):</strong> Piedra vence a Tijera, Tijera a Papel y Papel a Piedra. Cada jugador juega su propio lado.</p>`;
      else if (juego === 'dados') reglasBox.innerHTML = `<p class="muted"><strong>Dados Duelo (+${PTS_DADOS} pts):</strong> Cada jugador tira 2 dados por turno y suma su total; el mayor puntaje gana la ronda.</p>`;
      else reglasBox.innerHTML = `<p class="muted"><strong>${escapeHtml(NOMBRES_MODO[modo] || 'Modo')}:</strong> ${escapeHtml(REGLAS_MODO[modo] || '')}</p>`;
    }

    const inpAp = document.getElementById('inputApuesta');
    if (inpAp && document.activeElement !== inpAp && typeof data.apuesta === 'string') inpAp.value = data.apuesta;

    document.getElementById('apuestaDisplay').innerHTML = data.apuesta
      ? `<div class="banner-estado" style="margin:0;">Apuesta: “${escapeHtml(data.apuesta)}”</div>`
      : '<span class="muted">Sin apuesta anotada.</span>';

    document.getElementById('rachaBox').innerHTML = (data.racha && data.racha.quien)
      ? `<span class="pill-creator">🔥 Racha: ${escapeHtml(data.racha.quien)} (${Number(data.racha.num)} seguidas)</span>`
      : '';

    const hList = Array.isArray(data.historial) ? data.historial : [];
    document.getElementById('historialBox').innerHTML = hList.length
      ? hList.map((item) => `<li class="hist-item"><span>${escapeHtml(item)}</span></li>`).join('')
      : '<li class="hist-item"><span class="muted">Sin movimientos registrados aún.</span></li>';
  }

  renderizarTodo(estadoActual);

  document.addEventListener('keydown', (ev) => {
    if (!estadoActual || estadoActual.juego !== 'ahorcado') return;
    const tag = (ev.target && ev.target.tagName) ? ev.target.tagName.toUpperCase() : '';
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
    if (ev.ctrlKey || ev.metaKey || ev.altKey) return;
    const letra = ev.key.toUpperCase();
    if (/^[A-ZÑ]$/.test(letra)) {
      const ah = estadoActual.ahorcado || {};
      const usadas = new Set(Array.isArray(ah.letras) ? ah.letras : []);
      if (ah.estado === 'jugando' && !ah.es_autor && !usadas.has(letra)) {
        ev.preventDefault();
        enviarAccion('ahorcado_letra', { letra });
      }
    }
  });

  setInterval(() => {
    if (!estadoActual || estadoActual.juego !== 'triqui' || estadoActual.modo !== 'infinito' || estadoActual.ganador || estadoActual.empate) {
      return;
    }
    if (!Array.isArray(estadoActual.restantes)) return;
    let algoExpiro = false;
    estadoActual.restantes = estadoActual.restantes.map((v) => {
      if (v === null || v === undefined) return null;
      const sig = Math.max(0, Number(v) - 1);
      if (sig === 0 && Number(v) > 0) algoExpiro = true;
      return sig;
    });
    renderizarTodo(estadoActual);
    if (algoExpiro) consultarEstado();
  }, 1000);

  async function consultarEstado() {
    if (enviandoAccion || consultando) return;
    consultando = true;
    try {
      const url = window.location.pathname
        + '?sala=' + encodeURIComponent(SALA_COD)
        + '&uid=' + encodeURIComponent(miUid)
        + '&json=1&_=' + Date.now();
      const res = await fetch(url, { cache: 'no-store' });
      const payload = await res.json();
      const data = payload && payload.estado ? payload.estado : payload;
      setEstadoSync('En línea');
      if (Array.isArray(payload?.ranking)) {
        renderizarRanking(payload.ranking);
      }
      if (data && typeof data.actualizado === 'number' && data.actualizado !== ultimoEstado) {
        ultimoEstado = data.actualizado;
        estadoActual = data;
        renderizarTodo(data);
      }
    } catch (e) {
      setEstadoSync('Reconectando...', true);
    } finally {
      consultando = false;
    }
  }

  setInterval(consultarEstado, 1500);
})();
</script>
</body>
</html>