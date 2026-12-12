<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

const RELOJ_INFINITO_SEG = 120;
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
    'infinito' => 'Modo Infinito (2 min c/u)',
    'clasico' => 'Modo Clásico',
    'ia' => 'Vs IA',
];

const REGLAS_MODO = [
    'decision' => 'Alinea tres fichas iguales en fila, columna o diagonal. En cada ronda rota quién lleva X y quién lleva O.',
    'infinito' => 'Cada bando tiene un reloj de 2 minutos (02:00). Si se agota sin ganar, se retira una de sus fichas en juego y su reloj vuelve a 2 minutos.',
    'clasico' => 'Partida directa por turnos estrictos alternando ficha X/O y salida en cada nueva ronda.',
    'ia' => 'Duelo contra la IA: la salida rota por ronda y en cada ronda cambian las fichas X/O.',
];

const TEMAS_DIARIOS_INICIO = [
    ['nombre' => 'Aurora Cian', 'a' => 'rgba(56, 189, 248, 0.27)', 'b' => 'rgba(129, 140, 248, 0.22)', 'c' => 'rgba(34, 197, 94, 0.11)', 'acento' => '#38bdf8'],
    ['nombre' => 'Brasa Ámbar', 'a' => 'rgba(245, 158, 11, 0.26)', 'b' => 'rgba(251, 113, 133, 0.20)', 'c' => 'rgba(56, 189, 248, 0.10)', 'acento' => '#f59e0b'],
    ['nombre' => 'Bosque Esmeralda', 'a' => 'rgba(16, 185, 129, 0.26)', 'b' => 'rgba(56, 189, 248, 0.19)', 'c' => 'rgba(250, 204, 21, 0.10)', 'acento' => '#10b981'],
    ['nombre' => 'Nebulosa Violeta', 'a' => 'rgba(168, 85, 247, 0.27)', 'b' => 'rgba(56, 189, 248, 0.21)', 'c' => 'rgba(244, 114, 182, 0.12)', 'acento' => '#a855f7'],
    ['nombre' => 'Rubí Eléctrico', 'a' => 'rgba(244, 63, 94, 0.25)', 'b' => 'rgba(245, 158, 11, 0.19)', 'c' => 'rgba(129, 140, 248, 0.12)', 'acento' => '#f43f5e'],
    ['nombre' => 'Laguna Turquesa', 'a' => 'rgba(20, 184, 166, 0.26)', 'b' => 'rgba(99, 102, 241, 0.21)', 'c' => 'rgba(52, 211, 153, 0.11)', 'acento' => '#14b8a6'],
    ['nombre' => 'Sol Dorado', 'a' => 'rgba(234, 179, 8, 0.25)', 'b' => 'rgba(56, 189, 248, 0.19)', 'c' => 'rgba(251, 146, 60, 0.12)', 'acento' => '#eab308'],
];

function obtenerTemaDiarioInicio(int $ts): array {
    $tz = new DateTimeZone(date_default_timezone_get() ?: 'America/Bogota');
    $dt = (new DateTimeImmutable('@' . $ts))->setTimezone($tz);
    $diaAnio = (int) $dt->format('z');
    $hora = (int) $dt->format('G');
    $franja = ($hora >= 5 && $hora < 12) ? 'Mañana' : (($hora >= 12 && $hora < 19) ? 'Tarde' : 'Noche');
    $base = TEMAS_DIARIOS_INICIO[$diaAnio % count(TEMAS_DIARIOS_INICIO)];
    $base['franja'] = $franja;
    $base['dia_index'] = $diaAnio;
    return $base;
}

function cargarPromoExterna(): array {
    $defecto = [
        'insignia' => 'Marca · Canal · Torneo',
        'subtitulo' => 'Actualización rápida sin tocar index.php',
        'titulo' => 'Espacio listo para tu marca, canal o torneo',
        'texto' => 'Edita el archivo promo.json cuando quieras cambiar este anuncio o enlazar tu comunidad.',
        'boton' => 'Ver más',
        'url' => '',
    ];
    $rutas = [__DIR__ . '/promo.json', __DIR__ . '/data/promo.json'];
    foreach ($rutas as $ruta) {
        if (is_file($ruta) && is_readable($ruta)) {
            $raw = file_get_contents($ruta);
            $data = is_string($raw) ? json_decode($raw, true) : null;
            if (is_array($data)) {
                $insignia = trim((string) ($data['insignia'] ?? ($data['etiqueta'] ?? $defecto['insignia'])));
                return [
                    'insignia' => $insignia !== '' ? $insignia : $defecto['insignia'],
                    'subtitulo' => trim((string) ($data['subtitulo'] ?? '')),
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

    $dbPath = rtrim($dataDir, '/\\') . '/arena_multijugador_v8.sqlite';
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
            reloj_x_restante INTEGER NOT NULL DEFAULT 120,
            reloj_o_restante INTEGER NOT NULL DEFAULT 120,
            reloj_ultimo_tick INTEGER NOT NULL DEFAULT 0,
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
            ahorcado_ronda INTEGER NOT NULL DEFAULT 0,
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
            ppt_ronda INTEGER NOT NULL DEFAULT 1,
            ppt_ia INTEGER NOT NULL DEFAULT 0,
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
            dados_ronda INTEGER NOT NULL DEFAULT 1,
            dados_ia INTEGER NOT NULL DEFAULT 0,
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

function retirarFichaMasAntiguaBando(array &$marcas, array &$casillas, array &$cola, string $ficha): bool {
    while (!empty($cola)) {
        $idx = (int) array_shift($cola);
        if ($idx >= 0 && $idx < 9 && ($marcas[$idx] ?? '') === $ficha) {
            $marcas[$idx] = '';
            $casillas[$idx] = '';
            return true;
        }
    }
    for ($i = 0; $i < 9; $i++) {
        if (($marcas[$i] ?? '') === $ficha) {
            $marcas[$i] = '';
            $casillas[$i] = '';
            return true;
        }
    }
    return false;
}

function sincronizarRelojesInfinito(PDO $pdo, array $sala, int $ahora): array {
    if (($sala['modo'] ?? '') !== 'infinito' || $sala['ganador'] !== null || (int) ($sala['empate'] ?? 0) === 1) {
        return $sala;
    }

    $rx = (int) ($sala['reloj_x_restante'] ?? RELOJ_INFINITO_SEG);
    $ro = (int) ($sala['reloj_o_restante'] ?? RELOJ_INFINITO_SEG);
    if ($rx <= 0) $rx = RELOJ_INFINITO_SEG;
    if ($ro <= 0) $ro = RELOJ_INFINITO_SEG;

    $ultimoTick = (int) ($sala['reloj_ultimo_tick'] ?? 0);
    if ($ultimoTick <= 0) {
        $ultimoTick = $ahora;
    }

    $marcas = json_decode($sala['marcas'] ?? '[]', true);
    $casillas = json_decode($sala['casillas'] ?? '[]', true);
    $colaX = json_decode($sala['cola_x'] ?? '[]', true);
    $colaO = json_decode($sala['cola_o'] ?? '[]', true);
    if (!is_array($marcas) || count($marcas) !== 9) $marcas = array_fill(0, 9, '');
    if (!is_array($casillas) || count($casillas) !== 9) $casillas = casillasVacias();
    if (!is_array($colaX)) $colaX = [];
    if (!is_array($colaO)) $colaO = [];

    $turnoRol = ((string) ($sala['turno'] ?? 'J1')) === 'J2' ? 'J2' : 'J1';
    $rondaT = max(1, (int) ($sala['ronda_triqui'] ?? 1));
    $fichaJ1 = fichaJ1PorRonda($rondaT);
    $fichaJ2 = $fichaJ1 === 'X' ? 'O' : 'X';
    $fichaTurno = ($turnoRol === 'J1') ? $fichaJ1 : $fichaJ2;

    $elapsed = max(0, $ahora - $ultimoTick);
    $cambio = false;
    $hist = json_decode($sala['historial'] ?? '[]', true);
    if (!is_array($hist)) $hist = [];

    if ($elapsed > 0) {
        if ($fichaTurno === 'X') {
            $rx -= $elapsed;
            while ($rx <= 0) {
                $retirada = retirarFichaMasAntiguaBando($marcas, $casillas, $colaX, 'X');
                $rx += RELOJ_INFINITO_SEG;
                $cambio = true;
                $hist = agregarHistorial($hist, $retirada
                    ? "Triqui (R{$rondaT}): se agotaron los 2 min de X; se quitó una ficha X"
                    : "Triqui (R{$rondaT}): se agotaron los 2 min de X; reloj reiniciado");
            }
        } else {
            $ro -= $elapsed;
            while ($ro <= 0) {
                $retirada = retirarFichaMasAntiguaBando($marcas, $casillas, $colaO, 'O');
                $ro += RELOJ_INFINITO_SEG;
                $cambio = true;
                $hist = agregarHistorial($hist, $retirada
                    ? "Triqui (R{$rondaT}): se agotaron los 2 min de O; se quitó una ficha O"
                    : "Triqui (R{$rondaT}): se agotaron los 2 min de O; reloj reiniciado");
            }
        }
        $ultimoTick = $ahora;
    }

    if ($cambio || (int) ($sala['reloj_ultimo_tick'] ?? 0) === 0) {
        $nuevoAct = max($ahora, (int) ($sala['actualizado'] ?? 0) + ($cambio ? 1 : 0));
        $pdo->prepare('
            UPDATE salas
            SET marcas = :mar, casillas = :cas, cola_x = :cx, cola_o = :co,
                reloj_x_restante = :rx, reloj_o_restante = :ro, reloj_ultimo_tick = :ut,
                historial = :hist, actualizado = :act
            WHERE codigo = :c
        ')->execute([
            'mar' => json_encode($marcas),
            'cas' => json_encode($casillas, JSON_UNESCAPED_UNICODE),
            'cx' => json_encode(array_values($colaX)),
            'co' => json_encode(array_values($colaO)),
            'rx' => $rx,
            'ro' => $ro,
            'ut' => $ultimoTick,
            'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE),
            'act' => $nuevoAct,
            'c' => $sala['codigo'],
        ]);
        $sala['marcas'] = json_encode($marcas);
        $sala['casillas'] = json_encode($casillas, JSON_UNESCAPED_UNICODE);
        $sala['cola_x'] = json_encode(array_values($colaX));
        $sala['cola_o'] = json_encode(array_values($colaO));
        $sala['reloj_x_restante'] = $rx;
        $sala['reloj_o_restante'] = $ro;
        $sala['reloj_ultimo_tick'] = $ultimoTick;
        $sala['historial'] = json_encode($hist, JSON_UNESCAPED_UNICODE);
        $sala['actualizado'] = $nuevoAct;
    }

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

function quienAbreRondaTriqui(string $modo, int $ronda, string $fichaJ1): string {
    if ($modo === 'ia') {
        return ($ronda % 2 === 0) ? 'J2' : 'J1';
    }
    return ($fichaJ1 === 'X') ? 'J1' : 'J2';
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
        ['HORIZONTE', 'Línea donde parece unirse el cielo con la tierra'],
        ['LABERINTO', 'Camino con bifurcaciones y acertijos'],
    ];
    return $banco[array_rand($banco)];
}

function elegirLetraIAhorcado(string $palabra, array $usadas, string $dificultad): string {
    $alfabeto = preg_split('//u', 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ', -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $disponibles = array_values(array_diff($alfabeto, $usadas));
    if (empty($disponibles)) return '';
    if ($dificultad === 'normal') {
        return $disponibles[array_rand($disponibles)];
    }
    $frecuentes = ['E', 'A', 'O', 'S', 'R', 'N', 'I', 'L', 'D', 'T', 'U', 'C', 'M', 'P'];
    foreach ($frecuentes as $let) {
        if (in_array($let, $disponibles, true) && mb_strpos($palabra, $let, 0, 'UTF-8') !== false) {
            return $let;
        }
    }
    foreach ($frecuentes as $let) {
        if (in_array($let, $disponibles, true)) {
            return $let;
        }
    }
    return $disponibles[array_rand($disponibles)];
}

function elegirJugadaPptIA(string $dificultad): string {
    $opciones = ['piedra', 'papel', 'tijera'];
    return $opciones[array_rand($opciones)];
}

function crearSala(PDO $pdo, string $juego = 'triqui', string $modo = 'decision', int $privada = 1): string {
    $juego = in_array($juego, JUEGOS_VALIDOS, true) ? $juego : 'triqui';
    $modo = in_array($modo, MODOS_VALIDOS, true) ? $modo : 'decision';
    $esIa = ($modo === 'ia') ? 1 : 0;
    $codigo = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
    $ahora = time();

    $ahPalabra = '';
    $ahPista = '';
    $ahAutor = '';
    $ahAutorId = '';
    $ahEstado = 'esperando';
    $ahRonda = 0;

    $dadosTurno = 'J1';
    $dadosD1A = 1;
    $dadosD1B = 1;
    $dadosTirada1 = 0;
    $dadosId1 = '';
    $dadosAp1 = '';

    if ($juego === 'ahorcado' && $esIa === 1) {
        [$ahPalabra, $ahPista] = palabraAleatoriaAhorcado();
        $ahAutor = 'IA';
        $ahAutorId = 'IA_BOT';
        $ahEstado = 'jugando';
        $ahRonda = 1;
    }

    if ($juego === 'dados' && $esIa === 1) {
        $dadosD1A = random_int(1, 6);
        $dadosD1B = random_int(1, 6);
        $dadosTirada1 = $dadosD1A + $dadosD1B;
        $dadosTurno = 'J2';
        $dadosId1 = 'IA_BOT';
        $dadosAp1 = 'IA';
    }

    $stmt = $pdo->prepare('
        INSERT INTO salas (
            codigo, juego, privada, modo, dificultad, puntos_x, puntos_o, empates,
            racha_juego, racha_quien, racha_num, apuesta, historial, casillas, marcas, tiempos, cola_x, cola_o,
            reloj_x_restante, reloj_o_restante, reloj_ultimo_tick,
            turno, ronda_triqui, triqui_inicia, triqui_ficha_j1, jugador_x_id, jugador_o_id, triqui_apodo1, triqui_apodo2,
            ganador, linea, empate, mensaje_final,
            ahorcado_palabra, ahorcado_pista, ahorcado_autor, ahorcado_autor_id, ahorcado_ganador, ahorcado_perdedor,
            ahorcado_letras, ahorcado_errores, ahorcado_estado, ahorcado_ganadas, ahorcado_perdidas, ahorcado_ronda,
            ppt_j1, ppt_j2, ppt_id1, ppt_id2, ppt_apodo1, ppt_apodo2, ppt_p1, ppt_p2, ppt_empates, ppt_resultado, ppt_ronda, ppt_ia,
            dados_d1_a, dados_d1_b, dados_d2_a, dados_d2_b, dados_tirada1, dados_tirada2, dados_turno,
            dados_id1, dados_id2, dados_apodo1, dados_apodo2, dados_p1, dados_p2, dados_empates, dados_resultado, dados_ronda, dados_ia,
            actualizado
        )
        VALUES (
            :c, :j, :priv, :m, "dificil", 0, 0, 0,
            "", "", 0, "", "[]", :cas, :mar, :tie, "[]", "[]",
            :rx, :ro, :ut,
            "J1", 1, "J1", "X", "", "", "", "",
            NULL, "[]", 0, NULL,
            :ah_pal, :ah_pis, :ah_aut, :ah_aid, "", "", "[]", 0, :ah_est, 0, 0, :ah_ron,
            "", "", "", "", "", "", 0, 0, 0, "", 1, :ppt_ia,
            :d1a, :d1b, 1, 1, :t1, 0, :dtur,
            :did1, "", :dap1, "", 0, 0, 0, "", 1, :dia,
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
        'rx' => RELOJ_INFINITO_SEG,
        'ro' => RELOJ_INFINITO_SEG,
        'ut' => $ahora,
        'ah_pal' => $ahPalabra,
        'ah_pis' => $ahPista,
        'ah_aut' => $ahAutor,
        'ah_aid' => $ahAutorId,
        'ah_est' => $ahEstado,
        'ah_ron' => $ahRonda,
        'ppt_ia' => ($juego === 'ppt' && $esIa === 1) ? 1 : 0,
        'd1a' => $dadosD1A,
        'd1b' => $dadosD1B,
        't1' => $dadosTirada1,
        'dtur' => $dadosTurno,
        'did1' => $dadosId1,
        'dap1' => $dadosAp1,
        'dia' => ($juego === 'dados' && $esIa === 1) ? 1 : 0,
        'act' => $ahora,
    ]);
    return $codigo;
}

function construirEstadoSala(array $sala, int $ahora, string $uidActual = ''): array {
    $casillas = json_decode($sala['casillas'] ?? '[]', true);
    if (!is_array($casillas) || count($casillas) !== 9) $casillas = casillasVacias();
    $marcas = json_decode($sala['marcas'] ?? '[]', true);
    if (!is_array($marcas) || count($marcas) !== 9) $marcas = array_fill(0, 9, '');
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

    $turnoActual = ((string) ($sala['turno'] ?? 'J1')) === 'J2' ? 'J2' : 'J1';
    $fichaTurno = ($turnoActual === 'J1') ? $fichaJ1 : $fichaJ2;
    $rxMostrar = max(0, (int) ($sala['reloj_x_restante'] ?? RELOJ_INFINITO_SEG));
    $roMostrar = max(0, (int) ($sala['reloj_o_restante'] ?? RELOJ_INFINITO_SEG));
    $ultimoTick = (int) ($sala['reloj_ultimo_tick'] ?? $ahora);
    $rondaActiva = ($sala['ganador'] === null && (int) ($sala['empate'] ?? 0) === 0);

    if ($modoActivo === 'infinito' && $rondaActiva && $ultimoTick > 0 && $ahora > $ultimoTick) {
        $pasados = $ahora - $ultimoTick;
        if ($fichaTurno === 'X') {
            $rxMostrar = max(0, $rxMostrar - $pasados);
        } else {
            $roMostrar = max(0, $roMostrar - $pasados);
        }
    }

    $ahPalabra = (string) ($sala['ahorcado_palabra'] ?? '');
    $ahLetras = json_decode($sala['ahorcado_letras'] ?? '[]', true);
    if (!is_array($ahLetras)) $ahLetras = [];
    $ahEstado = (string) ($sala['ahorcado_estado'] ?? 'esperando');
    $ahAutorId = (string) ($sala['ahorcado_autor_id'] ?? '');
    $esAutorAh = ($uidActual !== '' && $ahAutorId !== '' && $ahAutorId !== 'IA_BOT' && $uidActual === $ahAutorId);
    $ahRonda = (int) ($sala['ahorcado_ronda'] ?? 0);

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

    $pptIaActiva = ((int) ($sala['ppt_ia'] ?? 0) === 1) || ($modoActivo === 'ia' && $juegoActivo === 'ppt');
    $pptId1 = (string) ($sala['ppt_id1'] ?? '');
    $pptId2 = (string) ($sala['ppt_id2'] ?? '');
    $miRolPpt = ($uidActual !== '' && $uidActual === $pptId1) ? 'J1' : (($uidActual !== '' && $uidActual === $pptId2) ? 'J2' : '');

    $dadosIaActiva = ((int) ($sala['dados_ia'] ?? 0) === 1) || ($modoActivo === 'ia' && $juegoActivo === 'dados');
    $dadosId1 = (string) ($sala['dados_id1'] ?? '');
    $dadosId2 = (string) ($sala['dados_id2'] ?? '');
    $miRolDados = ($uidActual !== '' && $uidActual === $dadosId1) ? 'J1' : (($uidActual !== '' && $uidActual === $dadosId2) ? 'J2' : '');

    return [
        'actualizado' => (int) ($sala['actualizado'] ?? $ahora),
        'juego' => $juegoActivo,
        'modo' => $modoActivo,
        'dificultad' => in_array((string) ($sala['dificultad'] ?? 'dificil'), DIFICULTADES_VALIDAS, true)
            ? (string) $sala['dificultad'] : 'dificil',
        'turno' => $turnoActual,
        'ronda_triqui' => $rondaT,
        'triqui_inicia' => (string) ($sala['triqui_inicia'] ?? 'J1'),
        'triqui_ficha_j1' => $fichaJ1,
        'triqui_ficha_j2' => $fichaJ2,
        'triqui_ap1' => $apT1,
        'triqui_ap2' => $apT2,
        'triqui_ocupado1' => $jxId !== '',
        'triqui_ocupado2' => $joId !== '' || $modoActivo === 'ia',
        'mi_rol_triqui' => $miRolTriqui,
        'reloj_x' => $rxMostrar,
        'reloj_o' => $roMostrar,
        'ficha_turno' => $fichaTurno,
        'puntos_x' => (int) ($sala['puntos_x'] ?? 0),
        'puntos_o' => (int) ($sala['puntos_o'] ?? 0),
        'empates' => (int) ($sala['empates'] ?? 0),
        'ganador' => $sala['ganador'],
        'linea' => $linea,
        'empate' => (int) ($sala['empate'] ?? 0),
        'mensaje_final' => $sala['mensaje_final'],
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
            'ronda' => $ahRonda,
        ],
        'ppt' => [
            'ia_activa' => $pptIaActiva,
            'ronda' => max(1, (int) ($sala['ppt_ronda'] ?? 1)),
            'j1_eligio' => (string) ($sala['ppt_j1'] ?? '') !== '',
            'j2_eligio' => (string) ($sala['ppt_j2'] ?? '') !== '',
            'j1_jugada' => (string) ($sala['ppt_resultado'] ?? '') !== '' ? (string) ($sala['ppt_j1'] ?? '') : '',
            'j2_jugada' => (string) ($sala['ppt_resultado'] ?? '') !== '' ? (string) ($sala['ppt_j2'] ?? '') : '',
            'ap1' => (string) ($sala['ppt_apodo1'] ?? '') ?: 'Jugador 1',
            'ap2' => $pptIaActiva ? 'IA' : ((string) ($sala['ppt_apodo2'] ?? '') ?: 'Jugador 2'),
            'ocupado1' => $pptId1 !== '',
            'ocupado2' => $pptId2 !== '' || $pptIaActiva,
            'mi_rol' => $miRolPpt,
            'p1' => (int) ($sala['ppt_p1'] ?? 0),
            'p2' => (int) ($sala['ppt_p2'] ?? 0),
            'empates' => (int) ($sala['ppt_empates'] ?? 0),
            'resultado' => (string) ($sala['ppt_resultado'] ?? ''),
        ],
        'dados' => [
            'ia_activa' => $dadosIaActiva,
            'ronda' => max(1, (int) ($sala['dados_ronda'] ?? 1)),
            'd1_a' => (int) ($sala['dados_d1_a'] ?? 1),
            'd1_b' => (int) ($sala['dados_d1_b'] ?? 1),
            'd2_a' => (int) ($sala['dados_d2_a'] ?? 1),
            'd2_b' => (int) ($sala['dados_d2_b'] ?? 1),
            'tirada1' => (int) ($sala['dados_tirada1'] ?? 0),
            'tirada2' => (int) ($sala['dados_tirada2'] ?? 0),
            'turno' => (string) ($sala['dados_turno'] ?? 'J1'),
            'ap1' => (string) ($sala['dados_apodo1'] ?? '') ?: 'Jugador 1',
            'ap2' => $dadosIaActiva ? 'IA' : ((string) ($sala['dados_apodo2'] ?? '') ?: 'Jugador 2'),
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

            $sala = sincronizarRelojesInfinito($pdo, $sala, $ahora);
            $juegoAct = in_array($sala['juego'] ?? 'triqui', JUEGOS_VALIDOS, true) ? (string) $sala['juego'] : 'triqui';
            $modoAct = in_array($sala['modo'] ?? 'decision', MODOS_VALIDOS, true) ? (string) $sala['modo'] : 'decision';
            $difSala = in_array((string) ($sala['dificultad'] ?? 'dificil'), DIFICULTADES_VALIDAS, true)
                ? (string) $sala['dificultad'] : 'dificil';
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
                $esIa = ($modoAct === 'ia') ? 1 : 0;

                $ahPal = (string) ($sala['ahorcado_palabra'] ?? '');
                $ahPis = (string) ($sala['ahorcado_pista'] ?? '');
                $ahAut = (string) ($sala['ahorcado_autor'] ?? '');
                $ahAid = (string) ($sala['ahorcado_autor_id'] ?? '');
                $ahEst = (string) ($sala['ahorcado_estado'] ?? 'esperando');
                $ahRon = (int) ($sala['ahorcado_ronda'] ?? 0);

                if ($nuevoJuego === 'ahorcado' && $esIa === 1 && $ahPal === '') {
                    [$ahPal, $ahPis] = palabraAleatoriaAhorcado();
                    $ahAut = 'IA';
                    $ahAid = 'IA_BOT';
                    $ahEst = 'jugando';
                    $ahRon = 1;
                }

                $d1A = (int) ($sala['dados_d1_a'] ?? 1);
                $d1B = (int) ($sala['dados_d1_b'] ?? 1);
                $t1 = (int) ($sala['dados_tirada1'] ?? 0);
                $dTur = (string) ($sala['dados_turno'] ?? 'J1');
                $dId1 = (string) ($sala['dados_id1'] ?? '');
                $dAp1 = (string) ($sala['dados_apodo1'] ?? '');
                $dRon = max(1, (int) ($sala['dados_ronda'] ?? 1));

                if ($nuevoJuego === 'dados' && $esIa === 1 && $t1 === 0 && (int) ($sala['dados_tirada2'] ?? 0) === 0 && ($dRon % 2 === 1)) {
                    $d1A = random_int(1, 6);
                    $d1B = random_int(1, 6);
                    $t1 = $d1A + $d1B;
                    $dTur = 'J2';
                    $dId1 = 'IA_BOT';
                    $dAp1 = 'IA';
                }

                $pdo->prepare('
                    UPDATE salas
                    SET juego = :j,
                        ahorcado_palabra = :ah_pal, ahorcado_pista = :ah_pis, ahorcado_autor = :ah_aut,
                        ahorcado_autor_id = :ah_aid, ahorcado_estado = :ah_est, ahorcado_ronda = :ah_ron,
                        ppt_ia = CASE WHEN :j = "ppt" AND :es_ia = 1 THEN 1 ELSE ppt_ia END,
                        dados_ia = CASE WHEN :j = "dados" AND :es_ia = 1 THEN 1 ELSE dados_ia END,
                        dados_d1_a = :d1a, dados_d1_b = :d1b, dados_tirada1 = :t1, dados_turno = :dtur,
                        dados_id1 = :did1, dados_apodo1 = :dap1,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'j' => $nuevoJuego,
                    'ah_pal' => $ahPal,
                    'ah_pis' => $ahPis,
                    'ah_aut' => $ahAut,
                    'ah_aid' => $ahAid,
                    'ah_est' => $ahEst,
                    'ah_ron' => $ahRon,
                    'es_ia' => $esIa,
                    'd1a' => $d1A,
                    'd1b' => $d1B,
                    't1' => $t1,
                    'dtur' => $dTur,
                    'did1' => $dId1,
                    'dap1' => $dAp1,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'guardar_apuesta') {
                $apuestaTexto = mb_substr(trim((string) ($_POST['apuesta'] ?? '')), 0, 120);
                $pdo->prepare('UPDATE salas SET apuesta = :ap, actualizado = :act WHERE codigo = :c')
                    ->execute(['ap' => $apuestaTexto, 'act' => max($ahora, (int) $sala['actualizado'] + 1), 'c' => $codigoSalaPost]);
                $pdo->commit();
            } elseif ($accion === 'cambiar_modo') {
                $nuevoModo = (string) ($_POST['modo'] ?? 'decision');
                if (!in_array($nuevoModo, MODOS_VALIDOS, true)) throw new RuntimeException('Modo no válido.');
                $esIa = ($nuevoModo === 'ia') ? 1 : 0;

                $casNueva = casillasVacias();
                $marNueva = array_fill(0, 9, '');
                $colaXNueva = [];
                $colaONueva = [];
                $iniciaNuevo = quienAbreRondaTriqui($nuevoModo, 1, 'X');
                $turnoNuevo = $iniciaNuevo;

                if ($nuevoModo === 'ia' && $iniciaNuevo === 'J2') {
                    $iaApertura = calcularJugadaIA($marNueva, $difSala, 'O');
                    if ($iaApertura >= 0) {
                        $marNueva[$iaApertura] = 'O';
                        $casNueva[$iaApertura] = 'O';
                        $colaONueva[] = $iaApertura;
                        $turnoNuevo = 'J1';
                    }
                }

                $ahPal = '';
                $ahPis = '';
                $ahAut = '';
                $ahAid = '';
                $ahEst = 'esperando';
                $ahRon = 0;
                if ($juegoAct === 'ahorcado' && $esIa === 1) {
                    [$ahPal, $ahPis] = palabraAleatoriaAhorcado();
                    $ahAut = 'IA';
                    $ahAid = 'IA_BOT';
                    $ahEst = 'jugando';
                    $ahRon = 1;
                }

                $d1A = 1;
                $d1B = 1;
                $t1 = 0;
                $dTur = 'J1';
                $dId1 = '';
                $dAp1 = '';
                if ($juegoAct === 'dados' && $esIa === 1) {
                    $d1A = random_int(1, 6);
                    $d1B = random_int(1, 6);
                    $t1 = $d1A + $d1B;
                    $dTur = 'J2';
                    $dId1 = 'IA_BOT';
                    $dAp1 = 'IA';
                }

                $pdo->prepare('
                    UPDATE salas
                    SET modo = :m, casillas = :cas, marcas = :mar, tiempos = :tie,
                        cola_x = :cx, cola_o = :co,
                        reloj_x_restante = :rx, reloj_o_restante = :ro, reloj_ultimo_tick = :ut,
                        turno = :tur, ronda_triqui = 1, triqui_inicia = :ini, triqui_ficha_j1 = "X",
                        jugador_x_id = "", jugador_o_id = "", triqui_apodo1 = "", triqui_apodo2 = "",
                        ganador = NULL, linea = "[]", empate = 0, mensaje_final = NULL,
                        ahorcado_palabra = :ah_pal, ahorcado_pista = :ah_pis, ahorcado_autor = :ah_aut,
                        ahorcado_autor_id = :ah_aid, ahorcado_letras = "[]", ahorcado_errores = 0,
                        ahorcado_estado = :ah_est, ahorcado_ronda = :ah_ron,
                        ppt_ia = :ppt_ia, ppt_j1 = "", ppt_j2 = "", ppt_resultado = "",
                        dados_ia = :dia, dados_d1_a = :d1a, dados_d1_b = :d1b, dados_d2_a = 1, dados_d2_b = 1,
                        dados_tirada1 = :t1, dados_tirada2 = 0, dados_turno = :dtur,
                        dados_id1 = :did1, dados_id2 = "", dados_apodo1 = :dap1, dados_apodo2 = "", dados_resultado = "",
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'm' => $nuevoModo,
                    'cas' => json_encode($casNueva),
                    'mar' => json_encode($marNueva),
                    'tie' => json_encode(tiemposVacios()),
                    'cx' => json_encode($colaXNueva),
                    'co' => json_encode($colaONueva),
                    'rx' => RELOJ_INFINITO_SEG,
                    'ro' => RELOJ_INFINITO_SEG,
                    'ut' => $ahora,
                    'tur' => $turnoNuevo,
                    'ini' => $iniciaNuevo,
                    'ah_pal' => $ahPal,
                    'ah_pis' => $ahPis,
                    'ah_aut' => $ahAut,
                    'ah_aid' => $ahAid,
                    'ah_est' => $ahEst,
                    'ah_ron' => $ahRon,
                    'ppt_ia' => ($juegoAct === 'ppt' && $esIa === 1) ? 1 : 0,
                    'dia' => ($juegoAct === 'dados' && $esIa === 1) ? 1 : 0,
                    'd1a' => $d1A,
                    'd1b' => $d1B,
                    't1' => $t1,
                    'dtur' => $dTur,
                    'did1' => $dId1,
                    'dap1' => $dAp1,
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
                $colaX = json_decode($sala['cola_x'] ?? '[]', true);
                $colaO = json_decode($sala['cola_o'] ?? '[]', true);
                if (!is_array($casillas) || count($casillas) !== 9) $casillas = casillasVacias();
                if (!is_array($marcas) || count($marcas) !== 9) $marcas = array_fill(0, 9, '');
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
                        $iaIdx = calcularJugadaIA($marcas, $difSala, $fichaJ2);
                        if ($iaIdx >= 0 && $marcas[$iaIdx] === '') {
                            $marcas[$iaIdx] = $fichaJ2;
                            $casillas[$iaIdx] = $fichaJ2;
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
                            } elseif (!in_array('', $marcas, true) && $modoAct !== 'infinito') {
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
                    SET casillas = :cas, marcas = :mar, cola_x = :cx, cola_o = :co,
                        reloj_ultimo_tick = :ut,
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
                    'cx' => json_encode(array_values($colaX)),
                    'co' => json_encode(array_values($colaO)),
                    'ut' => $ahora,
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
                $nuevoInicia = quienAbreRondaTriqui($modoAct, $nuevaRonda, $fichaJ1Sig);

                $casNueva = casillasVacias();
                $marNueva = array_fill(0, 9, '');
                $colaXNueva = [];
                $colaONueva = [];
                $turnoSiguiente = $nuevoInicia;

                if ($modoAct === 'ia' && $nuevoInicia === 'J2') {
                    $iaApertura = calcularJugadaIA($marNueva, $difSala, $fichaJ2Sig);
                    if ($iaApertura >= 0) {
                        $marNueva[$iaApertura] = $fichaJ2Sig;
                        $casNueva[$iaApertura] = $fichaJ2Sig;
                        if ($fichaJ2Sig === 'X') $colaXNueva[] = $iaApertura;
                        else $colaONueva[] = $iaApertura;
                        $turnoSiguiente = 'J1';
                    }
                }

                $pdo->prepare('
                    UPDATE salas
                    SET casillas = :cas, marcas = :mar, tiempos = :tie, cola_x = :cx, cola_o = :co,
                        reloj_x_restante = :rx, reloj_o_restante = :ro, reloj_ultimo_tick = :ut,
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
                    'tie' => json_encode(tiemposVacios()),
                    'cx' => json_encode($colaXNueva),
                    'co' => json_encode($colaONueva),
                    'rx' => RELOJ_INFINITO_SEG,
                    'ro' => RELOJ_INFINITO_SEG,
                    'ut' => $ahora,
                    'tur' => $turnoSiguiente,
                    'ron' => $nuevaRonda,
                    'ini' => $nuevoInicia,
                    'fj1' => $fichaJ1Sig,
                    'lim' => $liberar ? 1 : 0,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'ahorcado_definir' || $accion === 'ahorcado_aleatoria' || $accion === 'ahorcado_ia_inicia') {
                if ($accion === 'ahorcado_definir') {
                    $palabra = normalizarPalabraAhorcado((string) ($_POST['palabra'] ?? ''));
                    $pista = mb_substr(trim((string) ($_POST['pista'] ?? '')), 0, 80);
                    if (mb_strlen(str_replace(' ', '', $palabra), 'UTF-8') < 2) {
                        throw new RuntimeException('Ingresa una palabra de al menos 2 letras.');
                    }
                    $autorNom = $apodo !== '' ? $apodo : 'Retador';
                    $autorId = $uid;
                } elseif ($accion === 'ahorcado_ia_inicia') {
                    [$palabra, $pista] = palabraAleatoriaAhorcado();
                    $autorNom = 'IA';
                    $autorId = 'IA_BOT';
                } else {
                    [$palabra, $pista] = palabraAleatoriaAhorcado();
                    $autorNom = $apodo !== '' ? $apodo : 'Reto del Sistema';
                    $autorId = '';
                }

                $nuevaRondaAh = max(1, (int) ($sala['ahorcado_ronda'] ?? 0) + 1);
                $pdo->prepare('
                    UPDATE salas
                    SET ahorcado_palabra = :pal, ahorcado_pista = :pis, ahorcado_autor = :aut,
                        ahorcado_autor_id = :aid, ahorcado_ganador = "", ahorcado_perdedor = "",
                        ahorcado_letras = "[]", ahorcado_errores = 0, ahorcado_estado = "jugando",
                        ahorcado_ronda = :ron,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'pal' => $palabra,
                    'pis' => $pista,
                    'aut' => $autorNom,
                    'aid' => $autorId,
                    'ron' => $nuevaRondaAh,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'ahorcado_letra') {
                if ((string) ($sala['ahorcado_estado'] ?? '') !== 'jugando') {
                    throw new RuntimeException('No hay una ronda activa de Ahorcado.');
                }
                $autorId = (string) ($sala['ahorcado_autor_id'] ?? '');
                if ($autorId !== '' && $autorId !== 'IA_BOT' && $uid !== '' && $uid === $autorId) {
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
                    if ($autorId !== 'IA_BOT') sumarPuntosSemana($pdo, $jugadorNom, PUNTOS_VICTORIA_AHORCADO);
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ahorcado', $ganadorAh);
                    $hist = agregarHistorial($hist, "Ahorcado: {$ganadorAh} adivinó ({$palabra})");
                } elseif ($errores >= 6) {
                    $estado = 'perdio';
                    $perdidas++;
                    $ganadorAh = $autorNom;
                    $perdedorAh = $jugadorNom;
                    if ($autorId !== '' && $autorId !== 'IA_BOT') sumarPuntosSemana($pdo, $autorNom, PUNTOS_VICTORIA_AHORCADO);
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ahorcado', $ganadorAh);
                    $hist = agregarHistorial($hist, "Ahorcado: {$jugadorNom} falló en ({$palabra})");
                } elseif ($autorId !== '' && $autorId !== 'IA_BOT' && $uid === $autorId) {
                    $letIa = elegirLetraIAhorcado($palabra, $letras, $difSala);
                    if ($letIa !== '') {
                        $letras[] = $letIa;
                        if (mb_strpos($palabra, $letIa, 0, 'UTF-8') === false) $errores++;
                        $compIa = true;
                        for ($i = 0; $i < $len; $i++) {
                            $ch = mb_substr($palabra, $i, 1, 'UTF-8');
                            if ($ch !== ' ' && !in_array($ch, $letras, true)) {
                                $compIa = false;
                                break;
                            }
                        }
                        if ($compIa) {
                            $estado = 'gano';
                            $ganadas++;
                            $ganadorAh = 'IA';
                            $perdedorAh = $autorNom;
                            [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ahorcado', 'IA');
                            $hist = agregarHistorial($hist, "Ahorcado: la IA adivinó ({$palabra})");
                        } elseif ($errores >= 6) {
                            $estado = 'perdio';
                            $perdidas++;
                            $ganadorAh = $autorNom;
                            $perdedorAh = 'IA';
                            sumarPuntosSemana($pdo, $autorNom, PUNTOS_VICTORIA_AHORCADO);
                            [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ahorcado', $ganadorAh);
                            $hist = agregarHistorial($hist, "Ahorcado: la IA falló en ({$palabra})");
                        }
                    }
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
            } elseif ($accion === 'ppt_toggle_ia') {
                $actualIa = ((int) ($sala['ppt_ia'] ?? 0) === 1) ? 1 : 0;
                $nuevoIa = $actualIa === 1 ? 0 : 1;
                $pdo->prepare('
                    UPDATE salas
                    SET ppt_ia = :ia, ppt_j1 = "", ppt_j2 = "", ppt_resultado = "",
                        ppt_id2 = CASE WHEN :ia = 1 THEN "IA_BOT" ELSE "" END,
                        ppt_apodo2 = CASE WHEN :ia = 1 THEN "IA" ELSE "" END,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'ia' => $nuevoIa,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'ppt_elegir') {
                $jugada = strtolower(trim((string) ($_POST['jugada'] ?? '')));
                if (!in_array($jugada, ['piedra', 'papel', 'tijera'], true)) {
                    throw new RuntimeException('Jugada de PPT no válida.');
                }

                $iaActiva = ((int) ($sala['ppt_ia'] ?? 0) === 1) || ($modoAct === 'ia');
                $rondaPpt = max(1, (int) ($sala['ppt_ronda'] ?? 1));
                $j1 = (string) ($sala['ppt_j1'] ?? '');
                $j2 = (string) ($sala['ppt_j2'] ?? '');
                $id1 = (string) ($sala['ppt_id1'] ?? '');
                $id2 = (string) ($sala['ppt_id2'] ?? '');
                $ap1 = (string) ($sala['ppt_apodo1'] ?? '');
                $ap2 = (string) ($sala['ppt_apodo2'] ?? '');
                $nombreActual = $apodo !== '' ? $apodo : '';

                if ($iaActiva) {
                    $iaAbre = ($rondaPpt % 2 === 0);
                    if ($j1 === '' && $j2 === '' && $iaAbre) {
                        $j2 = elegirJugadaPptIA($difSala);
                        $id2 = 'IA_BOT';
                        $ap2 = 'IA';
                    }
                    if ($id1 === '') $id1 = $uid;
                    elseif ($id1 !== $uid) throw new RuntimeException('El puesto J1 ya está ocupado en esta ronda.');
                    if ($nombreActual !== '') $ap1 = $nombreActual;
                    if ($j1 !== '') throw new RuntimeException('Ya enviaste tu jugada para esta ronda; pulsa Siguiente ronda.');
                    $j1 = $jugada;
                    if ($j2 === '') {
                        $j2 = elegirJugadaPptIA($difSala);
                        $id2 = 'IA_BOT';
                        $ap2 = 'IA';
                    }
                } else {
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
                }

                $p1 = (int) ($sala['ppt_p1'] ?? 0);
                $p2 = (int) ($sala['ppt_p2'] ?? 0);
                $empPpt = (int) ($sala['ppt_empates'] ?? 0);
                $resPpt = '';

                if ($j1 !== '' && $j2 !== '') {
                    $n1 = $ap1 !== '' ? $ap1 : 'Jugador 1';
                    $n2 = $iaActiva ? 'IA' : ($ap2 !== '' ? $ap2 : 'Jugador 2');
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
                        if (!$iaActiva) sumarPuntosSemana($pdo, $n1, PUNTOS_VICTORIA_PPT);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ppt', $n1);
                        $resPpt = "Ganó {$n1} ({$j1} vence a {$j2})";
                        $hist = agregarHistorial($hist, "PPT: ganó {$n1} sobre {$n2}");
                    } else {
                        $p2 += PUNTOS_VICTORIA_PPT;
                        if (!$iaActiva) sumarPuntosSemana($pdo, $n2, PUNTOS_VICTORIA_PPT);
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
                $iaActiva = ((int) ($sala['ppt_ia'] ?? 0) === 1) || ($modoAct === 'ia');
                $nuevaRondaPpt = $limpiarRoles ? 1 : (max(1, (int) ($sala['ppt_ronda'] ?? 1)) + 1);
                $j2Inicio = '';
                $id2Inicio = $limpiarRoles ? '' : (string) ($sala['ppt_id2'] ?? '');
                $ap2Inicio = $limpiarRoles ? '' : (string) ($sala['ppt_apodo2'] ?? '');

                if ($iaActiva && ($nuevaRondaPpt % 2 === 0)) {
                    $j2Inicio = elegirJugadaPptIA($difSala);
                    $id2Inicio = 'IA_BOT';
                    $ap2Inicio = 'IA';
                }

                $pdo->prepare('
                    UPDATE salas
                    SET ppt_j1 = "", ppt_j2 = :j2i, ppt_resultado = "", ppt_ronda = :ron,
                        ppt_id1 = CASE WHEN :lim = 1 THEN "" ELSE ppt_id1 END,
                        ppt_id2 = :id2i,
                        ppt_apodo1 = CASE WHEN :lim = 1 THEN "" ELSE ppt_apodo1 END,
                        ppt_apodo2 = :ap2i,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'j2i' => $j2Inicio,
                    'ron' => $nuevaRondaPpt,
                    'lim' => $limpiarRoles ? 1 : 0,
                    'id2i' => $id2Inicio,
                    'ap2i' => $ap2Inicio,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'dados_toggle_ia') {
                $actualIa = ((int) ($sala['dados_ia'] ?? 0) === 1) ? 1 : 0;
                $nuevoIa = $actualIa === 1 ? 0 : 1;
                $rondaD = max(1, (int) ($sala['dados_ronda'] ?? 1));
                $d1A = 1;
                $d1B = 1;
                $t1 = 0;
                $dTur = 'J1';
                $id1 = '';
                $ap1 = '';
                if ($nuevoIa === 1 && ($rondaD % 2 === 1)) {
                    $d1A = random_int(1, 6);
                    $d1B = random_int(1, 6);
                    $t1 = $d1A + $d1B;
                    $dTur = 'J2';
                    $id1 = 'IA_BOT';
                    $ap1 = 'IA';
                }
                $pdo->prepare('
                    UPDATE salas
                    SET dados_ia = :ia, dados_d1_a = :d1a, dados_d1_b = :d1b, dados_d2_a = 1, dados_d2_b = 1,
                        dados_tirada1 = :t1, dados_tirada2 = 0, dados_turno = :dtur,
                        dados_id1 = :id1, dados_id2 = "", dados_apodo1 = :ap1, dados_apodo2 = "", dados_resultado = "",
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'ia' => $nuevoIa,
                    'd1a' => $d1A,
                    'd1b' => $d1B,
                    't1' => $t1,
                    'dtur' => $dTur,
                    'id1' => $id1,
                    'ap1' => $ap1,
                    'act' => max($ahora, (int) $sala['actualizado'] + 1),
                    'c' => $codigoSalaPost,
                ]);
                $pdo->commit();
            } elseif ($accion === 'dados_tirar') {
                $iaActiva = ((int) ($sala['dados_ia'] ?? 0) === 1) || ($modoAct === 'ia');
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

                if ($iaActiva) {
                    if ($turnoD === 'J1' && $t1 === 0) {
                        $d1A = random_int(1, 6);
                        $d1B = random_int(1, 6);
                        $t1 = $d1A + $d1B;
                        $id1 = 'IA_BOT';
                        $ap1 = 'IA';
                        $turnoD = 'J2';
                    } elseif ($turnoD === 'J2' && $t2 === 0) {
                        $d2A = random_int(1, 6);
                        $d2B = random_int(1, 6);
                        $t2 = $d2A + $d2B;
                        if ($id2 === '') $id2 = $uid;
                        elseif ($id2 !== $uid) throw new RuntimeException('El puesto J2 ya está ocupado en esta ronda.');
                        if ($nombreActual !== '') $ap2 = $nombreActual;
                        if ($t1 === 0) {
                            $d1A = random_int(1, 6);
                            $d1B = random_int(1, 6);
                            $t1 = $d1A + $d1B;
                            $id1 = 'IA_BOT';
                            $ap1 = 'IA';
                        }
                    } else {
                        throw new RuntimeException('La ronda de dados ya está completa; pulsa Siguiente ronda.');
                    }
                } else {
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
                }

                $p1 = (int) ($sala['dados_p1'] ?? 0);
                $p2 = (int) ($sala['dados_p2'] ?? 0);
                $empD = (int) ($sala['dados_empates'] ?? 0);
                $resD = (string) ($sala['dados_resultado'] ?? '');

                if ($t1 > 0 && $t2 > 0) {
                    $n1 = $iaActiva ? 'IA' : ($ap1 !== '' ? $ap1 : 'Jugador 1');
                    $n2 = $ap2 !== '' ? $ap2 : 'Jugador 2';
                    if ($t1 === $t2) {
                        $empD++;
                        $resD = "Empate en dados ({$t1} vs {$t2})";
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'dados', '');
                        $hist = agregarHistorial($hist, "Dados: empate {$t1} vs {$t2} ({$n1} y {$n2})");
                    } elseif ($t1 > $t2) {
                        $p1 += PUNTOS_VICTORIA_DADOS;
                        if (!$iaActiva) sumarPuntosSemana($pdo, $n1, PUNTOS_VICTORIA_DADOS);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'dados', $n1);
                        $resD = "Ganó {$n1} ({$t1} vs {$t2}) +" . PUNTOS_VICTORIA_DADOS . ' pts';
                        $hist = agregarHistorial($hist, "Dados: ganó {$n1} ({$t1} vs {$t2})");
                    } else {
                        $p2 += PUNTOS_VICTORIA_DADOS;
                        if (!$iaActiva) sumarPuntosSemana($pdo, $n2, PUNTOS_VICTORIA_DADOS);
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
                $iaActiva = ((int) ($sala['dados_ia'] ?? 0) === 1) || ($modoAct === 'ia');
                $nuevaRondaD = $limpiarRolesD ? 1 : (max(1, (int) ($sala['dados_ronda'] ?? 1)) + 1);

                $d1A = 1;
                $d1B = 1;
                $t1 = 0;
                $dTur = 'J1';
                $id1Ini = $limpiarRolesD ? '' : (string) ($sala['dados_id1'] ?? '');
                $ap1Ini = $limpiarRolesD ? '' : (string) ($sala['dados_apodo1'] ?? '');

                if ($iaActiva && ($nuevaRondaD % 2 === 1)) {
                    $d1A = random_int(1, 6);
                    $d1B = random_int(1, 6);
                    $t1 = $d1A + $d1B;
                    $dTur = 'J2';
                    $id1Ini = 'IA_BOT';
                    $ap1Ini = 'IA';
                }

                $pdo->prepare('
                    UPDATE salas
                    SET dados_d1_a = :d1a, dados_d1_b = :d1b, dados_d2_a = 1, dados_d2_b = 1,
                        dados_tirada1 = :t1, dados_tirada2 = 0, dados_turno = :dtur, dados_resultado = "",
                        dados_ronda = :ron,
                        dados_id1 = :id1i,
                        dados_id2 = CASE WHEN :lim = 1 THEN "" ELSE dados_id2 END,
                        dados_apodo1 = :ap1i,
                        dados_apodo2 = CASE WHEN :lim = 1 THEN "" ELSE dados_apodo2 END,
                        actualizado = :act
                    WHERE codigo = :c
                ')->execute([
                    'd1a' => $d1A,
                    'd1b' => $d1B,
                    't1' => $t1,
                    'dtur' => $dTur,
                    'ron' => $nuevaRondaD,
                    'id1i' => $id1Ini,
                    'lim' => $limpiarRolesD ? 1 : 0,
                    'ap1i' => $ap1Ini,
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
        $salaActual = sincronizarRelojesInfinito($pdo, $salaActual, time());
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

$climaCiclo = ((int) ($temaDiario['dia_index'] ?? 0) + (int) date('G')) % 3;
$climaClase = $climaCiclo === 1 ? 'clima-lluvia' : ($climaCiclo === 2 ? 'clima-flores' : 'clima-brisa');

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
  <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Cdefs%3E%3ClinearGradient id='pestanaGrad' x1='0%25' y1='0%25' x2='100%25' y2='100%25'%3E%3Cstop offset='0%25' stop-color='%2338bdf8'/%3E%3Cstop offset='50%25' stop-color='%23ec4899'/%3E%3Cstop offset='100%25' stop-color='%23facc15'/%3E%3C/linearGradient%3E%3C/defs%3E%3Crect width='64' height='64' rx='18' fill='%23070b16'/%3E%3Crect x='2.5' y='2.5' width='59' height='59' rx='15.5' fill='none' stroke='url(%23pestanaGrad)' stroke-width='3'/%3E%3Cpolygon points='32,10 38.5,25.5 54,32 38.5,38.5 32,54 25.5,38.5 10,32 25.5,25.5' fill='url(%23pestanaGrad)'/%3E%3Ccircle cx='32' cy='32' r='5' fill='%23070b16'/%3E%3C/svg%3E" />
  <title><?= $salaActual ? 'Arena Multijugador · Sala ' . htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') : 'Arena Multijugador' ?></title>
  <style>
    :root {
      --bg: #040711;
      --surface: rgba(14, 24, 45, 0.95);
      --surface-elevated: rgba(19, 32, 58, 0.98);
      --surface-tile: rgba(25, 41, 74, 0.96);
      --border: rgba(146, 182, 235, 0.27);
      --txt: #f5f8fd;
      --muted: #a6b8d4;
      --cyan: #38bdf8;
      --indigo: #818cf8;
      --violet: #a855f7;
      --rose: #fb7185;
      --emerald: #22c55e;
      --amber: #f59e0b;
      --danger: #ef4444;
      --dia-a: <?= $mostrarInicio ? $temaDiario['a'] : 'rgba(56, 189, 248, 0.25)' ?>;
      --dia-b: <?= $mostrarInicio ? $temaDiario['b'] : 'rgba(129, 140, 248, 0.21)' ?>;
      --dia-c: <?= $mostrarInicio ? $temaDiario['c'] : 'rgba(34, 197, 94, 0.11)' ?>;
      --dia-acento: <?= $mostrarInicio ? $temaDiario['acento'] : '#38bdf8' ?>;
    }
    body.contraste-alto {
      --surface: rgba(8, 13, 25, 0.99);
      --surface-elevated: rgba(11, 18, 34, 0.99);
      --surface-tile: rgba(18, 29, 53, 0.99);
      --border: rgba(186, 214, 255, 0.38);
      --muted: #c6d5ec;
    }
    body.mov-suave .bichos-capa,
    body.mov-suave .clima-capa { opacity: 0.42; }
    body.mov-suave .bicho-item { animation-duration: 24s !important; }
    body.mov-apagado .bichos-capa,
    body.mov-apagado .clima-capa { display: none; }

    * { box-sizing: border-box; }
    @keyframes popIn {
      0% { opacity: 0; transform: scale(0.88); }
      100% { opacity: 1; transform: scale(1); }
    }
    @keyframes vueloCurvoA {
      0% { transform: translate(0px, 0px) rotate(6deg); }
      25% { transform: translate(62px, -34px) rotate(-9deg); }
      50% { transform: translate(118px, 12px) rotate(11deg); }
      75% { transform: translate(46px, 36px) rotate(-7deg); }
      100% { transform: translate(0px, 0px) rotate(6deg); }
    }
    @keyframes vueloCurvoB {
      0% { transform: translate(0px, 0px) rotate(-5deg); }
      30% { transform: translate(-72px, -26px) rotate(8deg); }
      65% { transform: translate(-30px, 34px) rotate(-10deg); }
      100% { transform: translate(0px, 0px) rotate(-5deg); }
    }
    @keyframes aleteoMariposa {
      0%, 100% { transform: scaleX(1) rotate(4deg); }
      50% { transform: scaleX(0.30) rotate(-4deg); }
    }
    @keyframes caminataBicho {
      0% { transform: translateX(0px) scaleX(1); }
      46% { transform: translateX(92px) scaleX(1); }
      50% { transform: translateX(92px) scaleX(-1); }
      96% { transform: translateX(0px) scaleX(-1); }
      100% { transform: translateX(0px) scaleX(1); }
    }
    @keyframes caerFlor {
      0% { transform: translate3d(0px, -40px, 0) rotate(0deg); opacity: 0; }
      15% { opacity: 0.85; }
      50% { transform: translate3d(38px, 48vh, 0) rotate(175deg); opacity: 0.85; }
      88% { opacity: 0.75; }
      100% { transform: translate3d(-18px, 104vh, 0) rotate(350deg); opacity: 0; }
    }
    @keyframes caerGota {
      0% { transform: translate3d(0px, -45px, 0); opacity: 0; }
      15% { opacity: 0.58; }
      85% { opacity: 0.58; }
      100% { transform: translate3d(-24px, 104vh, 0); opacity: 0; }
    }
    @keyframes pulsoSuave {
      0%, 100% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.28); }
      50% { box-shadow: 0 0 0 7px rgba(34, 197, 94, 0); }
    }

    body {
      margin: 0;
      font-family: 'Inter', system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
      color: var(--txt);
      min-height: 100vh;
      overflow-x: hidden;
      font-variant-numeric: tabular-nums;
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

    .bichos-capa, .clima-capa {
      position: fixed;
      inset: 0;
      pointer-events: none;
      overflow: hidden;
    }
    .clima-capa { z-index: 1; }
    .bichos-capa { z-index: 2; }

    .gota {
      position: fixed; top: -40px; width: 2px; height: 18px; border-radius: 999px;
      background: linear-gradient(180deg, rgba(125, 211, 252, 0), rgba(125, 211, 252, 0.65));
      display: none;
    }
    body.clima-lluvia .gota { display: block; animation: caerGota var(--dur, 1.3s) linear var(--delay, 0s) infinite; }

    .flor-petalo {
      position: fixed; top: -36px; width: 14px; height: 14px;
      display: none;
    }
    body.clima-flores .flor-petalo { display: block; animation: caerFlor var(--dur, 9s) ease-in-out var(--delay, 0s) infinite; }

    .bicho-item { position: fixed; pointer-events: none; }
    .bicho-capa-cerca { z-index: 2; }
    .bicho-capa-media { opacity: 0.82; }
    .bicho-capa-fondo { opacity: 0.56; transform: scale(0.78); }

    .bicho-mosquita-1 { top: 108px; right: 11%; width: 26px; height: 22px; animation: vueloCurvoA 9.5s ease-in-out infinite; filter: drop-shadow(0 0 9px rgba(250, 204, 21, 0.45)); }
    .bicho-mosquita-2 { top: 235px; left: 7%; width: 22px; height: 19px; animation: vueloCurvoB 11.2s ease-in-out infinite; filter: drop-shadow(0 0 8px rgba(56, 189, 248, 0.42)); }
    .bicho-mosquita-3 { top: 510px; right: 16%; width: 20px; height: 17px; animation: vueloCurvoA 10.4s ease-in-out infinite reverse; filter: drop-shadow(0 0 8px rgba(244, 114, 182, 0.4)); }
    .bicho-luciernaga-1 { top: 410px; right: 6%; width: 24px; height: 20px; animation: vueloCurvoB 13s ease-in-out infinite; filter: drop-shadow(0 0 11px rgba(163, 230, 53, 0.55)); }
    .bicho-luciernaga-2 { top: 150px; right: 34%; width: 21px; height: 18px; animation: vueloCurvoA 12.4s ease-in-out infinite; filter: drop-shadow(0 0 10px rgba(250, 204, 21, 0.5)); }
    .bicho-mariposa-1 { top: 165px; left: 22%; width: 30px; height: 24px; animation: vueloCurvoA 14.5s ease-in-out infinite; filter: drop-shadow(0 0 8px rgba(192, 132, 252, 0.45)); }
    .bicho-mariposa-1 .alas { transform-origin: 16px 13px; animation: aleteoMariposa 1.1s ease-in-out infinite; }
    .bicho-mariposa-2 { top: 340px; right: 24%; width: 26px; height: 22px; animation: vueloCurvoB 16s ease-in-out infinite; filter: drop-shadow(0 0 8px rgba(251, 113, 133, 0.45)); }
    .bicho-mariposa-2 .alas { transform-origin: 16px 13px; animation: aleteoMariposa 0.95s ease-in-out infinite; }
    .bicho-mariposa-3 { top: 470px; left: 19%; width: 24px; height: 20px; animation: vueloCurvoA 15.2s ease-in-out infinite reverse; filter: drop-shadow(0 0 8px rgba(52, 211, 153, 0.45)); }
    .bicho-mariposa-3 .alas { transform-origin: 16px 13px; animation: aleteoMariposa 1.05s ease-in-out infinite; }
    .bicho-libelula-1 { top: 290px; left: 15%; width: 34px; height: 20px; animation: vueloCurvoA 8.2s ease-in-out infinite; filter: drop-shadow(0 0 8px rgba(45, 212, 191, 0.45)); }
    .bicho-libelula-2 { top: 195px; right: 18%; width: 30px; height: 18px; animation: vueloCurvoB 9.1s ease-in-out infinite; filter: drop-shadow(0 0 8px rgba(129, 140, 248, 0.45)); }
    .bicho-escarabajo-1 { bottom: 20px; left: 6%; width: 30px; height: 18px; animation: caminataBicho 14s linear infinite; filter: drop-shadow(0 0 8px rgba(56, 189, 248, 0.35)); }
    .bicho-escarabajo-2 { bottom: 22px; right: 10%; width: 26px; height: 16px; animation: caminataBicho 18s linear infinite reverse; filter: drop-shadow(0 0 8px rgba(245, 158, 11, 0.35)); }
    .bicho-escarabajo-3 { bottom: 18px; left: 44%; width: 24px; height: 15px; animation: caminataBicho 21s linear infinite; filter: drop-shadow(0 0 8px rgba(34, 197, 94, 0.35)); }

    .wrap { max-width: 1180px; margin: 0 auto; padding: 24px 16px 64px; position: relative; z-index: 3; }
    .topbar {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px;
      padding: 15px 22px;
      background: var(--surface-elevated);
      border: 1px solid var(--border);
      border-top: 2px solid var(--dia-acento);
      box-shadow: 0 16px 36px rgba(0, 0, 0, 0.48);
      border-radius: 20px; margin-bottom: 22px;
    }
    .brand-group { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
    .brand-emblem {
      width: 40px; height: 40px; border-radius: 13px;
      background: linear-gradient(155deg, rgba(22, 36, 68, 0.96), rgba(9, 15, 30, 0.98));
      border: 1px solid rgba(56, 189, 248, 0.45);
      box-shadow: 0 6px 18px rgba(56, 189, 248, 0.18);
      display: inline-flex; align-items: center; justify-content: center;
      flex-shrink: 0;
    }
    .brand-title {
      font-size: 1.28rem; font-weight: 900; letter-spacing: -0.015em;
      background: linear-gradient(90deg, #ffffff, #bae6fd, #f5d0fe);
      -webkit-background-clip: text; -webkit-text-fill-color: transparent;
    }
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
    .sync-dot::before { content: ""; width: 7px; height: 7px; border-radius: 50%; background: var(--emerald); }

    .grid-main { display: grid; grid-template-columns: 1.55fr 1fr; gap: 22px; align-items: start; }
    @media (max-width: 880px) { .grid-main { grid-template-columns: 1fr; } }

    .card {
      background: linear-gradient(170deg, rgba(17, 29, 54, 0.96), rgba(10, 17, 33, 0.97));
      border: 1px solid var(--border);
      border-top: 2px solid rgba(148, 186, 240, 0.34);
      box-shadow: 0 16px 36px rgba(0, 0, 0, 0.42);
      border-radius: 22px;
      padding: 22px;
      position: relative;
      animation: popIn 0.22s ease;
    }
    .card + .card { margin-top: 18px; }

    .card.tema-triqui {
      border-top: 3px solid var(--cyan);
      background-image: radial-gradient(circle at top right, rgba(56, 189, 248, 0.14), transparent 46%);
    }
    .card.tema-ahorcado {
      border-top: 3px solid var(--amber);
      background-image: radial-gradient(circle at top right, rgba(245, 158, 11, 0.14), transparent 46%);
    }
    .card.tema-ppt {
      border-top: 3px solid var(--violet);
      background-image: radial-gradient(circle at top right, rgba(168, 85, 247, 0.15), transparent 46%);
    }
    .card.tema-dados {
      border-top: 3px solid var(--emerald);
      background-image: radial-gradient(circle at top right, rgba(34, 197, 94, 0.14), transparent 46%);
    }

    .card-header {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px;
      margin-bottom: 16px; padding-bottom: 14px; border-bottom: 1px solid var(--border);
    }
    .subpanel {
      background: linear-gradient(155deg, rgba(12, 22, 43, 0.90), rgba(8, 14, 28, 0.94));
      border: 1px solid rgba(146, 182, 235, 0.25);
      border-left: 3px solid var(--dia-acento);
      border-radius: 16px;
      padding: 15px 16px;
    }
    .subpanel + .subpanel { margin-top: 12px; }

    .promo-box {
      margin-top: 18px;
      background: linear-gradient(135deg, rgba(56, 189, 248, 0.16), rgba(168, 85, 247, 0.13), rgba(245, 158, 11, 0.14));
      border: 1px solid rgba(56, 189, 248, 0.44);
      border-left: 4px solid var(--dia-acento);
      border-radius: 18px;
      padding: 17px 19px;
      box-shadow: 0 12px 26px rgba(0, 0, 0, 0.28);
    }
    .promo-fila { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-top: 6px; }
    .ad-tag {
      display: inline-block; font-size: 0.72rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.05em;
      color: #e0f2fe; background: rgba(56, 189, 248, 0.22); border: 1px solid rgba(56, 189, 248, 0.42);
      border-radius: 999px; padding: 3px 10px; margin-bottom: 6px;
    }

    .vitrina-card {
      margin-top: 20px;
      background: linear-gradient(165deg, rgba(17, 28, 52, 0.97), rgba(9, 15, 29, 0.98));
      border: 1px solid rgba(129, 140, 248, 0.36);
      border-top: 3px solid var(--dia-acento);
      border-radius: 24px;
      padding: 22px;
      box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45);
    }
    .vitrina-header {
      display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 10px;
      padding-bottom: 14px; border-bottom: 1px solid var(--border);
    }
    .ads-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(265px, 1fr));
      gap: 16px;
      margin-top: 16px;
    }
    .ad-showcase-card {
      background: radial-gradient(circle at 50% 20%, rgba(56, 189, 248, 0.14), rgba(7, 11, 22, 0.96) 72%);
      border: 1px solid rgba(138, 174, 228, 0.28);
      border-radius: 18px;
      padding: 12px;
      display: flex;
      flex-direction: column;
      justify-content: space-between;
      gap: 10px;
      transition: transform 0.16s ease, border-color 0.16s ease;
    }
    .ad-showcase-card:hover { transform: translateY(-2px); border-color: var(--dia-acento); }
    .ad-pedestal {
      background: rgba(6, 10, 20, 0.88);
      border: 1px solid rgba(255, 255, 255, 0.07);
      border-radius: 13px;
      padding: 10px;
      min-height: 250px;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: zoom-in;
    }
    .ad-pedestal img,
    .ad-pedestal video {
      width: 100%;
      height: auto;
      max-height: 360px;
      border-radius: 9px;
      object-fit: contain;
      display: block;
    }
    .ad-meta {
      display: flex; align-items: center; justify-content: space-between; gap: 8px;
      font-size: 0.78rem; color: var(--muted); padding: 0 4px;
    }
    .ad-tipo-badge {
      background: rgba(129, 140, 248, 0.18); border: 1px solid rgba(129, 140, 248, 0.38);
      color: #e0e7ff; border-radius: 999px; padding: 2px 9px; font-weight: 700; font-size: 0.7rem;
    }

    .lightbox {
      position: fixed; inset: 0; background: rgba(3, 6, 14, 0.88); z-index: 120;
      display: none; align-items: center; justify-content: center; padding: 20px;
    }
    .lightbox.abierto { display: flex; }
    .lightbox-panel {
      max-width: 820px; width: 100%; background: var(--surface-elevated);
      border: 1px solid var(--border); border-radius: 20px; padding: 16px;
      box-shadow: 0 24px 60px rgba(0, 0, 0, 0.7);
    }
    .lightbox-media {
      display: flex; align-items: center; justify-content: center;
      background: #060a14; border-radius: 14px; padding: 12px; margin-top: 12px;
    }
    .lightbox-media img,
    .lightbox-media video {
      max-width: 100%; max-height: 70vh; object-fit: contain; border-radius: 10px;
    }

    .juegos-pizarra { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 10px; }
    @media (max-width: 600px) { .juegos-pizarra { grid-template-columns: 1fr; } }
    .juego-chip-card {
      background: linear-gradient(155deg, rgba(26, 43, 78, 0.95), rgba(15, 25, 46, 0.96));
      border: 1px solid rgba(146, 182, 235, 0.24); border-radius: 14px; padding: 12px 14px;
    }
    .juego-chip-card.c-triqui { border-left: 3px solid var(--cyan); }
    .juego-chip-card.c-ahorcado { border-left: 3px solid var(--amber); }
    .juego-chip-card.c-ppt { border-left: 3px solid var(--violet); }
    .juego-chip-card.c-dados { border-left: 3px solid var(--emerald); }
    .juego-chip-card strong { display: block; font-size: 0.92rem; margin-bottom: 2px; }
    .juego-chip-card span { font-size: 0.8rem; color: var(--muted); }
    .sello-ritmo {
      display: inline-block; margin-top: 7px; font-size: 0.7rem; font-weight: 800;
      padding: 2px 9px; border-radius: 999px; background: rgba(255, 255, 255, 0.08); color: #f1f5f9;
    }

    h1, h2, h3 { margin: 0 0 8px; }
    h1 { font-size: 1.45rem; letter-spacing: -0.01em; }
    h2 { font-size: 1.08rem; letter-spacing: -0.01em; display: flex; align-items: center; gap: 8px; }
    h2::before {
      content: ""; width: 8px; height: 8px; border-radius: 50%;
      background: var(--dia-acento); display: inline-block; flex-shrink: 0;
    }
    .muted { color: var(--muted); font-size: 0.9rem; line-height: 1.45; }
    .row { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
    .input, select {
      background: var(--surface-tile); color: var(--txt); border: 1px solid var(--border);
      border-radius: 12px; padding: 10px 14px; font-size: 0.92rem; outline: none;
    }
    .input:focus, select:focus { border-color: var(--dia-acento); }
    .btn {
      border: 1px solid transparent; border-radius: 12px; padding: 10px 15px; font-size: 0.9rem;
      font-weight: 700; cursor: pointer; color: var(--txt); background: var(--surface-tile);
      text-decoration: none; display: inline-flex; align-items: center; justify-content: center; gap: 6px;
      transition: transform 0.12s ease, filter 0.15s ease;
    }
    .btn:hover:not(:disabled) { filter: brightness(1.09); }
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
    }
    .banner-estado {
      background: rgba(34, 197, 94, 0.15); border: 1px solid rgba(34, 197, 94, 0.48);
      border-left: 4px solid var(--emerald);
      color: #dcfce7; border-radius: 14px; padding: 12px 16px; margin-bottom: 14px; font-weight: 700;
      animation: popIn 0.2s ease;
    }
    .aviso-turno {
      background: rgba(56, 189, 248, 0.11); border: 1px solid rgba(125, 211, 252, 0.30);
      border-left: 3px solid var(--cyan);
      border-radius: 12px; padding: 11px 14px; margin-bottom: 12px; font-size: 0.88rem; color: #e0f2fe;
    }
    .scoreboard { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 16px; }
    .score-box {
      background: linear-gradient(160deg, rgba(27, 44, 79, 0.96), rgba(15, 25, 46, 0.96));
      border: 1px solid var(--border); border-radius: 16px; padding: 12px; text-align: center;
    }
    .score-box.j1 { border-top: 3px solid var(--cyan); }
    .score-box.j2 { border-top: 3px solid var(--rose); }
    .score-box.emp { border-top: 3px solid var(--emerald); }
    .score-box .lbl { font-size: 0.75rem; color: var(--muted); text-transform: uppercase; letter-spacing: 0.04em; }
    .score-box .val { font-size: 1.5rem; font-weight: 900; margin-top: 4px; }

    .roles-bar { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 14px; }
    .rol-card {
      background: linear-gradient(155deg, rgba(25, 41, 74, 0.95), rgba(15, 25, 45, 0.96));
      border: 1px solid var(--border); border-radius: 14px; padding: 11px 14px;
    }
    .rol-card.activo { border-color: var(--cyan); }
    .rol-card.turno-ahora {
      border-color: var(--emerald);
      background: rgba(34, 197, 94, 0.12);
      animation: pulsoSuave 2.2s infinite;
    }

    .relojes-infinito { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin: 10px 0 12px; }
    .reloj-bando {
      background: rgba(8, 15, 30, 0.92); border: 1px solid var(--border); border-radius: 14px;
      padding: 10px 14px; display: flex; align-items: center; justify-content: space-between; gap: 10px;
    }
    .reloj-bando.corriendo { border-color: var(--amber); background: rgba(245, 158, 11, 0.12); }
    .reloj-bando.peligro { border-color: var(--danger); background: rgba(239, 68, 68, 0.15); }
    .reloj-tiempo { font-size: 1.18rem; font-weight: 900; letter-spacing: 0.04em; }

    .triqui-grid {
      display: grid; grid-template-columns: repeat(3, 1fr); gap: 11px;
      max-width: 374px; margin: 16px auto; padding: 14px;
      background: linear-gradient(160deg, rgba(14, 29, 58, 0.92), rgba(8, 14, 28, 0.94));
      border: 1px solid rgba(56, 189, 248, 0.38); border-radius: 22px;
      box-shadow: inset 0 0 24px rgba(56, 189, 248, 0.08);
    }
    .celda-t {
      aspect-ratio: 1 / 1; border-radius: 15px; border: 1px solid rgba(125, 211, 252, 0.25);
      background: var(--surface-tile); color: var(--txt); font-size: 2.3rem; font-weight: 900;
      cursor: pointer; display: flex; align-items: center; justify-content: center;
      transition: border-color 0.15s ease, transform 0.12s ease, background 0.15s ease;
    }
    .celda-t:hover:not(:disabled) { border-color: var(--cyan); background: rgba(30, 56, 98, 0.96); transform: scale(1.02); }
    .celda-t:disabled { cursor: default; }
    .celda-t.ficha-x { color: var(--cyan); text-shadow: 0 0 14px rgba(56, 189, 248, 0.35); animation: popIn 0.18s ease; }
    .celda-t.ficha-o { color: var(--rose); text-shadow: 0 0 14px rgba(251, 113, 133, 0.35); animation: popIn 0.18s ease; }
    .celda-t.ganadora { border-color: var(--emerald); background: rgba(34, 197, 94, 0.22); box-shadow: 0 0 16px rgba(34, 197, 94, 0.28); }

    .ahorcado-stage {
      display: flex; flex-wrap: wrap; align-items: center; gap: 16px;
      background: linear-gradient(155deg, rgba(42, 29, 12, 0.78), rgba(16, 25, 44, 0.94));
      border: 1px solid rgba(245, 158, 11, 0.38); border-radius: 18px; padding: 16px; margin: 12px 0;
    }
    .ahorcado-svg-wrap {
      width: 142px; height: 158px; background: #090c14; border: 1px solid rgba(245, 158, 11, 0.32);
      border-radius: 14px; display: flex; align-items: center; justify-content: center;
    }
    .ahorcado-body-part { stroke: var(--rose); stroke-width: 3.5; stroke-linecap: round; fill: none; display: none; }
    .ahorcado-body-part.visible { display: inline; animation: popIn 0.2s ease; }
    .amenaza-barra { display: grid; grid-template-columns: repeat(6, 1fr); gap: 5px; margin: 8px 0 4px; }
    .amenaza-seg { height: 7px; border-radius: 999px; background: rgba(255, 255, 255, 0.10); }
    .amenaza-seg.activa-leve { background: var(--amber); }
    .amenaza-seg.activa-alta { background: var(--danger); }
    .palabra-slots { display: flex; flex-wrap: wrap; gap: 8px; margin: 10px 0 6px; font-size: 1.5rem; font-weight: 800; }
    .slot-let {
      min-width: 34px; height: 44px; border-bottom: 3px solid var(--amber);
      display: inline-flex; align-items: center; justify-content: center;
      background: rgba(13, 20, 34, 0.9); border-radius: 8px 8px 0 0; padding: 0 6px;
      animation: popIn 0.18s ease;
    }
    .letras-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(38px, 1fr)); gap: 6px; margin-top: 10px; }
    .btn-letra {
      padding: 8px 0; border-radius: 9px; border: 1px solid rgba(245, 158, 11, 0.25);
      background: var(--surface-tile); color: var(--txt); font-weight: 700; cursor: pointer;
    }
    .btn-letra:hover:not(:disabled) { border-color: var(--amber); }
    .btn-letra.acierto { border-color: var(--emerald); color: #86efac; background: rgba(34, 197, 94, 0.16); }
    .btn-letra.fallo { border-color: var(--rose); color: #fda4af; background: rgba(251, 113, 133, 0.16); }
    .btn-letra:disabled { opacity: 0.45; cursor: not-allowed; }

    .ppt-btns { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin: 14px 0; }
    .btn-ppt {
      padding: 18px 10px; border-radius: 16px; border: 1px solid rgba(168, 85, 247, 0.36);
      background: linear-gradient(160deg, rgba(46, 24, 76, 0.84), rgba(22, 36, 66, 0.96));
      color: var(--txt); font-size: 1rem; font-weight: 800; cursor: pointer;
      transition: border-color 0.15s ease, transform 0.12s ease;
    }
    .btn-ppt:hover:not(:disabled) { border-color: var(--violet); transform: translateY(-2px); }
    .btn-ppt:disabled { opacity: 0.42; cursor: not-allowed; }

    .dados-arena { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0; }
    @media (max-width: 600px) { .dados-arena { grid-template-columns: 1fr; } }
    .dado-panel {
      background: linear-gradient(160deg, rgba(12, 44, 38, 0.74), rgba(22, 36, 66, 0.96));
      border: 1px solid rgba(34, 197, 94, 0.32); border-radius: 16px; padding: 14px; text-align: center;
    }
    .dado-panel.turno-ahora { border-color: var(--emerald); animation: pulsoSuave 2.2s infinite; }
    .dados-par { display: flex; justify-content: center; gap: 12px; margin: 10px 0; }
    .dado-cubo {
      width: 60px; height: 60px; border-radius: 15px;
      background: linear-gradient(145deg, #0c1d26, #071016);
      border: 1px solid rgba(34, 197, 94, 0.56);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.14), 0 8px 16px rgba(0, 0, 0, 0.35);
      display: grid; grid-template-columns: repeat(3, 1fr); grid-template-rows: repeat(3, 1fr);
      padding: 8px; place-items: center;
      animation: popIn 0.22s ease;
    }
    .pip { width: 8px; height: 8px; border-radius: 50%; background: var(--emerald); box-shadow: 0 0 6px rgba(34, 197, 94, 0.5); }
    .pip.off { opacity: 0; }

    .apuesta-placa {
      background: rgba(245, 158, 11, 0.11);
      border: 1px dashed rgba(245, 158, 11, 0.58);
      border-radius: 14px; padding: 10px 13px; color: #fde68a; font-weight: 700;
    }

    .rank-list, .hist-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }
    .rank-item, .hist-item {
      background: linear-gradient(155deg, rgba(25, 41, 74, 0.94), rgba(14, 24, 44, 0.96));
      border: 1px solid rgba(146, 182, 235, 0.22); border-radius: 12px;
      padding: 10px 13px; font-size: 0.88rem; display: flex; justify-content: space-between; align-items: center; gap: 8px;
    }
    .rank-item.top-1 { border-color: rgba(250, 204, 21, 0.65); background: linear-gradient(155deg, rgba(66, 52, 16, 0.55), rgba(20, 30, 52, 0.95)); }
    .rank-item.top-2 { border-color: rgba(203, 213, 225, 0.55); background: linear-gradient(155deg, rgba(51, 65, 85, 0.50), rgba(20, 30, 52, 0.95)); }
    .rank-item.top-3 { border-color: rgba(217, 119, 6, 0.58); background: linear-gradient(155deg, rgba(69, 36, 14, 0.50), rgba(20, 30, 52, 0.95)); }
    .badge-juego {
      font-size: 0.7rem; font-weight: 800; text-transform: uppercase; padding: 2px 8px; border-radius: 999px;
      background: rgba(56, 189, 248, 0.16); border: 1px solid rgba(56, 189, 248, 0.30); color: #bae6fd; flex-shrink: 0;
    }

    .toast {
      position: fixed; bottom: 18px; right: 18px; background: #0d1526; color: var(--txt);
      border: 1px solid var(--emerald); padding: 10px 15px; border-radius: 12px; font-weight: 700;
      opacity: 0; pointer-events: none; transition: opacity 0.2s ease; z-index: 99;
    }
    .toast.show { opacity: 1; }
  </style>
</head>
<body class="<?= htmlspecialchars($climaClase, ENT_QUOTES, 'UTF-8') ?>">
<div class="clima-capa" aria-hidden="true">
  <?php for ($g = 0; $g < 18; $g++): ?>
    <?php
    $leftG = ($g * 6) % 98;
    $durG = number_format(0.95 + (($g * 17) % 65) / 100, 2, '.', '');
    $delayG = number_format((($g * 29) % 120) / 100, 2, '.', '');
    ?>
    <span class="gota" style="left:<?= $leftG ?>%;--dur:<?= $durG ?>s;--delay:-<?= $delayG ?>s;"></span>
  <?php endfor; ?>

  <?php
  $coloresFlores = ['#f472b6', '#fbbf24', '#c084fc', '#38bdf8', '#fb7185', '#4ade80'];
  for ($f = 0; $f < 12; $f++):
      $leftF = ($f * 8 + 3) % 95;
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
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(224,242,254,0.46)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(224,242,254,0.46)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#facc15" />
    <circle cx="8.5" cy="13.5" r="2.6" fill="#1e293b" />
    <circle cx="7.6" cy="12.8" r="0.8" fill="#ffffff" />
    <path d="M12 18L10 22M15 18L17 22M7 15L4 18" stroke="#94a3b8" stroke-width="1.3" stroke-linecap="round" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-mosquita-2" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(186,230,253,0.42)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(186,230,253,0.42)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#38bdf8" />
    <circle cx="8.5" cy="13.5" r="2.5" fill="#0f172a" />
    <path d="M12 18L10 22M15 18L17 22" stroke="#94a3b8" stroke-width="1.3" stroke-linecap="round" />
  </svg>
  <svg class="bicho-item bicho-capa-fondo bicho-mosquita-3" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(251,207,232,0.42)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(251,207,232,0.42)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#f472b6" />
    <circle cx="8.5" cy="13.5" r="2.5" fill="#0f172a" />
  </svg>
  <svg class="bicho-item bicho-capa-cerca bicho-luciernaga-1" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5" ry="2.8" transform="rotate(-18 10 7)" fill="rgba(236,252,203,0.42)" />
    <ellipse cx="16" cy="7" rx="5" ry="2.8" transform="rotate(18 16 7)" fill="rgba(236,252,203,0.42)" />
    <ellipse cx="13" cy="14" rx="6" ry="4" fill="#334155" />
    <ellipse cx="17.5" cy="14" rx="3.4" ry="3" fill="#a3e635" />
    <circle cx="8" cy="13.5" r="2.2" fill="#0f172a" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-luciernaga-2" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5" ry="2.8" transform="rotate(-18 10 7)" fill="rgba(254,249,195,0.42)" />
    <ellipse cx="16" cy="7" rx="5" ry="2.8" transform="rotate(18 16 7)" fill="rgba(254,249,195,0.42)" />
    <ellipse cx="13" cy="14" rx="6" ry="4" fill="#334155" />
    <ellipse cx="17.5" cy="14" rx="3.4" ry="3" fill="#facc15" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-mariposa-1" viewBox="0 0 32 26" fill="none">
    <g class="alas">
      <path d="M16 13C11 4 3 5 5 12C6 16 12 15 16 13Z" fill="#c084fc" />
      <path d="M16 13C21 4 29 5 27 12C26 16 20 15 16 13Z" fill="#a855f7" />
      <path d="M16 14C12 15 8 20 11 22C14 23 15 18 16 14Z" fill="#e879f9" />
      <path d="M16 14C20 15 24 20 21 22C18 23 17 18 16 14Z" fill="#d946ef" />
    </g>
    <rect x="15" y="7" width="2" height="13" rx="1" fill="#f8fafc" />
  </svg>
  <svg class="bicho-item bicho-capa-fondo bicho-mariposa-2" viewBox="0 0 32 26" fill="none">
    <g class="alas">
      <path d="M16 13C11 4 3 5 5 12C6 16 12 15 16 13Z" fill="#fb7185" />
      <path d="M16 13C21 4 29 5 27 12C26 16 20 15 16 13Z" fill="#f43f5e" />
      <path d="M16 14C12 15 8 20 11 22C14 23 15 18 16 14Z" fill="#fda4af" />
      <path d="M16 14C20 15 24 20 21 22C18 23 17 18 16 14Z" fill="#fb7185" />
    </g>
    <rect x="15" y="7" width="2" height="13" rx="1" fill="#f8fafc" />
  </svg>
  <svg class="bicho-item bicho-capa-media bicho-mariposa-3" viewBox="0 0 32 26" fill="none">
    <g class="alas">
      <path d="M16 13C11 4 3 5 5 12C6 16 12 15 16 13Z" fill="#34d399" />
      <path d="M16 13C21 4 29 5 27 12C26 16 20 15 16 13Z" fill="#10b981" />
      <path d="M16 14C12 15 8 20 11 22C14 23 15 18 16 14Z" fill="#6ee7b7" />
      <path d="M16 14C20 15 24 20 21 22C18 23 17 18 16 14Z" fill="#34d399" />
    </g>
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
        <span class="pill-tema-dia"><?= htmlspecialchars($temaDiario['franja'] . ' · ' . $temaDiario['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
      <?php endif; ?>
      <span id="vistasMensualesBadge" class="pill-vistas">Vistas: <?= htmlspecialchars(formatearComparativaMensual($vistasMensuales), ENT_QUOTES, 'UTF-8') ?></span>
      <?php if ($salaActual): ?>
        <span id="estadoSync" class="sync-dot">En línea</span>
      <?php endif; ?>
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
            <p class="muted" style="margin:0;">Juega con amigos o reta a la IA con salida alternada en todos los juegos.</p>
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
          <span class="ad-tag"><?= htmlspecialchars($promoExterna['insignia'], ENT_QUOTES, 'UTF-8') ?></span>
          <div class="promo-fila">
            <div style="flex:1;min-width:210px;">
              <?php if ($promoExterna['subtitulo'] !== ''): ?>
                <div class="muted" style="font-size:0.78rem;margin-bottom:2px;"><?= htmlspecialchars($promoExterna['subtitulo'], ENT_QUOTES, 'UTF-8') ?></div>
              <?php endif; ?>
              <?php if ($promoExterna['titulo'] !== ''): ?>
                <div style="font-weight:800;font-size:1.05rem;margin-bottom:4px;"><?= htmlspecialchars($promoExterna['titulo'], ENT_QUOTES, 'UTF-8') ?></div>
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
                <?php $medalla = $pos === 0 ? '🥇' : ($pos === 1 ? '🥈' : ($pos === 2 ? '🥉' : '#' . ($pos + 1))); ?>
                <li class="rank-item <?= $pos < 3 ? 'top-' . ($pos + 1) : '' ?>">
                  <span><strong><?= $medalla ?></strong> <?= htmlspecialchars((string) $fila['apodo'], ENT_QUOTES, 'UTF-8') ?></span>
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
              <span>Decisión, Infinito 2 min, Clásico y Vs IA.</span>
              <span class="sello-ritmo">Táctico · Reloj 2m</span>
            </div>
            <div class="juego-chip-card c-ahorcado">
              <strong>Ahorcado · Ámbar</strong>
              <span>Reto humano o con IA abriendo palabra.</span>
              <span class="sello-ritmo">Deducción · IA</span>
            </div>
            <div class="juego-chip-card c-ppt">
              <strong>PPT · Violeta</strong>
              <span>Duelo por rondas vs jugador o rival IA.</span>
              <span class="sello-ritmo">Duelo directo · IA</span>
            </div>
            <div class="juego-chip-card c-dados">
              <strong>Dados · Esmeralda</strong>
              <span>Dos dados con salida alternada vs IA o 2P.</span>
              <span class="sello-ritmo">Fortuna · IA</span>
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

          <div id="relojesInfinitoWrap" class="relojes-infinito" style="display:none;">
            <div id="relojPanelX" class="reloj-bando">
              <div>
                <strong>Reloj X</strong>
                <div class="muted" style="font-size:0.75rem;">Si llega a 00:00 se quita 1 ficha X</div>
              </div>
              <span id="relojTextoX" class="reloj-tiempo">02:00</span>
            </div>
            <div id="relojPanelO" class="reloj-bando">
              <div>
                <strong>Reloj O</strong>
                <div class="muted" style="font-size:0.75rem;">Si llega a 00:00 se quita 1 ficha O</div>
              </div>
              <span id="relojTextoO" class="reloj-tiempo">02:00</span>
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
            <button type="button" class="btn btn-primary" onclick="enviarAccion('ahorcado_ia_inicia', {})">IA propone palabra</button>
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
              <div id="barraAmenazaAh" class="amenaza-barra" aria-hidden="true">
                <span class="amenaza-seg"></span><span class="amenaza-seg"></span><span class="amenaza-seg"></span>
                <span class="amenaza-seg"></span><span class="amenaza-seg"></span><span class="amenaza-seg"></span>
              </div>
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
          <div class="row" style="justify-content:space-between;">
            <button type="button" id="btnToggleIaPpt" class="btn btn-primary" onclick="enviarAccion('ppt_toggle_ia', {})">Rival IA: Off</button>
            <div class="row">
              <button type="button" class="btn btn-violet" onclick="enviarAccion('ppt_siguiente_ronda', {})">Siguiente ronda</button>
              <button type="button" class="btn btn-danger" onclick="enviarAccion('ppt_limpiar', {})">Liberar J1/J2</button>
            </div>
          </div>
        </div>

        <!-- PANEL DADOS DUELO -->
        <div id="panelDados" style="<?= $juegoActivo === 'dados' ? '' : 'display:none;' ?>">
          <div class="dados-arena">
            <div id="rolDados1" class="dado-panel">
              <strong id="apDados1">Jugador 1</strong>
              <div class="dados-par">
                <div id="dado1A" class="dado-cubo"></div>
                <div id="dado1B" class="dado-cubo"></div>
              </div>
              <div id="estDados1" class="muted">Ronda: — · Pts: 0</div>
            </div>
            <div id="rolDados2" class="dado-panel">
              <strong id="apDados2">Jugador 2</strong>
              <div class="dados-par">
                <div id="dado2A" class="dado-cubo"></div>
                <div id="dado2B" class="dado-cubo"></div>
              </div>
              <div id="estDados2" class="muted">Ronda: — · Pts: 0</div>
            </div>
          </div>
          <div class="row" style="justify-content:space-between;">
            <div class="row">
              <button type="button" id="btnTirarDados" class="btn btn-ok" onclick="enviarAccion('dados_tirar', {})">🎲 Tirar mis 2 dados</button>
              <button type="button" id="btnToggleIaDados" class="btn btn-primary" onclick="enviarAccion('dados_toggle_ia', {})">Rival IA: Off</button>
            </div>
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
              <?php $medalla = $pos === 0 ? '🥇' : ($pos === 1 ? '🥈' : ($pos === 2 ? '🥉' : '#' . ($pos + 1))); ?>
              <li class="rank-item <?= $pos < 3 ? 'top-' . ($pos + 1) : '' ?>">
                <span><strong><?= $medalla ?></strong> <?= htmlspecialchars((string) $fila['apodo'], ENT_QUOTES, 'UTF-8') ?></span>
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
    <section class="vitrina-card">
      <div class="vitrina-header">
        <div>
          <span class="ad-tag">Vitrina · Destacados y Multimedia</span>
          <h2 style="margin-bottom:2px;">Exhibición de prendas, clips y comunidad</h2>
          <div class="muted" style="font-size:0.82rem;">Toca cualquier pieza para ampliar en visor completo.</div>
        </div>
      </div>
      <div class="ads-grid">
        <?php foreach ($archivosAds as $item): ?>
          <?php
          $urlMedia = 'ads/' . rawurlencode($item['archivo']);
          $esVideo = in_array($item['ext'], ['mp4', 'webm'], true);
          $nombreLimpio = pathinfo($item['archivo'], PATHINFO_FILENAME);
          ?>
          <article class="ad-showcase-card">
            <div class="ad-pedestal" onclick="abrirLightbox('<?= htmlspecialchars($urlMedia, ENT_QUOTES, 'UTF-8') ?>', '<?= $esVideo ? 'video' : 'img' ?>', '<?= htmlspecialchars($nombreLimpio, ENT_QUOTES, 'UTF-8') ?>')">
              <?php if ($esVideo): ?>
                <video src="<?= htmlspecialchars($urlMedia, ENT_QUOTES, 'UTF-8') ?>" controls muted loop playsinline></video>
              <?php else: ?>
                <img src="<?= htmlspecialchars($urlMedia, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($nombreLimpio, ENT_QUOTES, 'UTF-8') ?>" />
              <?php endif; ?>
            </div>
            <div class="ad-meta">
              <span><strong><?= htmlspecialchars($nombreLimpio, ENT_QUOTES, 'UTF-8') ?></strong></span>
              <span class="ad-tipo-badge"><?= $esVideo ? 'Video' : 'Imagen' ?></span>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>

<div id="lightboxVisor" class="lightbox" onclick="if(event.target===this)cerrarLightbox();">
  <div class="lightbox-panel">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
      <strong id="lightboxTitulo">Vista previa</strong>
      <button type="button" class="btn btn-sec" onclick="cerrarLightbox()">Cerrar</button>
    </div>
    <div id="lightboxMedia" class="lightbox-media"></div>
  </div>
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

  const PREF_MOV_KEY = 'arena_mov_bichos';
  const PREF_CONT_KEY = 'arena_contraste_alto';

  window.aplicarPreferenciasVisuales = function () {
    const sel = document.getElementById('selectMovBichos');
    const modo = sel ? sel.value : 'normal';
    document.body.classList.remove('mov-suave', 'mov-apagado');
    if (modo === 'suave') document.body.classList.add('mov-suave');
    if (modo === 'apagado') document.body.classList.add('mov-apagado');
    try { localStorage.setItem(PREF_MOV_KEY, modo); } catch (e) {}
  };

  window.alternarContraste = function () {
    const activo = document.body.classList.toggle('contraste-alto');
    try { localStorage.setItem(PREF_CONT_KEY, activo ? '1' : '0'); } catch (e) {}
  };

  (() => {
    try {
      const movGuardado = localStorage.getItem(PREF_MOV_KEY);
      const sel = document.getElementById('selectMovBichos');
      if (movGuardado && sel && ['normal', 'suave', 'apagado'].includes(movGuardado)) {
        sel.value = movGuardado;
      }
      if (localStorage.getItem(PREF_CONT_KEY) === '1') {
        document.body.classList.add('contraste-alto');
      }
    } catch (e) {}
    window.aplicarPreferenciasVisuales();
  })();

  function escapeHtml(str) {
    return String(str || '').replace(/[&<>"']/g, (s) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[s]));
  }

  window.abrirLightbox = function (url, tipo, titulo) {
    const lb = document.getElementById('lightboxVisor');
    const tit = document.getElementById('lightboxTitulo');
    const med = document.getElementById('lightboxMedia');
    if (!lb || !med) return;
    if (tit) tit.textContent = titulo || 'Vista previa';
    if (tipo === 'video') {
      med.innerHTML = `<video src="${escapeHtml(url)}" controls autoplay loop playsinline></video>`;
    } else {
      med.innerHTML = `<img src="${escapeHtml(url)}" alt="${escapeHtml(titulo || '')}" />`;
    }
    lb.classList.add('abierto');
  };

  window.cerrarLightbox = function () {
    const lb = document.getElementById('lightboxVisor');
    const med = document.getElementById('lightboxMedia');
    if (lb) lb.classList.remove('abierto');
    if (med) med.innerHTML = '';
  };

  document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') cerrarLightbox();
  });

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

  function formatearReloj(seg) {
    const s = Math.max(0, Math.floor(Number(seg || 0)));
    const mm = String(Math.floor(s / 60)).padStart(2, '0');
    const ss = String(s % 60).padStart(2, '0');
    return `${mm}:${ss}`;
  }

  function renderDadoPips(elId, valor) {
    const el = document.getElementById(elId);
    if (!el) return;
    const v = Math.max(1, Math.min(6, Number(valor || 1)));
    const mapas = {
      1: [0,0,0, 0,1,0, 0,0,0],
      2: [1,0,0, 0,0,0, 0,0,1],
      3: [1,0,0, 0,1,0, 0,0,1],
      4: [1,0,1, 0,0,0, 1,0,1],
      5: [1,0,1, 0,1,0, 1,0,1],
      6: [1,0,1, 1,0,1, 1,0,1],
    };
    const arr = mapas[v] || mapas[1];
    el.innerHTML = arr.map((on) => `<span class="pip${on ? '' : ' off'}"></span>`).join('');
  }

  function renderizarRanking(items) {
    const ul = document.getElementById('rankingSemanalLista');
    if (!ul) return;
    if (!items.length) {
      ul.innerHTML = '<li class="hist-item"><span class="muted">Sin puntos esta semana aún.</span></li>';
      return;
    }
    ul.innerHTML = items.map((f, idx) => {
      const medalla = idx === 0 ? '🥇' : (idx === 1 ? '🥈' : (idx === 2 ? '🥉' : '#' + (idx + 1)));
      const cls = idx < 3 ? ` top-${idx + 1}` : '';
      return `
        <li class="rank-item${cls}">
          <span><strong>${medalla}</strong> ${escapeHtml(f.apodo)}</span>
          <span><strong>${Number(f.puntos)} pts</strong> <span class="muted">(${Number(f.victorias)} V)</span></span>
        </li>
      `;
    }).join('');
  }

  function etiquetaJuegoHistorial(texto) {
    const lower = String(texto || '').toLowerCase();
    if (lower.startsWith('triqui')) return 'Triqui';
    if (lower.startsWith('ahorcado')) return 'Ahorcado';
    if (lower.startsWith('ppt')) return 'PPT';
    if (lower.startsWith('dados')) return 'Dados';
    return 'Sala';
  }

  function renderizarTodo(data) {
    if (!data) return;
    const juego = data.juego || 'triqui';
    const modo = data.modo || 'decision';
    const dif = data.dificultad || 'dificil';

    const tarjetaJuego = document.getElementById('tarjetaJuegoPrincipal');
    if (tarjetaJuego) tarjetaJuego.className = 'card tema-' + juego;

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

    const relojesWrap = document.getElementById('relojesInfinitoWrap');
    if (relojesWrap) {
      const mostrarRel = juego === 'triqui' && modo === 'infinito';
      relojesWrap.style.display = mostrarRel ? '' : 'none';
      if (mostrarRel) {
        const rx = Number(data.reloj_x ?? 120);
        const ro = Number(data.reloj_o ?? 120);
        const fichaT = data.ficha_turno || 'X';
        const activa = !data.ganador && !data.empate;
        document.getElementById('relojTextoX').textContent = formatearReloj(rx);
        document.getElementById('relojTextoO').textContent = formatearReloj(ro);
        const pxEl = document.getElementById('relojPanelX');
        const poEl = document.getElementById('relojPanelO');
        pxEl.className = 'reloj-bando' + (activa && fichaT === 'X' ? (rx <= 20 ? ' peligro' : ' corriendo') : '');
        poEl.className = 'reloj-bando' + (activa && fichaT === 'O' ? (ro <= 20 ? ' peligro' : ' corriendo') : '');
      }
    }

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
          txtTurno = 'Ronda resuelta. Pulsa "Siguiente ronda" para rotar salida y jugar de nuevo.';
        } else if (ppt.ia_activa) {
          txtTurno = ppt.j2_eligio
            ? 'Rival IA activo: la IA ya abrió esta ronda. Elige tu jugada para resolver.'
            : 'Rival IA activo: elige Piedra, Papel o Tijera; la IA responderá al instante.';
        } else if (ppt.mi_rol === 'J1' && ppt.j1_eligio) {
          txtTurno = 'Ya enviaste tu jugada como J1. Espera la elección de J2.';
        } else if (ppt.mi_rol === 'J2' && ppt.j2_eligio) {
          txtTurno = 'Ya enviaste tu jugada como J2. Espera la elección de J1.';
        } else {
          txtTurno = 'Elige Piedra, Papel o Tijera o activa "Rival IA".';
        }
      } else if (juego === 'dados') {
        const t1v = Number(dd.tirada1 || 0);
        const t2v = Number(dd.tirada2 || 0);
        if (dd.resultado) {
          txtTurno = 'Ronda finalizada. Pulsa "Siguiente ronda" para alternar salida y lanzar.';
        } else if (dd.ia_activa) {
          txtTurno = (dd.turno === 'J2' && t1v > 0 && t2v === 0)
            ? 'Rival IA activo: la IA ya tiró primero en esta ronda. ¡Toca lanzar tus 2 dados!'
            : 'Rival IA activo: pulsa "Tirar mis 2 dados" para jugar contra la IA.';
        } else if (dd.mi_rol && dd.mi_rol === dd.turno) {
          txtTurno = `Es tu turno (${dd.mi_rol}) para tirar tus 2 dados.`;
        } else if (dd.mi_rol && dd.mi_rol !== dd.turno) {
          txtTurno = `Es el turno de ${dd.turno}. Tu rol es ${dd.mi_rol}; espera tu turno.`;
        } else {
          txtTurno = `Turno de ${dd.turno} para lanzar sus 2 dados.`;
        }
      } else {
        txtTurno = 'Propón una palabra, usa "Aleatoria" o deja que "IA propone palabra" abra la ronda.';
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
      btn.className = 'celda-t' + (marca === 'X' ? ' ficha-x' : (marca === 'O' ? ' ficha-o' : '')) + (lineaSet.has(idx) ? ' ganadora' : '');
      btn.disabled = !rondaActiva || marca !== '' || bloqueadoPorTurnoTriqui;
      btn.textContent = marca;
    });

    const ah = data.ahorcado || {};
    const erroresAh = Math.max(0, Math.min(6, Number(ah.errores || 0)));
    for (let p = 1; p <= 6; p++) {
      const elPart = document.getElementById('ahPart' + p);
      if (elPart) elPart.classList.toggle('visible', p <= erroresAh);
    }
    const segs = document.querySelectorAll('#barraAmenazaAh .amenaza-seg');
    segs.forEach((seg, i) => {
      seg.className = 'amenaza-seg';
      if (i < erroresAh) {
        seg.classList.add(erroresAh >= 4 ? 'activa-alta' : 'activa-leve');
      }
    });
    const pistaTxt = ah.pista ? ` · Pista: "${ah.pista}"` : '';
    const autorTxt = ah.autor ? ` · Propuesta por: ${ah.autor}${ah.es_autor ? ' (Tú)' : ''}` : '';
    document.getElementById('infoAhorcado').textContent = `Errores: ${erroresAh}/6${pistaTxt}${autorTxt}`;

    const disp = Array.isArray(ah.display) ? ah.display : [];
    document.getElementById('slotsAhorcado').innerHTML = disp.length
      ? disp.map((ch) => ch === ' ' ? '<span style="width:14px;"></span>' : `<span class="slot-let">${escapeHtml(ch)}</span>`).join('')
      : '<span class="muted">Propón una palabra, usa "Aleatoria" o "IA propone palabra".</span>';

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

    const btnTogglePpt = document.getElementById('btnToggleIaPpt');
    if (btnTogglePpt) {
      btnTogglePpt.textContent = ppt.ia_activa ? 'Rival IA: On' : 'Rival IA: Off';
      btnTogglePpt.className = 'btn ' + (ppt.ia_activa ? 'btn-ok' : 'btn-primary');
    }

    const yaElegiPpt = Boolean(ppt.resultado)
      || (ppt.mi_rol === 'J1' && ppt.j1_eligio)
      || (ppt.mi_rol === 'J2' && ppt.j2_eligio);
    ['btnPptPiedra', 'btnPptPapel', 'btnPptTijera'].forEach((idBtn) => {
      const b = document.getElementById(idBtn);
      if (b) b.disabled = yaElegiPpt;
    });

    const d1A = Number(dd.d1_a || 1);
    const d1B = Number(dd.d1_b || 1);
    const d2A = Number(dd.d2_a || 1);
    const d2B = Number(dd.d2_b || 1);
    renderDadoPips('dado1A', d1A);
    renderDadoPips('dado1B', d1B);
    renderDadoPips('dado2A', d2A);
    renderDadoPips('dado2B', d2B);

    document.getElementById('apDados1').textContent = (dd.ap1 || 'Jugador 1') + (dd.mi_rol === 'J1' ? ' (Tú)' : '');
    document.getElementById('apDados2').textContent = (dd.ap2 || 'Jugador 2') + (dd.mi_rol === 'J2' ? ' (Tú)' : '');
    const t1Val = Number(dd.tirada1 || 0);
    const t2Val = Number(dd.tirada2 || 0);
    const dobles1 = (t1Val > 0 && d1A === d1B) ? ' · ¡Dobles!' : '';
    const dobles2 = (t2Val > 0 && d2A === d2B) ? ' · ¡Dobles!' : '';
    document.getElementById('estDados1').textContent = `Ronda: ${t1Val > 0 ? t1Val : '—'}${dobles1} · Pts: ${Number(dd.p1 || 0)}`;
    document.getElementById('estDados2').textContent = `Ronda: ${t2Val > 0 ? t2Val : '—'}${dobles2} · Pts: ${Number(dd.p2 || 0)}`;
    document.getElementById('rolDados1').className = 'dado-panel' + (!dd.resultado && dd.turno === 'J1' && t1Val === 0 ? ' turno-ahora' : '');
    document.getElementById('rolDados2').className = 'dado-panel' + (!dd.resultado && dd.turno === 'J2' && t2Val === 0 ? ' turno-ahora' : '');

    const btnToggleDados = document.getElementById('btnToggleIaDados');
    if (btnToggleDados) {
      btnToggleDados.textContent = dd.ia_activa ? 'Rival IA: On' : 'Rival IA: Off';
      btnToggleDados.className = 'btn ' + (dd.ia_activa ? 'btn-ok' : 'btn-primary');
    }

    const btnTirar = document.getElementById('btnTirarDados');
    if (btnTirar) {
      const noEsMiTurnoDados = !dd.ia_activa && Boolean(dd.mi_rol) && dd.mi_rol !== dd.turno;
      const yaTiroMiRol = !dd.ia_activa && ((dd.mi_rol === 'J1' && t1Val > 0) || (dd.mi_rol === 'J2' && t2Val > 0));
      btnTirar.disabled = Boolean(dd.resultado) || noEsMiTurnoDados || yaTiroMiRol || (t1Val > 0 && t2Val > 0);
    }

    const reglasBox = document.getElementById('reglasBox');
    if (reglasBox) {
      if (juego === 'ahorcado') reglasBox.innerHTML = `<p class="muted"><strong>Ahorcado (+${PTS_AH} pts):</strong> Máximo 6 errores. Puedes proponer palabra, pedir aleatoria o dejar que la IA abra con palabra.</p>`;
      else if (juego === 'ppt') reglasBox.innerHTML = `<p class="muted"><strong>PPT (+${PTS_PPT} pts):</strong> Piedra vence a Tijera, Tijera a Papel y Papel a Piedra. Soporta 2 jugadores o Rival IA con salida alternada.</p>`;
      else if (juego === 'dados') reglasBox.innerHTML = `<p class="muted"><strong>Dados Duelo (+${PTS_DADOS} pts):</strong> Cada jugador tira 2 dados por turno y suma su total; soporta 2 jugadores o Rival IA con salida alternada.</p>`;
      else reglasBox.innerHTML = `<p class="muted"><strong>${escapeHtml(NOMBRES_MODO[modo] || 'Modo')}:</strong> ${escapeHtml(REGLAS_MODO[modo] || '')}</p>`;
    }

    const inpAp = document.getElementById('inputApuesta');
    if (inpAp && document.activeElement !== inpAp && typeof data.apuesta === 'string') inpAp.value = data.apuesta;

    document.getElementById('apuestaDisplay').innerHTML = data.apuesta
      ? `<div class="apuesta-placa">🎯 Reto / Apuesta: “${escapeHtml(data.apuesta)}”</div>`
      : '<span class="muted">Sin apuesta anotada.</span>';

    document.getElementById('rachaBox').innerHTML = (data.racha && data.racha.quien)
      ? `<span class="pill-creator">🔥 Racha: ${escapeHtml(data.racha.quien)} (${Number(data.racha.num)} seguidas)</span>`
      : '';

    const hList = Array.isArray(data.historial) ? data.historial : [];
    document.getElementById('historialBox').innerHTML = hList.length
      ? hList.map((item) => `<li class="hist-item"><span>${escapeHtml(item)}</span><span class="badge-juego">${escapeHtml(etiquetaJuegoHistorial(item))}</span></li>`).join('')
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
    const fichaT = estadoActual.ficha_turno || 'X';
    if (fichaT === 'X') {
      const sigX = Math.max(0, Number(estadoActual.reloj_x ?? 120) - 1);
      estadoActual.reloj_x = sigX;
      if (sigX === 0) {
        renderizarTodo(estadoActual);
        consultarEstado();
        return;
      }
    } else {
      const sigO = Math.max(0, Number(estadoActual.reloj_o ?? 120) - 1);
      estadoActual.reloj_o = sigO;
      if (sigO === 0) {
        renderizarTodo(estadoActual);
        consultarEstado();
        return;
      }
    }
    renderizarTodo(estadoActual);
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