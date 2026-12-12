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
    ['nombre' => 'Aurora Cian', 'a' => 'rgba(56, 189, 248, 0.29)', 'b' => 'rgba(129, 140, 248, 0.24)', 'c' => 'rgba(34, 197, 94, 0.14)', 'acento' => '#38bdf8', 'borde' => 'rgba(56, 189, 248, 0.34)'],
    ['nombre' => 'Brasa Ámbar', 'a' => 'rgba(245, 158, 11, 0.28)', 'b' => 'rgba(251, 113, 133, 0.22)', 'c' => 'rgba(250, 204, 21, 0.13)', 'acento' => '#f59e0b', 'borde' => 'rgba(245, 158, 11, 0.34)'],
    ['nombre' => 'Bosque Esmeralda', 'a' => 'rgba(16, 185, 129, 0.29)', 'b' => 'rgba(56, 189, 248, 0.20)', 'c' => 'rgba(163, 230, 53, 0.13)', 'acento' => '#10b981', 'borde' => 'rgba(16, 185, 129, 0.34)'],
    ['nombre' => 'Nebulosa Violeta', 'a' => 'rgba(168, 85, 247, 0.30)', 'b' => 'rgba(236, 72, 153, 0.22)', 'c' => 'rgba(56, 189, 248, 0.14)', 'acento' => '#a855f7', 'borde' => 'rgba(168, 85, 247, 0.34)'],
    ['nombre' => 'Rubí Eléctrico', 'a' => 'rgba(244, 63, 94, 0.28)', 'b' => 'rgba(245, 158, 11, 0.21)', 'c' => 'rgba(168, 85, 247, 0.14)', 'acento' => '#f43f5e', 'borde' => 'rgba(244, 63, 94, 0.34)'],
    ['nombre' => 'Laguna Turquesa', 'a' => 'rgba(20, 184, 166, 0.29)', 'b' => 'rgba(99, 102, 241, 0.22)', 'c' => 'rgba(52, 211, 153, 0.13)', 'acento' => '#14b8a6', 'borde' => 'rgba(20, 184, 166, 0.34)'],
    ['nombre' => 'Sol Dorado', 'a' => 'rgba(234, 179, 8, 0.28)', 'b' => 'rgba(249, 115, 22, 0.22)', 'c' => 'rgba(56, 189, 248, 0.13)', 'acento' => '#eab308', 'borde' => 'rgba(234, 179, 8, 0.34)'],
    ['nombre' => 'Coral Magenta', 'a' => 'rgba(236, 72, 153, 0.28)', 'b' => 'rgba(56, 189, 248, 0.22)', 'c' => 'rgba(251, 191, 36, 0.13)', 'acento' => '#ec4899', 'borde' => 'rgba(236, 72, 153, 0.34)'],
    ['nombre' => 'Glaciar Ártico', 'a' => 'rgba(125, 211, 252, 0.28)', 'b' => 'rgba(59, 130, 246, 0.22)', 'c' => 'rgba(192, 132, 252, 0.13)', 'acento' => '#7dd3fc', 'borde' => 'rgba(125, 211, 252, 0.34)'],
    ['nombre' => 'Lima Neón', 'a' => 'rgba(132, 204, 22, 0.27)', 'b' => 'rgba(20, 184, 166, 0.21)', 'c' => 'rgba(245, 158, 11, 0.13)', 'acento' => '#84cc16', 'borde' => 'rgba(132, 204, 22, 0.34)'],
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

function obtenerClima12Horas(int $ts, string $baseDir): array {
    $bloque12h = intdiv(max(0, $ts), 43200);
    $semillaFile = rtrim($baseDir, '/\\') . '/.clima_12h_semilla.json';
    $store = [];

    if (is_file($semillaFile) && is_readable($semillaFile)) {
        $decoded = json_decode((string) file_get_contents($semillaFile), true);
        if (is_array($decoded)) {
            $store = $decoded;
        }
    }

    $key = (string) $bloque12h;
    if (!isset($store[$key]) || !is_int($store[$key])) {
        $prev = isset($store[(string) ($bloque12h - 1)]) ? (int) $store[(string) ($bloque12h - 1)] : -1;
        do {
            $pick = random_int(0, 3);
        } while ($pick === $prev);
        $store[$key] = $pick;
        foreach (array_keys($store) as $k) {
            if ((int) $k < $bloque12h - 4) {
                unset($store[$k]);
            }
        }
        if (is_writable($baseDir)) {
            @file_put_contents($semillaFile, json_encode($store), LOCK_EX);
        }
    }

    $ciclo = ((int) $store[$key]) % 4;
    if ($ciclo === 0) {
        return ['clase' => 'clima-lluvia', 'etiqueta' => 'Lluvia'];
    }
    if ($ciclo === 1) {
        return ['clase' => 'clima-tormenta', 'etiqueta' => 'Tormenta'];
    }
    if ($ciclo === 2) {
        return ['clase' => 'clima-nieve', 'etiqueta' => 'Nieve'];
    }
    return ['clase' => 'clima-flores', 'etiqueta' => 'Flores'];
}

function sanitizarMediaUrl(string $raw): string {
    $url = trim(str_replace('\\', '/', $raw));
    if ($url === '') return '';
    if (preg_match('#^(https?://|/|\./|[a-zA-Z0-9_.-]+/)[^\s"\'<>]+$#', $url)) {
        return $url;
    }
    return '';
}

function cargarPromoExterna(): array {
    $resultado = [
        'directorio' => [],
        'promociones' => [],
    ];

    $rutas = [__DIR__ . '/promo.json', __DIR__ . '/data/promo.json', __DIR__ . '/ads/promo.json'];
    foreach ($rutas as $ruta) {
        if (!is_file($ruta) || !is_readable($ruta)) {
            continue;
        }
        $raw = file_get_contents($ruta);
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data)) {
            continue;
        }

        if (isset($data['directorio']) && is_array($data['directorio'])) {
            foreach ($data['directorio'] as $item) {
                if (!is_array($item)) continue;
                $nom = trim((string) ($item['nombre'] ?? ($item['marca'] ?? ($item['restaurante'] ?? ''))));
                if ($nom === '') continue;
                $resultado['directorio'][] = [
                    'nombre' => $nom,
                    'categoria' => trim((string) ($item['categoria'] ?? ($item['tipo'] ?? ''))),
                    'direccion' => trim((string) ($item['direccion'] ?? ($item['ubicacion'] ?? ''))),
                    'telefono' => trim((string) ($item['telefono'] ?? ($item['whatsapp'] ?? ($item['celular'] ?? '')))),
                    'enlace' => sanitizarMediaUrl((string) ($item['enlace'] ?? ($item['url'] ?? ''))),
                ];
            }
        }

        $promosFuente = [];
        if (isset($data['promociones']) && is_array($data['promociones'])) {
            $promosFuente = $data['promociones'];
        } elseif (isset($data['promos']) && is_array($data['promos'])) {
            $promosFuente = $data['promos'];
        } elseif (isset($data['titulo']) || isset($data['texto']) || isset($data['imagen']) || isset($data['video'])) {
            $promosFuente = [$data];
        }

        foreach ($promosFuente as $pr) {
            if (!is_array($pr)) continue;
            $insignia = trim((string) ($pr['insignia'] ?? ($pr['etiqueta'] ?? '')));
            $subtitulo = trim((string) ($pr['subtitulo'] ?? ''));
            $titulo = trim((string) ($pr['titulo'] ?? ''));
            $texto = trim((string) ($pr['texto'] ?? ($pr['descripcion'] ?? '')));
            $imagen = sanitizarMediaUrl((string) ($pr['imagen'] ?? ($pr['img'] ?? ($pr['banner'] ?? ''))));
            $video = sanitizarMediaUrl((string) ($pr['video'] ?? ($pr['mp4'] ?? '')));
            $url = sanitizarMediaUrl((string) ($pr['url'] ?? ($pr['enlace'] ?? '')));
            $boton = trim((string) ($pr['boton'] ?? ''));

            if ($insignia === '' && $subtitulo === '' && $titulo === '' && $texto === '' && $imagen === '' && $video === '' && $url === '') {
                continue;
            }

            $resultado['promociones'][] = [
                'insignia' => $insignia,
                'subtitulo' => $subtitulo,
                'titulo' => $titulo,
                'texto' => $texto,
                'boton' => $boton !== '' ? $boton : ($url !== '' ? 'Ver más' : ''),
                'url' => $url,
                'imagen' => $imagen,
                'video' => $video,
            ];
        }
        break;
    }

    return $resultado;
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

function formatearComparativaMensual(array $v): string {
    $act = (int) ($v['actual'] ?? 0);
    $pct = (float) ($v['porcentaje'] ?? 0);
    $tend = (string) ($v['tendencia'] ?? 'igual');
    if ($tend === 'subio') return "{$act} (+{$pct}% vs mes ant.)";
    if ($tend === 'bajo') return "{$act} ({$pct}% vs mes ant.)";
    return "{$act} (= vs mes ant.)";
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

function fichaJ1PorRonda(int $ronda): string {
    return ($ronda % 2 === 1) ? 'X' : 'O';
}

function quienAbreRondaTriqui(string $modo, int $ronda, string $fichaJ1): string {
    if ($modo === 'ia') {
        return ($ronda % 2 === 0) ? 'J2' : 'J1';
    }
    return ($fichaJ1 === 'X') ? 'J1' : 'J2';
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

function elegirJugadaPptIA(string $dificultad): string {
    $opciones = ['piedra', 'papel', 'tijera'];
    return $opciones[array_rand($opciones)];
}

function resolverReglaPpt(string $j1, string $j2): string {
    if ($j1 === $j2) return 'empate';
    $ganaJ1 = ($j1 === 'piedra' && $j2 === 'tijera')
        || ($j1 === 'tijera' && $j2 === 'papel')
        || ($j1 === 'papel' && $j2 === 'piedra');
    return $ganaJ1 ? 'J1' : 'J2';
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
    if (!is_array($marcas) || count($marcas) !== 9) {
        $marcas = array_map(fn($v) => ($v === 'X' || $v === 'O') ? $v : '', $casillas);
    }
    $linea = json_decode($sala['linea'] ?? '[]', true);
    if (!is_array($linea)) $linea = [];
    $historial = json_decode($sala['historial'] ?? '[]', true);
    if (!is_array($historial)) $historial = [];

    $juegoActivo = in_array($sala['juego'] ?? 'triqui', JUEGOS_VALIDOS, true) ? (string) $sala['juego'] : 'triqui';
    $modoActivo = in_array($sala['modo'] ?? 'decision', MODOS_VALIDOS, true) ? (string) $sala['modo'] : 'decision';
    $difActiva = in_array((string) ($sala['dificultad'] ?? 'dificil'), DIFICULTADES_VALIDAS, true)
        ? (string) $sala['dificultad'] : 'dificil';
    $rachaJuego = (string) ($sala['racha_juego'] ?? '');
    $rachaQuien = (string) ($sala['racha_quien'] ?? '');
    $rachaNum = (int) ($sala['racha_num'] ?? 0);

    $jxId = (string) ($sala['jugador_x_id'] ?? '');
    $joId = (string) ($sala['jugador_o_id'] ?? '');
    $miRolTriqui = ($uidActual !== '' && $uidActual === $jxId) ? 'J1' : (($uidActual !== '' && $uidActual === $joId) ? 'J2' : '');

    $rondaT = max(1, (int) ($sala['ronda_triqui'] ?? 1));
    $fichaJ1 = (((string) ($sala['triqui_ficha_j1'] ?? '')) === 'O') ? 'O' : 'X';
    $fichaJ2 = $fichaJ1 === 'X' ? 'O' : 'X';
    $apT1 = limpiarApodo((string) ($sala['triqui_apodo1'] ?? '')) ?: 'Jugador 1';
    $apT2 = $modoActivo === 'ia' ? 'IA' : (limpiarApodo((string) ($sala['triqui_apodo2'] ?? '')) ?: 'Jugador 2');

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
    $pptAp1 = limpiarApodo((string) ($sala['ppt_apodo1'] ?? '')) ?: 'Jugador 1';
    $pptAp2 = $pptIaActiva ? 'IA' : (limpiarApodo((string) ($sala['ppt_apodo2'] ?? '')) ?: 'Jugador 2');

    $dadosIaActiva = ((int) ($sala['dados_ia'] ?? 0) === 1) || ($modoActivo === 'ia' && $juegoActivo === 'dados');
    $dadosId1 = (string) ($sala['dados_id1'] ?? '');
    $dadosId2 = (string) ($sala['dados_id2'] ?? '');
    $miRolDados = ($uidActual !== '' && $uidActual === $dadosId1) ? 'J1' : (($uidActual !== '' && $uidActual === $dadosId2) ? 'J2' : '');
    $dadosAp1 = limpiarApodo((string) ($sala['dados_apodo1'] ?? '')) ?: 'Jugador 1';
    $dadosAp2 = $dadosIaActiva ? 'IA' : (limpiarApodo((string) ($sala['dados_apodo2'] ?? '')) ?: 'Jugador 2');

    return [
        'actualizado' => (int) ($sala['actualizado'] ?? $ahora),
        'juego' => $juegoActivo,
        'modo' => $modoActivo,
        'dificultad' => $difActiva,
        'puntos_x' => (int) ($sala['puntos_x'] ?? 0),
        'puntos_o' => (int) ($sala['puntos_o'] ?? 0),
        'empates' => (int) ($sala['empates'] ?? 0),
        'racha' => [
            'juego' => $rachaJuego,
            'quien' => $rachaQuien,
            'num' => $rachaNum,
        ],
        'apuesta' => (string) ($sala['apuesta'] ?? ''),
        'historial' => $historial,
        'casillas' => $casillas,
        'marcas' => $marcas,
        'turno' => $turnoActual,
        'ficha_turno' => $fichaTurno,
        'ronda_triqui' => $rondaT,
        'triqui_inicia' => ((string) ($sala['triqui_inicia'] ?? 'J1')) === 'J2' ? 'J2' : 'J1',
        'triqui_ficha_j1' => $fichaJ1,
        'triqui_ficha_j2' => $fichaJ2,
        'triqui_ocupado1' => $jxId !== '',
        'triqui_ocupado2' => $joId !== '',
        'mi_rol_triqui' => $miRolTriqui,
        'triqui_ap1' => $apT1,
        'triqui_ap2' => $apT2,
        'reloj_x' => $rxMostrar,
        'reloj_o' => $roMostrar,
        'ganador' => $sala['ganador'],
        'linea' => $linea,
        'empate' => (int) ($sala['empate'] ?? 0),
        'mensaje_final' => $sala['mensaje_final'],
        'ahorcado' => [
            'palabra' => ($ahEstado === 'perdio' || $ahEstado === 'gano' || $esAutorAh) ? $ahPalabra : '',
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
            'display' => $ahDisplay,
        ],
        'ppt' => [
            'j1_eligio' => ((string) ($sala['ppt_j1'] ?? '')) !== '',
            'j2_eligio' => ((string) ($sala['ppt_j2'] ?? '')) !== '',
            'j1_jugada' => ((string) ($sala['ppt_resultado'] ?? '')) !== '' ? (string) ($sala['ppt_j1'] ?? '') : '',
            'j2_jugada' => ((string) ($sala['ppt_resultado'] ?? '')) !== '' ? (string) ($sala['ppt_j2'] ?? '') : '',
            'mi_rol' => $miRolPpt,
            'ap1' => $pptAp1,
            'ap2' => $pptAp2,
            'p1' => (int) ($sala['ppt_p1'] ?? 0),
            'p2' => (int) ($sala['ppt_p2'] ?? 0),
            'empates' => (int) ($sala['ppt_empates'] ?? 0),
            'resultado' => (string) ($sala['ppt_resultado'] ?? ''),
            'ronda' => max(1, (int) ($sala['ppt_ronda'] ?? 1)),
            'ia_activa' => $pptIaActiva,
        ],
        'dados' => [
            'd1_a' => (int) ($sala['dados_d1_a'] ?? 1),
            'd1_b' => (int) ($sala['dados_d1_b'] ?? 1),
            'd2_a' => (int) ($sala['dados_d2_a'] ?? 1),
            'd2_b' => (int) ($sala['dados_d2_b'] ?? 1),
            'tirada1' => (int) ($sala['dados_tirada1'] ?? 0),
            'tirada2' => (int) ($sala['dados_tirada2'] ?? 0),
            'turno' => ((string) ($sala['dados_turno'] ?? 'J1')) === 'J2' ? 'J2' : 'J1',
            'mi_rol' => $miRolDados,
            'ap1' => $dadosAp1,
            'ap2' => $dadosAp2,
            'p1' => (int) ($sala['dados_p1'] ?? 0),
            'p2' => (int) ($sala['dados_p2'] ?? 0),
            'empates' => (int) ($sala['dados_empates'] ?? 0),
            'resultado' => (string) ($sala['dados_resultado'] ?? ''),
            'ronda' => max(1, (int) ($sala['dados_ronda'] ?? 1)),
            'ia_activa' => $dadosIaActiva,
        ],
    ];
}

function resolverTiradaDadosConIa(PDO $pdo, array $sala, string $uid, string $apodoLimpio, int $ahora): array {
    $ronda = max(1, (int) ($sala['dados_ronda'] ?? 1));
    $p1 = (int) ($sala['dados_p1'] ?? 0);
    $p2 = (int) ($sala['dados_p2'] ?? 0);
    $emp = (int) ($sala['dados_empates'] ?? 0);
    $hist = json_decode($sala['historial'] ?? '[]', true);
    if (!is_array($hist)) $hist = [];

    $ap1 = limpiarApodo((string) ($sala['dados_apodo1'] ?? '')) ?: ($apodoLimpio !== '' ? $apodoLimpio : 'Jugador 1');
    $ap2 = 'IA';
    $id1 = (string) ($sala['dados_id1'] ?? '');
    if ($id1 === '' || $id1 === 'IA_BOT') {
        $id1 = $uid;
    }

    $t1 = (int) ($sala['dados_tirada1'] ?? 0);
    $t2 = (int) ($sala['dados_tirada2'] ?? 0);
    $d1a = (int) ($sala['dados_d1_a'] ?? 1);
    $d1b = (int) ($sala['dados_d1_b'] ?? 1);
    $d2a = (int) ($sala['dados_d2_a'] ?? 1);
    $d2b = (int) ($sala['dados_d2_b'] ?? 1);

    if ($t1 === 0 && $t2 === 0 && ($ronda % 2 === 0)) {
        $d1a = random_int(1, 6);
        $d1b = random_int(1, 6);
        $t1 = $d1a + $d1b;
    }

    $d2a = random_int(1, 6);
    $d2b = random_int(1, 6);
    $t2 = $d2a + $d2b;

    if ($t1 === 0) {
        $d1a = random_int(1, 6);
        $d1b = random_int(1, 6);
        $t1 = $d1a + $d1b;
    }

    $res = '';
    if ($t1 > $t2) {
        $p1 += PUNTOS_VICTORIA_DADOS;
        $res = "Ganó {$ap1} ({$t1}) sobre IA ({$t2}) · +" . PUNTOS_VICTORIA_DADOS . ' pts';
        sumarPuntosSemana($pdo, $ap1, PUNTOS_VICTORIA_DADOS);
        $hist = agregarHistorial($hist, "Dados (R{$ronda}): {$ap1} ({$t1}) venció a IA ({$t2})");
    } elseif ($t2 > $t1) {
        $p2 += PUNTOS_VICTORIA_DADOS;
        $res = "Ganó IA ({$t2}) sobre {$ap1} ({$t1}) · +" . PUNTOS_VICTORIA_DADOS . ' pts';
        $hist = agregarHistorial($hist, "Dados (R{$ronda}): IA ({$t2}) venció a {$ap1} ({$t1})");
    } else {
        $emp += 1;
        $res = "Empate en Dados ({$t1} vs {$t2})";
        $hist = agregarHistorial($hist, "Dados (R{$ronda}): empate {$t1} - {$t2}");
    }

    $nuevoAct = max($ahora, (int) ($sala['actualizado'] ?? 0) + 1);
    $pdo->prepare('
        UPDATE salas
        SET dados_d1_a = :d1a, dados_d1_b = :d1b, dados_d2_a = :d2a, dados_d2_b = :d2b,
            dados_tirada1 = :t1, dados_tirada2 = :t2, dados_turno = "J1",
            dados_id1 = :id1, dados_id2 = "IA_BOT", dados_apodo1 = :ap1, dados_apodo2 = :ap2,
            dados_p1 = :p1, dados_p2 = :p2, dados_empates = :emp, dados_resultado = :res,
            historial = :hist, actualizado = :act
        WHERE codigo = :c
    ')->execute([
        'd1a' => $d1a, 'd1b' => $d1b, 'd2a' => $d2a, 'd2b' => $d2b,
        't1' => $t1, 't2' => $t2, 'id1' => $id1, 'ap1' => $ap1, 'ap2' => $ap2,
        'p1' => $p1, 'p2' => $p2, 'emp' => $emp, 'res' => $res,
        'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE), 'act' => $nuevoAct, 'c' => $sala['codigo'],
    ]);

    $stmt = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
    $stmt->execute(['c' => $sala['codigo']]);
    return $stmt->fetch() ?: $sala;
}

function procesarAccionSala(PDO $pdo, string $codigoSala, string $accion, array $datos, string $uid, string $apodoLimpio, int $ahora): array {
    iniciarTransaccionSegura($pdo);
    try {
        $stmt = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
        $stmt->execute(['c' => $codigoSala]);
        $sala = $stmt->fetch();
        if (!$sala) {
            $pdo->commit();
            return ['ok' => false, 'error' => 'La sala no existe.', 'status' => 404];
        }

        $sala = sincronizarRelojesInfinito($pdo, $sala, $ahora);

        $juego = in_array($sala['juego'] ?? 'triqui', JUEGOS_VALIDOS, true) ? (string) $sala['juego'] : 'triqui';
        $modo = in_array($sala['modo'] ?? 'decision', MODOS_VALIDOS, true) ? (string) $sala['modo'] : 'decision';
        $dif = in_array((string) ($sala['dificultad'] ?? 'dificil'), DIFICULTADES_VALIDAS, true)
            ? (string) $sala['dificultad'] : 'dificil';
        $ptsX = (int) ($sala['puntos_x'] ?? 0);
        $ptsO = (int) ($sala['puntos_o'] ?? 0);
        $empates = (int) ($sala['empates'] ?? 0);
        $rachaJ = (string) ($sala['racha_juego'] ?? '');
        $rachaQ = (string) ($sala['racha_quien'] ?? '');
        $rachaN = (int) ($sala['racha_num'] ?? 0);
        $apuesta = (string) ($sala['apuesta'] ?? '');
        $hist = json_decode($sala['historial'] ?? '[]', true);
        if (!is_array($hist)) $hist = [];

        $casillas = json_decode($sala['casillas'] ?? '[]', true);
        if (!is_array($casillas) || count($casillas) !== 9) $casillas = casillasVacias();
        $marcas = json_decode($sala['marcas'] ?? '[]', true);
        if (!is_array($marcas) || count($marcas) !== 9) $marcas = array_fill(0, 9, '');
        $colaX = json_decode($sala['cola_x'] ?? '[]', true);
        $colaO = json_decode($sala['cola_o'] ?? '[]', true);
        if (!is_array($colaX)) $colaX = [];
        if (!is_array($colaO)) $colaO = [];

        $turno = ((string) ($sala['turno'] ?? 'J1')) === 'J2' ? 'J2' : 'J1';
        $rondaT = max(1, (int) ($sala['ronda_triqui'] ?? 1));
        $fichaJ1 = fichaJ1PorRonda($rondaT);
        $fichaJ2 = $fichaJ1 === 'X' ? 'O' : 'X';
        $jxId = (string) ($sala['jugador_x_id'] ?? '');
        $joId = (string) ($sala['jugador_o_id'] ?? '');
        $apT1 = limpiarApodo((string) ($sala['triqui_apodo1'] ?? ''));
        $apT2 = limpiarApodo((string) ($sala['triqui_apodo2'] ?? ''));
        $ganador = $sala['ganador'];
        $linea = json_decode($sala['linea'] ?? '[]', true);
        if (!is_array($linea)) $linea = [];
        $empate = (int) ($sala['empate'] ?? 0);
        $msgFinal = $sala['mensaje_final'];

        $ahPal = (string) ($sala['ahorcado_palabra'] ?? '');
        $ahPis = (string) ($sala['ahorcado_pista'] ?? '');
        $ahAut = (string) ($sala['ahorcado_autor'] ?? '');
        $ahPista = $ahPis;
        $ahAutor = $ahAut;
        $ahAutId = (string) ($sala['ahorcado_autor_id'] ?? '');
        $ahGan = (string) ($sala['ahorcado_ganador'] ?? '');
        $ahPer = (string) ($sala['ahorcado_perdedor'] ?? '');
        $ahLet = json_decode($sala['ahorcado_letras'] ?? '[]', true);
        if (!is_array($ahLet)) $ahLet = [];
        $ahErr = (int) ($sala['ahorcado_errores'] ?? 0);
        $ahEst = (string) ($sala['ahorcado_estado'] ?? 'esperando');
        $ahGanadas = (int) ($sala['ahorcado_ganadas'] ?? 0);
        $ahPerdidas = (int) ($sala['ahorcado_perdidas'] ?? 0);
        $ahRonda = (int) ($sala['ahorcado_ronda'] ?? 0);

        $pptJ1 = (string) ($sala['ppt_j1'] ?? '');
        $pptJ2 = (string) ($sala['ppt_j2'] ?? '');
        $pptId1 = (string) ($sala['ppt_id1'] ?? '');
        $pptId2 = (string) ($sala['ppt_id2'] ?? '');
        $pptAp1 = limpiarApodo((string) ($sala['ppt_apodo1'] ?? ''));
        $pptAp2 = limpiarApodo((string) ($sala['ppt_apodo2'] ?? ''));
        $pptP1 = (int) ($sala['ppt_p1'] ?? 0);
        $pptP2 = (int) ($sala['ppt_p2'] ?? 0);
        $pptEmp = (int) ($sala['ppt_empates'] ?? 0);
        $pptRes = (string) ($sala['ppt_resultado'] ?? '');
        $pptRonda = max(1, (int) ($sala['ppt_ronda'] ?? 1));
        $pptIa = ((int) ($sala['ppt_ia'] ?? 0) === 1) ? 1 : 0;

        $d1a = (int) ($sala['dados_d1_a'] ?? 1);
        $d1b = (int) ($sala['dados_d1_b'] ?? 1);
        $d2a = (int) ($sala['dados_d2_a'] ?? 1);
        $d2b = (int) ($sala['dados_d2_b'] ?? 1);
        $t1 = (int) ($sala['dados_tirada1'] ?? 0);
        $t2 = (int) ($sala['dados_tirada2'] ?? 0);
        $dTur = ((string) ($sala['dados_turno'] ?? 'J1')) === 'J2' ? 'J2' : 'J1';
        $dId1 = (string) ($sala['dados_id1'] ?? '');
        $dId2 = (string) ($sala['dados_id2'] ?? '');
        $dAp1 = limpiarApodo((string) ($sala['dados_apodo1'] ?? ''));
        $dAp2 = limpiarApodo((string) ($sala['dados_apodo2'] ?? ''));
        $dP1 = (int) ($sala['dados_p1'] ?? 0);
        $dP2 = (int) ($sala['dados_p2'] ?? 0);
        $dEmp = (int) ($sala['dados_empates'] ?? 0);
        $dRes = (string) ($sala['dados_resultado'] ?? '');
        $dRonda = max(1, (int) ($sala['dados_ronda'] ?? 1));
        $dIa = ((int) ($sala['dados_ia'] ?? 0) === 1) ? 1 : 0;

        $nombreJugador = $apodoLimpio !== '' ? $apodoLimpio : 'Jugador 1';

        switch ($accion) {
            case 'sincronizar_apodo':
                if ($apodoLimpio !== '') {
                    if ($jxId === $uid) $apT1 = $apodoLimpio;
                    if ($joId === $uid) $apT2 = $apodoLimpio;
                    if ($pptId1 === $uid) $pptAp1 = $apodoLimpio;
                    if ($pptId2 === $uid && $pptIa === 0) $pptAp2 = $apodoLimpio;
                    if ($dId1 === $uid) $dAp1 = $apodoLimpio;
                    if ($dId2 === $uid && $dIa === 0) $dAp2 = $apodoLimpio;
                }
                break;

            case 'cambiar_juego':
                $nuevoJ = (string) ($datos['juego'] ?? 'triqui');
                if (!in_array($nuevoJ, JUEGOS_VALIDOS, true)) {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'Juego no válido.', 'status' => 400];
                }
                $juego = $nuevoJ;
                if ($juego === 'dados' && ($modo === 'ia' || $dIa === 1) && $t1 === 0 && $t2 === 0 && ($dRonda % 2 === 0)) {
                    $d1a = random_int(1, 6);
                    $d1b = random_int(1, 6);
                    $t1 = $d1a + $d1b;
                    $dTur = 'J2';
                }
                $hist = agregarHistorial($hist, 'Cambio a ' . (NOMBRES_JUEGO[$juego] ?? $juego));
                break;

            case 'cambiar_modo':
                $nuevoM = (string) ($datos['modo'] ?? 'decision');
                if (!in_array($nuevoM, MODOS_VALIDOS, true)) {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'Modo no válido.', 'status' => 400];
                }
                $modo = $nuevoM;
                $casillas = casillasVacias();
                $marcas = array_fill(0, 9, '');
                $colaX = [];
                $colaO = [];
                $rondaT = 1;
                $fichaJ1 = fichaJ1PorRonda(1);
                $fichaJ2 = 'O';
                $turno = quienAbreRondaTriqui($modo, 1, $fichaJ1);
                $ganador = null;
                $linea = [];
                $empate = 0;
                $msgFinal = null;
                $jxId = '';
                $joId = '';
                $apT1 = '';
                $apT2 = '';

                if ($modo === 'ia') {
                    $dIa = 1;
                    $pptIa = 1;
                    $dId2 = 'IA_BOT';
                    $dAp2 = 'IA';
                    $pptId2 = 'IA_BOT';
                    $pptAp2 = 'IA';
                    if ($juego === 'dados' && $t1 === 0 && $t2 === 0 && ($dRonda % 2 === 0)) {
                        $d1a = random_int(1, 6);
                        $d1b = random_int(1, 6);
                        $t1 = $d1a + $d1b;
                        $dTur = 'J2';
                    }
                    if ($juego === 'ahorcado' && $ahPal === '') {
                        [$ahPal, $ahPista] = palabraAleatoriaAhorcado();
                        $ahPis = $ahPista;
                        $ahAutor = 'IA';
                        $ahAut = $ahAutor;
                        $ahAutId = 'IA_BOT';
                        $ahEst = 'jugando';
                        $ahRonda = max(1, $ahRonda + 1);
                    }
                }
                $hist = agregarHistorial($hist, 'Triqui: ' . (NOMBRES_MODO[$modo] ?? $modo));
                break;

            case 'cambiar_dificultad':
                $nuevaD = (string) ($datos['dificultad'] ?? 'dificil');
                if (!in_array($nuevaD, DIFICULTADES_VALIDAS, true)) {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'Dificultad no válida.', 'status' => 400];
                }
                $dif = $nuevaD;
                $hist = agregarHistorial($hist, 'Dificultad IA: ' . ucfirst($dif));
                break;

            case 'guardar_apuesta':
                $apuesta = mb_substr(trim((string) ($datos['apuesta'] ?? '')), 0, 120);
                $hist = agregarHistorial($hist, $apuesta !== '' ? "Apuesta: \"{$apuesta}\"" : 'Apuesta limpiada');
                break;

            case 'jugar_triqui':
                if ($ganador !== null || $empate === 1) {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'La ronda ya terminó. Pulsa "Siguiente ronda".', 'status' => 409];
                }
                $celda = (int) ($datos['celda'] ?? -1);
                if ($celda < 0 || $celda > 8 || ($marcas[$celda] ?? '') !== '') {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'Casilla inválida o ya ocupada.', 'status' => 400];
                }

                if ($modo === 'ia') {
                    if ($turno !== 'J1') {
                        $pdo->commit();
                        return ['ok' => false, 'error' => 'Espera el turno de la IA.', 'status' => 409];
                    }
                    if ($jxId === '') $jxId = $uid;
                    if ($apodoLimpio !== '') $apT1 = $apodoLimpio;
                } else {
                    if ($turno === 'J1') {
                        if ($jxId !== '' && $jxId !== $uid) {
                            $pdo->commit();
                            return ['ok' => false, 'error' => 'No puedes jugar por tu rival: el turno y puesto J1 pertenecen a otro jugador.', 'status' => 409];
                        }
                        if ($joId !== '' && $joId === $uid && $jxId === '') {
                            $pdo->commit();
                            return ['ok' => false, 'error' => 'Ya estás ocupando el puesto J2; no puedes jugar por el rival J1.', 'status' => 409];
                        }
                        if ($jxId === '') $jxId = $uid;
                        if ($apodoLimpio !== '') $apT1 = $apodoLimpio;
                    } else {
                        if ($joId !== '' && $joId !== $uid) {
                            $pdo->commit();
                            return ['ok' => false, 'error' => 'No puedes jugar por tu rival: el turno y puesto J2 pertenecen a otro jugador.', 'status' => 409];
                        }
                        if ($jxId !== '' && $jxId === $uid && $joId === '') {
                            $pdo->commit();
                            return ['ok' => false, 'error' => 'Ya estás ocupando el puesto J1; no puedes jugar por el rival J2.', 'status' => 409];
                        }
                        if ($joId === '') $joId = $uid;
                        if ($apodoLimpio !== '') $apT2 = $apodoLimpio;
                    }
                }

                $fichaJugada = ($turno === 'J1') ? $fichaJ1 : $fichaJ2;
                $marcas[$celda] = $fichaJugada;
                $casillas[$celda] = $fichaJugada;
                if ($fichaJugada === 'X') $colaX[] = $celda;
                else $colaO[] = $celda;

                $eval = evaluarTablero($marcas);
                if ($eval !== null) {
                    $ganador = $eval['ganador'];
                    $linea = $eval['linea'];
                    $ganadorRol = ($ganador === $fichaJ1) ? 'J1' : 'J2';
                    $ganadorNombre = ($modo === 'ia' && $ganadorRol === 'J2')
                        ? 'IA'
                        : (($ganadorRol === 'J1') ? ($apT1 ?: 'Jugador 1') : ($apT2 ?: 'Jugador 2'));
                    if ($ganador === 'X') $ptsX += PUNTOS_VICTORIA_TRIQUI;
                    else $ptsO += PUNTOS_VICTORIA_TRIQUI;
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'triqui', $ganadorNombre);
                    $msgFinal = "Ganó {$ganadorNombre} con {$ganador} en la ronda {$rondaT} (+3 pts)";
                    sumarPuntosSemana($pdo, $ganadorNombre, PUNTOS_VICTORIA_TRIQUI);
                    $hist = agregarHistorial($hist, "Triqui (R{$rondaT}): ganó {$ganadorNombre} ({$ganador})");
                } elseif (!in_array('', $marcas, true)) {
                    $empate = 1;
                    $empates += 1;
                    $msgFinal = "Empate en la ronda {$rondaT}.";
                    $hist = agregarHistorial($hist, "Triqui (R{$rondaT}): empate");
                } else {
                    $turno = ($turno === 'J1') ? 'J2' : 'J1';
                    if ($modo === 'ia' && $turno === 'J2') {
                        $fichaIa = $fichaJ2;
                        $movIa = calcularJugadaIA($marcas, $dif, $fichaIa);
                        if ($movIa >= 0 && $marcas[$movIa] === '') {
                            $marcas[$movIa] = $fichaIa;
                            $casillas[$movIa] = $fichaIa;
                            if ($fichaIa === 'X') $colaX[] = $movIa;
                            else $colaO[] = $movIa;

                            $evalIa = evaluarTablero($marcas);
                            if ($evalIa !== null) {
                                $ganador = $evalIa['ganador'];
                                $linea = $evalIa['linea'];
                                if ($ganador === 'X') $ptsX += PUNTOS_VICTORIA_TRIQUI;
                                else $ptsO += PUNTOS_VICTORIA_TRIQUI;
                                [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'triqui', 'IA');
                                $msgFinal = "Ganó la IA con {$fichaIa} en la ronda {$rondaT} (+3 pts)";
                                $hist = agregarHistorial($hist, "Triqui (R{$rondaT}): ganó IA ({$fichaIa})");
                            } elseif (!in_array('', $marcas, true)) {
                                $empate = 1;
                                $empates += 1;
                                $msgFinal = "Empate en la ronda {$rondaT}.";
                                $hist = agregarHistorial($hist, "Triqui (R{$rondaT}): empate");
                            } else {
                                $turno = 'J1';
                            }
                        }
                    }
                }
                break;

            case 'siguiente_ronda':
            case 'reiniciar_triqui':
                if ($accion === 'siguiente_ronda' || ($accion === 'reiniciar_triqui' && ($ganador !== null || $empate === 1 || $modo === 'ia'))) {
                    $rondaT += 1;
                } else {
                    $rondaT = 1;
                    $jxId = '';
                    $joId = '';
                    $apT1 = '';
                    $apT2 = '';
                }
                $casillas = casillasVacias();
                $marcas = array_fill(0, 9, '');
                $colaX = [];
                $colaO = [];
                $fichaJ1 = fichaJ1PorRonda($rondaT);
                $fichaJ2 = $fichaJ1 === 'X' ? 'O' : 'X';
                $turno = quienAbreRondaTriqui($modo, $rondaT, $fichaJ1);
                $ganador = null;
                $linea = [];
                $empate = 0;
                $msgFinal = null;

                if ($modo === 'ia' && $turno === 'J2') {
                    $fichaIa = $fichaJ2;
                    $movIa = calcularJugadaIA($marcas, $dif, $fichaIa);
                    if ($movIa >= 0) {
                        $marcas[$movIa] = $fichaIa;
                        $casillas[$movIa] = $fichaIa;
                        if ($fichaIa === 'X') $colaX[] = $movIa;
                        else $colaO[] = $movIa;
                        $turno = 'J1';
                    }
                }
                $hist = agregarHistorial($hist, "Triqui: ronda {$rondaT} iniciada");
                break;

            case 'liberar_triqui':
                $rondaT = 1;
                $jxId = '';
                $joId = '';
                $apT1 = '';
                $apT2 = '';
                $casillas = casillasVacias();
                $marcas = array_fill(0, 9, '');
                $colaX = [];
                $colaO = [];
                $fichaJ1 = fichaJ1PorRonda(1);
                $fichaJ2 = 'O';
                $turno = quienAbreRondaTriqui($modo, 1, $fichaJ1);
                $ganador = null;
                $linea = [];
                $empate = 0;
                $msgFinal = null;
                $hist = agregarHistorial($hist, 'Triqui: puestos J1/J2 liberados');
                break;

            case 'ahorcado_definir':
                $pal = normalizarPalabraAhorcado((string) ($datos['palabra'] ?? ''));
                $pis = mb_substr(trim((string) ($datos['pista'] ?? '')), 0, 120);
                if (mb_strlen(str_replace(' ', '', $pal), 'UTF-8') < 2) {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'Escribe una palabra de al menos 2 letras.', 'status' => 400];
                }
                $ahPal = $pal;
                $ahPista = $pis;
                $ahPis = $ahPista;
                $ahAutor = $nombreJugador;
                $ahAut = $ahAutor;
                $ahAutId = $uid;
                $ahGan = '';
                $ahPer = '';
                $ahLet = [];
                $ahErr = 0;
                $ahEst = 'jugando';
                $ahRonda += 1;
                $hist = agregarHistorial($hist, "Ahorcado (R{$ahRonda}): palabra propuesta por {$ahAutor}");
                break;

            case 'ahorcado_aleatoria':
                [$ahPal, $ahPista] = palabraAleatoriaAhorcado();
                $ahPis = $ahPista;
                $ahAutor = $nombreJugador;
                $ahAut = $ahAutor;
                $ahAutId = $uid;
                $ahGan = '';
                $ahPer = '';
                $ahLet = [];
                $ahErr = 0;
                $ahEst = 'jugando';
                $ahRonda += 1;
                $hist = agregarHistorial($hist, "Ahorcado (R{$ahRonda}): palabra aleatoria");
                break;

            case 'ahorcado_ia_palabra':
            case 'ahorcado_ia_inicia':
                [$ahPal, $ahPista] = palabraAleatoriaAhorcado();
                $ahPis = $ahPista;
                $ahAutor = 'IA';
                $ahAut = $ahAutor;
                $ahAutId = 'IA_BOT';
                $ahGan = '';
                $ahPer = '';
                $ahLet = [];
                $ahErr = 0;
                $ahEst = 'jugando';
                $ahRonda += 1;
                $hist = agregarHistorial($hist, "Ahorcado (R{$ahRonda}): palabra propuesta por IA");
                break;

            case 'ahorcado_letra':
                if ($ahEst !== 'jugando' || $ahPal === '') {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'No hay una ronda activa de Ahorcado.', 'status' => 409];
                }
                if ($ahAutId !== '' && $ahAutId !== 'IA_BOT' && $uid === $ahAutId) {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'Quien propuso la palabra no adivina su propia palabra.', 'status' => 409];
                }
                $let = normalizarPalabraAhorcado((string) ($datos['letra'] ?? ''));
                $let = mb_substr(str_replace(' ', '', $let), 0, 1, 'UTF-8');
                if ($let === '' || in_array($let, $ahLet, true)) {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'Letra inválida o ya usada.', 'status' => 400];
                }
                $ahLet[] = $let;
                if (mb_strpos($ahPal, $let, 0, 'UTF-8') === false) {
                    $ahErr += 1;
                }

                $completa = true;
                $len = mb_strlen($ahPal, 'UTF-8');
                for ($i = 0; $i < $len; $i++) {
                    $ch = mb_substr($ahPal, $i, 1, 'UTF-8');
                    if ($ch !== ' ' && !in_array($ch, $ahLet, true)) {
                        $completa = false;
                        break;
                    }
                }

                if ($completa) {
                    $ahEst = 'gano';
                    $ahGan = $nombreJugador;
                    $ahPer = $ahAutor ?: 'IA';
                    $ahGanadas += 1;
                    $ptsX += PUNTOS_VICTORIA_AHORCADO;
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ahorcado', $ahGan);
                    sumarPuntosSemana($pdo, $ahGan, PUNTOS_VICTORIA_AHORCADO);
                    $hist = agregarHistorial($hist, "Ahorcado (R{$ahRonda}): {$ahGan} adivinó \"{$ahPal}\"");
                } elseif ($ahErr >= 6) {
                    $ahEst = 'perdio';
                    $ahGan = $ahAutor ?: 'IA';
                    $ahPer = $nombreJugador;
                    $ahPerdidas += 1;
                    $ptsO += PUNTOS_VICTORIA_AHORCADO;
                    [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ahorcado', $ahGan);
                    sumarPuntosSemana($pdo, $ahGan, PUNTOS_VICTORIA_AHORCADO);
                    $hist = agregarHistorial($hist, "Ahorcado (R{$ahRonda}): fallo en \"{$ahPal}\"");
                }
                break;

            case 'ahorcado_reiniciar':
                $ahPal = '';
                $ahPista = '';
                $ahPis = '';
                $ahAutor = '';
                $ahAut = '';
                $ahAutId = '';
                $ahGan = '';
                $ahPer = '';
                $ahLet = [];
                $ahErr = 0;
                $ahEst = 'esperando';
                $hist = agregarHistorial($hist, 'Ahorcado: tablero limpiado');
                break;

            case 'ppt_toggle_ia':
                $pptIa = ($pptIa === 1) ? 0 : 1;
                if ($pptIa === 1) {
                    $pptId2 = 'IA_BOT';
                    $pptAp2 = 'IA';
                    if ($pptJ1 === '' && $pptJ2 === '' && $pptRes === '' && ($pptRonda % 2 === 0)) {
                        $pptJ2 = elegirJugadaPptIA($dif);
                    }
                } else {
                    if ($pptId2 === 'IA_BOT') $pptId2 = '';
                    if ($pptAp2 === 'IA') $pptAp2 = '';
                }
                $hist = agregarHistorial($hist, 'PPT: Rival IA ' . ($pptIa === 1 ? 'activado' : 'desactivado'));
                break;

            case 'ppt_elegir':
                $jug = strtolower(trim((string) ($datos['jugada'] ?? '')));
                if (!in_array($jug, ['piedra', 'papel', 'tijera'], true)) {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'Jugada de PPT no válida.', 'status' => 400];
                }
                if ($pptRes !== '') {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'La ronda ya está resuelta. Pulsa "Siguiente ronda".', 'status' => 409];
                }

                $esIaAct = ($pptIa === 1 || $modo === 'ia');
                if ($esIaAct) {
                    if ($pptId1 === '') $pptId1 = $uid;
                    if ($apodoLimpio !== '') $pptAp1 = $apodoLimpio;
                    $pptAp2 = 'IA';
                    $pptJ1 = $jug;
                    if ($pptJ2 === '') {
                        $pptJ2 = elegirJugadaPptIA($dif);
                    }

                    $resGan = resolverReglaPpt($pptJ1, $pptJ2);
                    $n1 = $pptAp1 ?: 'Jugador 1';
                    if ($resGan === 'J1') {
                        $pptP1 += PUNTOS_VICTORIA_PPT;
                        $pptRes = "Ganó {$n1} ({$pptJ1}) sobre IA ({$pptJ2}) · +" . PUNTOS_VICTORIA_PPT . ' pts';
                        sumarPuntosSemana($pdo, $n1, PUNTOS_VICTORIA_PPT);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ppt', $n1);
                        $hist = agregarHistorial($hist, "PPT (R{$pptRonda}): {$n1} ({$pptJ1}) ganó a IA ({$pptJ2})");
                    } elseif ($resGan === 'J2') {
                        $pptP2 += PUNTOS_VICTORIA_PPT;
                        $pptRes = "Ganó IA ({$pptJ2}) sobre {$n1} ({$pptJ1}) · +" . PUNTOS_VICTORIA_PPT . ' pts';
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ppt', 'IA');
                        $hist = agregarHistorial($hist, "PPT (R{$pptRonda}): IA ({$pptJ2}) ganó a {$n1} ({$pptJ1})");
                    } else {
                        $pptEmp += 1;
                        $pptRes = "Empate en PPT ({$pptJ1} vs {$pptJ2})";
                        $hist = agregarHistorial($hist, "PPT (R{$pptRonda}): empate ({$pptJ1})");
                    }
                } else {
                    if ($pptId1 === '' && $uid !== $pptId2) {
                        $pptId1 = $uid;
                        if ($apodoLimpio !== '') $pptAp1 = $apodoLimpio;
                    } elseif ($pptId2 === '' && $uid !== $pptId1) {
                        $pptId2 = $uid;
                        if ($apodoLimpio !== '') $pptAp2 = $apodoLimpio;
                    }

                    if ($uid === $pptId1) {
                        if ($pptJ1 !== '') {
                            $pdo->commit();
                            return ['ok' => false, 'error' => 'Ya elegiste tu jugada en esta ronda.', 'status' => 409];
                        }
                        $pptJ1 = $jug;
                        if ($apodoLimpio !== '') $pptAp1 = $apodoLimpio;
                    } elseif ($uid === $pptId2) {
                        if ($pptJ2 !== '') {
                            $pdo->commit();
                            return ['ok' => false, 'error' => 'Ya elegiste tu jugada en esta ronda.', 'status' => 409];
                        }
                        $pptJ2 = $jug;
                        if ($apodoLimpio !== '') $pptAp2 = $apodoLimpio;
                    } else {
                        $pdo->commit();
                        return ['ok' => false, 'error' => 'Los dos puestos de PPT ya están ocupados.', 'status' => 409];
                    }

                    if ($pptJ1 !== '' && $pptJ2 !== '') {
                        $resGan = resolverReglaPpt($pptJ1, $pptJ2);
                        $n1 = $pptAp1 ?: 'Jugador 1';
                        $n2 = $pptAp2 ?: 'Jugador 2';
                        if ($resGan === 'J1') {
                            $pptP1 += PUNTOS_VICTORIA_PPT;
                            $pptRes = "Ganó {$n1} ({$pptJ1}) sobre {$n2} ({$pptJ2}) · +" . PUNTOS_VICTORIA_PPT . ' pts';
                            sumarPuntosSemana($pdo, $n1, PUNTOS_VICTORIA_PPT);
                            [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ppt', $n1);
                            $hist = agregarHistorial($hist, "PPT (R{$pptRonda}): ganó {$n1}");
                        } elseif ($resGan === 'J2') {
                            $pptP2 += PUNTOS_VICTORIA_PPT;
                            $pptRes = "Ganó {$n2} ({$pptJ2}) sobre {$n1} ({$pptJ1}) · +" . PUNTOS_VICTORIA_PPT . ' pts';
                            sumarPuntosSemana($pdo, $n2, PUNTOS_VICTORIA_PPT);
                            [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'ppt', $n2);
                            $hist = agregarHistorial($hist, "PPT (R{$pptRonda}): ganó {$n2}");
                        } else {
                            $pptEmp += 1;
                            $pptRes = "Empate en PPT ({$pptJ1} vs {$pptJ2})";
                            $hist = agregarHistorial($hist, "PPT (R{$pptRonda}): empate");
                        }
                    }
                }
                break;

            case 'ppt_siguiente_ronda':
                $pptRonda += 1;
                $pptJ1 = '';
                $pptJ2 = '';
                $pptRes = '';
                if (($pptIa === 1 || $modo === 'ia') && ($pptRonda % 2 === 0)) {
                    $pptJ2 = elegirJugadaPptIA($dif);
                }
                $hist = agregarHistorial($hist, "PPT: ronda {$pptRonda}");
                break;

            case 'ppt_limpiar':
                $pptJ1 = '';
                $pptJ2 = '';
                $pptId1 = '';
                $pptId2 = ($pptIa === 1 || $modo === 'ia') ? 'IA_BOT' : '';
                $pptAp1 = '';
                $pptAp2 = ($pptIa === 1 || $modo === 'ia') ? 'IA' : '';
                $pptRes = '';
                $pptRonda = 1;
                $hist = agregarHistorial($hist, 'PPT: puestos liberados');
                break;

            case 'dados_toggle_ia':
                $dIa = ($dIa === 1) ? 0 : 1;
                $dRes = '';
                $t1 = 0;
                $t2 = 0;
                if ($dIa === 1) {
                    $dId2 = 'IA_BOT';
                    $dAp2 = 'IA';
                    if ($dRonda % 2 === 0) {
                        $d1a = random_int(1, 6);
                        $d1b = random_int(1, 6);
                        $t1 = $d1a + $d1b;
                        $dTur = 'J2';
                    } else {
                        $dTur = 'J1';
                    }
                } else {
                    if ($dId2 === 'IA_BOT') $dId2 = '';
                    if ($dAp2 === 'IA') $dAp2 = '';
                    $dTur = 'J1';
                }
                $hist = agregarHistorial($hist, 'Dados: Rival IA ' . ($dIa === 1 ? 'activado' : 'desactivado'));
                break;

            case 'dados_tirar':
                if ($dRes !== '') {
                    $pdo->commit();
                    return ['ok' => false, 'error' => 'La ronda ya terminó. Pulsa "Siguiente ronda".', 'status' => 409];
                }

                $esIaAct = ($dIa === 1 || $modo === 'ia');
                if ($esIaAct) {
                    $nuevoAct = max($ahora, (int) ($sala['actualizado'] ?? 0) + 1);
                    $pdo->prepare('
                        UPDATE salas
                        SET juego = :j, modo = :m, dificultad = :d,
                            puntos_x = :px, puntos_o = :po, empates = :em,
                            racha_juego = :rj, racha_quien = :rq, racha_num = :rn,
                            apuesta = :ap, historial = :hist,
                            dados_d1_a = :d1a, dados_d1_b = :d1b, dados_d2_a = :d2a, dados_d2_b = :d2b,
                            dados_tirada1 = :t1, dados_tirada2 = :t2, dados_turno = :dtur,
                            dados_id1 = :did1, dados_id2 = :did2, dados_apodo1 = :dap1, dados_apodo2 = :dap2,
                            dados_p1 = :dp1, dados_p2 = :dp2, dados_empates = :demp, dados_resultado = :dres,
                            dados_ronda = :dron, dados_ia = :dia, actualizado = :act
                        WHERE codigo = :c
                    ')->execute([
                        'j' => $juego, 'm' => $modo, 'd' => $dif,
                        'px' => $ptsX, 'po' => $ptsO, 'em' => $empates,
                        'rj' => $rachaJ, 'rq' => $rachaQ, 'rn' => $rachaN,
                        'ap' => $apuesta, 'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE),
                        'd1a' => $d1a, 'd1b' => $d1b, 'd2a' => $d2a, 'd2b' => $d2b,
                        't1' => $t1, 't2' => $t2, 'dtur' => $dTur,
                        'did1' => $dId1, 'did2' => 'IA_BOT',
                        'dap1' => $dAp1 ?: ($apodoLimpio ?: 'Jugador 1'), 'dap2' => 'IA',
                        'dp1' => $dP1, 'dp2' => $dP2, 'demp' => $dEmp, 'dres' => $dRes,
                        'dron' => $dRonda, 'dia' => 1, 'act' => $nuevoAct, 'c' => $codigoSala,
                    ]);
                    $stmtAct = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
                    $stmtAct->execute(['c' => $codigoSala]);
                    $salaRef = $stmtAct->fetch() ?: $sala;
                    $salaFinal = resolverTiradaDadosConIa($pdo, $salaRef, $uid, $apodoLimpio, $ahora);
                    $pdo->commit();
                    return [
                        'ok' => true,
                        'estado' => construirEstadoSala($salaFinal, $ahora, $uid),
                        'ranking' => obtenerTop10Semana($pdo),
                    ];
                }

                if ($dId1 === '' && $uid !== $dId2) {
                    $dId1 = $uid;
                    if ($apodoLimpio !== '') $dAp1 = $apodoLimpio;
                } elseif ($dId2 === '' && $uid !== $dId1) {
                    $dId2 = $uid;
                    if ($apodoLimpio !== '') $dAp2 = $apodoLimpio;
                }

                if ($dTur === 'J1') {
                    if ($dId1 !== '' && $uid !== $dId1) {
                        $pdo->commit();
                        return ['ok' => false, 'error' => 'Es el turno de J1.', 'status' => 409];
                    }
                    if ($t1 > 0) {
                        $pdo->commit();
                        return ['ok' => false, 'error' => 'J1 ya tiró en esta ronda.', 'status' => 409];
                    }
                    $d1a = random_int(1, 6);
                    $d1b = random_int(1, 6);
                    $t1 = $d1a + $d1b;
                    $dTur = 'J2';
                } else {
                    if ($dId2 !== '' && $uid !== $dId2) {
                        $pdo->commit();
                        return ['ok' => false, 'error' => 'Es el turno de J2.', 'status' => 409];
                    }
                    if ($t2 > 0) {
                        $pdo->commit();
                        return ['ok' => false, 'error' => 'J2 ya tiró en esta ronda.', 'status' => 409];
                    }
                    $d2a = random_int(1, 6);
                    $d2b = random_int(1, 6);
                    $t2 = $d2a + $d2b;
                    $dTur = 'J1';
                }

                if ($t1 > 0 && $t2 > 0) {
                    $n1 = $dAp1 ?: 'Jugador 1';
                    $n2 = $dAp2 ?: 'Jugador 2';
                    if ($t1 > $t2) {
                        $dP1 += PUNTOS_VICTORIA_DADOS;
                        $dRes = "Ganó {$n1} ({$t1}) sobre {$n2} ({$t2}) · +" . PUNTOS_VICTORIA_DADOS . ' pts';
                        sumarPuntosSemana($pdo, $n1, PUNTOS_VICTORIA_DADOS);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'dados', $n1);
                        $hist = agregarHistorial($hist, "Dados (R{$dRonda}): ganó {$n1} ({$t1} vs {$t2})");
                    } elseif ($t2 > $t1) {
                        $dP2 += PUNTOS_VICTORIA_DADOS;
                        $dRes = "Ganó {$n2} ({$t2}) sobre {$n1} ({$t1}) · +" . PUNTOS_VICTORIA_DADOS . ' pts';
                        sumarPuntosSemana($pdo, $n2, PUNTOS_VICTORIA_DADOS);
                        [$rachaJ, $rachaQ, $rachaN] = actualizarRacha($rachaJ, $rachaQ, $rachaN, 'dados', $n2);
                        $hist = agregarHistorial($hist, "Dados (R{$dRonda}): ganó {$n2} ({$t2} vs {$t1})");
                    } else {
                        $dEmp += 1;
                        $dRes = "Empate en Dados ({$t1} vs {$t2})";
                        $hist = agregarHistorial($hist, "Dados (R{$dRonda}): empate ({$t1})");
                    }
                }
                break;

            case 'dados_siguiente_ronda':
                $dRonda += 1;
                $t1 = 0;
                $t2 = 0;
                $dRes = '';
                $esIaAct = ($dIa === 1 || $modo === 'ia');
                if ($esIaAct && ($dRonda % 2 === 0)) {
                    $d1a = random_int(1, 6);
                    $d1b = random_int(1, 6);
                    $t1 = $d1a + $d1b;
                    $dTur = 'J2';
                } else {
                    $dTur = 'J1';
                }
                $hist = agregarHistorial($hist, "Dados: ronda {$dRonda}");
                break;

            case 'dados_limpiar':
                $t1 = 0;
                $t2 = 0;
                $dRes = '';
                $dRonda = 1;
                $dTur = 'J1';
                $dId1 = '';
                $dId2 = ($dIa === 1 || $modo === 'ia') ? 'IA_BOT' : '';
                $dAp1 = '';
                $dAp2 = ($dIa === 1 || $modo === 'ia') ? 'IA' : '';
                $hist = agregarHistorial($hist, 'Dados: puestos liberados');
                break;

            default:
                $pdo->commit();
                return ['ok' => false, 'error' => 'Acción no reconocida.', 'status' => 400];
        }

        $nuevoAct = max($ahora, (int) ($sala['actualizado'] ?? 0) + 1);
        $pdo->prepare('
            UPDATE salas
            SET juego = :j, modo = :m, dificultad = :d,
                puntos_x = :px, puntos_o = :po, empates = :em,
                racha_juego = :rj, racha_quien = :rq, racha_num = :rn,
                apuesta = :ap, historial = :hist,
                casillas = :cas, marcas = :mar, cola_x = :cx, cola_o = :co,
                reloj_ultimo_tick = :ut,
                turno = :tur, ronda_triqui = :rt, triqui_inicia = :tini, triqui_ficha_j1 = :tf1,
                jugador_x_id = :jx, jugador_o_id = :jo, triqui_apodo1 = :ta1, triqui_apodo2 = :ta2,
                ganador = :gan, linea = :lin, empate = :emp, mensaje_final = :msg,
                ahorcado_palabra = :ahp, ahorcado_pista = :ahpis, ahorcado_autor = :aha, ahorcado_autor_id = :ahaid,
                ahorcado_ganador = :ahg, ahorcado_perdedor = :ahper, ahorcado_letras = :ahl, ahorcado_errores = :ahe,
                ahorcado_estado = :ahest, ahorcado_ganadas = :ahg2, ahorcado_perdidas = :ahp2, ahorcado_ronda = :ahr,
                ppt_j1 = :pj1, ppt_j2 = :pj2, ppt_id1 = :pid1, ppt_id2 = :pid2,
                ppt_apodo1 = :pap1, ppt_apodo2 = :pap2, ppt_p1 = :pp1, ppt_p2 = :pp2,
                ppt_empates = :pemp, ppt_resultado = :pres, ppt_ronda = :pron, ppt_ia = :pia,
                dados_d1_a = :d1a, dados_d1_b = :d1b, dados_d2_a = :d2a, dados_d2_b = :d2b,
                dados_tirada1 = :t1, dados_tirada2 = :t2, dados_turno = :dtur,
                dados_id1 = :did1, dados_id2 = :did2, dados_apodo1 = :dap1, dados_apodo2 = :dap2,
                dados_p1 = :dp1, dados_p2 = :dp2, dados_empates = :demp, dados_resultado = :dres,
                dados_ronda = :dron, dados_ia = :dia, actualizado = :act
            WHERE codigo = :c
        ')->execute([
            'j' => $juego, 'm' => $modo, 'd' => $dif,
            'px' => $ptsX, 'po' => $ptsO, 'em' => $empates,
            'rj' => $rachaJ, 'rq' => $rachaQ, 'rn' => $rachaN,
            'ap' => $apuesta, 'hist' => json_encode($hist, JSON_UNESCAPED_UNICODE),
            'cas' => json_encode($casillas, JSON_UNESCAPED_UNICODE),
            'mar' => json_encode($marcas),
            'cx' => json_encode(array_values($colaX)),
            'co' => json_encode(array_values($colaO)),
            'ut' => $ahora,
            'tur' => $turno, 'rt' => $rondaT,
            'tini' => quienAbreRondaTriqui($modo, $rondaT, $fichaJ1),
            'tf1' => $fichaJ1,
            'jx' => $jxId, 'jo' => $joId, 'ta1' => $apT1, 'ta2' => $apT2,
            'gan' => $ganador, 'lin' => json_encode($linea), 'emp' => $empate, 'msg' => $msgFinal,
            'ahp' => $ahPal, 'ahpis' => $ahPista, 'aha' => $ahAutor, 'ahaid' => $ahAutId,
            'ahg' => $ahGan, 'ahper' => $ahPer, 'ahl' => json_encode($ahLet, JSON_UNESCAPED_UNICODE),
            'ahe' => $ahErr, 'ahest' => $ahEst, 'ahg2' => $ahGanadas, 'ahp2' => $ahPerdidas, 'ahr' => $ahRonda,
            'pj1' => $pptJ1, 'pj2' => $pptJ2, 'pid1' => $pptId1, 'pid2' => $pptId2,
            'pap1' => $pptAp1, 'pap2' => $pptAp2, 'pp1' => $pptP1, 'pp2' => $pptP2,
            'pemp' => $pptEmp, 'pres' => $pptRes, 'pron' => $pptRonda, 'pia' => $pptIa,
            'd1a' => $d1a, 'd1b' => $d1b, 'd2a' => $d2a, 'd2b' => $d2b,
            't1' => $t1, 't2' => $t2, 'dtur' => $dTur,
            'did1' => $dId1, 'did2' => $dId2, 'dap1' => $dAp1, 'dap2' => $dAp2,
            'dp1' => $dP1, 'dp2' => $dP2, 'demp' => $dEmp, 'dres' => $dRes,
            'dron' => $dRonda, 'dia' => $dIa, 'act' => $nuevoAct,
            'c' => $codigoSala,
        ]);

        $stmtFin = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
        $stmtFin->execute(['c' => $codigoSala]);
        $salaFinal = $stmtFin->fetch() ?: $sala;

        $pdo->commit();
        return [
            'ok' => true,
            'estado' => construirEstadoSala($salaFinal, $ahora, $uid),
            'ranking' => obtenerTop10Semana($pdo),
        ];
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return ['ok' => false, 'error' => 'Error interno en la sala.', 'status' => 500];
    }
}

$pdo = abrirBaseDatos();
$ahora = time();
$serverUid = obtenerJugadorId();
$uidRequest = limpiarJugadorId((string) ($_POST['uid'] ?? $_GET['uid'] ?? ''));
$uidEfectivo = $uidRequest !== '' ? $uidRequest : $serverUid;
$apodoRequest = limpiarApodo((string) ($_POST['apodo'] ?? ''));
$promoExterna = cargarPromoExterna();
$temaDiario = obtenerTemaDiarioInicio($ahora);
$climaInfo = obtenerClima12Horas($ahora, __DIR__);
$climaClase = $climaInfo['clase'];
$esPeticionJson = isset($_GET['ajax']) || isset($_GET['json']);
$vistasMensuales = registrarYConsultarVistasMensuales($pdo, $uidEfectivo, $ahora, !$esPeticionJson);

if ($esPeticionJson) {
    header('Content-Type: application/json; charset=utf-8');
    $codigoAjax = strtoupper(trim((string) ($_POST['sala'] ?? $_GET['sala'] ?? '')));

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $accion = trim((string) ($_POST['accion'] ?? ''));
        $res = procesarAccionSala($pdo, $codigoAjax, $accion, $_POST, $uidEfectivo, $apodoRequest, $ahora);
        http_response_code((int) ($res['status'] ?? ($res['ok'] ? 200 : 400)));
        echo json_encode($res, JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($codigoAjax !== '') {
        iniciarTransaccionSegura($pdo);
        $stmt = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
        $stmt->execute(['c' => $codigoAjax]);
        $salaRow = $stmt->fetch();
        if ($salaRow) {
            $salaRow = sincronizarRelojesInfinito($pdo, $salaRow, $ahora);
            $pdo->commit();
            echo json_encode([
                'ok' => true,
                'estado' => construirEstadoSala($salaRow, $ahora, $uidEfectivo),
                'ranking' => obtenerTop10Semana($pdo),
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $pdo->commit();
    }
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Sala no encontrada.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$errorMsg = '';
$codigoSala = strtoupper(trim((string) ($_GET['sala'] ?? '')));
$mostrarInicio = !isset($_GET['sala']) || $codigoSala === '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accionPost = trim((string) ($_POST['accion'] ?? ''));

    if ($accionPost === 'crear_sala') {
        $juegoCrear = in_array((string) ($_POST['juego_inicial'] ?? $_POST['juego'] ?? 'triqui'), JUEGOS_VALIDOS, true)
            ? (string) ($_POST['juego_inicial'] ?? $_POST['juego'] ?? 'triqui') : 'triqui';
        $modoCrear = in_array((string) ($_POST['modo_inicial'] ?? $_POST['modo'] ?? 'decision'), MODOS_VALIDOS, true)
            ? (string) ($_POST['modo_inicial'] ?? $_POST['modo'] ?? 'decision') : 'decision';
        $privadaCrear = (int) ($_POST['privada'] ?? 1) === 1 ? 1 : 0;
        $nuevoCod = crearSala($pdo, $juegoCrear, $modoCrear, $privadaCrear);
        header('Location: ?sala=' . urlencode($nuevoCod));
        exit;
    }

    if ($accionPost === 'entrar_codigo' || $accionPost === 'unirse_sala') {
        $codUnir = strtoupper(trim((string) ($_POST['codigo_ingreso'] ?? $_POST['codigo_unir'] ?? '')));
        $stmtU = $pdo->prepare('SELECT codigo FROM salas WHERE codigo = :c');
        $stmtU->execute(['c' => $codUnir]);
        if ($stmtU->fetchColumn()) {
            header('Location: ?sala=' . urlencode($codUnir));
            exit;
        }
        $errorMsg = 'No existe ninguna sala con el código ' . $codUnir . '.';
        $mostrarInicio = true;
    } elseif ($codigoSala !== '') {
        $resPost = procesarAccionSala($pdo, $codigoSala, $accionPost, $_POST, $uidEfectivo, $apodoRequest, $ahora);
        if (!$resPost['ok']) {
            $errorMsg = (string) ($resPost['error'] ?? 'No se pudo completar la acción.');
        }
        header('Location: ?sala=' . urlencode($codigoSala) . ($errorMsg !== '' ? '&msg=' . urlencode($errorMsg) : ''));
        exit;
    }
}

if ($errorMsg === '' && isset($_GET['msg'])) {
    $errorMsg = trim((string) $_GET['msg']);
}

$salaActual = null;
$estadoInicial = null;
$juegoActivo = 'triqui';

if (!$mostrarInicio && $codigoSala !== '') {
    iniciarTransaccionSegura($pdo);
    $stmtS = $pdo->prepare('SELECT * FROM salas WHERE codigo = :c');
    $stmtS->execute(['c' => $codigoSala]);
    $rowS = $stmtS->fetch();
    if ($rowS) {
        $rowS = sincronizarRelojesInfinito($pdo, $rowS, $ahora);
        $pdo->commit();
        $salaActual = $rowS;
        $estadoInicial = construirEstadoSala($rowS, $ahora, $uidEfectivo);
        $juegoActivo = (string) $estadoInicial['juego'];
    } else {
        $pdo->commit();
        $errorMsg = 'La sala ' . $codigoSala . ' no existe.';
        $codigoSala = '';
        $mostrarInicio = true;
    }
}

$top10Semanal = obtenerTop10Semana($pdo);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?= $salaActual ? ('Sala ' . htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') . ' · Arena Multijugador') : 'Arena Multijugador · Creador: Stiven Cano' ?></title>
  <style>
    :root {
      --bg-0: #060b16;
      --bg-1: #0c1529;
      --surface-card: rgba(15, 25, 48, 0.88);
      --surface-sub: rgba(21, 35, 66, 0.86);
      --surface-tile: rgba(16, 28, 52, 0.96);
      --txt: #f8fafc;
      --muted: #a5b7d4;
      --line: <?= htmlspecialchars($temaDiario['borde'], ENT_QUOTES, 'UTF-8') ?>;
      --cyan: #38bdf8;
      --emerald: #22c55e;
      --amber: #f59e0b;
      --violet: #a855f7;
      --rose: #fb7185;
      --danger: #ef4444;
      --acento-tema: <?= htmlspecialchars($temaDiario['acento'], ENT_QUOTES, 'UTF-8') ?>;
      --glow-a: <?= htmlspecialchars($temaDiario['a'], ENT_QUOTES, 'UTF-8') ?>;
      --glow-b: <?= htmlspecialchars($temaDiario['b'], ENT_QUOTES, 'UTF-8') ?>;
      --glow-c: <?= htmlspecialchars($temaDiario['c'], ENT_QUOTES, 'UTF-8') ?>;
    }

    * { box-sizing: border-box; }

    body {
      margin: 0;
      min-height: 100vh;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      color: var(--txt);
      background:
        radial-gradient(circle at 12% 10%, var(--glow-a), transparent 46%),
        radial-gradient(circle at 88% 14%, var(--glow-b), transparent 48%),
        radial-gradient(circle at 50% 96%, var(--glow-c), transparent 54%),
        linear-gradient(180deg, var(--bg-0) 0%, var(--bg-1) 100%);
      overflow-x: hidden;
      position: relative;
    }

    body.alto-contraste {
      --surface-card: #090f1d;
      --surface-sub: #0f192e;
      --surface-tile: #0b1324;
      --muted: #e2e8f0;
      --line: rgba(248, 250, 252, 0.42);
    }

    .clima-capa, .bichos-capa {
      position: fixed;
      inset: 0;
      pointer-events: none;
      z-index: 0;
      overflow: hidden;
    }

    .gota {
      position: absolute;
      top: -24px;
      width: 2px;
      height: 18px;
      border-radius: 999px;
      background: linear-gradient(180deg, rgba(125, 211, 252, 0), rgba(125, 211, 252, 0.72));
      opacity: 0;
      animation: caerGota var(--dur, 1.1s) linear var(--delay, 0s) infinite;
    }
    body:not(.clima-lluvia):not(.clima-tormenta) .gota { display: none; }
    body.clima-tormenta .gota {
      width: 2.5px;
      height: 24px;
      background: linear-gradient(180deg, rgba(186, 230, 253, 0), rgba(186, 230, 253, 0.85));
      animation-duration: calc(var(--dur, 1.1s) * 0.72);
    }

    .destello-tormenta {
      display: none;
      position: fixed;
      inset: 0;
      background: radial-gradient(circle at 50% 15%, rgba(224, 242, 254, 0.14), transparent 62%);
      opacity: 0;
      animation: relampagoSuave 9s infinite;
    }
    body.clima-tormenta .destello-tormenta { display: block; }

    @keyframes relampagoSuave {
      0%, 91%, 94%, 97%, 100% { opacity: 0; }
      92%, 95% { opacity: 0.75; }
    }

    @keyframes caerGota {
      0% { transform: translate3d(0, -20px, 0); opacity: 0; }
      15% { opacity: 0.75; }
      85% { opacity: 0.65; }
      100% { transform: translate3d(-12px, 104vh, 0); opacity: 0; }
    }

    .copo-nieve {
      display: none;
      position: absolute;
      top: -24px;
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: radial-gradient(circle, #ffffff 35%, rgba(224, 242, 254, 0.35) 100%);
      box-shadow: 0 0 8px rgba(255, 255, 255, 0.65);
      opacity: 0;
      animation: caerNieve var(--dur, 7s) ease-in-out var(--delay, 0s) infinite;
    }
    body.clima-nieve .copo-nieve { display: block; }

    @keyframes caerNieve {
      0% { transform: translate3d(0, -24px, 0); opacity: 0; }
      15% { opacity: 0.88; }
      50% { transform: translate3d(18px, 50vh, 0); opacity: 0.8; }
      85% { opacity: 0.65; }
      100% { transform: translate3d(-14px, 104vh, 0); opacity: 0; }
    }

    .flor-petalo {
      position: absolute;
      top: -36px;
      width: 24px;
      height: 24px;
      opacity: 0;
      animation: flotarFlor var(--dur, 9s) ease-in-out var(--delay, 0s) infinite;
    }
    body:not(.clima-flores) .flor-petalo { display: none; }

    @keyframes flotarFlor {
      0% { transform: translate3d(0, -30px, 0) rotate(0deg); opacity: 0; }
      12% { opacity: 0.88; }
      50% { transform: translate3d(26px, 50vh, 0) rotate(170deg); opacity: 0.8; }
      88% { opacity: 0.65; }
      100% { transform: translate3d(-18px, 105vh, 0) rotate(340deg); opacity: 0; }
    }

    .bicho-item {
      position: absolute;
      opacity: 0.74;
      will-change: transform;
    }
    .bicho-capa-cerca { width: 32px; height: 26px; z-index: 2; }
    .bicho-capa-media { width: 28px; height: 22px; z-index: 1; }
    .bicho-capa-fondo { width: 22px; height: 18px; z-index: 0; opacity: 0.5; }

    .bicho-mosquita-1 { left: 9%; top: 20%; animation: volarSuaveA 11s ease-in-out infinite; }
    .bicho-mosquita-2 { left: 68%; top: 17%; animation: volarSuaveB 13s ease-in-out -3s infinite; }
    .bicho-mosquita-3 { left: 82%; top: 64%; animation: volarSuaveA 15s ease-in-out -6s infinite; }
    .bicho-mosquita-4 { left: 24%; top: 38%; animation: volarSuaveB 12s ease-in-out -4s infinite; }
    .bicho-luciernaga-1 { left: 20%; top: 72%; animation: volarSuaveB 12s ease-in-out -2s infinite; }
    .bicho-luciernaga-2 { left: 54%; top: 78%; animation: volarSuaveA 14s ease-in-out -5s infinite; }
    .bicho-luciernaga-3 { left: 91%; top: 26%; animation: volarSuaveB 13s ease-in-out -7s infinite; }
    .bicho-mariposa-1 { left: 36%; top: 28%; animation: volarSuaveA 16s ease-in-out -4s infinite; }
    .bicho-mariposa-2 { left: 76%; top: 36%; animation: volarSuaveB 18s ease-in-out -7s infinite; }
    .bicho-mariposa-3 { left: 14%; top: 52%; animation: volarSuaveA 17s ease-in-out -9s infinite; }
    .bicho-mariposa-4 { left: 58%; top: 14%; animation: volarSuaveB 16s ease-in-out -2s infinite; }
    .bicho-libelula-1 { left: 48%; top: 15%; animation: volarSuaveB 13s ease-in-out -1s infinite; }
    .bicho-libelula-2 { left: 88%; top: 48%; animation: volarSuaveA 15s ease-in-out -8s infinite; }
    .bicho-libelula-3 { left: 7%; top: 82%; animation: volarSuaveB 14s ease-in-out -5s infinite; }
    .bicho-escarabajo-1 { left: 28%; top: 85%; animation: volarSuaveA 19s ease-in-out -3s infinite; }
    .bicho-escarabajo-2 { left: 62%; top: 44%; animation: volarSuaveB 16s ease-in-out -5s infinite; }
    .bicho-escarabajo-3 { left: 42%; top: 62%; animation: volarSuaveA 20s ease-in-out -10s infinite; }
    .bicho-escarabajo-4 { left: 74%; top: 86%; animation: volarSuaveB 18s ease-in-out -6s infinite; }

    .animal-ave-1 { left: 16%; top: 13%; animation: volarSuaveA 15s ease-in-out -2s infinite; }
    .animal-ave-2 { left: 79%; top: 21%; animation: volarSuaveB 17s ease-in-out -6s infinite; }
    .animal-pez-1 { left: 32%; top: 76%; animation: volarSuaveB 14s ease-in-out -4s infinite; }
    .animal-pez-2 { left: 66%; top: 84%; animation: volarSuaveA 16s ease-in-out -8s infinite; }
    .animal-rana-1 { left: 12%; top: 66%; animation: volarSuaveA 18s ease-in-out -3s infinite; }
    .animal-conejo-1 { left: 86%; top: 75%; animation: volarSuaveB 19s ease-in-out -5s infinite; }

    @keyframes volarSuaveA {
      0%, 100% { transform: translate3d(0, 0, 0) rotate(-4deg); }
      25% { transform: translate3d(24px, -16px, 0) rotate(5deg); }
      50% { transform: translate3d(8px, 14px, 0) rotate(-3deg); }
      75% { transform: translate3d(-20px, -8px, 0) rotate(4deg); }
    }
    @keyframes volarSuaveB {
      0%, 100% { transform: translate3d(0, 0, 0) rotate(4deg); }
      33% { transform: translate3d(-22px, -14px, 0) rotate(-5deg); }
      66% { transform: translate3d(18px, 12px, 0) rotate(3deg); }
    }

    body.ambiente-suave .bicho-item { animation-duration: 28s !important; opacity: 0.45; }
    body.ambiente-suave .gota, body.ambiente-suave .flor-petalo, body.ambiente-suave .copo-nieve { opacity: 0.35; }
    body.ambiente-off .bichos-capa, body.ambiente-off .clima-capa { display: none !important; }

    .wrap {
      position: relative;
      z-index: 1;
      max-width: 1180px;
      margin: 0 auto;
      padding: 18px 16px 48px;
    }

    .topbar {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      background: linear-gradient(155deg, var(--surface-card), rgba(10, 18, 36, 0.94));
      border: 1px solid var(--line);
      border-radius: 20px;
      padding: 13px 16px;
      margin-bottom: 16px;
      backdrop-filter: blur(12px);
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.28);
    }

    .brand-group {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      gap: 10px;
    }

    .brand-emblem {
      width: 36px;
      height: 36px;
      border-radius: 12px;
      background: rgba(15, 23, 42, 0.92);
      border: 1px solid var(--acento-tema);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      box-shadow: 0 0 14px var(--glow-a);
    }

    .brand-title { font-size: 1.14rem; font-weight: 900; letter-spacing: 0.01em; }

    .pill-creator, .pill-tema-dia, .pill-vistas, .sync-dot {
      font-size: 0.76rem;
      font-weight: 700;
      padding: 4px 10px;
      border-radius: 999px;
      border: 1px solid rgba(148, 163, 184, 0.28);
      background: rgba(30, 41, 59, 0.76);
      color: #f1f5f9;
    }
    .pill-tema-dia { border-color: var(--acento-tema); background: rgba(15, 23, 42, 0.85); color: #ffffff; }
    .pill-vistas { border-color: rgba(56, 189, 248, 0.35); color: #bae6fd; }
    .sync-dot { border-color: rgba(34, 197, 94, 0.45); color: #86efac; }
    .sync-dot.reconectando { border-color: rgba(245, 158, 11, 0.55); color: #fde68a; }

    .row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .grid-main { display: grid; grid-template-columns: 1.62fr 1fr; gap: 16px; align-items: start; }
    @media (max-width: 900px) { .grid-main { grid-template-columns: 1fr; } }

    .card {
      background: linear-gradient(160deg, var(--surface-card), rgba(9, 16, 32, 0.94));
      border: 1px solid var(--line);
      border-radius: 22px;
      padding: 18px;
      margin-bottom: 14px;
      backdrop-filter: blur(12px);
      box-shadow: 0 14px 30px rgba(0, 0, 0, 0.26);
      transition: border-color 0.2s ease, box-shadow 0.2s ease;
    }

    .card.tema-triqui { border-color: rgba(56, 189, 248, 0.42); }
    .card.tema-ahorcado { border-color: rgba(245, 158, 11, 0.42); }
    .card.tema-ppt { border-color: rgba(168, 85, 247, 0.42); }
    .card.tema-dados { border-color: rgba(34, 197, 94, 0.42); }

    .card-header {
      display: flex;
      flex-wrap: wrap;
      justify-content: space-between;
      align-items: center;
      gap: 10px;
      margin-bottom: 14px;
    }

    h1, h2 { margin: 0 0 6px; font-weight: 850; }
    h1 { font-size: 1.36rem; }
    h2 { font-size: 1.08rem; }
    .muted { color: var(--muted); font-size: 0.88rem; }

    .subpanel {
      background: linear-gradient(155deg, var(--surface-sub), rgba(13, 22, 42, 0.92));
      border: 1px solid rgba(148, 163, 184, 0.22);
      border-radius: 16px;
      padding: 14px;
      margin-bottom: 12px;
    }

    .input, select.input {
      background: rgba(8, 15, 30, 0.94);
      color: var(--txt);
      border: 1px solid rgba(148, 163, 184, 0.34);
      border-radius: 12px;
      padding: 10px 12px;
      font-size: 0.92rem;
      outline: none;
    }
    .input:focus { border-color: var(--acento-tema); }

    .btn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 6px;
      padding: 10px 14px;
      border-radius: 12px;
      border: 1px solid transparent;
      font-size: 0.88rem;
      font-weight: 800;
      text-decoration: none;
      cursor: pointer;
      color: #ffffff;
      transition: transform 0.12s ease, filter 0.15s ease, border-color 0.15s ease;
    }
    .btn:hover:not(:disabled) { transform: translateY(-1px); filter: brightness(1.07); }
    .btn:disabled { opacity: 0.45; cursor: not-allowed; }
    .btn-primary { background: linear-gradient(135deg, #0284c7, #2563eb); }
    .btn-ok { background: linear-gradient(135deg, #16a34a, #059669); }
    .btn-amber { background: linear-gradient(135deg, #d97706, #ea580c); }
    .btn-violet { background: linear-gradient(135deg, #9333ea, #6d28d9); }
    .btn-danger { background: linear-gradient(135deg, #dc2626, #be123c); }
    .btn-sec { background: rgba(30, 41, 59, 0.9); border-color: rgba(148, 163, 184, 0.34); }

    .alert-err {
      background: rgba(239, 68, 68, 0.16);
      border: 1px solid rgba(248, 113, 113, 0.55);
      color: #fecaca;
      padding: 11px 14px;
      border-radius: 14px;
      margin-bottom: 12px;
      font-weight: 700;
    }

    .directorio-box {
      background: linear-gradient(155deg, rgba(16, 185, 129, 0.11), rgba(15, 23, 42, 0.92));
      border: 1px solid rgba(16, 185, 129, 0.36);
      border-radius: 18px;
      padding: 15px;
      margin-top: 12px;
    }
    .dir-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 10px;
      margin-top: 10px;
    }
    .dir-card {
      background: rgba(10, 18, 34, 0.88);
      border: 1px solid rgba(148, 163, 184, 0.24);
      border-radius: 14px;
      padding: 11px 13px;
      display: flex;
      flex-direction: column;
      gap: 4px;
    }
    .dir-nombre { font-weight: 850; font-size: 0.98rem; color: #f8fafc; }
    .dir-cat {
      display: inline-block;
      align-self: flex-start;
      font-size: 0.72rem;
      font-weight: 800;
      padding: 2px 8px;
      border-radius: 999px;
      background: rgba(16, 185, 129, 0.18);
      color: #6ee7b7;
      border: 1px solid rgba(16, 185, 129, 0.35);
    }
    .dir-dato { font-size: 0.82rem; color: var(--muted); }

    .promo-box {
      background: linear-gradient(145deg, rgba(245, 158, 11, 0.13), rgba(168, 85, 247, 0.08), rgba(15, 23, 42, 0.94));
      border: 1px solid rgba(245, 158, 11, 0.42);
      border-radius: 18px;
      padding: 15px;
      margin-top: 12px;
      display: flex;
      flex-direction: column;
      gap: 12px;
    }
    .promo-item {
      background: rgba(9, 16, 32, 0.82);
      border: 1px solid rgba(245, 158, 11, 0.26);
      border-radius: 15px;
      padding: 13px;
    }
    .ad-tag {
      display: inline-block;
      font-size: 0.72rem;
      font-weight: 800;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #fde68a;
      background: rgba(245, 158, 11, 0.2);
      border: 1px solid rgba(245, 158, 11, 0.45);
      padding: 2px 9px;
      border-radius: 999px;
      margin-bottom: 8px;
    }
    .promo-fila {
      display: flex;
      flex-wrap: wrap;
      align-items: center;
      justify-content: space-between;
      gap: 14px;
    }
    .promo-media-grupo {
      display: flex;
      flex-wrap: wrap;
      gap: 10px;
      align-items: center;
    }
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
    .promo-img:hover {
      transform: scale(1.02);
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.45);
    }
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
      background: linear-gradient(155deg, rgba(24, 38, 70, 0.92), rgba(12, 20, 38, 0.96));
      border: 1px solid rgba(148, 163, 184, 0.24);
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
    .sello-ritmo { font-size: 0.72rem; color: #bae6fd; font-weight: 700; }

    .scoreboard {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 10px;
      margin-bottom: 12px;
    }
    .score-box {
      background: var(--surface-sub);
      border: 1px solid var(--line);
      border-radius: 15px;
      padding: 11px 12px;
      text-align: center;
    }
    .score-box.j1 { border-color: rgba(56, 189, 248, 0.45); }
    .score-box.j2 { border-color: rgba(251, 113, 133, 0.45); }
    .score-box.emp { border-color: rgba(168, 85, 247, 0.36); }
    .score-box .lbl { font-size: 0.78rem; color: var(--muted); font-weight: 700; }
    .score-box .val { font-size: 1.45rem; font-weight: 900; margin-top: 2px; }

    .aviso-turno {
      background: rgba(56, 189, 248, 0.13);
      border: 1px solid rgba(56, 189, 248, 0.38);
      color: #e0f2fe;
      padding: 10px 14px;
      border-radius: 14px;
      font-weight: 700;
      margin-bottom: 10px;
    }
    .banner-estado {
      background: rgba(34, 197, 94, 0.17);
      border: 1px solid rgba(34, 197, 94, 0.52);
      color: #dcfce7;
      padding: 11px 14px;
      border-radius: 14px;
      font-weight: 800;
      margin-bottom: 12px;
    }

    .roles-bar {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-bottom: 12px;
    }
    @media (max-width: 560px) { .roles-bar { grid-template-columns: 1fr; } }
    .rol-card {
      background: var(--surface-sub);
      border: 1px solid var(--line);
      border-radius: 14px;
      padding: 10px 13px;
    }
    .rol-card.activo {
      border-color: var(--emerald);
      box-shadow: 0 0 0 1px rgba(34, 197, 94, 0.35);
    }

    .relojes-infinito {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin-bottom: 12px;
    }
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
    .reloj-tiempo { font-family: ui-monospace, SFMono-Regular, Menlo, monospace; font-size: 1.15rem; font-weight: 900; }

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
      font-weight: 900;
      line-height: 1;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      user-select: none;
      transition: transform 0.12s ease, border-color 0.15s ease, background 0.15s ease;
    }
    .celda-t:hover:not(:disabled) {
      transform: translateY(-2px);
      border-color: var(--cyan);
    }
    .celda-t:disabled {
      opacity: 1;
      cursor: default;
    }
    .celda-t.ficha-x {
      color: #38bdf8;
      border-color: rgba(56, 189, 248, 0.75);
      text-shadow: 0 0 18px rgba(56, 189, 248, 0.45);
    }
    .celda-t.ficha-o {
      color: #fb7185;
      border-color: rgba(251, 113, 133, 0.75);
      text-shadow: 0 0 18px rgba(251, 113, 133, 0.45);
    }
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
    .ahorcado-body-part {
      stroke: #fbbf24;
      stroke-width: 3.5;
      stroke-linecap: round;
      fill: none;
      opacity: 0;
      transition: opacity 0.2s ease;
    }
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
      font-size: 1rem;
      font-weight: 800;
      cursor: pointer;
      transition: border-color 0.15s ease, transform 0.12s ease;
    }
    .btn-ppt:hover:not(:disabled) { border-color: var(--violet); transform: translateY(-2px); }
    .btn-ppt:disabled { opacity: 0.42; cursor: not-allowed; }

    .dados-arena { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin: 14px 0; }
    @media (max-width: 600px) { .dados-arena { grid-template-columns: 1fr; } }
    .dado-panel {
      background: linear-gradient(160deg, rgba(12, 44, 38, 0.76), rgba(22, 36, 66, 0.96));
      border: 1px solid rgba(34, 197, 94, 0.34);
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
      background: linear-gradient(145deg, #0c1d26, #071016);
      border: 1px solid rgba(34, 197, 94, 0.56);
      box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.14), 0 8px 16px rgba(0, 0, 0, 0.35);
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      grid-template-rows: repeat(3, 1fr);
      padding: 8px;
      place-items: center;
      animation: popIn 0.22s ease;
    }
    .pip { width: 8px; height: 8px; border-radius: 50%; background: var(--emerald); box-shadow: 0 0 6px rgba(34, 197, 94, 0.5); }
    .pip.off { opacity: 0; }

    .apuesta-placa {
      background: rgba(245, 158, 11, 0.12);
      border: 1px dashed rgba(245, 158, 11, 0.6);
      border-radius: 14px;
      padding: 10px 13px;
      color: #fde68a;
      font-weight: 700;
    }

    /* Ranking Semanal e Historial estilizados */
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
      transition: transform 0.14s ease, border-color 0.14s ease;
    }
    .rank-item:hover { transform: translateX(2px); border-color: rgba(125, 211, 252, 0.5); }
    .rank-item.top-1 {
      border-color: rgba(250, 204, 21, 0.78);
      border-left-color: #facc15;
      background: linear-gradient(135deg, rgba(120, 88, 16, 0.52), rgba(20, 30, 52, 0.96));
      box-shadow: 0 0 18px rgba(250, 204, 21, 0.18);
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
    .rank-jugador { display: inline-flex; align-items: center; gap: 8px; font-weight: 800; color: #f8fafc; }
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
    .rank-metrica { display: inline-flex; align-items: center; gap: 6px; text-align: right; }
    .rank-pts {
      background: rgba(34, 197, 94, 0.16);
      border: 1px solid rgba(34, 197, 94, 0.42);
      color: #86efac;
      padding: 3px 9px;
      border-radius: 999px;
      font-size: 0.8rem;
      font-weight: 900;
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
      box-shadow: 0 5px 14px rgba(0, 0, 0, 0.2);
    }
    .hist-texto { display: inline-flex; align-items: center; gap: 8px; color: #f1f5f9; }
    .hist-viñeta { color: #38bdf8; font-weight: 900; font-size: 0.9rem; }
    .badge-juego {
      font-size: 0.7rem;
      font-weight: 800;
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
  <?php for ($g = 0; $g < 24; $g++): ?>
    <?php
    $leftG = ($g * 4 + 1) % 98;
    $durG = number_format(0.85 + (($g * 17) % 65) / 100, 2, '.', '');
    $delayG = number_format((($g * 29) % 120) / 100, 2, '.', '');
    ?>
    <span class="gota" style="left:<?= $leftG ?>%;--dur:<?= $durG ?>s;--delay:-<?= $delayG ?>s;"></span>
  <?php endfor; ?>

  <?php for ($n = 0; $n < 18; $n++): ?>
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
  for ($f = 0; $f < 14; $f++):
      $leftF = ($f * 7 + 3) % 95;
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
  <svg class="bicho-item bicho-capa-media bicho-mosquita-4" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5.5" ry="3" transform="rotate(-22 10 7)" fill="rgba(254,240,138,0.42)" />
    <ellipse cx="16" cy="7" rx="5.5" ry="3" transform="rotate(22 16 7)" fill="rgba(254,240,138,0.42)" />
    <ellipse cx="14" cy="14" rx="6.5" ry="4.2" fill="#fb923c" />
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
  <svg class="bicho-item bicho-capa-cerca bicho-luciernaga-3" viewBox="0 0 28 24" fill="none">
    <ellipse cx="10" cy="7" rx="5" ry="2.8" transform="rotate(-18 10 7)" fill="rgba(167,243,208,0.42)" />
    <ellipse cx="16" cy="7" rx="5" ry="2.8" transform="rotate(18 16 7)" fill="rgba(167,243,208,0.42)" />
    <ellipse cx="13" cy="14" rx="6" ry="4" fill="#1e293b" />
    <ellipse cx="17.5" cy="14" rx="3.4" ry="3" fill="#34d399" />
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

  <!-- Animalitos adicionales -->
  <svg class="bicho-item bicho-capa-media animal-ave-1" viewBox="0 0 32 24" fill="none">
    <path d="M5 13C10 7 15 7 18 12C21 7 26 7 29 12" stroke="#7dd3fc" stroke-width="2.4" stroke-linecap="round" />
    <circle cx="18" cy="13" r="2.2" fill="#f8fafc" />
  </svg>
  <svg class="bicho-item bicho-capa-fondo animal-ave-2" viewBox="0 0 32 24" fill="none">
    <path d="M5 13C10 7 15 7 18 12C21 7 26 7 29 12" stroke="#fde68a" stroke-width="2.2" stroke-linecap="round" />
  </svg>
  <svg class="bicho-item bicho-capa-media animal-pez-1" viewBox="0 0 32 22" fill="none">
    <ellipse cx="14" cy="11" rx="8" ry="4.5" fill="#38bdf8" />
    <polygon points="22,11 29,6 29,16" fill="#0284c7" />
    <circle cx="10" cy="10" r="1.2" fill="#0f172a" />
  </svg>
  <svg class="bicho-item bicho-capa-cerca animal-pez-2" viewBox="0 0 32 22" fill="none">
    <ellipse cx="14" cy="11" rx="8" ry="4.5" fill="#fb923c" />
    <polygon points="22,11 29,6 29,16" fill="#ea580c" />
    <circle cx="10" cy="10" r="1.2" fill="#0f172a" />
  </svg>
  <svg class="bicho-item bicho-capa-cerca animal-rana-1" viewBox="0 0 32 22" fill="none">
    <ellipse cx="16" cy="14" rx="8" ry="4.5" fill="#4ade80" />
    <circle cx="12" cy="9.5" r="2.3" fill="#86efac" />
    <circle cx="20" cy="9.5" r="2.3" fill="#86efac" />
    <circle cx="12" cy="9.5" r="1" fill="#052e16" />
    <circle cx="20" cy="9.5" r="1" fill="#052e16" />
  </svg>
  <svg class="bicho-item bicho-capa-media animal-conejo-1" viewBox="0 0 30 24" fill="none">
    <ellipse cx="16" cy="15" rx="7" ry="4.5" fill="#e2e8f0" />
    <ellipse cx="12.5" cy="7.5" rx="1.8" ry="5" fill="#f8fafc" />
    <ellipse cx="16.5" cy="7.5" rx="1.8" ry="5" fill="#f8fafc" />
    <circle cx="10.5" cy="14" r="1.1" fill="#0f172a" />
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

        <?php if (!empty($promoExterna['directorio'])): ?>
          <div class="directorio-box">
            <h2 style="margin:0;font-size:1.05rem;">Marcas, restaurantes y locales</h2>
            <div class="dir-grid">
              <?php foreach ($promoExterna['directorio'] as $local): ?>
                <div class="dir-card">
                  <div style="display:flex;justify-content:space-between;align-items:center;gap:6px;">
                    <span class="dir-nombre"><?= htmlspecialchars((string) $local['nombre'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if (($local['categoria'] ?? '') !== ''): ?>
                      <span class="dir-cat"><?= htmlspecialchars((string) $local['categoria'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                  </div>
                  <?php if (($local['direccion'] ?? '') !== ''): ?>
                    <div class="dir-dato">◈ <?= htmlspecialchars((string) $local['direccion'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                  <?php if (($local['telefono'] ?? '') !== ''): ?>
                    <div class="dir-dato">❖ <?= htmlspecialchars((string) $local['telefono'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                  <?php if (($local['enlace'] ?? '') !== ''): ?>
                    <div style="margin-top:4px;">
                      <a class="btn btn-sec" style="padding:5px 10px;font-size:0.78rem;" href="<?= htmlspecialchars((string) $local['enlace'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Visitar</a>
                    </div>
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <?php if (!empty($promoExterna['promociones'])): ?>
          <div class="promo-box">
            <h2 style="margin:0;font-size:1.05rem;">Promociones</h2>
            <?php foreach ($promoExterna['promociones'] as $promo): ?>
              <?php
              $tieneImg = (($promo['imagen'] ?? '') !== '');
              $tieneVid = (($promo['video'] ?? '') !== '');
              $tieneMedia = $tieneImg || $tieneVid;
              $tieneTexto = (($promo['subtitulo'] ?? '') !== '' || ($promo['titulo'] ?? '') !== '' || ($promo['texto'] ?? '') !== '');
              $altImg = (string) ($promo['titulo'] ?: ($promo['insignia'] ?: 'Promoción'));
              ?>
              <div class="promo-item">
                <?php if (($promo['insignia'] ?? '') !== ''): ?>
                  <span class="ad-tag"><?= htmlspecialchars((string) $promo['insignia'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <div class="promo-fila">
                  <?php if ($tieneMedia): ?>
                    <div class="promo-media-grupo">
                      <?php if ($tieneImg): ?>
                        <img
                          class="promo-img"
                          src="<?= htmlspecialchars((string) $promo['imagen'], ENT_QUOTES, 'UTF-8') ?>"
                          alt="<?= htmlspecialchars($altImg, ENT_QUOTES, 'UTF-8') ?>"
                          onclick="abrirLightbox(this.src, this.alt)"
                        />
                      <?php endif; ?>
                      <?php if ($tieneVid): ?>
                        <video class="promo-vid" src="<?= htmlspecialchars((string) $promo['video'], ENT_QUOTES, 'UTF-8') ?>" controls muted playsinline preload="metadata"></video>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>

                  <?php if ($tieneTexto): ?>
                    <div style="flex:1;min-width:210px;">
                      <?php if (($promo['subtitulo'] ?? '') !== ''): ?>
                        <div class="muted" style="font-size:0.78rem;margin-bottom:2px;"><?= htmlspecialchars((string) $promo['subtitulo'], ENT_QUOTES, 'UTF-8') ?></div>
                      <?php endif; ?>
                      <?php if (($promo['titulo'] ?? '') !== ''): ?>
                        <div style="font-weight:800;font-size:1.05rem;margin-bottom:4px;"><?= htmlspecialchars((string) $promo['titulo'], ENT_QUOTES, 'UTF-8') ?></div>
                      <?php endif; ?>
                      <?php if (($promo['texto'] ?? '') !== ''): ?>
                        <p class="muted" style="margin:0;"><?= htmlspecialchars((string) $promo['texto'], ENT_QUOTES, 'UTF-8') ?></p>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>

                  <?php if (($promo['url'] ?? '') !== ''): ?>
                    <a class="btn btn-amber" href="<?= htmlspecialchars((string) $promo['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                      <?= htmlspecialchars((string) $promo['boton'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>

      <aside>
        <div class="card">
          <h2>✦ Ranking Semanal · Top 10</h2>
          <p class="muted">Puntos acumulados en la semana actual.</p>
          <?php if (empty($top10Semanal)): ?>
            <p class="muted">Aún no hay victorias registradas esta semana.</p>
          <?php else: ?>
            <ul class="rank-list">
              <?php foreach ($top10Semanal as $pos => $fila): ?>
                <?php $simbolo = $pos === 0 ? '♛' : ($pos === 1 ? '◈' : ($pos === 2 ? '❖' : '★')); ?>
                <li class="rank-item <?= $pos < 3 ? 'top-' . ($pos + 1) : '' ?>">
                  <span class="rank-jugador"><span class="rank-simbolo"><?= $simbolo ?></span> <?= htmlspecialchars((string) $fila['apodo'], ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="rank-metrica"><span class="rank-pts"><?= (int) $fila['puntos'] ?> pts</span> <span class="muted">(<?= (int) $fila['victorias'] ?> V)</span></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>

        <div class="card">
          <h2>❖ Estilos de cada juego</h2>
          <div class="juegos-pizarra">
            <div class="juego-chip-card c-triqui">
              <strong>Triqui · Cian</strong>
              <span>Decisión, Infinito 2 min, Clásico y Vs IA.</span>
              <span class="sello-ritmo">✦ Táctico · Reloj 2m</span>
            </div>
            <div class="juego-chip-card c-ahorcado">
              <strong>Ahorcado · Ámbar</strong>
              <span>Reto humano o con IA abriendo palabra.</span>
              <span class="sello-ritmo">◈ Deducción · IA</span>
            </div>
            <div class="juego-chip-card c-ppt">
              <strong>PPT · Violeta</strong>
              <span>Duelo por rondas vs jugador o rival IA.</span>
              <span class="sello-ritmo">❖ Duelo directo · IA</span>
            </div>
            <div class="juego-chip-card c-dados">
              <strong>Dados · Esmeralda</strong>
              <span>Dos dados con salida alternada vs IA o 2P.</span>
              <span class="sello-ritmo">⚡ Fortuna · IA</span>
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
            <div class="lbl" id="lblPts1">Puntos X</div>
            <div class="val" id="ptsXVal"><?= (int) $estadoInicial['puntos_x'] ?></div>
          </div>
          <div class="score-box j2">
            <div class="lbl" id="lblPts2">Puntos O</div>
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
            <button type="button" id="btnPptPiedra" class="btn-ppt" onclick="elegirPpt('piedra')">❖ Piedra</button>
            <button type="button" id="btnPptPapel" class="btn-ppt" onclick="elegirPpt('papel')">◈ Papel</button>
            <button type="button" id="btnPptTijera" class="btn-ppt" onclick="elegirPpt('tijera')">✦ Tijera</button>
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
              <button type="button" id="btnTirarDados" class="btn btn-ok" onclick="enviarAccion('dados_tirar', {})">⚡ Tirar 2 dados</button>
              <button type="button" id="btnToggleIaDados" class="btn btn-primary" onclick="enviarAccion('dados_toggle_ia', {})">Rival IA: Off</button>
            </div>
            <div class="row">
              <button type="button" class="btn btn-ok" onclick="enviarAccion('dados_siguiente_ronda', {})">Siguiente ronda</button>
              <button type="button" class="btn btn-danger" onclick="enviarAccion('dados_limpiar', {})">Liberar J1/J2</button>
            </div>
          </div>
        </div>

        <div class="subpanel" style="margin-top:14px;">
          <div class="row" style="margin-bottom:8px;">
            <input id="inputApuesta" type="text" class="input" maxlength="120" placeholder="Anota un reto o apuesta de sala..." style="flex:1;min-width:180px;" onkeydown="if(event.key==='Enter'){event.preventDefault();guardarApuesta();}" />
            <button type="button" class="btn btn-amber" onclick="guardarApuesta()">Guardar reto</button>
          </div>
          <div id="apuestaDisplay"></div>
        </div>

        <div id="reglasBox" class="subpanel" style="margin-bottom:0;"></div>
      </section>

      <aside>
        <div class="card">
          <div class="card-header" style="margin-bottom:8px;">
            <h2 style="margin:0;">✦ Ranking Semanal</h2>
            <div id="rachaBox"></div>
          </div>
          <ul id="rankingSemanalBox" class="rank-list">
            <?php if (empty($top10Semanal)): ?>
              <li class="rank-item"><span class="muted">Sin victorias registradas esta semana.</span></li>
            <?php else: ?>
              <?php foreach ($top10Semanal as $pos => $fila): ?>
                <?php $simbolo = $pos === 0 ? '♛' : ($pos === 1 ? '◈' : ($pos === 2 ? '❖' : '★')); ?>
                <li class="rank-item <?= $pos < 3 ? 'top-' . ($pos + 1) : '' ?>">
                  <span class="rank-jugador"><span class="rank-simbolo"><?= $simbolo ?></span> <?= htmlspecialchars((string) $fila['apodo'], ENT_QUOTES, 'UTF-8') ?></span>
                  <span class="rank-metrica"><span class="rank-pts"><?= (int) $fila['puntos'] ?> pts</span> <span class="muted">(<?= (int) $fila['victorias'] ?> V)</span></span>
                </li>
              <?php endforeach; ?>
            <?php endif; ?>
          </ul>
        </div>

        <div class="card">
          <h2>❖ Historial de la sala</h2>
          <ul id="historialBox" class="hist-list">
            <li class="hist-item"><span class="muted">Sin movimientos registrados aún.</span></li>
          </ul>
        </div>
      </aside>
    </div>
  <?php endif; ?>
</div>

<div id="lightboxOverlay" class="lightbox-overlay" onclick="if(event.target===this)cerrarLightbox()" aria-hidden="true">
  <div class="lightbox-caja" role="dialog" aria-modal="true">
    <button type="button" class="lightbox-cerrar" onclick="cerrarLightbox()" aria-label="Cerrar">✕</button>
    <img id="lightboxImg" class="lightbox-img" src="" alt="" />
    <div id="lightboxCaption" class="muted" style="font-size:0.86rem;"></div>
  </div>
</div>

<div id="toast" class="toast"></div>

<script>
(() => {
  const SALA_COD = <?= json_encode($salaActual ? $codigoSala : '', JSON_UNESCAPED_UNICODE) ?>;
  const SERVER_UID = <?= json_encode($serverUid, JSON_UNESCAPED_UNICODE) ?>;
  let estadoActual = <?= json_encode($estadoInicial, JSON_UNESCAPED_UNICODE) ?>;
  let ultimoEstado = estadoActual && typeof estadoActual.actualizado === 'number' ? estadoActual.actualizado : 0;

  const NOMBRES_JUEGO = <?= json_encode(NOMBRES_JUEGO, JSON_UNESCAPED_UNICODE) ?>;
  const NOMBRES_MODO = <?= json_encode(NOMBRES_MODO, JSON_UNESCAPED_UNICODE) ?>;
  const REGLAS_MODO = <?= json_encode(REGLAS_MODO, JSON_UNESCAPED_UNICODE) ?>;

  const PTS_TRIQUI = <?= PUNTOS_VICTORIA_TRIQUI ?>;
  const PTS_AH = <?= PUNTOS_VICTORIA_AHORCADO ?>;
  const PTS_PPT = <?= PUNTOS_VICTORIA_PPT ?>;
  const PTS_DADOS = <?= PUNTOS_VICTORIA_DADOS ?>;

  const PATRONES_DADO = {
    1: [0, 0, 0, 0, 1, 0, 0, 0, 0],
    2: [1, 0, 0, 0, 0, 0, 0, 0, 1],
    3: [1, 0, 0, 0, 1, 0, 0, 0, 1],
    4: [1, 0, 1, 0, 0, 0, 1, 0, 1],
    5: [1, 0, 1, 0, 1, 0, 1, 0, 1],
    6: [1, 0, 1, 1, 0, 1, 1, 0, 1],
  };

  let enviandoAccion = false;
  let consultando = false;

  function leerStorage(clave) {
    try { return window.localStorage.getItem(clave) || ''; } catch (e) { return ''; }
  }
  function escribirStorage(clave, val) {
    try { window.localStorage.setItem(clave, val); } catch (e) {}
  }

  let miUid = leerStorage('jg_uid_v1');
  if (!/^[a-f0-9]{16,32}$/.test(miUid)) {
    miUid = /^[a-f0-9]{16,32}$/.test(SERVER_UID) ? SERVER_UID : (Math.random().toString(16).slice(2) + Math.random().toString(16).slice(2)).slice(0, 24);
    escribirStorage('jg_uid_v1', miUid);
  }
  document.cookie = 'jg_uid=' + encodeURIComponent(miUid) + '; path=/; max-age=2592000; SameSite=Lax';

  window.abrirLightbox = function abrirLightbox(src, caption = '') {
    const ov = document.getElementById('lightboxOverlay');
    const img = document.getElementById('lightboxImg');
    const cap = document.getElementById('lightboxCaption');
    if (!ov || !img || !src) return;
    img.src = src;
    img.alt = caption || 'Vista ampliada';
    if (cap) cap.textContent = caption || '';
    ov.classList.add('abierto');
    ov.setAttribute('aria-hidden', 'false');
  };

  window.cerrarLightbox = function cerrarLightbox() {
    const ov = document.getElementById('lightboxOverlay');
    const img = document.getElementById('lightboxImg');
    if (!ov) return;
    ov.classList.remove('abierto');
    ov.setAttribute('aria-hidden', 'true');
    if (img) img.src = '';
  };

  document.addEventListener('keydown', (ev) => {
    if (ev.key === 'Escape') window.cerrarLightbox();
  });

  function mostrarToast(msg) {
    const el = document.getElementById('toast');
    if (!el) return;
    el.textContent = msg;
    el.classList.add('show');
    clearTimeout(mostrarToast._t);
    mostrarToast._t = setTimeout(() => el.classList.remove('show'), 2200);
  }

  function mostrarError(msg) {
    const el = document.getElementById('avisoDinamico');
    if (!el) return;
    if (!msg) {
      el.style.display = 'none';
      el.textContent = '';
      return;
    }
    el.style.display = 'block';
    el.textContent = msg;
  }

  function setEstadoSync(texto, reconectando = false) {
    const el = document.getElementById('estadoSync');
    if (!el) return;
    el.textContent = texto;
    el.classList.toggle('reconectando', Boolean(reconectando));
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatearReloj(seg) {
    const s = Math.max(0, Math.floor(Number(seg) || 0));
    const mm = String(Math.floor(s / 60)).padStart(2, '0');
    const ss = String(s % 60).padStart(2, '0');
    return `${mm}:${ss}`;
  }

  function renderizarCuboDado(elId, valor) {
    const el = document.getElementById(elId);
    if (!el) return;
    const v = Math.min(6, Math.max(1, Number(valor) || 1));
    const pat = PATRONES_DADO[v] || PATRONES_DADO[1];
    el.innerHTML = pat.map((on) => `<span class="pip ${on ? '' : 'off'}"></span>`).join('');
  }

  function etiquetaJuegoHistorial(texto) {
    const t = String(texto || '').toLowerCase();
    if (t.startsWith('ahorcado')) return 'Ahorcado';
    if (t.startsWith('ppt')) return 'PPT';
    if (t.startsWith('dados')) return 'Dados';
    return 'Triqui';
  }

  function renderizarRanking(lista) {
    const box = document.getElementById('rankingSemanalBox');
    if (!box) return;
    if (!Array.isArray(lista) || !lista.length) {
      box.innerHTML = '<li class="rank-item"><span class="muted">Sin victorias registradas esta semana.</span></li>';
      return;
    }
    box.innerHTML = lista.map((fila, idx) => {
      const sim = idx === 0 ? '♛' : (idx === 1 ? '◈' : (idx === 2 ? '❖' : '★'));
      const clsTop = idx < 3 ? ` top-${idx + 1}` : '';
      return `<li class="rank-item${clsTop}"><span class="rank-jugador"><span class="rank-simbolo">${sim}</span> ${escapeHtml(fila.apodo)}</span><span class="rank-metrica"><span class="rank-pts">${Number(fila.puntos)} pts</span> <span class="muted">(${Number(fila.victorias)} V)</span></span></li>`;
    }).join('');
  }

  const inpApodo = document.getElementById('inputApodo');
  if (inpApodo) {
    inpApodo.value = leerStorage('jg_apodo_v1');
  }

  const selAmb = document.getElementById('selectMovBichos');
  const ambGuardado = leerStorage('jg_ambiente_v1') || 'normal';
  if (selAmb) selAmb.value = ambGuardado;

  const contrasteGuardado = leerStorage('jg_contraste_v1') === '1';
  if (contrasteGuardado) document.body.classList.add('alto-contraste');

  window.aplicarPreferenciasVisuales = function aplicarPreferenciasVisuales() {
    const val = selAmb ? selAmb.value : 'normal';
    escribirStorage('jg_ambiente_v1', val);
    document.body.classList.remove('ambiente-suave', 'ambiente-off');
    if (val === 'suave') document.body.classList.add('ambiente-suave');
    if (val === 'apagado') document.body.classList.add('ambiente-off');
  };
  window.aplicarPreferenciasVisuales();

  window.alternarContraste = function alternarContraste() {
    const activo = document.body.classList.toggle('alto-contraste');
    escribirStorage('jg_contraste_v1', activo ? '1' : '0');
    mostrarToast(activo ? 'Contraste alto activado' : 'Contraste estándar');
  };

  window.prepararForm = function prepararForm(form) {
    const ap = inpApodo ? inpApodo.value.trim() : '';
    if (ap) escribirStorage('jg_apodo_v1', ap);
    if (form.elements.apodo) form.elements.apodo.value = ap;
    if (form.elements.uid) form.elements.uid.value = miUid;
    return true;
  };

  window.copiarCodigo = function copiarCodigo() {
    if (!SALA_COD) return;
    navigator.clipboard?.writeText(SALA_COD).catch(() => {});
    mostrarToast(`Código ${SALA_COD} copiado`);
  };

  window.copiarEnlace = function copiarEnlace() {
    if (!SALA_COD) return;
    const url = `${window.location.origin}${window.location.pathname}?sala=${encodeURIComponent(SALA_COD)}`;
    navigator.clipboard?.writeText(url).catch(() => {});
    mostrarToast('Enlace de sala copiado');
  };

  window.enviarAccion = async function enviarAccion(accion, extras = {}) {
    if (!SALA_COD || enviandoAccion) return;
    enviandoAccion = true;
    mostrarError('');
    try {
      const form = new URLSearchParams();
      form.set('accion', accion);
      form.set('sala', SALA_COD);
      form.set('uid', miUid);
      form.set('apodo', inpApodo ? inpApodo.value.trim() : '');
      for (const [k, v] of Object.entries(extras || {})) {
        form.set(k, String(v ?? ''));
      }
      const res = await fetch(`${window.location.pathname}?sala=${encodeURIComponent(SALA_COD)}&json=1`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: form.toString(),
        cache: 'no-store',
      });
      const data = await res.json();
      setEstadoSync('En línea');
      if (!res.ok || !data || !data.ok) {
        mostrarError((data && data.error) || 'No se pudo completar la acción.');
        return;
      }
      if (data.estado) {
        estadoActual = data.estado;
        ultimoEstado = Number(data.estado.actualizado || Date.now());
        renderizarTodo(estadoActual);
      }
      if (Array.isArray(data.ranking)) {
        renderizarRanking(data.ranking);
      }
    } catch (e) {
      setEstadoSync('Reconectando...', true);
      mostrarError('Error de conexión con la sala.');
    } finally {
      enviandoAccion = false;
    }
  };

  window.aplicarApodo = function aplicarApodo() {
    const ap = inpApodo ? inpApodo.value.trim() : '';
    escribirStorage('jg_apodo_v1', ap);
    if (SALA_COD) {
      window.enviarAccion('sincronizar_apodo', {});
    }
    mostrarToast(ap ? `Apodo: ${ap}` : 'Apodo limpiado');
  };

  window.cambiarJuegoSala = function cambiarJuegoSala(juego) {
    window.enviarAccion('cambiar_juego', { juego });
  };

  window.cambiarModoTriqui = function cambiarModoTriqui(modo) {
    window.enviarAccion('cambiar_modo', { modo });
  };

  window.cambiarDificultadTriqui = function cambiarDificultadTriqui(dificultad) {
    window.enviarAccion('cambiar_dificultad', { dificultad });
  };

  window.jugarTriqui = function jugarTriqui(celda) {
    if (!estadoActual || estadoActual.juego !== 'triqui') return;
    const modo = estadoActual.modo || 'decision';
    const turnoRol = estadoActual.turno === 'J2' ? 'J2' : 'J1';
    if (modo !== 'ia') {
      if (turnoRol === 'J1' && estadoActual.triqui_ocupado1 && estadoActual.mi_rol_triqui !== 'J1') {
        mostrarError('No puedes jugar por tu rival: el turno de J1 pertenece a otro jugador.');
        return;
      }
      if (turnoRol === 'J2' && estadoActual.triqui_ocupado2 && estadoActual.mi_rol_triqui !== 'J2') {
        mostrarError('No puedes jugar por tu rival: el turno de J2 pertenece a otro jugador.');
        return;
      }
      if (turnoRol === 'J1' && estadoActual.mi_rol_triqui === 'J2' && !estadoActual.triqui_ocupado1) {
        mostrarError('Ya estás en J2; no puedes jugar por el rival J1.');
        return;
      }
      if (turnoRol === 'J2' && estadoActual.mi_rol_triqui === 'J1' && !estadoActual.triqui_ocupado2) {
        mostrarError('Ya estás en J1; no puedes jugar por el rival J2.');
        return;
      }
    }
    window.enviarAccion('jugar_triqui', { celda });
  };

  window.definirPalabraAh = function definirPalabraAh() {
    const palEl = document.getElementById('inputPalabraAh');
    const pisEl = document.getElementById('inputPistaAh');
    const palabra = palEl ? palEl.value.trim() : '';
    const pista = pisEl ? pisEl.value.trim() : '';
    if (!palabra) {
      mostrarError('Escribe una palabra secreta primero.');
      return;
    }
    window.enviarAccion('ahorcado_definir', { palabra, pista });
    if (palEl) palEl.value = '';
    if (pisEl) pisEl.value = '';
  };

  window.elegirPpt = function elegirPpt(jugada) {
    window.enviarAccion('ppt_elegir', { jugada });
  };

  window.guardarApuesta = function guardarApuesta() {
    const inp = document.getElementById('inputApuesta');
    window.enviarAccion('guardar_apuesta', { apuesta: inp ? inp.value.trim() : '' });
  };

  function renderizarTodo(data) {
    if (!SALA_COD || !data) return;

    const juego = data.juego || 'triqui';
    const modo = data.modo || 'decision';
    const ah = data.ahorcado || {};
    const ppt = data.ppt || {};
    const dd = data.dados || {};

    const tarjeta = document.getElementById('tarjetaJuegoPrincipal');
    if (tarjeta) {
      tarjeta.className = `card tema-${juego}`;
    }

    const tituloEl = document.getElementById('tituloJuegoActivo');
    if (tituloEl) {
      tituloEl.textContent = (NOMBRES_JUEGO[juego] || 'JUEGO').toUpperCase();
    }

    const selJuego = document.getElementById('selectJuegoSala');
    if (selJuego && selJuego.value !== juego) selJuego.value = juego;

    const subTurno = document.getElementById('subTurnoTriqui');
    if (subTurno) subTurno.style.display = juego === 'triqui' ? '' : 'none';

    const rondaTVal = document.getElementById('rondaTriquiVal');
    if (rondaTVal) rondaTVal.textContent = String(Number(data.ronda_triqui || 1));

    const turnoHdr = document.getElementById('turnoHeaderVal');
    if (turnoHdr) turnoHdr.textContent = String(data.turno || 'J1');

    const lblPts1 = document.getElementById('lblPts1');
    const lblPts2 = document.getElementById('lblPts2');
    const lblEmp = document.getElementById('lblEmpates');
    const ptsXEl = document.getElementById('ptsXVal');
    const ptsOEl = document.getElementById('ptsOVal');
    const empEl = document.getElementById('empVal');

    if (juego === 'ahorcado') {
      if (lblPts1) lblPts1.textContent = 'Adivinadas';
      if (lblPts2) lblPts2.textContent = 'Falladas';
      if (lblEmp) lblEmp.textContent = 'Ronda';
      if (ptsXEl) ptsXEl.textContent = String(Number(ah.ganadas || 0));
      if (ptsOEl) ptsOEl.textContent = String(Number(ah.perdidas || 0));
      if (empEl) empEl.textContent = String(Number(ah.ronda || 0));
    } else if (juego === 'ppt') {
      if (lblPts1) lblPts1.textContent = `${ppt.ap1 || 'J1'} (Pts)`;
      if (lblPts2) lblPts2.textContent = `${ppt.ap2 || 'J2'} (Pts)`;
      if (lblEmp) lblEmp.textContent = 'Empates';
      if (ptsXEl) ptsXEl.textContent = String(Number(ppt.p1 || 0));
      if (ptsOEl) ptsOEl.textContent = String(Number(ppt.p2 || 0));
      if (empEl) empEl.textContent = String(Number(ppt.empates || 0));
    } else if (juego === 'dados') {
      if (lblPts1) lblPts1.textContent = `${dd.ap1 || 'J1'} (Pts)`;
      if (lblPts2) lblPts2.textContent = `${dd.ap2 || 'J2'} (Pts)`;
      if (lblEmp) lblEmp.textContent = 'Empates';
      if (ptsXEl) ptsXEl.textContent = String(Number(dd.p1 || 0));
      if (ptsOEl) ptsOEl.textContent = String(Number(dd.p2 || 0));
      if (empEl) empEl.textContent = String(Number(dd.empates || 0));
    } else {
      if (lblPts1) lblPts1.textContent = 'Puntos X';
      if (lblPts2) lblPts2.textContent = 'Puntos O';
      if (lblEmp) lblEmp.textContent = 'Empates';
      if (ptsXEl) ptsXEl.textContent = String(Number(data.puntos_x || 0));
      if (ptsOEl) ptsOEl.textContent = String(Number(data.puntos_o || 0));
      if (empEl) empEl.textContent = String(Number(data.empates || 0));
    }

    const panelT = document.getElementById('panelTriqui');
    const panelA = document.getElementById('panelAhorcado');
    const panelP = document.getElementById('panelPpt');
    const panelD = document.getElementById('panelDados');
    if (panelT) panelT.style.display = juego === 'triqui' ? '' : 'none';
    if (panelA) panelA.style.display = juego === 'ahorcado' ? '' : 'none';
    if (panelP) panelP.style.display = juego === 'ppt' ? '' : 'none';
    if (panelD) panelD.style.display = juego === 'dados' ? '' : 'none';

    const avisoEl = document.getElementById('avisoTurnoJuego');
    const bannerEl = document.getElementById('bannerEstado');

    if (juego === 'triqui') {
      const selModo = document.getElementById('selectModoTriqui');
      if (selModo && selModo.value !== modo) selModo.value = modo;
      const selDif = document.getElementById('selectDifTriqui');
      if (selDif && selDif.value !== (data.dificultad || 'dificil')) selDif.value = data.dificultad || 'dificil';

      const fichaJ1 = data.triqui_ficha_j1 || 'X';
      const fichaJ2 = data.triqui_ficha_j2 || 'O';
      const turnoRol = data.turno === 'J2' ? 'J2' : 'J1';
      const fichaTurno = data.ficha_turno || (turnoRol === 'J1' ? fichaJ1 : fichaJ2);
      const ap1 = data.triqui_ap1 || 'Jugador 1';
      const ap2 = data.triqui_ap2 || (modo === 'ia' ? 'IA' : 'Jugador 2');

      const apT1El = document.getElementById('apTriqui1');
      const apT2El = document.getElementById('apTriqui2');
      const estT1El = document.getElementById('estTriqui1');
      const estT2El = document.getElementById('estTriqui2');
      if (apT1El) apT1El.textContent = `${ap1} (J1)`;
      if (apT2El) apT2El.textContent = `${ap2} (J2)`;
      if (estT1El) estT1El.textContent = `Ficha ${fichaJ1}${data.triqui_ocupado1 ? ' · Ocupado' : ' · Libre'}`;
      if (estT2El) estT2El.textContent = `Ficha ${fichaJ2}${modo === 'ia' ? ' · Bot' : (data.triqui_ocupado2 ? ' · Ocupado' : ' · Libre')}`;

      document.getElementById('rolTriqui1')?.classList.toggle('activo', turnoRol === 'J1' && !data.ganador && !data.empate);
      document.getElementById('rolTriqui2')?.classList.toggle('activo', turnoRol === 'J2' && !data.ganador && !data.empate);

      const relojWrap = document.getElementById('relojesInfinitoWrap');
      if (relojWrap) {
        const esInf = modo === 'infinito';
        relojWrap.style.display = esInf ? '' : 'none';
        if (esInf) {
          document.getElementById('relojTextoX').textContent = formatearReloj(data.reloj_x ?? 120);
          document.getElementById('relojTextoO').textContent = formatearReloj(data.reloj_o ?? 120);
          document.getElementById('relojPanelX')?.classList.toggle('corriendo', fichaTurno === 'X' && !data.ganador && !data.empate);
          document.getElementById('relojPanelO')?.classList.toggle('corriendo', fichaTurno === 'O' && !data.ganador && !data.empate);
        }
      }

      const marcasArr = Array.isArray(data.marcas) && data.marcas.length === 9
        ? data.marcas
        : (Array.isArray(data.casillas) && data.casillas.length === 9 ? data.casillas : Array(9).fill(''));
      const lineaGan = Array.isArray(data.linea) ? data.linea : [];
      const rondaCerrada = Boolean(data.ganador) || Number(data.empate || 0) === 1;
      const puestoBloqueado = modo !== 'ia' && (
        (turnoRol === 'J1' && data.triqui_ocupado1 && data.mi_rol_triqui !== 'J1') ||
        (turnoRol === 'J2' && data.triqui_ocupado2 && data.mi_rol_triqui !== 'J2') ||
        (turnoRol === 'J1' && data.mi_rol_triqui === 'J2' && !data.triqui_ocupado1) ||
        (turnoRol === 'J2' && data.mi_rol_triqui === 'J1' && !data.triqui_ocupado2)
      );

      document.querySelectorAll('#gridTriqui .celda-t').forEach((btn, idx) => {
        const raw = marcasArr[idx];
        const marca = (raw === 'X' || raw === 'O') ? raw : '';
        btn.textContent = marca;
        btn.classList.remove('ficha-x', 'ficha-o', 'ganadora');
        if (marca === 'X') btn.classList.add('ficha-x');
        if (marca === 'O') btn.classList.add('ficha-o');
        if (lineaGan.includes(idx)) btn.classList.add('ganadora');
        btn.disabled = rondaCerrada || marca !== '' || puestoBloqueado || (modo === 'ia' && turnoRol !== 'J1');
      });

      if (avisoEl) {
        if (rondaCerrada) {
          avisoEl.textContent = data.mensaje_final || 'Ronda finalizada. Pulsa "Siguiente ronda".';
        } else {
          const quienToca = (modo === 'ia' && turnoRol === 'J2') ? 'IA' : (turnoRol === 'J1' ? ap1 : ap2);
          const extraBloqueo = puestoBloqueado ? ' · Esperando jugada de tu rival' : '';
          avisoEl.textContent = `Ronda ${Number(data.ronda_triqui || 1)} · Turno de ${quienToca} (${turnoRol}) con ficha ${fichaTurno}${extraBloqueo}.`;
        }
      }
      if (bannerEl) {
        if (rondaCerrada && data.mensaje_final) {
          bannerEl.style.display = '';
          bannerEl.textContent = data.mensaje_final;
        } else {
          bannerEl.style.display = 'none';
        }
      }
    } else if (juego === 'ahorcado') {
      const errNum = Math.min(6, Math.max(0, Number(ah.errores || 0)));
      for (let p = 1; p <= 6; p++) {
        document.getElementById(`ahPart${p}`)?.classList.toggle('visible', p <= errNum);
      }
      document.querySelectorAll('#barraAmenazaAh .amenaza-seg').forEach((seg, i) => {
        seg.classList.remove('activa-leve', 'activa-alta');
        if (i < errNum) {
          seg.classList.add(errNum >= 4 ? 'activa-alta' : 'activa-leve');
        }
      });

      const infoEl = document.getElementById('infoAhorcado');
      if (infoEl) {
        const pistaTxt = ah.pista ? ` · Pista: ${ah.pista}` : '';
        const autTxt = ah.autor ? ` · Propuesta por: ${ah.autor}` : '';
        infoEl.textContent = `Errores: ${errNum}/6${autTxt}${pistaTxt}`;
      }

      const slotsEl = document.getElementById('slotsAhorcado');
      const disp = Array.isArray(ah.display) ? ah.display : [];
      if (slotsEl) {
        slotsEl.innerHTML = disp.length
          ? disp.map((ch) => ch === ' '
            ? '<span class="slot-espacio"></span>'
            : `<span class="slot-let">${escapeHtml(ch === '_' ? '' : ch)}</span>`).join('')
          : '<span class="muted">Propón una palabra, pide aleatoria o deja que la IA abra ronda.</span>';
      }

      const letrasEl = document.getElementById('letrasAhorcado');
      const abecedario = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ'.split('');
      const usadas = new Set(Array.isArray(ah.letras) ? ah.letras : []);
      const palNorm = String(ah.palabra || '');
      const puedeAdivinar = ah.estado === 'jugando' && !ah.es_autor;

      if (letrasEl) {
        letrasEl.innerHTML = abecedario.map((let) => {
          const yaEsta = usadas.has(let);
          let cls = 'btn-letra';
          if (yaEsta) {
            cls += palNorm.includes(let) ? ' acierto' : ' fallo';
          }
          const dis = !puedeAdivinar || yaEsta ? 'disabled' : '';
          return `<button type="button" class="${cls}" ${dis} onclick="enviarAccion('ahorcado_letra', { letra: '${let}' })">${let}</button>`;
        }).join('');
      }

      if (avisoEl) {
        if (ah.estado === 'jugando') {
          avisoEl.textContent = ah.es_autor
            ? 'Tú propusiste esta palabra; espera a que adivinen.'
            : 'Selecciona una letra en pantalla o escribe en tu teclado (A-Z, Ñ).';
        } else if (ah.estado === 'gano') {
          avisoEl.textContent = `¡Adivinada! Palabra: ${ah.palabra || ''} · Ganó ${ah.ganador || 'Jugador'}.`;
        } else if (ah.estado === 'perdio') {
          avisoEl.textContent = `Se completaron los 6 errores. Palabra: ${ah.palabra || ''}.`;
        } else {
          avisoEl.textContent = 'Ahorcado listo para iniciar una ronda.';
        }
      }
      if (bannerEl) {
        if (ah.estado === 'gano' || ah.estado === 'perdio') {
          bannerEl.style.display = '';
          bannerEl.textContent = avisoEl ? avisoEl.textContent : '';
        } else {
          bannerEl.style.display = 'none';
        }
      }
    } else if (juego === 'ppt') {
      const ap1 = ppt.ap1 || 'Jugador 1';
      const ap2 = ppt.ia_activa ? 'IA' : (ppt.ap2 || 'Jugador 2');
      document.getElementById('apPpt1').textContent = `${ap1} · Ronda ${Number(ppt.ronda || 1)}`;
      document.getElementById('apPpt2').textContent = `${ap2} · Ronda ${Number(ppt.ronda || 1)}`;

      const resuelto = Boolean(ppt.resultado);
      const est1 = document.getElementById('estPpt1');
      const est2 = document.getElementById('estPpt2');
      if (est1) est1.textContent = resuelto && ppt.j1_jugada ? `Jugó: ${ppt.j1_jugada}` : (ppt.j1_eligio ? 'Jugada lista' : 'Esperando...');
      if (est2) est2.textContent = resuelto && ppt.j2_jugada ? `Jugó: ${ppt.j2_jugada}` : (ppt.j2_eligio ? 'Jugada lista' : 'Esperando...');

      const btnIaPpt = document.getElementById('btnToggleIaPpt');
      if (btnIaPpt) btnIaPpt.textContent = `Rival IA: ${ppt.ia_activa ? 'On' : 'Off'}`;

      let yaEligioYo = resuelto;
      if (!yaEligioYo) {
        if (ppt.ia_activa) {
          yaEligioYo = Boolean(ppt.j1_eligio);
        } else if (ppt.mi_rol === 'J1') {
          yaEligioYo = Boolean(ppt.j1_eligio);
        } else if (ppt.mi_rol === 'J2') {
          yaEligioYo = Boolean(ppt.j2_eligio);
        }
      }
      ['btnPptPiedra', 'btnPptPapel', 'btnPptTijera'].forEach((id) => {
        const b = document.getElementById(id);
        if (b) b.disabled = yaEligioYo;
      });

      if (avisoEl) {
        avisoEl.textContent = ppt.resultado || `Ronda ${Number(ppt.ronda || 1)} · Elige Piedra, Papel o Tijera.`;
      }
      if (bannerEl) {
        if (ppt.resultado) {
          bannerEl.style.display = '';
          bannerEl.textContent = ppt.resultado;
        } else {
          bannerEl.style.display = 'none';
        }
      }
    } else if (juego === 'dados') {
      const ap1 = dd.ap1 || 'Jugador 1';
      const ap2 = dd.ia_activa ? 'IA' : (dd.ap2 || 'Jugador 2');
      document.getElementById('apDados1').textContent = ap1;
      document.getElementById('apDados2').textContent = ap2;

      renderizarCuboDado('dado1A', dd.d1_a || 1);
      renderizarCuboDado('dado1B', dd.d1_b || 1);
      renderizarCuboDado('dado2A', dd.d2_a || 1);
      renderizarCuboDado('dado2B', dd.d2_b || 1);

      const t1 = Number(dd.tirada1 || 0);
      const t2 = Number(dd.tirada2 || 0);
      document.getElementById('estDados1').textContent = `Suma: ${t1 > 0 ? t1 : '—'} · Pts: ${Number(dd.p1 || 0)}`;
      document.getElementById('estDados2').textContent = `Suma: ${t2 > 0 ? t2 : '—'} · Pts: ${Number(dd.p2 || 0)}`;

      const resueltoD = Boolean(dd.resultado);
      const turnoD = dd.turno === 'J2' ? 'J2' : 'J1';
      document.getElementById('rolDados1')?.classList.toggle('turno-ahora', !resueltoD && turnoD === 'J1');
      document.getElementById('rolDados2')?.classList.toggle('turno-ahora', !resueltoD && turnoD === 'J2');

      const btnIaD = document.getElementById('btnToggleIaDados');
      if (btnIaD) btnIaD.textContent = `Rival IA: ${dd.ia_activa ? 'On' : 'Off'}`;

      const btnTirar = document.getElementById('btnTirarDados');
      if (btnTirar) {
        let puedeTirar = !resueltoD;
        if (puedeTirar && !dd.ia_activa) {
          if (turnoD === 'J1' && dd.mi_rol === 'J2' && t1 === 0) puedeTirar = false;
          if (turnoD === 'J2' && dd.mi_rol === 'J1' && t2 === 0) puedeTirar = false;
        }
        btnTirar.disabled = !puedeTirar;
      }

      if (avisoEl) {
        if (dd.resultado) {
          avisoEl.textContent = dd.resultado;
        } else {
          const quienD = dd.ia_activa ? ap1 : (turnoD === 'J1' ? ap1 : ap2);
          avisoEl.textContent = `Ronda ${Number(dd.ronda || 1)} · Turno para tirar: ${quienD}.`;
        }
      }
      if (bannerEl) {
        if (dd.resultado) {
          bannerEl.style.display = '';
          bannerEl.textContent = dd.resultado;
        } else {
          bannerEl.style.display = 'none';
        }
      }
    }

    const rachaEl = document.getElementById('rachaBox');
    const racha = data.racha || {};
    if (rachaEl) {
      if (Number(racha.num || 0) >= 2 && racha.quien) {
        rachaEl.innerHTML = `<span class="badge-juego">⚡ Racha ${Number(racha.num)}x · ${escapeHtml(racha.quien)}</span>`;
      } else {
        rachaEl.innerHTML = '';
      }
    }

    const apuestaDisp = document.getElementById('apuestaDisplay');
    const inpApuesta = document.getElementById('inputApuesta');
    if (inpApuesta && document.activeElement !== inpApuesta) {
      inpApuesta.value = data.apuesta || '';
    }
    if (apuestaDisp) {
      if (data.apuesta) {
        apuestaDisp.innerHTML = `<div class="apuesta-placa">◈ Reto / Apuesta activa: ${escapeHtml(data.apuesta)}</div>`;
      } else {
        apuestaDisp.innerHTML = '<span class="muted">Sin reto o apuesta registrada aún.</span>';
      }
    }

    const reglasBox = document.getElementById('reglasBox');
    if (reglasBox) {
      if (juego === 'triqui') {
        reglasBox.innerHTML = `<strong>Reglas (${escapeHtml(NOMBRES_MODO[modo] || modo)}):</strong> <span class="muted">${escapeHtml(REGLAS_MODO[modo] || '')}</span>`;
      } else if (juego === 'ahorcado') {
        reglasBox.innerHTML = `<strong>Reglas de Ahorcado:</strong> <span class="muted">Adivina letra por letra antes de llegar a 6 errores (+${PTS_AH} pts).</span>`;
      } else if (juego === 'ppt') {
        reglasBox.innerHTML = `<strong>Reglas de Piedra, Papel o Tijera:</strong> <span class="muted">Piedra vence a Tijera, Tijera a Papel y Papel a Piedra (+${PTS_PPT} pts).</span>`;
      } else {
        reglasBox.innerHTML = `<strong>Reglas de Dados Duelo:</strong> <span class="muted">Suma dos dados por tirada; la suma más alta gana la ronda (+${PTS_DADOS} pts).</span>`;
      }
    }

    const histBox = document.getElementById('historialBox');
    const histArr = Array.isArray(data.historial) ? data.historial : [];
    if (histBox) {
      if (!histArr.length) {
        histBox.innerHTML = '<li class="hist-item"><span class="muted">Sin movimientos registrados aún.</span></li>';
      } else {
        histBox.innerHTML = [...histArr].reverse().map((item) => (
          `<li class="hist-item"><span class="hist-texto"><span class="hist-viñeta">▸</span> ${escapeHtml(item)}</span><span class="badge-juego">${escapeHtml(etiquetaJuegoHistorial(item))}</span></li>`
        )).join('');
      }
    }
  }

  async function consultarSala() {
    if (!SALA_COD || consultando || enviandoAccion) return;
    consultando = true;
    try {
      const res = await fetch(`${window.location.pathname}?sala=${encodeURIComponent(SALA_COD)}&ajax=1&uid=${encodeURIComponent(miUid)}&_=${Date.now()}`, {
        cache: 'no-store',
      });
      if (!res.ok) {
        setEstadoSync('Reconectando...', true);
        return;
      }
      const data = await res.json();
      setEstadoSync('En línea');
      if (data && data.ok && data.estado) {
        const actNuevo = Number(data.estado.actualizado || 0);
        if (actNuevo !== ultimoEstado || (data.estado.modo === 'infinito' && !data.estado.ganador && !data.estado.empate)) {
          estadoActual = data.estado;
          ultimoEstado = actNuevo;
          renderizarTodo(estadoActual);
        }
        if (Array.isArray(data.ranking)) {
          renderizarRanking(data.ranking);
        }
      }
    } catch (e) {
      setEstadoSync('Reconectando...', true);
    } finally {
      consultando = false;
    }
  }

  document.addEventListener('keydown', (ev) => {
    if (!SALA_COD || !estadoActual || estadoActual.juego !== 'ahorcado') return;
    const tag = (ev.target && ev.target.tagName) ? ev.target.tagName.toUpperCase() : '';
    if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
    if (ev.ctrlKey || ev.metaKey || ev.altKey) return;
    const k = ev.key.toUpperCase();
    if (/^[A-ZÑ]$/.test(k)) {
      const ah = estadoActual.ahorcado || {};
      const usadas = Array.isArray(ah.letras) ? ah.letras : [];
      if (ah.estado === 'jugando' && !ah.es_autor && !usadas.includes(k)) {
        ev.preventDefault();
        window.enviarAccion('ahorcado_letra', { letra: k });
      }
    }
  });

  if (SALA_COD && estadoActual) {
    renderizarTodo(estadoActual);
    setInterval(consultarSala, 1100);
    setInterval(() => {
      if (estadoActual && estadoActual.juego === 'triqui' && estadoActual.modo === 'infinito' && !estadoActual.ganador && !estadoActual.empate) {
        const fichaT = estadoActual.ficha_turno || 'X';
        if (fichaT === 'X') {
          estadoActual.reloj_x = Math.max(0, Number(estadoActual.reloj_x ?? 120) - 1);
        } else {
          estadoActual.reloj_o = Math.max(0, Number(estadoActual.reloj_o ?? 120) - 1);
        }
        const rxEl = document.getElementById('relojTextoX');
        const roEl = document.getElementById('relojTextoO');
        if (rxEl) rxEl.textContent = formatearReloj(estadoActual.reloj_x);
        if (roEl) roEl.textContent = formatearReloj(estadoActual.reloj_o);
      }
    }, 1000);
  }
})();
</script>
</body>
</html>