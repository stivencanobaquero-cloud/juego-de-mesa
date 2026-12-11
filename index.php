
 <?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

require_once __DIR__ . '/publicidad.php';

const VIDA_INFINITO_SEG = 15;
const PUNTOS_VICTORIA_TRIQUI = 3;
const PUNTOS_VICTORIA_AHORCADO = 3;
const PUNTOS_VICTORIA_PPT = 2;
const PUNTOS_VICTORIA_MINAS = 4;
const MINAS_FILAS = 6;
const MINAS_COLS = 6;
const MINAS_TOTAL = 6;
const JUEGOS_VALIDOS = ['triqui', 'ahorcado', 'ppt', 'minas'];
const MODOS_VALIDOS = ['decision', 'infinito', 'clasico', 'ia'];
const DIFICULTADES_VALIDAS = ['normal', 'dificil'];

const NOMBRES_JUEGO = [
    'triqui' => 'Triqui',
    'ahorcado' => 'Ahorcado',
    'ppt' => 'Piedra, Papel o Tijera',
    'minas' => 'Buscaminas Duelo',
];

const NOMBRES_MODO = [
    'decision' => 'Modo Decisión',
    'infinito' => 'Modo Infinito (15s)',
    'clasico' => 'Modo Clásico',
    'ia' => 'Vs IA',
];

const REGLAS_MODO = [
    'decision' => 'Alinea tres fichas iguales en fila, columna o diagonal. J1 y J2 alternan quién abre cada ronda sin perder su identidad ni sus puntos.',
    'infinito' => 'Cada ficha dura 15 segundos en el tablero; si expira antes de cerrar línea, desaparece y libera la casilla.',
    'clasico' => 'Partida directa por turnos alternando salida entre J1 y J2 en cada nueva ronda.',
    'ia' => 'Duelo contra la IA: una ronda sales tú (J1) y en la siguiente abre la IA (J2) automáticamente.',
];

function abrirBaseDatos(): PDO {
    $dataDir = getenv('SALAS_DATA_DIR') ?: (is_writable(__DIR__ . '/data') ? __DIR__ . '/data' : (is_writable(__DIR__) ? __DIR__ : sys_get_temp_dir()));
    if (!is_dir($dataDir) && is_writable(__DIR__)) {
        @mkdir($dataDir, 0775, true);
    }
    if (!is_dir($dataDir) || !is_writable($dataDir)) {
        $dataDir = sys_get_temp_dir();
    }

    $dbPath = rtrim($dataDir, '/\\') . '/arena_multijugador_v4.sqlite';
    $pdo = new PDO('sqlite:' . $dbPath, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 3000');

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
            minas_grid TEXT NOT NULL DEFAULT "[]",
            minas_reveladas TEXT NOT NULL DEFAULT "[]",
            minas_banderas TEXT NOT NULL DEFAULT "[]",
            minas_dueno TEXT NOT NULL DEFAULT "[]",
            minas_turno TEXT NOT NULL DEFAULT "J1",
            minas_inicia TEXT NOT NULL DEFAULT "J1",
            minas_id1 TEXT NOT NULL DEFAULT "",
            minas_id2 TEXT NOT NULL DEFAULT "",
            minas_apodo1 TEXT NOT NULL DEFAULT "",
            minas_apodo2 TEXT NOT NULL DEFAULT "",
            minas_aciertos1 INTEGER NOT NULL DEFAULT 0,
            minas_aciertos2 INTEGER NOT NULL DEFAULT 0,
            minas_estado TEXT NOT NULL DEFAULT "jugando",
            minas_ganador TEXT NOT NULL DEFAULT "",
            minas_motivo TEXT NOT NULL DEFAULT "",
            minas_ganadas INTEGER NOT NULL DEFAULT 0,
            minas_perdidas INTEGER NOT NULL DEFAULT 0,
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

function obtenerJugadorId(): string {
    $raw = (string) ($_COOKIE['jg_uid'] ?? '');
    if (preg_match('/^[a-f0-9]{16,32}$/', $raw)) {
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

function obtenerIpCliente(): string {
    $xff = trim((string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));
    if ($xff !== '') {
        $partes = explode(',', $xff);
        $primera = trim((string) ($partes[0] ?? ''));
        if ($primera !== '') {
            return $primera;
        }
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function limpiarApodo(string $raw): string {
    $limpio = preg_replace('/\s+/u', ' ', trim($raw)) ?? '';
    $limpio = preg_replace('/[^\p{L}\p{N}_\- ]/u', '', $limpio) ?? '';
    return mb_substr(trim($limpio), 0, 20);
}

function limpiarJugadorId(string $raw): string {
    $limpio = strtolower(trim($raw));
    return preg_match('/^[a-f0-9]{16,32}$/', $limpio) ? $limpio : '';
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

function registrarYConsultarVistasMensuales(PDO $pdo, string $uid, int $ahora): array {
    $mesAct = mesActualKey($ahora);
    $mesAnt = mesAnteriorKey($ahora);

    $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    $ip = obtenerIpCliente();
    $visitanteHash = hash('sha256', $uid . '|' . $ua . '|' . $ip);

    $stmtIns = $pdo->prepare('
        INSERT OR IGNORE INTO visitas_mensuales (mes_key, visitante_hash, primera_vista)
        VALUES (:mes, :vh, :ts)
    ');
    $stmtIns->execute([
        'mes' => $mesAct,
        'vh' => $visitanteHash,
        'ts' => $ahora,
    ]);

    $stmtCnt = $pdo->prepare('SELECT COUNT(*) FROM visitas_mensuales WHERE mes_key = :mes');
    $stmtCnt->execute(['mes' => $mesAct]);
    $actual = (int) $stmtCnt->fetchColumn();

    $stmtCnt->execute(['mes' => $mesAnt]);
    $anterior = (int) $stmtCnt->fetchColumn();

    $diff = $actual - $anterior;
    if ($anterior > 0) {
        $pct = round(($diff / $anterior) * 100, 1);
    } else {
        $pct = $actual > 0 ? 100.0 : 0.0;
    }

    if ($diff > 0) {
        $tendencia = 'subio';
    } elseif ($diff < 0) {
        $tendencia = 'bajo';
    } else {
        $tendencia = 'igual';
    }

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

function casillasVacias(): array {
    return array_fill(0, 9, '');
}

function tiemposVacios(): array {
    return array_fill(0, 9, 0);
}

function actualizarRacha(string $juegoActual, string $quienActual, int $numActual, string $juego, string $ganador): array {
    if ($ganador === '') {
        return [$juego, '', 0];
    }
    if ($juegoActual === $juego && $quienActual === $ganador) {
        return [$juego, $ganador, $numActual + 1];
    }
    return [$juego, $ganador, 1];
}

function agregarHistorial(array $hist, string $texto): array {
    $hist[] = $texto;
    return array_slice($hist, -12);
}

function sumarPuntosSemana(PDO $pdo, string $apodoRaw, int $puntos): void {
    $apodo = limpiarApodo($apodoRaw);
    if ($apodo === '' || $puntos <= 0) {
        return;
    }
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

function generarTableroMinas(): array {
    $total = MINAS_FILAS * MINAS_COLS;
    $indices = range(0, $total - 1);
    shuffle($indices);
    $minas = array_flip(array_slice($indices, 0, MINAS_TOTAL));
    $grid = array_fill(0, $total, 0);

    for ($i = 0; $i < $total; $i++) {
        if (isset($minas[$i])) {
            $grid[$i] = -1;
            continue;
        }
        $r = intdiv($i, MINAS_COLS);
        $c = $i % MINAS_COLS;
        $cont = 0;
        for ($dr = -1; $dr <= 1; $dr++) {
            for ($dc = -1; $dc <= 1; $dc++) {
                if ($dr === 0 && $dc === 0) continue;
                $nr = $r + $dr;
                $nc = $c + $dc;
                if ($nr >= 0 && $nr < MINAS_FILAS && $nc >= 0 && $nc < MINAS_COLS) {
                    if (isset($minas[$nr * MINAS_COLS + $nc])) {
                        $cont++;
                    }
                }
            }
        }
        $grid[$i] = $cont;
    }
    return $grid;
}

function expandirCerosMinas(array $grid, array &$reveladas, array $banderas, array &$duenos, string $jugadorTurno, int $inicio): int {
    $cola = [$inicio];
    $abiertas = 0;
    while (!empty($cola)) {
        $idx = array_shift($cola);
        if (!is_int($idx) || isset($reveladas[$idx]) || isset($banderas[$idx])) {
            continue;
        }
        $reveladas[$idx] = true;
        $duenos[$idx] = $jugadorTurno;
        $abiertas++;
        if (($grid[$idx] ?? 0) === 0) {
            $r = intdiv($idx, MINAS_COLS);
            $c = $idx % MINAS_COLS;
            for ($dr = -1; $dr <= 1; $dr++) {
                for ($dc = -1; $dc <= 1; $dc++) {
                    if ($dr === 0 && $dc === 0) continue;
                    $nr = $r + $dr;
                    $nc = $c + $dc;
                    if ($nr >= 0 && $nr < MINAS_FILAS && $nc >= 0 && $nc < MINAS_COLS) {
                        $ni = $nr * MINAS_COLS + $nc;
                        if (!isset($reveladas[$ni]) && !isset($banderas[$ni])) {
                            $cola[] = $ni;
                        }
                    }
                }
            }
        }
    }
    return $abiertas;
}

function limpiarExpiradasInfinito(array &$marcas, array &$tiempos, array &$colaX, array &$colaO, int $ahora): bool {
    $cambio = false;
    for ($i = 0; $i < 9; $i++) {
        $t = (int) ($tiempos[$i] ?? 0);
        if ($marcas[$i] !== '' && $t > 0 && ($ahora - $t) >= VIDA_INFINITO_SEG) {
            $ficha = $marcas[$i];
            $marcas[$i] = '';
            $tiempos[$i] = 0;
            if ($ficha === 'X') {
                $colaX = array_values(array_filter($colaX, fn($v) => (int) $v !== $i));
            } elseif ($ficha === 'O') {
                $colaO = array_values(array_filter($colaO, fn($v) => (int) $v !== $i));
            }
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
    $tiempos = json_decode($sala['tiempos'] ?? '[]', true);
    $colaX = json_decode($sala['cola_x'] ?? '[]', true);
    $colaO = json_decode($sala['cola_o'] ?? '[]', true);
    if (!is_array($marcas) || count($marcas) !== 9) $marcas = array_fill(0, 9, '');
    if (!is_array($tiempos) || count($tiempos) !== 9) $tiempos = tiemposVacios();
    if (!is_array($colaX)) $colaX = [];
    if (!is_array($colaO)) $colaO = [];

    if (!limpiarExpiradasInfinito($marcas, $tiempos, $colaX, $colaO, $ahora)) {
        return $sala;
    }

    $nuevoAct = max($ahora, (int) ($sala['actualizado'] ?? 0) + 1);
    $pdo->prepare('
        UPDATE salas
        SET marcas = :mar, tiempos = :tie, cola_x = :cx, cola_o = :co, actualizado = :act
        WHERE codigo = :c
    ')->execute([
        'mar' => json_encode($marcas),
        'tie' => json_encode($tiempos),
        'cx' => json_encode($colaX),
        'co' => json_encode($colaO),
        'act' => $nuevoAct,
        'c' => $sala['codigo'],
    ]);

    $sala['marcas'] = json_encode($marcas);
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

function minimax(array $tablero, int $prof, bool $esMax): int {
    $eval = evaluarTablero($tablero);
    if ($eval !== null) {
        return $eval['ganador'] === 'O' ? (10 - $prof) : ($prof - 10);
    }
    if (!in_array('', $tablero, true)) {
        return 0;
    }

    if ($esMax) {
        $mejor = -100;
        for ($i = 0; $i < 9; $i++) {
            if ($tablero[$i] === '') {
                $tablero[$i] = 'O';
                $mejor = max($mejor, minimax($tablero, $prof + 1, false));
                $tablero[$i] = '';
            }
        }
        return $mejor;
    }

    $mejor = 100;
    for ($i = 0; $i < 9; $i++) {
        if ($tablero[$i] === '') {
            $tablero[$i] = 'X';
            $mejor = min($mejor, minimax($tablero, $prof + 1, true));
            $tablero[$i] = '';
        }
    }
    return $mejor;
}

function calcularJugadaIA(array $tablero, string $dificultad): int {
    $libres = [];
    for ($i = 0; $i < 9; $i++) {
        if ($tablero[$i] === '') {
            $libres[] = $i;
        }
    }
    if (empty($libres)) {
        return -1;
    }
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
        $tablero[$idx] = 'O';
        $puntaje = minimax($tablero, 0, false);
        $tablero[$idx] = '';
        if ($puntaje > $mejorPuntaje) {
            $mejorPuntaje = $puntaje;
            $mejorMov = $idx;
        }
    }
    return $mejorMov;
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
    $minasIni = generarTableroMinas();
    $duenosIni = array_fill(0, MINAS_FILAS * MINAS_COLS, '');

    $stmt = $pdo->prepare('
        INSERT INTO salas (
            codigo, juego, privada, modo, dificultad, puntos_x, puntos_o, empates,
            racha_juego, racha_quien, racha_num, apuesta, historial, casillas, marcas, tiempos, cola_x, cola_o,
            turno, triqui_inicia, triqui_ficha_j1, jugador_x_id, jugador_o_id, triqui_apodo1, triqui_apodo2,
            ganador, linea, empate, mensaje_final,
            ahorcado_palabra, ahorcado_pista, ahorcado_autor, ahorcado_autor_id, ahorcado_ganador, ahorcado_perdedor,
            ahorcado_letras, ahorcado_errores, ahorcado_estado, ahorcado_ganadas, ahorcado_perdidas,
            ppt_j1, ppt_j2, ppt_id1, ppt_id2, ppt_apodo1, ppt_apodo2, ppt_p1, ppt_p2, ppt_empates, ppt_resultado,
            minas_grid, minas_reveladas, minas_banderas, minas_dueno, minas_turno, minas_inicia, minas_id1, minas_id2,
            minas_apodo1, minas_apodo2, minas_aciertos1, minas_aciertos2, minas_estado, minas_ganador, minas_motivo,
            minas_ganadas, minas_perdidas, actualizado
        )
        VALUES (
            :c, :j, :priv, :m, "dificil", 0, 0, 0,
            "", "", 0, "", "[]", :cas, :mar, :tie, "[]", "[]",
            "J1", "J1", "X", "", "", "", "",
            NULL, "[]", 0, NULL,
            "", "", "", "", "", "", "[]", 0, "esperando", 0, 0,
            "", "", "", "", "", "", 0, 0, 0, "",
            :mgrid, "[]", "[]", :mdueno, "J1", "J1", "", "",
            "", "", 0, 0, "jugando", "", "",
            0, 0, :act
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
        'mgrid' => json_encode($minasIni),
        'mdueno' => json_encode($duenosIni),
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
    $miRolTriqui = '';
    if ($uidActual !== '' && $uidActual === $jxId) {
        $miRolTriqui = 'J1';
    } elseif ($uidActual !== '' && $uidActual === $joId) {
        $miRolTriqui = 'J2';
    }

    $fichaJ1 = ($modoActivo === 'ia') ? 'X' : (((string) ($sala['triqui_ficha_j1'] ?? 'X')) === 'O' ? 'O' : 'X');
    $fichaJ2 = $fichaJ1 === 'X' ? 'O' : 'X';
    $apT1 = (string) ($sala['triqui_apodo1'] ?? '') ?: 'Jugador 1';
    $apT2 = $modoActivo === 'ia' ? 'IA' : ((string) ($sala['triqui_apodo2'] ?? '') ?: 'Jugador 2');

    $ahPalabra = (string) ($sala['ahorcado_palabra'] ?? '');
    $ahLetras = json_decode($sala['ahorcado_letras'] ?? '[]', true);
    if (!is_array($ahLetras)) $ahLetras = [];
    $ahEstado = (string) ($sala['ahorcado_estado'] ?? 'esperando');
    $ahDisplay = [];
    if ($ahPalabra !== '') {
        $len = mb_strlen($ahPalabra, 'UTF-8');
        for ($i = 0; $i < $len; $i++) {
            $ch = mb_substr($ahPalabra, $i, 1, 'UTF-8');
            if ($ch === ' ') {
                $ahDisplay[] = ' ';
            } elseif ($ahEstado === 'perdio' || $ahEstado === 'gano' || in_array($ch, $ahLetras, true)) {
                $ahDisplay[] = $ch;
            } else {
                $ahDisplay[] = '_';
            }
        }
    }

    $minasGrid = json_decode($sala['minas_grid'] ?? '[]', true);
    if (!is_array($minasGrid) || count($minasGrid) !== MINAS_FILAS * MINAS_COLS) $minasGrid = [];
    $minasRevArr = json_decode($sala['minas_reveladas'] ?? '[]', true);
    $minasBanArr = json_decode($sala['minas_banderas'] ?? '[]', true);
    $minasDuenos = json_decode($sala['minas_dueno'] ?? '[]', true);
    $minasRev = array_fill_keys(array_map('intval', is_array($minasRevArr) ? $minasRevArr : []), true);
    $minasBan = array_fill_keys(array_map('intval', is_array($minasBanArr) ? $minasBanArr : []), true);
    $minasEstado = (string) ($sala['minas_estado'] ?? 'jugando');

    $celdasMinas = [];
    foreach ($minasGrid as $idxM => $valM) {
        $esRev = isset($minasRev[$idxM]);
        $esBan = isset($minasBan[$idxM]);
        $valInt = (int) $valM;
        $mostrarMina = ($minasEstado !== 'jugando' && $valInt === -1);
        $textoM = '';
        if ($mostrarMina || ($esRev && $valInt === -1)) {
            $textoM = '💣';
        } elseif ($esRev && $valInt > 0) {
            $textoM = (string) $valInt;
        } elseif ($esRev && $valInt === 0) {
            $textoM = '·';
        } elseif ($esBan && !$esRev) {
            $textoM = '🚩';
        }
        $duenoCelda = is_array($minasDuenos) ? (string) ($minasDuenos[$idxM] ?? '') : '';
        $celdasMinas[] = [
            'idx' => $idxM,
            'texto' => $textoM,
            'valor' => $valInt,
            'revelada' => $esRev || $mostrarMina,
            'mina' => ($esRev && $valInt === -1) || $mostrarMina,
            'bandera' => $esBan && !$esRev,
            'dueno' => $duenoCelda,
            'disabled' => ($minasEstado !== 'jugando' || $esRev),
        ];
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
    $miRolPpt = '';
    if ($uidActual !== '' && $uidActual === $pptId1) {
        $miRolPpt = 'J1';
    } elseif ($uidActual !== '' && $uidActual === $pptId2) {
        $miRolPpt = 'J2';
    }

    $minasId1 = (string) ($sala['minas_id1'] ?? '');
    $minasId2 = (string) ($sala['minas_id2'] ?? '');
    $miRolMinas = '';
    if ($uidActual !== '' && $uidActual === $minasId1) {
        $miRolMinas = 'J1';
    } elseif ($uidActual !== '' && $uidActual === $minasId2) {
        $miRolMinas = 'J2';
    }

    return [
        'actualizado' => (int) ($sala['actualizado'] ?? $ahora),
        'juego' => $juegoActivo,
        'modo' => $modoActivo,
        'dificultad' => in_array((string) ($sala['dificultad'] ?? 'dificil'), DIFICULTADES_VALIDAS, true)
            ? (string) $sala['dificultad'] : 'dificil',
        'turno' => (string) ($sala['turno'] ?? 'J1'),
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
            'palabra' => $ahPalabra,
            'display' => $ahDisplay,
            'pista' => (string) ($sala['ahorcado_pista'] ?? ''),
            'autor' => (string) ($sala['ahorcado_autor'] ?? ''),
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
        'minas' => [
            'estado' => $minasEstado,
            'turno' => (string) ($sala['minas_turno'] ?? 'J1'),
            'inicia' => (string) ($sala['minas_inicia'] ?? 'J1'),
            'ap1' => (string) ($sala['minas_apodo1'] ?? '') ?: 'Jugador 1',
            'ap2' => (string) ($sala['minas_apodo2'] ?? '') ?: 'Jugador 2',
            'ocupado1' => $minasId1 !== '',
            'ocupado2' => $minasId2 !== '',
            'mi_rol' => $miRolMinas,
            'aciertos1' => (int) ($sala['minas_aciertos1'] ?? 0),
            'aciertos2' => (int) ($sala['minas_aciertos2'] ?? 0),
            'ganador' => (string) ($sala['minas_ganador'] ?? ''),
            'motivo' => (string) ($sala['minas_motivo'] ?? ''),
            'ganadas' => (int) ($sala['minas_ganadas'] ?? 0),
            'perdidas' => (int) ($sala['minas_perdidas'] ?? 0),
            'total_minas' => MINAS_TOTAL,
            'celdas' => $celdasMinas,
        ],
    ];
}

$pdo = abrirBaseDatos();
$serverUid = obtenerJugadorId();
$ahoraRequest = time();
$vistasMensuales = registrarYConsultarVistasMensuales($pdo, $serverUid, $ahoraRequest);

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
            if ($codBuscado === '') {
                throw new RuntimeException('Escribe un código de sala válido.');
            }
            $stmt = $pdo->prepare('SELECT codigo FROM salas WHERE codigo = :c');
            $stmt->execute(['c' => $codBuscado]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('No existe una sala con ese código.');
            }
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

            if ($accion === 'cambiar_juego') {
                $nuevoJuego = (string) ($_POST['juego'] ?? 'triqui');
                if (!in_array($nuevoJuego, JUEGOS_VALIDOS, true)) {
                    throw new RuntimeException('Juego no válido.');
                }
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
                if (!in_array($nuevoModo, MODOS_VALIDOS, true)) {
                    throw new RuntimeException('Modo no válido.');
                }
                $pdo->prepare('
                    UPDATE salas
                    SET modo = :m, casillas = :cas, marcas = :mar, tiempos = :tie,
                        cola_x = "[]", cola_o = "[]", turno = "J1", triqui_inicia = "J1", triqui_ficha_j1 = "X",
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
                if (!in_array($nuevaDif, DIFICULTADES_VALIDAS, true)) {
                    throw new RuntimeException('Dificultad no válida.');
                }
                $pdo->prepare('UPDATE salas SET dificultad = :d, actualizado = :act WHERE codigo = :c')
                    ->execute(['d' => $nuevaDif, 'act' => max($ahora, (int) $sala['actualizado'] + 1), 'c' => $codigoSalaPost]);
                $pdo->commit();
            } elseif ($accion === 'jugar_triqui') {
                if ($sala['ganador'] !== null || (int) $sala['empate'] === 1) {
                    throw new RuntimeException('La ronda ya terminó. Inicia la siguiente ronda.');
                }
                $idx = (int) ($_POST['celda'] ?? -1);
                if ($idx < 0 || $idx > 8) {
                    throw new RuntimeException('Casilla inválida.');
                }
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

                if ($marcas[$idx] !== '') {
                    throw new RuntimeException('Esa casilla ya está ocupada.');
                }

                $turnoRol = (string) ($sala['turno'] ?? 'J1');
                if ($turnoRol !== 'J1' && $turnoRol !== 'J2') {
                    $turnoRol = 'J1';
                }

                $j1Uid = (string) ($sala['jugador_x_id'] ?? '');
                $j2Uid = (string) ($sala['jugador_o_id'] ?? '');
                $apT1 = (string) ($sala['triqui_apodo1'] ?? '');
                $apT2 = (string) ($sala['triqui_apodo2'] ?? '');

                if ($modoAct === 'ia') {
                    if ($turnoRol !== 'J1') {
                        throw new RuntimeException('Espera el movimiento de la IA (J2).');
                    }
                    if ($j1Uid === '') {
                        $j1Uid = $uid;
                    } elseif ($j1Uid !== $uid) {
                        throw new RuntimeException('Este duelo contra la IA pertenece a otro jugador (J1).');
                    }
                    if ($apodo !== '') {
                        $apT1 = $apodo;
                    }
                    $fichaJ1 = 'X';
                } else {
                    if ($turnoRol === 'J1') {
                        if ($j1Uid === '') {
                            if ($j2Uid !== '' && $j2Uid === $uid) {
                                throw new RuntimeException('Ya eres J2; espera a que J1 haga su jugada.');
                            }
                            $j1Uid = $uid;
                        } elseif ($j1Uid !== $uid) {
                            $nom1 = $apT1 !== '' ? $apT1 : 'Jugador 1';
                            throw new RuntimeException("Es el turno de {$nom1} (J1).");
                        }
                        if ($apodo !== '') $apT1 = $apodo;
                    } else {
                        if ($j2Uid === '') {
                            if ($j1Uid !== '' && $j1Uid === $uid) {
                                throw new RuntimeException('Ya eres J1; espera a que J2 haga su jugada.');
                            }
                            $j2Uid = $uid;
                        } elseif ($j2Uid !== $uid) {
                            $nom2 = $apT2 !== '' ? $apT2 : 'Jugador 2';
                            throw new RuntimeException("Es el turno de {$nom2} (J2).");
                        }
                        if ($apodo !== '') $apT2 = $apodo;
                    }
                    $fichaJ1 = (((string) ($sala['triqui_ficha_j1'] ?? 'X')) === 'O') ? 'O' : 'X';
                }

                $fichaJ2 = $fichaJ1 === 'X' ? 'O' : 'X';
                $fichaActual = ($turnoRol === 'J1') ? $fichaJ1 : $fichaJ2;

                $marcas[$idx] = $fichaActual;
                $casillas[$idx] = $fichaActual;
                $tiempos[$idx] = $ahora;
                if ($fichaActual === 'X') {
                    $colaX[] = $idx;
                } else {
                    $colaO[] = $idx;
                }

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
                    if ($ganador === 'J1') {
                        $ptsJ1 += PUNTOS_VICTORIA_TRIQUI;
                    } else {
                        $ptsJ2 += PUNTOS_VICTORIA_TRIQUI;
                    }
                    if ($modoAct !== 'ia') {
                        sumarPuntosSemana($pdo, $nombreGan, PUNTOS_VICTORIA_TRIQUI);
                    }
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'triqui', $nombreGan);
                    $hist = agregarHistorial($hist, "Triqui: ganó {$nombreGan} ({$ganador})");
                    $mensajeFinal = "¡Ganó {$nombreGan} ({$ganador})! +" . PUNTOS_VICTORIA_TRIQUI . ' pts';
                } elseif (!in_array('', $marcas, true) && $modoAct !== 'infinito') {
                    $empate = 1;
                    $empatesTot++;
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'triqui', '');
                    $hist = agregarHistorial($hist, 'Triqui: empate en el tablero');
                    $mensajeFinal = 'Empate en la ronda.';
                } else {
                    $turnoRol = ($turnoRol === 'J1') ? 'J2' : 'J1';
                    if ($modoAct === 'ia' && $turnoRol === 'J2') {
                        $iaIdx = calcularJugadaIA($marcas, (string) ($sala['dificultad'] ?? 'dificil'));
                        if ($iaIdx >= 0 && $marcas[$iaIdx] === '') {
                            $marcas[$iaIdx] = 'O';
                            $casillas[$iaIdx] = 'O';
                            $tiempos[$iaIdx] = $ahora;
                            $colaO[] = $iaIdx;
                            $evalIa = evaluarTablero($marcas);
                            if ($evalIa !== null) {
                                $ganador = 'J2';
                                $linea = $evalIa['linea'];
                                $ptsJ2 += PUNTOS_VICTORIA_TRIQUI;
                                [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'triqui', 'IA (J2)');
                                $hist = agregarHistorial($hist, 'Triqui: ganó la IA (J2)');
                                $mensajeFinal = 'La IA (J2) ganó la ronda.';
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
                        turno = :tur, jugador_x_id = :jx, jugador_o_id = :jo,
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
                $iniciaAnterior = (string) ($sala['triqui_inicia'] ?? 'J1');
                $nuevoInicia = $liberar ? 'J1' : ($iniciaAnterior === 'J1' ? 'J2' : 'J1');
                $fichaJ1Sig = ($modoAct === 'ia') ? 'X' : ($nuevoInicia === 'J1' ? 'X' : 'O');

                $casNueva = casillasVacias();
                $marNueva = array_fill(0, 9, '');
                $tieNueva = tiemposVacios();
                $colaONueva = [];
                $turnoSiguiente = $nuevoInicia;

                if ($modoAct === 'ia' && $nuevoInicia === 'J2') {
                    $iaApertura = calcularJugadaIA($marNueva, (string) ($sala['dificultad'] ?? 'dificil'));
                    if ($iaApertura >= 0) {
                        $marNueva[$iaApertura] = 'O';
                        $casNueva[$iaApertura] = 'O';
                        $tieNueva[$iaApertura] = $ahora;
                        $colaONueva[] = $iaApertura;
                        $turnoSiguiente = 'J1';
                    }
                }

                $pdo->prepare('
                    UPDATE salas
                    SET casillas = :cas, marcas = :mar, tiempos = :tie, cola_x = "[]", cola_o = :co,
                        turno = :tur, triqui_inicia = :ini, triqui_ficha_j1 = :fj1,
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
                    'co' => json_encode($colaONueva),
                    'tur' => $turnoSiguiente,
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
                if ($autorId !== '' && $autorId === $uid) {
                    throw new RuntimeException('Quien propuso la palabra no puede adivinar su propia palabra.');
                }
                $letra = normalizarPalabraAhorcado((string) ($_POST['letra'] ?? ''));
                $letra = mb_substr(str_replace(' ', '', $letra), 0, 1, 'UTF-8');
                if ($letra === '') {
                    throw new RuntimeException('Elige una letra válida.');
                }

                $palabra = (string) ($sala['ahorcado_palabra'] ?? '');
                $letras = json_decode($sala['ahorcado_letras'] ?? '[]', true);
                if (!is_array($letras)) $letras = [];
                if (in_array($letra, $letras, true)) {
                    throw new RuntimeException('Esa letra ya fue probada.');
                }
                $letras[] = $letra;

                $errores = (int) ($sala['ahorcado_errores'] ?? 0);
                $acierto = mb_strpos($palabra, $letra, 0, 'UTF-8') !== false;
                if (!$acierto) {
                    $errores++;
                }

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
                    if ($autorId !== '') {
                        sumarPuntosSemana($pdo, $autorNom, PUNTOS_VICTORIA_AHORCADO);
                    }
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
                    if ($id2 !== '' && $id2 === $uid) {
                        throw new RuntimeException('Ya eres el Jugador 2 en esta partida; no puedes ocupar ambos puestos.');
                    }
                    $id1 = $uid;
                    $ap1 = $nombreActual !== '' ? $nombreActual : 'Jugador 1';
                    $j1 = $jugada;
                } elseif ($id1 === $uid) {
                    if ($nombreActual !== '') $ap1 = $nombreActual;
                    if ($j1 !== '') {
                        throw new RuntimeException('Ya enviaste tu elección para esta ronda.');
                    }
                    $j1 = $jugada;
                } elseif ($id2 === '') {
                    $id2 = $uid;
                    $ap2 = $nombreActual !== '' ? $nombreActual : 'Jugador 2';
                    $j2 = $jugada;
                } elseif ($id2 === $uid) {
                    if ($nombreActual !== '') $ap2 = $nombreActual;
                    if ($j2 !== '') {
                        throw new RuntimeException('Ya enviaste tu elección para esta ronda.');
                    }
                    $j2 = $jugada;
                } else {
                    throw new RuntimeException('Los puestos de Jugador 1 y Jugador 2 ya están ocupados en esta partida.');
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
            } elseif ($accion === 'ppt_siguiente_ronda' || $accion === 'ppt_limpiar' || $accion === 'ppt_reset_marcador') {
                $limpiarRoles = ($accion === 'ppt_limpiar');
                $resetMarcador = ($accion === 'ppt_reset_marcador');
                $pdo->prepare('
                    UPDATE salas
                    SET ppt_j1 = "", ppt_j2 = "", ppt_resultado = "",
                        ppt_p1 = CASE WHEN :rm = 1 THEN 0 ELSE ppt_p1 END,
                        ppt_p2 = CASE WHEN :rm = 1 THEN 0 ELSE ppt_p2 END,
                        ppt_empates = CASE WHEN :rm = 1 THEN 0 ELSE ppt_empates END,
                        ppt_id1 = CASE WHEN :lim = 1 THEN "" ELSE ppt_id1 END,
                        ppt_id2 = CASE WHEN :lim = 1 THEN "" ELSE ppt_id2 END,
                        ppt_apodo1 = CASE WHEN :lim = 1 THEN "" ELSE ppt_apodo1 END,
                        ppt_apodo2 = CASE WHEN :lim = 1 THEN "" ELSE ppt_apodo2 END,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'rm' => $resetMarcador ? 1 : 0,
                    'lim' => $limpiarRoles ? 1 : 0,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'minas_accion') {
                $estadoM = (string) ($sala['minas_estado'] ?? 'jugando');
                if ($estadoM !== 'jugando') {
                    throw new RuntimeException('La partida de Buscaminas ya terminó. Inicia una nueva.');
                }
                $idx = (int) ($_POST['celda'] ?? -1);
                $tipo = (string) ($_POST['tipo'] ?? 'abrir');
                $totalCeldas = MINAS_FILAS * MINAS_COLS;
                if ($idx < 0 || $idx >= $totalCeldas) {
                    throw new RuntimeException('Casilla de Buscaminas inválida.');
                }

                $id1 = (string) ($sala['minas_id1'] ?? '');
                $id2 = (string) ($sala['minas_id2'] ?? '');
                $ap1 = (string) ($sala['minas_apodo1'] ?? '');
                $ap2 = (string) ($sala['minas_apodo2'] ?? '');
                $turnoM = (string) ($sala['minas_turno'] ?? 'J1');
                $nombreActual = $apodo !== '' ? $apodo : '';

                if ($turnoM === 'J1') {
                    if ($id1 === '') {
                        if ($id2 !== '' && $id2 === $uid) {
                            throw new RuntimeException('Ya eres J2 en este duelo; espera a que J1 haga su movimiento.');
                        }
                        $id1 = $uid;
                    } elseif ($id1 !== $uid) {
                        $nom1 = $ap1 !== '' ? $ap1 : 'Jugador 1';
                        throw new RuntimeException("Es el turno de {$nom1} (J1).");
                    }
                    if ($nombreActual !== '') $ap1 = $nombreActual;
                } else {
                    if ($id2 === '') {
                        if ($id1 !== '' && $id1 === $uid) {
                            throw new RuntimeException('Ya eres J1 en este duelo; espera a que J2 haga su movimiento.');
                        }
                        $id2 = $uid;
                    } elseif ($id2 !== $uid) {
                        $nom2 = $ap2 !== '' ? $ap2 : 'Jugador 2';
                        throw new RuntimeException("Es el turno de {$nom2} (J2).");
                    }
                    if ($nombreActual !== '') $ap2 = $nombreActual;
                }

                $grid = json_decode($sala['minas_grid'] ?? '[]', true);
                if (!is_array($grid) || count($grid) !== $totalCeldas) $grid = generarTableroMinas();
                $revArr = json_decode($sala['minas_reveladas'] ?? '[]', true);
                $banArr = json_decode($sala['minas_banderas'] ?? '[]', true);
                $duenos = json_decode($sala['minas_dueno'] ?? '[]', true);
                $rev = array_fill_keys(array_map('intval', is_array($revArr) ? $revArr : []), true);
                $ban = array_fill_keys(array_map('intval', is_array($banArr) ? $banArr : []), true);
                if (!is_array($duenos) || count($duenos) !== $totalCeldas) $duenos = array_fill(0, $totalCeldas, '');

                $ac1 = (int) ($sala['minas_aciertos1'] ?? 0);
                $ac2 = (int) ($sala['minas_aciertos2'] ?? 0);
                $ganadasM = (int) ($sala['minas_ganadas'] ?? 0);
                $perdidasM = (int) ($sala['minas_perdidas'] ?? 0);
                $ganadorM = '';
                $motivoM = '';

                $n1 = $ap1 !== '' ? $ap1 : 'Jugador 1';
                $n2 = $ap2 !== '' ? $ap2 : 'Jugador 2';
                $nombreTurno = $turnoM === 'J1' ? $n1 : $n2;
                $nombreRival = $turnoM === 'J1' ? $n2 : $n1;

                if ($tipo === 'bandera') {
                    if (isset($rev[$idx])) {
                        throw new RuntimeException('No puedes marcar una casilla ya abierta.');
                    }
                    if (isset($ban[$idx])) {
                        unset($ban[$idx]);
                    } else {
                        $ban[$idx] = true;
                    }
                    $turnoM = $turnoM === 'J1' ? 'J2' : 'J1';
                } else {
                    if (isset($ban[$idx])) {
                        throw new RuntimeException('Quita primero la bandera para abrir la casilla.');
                    }
                    if (isset($rev[$idx])) {
                        throw new RuntimeException('Esa casilla ya está abierta.');
                    }

                    if ((int) $grid[$idx] === -1) {
                        $rev[$idx] = true;
                        $duenos[$idx] = $turnoM;
                        $estadoM = 'perdio';
                        $perdidasM++;
                        if ($id1 !== '' && $id2 !== '') {
                            $ganadorM = $nombreRival;
                            $motivoM = "{$nombreTurno} detonó una mina. ¡Gana {$nombreRival}!";
                            $ganadasM++;
                            sumarPuntosSemana($pdo, $nombreRival, PUNTOS_VICTORIA_MINAS);
                            [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'minas', $nombreRival);
                            $hist = agregarHistorial($hist, "Minas: {$nombreTurno} pisó mina, ganó {$nombreRival}");
                        } else {
                            $ganadorM = 'Sin rival asignado';
                            $motivoM = "{$nombreTurno} detonó una mina en solitario (sin rival J2 asignado).";
                            $hist = agregarHistorial($hist, "Minas: {$nombreTurno} detonó una mina");
                        }
                    } else {
                        $abiertas = expandirCerosMinas($grid, $rev, $ban, $duenos, $turnoM, $idx);
                        if ($turnoM === 'J1') $ac1 += $abiertas;
                        else $ac2 += $abiertas;

                        $segurasTotales = $totalCeldas - MINAS_TOTAL;
                        if (count($rev) >= $segurasTotales) {
                            $estadoM = 'gano';
                            $ganadorM = $ac1 > $ac2 ? $n1 : ($ac2 > $ac1 ? $n2 : $nombreTurno);
                            $motivoM = "Tablero despejado. Ganó {$ganadorM} ({$n1}: {$ac1} seguras · {$n2}: {$ac2} seguras).";
                            $ganadasM++;
                            if ($id1 !== '' && $id2 !== '') {
                                sumarPuntosSemana($pdo, $ganadorM, PUNTOS_VICTORIA_MINAS);
                                [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'minas', $ganadorM);
                            }
                            $hist = agregarHistorial($hist, "Minas: tablero limpio, ganó {$ganadorM}");
                        } else {
                            $turnoM = $turnoM === 'J1' ? 'J2' : 'J1';
                        }
                    }
                }

                $pdo->prepare('
                    UPDATE salas
                    SET minas_reveladas = :rev, minas_banderas = :ban, minas_dueno = :due,
                        minas_turno = :tur, minas_id1 = :id1, minas_id2 = :id2,
                        minas_apodo1 = :ap1, minas_apodo2 = :ap2,
                        minas_aciertos1 = :ac1, minas_aciertos2 = :ac2,
                        minas_estado = :est, minas_ganador = :gan, minas_motivo = :mot,
                        minas_ganadas = :gm, minas_perdidas = :pm,
                        racha_juego = :rj, racha_quien = :rq, racha_num = :rn,
                        historial = :hist, actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'rev' => json_encode(array_keys($rev)),
                    'ban' => json_encode(array_keys($ban)),
                    'due' => json_encode($duenos),
                    'tur' => $turnoM,
                    'id1' => $id1,
                    'id2' => $id2,
                    'ap1' => $ap1,
                    'ap2' => $ap2,
                    'ac1' => $ac1,
                    'ac2' => $ac2,
                    'est' => $estadoM,
                    'gan' => $ganadorM,
                    'mot' => $motivoM,
                    'gm' => $ganadasM,
                    'pm' => $perdidasM,
                    'rj' => $rachaJ,
                    'rq' => $rachaQ,
                    'rn' => $rachaN,
                    'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE),
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'minas_reiniciar') {
                $limpiarRolesM = (string) ($_POST['limpiar_roles'] ?? '0') === '1';
                $iniciaMinAnt = (string) ($sala['minas_inicia'] ?? 'J1');
                $nuevoIniciaMin = $limpiarRolesM ? 'J1' : ($iniciaMinAnt === 'J1' ? 'J2' : 'J1');
                $totalCeldas = MINAS_FILAS * MINAS_COLS;
                $pdo->prepare('
                    UPDATE salas
                    SET minas_grid = :mgrid, minas_reveladas = "[]", minas_banderas = "[]",
                        minas_dueno = :mdueno, minas_turno = :tur, minas_inicia = :ini,
                        minas_id1 = CASE WHEN :lim = 1 THEN "" ELSE minas_id1 END,
                        minas_id2 = CASE WHEN :lim = 1 THEN "" ELSE minas_id2 END,
                        minas_apodo1 = CASE WHEN :lim = 1 THEN "" ELSE minas_apodo1 END,
                        minas_apodo2 = CASE WHEN :lim = 1 THEN "" ELSE minas_apodo2 END,
                        minas_aciertos1 = 0, minas_aciertos2 = 0,
                        minas_estado = "jugando", minas_ganador = "", minas_motivo = "",
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'mgrid' => json_encode(generarTableroMinas()),
                    'mdueno' => json_encode(array_fill(0, $totalCeldas, '')),
                    'tur' => $nuevoIniciaMin,
                    'ini' => $nuevoIniciaMin,
                    'lim' => $limpiarRolesM ? 1 : 0,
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
                    'vistas' => registrarYConsultarVistasMensuales($pdo, $uid, time()),
                ], JSON_UNESCAPED_UNICODE);
                exit;
            }

            header('Location: ?sala=' . urlencode($codigoSalaPost) . '&juego=' . urlencode($juegoAct));
            exit;
        }
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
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
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'estado' => construirEstadoSala($salaActual, time(), $serverUid),
        'vistas' => registrarYConsultarVistasMensuales($pdo, $serverUid, time()),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$top10Semanal = obtenerTop10Semana($pdo);
$estadoInicial = $salaActual ? construirEstadoSala($salaActual, time(), $serverUid) : null;
$juegoActivo = $estadoInicial['juego'] ?? 'triqui';

function formatearComparativaMensual(array $v): string {
    $act = (int) ($v['actual'] ?? 0);
    $ant = (int) ($v['anterior'] ?? 0);
    $diff = (int) ($v['diferencia'] ?? 0);
    $pct = (float) ($v['porcentaje'] ?? 0);
    $tend = (string) ($v['tendencia'] ?? 'igual');
    $mesAct = (string) ($v['mes_actual'] ?? '');
    $mesAnt = (string) ($v['mes_anterior'] ?? '');

    if ($tend === 'subio') {
        return "{$act} únicas ({$mesAct}) · +{$diff} (+{$pct}%) vs {$ant} en {$mesAnt}";
    }
    if ($tend === 'bajo') {
        return "{$act} únicas ({$mesAct}) · {$diff} ({$pct}%) vs {$ant} en {$mesAnt}";
    }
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
      --bg: #050811;
      --surface: rgba(13, 20, 34, 0.86);
      --surface-strong: rgba(18, 28, 46, 0.94);
      --surface-tile: rgba(24, 36, 58, 0.92);
      --border: rgba(96, 130, 182, 0.24);
      --border-strong: rgba(56, 189, 248, 0.45);
      --txt: #f4f7fc;
      --muted: #98abc9;
      --cyan: #38bdf8;
      --indigo: #818cf8;
      --emerald: #22c55e;
      --amber: #f59e0b;
      --rose: #fb7185;
      --danger: #ef4444;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
      color: var(--txt);
      min-height: 100vh;
      background-color: var(--bg);
      background-image:
        radial-gradient(circle at 12% 8%, rgba(56, 189, 248, 0.22), transparent 36%),
        radial-gradient(circle at 86% 12%, rgba(129, 140, 248, 0.20), transparent 38%),
        radial-gradient(circle at 50% 96%, rgba(245, 158, 11, 0.12), transparent 44%),
        linear-gradient(rgba(148, 163, 184, 0.04) 1px, transparent 1px),
        linear-gradient(90deg, rgba(148, 163, 184, 0.04) 1px, transparent 1px),
        linear-gradient(180deg, #090f1d 0%, #060912 60%, #04060c 100%);
      background-size: auto, auto, auto, 36px 36px, 36px 36px, auto;
      background-attachment: fixed;
    }
    .wrap {
      max-width: 1180px;
      margin: 0 auto;
      padding: 20px 16px 56px;
    }
    .topbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      padding: 14px 20px;
      background: var(--surface-strong);
      border: 1px solid var(--border);
      border-radius: 18px;
      margin-bottom: 20px;
      backdrop-filter: blur(14px);
      box-shadow: 0 12px 32px rgba(0, 0, 0, 0.35);
    }
    .brand-group {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }
    .brand-logo {
      width: 34px;
      height: 34px;
      border-radius: 10px;
      background: linear-gradient(135deg, var(--cyan), var(--indigo));
      display: inline-flex;
      align-items: center;
      justify-content: center;
      font-weight: 900;
      color: #050811;
      font-size: 1rem;
      box-shadow: 0 4px 14px rgba(56, 189, 248, 0.35);
    }
    .brand-title {
      font-size: 1.2rem;
      font-weight: 800;
      letter-spacing: 0.2px;
    }
    .pill-creator {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(56, 189, 248, 0.14);
      border: 1px solid rgba(56, 189, 248, 0.38);
      color: #bae6fd;
      padding: 5px 12px;
      border-radius: 999px;
      font-size: 0.82rem;
      font-weight: 700;
    }
    .pill-vistas {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: rgba(245, 158, 11, 0.14);
      border: 1px solid rgba(245, 158, 11, 0.38);
      color: #fde68a;
      padding: 5px 12px;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 600;
    }
    .grid-main {
      display: grid;
      grid-template-columns: 1.6fr 1fr;
      gap: 20px;
      align-items: start;
    }
    @media (max-width: 880px) {
      .grid-main { grid-template-columns: 1fr; }
    }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 20px;
      padding: 20px;
      backdrop-filter: blur(12px);
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.35);
    }
    .card + .card { margin-top: 18px; }
    .card-header {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 10px;
      margin-bottom: 14px;
    }
    .ad-box {
      background: linear-gradient(135deg, rgba(245, 158, 11, 0.11), rgba(129, 140, 248, 0.10));
      border: 1px dashed rgba(245, 158, 11, 0.48);
      border-radius: 16px;
      padding: 15px 18px;
      margin-top: 18px;
    }
    .ad-tag {
      display: inline-block;
      font-size: 0.7rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.7px;
      color: #fde68a;
      background: rgba(245, 158, 11, 0.2);
      border: 1px solid rgba(245, 158, 11, 0.38);
      border-radius: 999px;
      padding: 2px 9px;
      margin-bottom: 8px;
    }
    .ad-media {
      display: block;
      width: 100%;
      max-height: 240px;
      object-fit: cover;
      border-radius: 12px;
      border: 1px solid var(--border);
      background: #060912;
      margin-bottom: 8px;
    }
    .ad-caption-title { font-weight: 700; margin-bottom: 2px; }
    .ad-caption-text { margin: 0; font-size: 0.85rem; }

    h1, h2, h3 { margin: 0 0 8px; }
    h1 { font-size: 1.45rem; }
    h2 { font-size: 1.1rem; }
    .muted { color: var(--muted); font-size: 0.9rem; line-height: 1.45; }
    .row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }

    .input, select {
      background: var(--surface-tile);
      color: var(--txt);
      border: 1px solid var(--border);
      border-radius: 11px;
      padding: 10px 13px;
      font-size: 0.92rem;
      outline: none;
      transition: border-color 0.15s ease;
    }
    .input:focus, select:focus { border-color: var(--cyan); }

    .btn {
      border: 1px solid transparent;
      border-radius: 11px;
      padding: 10px 15px;
      font-size: 0.9rem;
      font-weight: 700;
      cursor: pointer;
      color: var(--txt);
      background: var(--surface-tile);
      text-decoration: none;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      transition: transform 0.08s ease, filter 0.15s ease, border-color 0.15s ease;
    }
    .btn:hover { filter: brightness(1.1); }
    .btn:active { transform: scale(0.98); }
    .btn-primary { background: linear-gradient(135deg, #0284c7, #4f46e5); }
    .btn-ok { background: linear-gradient(135deg, #16a34a, #059669); }
    .btn-gold { background: linear-gradient(135deg, #d97706, #b45309); }
    .btn-sec { background: var(--surface-tile); border-color: var(--border); }
    .btn-danger { background: rgba(239, 68, 68, 0.16); border-color: rgba(239, 68, 68, 0.45); color: #fecaca; }

    .alert-err {
      background: rgba(239, 68, 68, 0.16);
      border: 1px solid rgba(239, 68, 68, 0.5);
      color: #fecaca;
      padding: 11px 15px;
      border-radius: 13px;
      margin-bottom: 16px;
      font-size: 0.92rem;
    }
    .banner-estado {
      background: linear-gradient(135deg, rgba(56, 189, 248, 0.15), rgba(129, 140, 248, 0.12));
      border: 1px solid var(--border-strong);
      border-radius: 13px;
      padding: 12px 15px;
      margin-bottom: 14px;
      font-weight: 700;
    }

    .scoreboard {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
      margin-bottom: 16px;
    }
    .score-box {
      background: var(--surface-tile);
      border: 1px solid var(--border);
      border-radius: 14px;
      padding: 11px 12px;
      text-align: center;
    }
    .score-box.j1 { border-top: 3px solid var(--cyan); }
    .score-box.j2 { border-top: 3px solid var(--rose); }
    .score-box.emp { border-top: 3px solid var(--amber); }
    .score-box .lbl { font-size: 0.76rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.4px; }
    .score-box .val { font-size: 1.45rem; font-weight: 900; margin-top: 3px; }

    .roles-bar {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-bottom: 14px;
    }
    .rol-card {
      background: var(--surface-tile);
      border: 1px solid var(--border);
      border-radius: 13px;
      padding: 10px 13px;
      transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }
    .rol-card.activo {
      border-color: var(--cyan);
      box-shadow: 0 0 0 1px rgba(56, 189, 248, 0.3);
    }
    .rol-card.turno-ahora {
      background: rgba(56, 189, 248, 0.10);
    }

    .triqui-grid {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 11px;
      max-width: 360px;
      margin: 16px auto;
    }
    .celda-t {
      aspect-ratio: 1 / 1;
      border-radius: 16px;
      border: 1px solid var(--border);
      background: var(--surface-tile);
      color: var(--txt);
      font-size: 2.25rem;
      font-weight: 900;
      cursor: pointer;
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      transition: transform 0.08s ease, border-color 0.15s ease, background 0.15s ease;
    }
    .celda-t:hover { border-color: var(--cyan); }
    .celda-t.ficha-x { color: var(--cyan); }
    .celda-t.ficha-o { color: var(--rose); }
    .celda-t.ganadora {
      border-color: var(--emerald);
      box-shadow: 0 0 0 2px rgba(34, 197, 94, 0.35);
      background: rgba(34, 197, 94, 0.14);
    }
    .ttl-chip {
      position: absolute;
      bottom: 6px;
      right: 9px;
      font-size: 0.72rem;
      font-weight: 800;
      color: var(--amber);
    }

    .ahorcado-stage {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 18px;
      background: var(--surface-tile);
      border: 1px solid var(--border);
      border-radius: 16px;
      padding: 14px;
      margin: 12px 0;
    }
    .ahorcado-svg-wrap {
      width: 150px;
      height: 165px;
      flex: 0 0 auto;
      display: flex;
      align-items: center;
      justify-content: center;
      background: rgba(6, 10, 19, 0.75);
      border-radius: 12px;
      border: 1px solid var(--border);
    }
    .ahorcado-body-part {
      stroke: var(--rose);
      stroke-width: 3.5;
      stroke-linecap: round;
      stroke-linejoin: round;
      fill: none;
      display: none;
    }
    .ahorcado-body-part.visible { display: inline; }

    .palabra-slots {
      display: flex;
      flex-wrap: wrap;
      gap: 8px;
      margin: 10px 0 6px;
      font-size: 1.5rem;
      font-weight: 800;
    }
    .slot-let {
      min-width: 34px;
      height: 44px;
      border-bottom: 3px solid var(--cyan);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      background: rgba(13, 20, 34, 0.75);
      border-radius: 8px 8px 0 0;
      padding: 0 6px;
    }
    .letras-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(38px, 1fr));
      gap: 6px;
      margin-top: 10px;
    }
    .btn-letra {
      padding: 8px 0;
      border-radius: 9px;
      border: 1px solid var(--border);
      background: var(--surface-tile);
      color: var(--txt);
      font-weight: 700;
      cursor: pointer;
    }
    .btn-letra:disabled { opacity: 0.32; cursor: not-allowed; }

    .ppt-btns {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
      margin: 14px 0;
    }
    .btn-ppt {
      padding: 18px 10px;
      border-radius: 15px;
      border: 1px solid var(--border);
      background: var(--surface-tile);
      color: var(--txt);
      font-size: 1rem;
      font-weight: 800;
      cursor: pointer;
    }
    .btn-ppt:hover { border-color: var(--cyan); }

    .minas-grid {
      display: grid;
      grid-template-columns: repeat(6, 1fr);
      gap: 7px;
      max-width: 390px;
      margin: 14px auto;
    }
    .celda-m {
      aspect-ratio: 1 / 1;
      border-radius: 11px;
      border: 1px solid var(--border);
      background: var(--surface-tile);
      color: var(--txt);
      font-weight: 800;
      font-size: 0.95rem;
      cursor: pointer;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    .celda-m.rev { background: #0c1424; border-color: #2c3d5c; cursor: default; }
    .celda-m.mina { background: rgba(239, 68, 68, 0.25); border-color: var(--danger); }
    .celda-m.due-j1 { box-shadow: inset 0 -3px 0 var(--cyan); }
    .celda-m.due-j2 { box-shadow: inset 0 -3px 0 var(--rose); }

    .rank-list, .hist-list {
      list-style: none;
      margin: 0;
      padding: 0;
      display: flex;
      flex-direction: column;
      gap: 8px;
    }
    .rank-item, .hist-item {
      background: var(--surface-tile);
      border: 1px solid var(--border);
      border-radius: 11px;
      padding: 9px 12px;
      font-size: 0.88rem;
      display: flex;
      justify-content: space-between;
      gap: 8px;
    }
    .toast {
      position: fixed;
      bottom: 18px;
      right: 18px;
      background: #0d1526;
      color: var(--txt);
      border: 1px solid var(--cyan);
      padding: 10px 15px;
      border-radius: 12px;
      font-weight: 700;
      opacity: 0;
      pointer-events: none;
      transform: translateY(8px);
      transition: opacity 0.2s ease, transform 0.2s ease;
      z-index: 99;
    }
    .toast.show { opacity: 1; transform: translateY(0); }
  </style>
</head>
<body>
<div class="wrap">
  <header class="topbar">
    <div class="brand-group">
      <span class="brand-logo">AM</span>
      <span class="brand-title">Arena Multijugador</span>
      <span class="pill-creator">Creador: Stiven Cano</span>
      <span id="vistasMensualesBadge" class="pill-vistas">Vistas: <?= htmlspecialchars(formatearComparativaMensual($vistasMensuales), ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <div class="row">
      <input id="inputApodo" class="input" type="text" maxlength="20" placeholder="Tu apodo (opcional)" style="width:185px;" />
      <?php if ($salaActual): ?>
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
        <h1>Crear o entrar a una sala</h1>
        <p class="muted">Abre una sala nueva eligiendo juego y modo, o escribe el código de una sala ya creada para unirte como J2.</p>

        <form method="POST" class="row" style="margin-top:16px;" onsubmit="return prepararForm(this);">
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

        <hr style="border:0;border-top:1px solid var(--border);margin:20px 0;" />

        <form method="POST" class="row" onsubmit="return prepararForm(this);">
          <input type="hidden" name="accion" value="entrar_codigo" />
          <input type="hidden" name="apodo" value="" />
          <input type="hidden" name="uid" value="" />
          <input type="text" name="codigo_ingreso" class="input" maxlength="8" placeholder="Código (ej. A1B2C)" style="text-transform:uppercase;width:185px;" />
          <button type="submit" class="btn btn-ok">Entrar a sala</button>
        </form>

        <?php renderizarPublicidad('inicio'); ?>
      </section>

      <aside>
        <div class="card">
          <h2>Ranking Semanal (Top 10)</h2>
          <p class="muted">Puntos acumulados en la semana actual. Se conservan aunque cambies de juego o reinicies rondas.</p>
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

        <?php renderizarPublicidad('lateral'); ?>
      </aside>
    </div>
  <?php else: ?>
    <div class="grid-main">
      <section class="card">
        <div class="card-header">
          <div>
            <h1 id="tituloJuegoActivo" style="margin-bottom:2px;"><?= htmlspecialchars(strtoupper(NOMBRES_JUEGO[$juegoActivo] ?? 'JUEGO'), ENT_QUOTES, 'UTF-8') ?></h1>
            <div class="muted">
              Sala <strong><?= htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') ?></strong>
              <span id="subTurnoTriqui" style="<?= $juegoActivo === 'triqui' ? '' : 'display:none;' ?>">
                · Turno: <strong id="turnoHeaderVal"><?= htmlspecialchars((string) $estadoInicial['turno'], ENT_QUOTES, 'UTF-8') ?></strong>
                <span id="miRolTriquiVal"><?= ($estadoInicial['mi_rol_triqui'] ?? '') !== '' ? ' · Eres ' . htmlspecialchars((string) $estadoInicial['mi_rol_triqui'], ENT_QUOTES, 'UTF-8') : '' ?></span>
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
            <div class="lbl">Empates</div>
            <div class="val" id="empVal"><?= (int) $estadoInicial['empates'] ?></div>
          </div>
        </div>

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
              <button type="button" class="btn btn-ok" onclick="enviarAccion('reiniciar_triqui', {})">Siguiente ronda (alternar salida)</button>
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
            <input id="inputPalabraAh" type="text" class="input" placeholder="Palabra secreta" style="flex:1;min-width:140px;" />
            <input id="inputPistaAh" type="text" class="input" placeholder="Pista (opcional)" style="flex:1;min-width:140px;" />
            <button type="button" class="btn btn-primary" onclick="definirPalabraAh()">Proponer palabra</button>
            <button type="button" class="btn btn-ok" onclick="enviarAccion('ahorcado_aleatoria', {})">Aleatoria</button>
          </div>

          <div class="ahorcado-stage">
            <div class="ahorcado-svg-wrap">
              <svg viewBox="0 0 140 155" width="136" height="150" aria-label="Dibujo de Ahorcado">
                <!-- Horca base -->
                <line x1="16" y1="142" x2="88" y2="142" stroke="#98abc9" stroke-width="4" stroke-linecap="round" />
                <line x1="44" y1="142" x2="44" y2="16" stroke="#98abc9" stroke-width="4" stroke-linecap="round" />
                <line x1="44" y1="16" x2="98" y2="16" stroke="#98abc9" stroke-width="4" stroke-linecap="round" />
                <line x1="98" y1="16" x2="98" y2="34" stroke="#98abc9" stroke-width="3" stroke-linecap="round" />
                <!-- Partes progresivas según errores (1 a 6) -->
                <circle id="ahPart1" class="ahorcado-body-part" cx="98" cy="48" r="14" />
                <line id="ahPart2" class="ahorcado-body-part" x1="98" y1="62" x2="98" y2="100" />
                <line id="ahPart3" class="ahorcado-body-part" x1="98" y1="72" x2="78" y2="90" />
                <line id="ahPart4" class="ahorcado-body-part" x1="98" y1="72" x2="118" y2="90" />
                <line id="ahPart5" class="ahorcado-body-part" x1="98" y1="100" x2="80" y2="126" />
                <line id="ahPart6" class="ahorcado-body-part" x1="98" y1="100" x2="116" y2="126" />
              </svg>
            </div>
            <div style="flex:1;min-width:200px;">
              <div id="infoAhorcado" class="muted"></div>
              <div id="slotsAhorcado" class="palabra-slots"></div>
              <div id="ahAccionesRonda" style="margin-top:8px;display:none;">
                <button type="button" class="btn btn-ok" onclick="enviarAccion('ahorcado_aleatoria', {})">Nueva palabra aleatoria</button>
              </div>
            </div>
          </div>

          <div id="letrasAhorcado" class="letras-grid"></div>
        </div>

        <!-- PANEL PIEDRA PAPEL O TIJERA -->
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
            <button type="button" class="btn-ppt" onclick="elegirPpt('piedra')">🪨 Piedra</button>
            <button type="button" class="btn-ppt" onclick="elegirPpt('papel')">📄 Papel</button>
            <button type="button" class="btn-ppt" onclick="elegirPpt('tijera')">✂️ Tijera</button>
          </div>
          <div class="row">
            <button type="button" class="btn btn-ok" onclick="enviarAccion('ppt_siguiente_ronda', {})">Siguiente ronda (mismos jugadores)</button>
            <button type="button" class="btn btn-sec" onclick="enviarAccion('ppt_reset_marcador', {})">Reiniciar marcador PPT</button>
            <button type="button" class="btn btn-danger" onclick="enviarAccion('ppt_limpiar', {})">Liberar puestos J1/J2</button>
          </div>
        </div>

        <!-- PANEL BUSCAMINAS DUELO -->
        <div id="panelMinas" style="<?= $juegoActivo === 'minas' ? '' : 'display:none;' ?>">
          <div class="roles-bar">
            <div id="rolMinas1" class="rol-card">
              <strong id="apMinas1">Jugador 1</strong>
              <div id="estMinas1" class="muted">Seguras: 0</div>
            </div>
            <div id="rolMinas2" class="rol-card">
              <strong id="apMinas2">Jugador 2</strong>
              <div id="estMinas2" class="muted">Seguras: 0</div>
            </div>
          </div>
          <div class="row" style="justify-content:space-between;margin-bottom:8px;">
            <div class="row">
              <button type="button" id="btnModoAbrir" class="btn btn-gold" onclick="setModoMina('abrir')">🔍 Abrir casilla</button>
              <button type="button" id="btnModoBandera" class="btn btn-sec" onclick="setModoMina('bandera')">🚩 Bandera</button>
            </div>
            <div class="row">
              <button type="button" class="btn btn-ok" onclick="enviarAccion('minas_reiniciar', {limpiar_roles: '0'})">Siguiente ronda (alternar salida)</button>
              <button type="button" class="btn btn-danger" onclick="enviarAccion('minas_reiniciar', {limpiar_roles: '1'})">Liberar J1/J2</button>
            </div>
          </div>
          <div id="turnoMinasTexto" class="muted" style="margin-bottom:6px;"></div>
          <div id="gridMinas" class="minas-grid"></div>
        </div>

        <?php renderizarPublicidad('sala'); ?>
      </section>

      <aside>
        <div class="card">
          <h2>Reglas y Apuesta</h2>
          <div id="reglasBox"></div>
          <div class="row" style="margin-top:12px;">
            <input id="inputApuesta" type="text" class="input" maxlength="120" placeholder="Apuesta o reto de sala..." style="flex:1;" />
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
  const PTS_MINAS = <?= PUNTOS_VICTORIA_MINAS ?>;
  const MINAS_TOTAL_JS = <?= MINAS_TOTAL ?>;

  const uidEstableKey = 'jg_uid_estable';
  const miUid = (localStorage.getItem(uidEstableKey) || SERVER_UID || '').trim();
  if (miUid) {
    localStorage.setItem(uidEstableKey, miUid);
  }

  const apodoKey = 'apodo_jugador_arena';
  const inputApodo = document.getElementById('inputApodo');
  if (inputApodo) {
    inputApodo.value = localStorage.getItem(apodoKey) || '';
    inputApodo.addEventListener('input', () => {
      localStorage.setItem(apodoKey, inputApodo.value.trim());
    });
  }

  function obtenerApodo() {
    return (inputApodo ? inputApodo.value : (localStorage.getItem(apodoKey) || '')).trim();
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
    if (!msg) {
      box.style.display = 'none';
      box.textContent = '';
      return;
    }
    box.textContent = msg;
    box.style.display = 'block';
    setTimeout(() => {
      if (box.textContent === msg) box.style.display = 'none';
    }, 3600);
  }

  function formatearVistasJs(v) {
    if (!v || typeof v.actual !== 'number') return '';
    const act = Number(v.actual || 0);
    const ant = Number(v.anterior || 0);
    const diff = Number(v.diferencia || 0);
    const pct = Number(v.porcentaje || 0);
    const mesAct = v.mes_actual || '';
    const mesAnt = v.mes_anterior || '';
    if (v.tendencia === 'subio') return `${act} únicas (${mesAct}) · +${diff} (+${pct}%) vs ${ant} en ${mesAnt}`;
    if (v.tendencia === 'bajo') return `${act} únicas (${mesAct}) · ${diff} (${pct}%) vs ${ant} en ${mesAnt}`;
    return `${act} únicas (${mesAct}) · Igual que ${mesAnt} (${ant})`;
  }

  window.copiarCodigo = function () {
    navigator.clipboard?.writeText(SALA_COD).catch(() => {});
    mostrarToast('Código ' + SALA_COD + ' copiado');
  };

  window.copiarEnlace = function () {
    navigator.clipboard?.writeText(window.location.href).catch(() => {});
    mostrarToast('Enlace de sala copiado');
  };

  if (!SALA_COD) return;

  let estadoActual = <?= json_encode($estadoInicial, JSON_UNESCAPED_UNICODE) ?>;
  let ultimoEstado = Number(estadoActual?.actualizado || 0);
  let rafagaHastaMs = 0;
  let enviandoAccion = false;
  let consultando = false;

  function activarRafaga(ms = 4500) {
    rafagaHastaMs = Math.max(rafagaHastaMs, Date.now() + ms);
  }

  window.enviarAccion = async function (accion, extra = {}) {
    if (enviandoAccion) return;
    enviandoAccion = true;
    mostrarError('');
    activarRafaga(4500);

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
      } else {
        if (data.estado) {
          estadoActual = data.estado;
          ultimoEstado = Number(data.estado.actualizado || Date.now() / 1000);
          renderizarTodo(data.estado);
        }
        if (Array.isArray(data.ranking)) {
          renderizarRanking(data.ranking);
        }
        if (data.vistas) {
          const badge = document.getElementById('vistasMensualesBadge');
          const txt = formatearVistasJs(data.vistas);
          if (badge && txt) badge.textContent = 'Vistas: ' + txt;
        }
      }
    } catch (e) {
      mostrarError('Error de conexión con la sala.');
    } finally {
      enviandoAccion = false;
    }
  };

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
    enviarAccion('guardar_apuesta', { apuesta: ap });
  };

  let modoMina = localStorage.getItem('modo_mina_' + SALA_COD) === 'bandera' ? 'bandera' : 'abrir';
  window.setModoMina = function (m) {
    modoMina = m === 'bandera' ? 'bandera' : 'abrir';
    localStorage.setItem('modo_mina_' + SALA_COD, modoMina);
    const bA = document.getElementById('btnModoAbrir');
    const bB = document.getElementById('btnModoBandera');
    if (bA && bB) {
      bA.className = 'btn ' + (modoMina === 'abrir' ? 'btn-gold' : 'btn-sec');
      bB.className = 'btn ' + (modoMina === 'bandera' ? 'btn-gold' : 'btn-sec');
    }
  };
  window.setModoMina(modoMina);
  window.accionMina = (celda) => enviarAccion('minas_accion', { celda, tipo: modoMina });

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

  function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, (s) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[s]));
  }

  function renderizarTodo(data) {
    if (!data) return;
    const juego = data.juego || 'triqui';
    const modo = data.modo || 'decision';
    const dif = data.dificultad || 'dificil';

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
    const tHdr = document.getElementById('turnoHeaderVal');
    if (tHdr) {
      const fichaTurno = data.turno === 'J1' ? (data.triqui_ficha_j1 || 'X') : (data.triqui_ficha_j2 || 'O');
      tHdr.textContent = `${data.turno || 'J1'} (${fichaTurno})`;
    }
    const rolT = document.getElementById('miRolTriquiVal');
    if (rolT) rolT.textContent = data.mi_rol_triqui ? ` · Eres ${data.mi_rol_triqui}` : '';

    const lbl1 = document.getElementById('lblPts1');
    const lbl2 = document.getElementById('lblPts2');
    if (lbl1 && lbl2) {
      if (juego === 'triqui' && modo === 'ia') {
        lbl1.textContent = 'Puntos J1 (Tú)';
        lbl2.textContent = 'Puntos J2 (IA)';
      } else {
        lbl1.textContent = 'Puntos J1';
        lbl2.textContent = 'Puntos J2';
      }
    }

    document.getElementById('ptsXVal').textContent = Number(data.puntos_x || 0);
    document.getElementById('ptsOVal').textContent = Number(data.puntos_o || 0);
    document.getElementById('empVal').textContent = Number(data.empates || 0);

    document.getElementById('panelTriqui').style.display = juego === 'triqui' ? '' : 'none';
    document.getElementById('panelAhorcado').style.display = juego === 'ahorcado' ? '' : 'none';
    document.getElementById('panelPpt').style.display = juego === 'ppt' ? '' : 'none';
    document.getElementById('panelMinas').style.display = juego === 'minas' ? '' : 'none';

    const banner = document.getElementById('bannerEstado');
    let msgBanner = '';
    if (juego === 'triqui' && data.mensaje_final) msgBanner = data.mensaje_final;
    if (juego === 'ahorcado') {
      if (data.ahorcado?.estado === 'gano') msgBanner = `¡Adivinaron la palabra! Ganó ${data.ahorcado.ganador} (+${PTS_AH} pts)`;
      else if (data.ahorcado?.estado === 'perdio') msgBanner = `Se agotaron los 6 intentos. Palabra: ${data.ahorcado.palabra}. Ganó ${data.ahorcado.ganador}`;
    }
    if (juego === 'ppt' && data.ppt?.resultado) msgBanner = data.ppt.resultado;
    if (juego === 'minas' && data.minas?.motivo) msgBanner = data.minas.motivo;

    if (msgBanner) {
      banner.textContent = msgBanner;
      banner.style.display = 'block';
    } else {
      banner.style.display = 'none';
    }

    const tr1 = document.getElementById('rolTriqui1');
    const tr2 = document.getElementById('rolTriqui2');
    if (tr1) {
      tr1.className = 'rol-card'
        + (data.mi_rol_triqui === 'J1' ? ' activo' : '')
        + (data.turno === 'J1' && !data.ganador && !data.empate ? ' turno-ahora' : '');
    }
    if (tr2) {
      tr2.className = 'rol-card'
        + (data.mi_rol_triqui === 'J2' ? ' activo' : '')
        + (data.turno === 'J2' && !data.ganador && !data.empate ? ' turno-ahora' : '');
    }
    const apT1 = document.getElementById('apTriqui1');
    const apT2 = document.getElementById('apTriqui2');
    const estT1 = document.getElementById('estTriqui1');
    const estT2 = document.getElementById('estTriqui2');
    if (apT1) apT1.textContent = `${data.triqui_ap1 || 'Jugador 1'} (J1)` + (data.mi_rol_triqui === 'J1' ? ' · Tú' : '');
    if (apT2) apT2.textContent = `${data.triqui_ap2 || 'Jugador 2'} (J2)` + (data.mi_rol_triqui === 'J2' ? ' · Tú' : '');
    if (estT1) {
      const sal1 = data.triqui_inicia === 'J1' ? ' · Abre ronda' : '';
      estT1.textContent = `Ficha ${data.triqui_ficha_j1 || 'X'}${sal1}` + (!data.triqui_ocupado1 ? ' · Libre' : '');
    }
    if (estT2) {
      const sal2 = data.triqui_inicia === 'J2' ? ' · Abre ronda' : '';
      estT2.textContent = `Ficha ${data.triqui_ficha_j2 || 'O'}${sal2}` + (!data.triqui_ocupado2 ? ' · Libre' : '');
    }

    const lineaSet = new Set(Array.isArray(data.linea) ? data.linea.map(Number) : []);
    document.querySelectorAll('#gridTriqui .celda-t').forEach((btn) => {
      const idx = Number(btn.getAttribute('data-celda'));
      const marca = (data.marcas && data.marcas[idx]) || '';
      const ttl = (data.restantes && data.restantes[idx] !== null && data.restantes[idx] !== undefined)
        ? Number(data.restantes[idx]) : null;
      btn.className = 'celda-t'
        + (marca === 'X' ? ' ficha-x' : (marca === 'O' ? ' ficha-o' : ''))
        + (lineaSet.has(idx) ? ' ganadora' : '');
      btn.innerHTML = escapeHtml(marca) + (ttl !== null ? `<span class="ttl-chip">${ttl}s</span>` : '');
    });

    const ah = data.ahorcado || {};
    const erroresAh = Math.max(0, Math.min(6, Number(ah.errores || 0)));
    for (let p = 1; p <= 6; p++) {
      const elPart = document.getElementById('ahPart' + p);
      if (elPart) {
        elPart.classList.toggle('visible', p <= erroresAh);
      }
    }
    const ahAccRonda = document.getElementById('ahAccionesRonda');
    if (ahAccRonda) {
      ahAccRonda.style.display = (ah.estado === 'gano' || ah.estado === 'perdio') ? '' : 'none';
    }
    const infoAh = document.getElementById('infoAhorcado');
    if (infoAh) {
      const pistaTxt = ah.pista ? ` · Pista: "${ah.pista}"` : '';
      const autorTxt = ah.autor ? ` · Propuesta por: ${ah.autor}` : '';
      infoAh.textContent = `Errores: ${erroresAh}/6${pistaTxt}${autorTxt}`;
    }
    const slotsAh = document.getElementById('slotsAhorcado');
    if (slotsAh) {
      const disp = Array.isArray(ah.display) ? ah.display : [];
      slotsAh.innerHTML = disp.length
        ? disp.map((ch) => ch === ' ' ? '<span style="width:14px;"></span>' : `<span class="slot-let">${escapeHtml(ch)}</span>`).join('')
        : '<span class="muted">Propón una palabra o genera una aleatoria para empezar.</span>';
    }
    const letrasBox = document.getElementById('letrasAhorcado');
    if (letrasBox) {
      const usadas = new Set(Array.isArray(ah.letras) ? ah.letras : []);
      const abecedario = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ'.split('');
      letrasBox.innerHTML = abecedario.map((l) => {
        const dis = usadas.has(l) || ah.estado !== 'jugando';
        return `<button type="button" class="btn-letra" ${dis ? 'disabled' : ''} onclick="enviarAccion('ahorcado_letra',{letra:'${l}'})">${l}</button>`;
      }).join('');
    }

    const ppt = data.ppt || {};
    const r1 = document.getElementById('rolPpt1');
    const r2 = document.getElementById('rolPpt2');
    if (r1) r1.className = 'rol-card' + (ppt.mi_rol === 'J1' ? ' activo' : '');
    if (r2) r2.className = 'rol-card' + (ppt.mi_rol === 'J2' ? ' activo' : '');
    document.getElementById('apPpt1').textContent = (ppt.ap1 || 'Jugador 1') + (ppt.mi_rol === 'J1' ? ' (Tú)' : '');
    document.getElementById('apPpt2').textContent = (ppt.ap2 || 'Jugador 2') + (ppt.mi_rol === 'J2' ? ' (Tú)' : '');
    document.getElementById('estPpt1').textContent = ppt.resultado
      ? `Eligió: ${ppt.j1_jugada || '—'} · Pts: ${Number(ppt.p1 || 0)}`
      : (ppt.j1_eligio ? 'Elección lista (oculta)' : (ppt.ocupado1 ? 'Pensando...' : 'Libre para tomar'));
    document.getElementById('estPpt2').textContent = ppt.resultado
      ? `Eligió: ${ppt.j2_jugada || '—'} · Pts: ${Number(ppt.p2 || 0)}`
      : (ppt.j2_eligio ? 'Elección lista (oculta)' : (ppt.ocupado2 ? 'Pensando...' : 'Libre para tomar'));

    const min = data.minas || {};
    const mr1 = document.getElementById('rolMinas1');
    const mr2 = document.getElementById('rolMinas2');
    if (mr1) mr1.className = 'rol-card' + (min.mi_rol === 'J1' ? ' activo' : '') + (min.turno === 'J1' && min.estado === 'jugando' ? ' turno-ahora' : '');
    if (mr2) mr2.className = 'rol-card' + (min.mi_rol === 'J2' ? ' activo' : '') + (min.turno === 'J2' && min.estado === 'jugando' ? ' turno-ahora' : '');
    document.getElementById('apMinas1').textContent = (min.ap1 || 'Jugador 1') + (min.mi_rol === 'J1' ? ' (Tú)' : '');
    document.getElementById('apMinas2').textContent = (min.ap2 || 'Jugador 2') + (min.mi_rol === 'J2' ? ' (Tú)' : '');
    document.getElementById('estMinas1').textContent = `Seguras: ${Number(min.aciertos1 || 0)}` + (min.inicia === 'J1' ? ' · Abre ronda' : '');
    document.getElementById('estMinas2').textContent = `Seguras: ${Number(min.aciertos2 || 0)}` + (min.inicia === 'J2' ? ' · Abre ronda' : '');

    const tMin = document.getElementById('turnoMinasTexto');
    if (tMin) {
      const nomT = min.turno === 'J1' ? (min.ap1 || 'Jugador 1') : (min.ap2 || 'Jugador 2');
      tMin.textContent = min.estado === 'jugando'
        ? `Turno actual: ${nomT} (${min.turno}) · Minas ocultas: ${Number(min.total_minas || MINAS_TOTAL_JS)}`
        : `Partida finalizada · Ganador: ${min.ganador || '—'}`;
    }

    const gMin = document.getElementById('gridMinas');
    if (gMin && Array.isArray(min.celdas)) {
      gMin.innerHTML = min.celdas.map((c) => {
        const cls = 'celda-m'
          + (c.revelada ? ' rev' : '')
          + (c.mina ? ' mina' : '')
          + (c.dueno === 'J1' ? ' due-j1' : (c.dueno === 'J2' ? ' due-j2' : ''));
        return `<button type="button" class="${cls}" ${c.disabled ? 'disabled' : ''} onclick="accionMina(${Number(c.idx)})">${escapeHtml(c.texto)}</button>`;
      }).join('');
    }

    const reglasBox = document.getElementById('reglasBox');
    if (reglasBox) {
      if (juego === 'ahorcado') {
        reglasBox.innerHTML = `<p class="muted"><strong>Ahorcado (+${PTS_AH} pts):</strong> Cada letra incorrecta dibuja una parte del cuerpo hasta 6 errores. Si adivinas la palabra ganas; si fallas 6 veces gana quien propuso la palabra.</p>`;
      } else if (juego === 'ppt') {
        reglasBox.innerHTML = `<p class="muted"><strong>PPT (+${PTS_PPT} pts):</strong> Jugador 1 y Jugador 2 tienen puestos fijos. Piedra vence a Tijera, Tijera vence a Papel, Papel vence a Piedra.</p>`;
      } else if (juego === 'minas') {
        reglasBox.innerHTML = `<p class="muted"><strong>Buscaminas Duelo (+${PTS_MINAS} pts):</strong> Duelo por turnos con salida alternada entre J1 y J2. Si abres una mina pierde la ronda y gana el rival.</p>`;
      } else {
        reglasBox.innerHTML = `<p class="muted"><strong>${escapeHtml(NOMBRES_MODO[modo] || 'Modo')}:</strong> ${escapeHtml(REGLAS_MODO[modo] || '')}</p>`;
      }
    }

    const inpAp = document.getElementById('inputApuesta');
    if (inpAp && document.activeElement !== inpAp && typeof data.apuesta === 'string') {
      inpAp.value = data.apuesta;
    }

    const apDisp = document.getElementById('apuestaDisplay');
    if (apDisp) {
      apDisp.innerHTML = data.apuesta
        ? `<div class="banner-estado" style="margin:0;">Apuesta: “${escapeHtml(data.apuesta)}”</div>`
        : '<span class="muted">Sin apuesta anotada.</span>';
    }

    const rachaBox = document.getElementById('rachaBox');
    if (rachaBox) {
      rachaBox.innerHTML = (data.racha && data.racha.quien)
        ? `<span class="pill-creator">🔥 Racha: ${escapeHtml(data.racha.quien)} (${Number(data.racha.num)} seguidas)</span>`
        : '';
    }

    const histBox = document.getElementById('historialBox');
    if (histBox) {
      const hList = Array.isArray(data.historial) ? data.historial : [];
      histBox.innerHTML = hList.length
        ? hList.map((item) => `<li class="hist-item"><span>${escapeHtml(item)}</span></li>`).join('')
        : '<li class="hist-item"><span class="muted">Sin movimientos registrados aún.</span></li>';
    }
  }

  renderizarTodo(estadoActual);

  setInterval(() => {
    if (!estadoActual || estadoActual.juego !== 'triqui' || estadoActual.modo !== 'infinito' || estadoActual.ganador || estadoActual.empate) {
      return;
    }
    if (!Array.isArray(estadoActual.restantes)) return;
    let cambioLocal = false;
    estadoActual.restantes = estadoActual.restantes.map((val, idx) => {
      if (typeof val === 'number' && val > 0) {
        cambioLocal = true;
        return val - 1;
      }
      if (val === 0 && estadoActual.marcas?.[idx]) {
        cambioLocal = true;
        estadoActual.marcas[idx] = '';
        return null;
      }
      return val;
    });
    if (cambioLocal) {
      renderizarTodo(estadoActual);
    }
  }, 1000);

  async function consultarEstado() {
    if (enviandoAccion || consultando) return;
    consultando = true;
    try {
      const res = await fetch(window.location.pathname + '?sala=' + encodeURIComponent(SALA_COD) + '&json=1&_=' + Date.now(), { cache: 'no-store' });
      const payload = await res.json();
      const data = payload && payload.estado ? payload.estado : payload;
      if (payload && payload.vistas) {
        const badge = document.getElementById('vistasMensualesBadge');
        const txt = formatearVistasJs(payload.vistas);
        if (badge && txt) badge.textContent = 'Vistas: ' + txt;
      }
      if (data && typeof data.actualizado === 'number' && data.actualizado !== ultimoEstado) {
        ultimoEstado = data.actualizado;
        estadoActual = data;
        renderizarTodo(data);
        activarRafaga(3000);
      }
    } catch (e) {
    } finally {
      consultando = false;
    }
  }

  let ultimaConsulta = 0;
  setInterval(() => {
    const ahoraMs = Date.now();
    const enRafaga = (ahoraMs < rafagaHastaMs)
      || (estadoActual?.juego === 'ppt')
      || (estadoActual?.juego === 'minas')
      || (estadoActual?.juego === 'triqui' && estadoActual?.modo === 'infinito');
    const intervalo = enRafaga ? 600 : 1600;
    if ((ahoraMs - ultimaConsulta) >= intervalo) {
      ultimaConsulta = ahoraMs;
      consultarEstado();
    }
  }, 250);
})();
</script>
</body>
</html>                     