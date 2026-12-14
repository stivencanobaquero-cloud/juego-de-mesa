<?php
declare(strict_types=1);

date_default_timezone_set('America/Bogota');

const RUTA_SALAS = __DIR__ . '/salas_juego.json';
const RUTA_RANKING = __DIR__ . '/ranking_semanal.json';
const RUTA_VISTAS = __DIR__ . '/vistas_mensuales.json';
const RUTAS_PROMOS = [
    __DIR__ . '/data/promo.json',
    __DIR__ . '/promo.json',
    __DIR__ . '/data/promociones.json',
];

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
    'clasico' => 'Clásico: dos jugadores alternan X y 0 en tablero 3×3. Quien abre rota en cada ronda.',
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
    if (!$fp) {
        return $default;
    }
    try {
        if (@flock($fp, LOCK_SH)) {
            $raw = stream_get_contents($fp);
            @flock($fp, LOCK_UN);
        } else {
            $raw = stream_get_contents($fp);
        }
    } finally {
        @fclose($fp);
    }
    if (!is_string($raw) || trim($raw) === '') {
        return $default;
    }
    $data = json_decode($raw, true);
    return is_array($data) ? $data : $default;
}

function modificarJsonBloqueado(string $ruta, array $default, callable $mutator): array
{
    $dir = dirname($ruta);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $lockPath = $ruta . '.lock';
    $lockFp = @fopen($lockPath, 'c+');
    if ($lockFp) {
        @flock($lockFp, LOCK_EX);
    }
    try {
        $current = leerJsonSeguro($ruta, $default);
        $updated = $mutator($current);
        if (!is_array($updated)) {
            $updated = $current;
        }
        $json = json_encode($updated, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json !== false) {
            $tmp = $ruta . '.tmp.' . getmypid() . '.' . random_int(1000, 9999);
            @file_put_contents($tmp, $json, LOCK_EX);
            @rename($tmp, $ruta);
        }
        return $updated;
    } finally {
        if ($lockFp) {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
        }
    }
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
    $default = ['semana' => $semana, 'jugadores' => []];
    if ($uidLimpio === '' || $puntos <= 0) {
        return obtenerRankingOrdenado(leerJsonSeguro(RUTA_RANKING, $default));
    }
    $actualizado = modificarJsonBloqueado(RUTA_RANKING, $default, static function (array $data) use ($semana, $uidLimpio, $apodo, $puntos, $victoria): array {
        if (($data['semana'] ?? '') !== $semana) {
            $data = ['semana' => $semana, 'jugadores' => []];
        }
        $jugadores = is_array($data['jugadores'] ?? null) ? $data['jugadores'] : [];
        $actual = $jugadores[$uidLimpio] ?? [
            'apodo' => normalizarApodo($apodo),
            'puntos' => 0,
            'victorias' => 0,
        ];
        $actual['apodo'] = normalizarApodo($apodo);
        $actual['puntos'] = (int) ($actual['puntos'] ?? 0) + $puntos;
        if ($victoria) {
            $actual['victorias'] = (int) ($actual['victorias'] ?? 0) + 1;
        }
        $jugadores[$uidLimpio] = $actual;
        $data['jugadores'] = $jugadores;
        return $data;
    });
    return obtenerRankingOrdenado($actualizado);
}

function registrarVistaMensual(): array
{
    $dt = new DateTimeImmutable('now');
    $mesActual = $dt->format('Y-m');
    $mesAnterior = $dt->modify('first day of last month')->format('Y-m');
    $data = modificarJsonBloqueado(RUTA_VISTAS, ['meses' => []], static function (array $curr) use ($mesActual): array {
        $meses = is_array($curr['meses'] ?? null) ? $curr['meses'] : [];
        $meses[$mesActual] = (int) ($meses[$mesActual] ?? 0) + 1;
        $curr['meses'] = $meses;
        return $curr;
    });
    $meses = is_array($data['meses'] ?? null) ? $data['meses'] : [];
    return [
        'actual' => (int) ($meses[$mesActual] ?? 1),
        'anterior' => (int) ($meses[$mesAnterior] ?? 0),
    ];
}

function formatearComparativaMensual(array $v): string
{
    $act = (int) ($v['actual'] ?? 0);
    $ant = (int) ($v['anterior'] ?? 0);
    if ($ant <= 0) {
        return number_format($act) . ' este mes';
    }
    $diff = (($act - $ant) / $ant) * 100;
    $signo = $diff >= 0 ? '+' : '';
    return number_format($act) . ' (' . $signo . number_format($diff, 1) . '% vs mes ant.)';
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

function resolverRutaPromo(): string
{
    foreach (RUTAS_PROMOS as $ruta) {
        if (is_file($ruta)) {
            return $ruta;
        }
    }
    return RUTAS_PROMOS[0];
}

function limpiarNombreMedia(string $raw, string $fallback): string
{
    $limpio = trim(preg_replace('/[\x00-\x1F\x7F]+/u', '', $raw) ?? '');
    if ($limpio === '') {
        return $fallback;
    }
    if (function_exists('mb_substr')) {
        return mb_substr($limpio, 0, 48, 'UTF-8');
    }
    return substr($limpio, 0, 48);
}

function cargarPromocionesYDirectorio(): array
{
    $rutaActiva = resolverRutaPromo();
    $rawData = leerJsonSeguro($rutaActiva, ['directorio' => [], 'promociones' => [], 'ads' => []]);
    $directorioLimpio = [];

    if (is_array($rawData['directorio'] ?? null)) {
        foreach ($rawData['directorio'] as $item) {
            if (!is_array($item)) {
                continue;
            }
            $nom = trim((string) ($item['nombre'] ?? ''));
            $cat = trim((string) ($item['categoria'] ?? ''));
            $dir = trim((string) ($item['direccion'] ?? ''));
            $tel = trim((string) ($item['telefono'] ?? ''));
            $url = trim((string) ($item['enlace'] ?? ''));
        if ($nom === '' && $cat === '' && $dir === '' && $tel === '' && $url === '') {
            continue;
        }
        $directorioLimpio[] = [
            'nombre' => $nom !== '' ? $nom : 'Aliado local',
            'categoria' => $cat,
            'direccion' => $dir,
            'telefono' => $tel,
            'enlace' => $url,
        ];
    }
}

$promosLimpia = [];
$fuentesPromos = [];
if (is_array($rawData['promociones'] ?? null)) {
    foreach ($rawData['promociones'] as $p) {
        if (is_array($p)) {
            $fuentesPromos[] = $p;
        }
    }
}
if (is_array($rawData['ads'] ?? null)) {
    foreach ($rawData['ads'] as $ad) {
        if (is_array($ad)) {
            $fuentesPromos[] = $ad;
        }
    }
}

$nombresImagenBase = is_array($rawData['nombres_imagenes'] ?? null) ? $rawData['nombres_imagenes'] : [];
$nombresVideoBase = is_array($rawData['nombres_videos'] ?? null) ? $rawData['nombres_videos'] : [];

foreach ($fuentesPromos as $p) {
    $ins = trim((string) ($p['insignia'] ?? $p['etiqueta'] ?? ''));
    $sub = trim((string) ($p['subtitulo'] ?? ''));
    $tit = trim((string) ($p['titulo'] ?? ''));
    $txt = trim((string) ($p['texto'] ?? $p['descripcion'] ?? ''));
    $url = trim((string) ($p['url'] ?? $p['enlace'] ?? ''));
    $cta = trim((string) ($p['boton'] ?? $p['cta'] ?? ''));

    $titulosImg = is_array($p['nombres_imagenes'] ?? null) ? $p['nombres_imagenes'] : (is_array($p['titulos_imagenes'] ?? null) ? $p['titulos_imagenes'] : $nombresImagenBase);
    $imgs = [];
    if (is_array($p['imagenes'] ?? null)) {
        foreach ($p['imagenes'] as $idx => $im) {
            if (is_array($im)) {
                $srcIm = trim((string) ($im['src'] ?? $im['url'] ?? $im['imagen'] ?? ''));
                $nomIm = limpiarNombreMedia((string) ($im['nombre'] ?? $im['titulo'] ?? $im['alt'] ?? ($titulosImg[$idx] ?? '')), 'Imagen ' . ($idx + 1));
                if ($srcIm !== '') {
                    $imgs[] = ['src' => $srcIm, 'nombre' => $nomIm];
                }
            } elseif (is_string($im) && trim($im) !== '') {
                $srcIm = trim($im);
                $nomIm = limpiarNombreMedia((string) ($titulosImg[$idx] ?? ($tit !== '' ? $tit . ' #' . ($idx + 1) : '')), 'Imagen ' . ($idx + 1));
                $imgs[] = ['src' => $srcIm, 'nombre' => $nomIm];
            }
        }
    }
    $imgSingle = trim((string) ($p['imagen'] ?? ''));
    if ($imgSingle !== '') {
        $existeSingle = false;
        foreach ($imgs as $ex) {
            if (($ex['src'] ?? '') === $imgSingle) {
                $existeSingle = true;
                break;
            }
        }
        if (!$existeSingle) {
            $nomSingle = limpiarNombreMedia((string) ($p['nombre_imagen'] ?? $p['titulo_imagen'] ?? ($tit !== '' ? $tit : '')), 'Imagen');
            array_unshift($imgs, ['src' => $imgSingle, 'nombre' => $nomSingle]);
        }
    }

    $titulosVid = is_array($p['nombres_videos'] ?? null) ? $p['nombres_videos'] : $nombresVideoBase;
    $videos = [];
    if (is_array($p['videos'] ?? null)) {
        foreach ($p['videos'] as $vIdx => $vd) {
            if (is_array($vd)) {
                $srcVd = trim((string) ($vd['src'] ?? $vd['url'] ?? $vd['video'] ?? ''));
                $nomVd = limpiarNombreMedia((string) ($vd['nombre'] ?? $vd['titulo'] ?? ($titulosVid[$vIdx] ?? '')), 'Video ' . ($vIdx + 1));
                if ($srcVd !== '') {
                    $videos[] = ['src' => $srcVd, 'nombre' => $nomVd];
                }
            } elseif (is_string($vd) && trim($vd) !== '') {
                $nomVd = limpiarNombreMedia((string) ($titulosVid[$vIdx] ?? ($tit !== '' ? $tit . ' (Video ' . ($vIdx + 1) . ')' : '')), 'Video ' . ($vIdx + 1));
                $videos[] = ['src' => trim($vd), 'nombre' => $nomVd];
            }
        }
    }
    $vidSingle = trim((string) ($p['video'] ?? ''));
    if ($vidSingle !== '') {
        $existeVid = false;
        foreach ($videos as $exV) {
            if (($exV['src'] ?? '') === $vidSingle) {
                $existeVid = true;
                break;
            }
        }
        if (!$existeVid) {
            $nomVidSingle = limpiarNombreMedia((string) ($p['nombre_video'] ?? $p['titulo_video'] ?? ($tit !== '' ? $tit . ' (Video)' : '')), 'Video');
            array_unshift($videos, ['src' => $vidSingle, 'nombre' => $nomVidSingle]);
        }
    }

    $tieneContenido = ($ins !== '' || $sub !== '' || $tit !== '' || $txt !== '' || $url !== '' || !empty($videos) || !empty($imgs));
    if (!$tieneContenido) {
        continue;
    }

    $promosLimpia[] = [
        'insignia' => $ins,
        'subtitulo' => $sub,
        'titulo' => $tit,
        'texto' => $txt,
        'url' => $url,
        'boton' => $cta,
        'imagenes' => $imgs,
        'videos' => $videos,
    ];
}

return [
    'archivo' => basename($rutaActiva),
    'directorio' => $directorioLimpio,
    'promociones' => $promosLimpia,
];
        }
    }

    $promosLimpia = [];
    $fuentesPromos = [];
    if (is_array($rawData['promociones'] ?? null)) {
        foreach ($rawData['promociones'] as $p) {
            if (is_array($p)) {
                $fuentesPromos[] = $p;
            }
        }
    }
    if (is_array($rawData['ads'] ?? null)) {
        foreach ($rawData['ads'] as $ad) {
            if (is_array($ad)) {
                $fuentesPromos[] = $ad;
            }
        }
    }

    $nombresImagenBase = is_array($rawData['nombres_imagenes'] ?? null) ? $rawData['nombres_imagenes'] : [];
    $nombresVideoBase = is_array($rawData['nombres_videos'] ?? null) ? $rawData['nombres_videos'] : [];

    foreach ($fuentesPromos as $p) {
        $ins = trim((string) ($p['insignia'] ?? $p['etiqueta'] ?? ''));
        $sub = trim((string) ($p['subtitulo'] ?? ''));
        $tit = trim((string) ($p['titulo'] ?? ''));
        $txt = trim((string) ($p['texto'] ?? $p['descripcion'] ?? ''));
        $url = trim((string) ($p['url'] ?? $p['enlace'] ?? ''));
        $cta = trim((string) ($p['boton'] ?? $p['cta'] ?? ''));

        $titulosImg = is_array($p['nombres_imagenes'] ?? null) ? $p['nombres_imagenes'] : (is_array($p['titulos_imagenes'] ?? null) ? $p['titulos_imagenes'] : $nombresImagenBase);
        $imgs = [];
        if (is_array($p['imagenes'] ?? null)) {
            foreach ($p['imagenes'] as $idx => $im) {
                if (is_array($im)) {
                    $srcIm = trim((string) ($im['src'] ?? $im['url'] ?? $im['imagen'] ?? ''));
                    $nomIm = limpiarNombreMedia((string) ($im['nombre'] ?? $im['titulo'] ?? $im['alt'] ?? ($titulosImg[$idx] ?? '')), 'Imagen ' . ($idx + 1));
                    if ($srcIm !== '') {
                        $imgs[] = ['src' => $srcIm, 'nombre' => $nomIm];
                    }
                } elseif (is_string($im) && trim($im) !== '') {
                    $srcIm = trim($im);
                    $nomIm = limpiarNombreMedia((string) ($titulosImg[$idx] ?? ($tit !== '' ? $tit . ' #' . ($idx + 1) : '')), 'Imagen ' . ($idx + 1));
                    $imgs[] = ['src' => $srcIm, 'nombre' => $nomIm];
                }
            }
        }
        $imgSingle = trim((string) ($p['imagen'] ?? ''));
        if ($imgSingle !== '') {
            $existeSingle = false;
            foreach ($imgs as $ex) {
                if (($ex['src'] ?? '') === $imgSingle) {
                    $existeSingle = true;
                    break;
                }
            }
            if (!$existeSingle) {
                $nomSingle = limpiarNombreMedia((string) ($p['nombre_imagen'] ?? $p['titulo_imagen'] ?? ($tit !== '' ? $tit : '')), 'Imagen');
                array_unshift($imgs, ['src' => $imgSingle, 'nombre' => $nomSingle]);
            }
        }

        $titulosVid = is_array($p['nombres_videos'] ?? null) ? $p['nombres_videos'] : $nombresVideoBase;
        $videos = [];
        if (is_array($p['videos'] ?? null)) {
            foreach ($p['videos'] as $vIdx => $vd) {
                if (is_array($vd)) {
                    $srcVd = trim((string) ($vd['src'] ?? $vd['url'] ?? $vd['video'] ?? ''));
                    $nomVd = limpiarNombreMedia((string) ($vd['nombre'] ?? $vd['titulo'] ?? ($titulosVid[$vIdx] ?? '')), 'Video ' . ($vIdx + 1));
                    if ($srcVd !== '') {
                        $videos[] = ['src' => $srcVd, 'nombre' => $nomVd];
                    }
                } elseif (is_string($vd) && trim($vd) !== '') {
                    $nomVd = limpiarNombreMedia((string) ($titulosVid[$vIdx] ?? ($tit !== '' ? $tit . ' (Video ' . ($vIdx + 1) . ')' : '')), 'Video ' . ($vIdx + 1));
                    $videos[] = ['src' => trim($vd), 'nombre' => $nomVd];
                }
            }
        }
        $vidSingle = trim((string) ($p['video'] ?? ''));
        if ($vidSingle !== '') {
            $existeVid = false;
            foreach ($videos as $exV) {
                if (($exV['src'] ?? '') === $vidSingle) {
                    $existeVid = true;
                    break;
                }
            }
            if (!$existeVid) {
                $nomVidSingle = limpiarNombreMedia((string) ($p['nombre_video'] ?? $p['titulo_video'] ?? ($tit !== '' ? $tit . ' (Video)' : '')), 'Video');
                array_unshift($videos, ['src' => $vidSingle, 'nombre' => $nomVidSingle]);
            }
        }

        $tieneContenido = ($ins !== '' || $sub !== '' || $tit !== '' || $txt !== '' || $url !== '' || !empty($videos) || !empty($imgs));
        if (!$tieneContenido) {
            continue;
        }

        $promosLimpia[] = [
            'insignia' => $ins,
            'subtitulo' => $sub,
            'titulo' => $tit,
            'texto' => $txt,
            'url' => $url,
            'boton' => $cta,
            'imagenes' => $imgs,
            'videos' => $videos,
        ];
    }

    return [
        'archivo' => basename($rutaActiva),
        'directorio' => $directorioLimpio,
        'promociones' => $promosLimpia,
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
        'actualizado_en' => $now,
        'rev' => 1,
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

function agregarHistorial(array &$sala, string $texto): void
{
    if (!is_array($sala['historial'] ?? null)) {
        $sala['historial'] = [];
    }
    $sala['historial'][] = $texto;
    if (count($sala['historial']) > 30) {
        $sala['historial'] = array_slice($sala['historial'], -30);
    }
    $sala['actualizado_en'] = time();
    $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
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

function avanzarRelojInfinito(array &$sala): void
{
    if (($sala['juego'] ?? 'triqui') !== 'triqui') {
        return;
    }
    if (($sala['modo'] ?? 'clasico') !== 'infinito') {
        $sala['ultimo_tick'] = time();
        return;
    }
    if (!empty($sala['ganador']) || !empty($sala['empate'])) {
        $sala['ultimo_tick'] = time();
        return;
    }
    $now = time();
    $prev = (int) ($sala['ultimo_tick'] ?? $now);
    $delta = max(0, min(60, $now - $prev));
    $sala['ultimo_tick'] = $now;
    if ($delta <= 0) {
        return;
    }
    $turno = ($sala['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
    if ($turno === 'J1') {
        $sala['reloj_x'] = max(0, (int) ($sala['reloj_x'] ?? 120) - $delta);
        if ($sala['reloj_x'] <= 0) {
            $sala['ganador'] = '0';
            $sala['mensaje_final'] = 'Se agotó el reloj de X. Gana ' . ($sala['triqui_ap2'] ?? 'Jugador 2') . ' (0).';
            $sala['puntos_o'] = (int) ($sala['puntos_o'] ?? 0) + 1;
            agregarHistorial($sala, $sala['mensaje_final']);
        }
    } else {
        $sala['reloj_o'] = max(0, (int) ($sala['reloj_o'] ?? 120) - $delta);
        if ($sala['reloj_o'] <= 0) {
            $sala['ganador'] = 'X';
            $sala['mensaje_final'] = 'Se agotó el reloj de 0. Gana ' . ($sala['triqui_ap1'] ?? 'Jugador 1') . ' (X).';
            $sala['puntos_x'] = (int) ($sala['puntos_x'] ?? 0) + 1;
            agregarHistorial($sala, $sala['mensaje_final']);
        }
    }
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
        $mejor = -1000;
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
    $peor = 1000;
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
    $mejorPuntaje = -10000;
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
    $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
    $sala['actualizado_en'] = time();
    $chk = verificarTriquiTablero($sala['marcas']);
    if (($chk['ganador'] ?? '') !== '') {
        resolverFinTriqui($sala, (string) $chk['ganador'], false, $chk['linea'] ?? []);
    } elseif (!empty($chk['empate'])) {
        resolverFinTriqui($sala, '', true, []);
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

function ajEsBlanca(string $p): bool { return $p !== '' && strtoupper($p) === $p; }
function ajEsNegra(string $p): bool { return $p !== '' && strtolower($p) === $p; }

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
            if ($p === '') continue;
            if ($atacBlanco && !ajEsBlanca($p)) continue;
            if (!$atacBlanco && !ajEsNegra($p)) continue;
            $tipo = strtoupper($p);
            $dr = $tr - $r;
            $dc = $tc - $c;
            $adr = abs($dr);
            $adc = abs($dc);
            if ($tipo === 'P') {
                $dir = $atacBlanco ? -1 : 1;
                if ($dr === $dir && $adc === 1) return true;
            } elseif ($tipo === 'N') {
                if (($adr === 2 && $adc === 1) || ($adr === 1 && $adc === 2)) return true;
            } elseif ($tipo === 'B') {
                if ($adr === $adc && $adr > 0 && ajCaminoLibre($b, $r, $c, $tr, $tc)) return true;
            } elseif ($tipo === 'R') {
                if (($dr === 0 || $dc === 0) && ($adr + $adc) > 0 && ajCaminoLibre($b, $r, $c, $tr, $tc)) return true;
            } elseif ($tipo === 'Q') {
                if (($dr === 0 || $dc === 0 || $adr === $adc) && ($adr + $adc) > 0 && ajCaminoLibre($b, $r, $c, $tr, $tc)) return true;
            } elseif ($tipo === 'K') {
                if ($adr <= 1 && $adc <= 1 && ($adr + $adc) > 0) return true;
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
    if ($pos === null) return false;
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
        if ($blanca && $r2 === 0) $copia[$r2][$c2] = 'Q';
        elseif (!$blanca && $r2 === 7) $copia[$r2][$c2] = 'q';
    }
    return $copia;
}

function ajMovimientoLegal(array $b, string $bando, int $r1, int $c1, int $r2, int $c2, array $derechos): bool
{
    if ($r1 < 0 || $r1 > 7 || $c1 < 0 || $c1 > 7 || $r2 < 0 || $r2 > 7 || $c2 < 0 || $c2 > 7) return false;
    if ($r1 === $r2 && $c1 === $c2) return false;
    $p = (string) ($b[$r1][$c1] ?? '');
    if ($p === '') return false;
    $blanca = ajEsBlanca($p);
    if (($bando === 'W') !== $blanca) return false;
    $dest = (string) ($b[$r2][$c2] ?? '');
    if ($dest !== '' && ajEsBlanca($dest) === $blanca) return false;

    $tipo = strtoupper($p);
    $dr = $r2 - $r1;
    $dc = $c2 - $c1;
    $adr = abs($dr);
    $adc = abs($dc);
    $ok = false;

    if ($tipo === 'P') {
        $dir = $blanca ? -1 : 1;
        $inicio = $blanca ? 6 : 1;
        if ($dc === 0 && $dr === $dir && $dest === '') $ok = true;
        elseif ($dc === 0 && $r1 === $inicio && $dr === 2 * $dir && $dest === '' && ($b[$r1 + $dir][$c1] ?? '') === '') $ok = true;
        elseif ($adc === 1 && $dr === $dir && $dest !== '') $ok = true;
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
                if ($c2 === 6 && !empty($derechos['WK']) && ($b[7][5] ?? '') === '' && ($b[7][6] ?? '') === '' && ($b[7][7] ?? '') === 'R' && !ajCasillaAtacada($b, 7, 5, $rival) && !ajCasillaAtacada($b, 7, 6, $rival)) $ok = true;
                if ($c2 === 2 && !empty($derechos['WQ']) && ($b[7][1] ?? '') === '' && ($b[7][2] ?? '') === '' && ($b[7][3] ?? '') === '' && ($b[7][0] ?? '') === 'R' && !ajCasillaAtacada($b, 7, 3, $rival) && !ajCasillaAtacada($b, 7, 2, $rival)) $ok = true;
            } elseif (!$blanca && $r1 === 0 && $c1 === 4) {
                if ($c2 === 6 && !empty($derechos['BK']) && ($b[0][5] ?? '') === '' && ($b[0][6] ?? '') === '' && ($b[0][7] ?? '') === 'r' && !ajCasillaAtacada($b, 0, 5, $rival) && !ajCasillaAtacada($b, 0, 6, $rival)) $ok = true;
                if ($c2 === 2 && !empty($derechos['BQ']) && ($b[0][1] ?? '') === '' && ($b[0][2] ?? '') === '' && ($b[0][3] ?? '') === '' && ($b[0][0] ?? '') === 'r' && !ajCasillaAtacada($b, 0, 3, $rival) && !ajCasillaAtacada($b, 0, 2, $rival)) $ok = true;
            }
        }
    }
    if (!$ok) return false;
    $sig = ajSimularPaso($b, $r1, $c1, $r2, $c2);
    return !ajReyEnJaque($sig, $bando);
}

function ajTodosMovimientosLegales(array $b, string $bando, array $derechos): array
{
    $movs = [];
    for ($r1 = 0; $r1 < 8; $r1++) {
        for ($c1 = 0; $c1 < 8; $c1++) {
            $p = (string) ($b[$r1][$c1] ?? '');
            if ($p === '' || (($bando === 'W') !== ajEsBlanca($p))) continue;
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
            if ($p === '') continue;
            $v = ajValorPieza($p);
            $score += (ajEsBlanca($p) === ($bandoIa === 'W')) ? $v : -$v;
        }
    }
    return $score;
}

function ajElegirMovimientoIa(array $b, string $bandoIa, array $derechos): ?array
{
    $legales = ajTodosMovimientosLegales($b, $bandoIa, $derechos);
    if (empty($legales)) return null;
    $rival = $bandoIa === 'W' ? 'B' : 'W';
    $mejorMov = $legales[0];
    $mejorVal = -999999;
    foreach ($legales as $m) {
        $captura = (string) ($b[$m['r2']][$m['c2']] ?? '');
        $sig = ajSimularPaso($b, $m['r1'], $m['c1'], $m['r2'], $m['c2']);
        $val = ajEvaluarTablero($sig, $bandoIa);
        if ($captura !== '') $val += ajValorPieza($captura);
        if (ajReyEnJaque($sig, $rival)) {
            $val += 140;
            if (empty(ajTodosMovimientosLegales($sig, $rival, $derechos))) {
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
    $out['ahorcado']['display'] = construirDisplayAhorcado((string) ($ah['palabra'] ?? ''), is_array($ah['letras'] ?? null) ? $ah['letras'] : []);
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
    $ajIa = ($aj['modo'] ?? '1v1') === 'ia';
    $bandoHumano = ($ajAbre === 'J2') ? 'B' : 'W';
    $bandoIa = ($ajAbre === 'J2') ? 'W' : 'B';
    $puedeMoverAj = false;
    if (empty($aj['fin_estado'])) {
        if ($ajIa) {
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
    if (ajReyEnJaque($ajTab, 'W')) $enJaqueBando = 'W';
    elseif (ajReyEnJaque($ajTab, 'B')) $enJaqueBando = 'B';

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

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$esAjax) {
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
        $codCreado = '';
        modificarJsonBloqueado(RUTA_SALAS, [], static function (array $salas) use ($uidAct, $apodoAct, $juegoIni, $modoIni, &$codCreado): array {
            limpiarSalasInactivas($salas);
            $codNuevo = '';
            for ($i = 0; $i < 25; $i++) {
                $cand = generarCodigoSala();
                if (!isset($salas[$cand])) {
                    $codNuevo = $cand;
                    break;
                }
            }
            if ($codNuevo === '') {
                $codNuevo = generarCodigoSala() . random_int(1, 9);
            }
            $salas[$codNuevo] = crearEstadoSala($codNuevo, $uidAct, $apodoAct, $juegoIni, $modoIni);
            $codCreado = $codNuevo;
            return $salas;
        });
        header('Location: ?sala=' . urlencode($codCreado));
        exit;
    }

    if ($accion === 'entrar_codigo') {
        $codIng = normalizarCodigoSala((string) ($_POST['codigo_ingreso'] ?? ''));
        $existe = false;
        modificarJsonBloqueado(RUTA_SALAS, [], static function (array $salas) use ($codIng, $uidAct, $apodoAct, &$existe): array {
            limpiarSalasInactivas($salas);
            if ($codIng !== '' && isset($salas[$codIng])) {
                $existe = true;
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
            }
            return $salas;
        });
        if (!$existe) {
            $errorMsg = 'No existe ninguna sala con ese código.';
            $codigoSala = '';
        } else {
            header('Location: ?sala=' . urlencode($codIng));
            exit;
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && $esAjax) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $accion = (string) ($_POST['accion'] ?? '');
    $uidAct = limpiarUid((string) ($_POST['uid'] ?? '')) ?: $serverUid;
    $apodoAct = normalizarApodo((string) ($_POST['apodo'] ?? 'Jugador'));

    $errorJson = null;
    $salaResult = null;

    modificarJsonBloqueado(RUTA_SALAS, [], static function (array $salas) use ($codigoSala, $accion, $uidAct, $apodoAct, &$errorJson, &$salaResult): array {
        limpiarSalasInactivas($salas);
        if ($codigoSala === '' || !isset($salas[$codigoSala])) {
            $errorJson = 'La sala no existe o expiró.';
            return $salas;
        }
        $sala = &$salas[$codigoSala];
        avanzarRelojInfinito($sala);

        if ($accion === 'sincronizar_apodo') {
            if (($sala['j1_uid'] ?? '') === $uidAct) $sala['triqui_ap1'] = $apodoAct;
            elseif (($sala['j2_uid'] ?? '') === $uidAct) $sala['triqui_ap2'] = $apodoAct;
            $sala['actualizado_en'] = time();
            $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
        } elseif ($accion === 'cambiar_juego') {
            $nuevoJuego = (string) ($_POST['juego'] ?? 'triqui');
            if (!array_key_exists($nuevoJuego, NOMBRES_JUEGO)) {
                $errorJson = 'Juego no válido.';
                return $salas;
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
            agregarHistorial($sala, $apodoAct . ' cambió el juego a ' . NOMBRES_JUEGO[$nuevoJuego] . '.');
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
                if (in_array($sala['triqui_ap2'] ?? '', ['IA (Normal)', 'IA (Difícil)', 'IA'], true)) {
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
            $sala['actualizado_en'] = time();
            $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
        } elseif ($accion === 'jugar_triqui') {
            if (!empty($sala['ganador']) || !empty($sala['empate'])) {
                $errorJson = 'La ronda ya terminó. Pulsa "Siguiente ronda".';
                return $salas;
            }
            $celda = (int) ($_POST['celda'] ?? -1);
            if ($celda < 0 || $celda > 8 || ($sala['marcas'][$celda] ?? '') !== '') {
                $errorJson = 'Casilla inválida o ya ocupada.';
                return $salas;
            }
            $modo = (string) ($sala['modo'] ?? 'clasico');
            $turno = ($sala['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';

            if ($modo === 'ia') {
                if ($turno !== 'J1') {
                    $errorJson = 'Es el turno de la IA.';
                    return $salas;
                }
                if (empty($sala['j1_uid'])) $sala['j1_uid'] = $uidAct;
                $sala['triqui_ap1'] = $apodoAct;
                $sala['marcas'][$celda] = 'X';
                $sala['turno'] = 'J2';
                $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
                $sala['actualizado_en'] = time();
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
                        $errorJson = 'El turno de X pertenece a ' . ($sala['triqui_ap1'] ?? 'Jugador 1') . '.';
                        return $salas;
                    }
                    $sala['j1_uid'] = $uidAct;
                    $sala['triqui_ap1'] = $apodoAct;
                    $sala['marcas'][$celda] = 'X';
                    $sala['turno'] = 'J2';
                } else {
                    if ($uidAct === ($sala['j1_uid'] ?? '') && ($sala['j2_uid'] ?? '') === '') {
                        $errorJson = 'No puedes jugar por el puesto de 0 desde el mismo jugador.';
                        return $salas;
                    }
                    if (!empty($sala['j2_uid']) && $sala['j2_uid'] !== $uidAct) {
                        $errorJson = 'El turno de 0 pertenece a ' . ($sala['triqui_ap2'] ?? 'Jugador 2') . '.';
                        return $salas;
                    }
                    $sala['j2_uid'] = $uidAct;
                    $sala['triqui_ap2'] = $apodoAct;
                    $sala['marcas'][$celda] = '0';
                    $sala['turno'] = 'J1';
                }
                $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
                $sala['ultimo_tick'] = time();
                $sala['actualizado_en'] = time();
                $chk = verificarTriquiTablero($sala['marcas']);
                if (($chk['ganador'] ?? '') !== '') {
                    resolverFinTriqui($sala, (string) $chk['ganador'], false, $chk['linea'] ?? []);
                } elseif (!empty($chk['empate'])) {
                    resolverFinTriqui($sala, '', true, []);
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
            $lenOk = function_exists('mb_strlen')
                ? (mb_strlen(str_replace(' ', '', $pal), 'UTF-8') >= 3 && mb_strlen($pal, 'UTF-8') <= 24)
                : (strlen(str_replace(' ', '', $pal)) >= 3 && strlen($pal) <= 24);
            if (!$lenOk) {
                $errorJson = 'La palabra debe tener entre 3 y 24 letras.';
                return $salas;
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
                $errorJson = 'No hay una ronda activa de Ahorcado.';
                return $salas;
            }
            if (($ah['autor_uid'] ?? '') === $uidAct && ($ah['autor'] ?? '') !== 'IA') {
                $errorJson = 'Quien propuso la palabra no adivina su propia palabra.';
                return $salas;
            }
            $let = str_replace(' ', '', normalizarPalabraAhorcado((string) ($_POST['letra'] ?? '')));
            if ($let === '') {
                $errorJson = 'Letra inválida.';
                return $salas;
            }
            $let = function_exists('mb_substr') ? mb_substr($let, 0, 1, 'UTF-8') : substr($let, 0, 1);
            $letras = is_array($ah['letras'] ?? null) ? $ah['letras'] : [];
            if (in_array($let, $letras, true)) {
                $errorJson = 'Esa letra ya fue probada.';
                return $salas;
            }
            $letras[] = $let;
            $ah['letras'] = $letras;
            $pal = (string) ($ah['palabra'] ?? '');
            if (strpos($pal, $let) === false) {
                $ah['errores'] = (int) ($ah['errores'] ?? 0) + 1;
            }
            $disp = construirDisplayAhorcado($pal, $letras);
            if (!in_array('_', $disp, true)) {
                $ah['estado'] = 'gano';
                $ah['ganador'] = $apodoAct;
                sumarPuntosRanking($uidAct, $apodoAct, 12, true);
                agregarHistorial($sala, $apodoAct . ' adivinó la palabra ' . $pal . ' en Ahorcado.');
            } elseif ((int) ($ah['errores'] ?? 0) >= 6) {
                $ah['estado'] = 'perdio';
                agregarHistorial($sala, 'Ahorcado terminado sin descubrir "' . $pal . '".');
            } else {
                $sala['actualizado_en'] = time();
                $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
            }
        } elseif ($accion === 'ppt_set_modo') {
            $sub = ((string) ($_POST['submodo'] ?? 'clasico')) === 'ia' ? 'ia' : 'clasico';
            $sala['ppt']['ia_activa'] = ($sub === 'ia');
            $sala['ppt']['ap2'] = ($sub === 'ia') ? 'IA' : 'Jugador 2';
            $sala['ppt']['j1_jugada'] = '';
            $sala['ppt']['j2_jugada'] = '';
            $sala['ppt']['resultado'] = '';
            $sala['actualizado_en'] = time();
            $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
        } elseif ($accion === 'ppt_elegir') {
            $jug = strtolower(trim((string) ($_POST['jugada'] ?? '')));
            if (!in_array($jug, ['piedra', 'papel', 'tijera'], true)) {
                $errorJson = 'Jugada inválida.';
                return $salas;
            }
            $ppt = &$sala['ppt'];
            if (!empty($ppt['resultado'])) {
                $errorJson = 'La ronda ya terminó. Pulsa "Siguiente ronda".';
                return $salas;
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
                    $errorJson = 'Ambos puestos de PPT están ocupados.';
                    return $salas;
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
                $sala['actualizado_en'] = time();
                $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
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
            $sala['actualizado_en'] = time();
            $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
        } elseif ($accion === 'dados_set_modo') {
            $sub = ((string) ($_POST['submodo'] ?? 'clasico')) === 'ia' ? 'ia' : 'clasico';
            $sala['dados']['ia_activa'] = ($sub === 'ia');
            $sala['dados']['ap2'] = ($sub === 'ia') ? 'IA' : 'Jugador 2';
            $sala['dados']['tirada1'] = 0;
            $sala['dados']['tirada2'] = 0;
            $sala['dados']['resultado'] = '';
            $sala['dados']['turno'] = ($sala['dados']['quien_abre'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
            $sala['actualizado_en'] = time();
            $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
        } elseif ($accion === 'dados_tirar') {
            $d = &$sala['dados'];
            if (!empty($d['resultado'])) {
                $errorJson = 'La ronda ya terminó. Pulsa "Siguiente ronda".';
                return $salas;
            }
            $ia = !empty($d['ia_activa']);
            $turno = ($d['turno'] ?? 'J1') === 'J2' ? 'J2' : 'J1';
            if ($turno === 'J1') {
                if (!empty($d['j1_uid']) && $d['j1_uid'] !== $uidAct) {
                    $errorJson = 'Es el turno de ' . ($d['ap1'] ?? 'Jugador 1') . '.';
                    return $salas;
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
                    $errorJson = 'En modo Vs IA la IA tira su turno automáticamente.';
                    return $salas;
                }
                if ($uidAct === ($d['j1_uid'] ?? '') && ($d['j2_uid'] ?? '') === '') {
                    $errorJson = 'No puedes tirar por el segundo jugador.';
                    return $salas;
                }
                if (!empty($d['j2_uid']) && $d['j2_uid'] !== $uidAct) {
                    $errorJson = 'Es el turno de ' . ($d['ap2'] ?? 'Jugador 2') . '.';
                    return $salas;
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
                    $d['resultado'] = 'Gana ' . $n1 . ' (' . $t1 . ' VS ' . $t2 . ').';
                    if (!empty($d['j1_uid'])) {
                        sumarPuntosRanking((string) $d['j1_uid'], $n1, 10, true);
                    }
                } else {
                    $d['p2'] = (int) ($d['p2'] ?? 0) + 1;
                    $d['resultado'] = 'Gana ' . $n2 . ' (' . $t2 . ' VS ' . $t1 . ').';
                    if (!$ia && !empty($d['j2_uid'])) {
                        sumarPuntosRanking((string) $d['j2_uid'], $n2, 10, true);
                    }
                }
                agregarHistorial($sala, 'Dados Ronda ' . ($d['ronda'] ?? 1) . ': ' . $d['resultado']);
            } else {
                $sala['actualizado_en'] = time();
                $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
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
                agregarHistorial($sala, 'Dados Ronda ' . $d['ronda'] . ': abre IA con ' . ($iaA + $iaB) . '.');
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
            $sala['actualizado_en'] = time();
            $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
        } elseif ($accion === 'sopa_set_modo') {
            $sub = ((string) ($_POST['submodo'] ?? 'solo')) === 'multi' ? 'multi' : 'solo';
            $sala['sopa']['modo'] = $sub;
            if ($sub === 'multi' && empty($sala['sopa']['jugadores'])) {
                $sala['sopa']['jugadores'] = [['uid' => $uidAct, 'apodo' => $apodoAct]];
                $sala['sopa']['turno_idx'] = 0;
            }
            $sala['actualizado_en'] = time();
            $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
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
                $sala['actualizado_en'] = time();
                $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
            }
        } elseif ($accion === 'sopa_pasar_turno') {
            $jugs = is_array($sala['sopa']['jugadores'] ?? null) ? $sala['sopa']['jugadores'] : [];
            if (!empty($jugs)) {
                $sala['sopa']['turno_idx'] = ((int) ($sala['sopa']['turno_idx'] ?? 0) + 1) % count($jugs);
            }
            $sala['actualizado_en'] = time();
            $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
        } elseif ($accion === 'sopa_marcar_palabra') {
            $pal = strtoupper(trim((string) ($_POST['palabra'] ?? '')));
            if (!in_array($pal, SOPA_PALABRAS, true)) {
                $errorJson = 'Palabra no válida para este tablero.';
                return $salas;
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
                agregarHistorial($sala, $apodoAct . ' encontró ' . $pal . ' en Sopa de Letras.');
            } else {
                $sala['actualizado_en'] = time();
                $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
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
                reiniciarPartidaAjedrez($sala, false);
            }
            agregarHistorial($sala, $apodoAct . ' configuró Ajedrez en modo ' . ($sub === 'ia' ? 'Vs IA' : '1 vs 1') . '.');
        } elseif ($accion === 'ajedrez_reiniciar') {
            reiniciarPartidaAjedrez($sala, true);
            $quienAbreTxt = (($sala['ajedrez']['quien_abre'] ?? 'J1') === 'J2') ? ($sala['ajedrez']['ap2'] ?? 'Jugador 2') : ($sala['ajedrez']['ap1'] ?? 'Jugador 1');
            agregarHistorial($sala, 'Nueva partida de Ajedrez #' . $sala['ajedrez']['partidas'] . '. Abre ' . $quienAbreTxt . '.');
        } elseif ($accion === 'ajedrez_movimiento') {
            $aj = &$sala['ajedrez'];
            if (!empty($aj['fin_estado'])) {
                $errorJson = 'La partida ya finalizó. Pulsa "Reiniciar partida".';
                return $salas;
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
                    $errorJson = 'No corresponde movimiento de la IA en este momento.';
                    return $salas;
                }
                $mov = ajElegirMovimientoIa($tab, $bandoIa, $der);
                if ($mov === null) {
                    $aj['fin_estado'] = ajReyEnJaque($tab, $bandoIa) ? 'jaque_mate' : 'ahogado';
                    $aj['ganador_bando'] = ($aj['fin_estado'] === 'jaque_mate') ? $bandoHumano : '';
                    $sala['actualizado_en'] = time();
                    $sala['rev'] = (int) ($sala['rev'] ?? 0) + 1;
                    return $salas;
                }
                $r1 = $mov['r1']; $c1 = $mov['c1']; $r2 = $mov['r2']; $c2 = $mov['c2'];
            } else {
                if ($esModoIa && $turnoBando !== $bandoHumano) {
                    $errorJson = 'Es el turno de la IA en Ajedrez.';
                    return $salas;
                }
                if (!$esModoIa) {
                    if ($turnoBando === 'W') {
                        if (!empty($aj['j1_uid']) && $aj['j1_uid'] !== $uidAct) {
                            $errorJson = 'El turno de Blancas pertenece a ' . ($aj['ap1'] ?? 'Jugador 1') . '.';
                            return $salas;
                        }
                        $aj['j1_uid'] = $uidAct;
                        $aj['ap1'] = $apodoAct;
                    } else {
                        if ($uidAct === ($aj['j1_uid'] ?? '') && ($aj['j2_uid'] ?? '') === '') {
                            $errorJson = 'No puedes mover ambos bandos desde el mismo jugador.';
                            return $salas;
                        }
                        if (!empty($aj['j2_uid']) && $aj['j2_uid'] !== $uidAct) {
                            $errorJson = 'El turno de Negras pertenece a ' . ($aj['ap2'] ?? 'Jugador 2') . '.';
                            return $salas;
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
                    $errorJson = 'Movimiento ilegal o deja al rey en jaque.';
                    return $salas;
                }
            }

            if (empty($aj['fin_estado'])) {
                $piezaMovida = (string) ($tab[$r1][$c1] ?? '');
                $tipoPieza = strtoupper($piezaMovida);
                if ($tipoPieza === 'K') {
                    if (ajEsBlanca($piezaMovida)) { $der['WK'] = false; $der['WQ'] = false; }
                    else { $der['BK'] = false; $der['BQ'] = false; }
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
                $autorNom = $esIaReq ? 'IA' : $apodoAct;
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
                    $extraJaque = $enJaqueSig ? ' ¡JAQUE!' : '';
                    agregarHistorial($sala, $autorNom . ' movió ' . $notTxt . $extraJaque);
                }
            }
        } elseif ($accion === 'guardar_apuesta') {
            $apTxt = trim(preg_replace('/[\x00-\x1F\x7F]+/u', '', (string) ($_POST['apuesta'] ?? '')) ?? '');
            $sala['apuesta'] = substr($apTxt, 0, 120);
            agregarHistorial($sala, $apTxt !== '' ? ($apodoAct . ' fijó el reto: "' . $sala['apuesta'] . '".') : ($apodoAct . ' limpió el reto de la sala.'));
        } else {
            $errorJson = 'Acción no reconocida.';
            return $salas;
        }

        $salaResult = construirEstadoCliente($sala, $uidAct);
        return $salas;
    });

    if ($errorJson !== null) {
        echo json_encode(['ok' => false, 'error' => $errorJson], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $rankActual = obtenerRankingOrdenado(leerJsonSeguro(RUTA_RANKING, ['semana' => claveSemanaActual(), 'jugadores' => []]));
    echo json_encode([
        'ok' => true,
        'estado' => $salaResult,
        'ranking' => $rankActual,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $esAjax) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    $salas = leerJsonSeguro(RUTA_SALAS, []);
    if ($codigoSala === '' || !isset($salas[$codigoSala])) {
        echo json_encode(['ok' => false, 'error' => 'La sala no existe o expiró.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $sinceRev = isset($_GET['since_rev']) ? (int) $_GET['since_rev'] : -1;
    $sala = $salas[$codigoSala];
    $currentRev = (int) ($sala['rev'] ?? 0);

    if (($sala['juego'] ?? 'triqui') === 'triqui' && ($sala['modo'] ?? 'clasico') === 'infinito' && empty($sala['ganador']) && empty($sala['empate'])) {
        $now = time();
        $prev = (int) ($sala['ultimo_tick'] ?? $now);
        if ($now > $prev) {
            modificarJsonBloqueado(RUTA_SALAS, [], static function (array $all) use ($codigoSala, &$sala, &$currentRev): array {
                if (isset($all[$codigoSala])) {
                    avanzarRelojInfinito($all[$codigoSala]);
                    $sala = $all[$codigoSala];
                    $currentRev = (int) ($sala['rev'] ?? 0);
                }
                return $all;
            });
        }
    }

    if ($sinceRev >= 0 && $currentRev === $sinceRev) {
        echo json_encode([
            'ok' => true,
            'unchanged' => true,
            'rev' => $currentRev,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $rankActual = obtenerRankingOrdenado(leerJsonSeguro(RUTA_RANKING, ['semana' => claveSemanaActual(), 'jugadores' => []]));
    echo json_encode([
        'ok' => true,
        'unchanged' => false,
        'rev' => $currentRev,
        'estado' => construirEstadoCliente($sala, $serverUid),
        'ranking' => $rankActual,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$salas = leerJsonSeguro(RUTA_SALAS, []);
limpiarSalasInactivas($salas);
$salaActual = null;
$estadoInicial = null;
$juegoActivo = 'triqui';

if ($codigoSala !== '' && isset($salas[$codigoSala])) {
    modificarJsonBloqueado(RUTA_SALAS, [], static function (array $all) use ($codigoSala, &$salaActual): array {
        if (isset($all[$codigoSala])) {
            avanzarRelojInfinito($all[$codigoSala]);
            $salaActual = $all[$codigoSala];
        }
        return $all;
    });
    if (is_array($salaActual)) {
        $juegoActivo = (string) ($salaActual['juego'] ?? 'triqui');
        if (!array_key_exists($juegoActivo, NOMBRES_JUEGO)) {
            $juegoActivo = 'triqui';
        }
        $estadoInicial = construirEstadoCliente($salaActual, $serverUid);
    }
}

$top10Semanal = obtenerRankingOrdenado(leerJsonSeguro(RUTA_RANKING, ['semana' => claveSemanaActual(), 'jugadores' => []]));
$vistasMensuales = registrarVistaMensual();
$temaDiario = obtenerTemaDiarioYClima();
$climaInfo = $temaDiario['climaInfo'];
$promoExterna = cargarPromocionesYDirectorio();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Arena Multijugador — Juegos en Tiempo Real</title>
  <style>
    :root {
      --bg-a: #060b16;
      --bg-b: #0c162b;
      --card: rgba(12, 20, 38, 0.88);
      --card-elev: rgba(18, 29, 54, 0.94);
      --line: rgba(148, 163, 184, 0.28);
      --line-strong: rgba(248, 250, 252, 0.22);
      --text: #f8fafc;
      --muted: #cbd5e1;
      --accent: #38bdf8;
      --accent-2: #a855f7;
      --ok: #22c55e;
      --amber: #f59e0b;
      --crimson: #e11d48;
      --danger: #ef4444;
      --juego-halo: rgba(56, 189, 248, 0.14);
      --juego-borde: rgba(56, 189, 248, 0.48);
    }
    body.clima-despejado { --bg-a: #071324; --bg-b: #0e2442; }
    body.clima-soleado { --bg-a: #161224; --bg-b: #281b36; }
    body.clima-bruma { --bg-a: #161124; --bg-b: #27193b; }
    body.clima-noche { --bg-a: #040711; --bg-b: #091124; }
    body.piel-esmeralda { --accent: #10b981; --accent-2: #06b6d4; }
    body.piel-carmin { --accent: #f43f5e; --accent-2: #f59e0b; }
    body.tema-triqui { --juego-halo: rgba(56, 189, 248, 0.14); --juego-borde: rgba(56, 189, 248, 0.5); }
    body.tema-ahorcado { --juego-halo: rgba(245, 158, 11, 0.14); --juego-borde: rgba(245, 158, 11, 0.5); }
    body.tema-ppt { --juego-halo: rgba(168, 85, 247, 0.14); --juego-borde: rgba(168, 85, 247, 0.5); }
    body.tema-dados { --juego-halo: rgba(34, 197, 94, 0.14); --juego-borde: rgba(34, 197, 94, 0.5); }
    body.tema-sopa { --juego-halo: rgba(236, 72, 153, 0.14); --juego-borde: rgba(236, 72, 153, 0.5); }
    body.tema-bloques { --juego-halo: rgba(99, 102, 241, 0.15); --juego-borde: rgba(99, 102, 241, 0.52); }
    body.tema-ajedrez { --juego-halo: rgba(20, 184, 166, 0.14); --juego-borde: rgba(20, 184, 166, 0.5); }
    body.alto-contraste {
      --card: rgba(7, 11, 20, 0.96);
      --card-elev: rgba(13, 20, 36, 0.98);
      --line: rgba(248, 250, 252, 0.44);
      --muted: #e2e8f0;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: "Segoe UI", system-ui, -apple-system, Roboto, sans-serif;
      color: var(--text);
      background-color: var(--bg-a);
      min-height: 100vh;
      overflow-x: hidden;
      font-variant-numeric: tabular-nums;
      -webkit-font-smoothing: antialiased;
      text-rendering: optimizeLegibility;
    }
    #lienzoMundo {
      position: fixed;
      inset: 0;
      width: 100vw;
      height: 100vh;
      z-index: 0;
      pointer-events: none;
      opacity: 1;
    }
    .wrap { position: relative; z-index: 4; max-width: 1180px; margin: 0 auto; padding: 18px 16px 56px; }
    .topbar {
      display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between;
      gap: 12px; background: var(--card); border: 1px solid var(--line);
      border-radius: 16px; padding: 12px 16px; margin-bottom: 16px;
      box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
    }
    .brand-group { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; }
    .brand-title { font-weight: 850; font-size: 1.1rem; letter-spacing: -0.01em; }
    .pill-creator, .pill-tema-dia, .pill-vistas, .pill-mundo, .sync-dot {
      font-size: 0.76rem; padding: 4px 10px; border-radius: 999px;
      border: 1px solid var(--line); background: rgba(10, 17, 32, 0.85); color: #f1f5f9;
      font-weight: 600;
    }
    .pill-mundo { border-color: rgba(56, 189, 248, 0.55); color: #e0f2fe; }
    .sync-dot.reconectando { border-color: rgba(245, 158, 11, 0.7); color: #fef08a; }
    .card {
      position: relative;
      background: var(--card); border: 1px solid var(--juego-borde); border-radius: 18px;
      padding: 18px; margin-bottom: 16px;
      box-shadow: 0 12px 28px rgba(0, 0, 0, 0.38);
      overflow: hidden;
    }
    .card.destello-impacto { animation: destelloVictoria 0.55s ease; }
    @keyframes destelloVictoria {
      0% { box-shadow: 0 0 0 0 rgba(34, 197, 94, 0.6); }
      100% { box-shadow: 0 12px 28px rgba(0, 0, 0, 0.38); }
    }
    .card-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
    h1 { margin: 0 0 4px; font-size: 1.4rem; font-weight: 850; letter-spacing: -0.015em; }
    h2 { margin: 0 0 6px; font-size: 1.14rem; font-weight: 800; }
    .muted { color: var(--muted); font-size: 0.88rem; line-height: 1.4; }
    .row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .subpanel {
      background: var(--card-elev); border: 1px solid var(--line);
      border-radius: 14px; padding: 12px 14px; margin-bottom: 14px;
    }
    .input {
      background: rgba(7, 12, 24, 0.92); color: var(--text); border: 1px solid var(--line);
      border-radius: 10px; padding: 9px 12px; font-size: 0.9rem; outline: none;
      transition: border-color 0.14s ease, box-shadow 0.14s ease;
    }
    .input:focus { border-color: var(--accent); box-shadow: 0 0 0 2px rgba(56, 189, 248, 0.22); }
    .btn {
      border: 1px solid rgba(255, 255, 255, 0.14); border-radius: 10px; padding: 9px 14px;
      font-size: 0.88rem; font-weight: 750; cursor: pointer; color: #fff; text-decoration: none;
      display: inline-flex; align-items: center; gap: 6px; transition: transform 0.1s ease, opacity 0.15s ease, filter 0.14s ease;
    }
    .btn:hover:not(:disabled) { filter: brightness(1.08); }
    .btn:active:not(:disabled) { transform: scale(0.97); }
    .btn:disabled { opacity: 0.42; cursor: not-allowed; }
    .btn-primary { background: linear-gradient(135deg, #0284c7, var(--accent)); color: #05111d; }
    .btn-ok { background: linear-gradient(135deg, #16a34a, #22c55e); color: #04140a; }
    .btn-amber { background: linear-gradient(135deg, #d97706, #f59e0b); color: #1a0f00; }
    .btn-violet { background: linear-gradient(135deg, #7e22ce, #a855f7); }
    .btn-pink { background: linear-gradient(135deg, #db2777, #ec4899); }
    .btn-teal { background: linear-gradient(135deg, #0d9488, #14b8a6); color: #031614; }
    .btn-sec { background: rgba(30, 41, 59, 0.92); border-color: var(--line); color: var(--text); }
    .alert-err {
      background: rgba(153, 27, 27, 0.94); border: 1px solid rgba(248, 113, 113, 0.7);
      color: #fef2f2; padding: 11px 14px; border-radius: 12px; margin-bottom: 14px; font-weight: 700;
    }
    .juegos-pizarra { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 11px; }
    .juego-chip-card {
      background: rgba(9, 15, 29, 0.88); border: 1px solid var(--line); border-radius: 13px;
      padding: 13px; display: flex; flex-direction: column; gap: 6px;
      transition: transform 0.14s ease, border-color 0.14s ease;
    }
    .juego-chip-card:hover { transform: translateY(-2px); border-color: var(--line-strong); }
    .juego-chip-card.c-triqui { border-top: 3px solid #38bdf8; }
    .juego-chip-card.c-ahorcado { border-top: 3px solid #f59e0b; }
    .juego-chip-card.c-ppt { border-top: 3px solid #a855f7; }
    .juego-chip-card.c-dados { border-top: 3px solid #22c55e; }
    .juego-chip-card.c-sopa { border-top: 3px solid #ec4899; }
    .juego-chip-card.c-bloques { border-top: 3px solid #6366f1; }
    .juego-chip-card.c-ajedrez { border-top: 3px solid #14b8a6; }
    .juego-nombre { font-size: 0.98rem; font-weight: 800; color: #f8fafc; }
    .sello-ritmo {
      align-self: flex-start; margin-top: auto; font-size: 0.74rem; font-weight: 700;
      padding: 3px 9px; border-radius: 999px; background: rgba(148, 163, 184, 0.16); color: #e2e8f0;
    }
    .directorio-box { margin-top: 16px; padding-top: 14px; border-top: 1px solid var(--line); }
    .dir-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 11px; margin-top: 10px; }
    .dir-card {
      background: rgba(9, 15, 30, 0.9); border: 1px solid var(--line);
      border-left: 3px solid var(--crimson); border-radius: 12px; padding: 12px 13px;
      display: flex; flex-direction: column; gap: 4px;
    }
    .dir-nombre { font-weight: 850; font-size: 1rem; color: #ffffff; }
    .dir-cat { font-size: 0.76rem; color: #7dd3fc; font-weight: 700; text-transform: lowercase; }
    .dir-dato { font-size: 0.83rem; color: var(--muted); }
    .promo-box { margin-top: 14px; display: flex; flex-direction: column; gap: 12px; }
    .promo-item {
      background: linear-gradient(125deg, rgba(15, 23, 42, 0.94), rgba(24, 34, 58, 0.92));
      border: 1px solid rgba(251, 191, 36, 0.42); border-radius: 15px; padding: 14px 16px;
    }
    .ad-tag {
      display: inline-block; font-size: 0.73rem; font-weight: 850; letter-spacing: 0.04em;
      text-transform: uppercase; padding: 3px 9px; border-radius: 999px;
      background: rgba(251, 191, 36, 0.22); color: #fde047; margin-bottom: 6px;
    }
    .promo-fila { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 14px; }
    .promo-media-grupo { display: flex; flex-wrap: wrap; gap: 10px; align-items: flex-start; }
    .media-tarjeta {
      display: flex; flex-direction: column; align-items: center; gap: 4px;
      background: rgba(7, 12, 24, 0.78); border: 1px solid var(--line);
      border-radius: 11px; padding: 6px; max-width: 164px;
    }
    .media-nombre-encima {
      width: 100%; font-size: 0.74rem; font-weight: 750; color: #f8fafc;
      text-align: center; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
      padding: 1px 4px;
    }
    .promo-img {
      width: 106px; height: 74px; object-fit: cover; border-radius: 8px;
      border: 1px solid rgba(255, 255, 255, 0.24); cursor: zoom-in;
      transition: transform 0.14s ease, border-color 0.14s ease;
    }
    .promo-img:hover { transform: scale(1.03); border-color: #fde047; }
    .promo-vid {
      width: 148px; height: 86px; border-radius: 8px;
      border: 1px solid rgba(255, 255, 255, 0.24); background: #000; cursor: zoom-in;
    }
    .btn-ver-media {
      width: 100%; padding: 3px 6px; font-size: 0.71rem; font-weight: 700;
      border-radius: 6px; border: 1px solid var(--line); background: rgba(30, 41, 59, 0.85);
      color: #e2e8f0; cursor: pointer;
    }
    .btn-ver-media:hover { border-color: var(--accent); color: #ffffff; }
    .grid-main { display: grid; grid-template-columns: minmax(0, 1.55fr) minmax(290px, 1fr); gap: 16px; align-items: start; }
    @media (max-width: 900px) { .grid-main { grid-template-columns: 1fr; } }
    .badge-apertura {
      font-size: 0.78rem; font-weight: 750; padding: 4px 10px; border-radius: 999px;
      background: rgba(56, 189, 248, 0.18); border: 1px solid rgba(56, 189, 248, 0.48); color: #e0f2fe;
    }
    .roles-bar, .relojes-infinito { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 12px; }
    .rol-card, .reloj-bando { background: rgba(10, 17, 32, 0.88); border: 1px solid var(--line); border-radius: 12px; padding: 10px 12px; }
    .rol-card.activo { border-color: var(--accent); box-shadow: 0 0 0 1px var(--accent); }
    .reloj-bando { display: flex; justify-content: space-between; align-items: center; font-weight: 750; }
    .reloj-tiempo { font-size: 1.15rem; color: #7dd3fc; }
    .scoreboard { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 12px; }
    .score-box { background: rgba(10, 17, 32, 0.88); border: 1px solid var(--line); border-radius: 12px; padding: 10px; text-align: center; }
    .score-box.j1 { border-bottom: 3px solid #38bdf8; }
    .score-box.emp { border-bottom: 3px solid #94a3b8; }
    .score-box.j2 { border-bottom: 3px solid #f472b6; }
    .score-box .lbl { font-size: 0.78rem; color: var(--muted); }
    .score-box .val { font-size: 1.45rem; font-weight: 850; margin-top: 2px; }
    .aviso-turno {
      text-align: center; font-weight: 750; padding: 10px 12px; border-radius: 12px;
      background: rgba(24, 35, 58, 0.9); border: 1px solid var(--line); margin-bottom: 12px;
    }
    .banner-estado {
      text-align: center; font-weight: 800; padding: 11px 14px; border-radius: 12px;
      background: rgba(22, 163, 74, 0.24); border: 1px solid rgba(74, 222, 128, 0.65);
      color: #f0fdf4; margin-bottom: 12px;
    }
    .triqui-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; max-width: 360px; margin: 0 auto; }
    .celda-t {
      aspect-ratio: 1 / 1; border-radius: 14px; border: 1px solid var(--line);
      background: rgba(9, 16, 32, 0.94); color: var(--text); font-size: 2.35rem; font-weight: 900;
      cursor: pointer; transition: transform 0.08s ease, border-color 0.12s ease, background 0.12s ease;
    }
    .celda-t:hover:not(:disabled) { border-color: var(--accent); transform: translateY(-1px); }
    .celda-t:disabled { cursor: default; }
    .celda-t.ficha-x { color: #38bdf8; }
    .celda-t.ficha-o { color: #f472b6; }
    .celda-t.ganadora { background: rgba(34, 197, 94, 0.24); border-color: #4ade80; box-shadow: 0 0 18px rgba(74, 222, 128, 0.35); }
    .ahorcado-stage { display: flex; flex-wrap: wrap; gap: 16px; align-items: center; margin-bottom: 12px; }
    .ahorcado-body-part { display: none; stroke: #f8fafc; stroke-width: 3.5; stroke-linecap: round; fill: none; }
    .ahorcado-body-part.visible { display: inline; }
    .amenaza-barra { display: grid; grid-template-columns: repeat(6, 1fr); gap: 5px; margin: 8px 0 10px; max-width: 240px; }
    .amenaza-seg { height: 7px; border-radius: 999px; background: rgba(148, 163, 184, 0.25); }
    .amenaza-seg.activa-leve { background: #f59e0b; }
    .amenaza-seg.activa-alta { background: #ef4444; }
    .palabra-slots { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; align-items: center; }
    .slot-let { width: 30px; height: 36px; border-bottom: 3px solid var(--amber); display: inline-flex; align-items: center; justify-content: center; font-weight: 850; font-size: 1.12rem; }
    .slot-espacio { width: 14px; }
    .letras-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(36px, 1fr)); gap: 6px; }
    .btn-letra { padding: 8px 0; border-radius: 8px; border: 1px solid var(--line); background: rgba(12, 20, 38, 0.92); color: var(--text); font-weight: 750; cursor: pointer; }
    .btn-letra:disabled { opacity: 0.35; cursor: not-allowed; }
    .btn-letra.acierto { background: rgba(34, 197, 94, 0.28); border-color: #4ade80; opacity: 1; }
    .btn-letra.fallo { background: rgba(239, 68, 68, 0.28); border-color: #f87171; }
    .ppt-btns { display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; margin-bottom: 12px; }
    .btn-ppt { padding: 14px 10px; border-radius: 14px; border: 1px solid var(--line); background: rgba(12, 20, 38, 0.92); color: var(--text); font-size: 1rem; font-weight: 800; cursor: pointer; }
    .btn-ppt:hover:not(:disabled) { border-color: var(--accent-2); }
    .btn-ppt:disabled { opacity: 0.42; cursor: not-allowed; }
    .dados-arena { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    .dado-panel { background: rgba(9, 15, 30, 0.88); border: 1px solid var(--line); border-radius: 14px; padding: 12px; text-align: center; }
    .dado-panel.turno-ahora { border-color: #22c55e; box-shadow: 0 0 0 1px #22c55e; }
    .dados-par { display: flex; justify-content: center; gap: 12px; margin: 10px 0; }
    .dado-cubo { width: 58px; height: 58px; border-radius: 12px; background: #f8fafc; color: #0f172a; display: grid; grid-template-columns: repeat(3, 1fr); grid-template-rows: repeat(3, 1fr); padding: 7px; gap: 2px; }
    .pip { width: 10px; height: 10px; border-radius: 50%; background: #0f172a; align-self: center; justify-self: center; }
    .pip.off { opacity: 0; }
    .sopa-layout { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(200px, 0.85fr); gap: 14px; align-items: start; }
    @media (max-width: 780px) { .sopa-layout { grid-template-columns: 1fr; } }
    .sopa-grid { display: grid; grid-template-columns: repeat(14, minmax(0, 1fr)); gap: 3px; touch-action: none; }
    .sopa-celda { aspect-ratio: 1 / 1; border-radius: 6px; border: 1px solid rgba(148, 163, 184, 0.28); background: rgba(10, 17, 32, 0.92); color: #f8fafc; font-weight: 800; font-size: 0.82rem; cursor: pointer; padding: 0; }
    .sopa-celda.seleccionada { background: rgba(236, 72, 153, 0.48); border-color: #f472b6; }
    .sopa-palabras-lista { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .sopa-tag { font-size: 0.78rem; font-weight: 750; padding: 4px 8px; border-radius: 8px; background: rgba(30, 41, 59, 0.88); border: 1px solid var(--line); }
    .sopa-tag.tachada { text-decoration: line-through; opacity: 0.58; background: rgba(34, 197, 94, 0.24); border-color: #4ade80; }
    .bloques-wrap { display: flex; flex-wrap: wrap; gap: 16px; align-items: start; justify-content: center; }
    .bloques-tablero { display: grid; grid-template-columns: repeat(10, 24px); grid-template-rows: repeat(16, 24px); gap: 2px; background: rgba(6, 11, 23, 0.96); padding: 8px; border-radius: 12px; border: 1px solid var(--line); }
    .bloque-celda { width: 24px; height: 24px; border-radius: 4px; background: rgba(30, 41, 59, 0.35); }
    .bloque-celda.c1 { background: #38bdf8; }
    .bloque-celda.c2 { background: #facc15; }
    .bloque-celda.c3 { background: #a855f7; }
    .bloque-celda.c4 { background: #22c55e; }
    .bloque-celda.c5 { background: #f43f5e; }
    .bloques-controles { display: flex; flex-direction: column; gap: 10px; max-width: 210px; }
    .pad-grid { display: grid; grid-template-columns: repeat(3, 46px); gap: 6px; }
    .ajedrez-wrap { display: flex; flex-wrap: wrap; gap: 16px; align-items: start; }
    .ajedrez-tablero { display: grid; grid-template-columns: repeat(8, minmax(0, 1fr)); width: 100%; max-width: 400px; aspect-ratio: 1 / 1; border: 2px solid rgba(148, 163, 184, 0.48); border-radius: 10px; overflow: hidden; }
    .casilla-aj { border: none; padding: 0; font-size: 1.75rem; line-height: 1; display: flex; align-items: center; justify-content: center; cursor: pointer; position: relative; }
    .casilla-aj.clara { background: #cbd5e1; }
    .casilla-aj.oscura { background: #334155; }
    .casilla-aj.pieza-blanca { color: #ffffff; text-shadow: 0 1px 3px rgba(0, 0, 0, 0.85); }
    .casilla-aj.pieza-negra { color: #090d16; }
    .casilla-aj.seleccionada { outline: 3px solid #facc15; outline-offset: -3px; }
    .casilla-aj.destino-valido::after { content: ""; width: 12px; height: 12px; border-radius: 50%; background: rgba(16, 185, 129, 0.85); }
    .casilla-aj.ultimo-mov { box-shadow: inset 0 0 0 3px rgba(56, 189, 248, 0.75); }
    .casilla-aj.en-jaque { background: rgba(239, 68, 68, 0.85) !important; }
    .casilla-aj.bloqueada-turno { cursor: not-allowed; }
    .apuesta-placa { background: rgba(9, 15, 30, 0.88); border: 1px dashed rgba(245, 158, 11, 0.6); border-radius: 12px; padding: 10px 12px; font-weight: 750; color: #fde68a; }
    .rank-list, .hist-list { list-style: none; margin: 10px 0 0; padding: 0; display: flex; flex-direction: column; gap: 7px; }
    .rank-item, .hist-item { display: flex; justify-content: space-between; align-items: center; gap: 10px; background: rgba(9, 15, 30, 0.84); border: 1px solid var(--line); border-radius: 10px; padding: 8px 11px; font-size: 0.86rem; }
    .rank-item.top-1 { border-color: rgba(250, 204, 21, 0.7); }
    .rank-item.top-2 { border-color: rgba(203, 213, 225, 0.6); }
    .rank-item.top-3 { border-color: rgba(217, 119, 6, 0.6); }
    .rank-jugador, .hist-texto { display: inline-flex; align-items: center; gap: 7px; min-width: 0; }
    .rank-metrica { display: inline-flex; align-items: center; gap: 8px; }
    .rank-pts { font-weight: 850; color: #7dd3fc; }
    .badge-juego { font-size: 0.72rem; padding: 2px 7px; border-radius: 999px; background: rgba(148, 163, 184, 0.18); color: #e2e8f0; white-space: nowrap; }
    .lightbox-overlay { position: fixed; inset: 0; background: rgba(2, 6, 23, 0.9); z-index: 60; display: none; align-items: center; justify-content: center; padding: 18px; }
    .lightbox-overlay.abierto { display: flex; }
    .lightbox-caja { position: relative; max-width: 820px; width: 100%; background: #0f172a; border: 1px solid var(--line); border-radius: 16px; padding: 16px; text-align: center; }
    .lightbox-img { max-width: 100%; max-height: 75vh; border-radius: 10px; margin-bottom: 8px; }
    .lightbox-vid { max-width: 100%; max-height: 75vh; width: 100%; border-radius: 10px; margin-bottom: 8px; background: #000; }
    .lightbox-cerrar { position: absolute; top: 10px; right: 10px; width: 34px; height: 34px; border-radius: 999px; border: 1px solid var(--line); background: rgba(15, 23, 42, 0.92); color: #fff; font-weight: 850; cursor: pointer; }
    .toast { position: fixed; bottom: 20px; left: 50%; transform: translateX(-50%) translateY(20px); background: rgba(15, 23, 42, 0.96); color: #f8fafc; border: 1px solid var(--accent); padding: 9px 16px; border-radius: 999px; font-size: 0.86rem; font-weight: 750; opacity: 0; pointer-events: none; transition: opacity 0.18s ease, transform 0.18s ease; z-index: 70; }
    .toast.show { opacity: 1; transform: translateX(-50%) translateY(0); }
  </style>
</head>
<body class="<?= htmlspecialchars($temaDiario['bodyClass'] . ' tema-' . $juegoActivo, ENT_QUOTES, 'UTF-8') ?>">
  <canvas id="lienzoMundo" aria-hidden="true"></canvas>

  <div class="wrap">
    <header class="topbar">
      <div class="brand-group">
        <span class="brand-title">Arena Multijugador</span>
        <span class="pill-creator">Creador: Stiven Cano</span>
        <?php if ($mostrarInicio || !$salaActual): ?>
          <span class="pill-tema-dia"><?= htmlspecialchars($temaDiario['franja'] . ' · ' . $temaDiario['nombre'] . ' · ' . $climaInfo['etiqueta'], ENT_QUOTES, 'UTF-8') ?></span>
        <?php endif; ?>
        <span id="badgeEscenarioMundo" class="pill-mundo">Escenario: Auto</span>
        <span id="vistasMensualesBadge" class="pill-vistas">Vistas: <?= htmlspecialchars(formatearComparativaMensual($vistasMensuales), ENT_QUOTES, 'UTF-8') ?></span>
        <span id="estadoSync" class="sync-dot">Sync Rápido En línea</span>
      </div>
      <div class="row">
        <input id="inputApodo" class="input" type="text" maxlength="20" placeholder="Tu apodo" style="width:140px;"
               onkeydown="if(event.key==='Enter') { event.preventDefault(); aplicarApodo(); }" />
        <select id="selectEscenarioMundo" class="input" title="Escenario vivo de fondo" onchange="cambiarEscenarioMundo(this.value)" style="padding:9px 10px; font-size:0.82rem;">
          <option value="auto">Escenario: Rotación</option>
          <option value="mar">Mar y fauna</option>
          <option value="lluvia">Lluvia y charcos</option>
          <option value="nieve">Nieve y bosque</option>
          <option value="nubes">Cielo y nubes</option>
          <option value="sol">Sol radiante</option>
          <option value="estrellas">Noche y estrellas</option>
          <option value="galaxias">Galaxias espiral</option>
          <option value="universos">Multiverso</option>
        </select>
        <select id="selectPielVisual" class="input" title="Estilo de acento visual" onchange="aplicarPielVisual()" style="padding:9px 10px; font-size:0.82rem;">
          <option value="defecto">Estilo: Arena</option>
          <option value="esmeralda">Estilo: Esmeralda</option>
          <option value="carmin">Estilo: Carmín</option>
        </select>
        <button type="button" id="btnContraste" class="btn btn-sec" style="padding:9px 11px; font-size:0.82rem;" onclick="alternarContraste()">Contraste</button>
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
      <section class="card" id="tarjetaInicioPrincipal">
        <h1>Crear o unirse a una sala multijugador</h1>
        <p class="muted">Crea una sala con código corto o entra con un código existente para jugar en tiempo real sin importar el internet o navegador.</p>

        <div class="subpanel" style="margin-top:12px;">
          <h2 style="margin-bottom:8px;">Juegos disponibles</h2>
          <div class="juegos-pizarra">
            <div class="juego-chip-card c-triqui"><div class="juego-nombre">Triqui</div><span class="muted">Clásico 1v1, Reloj (2 min) y Vs IA con alternancia de quién abre.</span><span class="sello-ritmo">Partidas rápidas</span></div>
            <div class="juego-chip-card c-ahorcado"><div class="juego-nombre">Ahorcado</div><span class="muted">Propón palabra y pista o reta con palabra aleatoria / de la IA.</span><span class="sello-ritmo">Deducción en grupo</span></div>
            <div class="juego-chip-card c-ppt"><div class="juego-nombre">Piedra, Papel o Tijera</div><span class="muted">Duelo 1v1 o Vs IA con rotación de apertura por ronda.</span><span class="sello-ritmo">Reflejos rápidos</span></div>
            <div class="juego-chip-card c-dados"><div class="juego-nombre">Dados Duelo</div><span class="muted">Dos dados por turno, suma más alta gana y alternancia de apertura.</span><span class="sello-ritmo">Suerte y tensión</span></div>
            <div class="juego-chip-card c-sopa"><div class="juego-nombre">Sopa de Letras (14×14)</div><span class="muted">12 palabras ocultas con tachado instantáneo al completarlas.</span><span class="sello-ritmo">Reto súper difícil</span></div>
            <div class="juego-chip-card c-bloques"><div class="juego-nombre">Cascada de Bloques</div><span class="muted">Gira, acomoda y limpia líneas completas en la sala.</span><span class="sello-ritmo">Precisión y reflejos</span></div>
            <div class="juego-chip-card c-ajedrez"><div class="juego-nombre">Ajedrez</div><span class="muted">Jaque, jaque mate, ahogado, enroque, coronación y Vs IA.</span><span class="sello-ritmo">Estrategia completa</span></div>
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
            <span id="grupoOpcionModoInicio" class="row">
              <label class="muted" for="opcionModoSelect">Opción de modo:</label>
              <select id="opcionModoSelect" name="modo_inicial" class="input">
                <?php foreach (NOMBRES_MODO_TRIQUI as $mk => $mn): ?>
                  <option value="<?= htmlspecialchars($mk, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($mn, ENT_QUOTES, 'UTF-8') ?></option>
                <?php endforeach; ?>
              </select>
            </span>
            <button type="submit" class="btn btn-ok">Crear sala nueva</button>
          </div>
        </form>

        <form method="post" class="subpanel" onsubmit="adjuntarUidYApodo(this)">
          <input type="hidden" name="accion" value="entrar_codigo" />
          <input type="hidden" name="uid" class="campo-uid" value="" />
          <input type="hidden" name="apodo" class="campo-apodo" value="" />
          <div class="row">
            <input class="input" type="text" name="codigo_ingreso" maxlength="8" placeholder="Código de sala (ej. A7K3M)"
                   style="text-transform:uppercase; width:225px;" required />
            <button type="submit" class="btn btn-primary">Entrar a sala</button>
          </div>
        </form>

        <?php if (!empty($promoExterna['directorio'])): ?>
          <div class="directorio-box">
            <div class="row" style="justify-content: space-between;">
              <strong>Directorio local y aliados</strong>
              <span class="muted">Fuente: <?= htmlspecialchars((string) $promoExterna['archivo'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <div class="dir-grid">
              <?php foreach ($promoExterna['directorio'] as $negocio): ?>
                <?php
                  $nomNeg = (string) ($negocio['nombre'] ?? '');
                  $catNeg = (string) ($negocio['categoria'] ?? '');
                  $dirNeg = (string) ($negocio['direccion'] ?? '');
                  $telNeg = (string) ($negocio['telefono'] ?? '');
                  $urlNeg = (string) ($negocio['enlace'] ?? '');
                  $urlSegura = ($urlNeg !== '' && preg_match('#^https?://#i', $urlNeg)) ? $urlNeg : '';
                ?>
                <div class="dir-card">
                  <div class="dir-nombre"><?= htmlspecialchars($nomNeg, ENT_QUOTES, 'UTF-8') ?></div>
                  <?php if ($catNeg !== ''): ?><span class="dir-cat"><?= htmlspecialchars($catNeg, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                  <?php if ($dirNeg !== ''): ?><div class="dir-dato"><?= htmlspecialchars($dirNeg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                  <?php if ($telNeg !== ''): ?><div class="dir-dato"><?= htmlspecialchars($telNeg, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                  <?php if ($urlSegura !== ''): ?>
                    <div style="margin-top:4px;"><a class="btn btn-sec" style="padding:6px 10px; font-size:0.78rem;" href="<?= htmlspecialchars($urlSegura, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Visitar</a></div>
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
                $insigniaP = (string) ($promo['insignia'] ?? '');
                $tituloP = (string) ($promo['titulo'] ?? '');
                $subtituloP = (string) ($promo['subtitulo'] ?? '');
                $textoP = (string) ($promo['texto'] ?? '');
                $urlP = (string) ($promo['url'] ?? '');
                $ctaP = (string) ($promo['boton'] ?? '');
                $imgsP = is_array($promo['imagenes'] ?? null) ? $promo['imagenes'] : [];
                $vidsP = is_array($promo['videos'] ?? null) ? $promo['videos'] : [];
                $urlSeguraP = ($urlP !== '' && preg_match('#^https?://#i', $urlP)) ? $urlP : '';
              ?>
              <div class="promo-item">
                <?php if ($insigniaP !== ''): ?><span class="ad-tag"><?= htmlspecialchars($insigniaP, ENT_QUOTES, 'UTF-8') ?></span><?php endif; ?>
                <div class="promo-fila">
                  <div style="flex:1 1 240px;">
                    <?php if ($tituloP !== ''): ?><div style="font-weight:850; font-size:1.05rem; margin-bottom:4px;"><?= htmlspecialchars($tituloP, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    <?php if ($subtituloP !== ''): ?><div style="font-weight:750; font-size:0.88rem; color:#fde68a; margin-bottom:4px;"><?= htmlspecialchars($subtituloP, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    <?php if ($textoP !== ''): ?><div class="muted"><?= htmlspecialchars($textoP, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                  </div>
                  <?php if (!empty($imgsP) || !empty($vidsP)): ?>
                    <div class="promo-media-grupo">
                      <?php foreach ($imgsP as $imgItem): ?>
                        <?php
                          $srcIm = (string) ($imgItem['src'] ?? '');
                          $nomIm = (string) ($imgItem['nombre'] ?? 'Imagen');
                        ?>
                        <div class="media-tarjeta">
                          <div class="media-nombre-encima" title="<?= htmlspecialchars($nomIm, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nomIm, ENT_QUOTES, 'UTF-8') ?></div>
                          <img src="<?= htmlspecialchars($srcIm, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($nomIm, ENT_QUOTES, 'UTF-8') ?>"
                               class="promo-img" loading="lazy" onclick="abrirLightbox('imagen', this.src, <?= htmlspecialchars(json_encode($nomIm, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)" onerror="this.closest('.media-tarjeta').style.display='none'" />
                          <button type="button" class="btn-ver-media" onclick="abrirLightbox('imagen', <?= htmlspecialchars(json_encode($srcIm, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($nomIm, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)">Ampliar</button>
                        </div>
                      <?php endforeach; ?>
                      <?php foreach ($vidsP as $vidItem): ?>
                        <?php
                          $srcVd = (string) ($vidItem['src'] ?? '');
                          $nomVd = (string) ($vidItem['nombre'] ?? 'Video');
                        ?>
                        <div class="media-tarjeta">
                          <div class="media-nombre-encima" title="<?= htmlspecialchars($nomVd, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($nomVd, ENT_QUOTES, 'UTF-8') ?></div>
                          <video src="<?= htmlspecialchars($srcVd, ENT_QUOTES, 'UTF-8') ?>" class="promo-vid" muted playsinline preload="metadata"
                                 onclick="abrirLightbox('video', this.src, <?= htmlspecialchars(json_encode($nomVd, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)" onerror="this.closest('.media-tarjeta').style.display='none'"></video>
                          <button type="button" class="btn-ver-media" onclick="abrirLightbox('video', <?= htmlspecialchars(json_encode($srcVd, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($nomVd, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)">Ampliar video</button>
                        </div>
                      <?php endforeach; ?>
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

        <canvas id="lienzoSapitoInicio" aria-hidden="true" style="position:absolute; inset:0; width:100%; height:100%; pointer-events:none; z-index:2;"></canvas>
      </section>
    <?php else: ?>
      <div class="grid-main">
        <div>
          <section class="card" id="tarjetaJuegoPrincipal">
            <div class="card-header">
              <div>
                <h1 id="tituloJuego">Sala <?= htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars(NOMBRES_JUEGO[$juegoActivo] ?? 'Triqui', ENT_QUOTES, 'UTF-8') ?></h1>
                <div id="subtituloSala" class="muted">Comparte el código <strong><?= htmlspecialchars($codigoSala, ENT_QUOTES, 'UTF-8') ?></strong> para jugar juntos en tiempo real.</div>
              </div>
              <div class="row">
                <button type="button" class="btn btn-sec" onclick="copiarEnlaceSala()">Copiar enlace</button>
                <button type="button" class="btn btn-primary" onclick="sincronizarAhora(true, true)">Actualizar</button>
              </div>
            </div>

            <div class="subpanel">
              <div class="row" style="justify-content: space-between;">
                <div class="row">
                  <label class="muted" for="selectJuego">Cambiar juego:</label>
                  <select id="selectJuego" class="input" onchange="cambiarJuego(this.value)">
                    <?php foreach (NOMBRES_JUEGO as $jk => $jn): ?>
                      <option value="<?= htmlspecialchars($jk, ENT_QUOTES, 'UTF-8') ?>" <?= $jk === $juegoActivo ? 'selected' : '' ?>><?= htmlspecialchars($jn, ENT_QUOTES, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                  </select>
                </div>
                <span id="badgeApertura" class="badge-apertura">Abre: Jugador 1</span>
                <span id="badgeRacha" class="muted"></span>
              </div>
            </div>

            <div id="panelTriqui" style="display:<?= $juegoActivo === 'triqui' ? 'block' : 'none' ?>;">
              <div class="subpanel">
                <div class="row" style="justify-content: space-between;">
                  <div class="row">
                    <label class="muted" for="selectModo">Opción de modo:</label>
                    <select id="selectModo" class="input" onchange="cambiarModo(this.value)">
                      <?php foreach (NOMBRES_MODO_TRIQUI as $mk => $mn): ?>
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
                <div id="rolCard1" class="rol-card"><div class="muted">Puesto 1</div><strong id="rolNombre1">Jugador 1 (X)</strong></div>
                <div id="rolCard2" class="rol-card"><div class="muted">Puesto 2</div><strong id="rolNombre2">Jugador 2 (0)</strong></div>
              </div>

              <div class="relojes-infinito" id="relojesInfinito" style="display:none;">
                <div id="relojBoxX" class="reloj-bando"><span>Reloj X</span><span id="relojTiempoX" class="reloj-tiempo">02:00</span></div>
                <div id="relojBoxO" class="reloj-bando"><span>Reloj 0</span><span id="relojTiempoO" class="reloj-tiempo">02:00</span></div>
              </div>

              <div class="scoreboard">
                <div class="score-box j1"><div class="lbl" id="lblScore1">Jugador 1 (X)</div><div class="val" id="valScore1">0</div></div>
                <div class="score-box emp"><div class="lbl">Empates</div><div class="val" id="valEmpates">0</div></div>
                <div class="score-box j2"><div class="lbl" id="lblScore2">Jugador 2 (0)</div><div class="val" id="valScore2">0</div></div>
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
                <div class="row" style="justify-content: space-between;">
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
                  <div id="ahPista" style="margin-top:4px; font-weight:750; color:#fde68a;"></div>
                  <div class="amenaza-barra" aria-hidden="true">
                    <?php for ($s = 0; $s < 6; $s++): ?>
                      <span id="ahSeg<?= $s ?>" class="amenaza-seg"></span>
                    <?php endfor; ?>
                  </div>
                  <div id="ahSlots" class="palabra-slots"></div>
                  <div id="ahResultado" class="banner-estado" style="display:none; margin-top:8px;"></div>
                </div>
              </div>
              <div id="ahTeclado" class="letras-grid"></div>
            </div>

            <div id="panelPpt" style="display:<?= $juegoActivo === 'ppt' ? 'block' : 'none' ?>;">
              <div class="subpanel">
                <div class="row" style="justify-content: space-between;">
                  <div class="row">
                    <span class="muted">Opción de modo:</span>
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
                <div class="score-box j1"><div class="lbl" id="pptLbl1">Jugador 1</div><div class="val" id="pptVal1">0</div></div>
                <div class="score-box emp"><div class="lbl">Empates</div><div class="val" id="pptValEmp">0</div></div>
                <div class="score-box j2"><div class="lbl" id="pptLbl2">Jugador 2</div><div class="val" id="pptVal2">0</div></div>
              </div>
              <div id="pptEstado" class="aviso-turno">Elige piedra, papel o tijera.</div>
              <div class="ppt-btns">
                <button type="button" class="btn-ppt" onclick="pptElegir('piedra')">Piedra</button>
                <button type="button" class="btn-ppt" onclick="pptElegir('papel')">Papel</button>
                <button type="button" class="btn-ppt" onclick="pptElegir('tijera')">Tijera</button>
              </div>
              <div id="pptResultado" class="banner-estado" style="display:none;"></div>
            </div>

            <div id="panelDados" style="display:<?= $juegoActivo === 'dados' ? 'block' : 'none' ?>;">
              <div class="subpanel">
                <div class="row" style="justify-content: space-between;">
                  <div class="row">
                    <span class="muted">Opción de modo:</span>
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
                <div class="score-box j1"><div class="lbl" id="dadosLbl1">Jugador 1</div><div class="val" id="dadosVal1">0</div></div>
                <div class="score-box emp"><div class="lbl">Empates</div><div class="val" id="dadosValEmp">0</div></div>
                <div class="score-box j2"><div class="lbl" id="dadosLbl2">Jugador 2</div><div class="val" id="dadosVal2">0</div></div>
              </div>
              <div id="dadosTurnoTxt" class="aviso-turno">Tira los dos dados para sumar puntos.</div>
              <div class="dados-arena">
                <div id="dadosPanel1" class="dado-panel"><strong id="dadosNom1">Jugador 1</strong><div class="dados-par"><div id="dado1A" class="dado-cubo"></div><div id="dado1B" class="dado-cubo"></div></div><div id="dadosSuma1" class="muted">Suma: —</div></div>
                <div id="dadosPanel2" class="dado-panel"><strong id="dadosNom2">Jugador 2</strong><div class="dados-par"><div id="dado2A" class="dado-cubo"></div><div id="dado2B" class="dado-cubo"></div></div><div id="dadosSuma2" class="muted">Suma: —</div></div>
              </div>
              <div class="row" style="justify-content:center; margin-top:10px;">
                <button type="button" id="btnTirarDados" class="btn btn-ok" onclick="dadosTirar()">Tirar dados</button>
              </div>
              <div id="dadosResultado" class="banner-estado" style="display:none; margin-top:10px;"></div>
            </div>

            <div id="panelSopa" style="display:<?= $juegoActivo === 'sopa' ? 'block' : 'none' ?>;">
              <div class="subpanel">
                <div class="row" style="justify-content: space-between;">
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
                <div class="row" style="justify-content: space-between;">
                  <div><strong>Cascada de Bloques · Ritmo continuo</strong><div id="bloquesStats" class="muted">Puntos: 0 · Líneas: 0</div></div>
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
                    <span></span><button type="button" class="btn btn-sec" onclick="bloquesRotar()">↻</button><span></span>
                    <button type="button" class="btn btn-sec" onclick="bloquesMover(-1, 0)">←</button>
                    <button type="button" class="btn btn-amber" onclick="bloquesBajarRapido()">↓</button>
                    <button type="button" class="btn btn-sec" onclick="bloquesMover(1, 0)">→</button>
                  </div>
                  <div class="muted">Teclado: ←/→ mover, ↑/W rotar, ↓ bajar, Espacio caída rápida.</div>
                </div>
              </div>
            </div>

            <div id="panelAjedrez" style="display:<?= $juegoActivo === 'ajedrez' ? 'block' : 'none' ?>;">
              <div class="subpanel">
                <div class="row" style="justify-content: space-between;">
                  <div class="row">
                    <span class="muted">Opción de modo:</span>
                    <button type="button" id="btnAjModo1v1" class="btn btn-teal" onclick="ajedrezSetModo('1v1')">1 vs 1</button>
                    <button type="button" id="btnAjModoIa" class="btn btn-sec" onclick="ajedrezSetModo('ia')">Vs IA</button>
                  </div>
                  <button type="button" class="btn btn-sec" onclick="ajedrezReiniciar()">Reiniciar partida</button>
                </div>
                <div style="margin-top:8px;">
                  <strong id="ajedrezTurnoTxt">Turno de Blancas</strong>
                  <div id="ajedrezEstadoTxt" class="muted">Jaque, jaque mate, ahogado, enroque y coronación activos.</div>
                </div>
              </div>
              <div id="ajedrezBannerFin" class="banner-estado" style="display:none;"></div>
              <div class="ajedrez-wrap">
                <div id="ajedrezTablero" class="ajedrez-tablero"></div>
                <div class="subpanel" style="flex:1 1 200px; margin-bottom:0;">
                  <strong>Estado de partida</strong>
                  <div id="ajedrezJugadores" class="muted" style="margin-top:6px;">Puesto 1: Jugador 1 · Puesto 2: Jugador 2</div>
                  <div id="ajedrezJaqueTxt" style="margin-top:6px; font-weight:750; color:#fde68a;"></div>
                  <div id="ajedrezResumen" class="muted" style="margin-top:6px;">Movimientos: 0 · Último: —</div>
                </div>
              </div>
            </div>
          </section>

          <section class="card">
            <h2>Reto o apuesta de la sala</h2>
            <p class="muted">Acuerden una prenda, revancha o reto amistoso para esta sala.</p>
            <div id="apuestaPlaca" class="apuesta-placa" style="margin-bottom:10px;">Sin reto fijado por ahora.</div>
            <div class="row">
              <input id="inputApuesta" class="input" type="text" maxlength="120" placeholder="Ej. El perdedor invita un tinto o juega otra ronda" style="flex:1 1 220px;"
                     onkeydown="if(event.key==='Enter') { event.preventDefault(); guardarApuesta(); }" />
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

  <div id="lightboxModal" class="lightbox-overlay" role="dialog" aria-modal="true" aria-label="Vista ampliada" onclick="if(event.target===this) cerrarLightbox()">
    <div class="lightbox-caja">
      <button type="button" class="lightbox-cerrar" onclick="cerrarLightbox()" aria-label="Cerrar">X</button>
      <img id="lightboxImg" src="" alt="" class="lightbox-img" style="display:none;" />
      <video id="lightboxVid" src="" class="lightbox-vid" controls autoplay playsinline style="display:none;"></video>
      <div id="lightboxCaption" class="muted" style="font-weight:750; color:#f8fafc;"></div>
    </div>
  </div>

  <div id="toast" class="toast"></div>

  <script>
    const CODIGO_SALA = <?= json_encode($codigoSala, JSON_UNESCAPED_UNICODE) ?>;
    const SERVER_UID = <?= json_encode($serverUid, JSON_UNESCAPED_UNICODE) ?>;
    let ESTADO_SALA = <?= json_encode($estadoInicial, JSON_UNESCAPED_UNICODE) ?>;
    let RANKING_DATOS = <?= json_encode($top10Semanal, JSON_UNESCAPED_UNICODE) ?>;
    const NOMBRES_JUEGO_JS = <?= json_encode(NOMBRES_JUEGO, JSON_UNESCAPED_UNICODE) ?>;
    const REGLAS_MODO_JS = <?= json_encode(REGLAS_MODO_TRIQUI, JSON_UNESCAPED_UNICODE) ?>;

    let PETICION_EN_VUELO = false;
    let SYNC_EN_VUELO = false;
    let ULTIMA_REV_CONOCIDA = Number(ESTADO_SALA?.rev || 0);
    let AJ_SEL = null;
    let AJ_DESTINOS = [];

    /* =========================================================================
       MUNDO VIVO NÍTIDO (sin velos lavados): Escenarios (mar, lluvia, nieve,
       nubes, sol, estrellas, galaxias, universos), fauna variada, sapo cazador
       frecuente en el fondo y sapito ocasional de corta duración en inicio.
       ========================================================================= */
    const ESCENARIOS_MUNDO = [
      { id: 'mar', nombre: 'Mar y fauna', top: '#03253d', bot: '#064663' },
      { id: 'lluvia', nombre: 'Lluvia y charcos', top: '#0b1322', bot: '#16243b' },
      { id: 'nieve', nombre: 'Nieve y bosque', top: '#0d1f38', bot: '#1b385c' },
      { id: 'nubes', nombre: 'Cielo y nubes', top: '#14388a', bot: '#1e5bb8' },
      { id: 'sol', nombre: 'Sol radiante', top: '#4a1d0b', bot: '#7c2d12' },
      { id: 'estrellas', nombre: 'Noche y estrellas', top: '#030610', bot: '#0b142b' },
      { id: 'galaxias', nombre: 'Galaxias espiral', top: '#0d041c', bot: '#250642' },
      { id: 'universos', nombre: 'Multiverso', top: '#06091a', bot: '#141236' },
    ];
    let MODO_ESCENARIO_PREF = 'auto';
    let INDICE_ESCENARIO_ACTUAL = 0;
    let ULTIMO_CAMBIO_ESCENARIO = Date.now();

    const MUNDO_STATE = {
      w: window.innerWidth,
      h: window.innerHeight,
      t: 0,
      particulas: [],
      animales: [],
      bichos: [],
      sapo: {
        x: window.innerWidth * 0.14,
        y: window.innerHeight - 46,
        dir: 1,
        lenguaTimer: 0,
        lenguaProgreso: 0,
        bichoObjetivo: null,
        proximoCaza: 2.2,
      },
      sapitoInicio: {
        activo: false,
        tiempoRestante: 0,
        cooldown: 14.0,
        x: 60,
        y: 60,
        dir: 1,
        lenguaTimer: 0,
        bichoX: 120,
        bichoY: 45,
        bichoEmoji: '🦟',
      },
    };

    function inicializarMundo() {
      const w = MUNDO_STATE.w = window.innerWidth;
      const h = MUNDO_STATE.h = window.innerHeight;
      MUNDO_STATE.sapo.y = h - 46;
      MUNDO_STATE.sapo.x = Math.min(Math.max(70, MUNDO_STATE.sapo.x), Math.max(120, w - 90));

      MUNDO_STATE.particulas = Array.from({ length: 110 }, () => ({
        x: Math.random() * w,
        y: Math.random() * h,
        vx: (Math.random() - 0.5) * 1.4,
        vy: 1.5 + Math.random() * 3.5,
        r: 1.1 + Math.random() * 2.4,
        hue: Math.floor(Math.random() * 360),
      }));

      const especies = [
        '🐟', '🐬', '🐢', '🦀', '🐙', '🦈', '🦅', '🦋', '🦉', '🦊',
        '🐋', '🐦', '🦢', '🦔', '🐿️', '🦇', '🦆', '🦎', '🐝', '🐞'
      ];
      MUNDO_STATE.animales = Array.from({ length: 20 }, (_, idx) => ({
        emoji: especies[idx % especies.length],
        x: Math.random() * w,
        y: 65 + Math.random() * Math.max(140, h - 185),
        vx: (Math.random() < 0.5 ? -1 : 1) * (0.45 + Math.random() * 1.05),
        fase: Math.random() * Math.PI * 2,
      }));

      MUNDO_STATE.bichos = Array.from({ length: 7 }, () => ({
        x: 100 + Math.random() * Math.max(120, w - 200),
        y: Math.max(95, h - 210 - Math.random() * 160),
        vx: (Math.random() - 0.5) * 1.8,
        vy: (Math.random() - 0.5) * 1.3,
        tipo: Math.random() < 0.5 ? '🪲' : '🦟',
      }));
    }

    function obtenerEscenarioActivo() {
      if (MODO_ESCENARIO_PREF !== 'auto') {
        const encontrado = ESCENARIOS_MUNDO.find((e) => e.id === MODO_ESCENARIO_PREF);
        if (encontrado) return encontrado;
      }
      return ESCENARIOS_MUNDO[INDICE_ESCENARIO_ACTUAL % ESCENARIOS_MUNDO.length];
    }

    function actualizarEtiquetaEscenario() {
      const esc = obtenerEscenarioActivo();
      const badge = document.getElementById('badgeEscenarioMundo');
      if (badge) {
        badge.textContent = (MODO_ESCENARIO_PREF === 'auto' ? 'Mundo: ' : 'Escenario: ') + esc.nombre;
      }
    }

    function cambiarEscenarioMundo(val) {
      MODO_ESCENARIO_PREF = val || 'auto';
      try { window.localStorage.setItem('jg_escenario_v1', MODO_ESCENARIO_PREF); } catch (e) {}
      actualizarEtiquetaEscenario();
      const esc = obtenerEscenarioActivo();
      mostrarToast('Escenario: ' + esc.nombre);
    }

    function dibujarFondoEscenario(ctx, esc, w, h, t) {
      const grad = ctx.createLinearGradient(0, 0, 0, h);
      grad.addColorStop(0, esc.top);
      grad.addColorStop(1, esc.bot);
      ctx.fillStyle = grad;
      ctx.fillRect(0, 0, w, h);

      if (esc.id === 'sol') {
        const sx = w * 0.84, sy = h * 0.17;
        const glow = ctx.createRadialGradient(sx, sy, 14, sx, sy, 165);
        glow.addColorStop(0, 'rgba(254, 249, 195, 0.95)');
        glow.addColorStop(0.32, 'rgba(251, 146, 60, 0.42)');
        glow.addColorStop(1, 'rgba(251, 146, 60, 0)');
        ctx.fillStyle = glow;
        ctx.beginPath(); ctx.arc(sx, sy, 165, 0, Math.PI * 2); ctx.fill();
      } else if (esc.id === 'nubes') {
        ctx.fillStyle = 'rgba(255, 255, 255, 0.16)';
        for (let i = 0; i < 7; i++) {
          const cx = ((i * 250 + t * 20) % (w + 220)) - 110;
          const cy = 60 + (i % 3) * 56;
          ctx.beginPath(); ctx.arc(cx, cy, 34, 0, Math.PI * 2); ctx.arc(cx + 28, cy - 8, 28, 0, Math.PI * 2); ctx.arc(cx + 54, cy + 4, 24, 0, Math.PI * 2); ctx.fill();
        }
      } else if (esc.id === 'mar') {
        const marY = h * 0.62;
        ctx.fillStyle = 'rgba(2, 132, 199, 0.28)';
        ctx.beginPath();
        ctx.moveTo(0, marY);
        for (let x = 0; x <= w; x += 24) {
          ctx.lineTo(x, marY + Math.sin(x * 0.02 + t * 2.2) * 8);
        }
        ctx.lineTo(w, h); ctx.lineTo(0, h); ctx.closePath(); ctx.fill();
      } else if (esc.id === 'galaxias' || esc.id === 'universos') {
        const gx = w * 0.5, gy = h * 0.35;
        const neb = ctx.createRadialGradient(gx, gy, 10, gx, gy, Math.min(w, h) * 0.44);
        neb.addColorStop(0, esc.id === 'universos' ? 'rgba(56, 189, 248, 0.22)' : 'rgba(217, 70, 239, 0.22)');
        neb.addColorStop(0.6, 'rgba(99, 102, 241, 0.1)');
        neb.addColorStop(1, 'rgba(15, 23, 42, 0)');
        ctx.fillStyle = neb;
        ctx.beginPath(); ctx.arc(gx, gy, Math.min(w, h) * 0.44, 0, Math.PI * 2); ctx.fill();
      }
    }

    function actualizarSapitoInicio(dt) {
      const canvas = document.getElementById('lienzoSapitoInicio');
      const card = document.getElementById('tarjetaInicioPrincipal');
      if (!canvas || !card) return;

      const w = card.clientWidth;
      const h = card.clientHeight;
      if (w <= 0 || h <= 0) return;
      if (canvas.width !== w || canvas.height !== h) {
        canvas.width = w;
        canvas.height = h;
      }

      const ctx = canvas.getContext('2d');
      if (!ctx) return;
      ctx.clearRect(0, 0, w, h);

      const sp = MUNDO_STATE.sapitoInicio;
      if (!sp.activo) {
        sp.cooldown -= dt;
        if (sp.cooldown <= 0) {
          sp.activo = true;
          sp.tiempoRestante = 2.4;
          sp.x = 44 + Math.random() * Math.max(60, w - 110);
          sp.y = Math.max(70, h - 42);
          sp.dir = Math.random() < 0.5 ? 1 : -1;
          sp.bichoX = sp.x + sp.dir * 68;
          sp.bichoY = sp.y - 34;
          sp.bichoEmoji = Math.random() < 0.5 ? '🦟' : '🪲';
          sp.lenguaTimer = 0.75;
        }
        return;
      }

      sp.tiempoRestante -= dt;
      if (sp.tiempoRestante <= 0) {
        sp.activo = false;
        sp.cooldown = 18.0 + Math.random() * 14.0;
        return;
      }

      ctx.save();
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';

      // Bicho
      ctx.font = '15px "Segoe UI Emoji", "Apple Color Emoji", sans-serif';
      const bx = sp.bichoX + Math.sin(MUNDO_STATE.t * 8) * 5;
      const by = sp.bichoY + Math.cos(MUNDO_STATE.t * 7) * 4;
      ctx.fillText(sp.bichoEmoji, bx, by);

      // Lengua rápida atrapando el bicho
      if (sp.lenguaTimer > 0) {
        sp.lenguaTimer -= dt;
        const frac = 1 - Math.max(0, sp.lenguaTimer / 0.75);
        const prog = frac < 0.5 ? (frac * 2) : ((1 - frac) * 2);
        const lx = sp.x + (bx - sp.x) * prog;
        const ly = (sp.y - 8) + (by - (sp.y - 8)) * prog;
        ctx.strokeStyle = '#fb7185';
        ctx.lineWidth = 2.8;
        ctx.lineCap = 'round';
        ctx.beginPath();
        ctx.moveTo(sp.x + sp.dir * 8, sp.y - 8);
        ctx.lineTo(lx, ly);
        ctx.stroke();
      }

      ctx.font = '24px "Segoe UI Emoji", "Apple Color Emoji", sans-serif';
      ctx.fillText('🐸', sp.x, sp.y);
      ctx.restore();
    }

    function actualizarYRenderizarMundo() {
      const canvas = document.getElementById('lienzoMundo');
      if (!canvas) return;
      const ctx = canvas.getContext('2d');
      if (!ctx) return;

      const w = MUNDO_STATE.w;
      const h = MUNDO_STATE.h;
      if (canvas.width !== w || canvas.height !== h) {
        canvas.width = w;
        canvas.height = h;
      }

      const dt = 0.016;
      MUNDO_STATE.t += dt;
      const t = MUNDO_STATE.t;

      if (MODO_ESCENARIO_PREF === 'auto' && (Date.now() - ULTIMO_CAMBIO_ESCENARIO) > 18000) {
        INDICE_ESCENARIO_ACTUAL = (INDICE_ESCENARIO_ACTUAL + 1) % ESCENARIOS_MUNDO.length;
        ULTIMO_CAMBIO_ESCENARIO = Date.now();
        actualizarEtiquetaEscenario();
      }

      const esc = obtenerEscenarioActivo();
      dibujarFondoEscenario(ctx, esc, w, h, t);

      for (const p of MUNDO_STATE.particulas) {
        if (esc.id === 'lluvia') {
          p.x += -1.2;
          p.y += 9.5;
          if (p.y > h) { p.y = -12; p.x = Math.random() * w; }
          ctx.strokeStyle = 'rgba(186, 230, 253, 0.52)';
          ctx.lineWidth = 1.4;
          ctx.beginPath(); ctx.moveTo(p.x, p.y); ctx.lineTo(p.x - 2, p.y + 11); ctx.stroke();
        } else if (esc.id === 'nieve') {
          p.x += Math.sin(t * 1.5 + p.r) * 0.7;
          p.y += 1.4 + p.r * 0.35;
          if (p.y > h) { p.y = -8; p.x = Math.random() * w; }
          ctx.fillStyle = 'rgba(255, 255, 255, 0.85)';
          ctx.beginPath(); ctx.arc(p.x, p.y, p.r * 1.25, 0, Math.PI * 2); ctx.fill();
        } else if (esc.id === 'estrellas' || esc.id === 'galaxias' || esc.id === 'universos') {
          const parpadeo = 0.45 + 0.55 * Math.abs(Math.sin(t * 2.2 + p.hue));
          ctx.fillStyle = esc.id === 'universos'
            ? ('hsla(' + p.hue + ', 90%, 75%, ' + parpadeo + ')')
            : ('rgba(255, 255, 255, ' + parpadeo + ')');
          ctx.beginPath(); ctx.arc(p.x, p.y, p.r * 1.15, 0, Math.PI * 2); ctx.fill();
        }
      }

      ctx.save();
      ctx.font = '23px "Segoe UI Emoji", "Apple Color Emoji", sans-serif';
      ctx.textAlign = 'center';
      ctx.textBaseline = 'middle';
      for (const an of MUNDO_STATE.animales) {
        an.x += an.vx;
        const yOsc = an.y + Math.sin(t * 1.8 + an.fase) * 14;
        if (an.x > w + 30) an.x = -30;
        if (an.x < -30) an.x = w + 30;
        ctx.fillText(an.emoji, an.x, yOsc);
      }

      ctx.font = '15px "Segoe UI Emoji", "Apple Color Emoji", sans-serif';
      for (const b of MUNDO_STATE.bichos) {
        b.x += b.vx + Math.sin(t * 3 + b.y * 0.05) * 0.55;
        b.y += b.vy + Math.cos(t * 2.5 + b.x * 0.04) * 0.45;
        if (b.x < 60) b.vx = Math.abs(b.vx);
        if (b.x > w - 60) b.vx = -Math.abs(b.vx);
        if (b.y < h * 0.42) b.vy = Math.abs(b.vy);
        if (b.y > h - 88) b.vy = -Math.abs(b.vy);
        ctx.fillText(b.tipo, b.x, b.y);
      }

      // Sapo cazador frecuente en el fondo
      const sapo = MUNDO_STATE.sapo;
      sapo.y = h - 46;
      if (sapo.lenguaTimer <= 0) {
        sapo.proximoCaza -= dt;
        sapo.x += sapo.dir * 0.45;
        if (sapo.x < 65) sapo.dir = 1;
        if (sapo.x > w - 65) sapo.dir = -1;

        if (sapo.proximoCaza <= 0 && MUNDO_STATE.bichos.length > 0) {
          let elegido = null;
          let mejorDist = 420;
          for (const b of MUNDO_STATE.bichos) {
            const dist = Math.hypot(b.x - sapo.x, b.y - sapo.y);
            if (dist < mejorDist) { mejorDist = dist; elegido = b; }
          }
          if (!elegido) elegido = MUNDO_STATE.bichos[0];
          if (elegido) {
            sapo.bichoObjetivo = elegido;
            sapo.lenguaTimer = 0.5;
            sapo.lenguaProgreso = 0;
            sapo.dir = elegido.x >= sapo.x ? 1 : -1;
          }
          sapo.proximoCaza = 2.4 + Math.random() * 2.6;
        }
      } else {
        sapo.lenguaTimer -= dt;
        const total = 0.5;
        const frac = 1 - Math.max(0, sapo.lenguaTimer / total);
        sapo.lenguaProgreso = frac < 0.5 ? (frac * 2) : ((1 - frac) * 2);
        const obj = sapo.bichoObjetivo;
        if (obj) {
          const tx = sapo.x + (obj.x - sapo.x) * sapo.lenguaProgreso;
          const ty = (sapo.y - 10) + (obj.y - (sapo.y - 10)) * sapo.lenguaProgreso;
          ctx.strokeStyle = '#fb7185';
          ctx.lineWidth = 3.2;
          ctx.lineCap = 'round';
          ctx.beginPath();
          ctx.moveTo(sapo.x + sapo.dir * 12, sapo.y - 10);
          ctx.lineTo(tx, ty);
          ctx.stroke();

          if (frac >= 0.48 && frac <= 0.56) {
            obj.x = 90 + Math.random() * Math.max(120, w - 180);
            obj.y = Math.max(95, h - 180 - Math.random() * 140);
            sapo.bichoObjetivo = null;
          }
        }
      }

      ctx.font = '31px "Segoe UI Emoji", "Apple Color Emoji", sans-serif';
      const salto = sapo.lenguaTimer > 0 ? Math.sin(sapo.lenguaProgreso * Math.PI) * 8 : 0;
      ctx.fillText('🐸', sapo.x, sapo.y - salto);
      ctx.restore();

      actualizarSapitoInicio(dt);
      requestAnimationFrame(actualizarYRenderizarMundo);
    }

    function actualizarOpcionModoInicio() {
      const jSel = document.getElementById('juegoInicialSelect');
      const grupo = document.getElementById('grupoOpcionModoInicio');
      const mSel = document.getElementById('opcionModoSelect');
      if (!jSel || !mSel) return;
      const j = jSel.value;
      if (grupo) grupo.style.display = 'inline-flex';
      let opciones = [];
      if (j === 'triqui') {
        opciones = [['clasico', 'Clásico 1 vs 1'], ['infinito', 'Reloj (2 min por bando)'], ['ia', 'Vs IA']];
      } else if (j === 'ppt' || j === 'dados' || j === 'ajedrez') {
        opciones = [['clasico', 'Duelo 1 vs 1'], ['ia', 'Duelo vs IA']];
      } else if (j === 'sopa') {
        opciones = [['clasico', 'Modo Libre (14×14)'], ['ia', 'Por Turnos en Sala']];
      } else if (j === 'ahorcado') {
        opciones = [['clasico', 'Palabra Propia o Aleatoria'], ['ia', 'Reto de la IA']];
      } else {
        opciones = [['clasico', 'Ritmo Continuo']];
      }
      mSel.innerHTML = opciones.map(([val, lbl]) => '<option value="' + val + '">' + lbl + '</option>').join('');
    }

    function obtenerUid() {
      try {
        let u = window.localStorage.getItem('jg_uid_v1') || '';
        if (!/^[a-f0-9]{16,24}$/.test(u)) {
          u = /^[a-f0-9]{16,24}$/.test(SERVER_UID)
            ? SERVER_UID
            : (Math.random().toString(16).slice(2, 14) + Math.random().toString(16).slice(2, 14)).slice(0, 24);
        }
        window.localStorage.setItem('jg_uid_v1', u);
        return u;
      } catch (e) {
        return SERVER_UID || '1234567890abcdef12345678';
      }
    }

    function obtenerApodoGuardado() {
      try { return (window.localStorage.getItem('jg_apodo_v1') || '').trim().slice(0, 20); } catch (e) { return ''; }
    }

    function guardarApodoLocal(ap) {
      try { window.localStorage.setItem('jg_apodo_v1', (ap || '').trim().slice(0, 20)); } catch (e) {}
    }

    function adjuntarUidYApodo(form) {
      if (!form) return;
      const uidInput = form.querySelector('.campo-uid');
      const apInput = form.querySelector('.campo-apodo');
      const boxAp = document.getElementById('inputApodo');
      const ap = (boxAp ? boxAp.value : obtenerApodoGuardado()).trim().slice(0, 20);
      if (ap) guardarApodoLocal(ap);
      if (uidInput) uidInput.value = obtenerUid();
      if (apInput) apInput.value = ap || 'Jugador';
    }

    function mostrarToast(msg) {
      const t = document.getElementById('toast');
      if (!t) return;
      t.textContent = msg;
      t.classList.add('show');
      clearTimeout(mostrarToast._timer);
      mostrarToast._timer = setTimeout(() => t.classList.remove('show'), 2100);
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
      clearTimeout(mostrarError._timer);
      mostrarError._timer = setTimeout(() => { box.style.display = 'none'; }, 4200);
    }

    function pulsoImpactoVisual() {
      const card = document.getElementById('tarjetaJuegoPrincipal');
      if (!card) return;
      card.classList.remove('destello-impacto');
      void card.offsetWidth;
      card.classList.add('destello-impacto');
    }

    function abrirLightbox(tipo, src, caption) {
      const modal = document.getElementById('lightboxModal');
      const img = document.getElementById('lightboxImg');
      const vid = document.getElementById('lightboxVid');
      const cap = document.getElementById('lightboxCaption');
      if (!modal || !src) return;
      if (vid) { vid.pause(); vid.style.display = 'none'; vid.src = ''; }
      if (img) { img.style.display = 'none'; img.src = ''; }

      if (tipo === 'video' && vid) {
        vid.src = src;
        vid.style.display = 'block';
        vid.play().catch(() => {});
      } else if (img) {
        img.src = src;
        img.alt = caption || 'Imagen ampliada';
        img.style.display = 'block';
      }
      if (cap) cap.textContent = caption || '';
      modal.classList.add('abierto');
    }

    function cerrarLightbox() {
      const modal = document.getElementById('lightboxModal');
      const img = document.getElementById('lightboxImg');
      const vid = document.getElementById('lightboxVid');
      if (!modal) return;
      modal.classList.remove('abierto');
      if (img) { img.src = ''; img.style.display = 'none'; }
      if (vid) { vid.pause(); vid.src = ''; vid.style.display = 'none'; }
    }

    function aplicarPielVisual() {
      const sel = document.getElementById('selectPielVisual');
      const val = sel ? sel.value : 'defecto';
      document.body.classList.remove('piel-esmeralda', 'piel-carmin');
      if (val === 'esmeralda') document.body.classList.add('piel-esmeralda');
      if (val === 'carmin') document.body.classList.add('piel-carmin');
      try { window.localStorage.setItem('jg_piel_v1', val); } catch (e) {}
    }

    function alternarContraste() {
      const activo = document.body.classList.toggle('alto-contraste');
      try { window.localStorage.setItem('jg_contraste_v1', activo ? '1' : '0'); } catch (e) {}
      mostrarToast(activo ? 'Alto contraste activado' : 'Contraste normal');
    }

    function aplicarApodo() {
      const input = document.getElementById('inputApodo');
      const ap = (input ? input.value : '').trim().slice(0, 20);
      if (!ap) { mostrarToast('Escribe un apodo primero'); return; }
      guardarApodoLocal(ap);
      mostrarToast('Apodo guardado: ' + ap);
      if (CODIGO_SALA) enviarAccion('sincronizar_apodo', {}, false);
    }

    function copiarCodigo() {
      if (!CODIGO_SALA) return;
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(CODIGO_SALA).catch(() => {});
      mostrarToast('Código copiado: ' + CODIGO_SALA);
    }

    function copiarEnlaceSala() {
      if (!CODIGO_SALA) return;
      const url = window.location.origin + window.location.pathname + '?sala=' + encodeURIComponent(CODIGO_SALA);
      if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(url).catch(() => {});
      mostrarToast('Enlace de sala copiado');
    }

    function formatearReloj(seg) {
      const s = Math.max(0, Number(seg || 0));
      const m = Math.floor(s / 60);
      const r = s % 60;
      return String(m).padStart(2, '0') + ':' + String(r).padStart(2, '0');
    }

    function aplicarTemaPorJuego(juego) {
      document.body.classList.remove('tema-triqui', 'tema-ahorcado', 'tema-ppt', 'tema-dados', 'tema-sopa', 'tema-bloques', 'tema-ajedrez');
      if (juego) document.body.classList.add('tema-' + juego);
    }

    function aplicarOptimistaTriqui(celda) {
      if (!ESTADO_SALA || ESTADO_SALA.juego !== 'triqui' || ESTADO_SALA.ganador || ESTADO_SALA.empate) return null;
      if (!Array.isArray(ESTADO_SALA.marcas) || ESTADO_SALA.marcas[celda] !== '') return null;
      const prev = JSON.parse(JSON.stringify(ESTADO_SALA));
      const uid = obtenerUid();
      const turno = ESTADO_SALA.turno === 'J2' ? 'J2' : 'J1';
      let ficha = '';
      if (ESTADO_SALA.modo === 'ia') {
        if (turno === 'J1') ficha = 'X';
      } else {
        if (turno === 'J1' && (!ESTADO_SALA.j1_uid || ESTADO_SALA.j1_uid === uid)) ficha = 'X';
        else if (turno === 'J2' && (!ESTADO_SALA.j2_uid || ESTADO_SALA.j2_uid === uid) && !(uid === ESTADO_SALA.j1_uid && !ESTADO_SALA.j2_uid)) ficha = '0';
      }
      if (!ficha) return null;
      ESTADO_SALA.marcas[celda] = ficha;
      ESTADO_SALA.turno = turno === 'J1' ? 'J2' : 'J1';
      renderizarTriqui();
      return prev;
    }

    async function enviarAccion(accion, extra = {}, bloquearRaza = true, rollbackFn = null) {
      if (!CODIGO_SALA) return null;
      if (bloquearRaza && PETICION_EN_VUELO) return null;
      if (bloquearRaza) PETICION_EN_VUELO = true;

      const formData = new URLSearchParams();
      formData.set('ajax', '1');
      formData.set('sala', CODIGO_SALA);
      formData.set('uid', obtenerUid());
      formData.set('apodo', obtenerApodoGuardado() || 'Jugador');
      formData.set('accion', accion);
      for (const [k, v] of Object.entries(extra)) {
        formData.set(k, String(v));
      }

      try {
        const resp = await fetch(window.location.pathname + '?ajax=1&sala=' + encodeURIComponent(CODIGO_SALA), {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: formData.toString(),
          cache: 'no-store',
        });
        const data = await resp.json();
        const dot = document.getElementById('estadoSync');
        if (dot) { dot.textContent = 'Sync Rápido En línea'; dot.classList.remove('reconectando'); }

        if (!data || !data.ok) {
          if (typeof rollbackFn === 'function') rollbackFn();
          mostrarError((data && data.error) ? data.error : 'No se pudo completar la acción.');
          return null;
        }
        mostrarError('');
        if (data.estado) {
          ESTADO_SALA = data.estado;
          ULTIMA_REV_CONOCIDA = Number(data.estado.rev || ULTIMA_REV_CONOCIDA);
          renderizarTodo();
        }
        if (Array.isArray(data.ranking)) {
          RANKING_DATOS = data.ranking;
          renderizarRanking();
        }
        return data;
      } catch (e) {
        if (typeof rollbackFn === 'function') rollbackFn();
        const dot = document.getElementById('estadoSync');
        if (dot) { dot.textContent = 'Sync Reconectando'; dot.classList.add('reconectando'); }
        return null;
      } finally {
        if (bloquearRaza) PETICION_EN_VUELO = false;
      }
    }

    async function sincronizarAhora(mostrarAviso = false, forzarCompleto = false) {
      if (!CODIGO_SALA || SYNC_EN_VUELO) return;
      SYNC_EN_VUELO = true;
      try {
        const sinceParam = (!forzarCompleto && ULTIMA_REV_CONOCIDA > 0) ? ('&since_rev=' + ULTIMA_REV_CONOCIDA) : '';
        const url = window.location.pathname + '?ajax=1&sala=' + encodeURIComponent(CODIGO_SALA)
          + '&uid=' + encodeURIComponent(obtenerUid()) + sinceParam + '&_t=' + Date.now();
        const resp = await fetch(url, { cache: 'no-store' });
        const data = await resp.json();
        const dot = document.getElementById('estadoSync');
        if (dot) { dot.textContent = 'Sync Rápido En línea'; dot.classList.remove('reconectando'); }

        if (data && data.ok) {
          if (data.unchanged) {
            actualizarRelojesVisibles();
          } else if (data.estado) {
            ESTADO_SALA = data.estado;
            ULTIMA_REV_CONOCIDA = Number(data.rev ?? data.estado.rev ?? ULTIMA_REV_CONOCIDA);
            renderizarTodo();
            if (Array.isArray(data.ranking)) {
              RANKING_DATOS = data.ranking;
              renderizarRanking();
            }
          }
        }
        if (mostrarAviso) mostrarToast('Estado sincronizado');
      } catch (e) {
        const dot = document.getElementById('estadoSync');
        if (dot) { dot.textContent = 'Sync Reconectando'; dot.classList.add('reconectando'); }
      } finally {
        SYNC_EN_VUELO = false;
      }
    }

    function cambiarJuego(juego) {
      if (juego !== 'sopa') sopaLimpiarSeleccion();
      if (juego !== 'ajedrez') { AJ_SEL = null; AJ_DESTINOS = []; }
      enviarAccion('cambiar_juego', { juego });
    }
    function cambiarModo(modo) { enviarAccion('cambiar_modo', { modo }); }
    function cambiarDificultad(dificultad) { enviarAccion('cambiar_dificultad', { dificultad }); }

    function jugarCelda(celda) {
      if (!ESTADO_SALA || ESTADO_SALA.ganador || ESTADO_SALA.empate) return;
      if ((ESTADO_SALA.marcas && ESTADO_SALA.marcas[celda]) !== '') return;
      const snapshot = aplicarOptimistaTriqui(celda);
      enviarAccion('jugar_triqui', { celda }, true, snapshot ? () => {
        ESTADO_SALA = snapshot;
        renderizarTriqui();
      } : null);
    }

    function reiniciarTriqui() { enviarAccion('reiniciar_triqui'); }
    function liberarTriqui() { enviarAccion('liberar_triqui'); }

    function nombreQuienAbre(codigoApertura) {
      if (!ESTADO_SALA) return 'Jugador 1';
      const esJ2 = codigoApertura === 'J2';
      if (ESTADO_SALA.juego === 'ppt') return esJ2 ? (ESTADO_SALA.ppt?.ap2 || 'Jugador 2') : (ESTADO_SALA.ppt?.ap1 || 'Jugador 1');
      if (ESTADO_SALA.juego === 'dados') return esJ2 ? (ESTADO_SALA.dados?.ap2 || 'Jugador 2') : (ESTADO_SALA.dados?.ap1 || 'Jugador 1');
      if (ESTADO_SALA.juego === 'ajedrez') return esJ2 ? (ESTADO_SALA.ajedrez?.ap2 || 'Jugador 2') : (ESTADO_SALA.ajedrez?.ap1 || 'Jugador 1');
      return esJ2 ? (ESTADO_SALA.triqui_ap2 || 'Jugador 2') : (ESTADO_SALA.triqui_ap1 || 'Jugador 1');
    }

    function actualizarRelojesVisibles() {
      if (!ESTADO_SALA) return;
      const rx = document.getElementById('relojTiempoX');
      const ro = document.getElementById('relojTiempoO');
      if (rx) rx.textContent = formatearReloj(ESTADO_SALA.reloj_x);
      if (ro) ro.textContent = formatearReloj(ESTADO_SALA.reloj_o);
    }

    function renderizarTriqui() {
      const s = ESTADO_SALA;
      if (!s) return;
      let modo = s.modo || 'clasico';
      if (modo === 'decision') modo = 'clasico';
      const esIa = modo === 'ia';
      const dif = s.dificultad || 'dificil';

      const selModo = document.getElementById('selectModo');
      const selDif = document.getElementById('selectDificultad');
      const reglaTxt = document.getElementById('textoReglaModo');
      if (selModo) selModo.value = modo;
      if (selDif) { selDif.style.display = esIa ? 'inline-block' : 'none'; selDif.value = dif; }
      if (reglaTxt) reglaTxt.textContent = REGLAS_MODO_JS[modo] || REGLAS_MODO_JS.clasico;

      const ap1 = s.triqui_ap1 || 'Jugador 1';
      const ap2 = s.triqui_ap2 || (esIa ? ('IA (' + (dif === 'normal' ? 'Normal' : 'Difícil') + ')') : 'Jugador 2');
      const rc1 = document.getElementById('rolCard1');
      const rc2 = document.getElementById('rolCard2');
      const rn1 = document.getElementById('rolNombre1');
      const rn2 = document.getElementById('rolNombre2');
      if (rn1) rn1.textContent = ap1 + ' (X)';
      if (rn2) rn2.textContent = ap2 + ' (0)';
      if (rc1) rc1.classList.toggle('activo', s.turno === 'J1' && !s.ganador && !s.empate);
      if (rc2) rc2.classList.toggle('activo', s.turno === 'J2' && !s.ganador && !s.empate);

      const relojes = document.getElementById('relojesInfinito');
      if (relojes) relojes.style.display = modo === 'infinito' ? 'grid' : 'none';
      actualizarRelojesVisibles();

      const lbl1 = document.getElementById('lblScore1');
      const lbl2 = document.getElementById('lblScore2');
      const val1 = document.getElementById('valScore1');
      const val2 = document.getElementById('valScore2');
      const valEmp = document.getElementById('valEmpates');
      if (lbl1) lbl1.textContent = ap1 + ' (X)';
      if (lbl2) lbl2.textContent = ap2 + ' (0)';
      if (val1) val1.textContent = String(s.puntos_x || 0);
      if (val2) val2.textContent = String(s.puntos_o || 0);
      if (valEmp) valEmp.textContent = String(s.empates || 0);

      const aviso = document.getElementById('avisoTurno');
      const banner = document.getElementById('bannerEstado');
      const terminado = Boolean(s.ganador || s.empate);

      if (banner) {
        if (terminado && s.mensaje_final) { banner.textContent = s.mensaje_final; banner.style.display = 'block'; }
        else { banner.style.display = 'none'; banner.textContent = ''; }
      }

      const turnoActual = s.turno === 'J2' ? 'J2' : 'J1';
      const nomTurno = turnoActual === 'J2' ? ap2 : ap1;
      const fichaTurno = turnoActual === 'J2' ? '0' : 'X';

      if (aviso) {
        if (terminado) aviso.textContent = 'Ronda finalizada. Pulsa "Siguiente ronda" para alternar apertura.';
        else if (esIa && turnoActual === 'J2') aviso.textContent = 'Turno de la IA (' + fichaTurno + ')...';
        else aviso.textContent = 'Turno de ' + nomTurno + ' (' + fichaTurno + ')';
      }

      const lineaSet = new Set(Array.isArray(s.linea) ? s.linea : []);
      document.querySelectorAll('#tableroTriqui .celda-t').forEach((btn, idx) => {
        const val = (Array.isArray(s.marcas) ? s.marcas[idx] : '') || '';
        btn.textContent = val;
        btn.classList.remove('ficha-x', 'ficha-o', 'ganadora');
        if (val === 'X') btn.classList.add('ficha-x');
        if (val === '0') btn.classList.add('ficha-o');
        if (lineaSet.has(idx)) btn.classList.add('ganadora');
        const bloqueadoPorIaTurno = esIa && turnoActual === 'J2';
        btn.disabled = terminado || val !== '' || bloqueadoPorIaTurno;
      });

      if (!terminado && esIa && turnoActual === 'J2') {
        clearTimeout(renderizarTriqui._iaTimer);
        renderizarTriqui._iaTimer = setTimeout(() => {
          if (ESTADO_SALA && ESTADO_SALA.juego === 'triqui' && ESTADO_SALA.modo === 'ia' && ESTADO_SALA.turno === 'J2' && !ESTADO_SALA.ganador && !ESTADO_SALA.empate) {
            enviarAccion('ia_mover_triqui', {}, false);
          }
        }, 220);
      }
    }

    const ABECEDARIO_AH = 'ABCDEFGHIJKLMNÑOPQRSTUVWXYZ'.split('');
    function construirTecladoAhorcado() {
      const cont = document.getElementById('ahTeclado');
      if (!cont || cont.childElementCount > 0) return;
      ABECEDARIO_AH.forEach((let) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'btn-letra';
        b.dataset.letra = let;
        b.textContent = let;
        b.onclick = () => ahorcadoLetra(let);
        cont.appendChild(b);
      });
    }

    function ahorcadoDefinir() {
      const pInput = document.getElementById('ahPalabraInput');
      const tInput = document.getElementById('ahPistaInput');
      const pal = (pInput ? pInput.value : '').trim();
      const pista = (tInput ? tInput.value : '').trim();
      if (!pal) { mostrarToast('Escribe una palabra para iniciar'); return; }
      enviarAccion('ahorcado_definir', { palabra: pal, pista }).then((res) => {
        if (res && res.ok && pInput) { pInput.value = ''; if (tInput) tInput.value = ''; }
      });
    }
    function ahorcadoAleatoria() { enviarAccion('ahorcado_aleatoria'); }
    function ahorcadoIaInicia() { enviarAccion('ahorcado_ia_inicia'); }
    function ahorcadoLetra(letra) { enviarAccion('ahorcado_letra', { letra }); }

    function renderizarAhorcado() {
      construirTecladoAhorcado();
      const ah = ESTADO_SALA?.ahorcado || {};
      const errores = Number(ah.errores || 0);
      const estado = ah.estado || 'vacio';
      const letras = Array.isArray(ah.letras) ? ah.letras : [];
      const display = Array.isArray(ah.display) ? ah.display : [];

      for (let i = 0; i < 6; i++) {
        const parte = document.getElementById('ahPart' + i);
        const seg = document.getElementById('ahSeg' + i);
        if (parte) parte.classList.toggle('visible', i < errores);
        if (seg) {
          seg.classList.remove('activa-leve', 'activa-alta');
          if (i < errores) seg.classList.add(errores >= 4 ? 'activa-alta' : 'activa-leve');
        }
      }

      const meta = document.getElementById('ahMeta');
      const pista = document.getElementById('ahPista');
      const slots = document.getElementById('ahSlots');
      const resBox = document.getElementById('ahResultado');

      if (meta) {
        meta.textContent = estado === 'vacio'
          ? 'Sin palabra activa. Define una o usa palabra aleatoria / reto IA.'
          : ('Ronda ' + (ah.ronda || 1) + ' · Propuesta por ' + (ah.autor || 'Jugador') + ' · Fallos: ' + errores + '/6');
      }
      if (pista) pista.textContent = ah.pista ? ('Pista: ' + ah.pista) : '';
      if (slots) {
        slots.innerHTML = '';
        if (display.length === 0) {
          slots.innerHTML = '<span class="muted">Esperando palabra...</span>';
        } else {
          display.forEach((ch) => {
            if (ch === ' ') {
              const sp = document.createElement('span');
              sp.className = 'slot-espacio';
              slots.appendChild(sp);
            } else {
              const el = document.createElement('span');
              el.className = 'slot-let';
              el.textContent = ch === '_' ? '' : ch;
              slots.appendChild(el);
            }
          });
        }
      }
      if (resBox) {
        if (estado === 'gano') {
          resBox.textContent = '¡Palabra descubierta (' + (ah.palabra || '') + ')! Ganó ' + (ah.ganador || 'el equipo') + '.';
          resBox.style.display = 'block';
        } else if (estado === 'perdio') {
          resBox.textContent = 'Se agotaron los 6 intentos. La palabra era: ' + (ah.palabra || '');
          resBox.style.display = 'block';
        } else {
          resBox.style.display = 'none';
          resBox.textContent = '';
        }
      }
      const jugando = estado === 'jugando' && !ah.es_autor;
      document.querySelectorAll('#ahTeclado .btn-letra').forEach((btn) => {
        const letBtn = btn.dataset.letra || '';
        const usada = letras.includes(letBtn);
        btn.classList.remove('acierto', 'fallo');
        if (usada) btn.classList.add((ah.palabra || '').includes(letBtn) ? 'acierto' : 'fallo');
        btn.disabled = !jugando || usada;
      });
    }

    function pptSetModo(submodo) { enviarAccion('ppt_set_modo', { submodo }); }
    function pptElegir(jugada) { enviarAccion('ppt_elegir', { jugada }); }
    function pptSiguienteRonda() { enviarAccion('ppt_siguiente_ronda'); }
    function pptLimpiar() { enviarAccion('ppt_limpiar'); }

    function renderizarPpt() {
      const ppt = ESTADO_SALA?.ppt || {};
      const ia = Boolean(ppt.ia_activa);
      const b1 = document.getElementById('btnPptModo1v1');
      const b2 = document.getElementById('btnPptModoIa');
      if (b1) b1.className = ia ? 'btn btn-sec' : 'btn btn-primary';
      if (b2) b2.className = ia ? 'btn btn-violet' : 'btn btn-sec';
      const lbl1 = document.getElementById('pptLbl1');
      const lbl2 = document.getElementById('pptLbl2');
      const v1 = document.getElementById('pptVal1');
      const v2 = document.getElementById('pptVal2');
      const ve = document.getElementById('pptValEmp');
      if (lbl1) lbl1.textContent = ppt.ap1 || 'Jugador 1';
      if (lbl2) lbl2.textContent = ppt.ap2 || (ia ? 'IA' : 'Jugador 2');
      if (v1) v1.textContent = String(ppt.p1 || 0);
      if (v2) v2.textContent = String(ppt.p2 || 0);
      if (ve) ve.textContent = String(ppt.empates || 0);
      const est = document.getElementById('pptEstado');
      const res = document.getElementById('pptResultado');
      const terminado = Boolean(ppt.resultado);
      if (est) {
        if (terminado) est.textContent = 'Ronda ' + (ppt.ronda || 1) + ' resuelta. Pulsa "Siguiente ronda" para rotar apertura.';
        else if (ia) est.textContent = 'Ronda ' + (ppt.ronda || 1) + ' · Vs IA: Elige tu jugada.';
        else {
          const e1 = ppt.j1_eligio ? 'listo' : 'pendiente';
          const e2 = ppt.j2_eligio ? 'listo' : 'pendiente';
          est.textContent = 'Ronda ' + (ppt.ronda || 1) + ' · ' + (ppt.ap1 || 'Jugador 1') + ': ' + e1 + ' · ' + (ppt.ap2 || 'Jugador 2') + ': ' + e2;
        }
      }
      if (res) {
        if (terminado) { res.textContent = ppt.resultado; res.style.display = 'block'; }
        else { res.style.display = 'none'; res.textContent = ''; }
      }
      const yaElegi = (ppt.es_j1 && ppt.j1_eligio) || (ppt.es_j2 && ppt.j2_eligio);
      document.querySelectorAll('.btn-ppt').forEach((btn) => { btn.disabled = terminado || yaElegi; });
    }

    const PATRON_DADO = {
      1: [0,0,0, 0,1,0, 0,0,0],
      2: [1,0,0, 0,0,0, 0,0,1],
      3: [1,0,0, 0,1,0, 0,0,1],
      4: [1,0,1, 0,0,0, 1,0,1],
      5: [1,0,1, 0,1,0, 1,0,1],
      6: [1,0,1, 1,0,1, 1,0,1],
    };

    function dibujarDado(elId, valor) {
      const el = document.getElementById(elId);
      if (!el) return;
      const v = Math.min(6, Math.max(1, Number(valor || 1)));
      const pat = PATRON_DADO[v] || PATRON_DADO[1];
      el.innerHTML = pat.map((on) => '<span class="pip' + (on ? '' : ' off') + '"></span>').join('');
    }

    function dadosSetModo(submodo) { enviarAccion('dados_set_modo', { submodo }); }
    function dadosTirar() { enviarAccion('dados_tirar'); }
    function dadosSiguienteRonda() { enviarAccion('dados_siguiente_ronda'); }
    function dadosLimpiar() { enviarAccion('dados_limpiar'); }

    function renderizarDados() {
      const d = ESTADO_SALA?.dados || {};
      const ia = Boolean(d.ia_activa);
      const b1 = document.getElementById('btnDadosModo1v1');
      const b2 = document.getElementById('btnDadosModoIa');
      if (b1) b1.className = ia ? 'btn btn-sec' : 'btn btn-primary';
      if (b2) b2.className = ia ? 'btn btn-ok' : 'btn btn-sec';
      const n1 = d.ap1 || 'Jugador 1';
      const n2 = d.ap2 || (ia ? 'IA' : 'Jugador 2');
      const lbl1 = document.getElementById('dadosLbl1');
      const lbl2 = document.getElementById('dadosLbl2');
      const nom1 = document.getElementById('dadosNom1');
      const nom2 = document.getElementById('dadosNom2');
      const v1 = document.getElementById('dadosVal1');
      const v2 = document.getElementById('dadosVal2');
      const ve = document.getElementById('dadosValEmp');
      if (lbl1) lbl1.textContent = n1;
      if (lbl2) lbl2.textContent = n2;
      if (nom1) nom1.textContent = n1;
      if (nom2) nom2.textContent = n2;
      if (v1) v1.textContent = String(d.p1 || 0);
      if (v2) v2.textContent = String(d.p2 || 0);
      if (ve) ve.textContent = String(d.empates || 0);
      dibujarDado('dado1A', d.d1_a); dibujarDado('dado1B', d.d1_b);
      dibujarDado('dado2A', d.d2_a); dibujarDado('dado2B', d.d2_b);
      const s1 = document.getElementById('dadosSuma1');
      const s2 = document.getElementById('dadosSuma2');
      if (s1) s1.textContent = Number(d.tirada1 || 0) > 0 ? ('Suma: ' + d.tirada1) : 'Suma: —';
      if (s2) s2.textContent = Number(d.tirada2 || 0) > 0 ? ('Suma: ' + d.tirada2) : 'Suma: —';
      const p1 = document.getElementById('dadosPanel1');
      const p2 = document.getElementById('dadosPanel2');
      const terminado = Boolean(d.resultado);
      if (p1) p1.classList.toggle('turno-ahora', !terminado && d.turno === 'J1');
      if (p2) p2.classList.toggle('turno-ahora', !terminado && d.turno === 'J2');
      const turnoTxt = document.getElementById('dadosTurnoTxt');
      if (turnoTxt) {
        turnoTxt.textContent = terminado
          ? ('Ronda ' + (d.ronda || 1) + ' completa. Pulsa "Siguiente ronda".')
          : ('Ronda ' + (d.ronda || 1) + ' · Le toca tirar a ' + (d.turno === 'J2' ? n2 : n1) + '.');
      }
      const res = document.getElementById('dadosResultado');
      if (res) {
        if (terminado) { res.textContent = d.resultado; res.style.display = 'block'; }
        else { res.style.display = 'none'; res.textContent = ''; }
      }
      const btnTirar = document.getElementById('btnTirarDados');
      if (btnTirar) btnTirar.disabled = terminado || !Boolean(d.puede_tirar);
    }

    const SOPA_FILAS_JS = <?= json_encode(SOPA_FILAS, JSON_UNESCAPED_UNICODE) ?>;
    const SOPA_PALABRAS_JS = <?= json_encode(SOPA_PALABRAS, JSON_UNESCAPED_UNICODE) ?>;
    let SOPA_SELECCION = [];
    let SOPA_ARRASTRANDO = false;

    function sopaSetModo(submodo) { sopaLimpiarSeleccion(); enviarAccion('sopa_set_modo', { submodo }); }
    function sopaUnirseTurno() { enviarAccion('sopa_unirse_turno'); }
    function sopaPasarTurno() { sopaLimpiarSeleccion(); enviarAccion('sopa_pasar_turno'); }
    function sopaNuevaRonda() { sopaLimpiarSeleccion(); enviarAccion('sopa_nueva_ronda'); }
    function sopaLimpiarSeleccion() { SOPA_SELECCION = []; SOPA_ARRASTRANDO = false; pintarSeleccionSopa(); }

    function pintarSeleccionSopa() {
      const keys = new Set(SOPA_SELECCION.map((c) => c.r + ',' + c.c));
      document.querySelectorAll('#sopaGrid .sopa-celda').forEach((el) => {
        el.classList.toggle('seleccionada', keys.has(el.dataset.key || ''));
      });
    }

    function evaluarSeleccionSopa() {
      if (SOPA_SELECCION.length < 3) return;
      const texto = SOPA_SELECCION.map((c) => c.let).join('');
      const rev = texto.split('').reverse().join('');
      const encontradas = new Set(ESTADO_SALA?.sopa?.encontradas || []);
      let match = '';
      if (SOPA_PALABRAS_JS.includes(texto) && !encontradas.has(texto)) match = texto;
      else if (SOPA_PALABRAS_JS.includes(rev) && !encontradas.has(rev)) match = rev;
      if (match) {
        SOPA_SELECCION = [];
        SOPA_ARRASTRANDO = false;
        pintarSeleccionSopa();
        pulsoImpactoVisual();
        mostrarToast('¡Palabra encontrada: ' + match + '!');
        enviarAccion('sopa_marcar_palabra', { palabra: match });
      }
    }

    function manejarClicCeldaSopa(r, c, letVal) {
      if (ESTADO_SALA?.sopa?.modo === 'multi' && !ESTADO_SALA?.sopa?.es_mi_turno) {
        mostrarToast('Es el turno de ' + (ESTADO_SALA?.sopa?.turno_apodo || 'otro jugador'));
        return;
      }
      const idx = SOPA_SELECCION.findIndex((item) => item.r === r && item.c === c);
      if (idx !== -1) { SOPA_SELECCION.splice(idx, 1); pintarSeleccionSopa(); return; }
      SOPA_SELECCION.push({ r, c, let: letVal });
      pintarSeleccionSopa();
      evaluarSeleccionSopa();
    }

    function construirSopaGrid() {
      const grid = document.getElementById('sopaGrid');
      if (!grid || grid.childElementCount > 0) return;
      for (let r = 0; r < SOPA_FILAS_JS.length; r++) {
        const fila = SOPA_FILAS_JS[r] || '';
        for (let c = 0; c < fila.length; c++) {
          const letVal = fila[c];
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'sopa-celda';
          btn.dataset.key = r + ',' + c;
          btn.textContent = letVal;
          btn.addEventListener('pointerdown', (ev) => {
            ev.preventDefault();
            if (btn.disabled) return;
            SOPA_ARRASTRANDO = true;
            manejarClicCeldaSopa(r, c, letVal);
          });
          btn.addEventListener('pointerenter', () => {
            if (!SOPA_ARRASTRANDO || btn.disabled) return;
            if (!SOPA_SELECCION.some((item) => item.r === r && item.c === c)) {
              SOPA_SELECCION.push({ r, c, let: letVal });
              pintarSeleccionSopa();
              evaluarSeleccionSopa();
            }
          });
          grid.appendChild(btn);
        }
      }
      window.addEventListener('pointerup', () => { SOPA_ARRASTRANDO = false; });
    }

    function renderizarSopa() {
      construirSopaGrid();
      const sopa = ESTADO_SALA?.sopa || {};
      const modoMulti = (sopa.modo || 'solo') === 'multi';
      const esMiTurno = modoMulti ? Boolean(sopa.es_mi_turno) : true;
      const encontradas = new Set(Array.isArray(sopa.encontradas) ? sopa.encontradas : []);
      const bSolo = document.getElementById('btnSopaSolo');
      const bMulti = document.getElementById('btnSopaMulti');
      if (bSolo) bSolo.className = modoMulti ? 'btn btn-sec' : 'btn btn-pink';
      if (bMulti) bMulti.className = modoMulti ? 'btn btn-pink' : 'btn btn-sec';
      const info = document.getElementById('sopaTurnoInfo');
      if (info) {
        info.textContent = modoMulti
          ? ('Por turnos · Le toca a: ' + (sopa.turno_apodo || 'Jugador') + ' · Encontradas: ' + encontradas.size + '/' + SOPA_PALABRAS_JS.length)
          : ('Modo Libre · Encontradas: ' + encontradas.size + '/' + SOPA_PALABRAS_JS.length + ' (se marcan al instante al completarlas).');
      }
      document.querySelectorAll('#sopaGrid .sopa-celda').forEach((btn) => { btn.disabled = modoMulti && !esMiTurno; });
      const contPal = document.getElementById('sopaPalabras');
      if (contPal) {
        contPal.innerHTML = SOPA_PALABRAS_JS.map((pal) => '<span class="sopa-tag' + (encontradas.has(pal) ? ' tachada' : '') + '">' + pal + '</span>').join('');
      }
      pintarSeleccionSopa();
    }

    const BLOQUES_COLS = 10, BLOQUES_FILAS = 16;
    const PIEZAS_BLOQUES = [
      [[1,1,1,1]], [[1,1],[1,1]], [[0,1,0],[1,1,1]],
      [[1,0,0],[1,1,1]], [[0,0,1],[1,1,1]], [[0,1,1],[1,1,0]], [[1,1,0],[0,1,1]],
    ];
    let BQ_GRID = [], BQ_PIEZA = null, BQ_PUNTOS = 0, BQ_PAUSA = false, BQ_TIMER = null;

    function crearMatrizBloques() { return Array.from({ length: BLOQUES_FILAS }, () => Array(BLOQUES_COLS).fill(0)); }
    function nuevaPiezaBloques() {
      const idx = Math.floor(Math.random() * PIEZAS_BLOQUES.length);
      const forma = PIEZAS_BLOQUES[idx].map((f) => [...f]);
      return { forma, color: (idx % 5) + 1, x: Math.floor((BLOQUES_COLS - forma[0].length) / 2), y: 0 };
    }
    function colisionBloques(forma, x, y) {
      for (let r = 0; r < forma.length; r++) {
        for (let c = 0; c < forma[r].length; c++) {
          if (!forma[r][c]) continue;
          const nx = x + c, ny = y + r;
          if (nx < 0 || nx >= BLOQUES_COLS || ny >= BLOQUES_FILAS) return true;
          if (ny >= 0 && BQ_GRID[ny][nx]) return true;
        }
      }
      return false;
    }
    function fijarPiezaBloques() {
      if (!BQ_PIEZA) return;
      for (let r = 0; r < BQ_PIEZA.forma.length; r++) {
        for (let c = 0; c < BQ_PIEZA.forma[r].length; c++) {
          if (!BQ_PIEZA.forma[r][c]) continue;
          const ny = BQ_PIEZA.y + r, nx = BQ_PIEZA.x + c;
          if (ny >= 0 && ny < BLOQUES_FILAS && nx >= 0 && nx < BLOQUES_COLS) BQ_GRID[ny][nx] = BQ_PIEZA.color;
        }
      }
      let eliminadas = 0;
      for (let r = BLOQUES_FILAS - 1; r >= 0; r--) {
        if (BQ_GRID[r].every((cel) => cel > 0)) {
          BQ_GRID.splice(r, 1);
          BQ_GRID.unshift(Array(BLOQUES_COLS).fill(0));
          eliminadas++; r++;
        }
      }
      if (eliminadas > 0) {
        BQ_PUNTOS += eliminadas * 100;
        pulsoImpactoVisual();
        enviarAccion('bloques_linea', { lineas: eliminadas }, false);
      }
      BQ_PIEZA = nuevaPiezaBloques();
      if (colisionBloques(BQ_PIEZA.forma, BQ_PIEZA.x, BQ_PIEZA.y)) {
        BQ_GRID = crearMatrizBloques();
        BQ_PIEZA = nuevaPiezaBloques();
      }
    }
    function bloquesMover(dx, dy) {
      if (BQ_PAUSA || !BQ_PIEZA) return;
      const nx = BQ_PIEZA.x + dx, ny = BQ_PIEZA.y + dy;
      if (!colisionBloques(BQ_PIEZA.forma, nx, ny)) { BQ_PIEZA.x = nx; BQ_PIEZA.y = ny; renderizarBloques(); }
      else if (dy > 0) { fijarPiezaBloques(); renderizarBloques(); }
    }
    function bloquesRotar() {
      if (BQ_PAUSA || !BQ_PIEZA) return;
      const filas = BQ_PIEZA.forma.length, cols = BQ_PIEZA.forma[0].length;
      const rotada = Array.from({ length: cols }, (_, c) => Array.from({ length: filas }, (_, r) => BQ_PIEZA.forma[filas - 1 - r][c]));
      if (!colisionBloques(rotada, BQ_PIEZA.x, BQ_PIEZA.y)) { BQ_PIEZA.forma = rotada; renderizarBloques(); }
    }
    function bloquesBajarRapido() {
      if (BQ_PAUSA || !BQ_PIEZA) return;
      while (!colisionBloques(BQ_PIEZA.forma, BQ_PIEZA.x, BQ_PIEZA.y + 1)) BQ_PIEZA.y++;
      fijarPiezaBloques(); renderizarBloques();
    }
    function bloquesReiniciar() { BQ_GRID = crearMatrizBloques(); BQ_PIEZA = nuevaPiezaBloques(); BQ_PUNTOS = 0; BQ_PAUSA = false; renderizarBloques(); }
    function bloquesPausar() { BQ_PAUSA = !BQ_PAUSA; mostrarToast(BQ_PAUSA ? 'Cascada en pausa' : 'Cascada activa'); }

    function renderizarBloques() {
      const cont = document.getElementById('bloquesTablero');
      if (!cont) return;
      if (BQ_GRID.length === 0) BQ_GRID = crearMatrizBloques();
      if (!BQ_PIEZA) BQ_PIEZA = nuevaPiezaBloques();
      const temp = BQ_GRID.map((f) => [...f]);
      for (let r = 0; r < BQ_PIEZA.forma.length; r++) {
        for (let c = 0; c < BQ_PIEZA.forma[r].length; c++) {
          if (!BQ_PIEZA.forma[r][c]) continue;
          const ny = BQ_PIEZA.y + r, nx = BQ_PIEZA.x + c;
          if (ny >= 0 && ny < BLOQUES_FILAS && nx >= 0 && nx < BLOQUES_COLS) temp[ny][nx] = BQ_PIEZA.color;
        }
      }
      if (cont.childElementCount !== BLOQUES_FILAS * BLOQUES_COLS) {
        cont.innerHTML = '';
        for (let i = 0; i < BLOQUES_FILAS * BLOQUES_COLS; i++) {
          const div = document.createElement('div');
          div.className = 'bloque-celda';
          cont.appendChild(div);
        }
      }
      const celdas = cont.children;
      for (let r = 0; r < BLOQUES_FILAS; r++) {
        for (let c = 0; c < BLOQUES_COLS; c++) {
          const val = temp[r][c];
          celdas[r * BLOQUES_COLS + c].className = 'bloque-celda' + (val > 0 ? (' c' + val) : '');
        }
      }
      const stats = document.getElementById('bloquesStats');
      if (stats) stats.textContent = 'Puntos: ' + BQ_PUNTOS + ' · Líneas en sala: ' + Number(ESTADO_SALA?.bloques?.lineas || 0) + (BQ_PAUSA ? ' · PAUSA' : '');
      if (!BQ_TIMER) {
        BQ_TIMER = setInterval(() => {
          if (ESTADO_SALA && ESTADO_SALA.juego === 'bloques' && !BQ_PAUSA && !document.hidden) bloquesMover(0, 1);
        }, 620);
      }
    }

    const GLIFOS_AJEDREZ = { K: '♔', Q: '♕', R: '♖', B: '♗', N: '♘', P: '♙', k: '♚', q: '♛', r: '♜', b: '♝', n: '♞', p: '♟' };
    function ajEsBlanca(p) { return Boolean(p) && p === p.toUpperCase(); }
    function ajEsNegra(p) { return Boolean(p) && p === p.toLowerCase(); }
    function ajCaminoLibre(b, r1, c1, r2, c2) {
      const dr = Math.sign(r2 - r1), dc = Math.sign(c2 - c1);
      let r = r1 + dr, c = c1 + dc;
      while (r !== r2 || c !== c2) { if (b[r][c]) return false; r += dr; c += dc; }
      return true;
    }
    function ajCasillaAtacada(b, tr, tc, bandoAtacante) {
      const atacBlanco = bandoAtacante === 'W';
      for (let r = 0; r < 8; r++) {
        for (let c = 0; c < 8; c++) {
          const p = b[r][c] || '';
          if (!p) continue;
          if (atacBlanco && !ajEsBlanca(p)) continue;
          if (!atacBlanco && !ajEsNegra(p)) continue;
          const tipo = p.toUpperCase(), dr = tr - r, dc = tc - c, adr = Math.abs(dr), adc = Math.abs(dc);
          if (tipo === 'P' && dr === (atacBlanco ? -1 : 1) && adc === 1) return true;
          if (tipo === 'N' && ((adr === 2 && adc === 1) || (adr === 1 && adc === 2))) return true;
          if (tipo === 'B' && adr === adc && adr > 0 && ajCaminoLibre(b, r, c, tr, tc)) return true;
          if (tipo === 'R' && (dr === 0 || dc === 0) && (adr + adc) > 0 && ajCaminoLibre(b, r, c, tr, tc)) return true;
          if (tipo === 'Q' && (dr === 0 || dc === 0 || adr === adc) && (adr + adc) > 0 && ajCaminoLibre(b, r, c, tr, tc)) return true;
          if (tipo === 'K' && adr <= 1 && adc <= 1 && (adr + adc) > 0) return true;
        }
      }
      return false;
    }
    function ajEncontrarRey(b, bando) {
      const obj = bando === 'W' ? 'K' : 'k';
      for (let r = 0; r < 8; r++) for (let c = 0; c < 8; c++) if (b[r][c] === obj) return { r, c };
      return null;
    }
    function ajReyEnJaque(b, bando) {
      const pos = ajEncontrarRey(b, bando);
      if (!pos) return false;
      return ajCasillaAtacada(b, pos.r, pos.c, bando === 'W' ? 'B' : 'W');
    }
    function ajSimularPaso(b, r1, c1, r2, c2) {
      const copia = b.map((f) => [...f]);
      const p = copia[r1][c1] || '', tipo = p.toUpperCase(), blanca = ajEsBlanca(p);
      copia[r2][c2] = p; copia[r1][c1] = '';
      if (tipo === 'K' && r1 === r2 && Math.abs(c2 - c1) === 2) {
        if (c2 === 6) { copia[r1][5] = copia[r1][7]; copia[r1][7] = ''; }
        else if (c2 === 2) { copia[r1][3] = copia[r1][0]; copia[r1][0] = ''; }
      }
      if (tipo === 'P') {
        if (blanca && r2 === 0) copia[r2][c2] = 'Q';
        else if (!blanca && r2 === 7) copia[r2][c2] = 'q';
      }
      return copia;
    }
    function ajMovimientoLegal(b, bando, r1, c1, r2, c2, derechos) {
      if (r1 < 0 || r1 > 7 || c1 < 0 || c1 > 7 || r2 < 0 || r2 > 7 || c2 < 0 || c2 > 7) return false;
      if (r1 === r2 && c1 === c2) return false;
      const p = b[r1][c1] || '';
      if (!p) return false;
      const blanca = ajEsBlanca(p);
      if ((bando === 'W') !== blanca) return false;
      const dest = b[r2][c2] || '';
      if (dest && ajEsBlanca(dest) === blanca) return false;
      const tipo = p.toUpperCase(), dr = r2 - r1, dc = c2 - c1, adr = Math.abs(dr), adc = Math.abs(dc);
      let ok = false;
      if (tipo === 'P') {
        const dir = blanca ? -1 : 1, inicio = blanca ? 6 : 1;
        if (dc === 0 && dr === dir && !dest) ok = true;
        else if (dc === 0 && r1 === inicio && dr === 2 * dir && !dest && !b[r1 + dir][c1]) ok = true;
        else if (adc === 1 && dr === dir && dest) ok = true;
      } else if (tipo === 'R') ok = (dr === 0 || dc === 0) && ajCaminoLibre(b, r1, c1, r2, c2);
      else if (tipo === 'B') ok = (adr === adc) && ajCaminoLibre(b, r1, c1, r2, c2);
      else if (tipo === 'Q') ok = (dr === 0 || dc === 0 || adr === adc) && ajCaminoLibre(b, r1, c1, r2, c2);
      else if (tipo === 'N') ok = (adr === 2 && adc === 1) || (adr === 1 && adc === 2);
      else if (tipo === 'K') {
        if (adr <= 1 && adc <= 1) ok = true;
        else if (dr === 0 && adc === 2 && !ajReyEnJaque(b, bando)) {
          const rival = bando === 'W' ? 'B' : 'W', der = derechos || {};
          if (blanca && r1 === 7 && c1 === 4) {
            if (c2 === 6 && der.WK && !b[7][5] && !b[7][6] && b[7][7] === 'R' && !ajCasillaAtacada(b, 7, 5, rival) && !ajCasillaAtacada(b, 7, 6, rival)) ok = true;
            if (c2 === 2 && der.WQ && !b[7][1] && !b[7][2] && !b[7][3] && b[7][0] === 'R' && !ajCasillaAtacada(b, 7, 3, rival) && !ajCasillaAtacada(b, 7, 2, rival)) ok = true;
          } else if (!blanca && r1 === 0 && c1 === 4) {
            if (c2 === 6 && der.BK && !b[0][5] && !b[0][6] && b[0][7] === 'r' && !ajCasillaAtacada(b, 0, 5, rival) && !ajCasillaAtacada(b, 0, 6, rival)) ok = true;
            if (c2 === 2 && der.BQ && !b[0][1] && !b[0][2] && !b[0][3] && b[0][0] === 'r' && !ajCasillaAtacada(b, 0, 3, rival) && !ajCasillaAtacada(b, 0, 2, rival)) ok = true;
          }
        }
      }
      if (!ok) return false;
      return !ajReyEnJaque(ajSimularPaso(b, r1, c1, r2, c2), bando);
    }
    function ajDestinosLegales(b, bando, r1, c1, derechos) {
      const out = [];
      for (let r2 = 0; r2 < 8; r2++) for (let c2 = 0; c2 < 8; c2++) if (ajMovimientoLegal(b, bando, r1, c1, r2, c2, derechos)) out.push(r2 + ',' + c2);
      return out;
    }

    function ajedrezSetModo(submodo) { AJ_SEL = null; AJ_DESTINOS = []; enviarAccion('ajedrez_set_modo', { submodo }); }
    function ajedrezReiniciar() { AJ_SEL = null; AJ_DESTINOS = []; enviarAccion('ajedrez_reiniciar'); }

    function manejarClicCasillaAjedrez(r, c) {
      const aj = ESTADO_SALA?.ajedrez || {};
      if (aj.fin_estado || !aj.puede_mover) { mostrarToast('Aún no es tu turno en Ajedrez'); return; }
      const b = Array.isArray(aj.tablero) ? aj.tablero : [];
      const turno = aj.turno === 'B' ? 'B' : 'W';
      const der = aj.derechos || {};
      const p = b[r]?.[c] || '';
      const esMia = p && ((turno === 'W') === ajEsBlanca(p));

      if (AJ_SEL) {
        if (AJ_SEL.r === r && AJ_SEL.c === c) { AJ_SEL = null; AJ_DESTINOS = []; renderizarAjedrez(); return; }
        const keyDest = r + ',' + c;
        if (AJ_DESTINOS.includes(keyDest)) {
          const origen = { ...AJ_SEL };
          AJ_SEL = null; AJ_DESTINOS = [];
          enviarAccion('ajedrez_movimiento', { r1: origen.r, c1: origen.c, r2: r, c2: c, es_ia: '0' });
          return;
        }
      }
      if (esMia) { AJ_SEL = { r, c }; AJ_DESTINOS = ajDestinosLegales(b, turno, r, c, der); }
      else { AJ_SEL = null; AJ_DESTINOS = []; }
      renderizarAjedrez();
    }

    function renderizarAjedrez() {
      const aj = ESTADO_SALA?.ajedrez || {};
      const b = Array.isArray(aj.tablero) ? aj.tablero : [];
      const turno = aj.turno === 'B' ? 'B' : 'W';
      const esIa = (aj.modo || '1v1') === 'ia';
      const b1 = document.getElementById('btnAjModo1v1');
      const b2 = document.getElementById('btnAjModoIa');
      if (b1) b1.className = esIa ? 'btn btn-sec' : 'btn btn-teal';
      if (b2) b2.className = esIa ? 'btn btn-teal' : 'btn btn-sec';
      const turnoTxt = document.getElementById('ajedrezTurnoTxt');
      const estadoTxt = document.getElementById('ajedrezEstadoTxt');
      const bannerFin = document.getElementById('ajedrezBannerFin');
      const jugadoresTxt = document.getElementById('ajedrezJugadores');
      const jaqueTxt = document.getElementById('ajedrezJaqueTxt');
      const resumenTxt = document.getElementById('ajedrezResumen');
      if (turnoTxt) turnoTxt.textContent = aj.fin_estado ? 'Partida finalizada' : ('Turno de ' + (turno === 'W' ? 'Blancas' : 'Negras'));
      if (estadoTxt) estadoTxt.textContent = esIa ? 'Modo Vs IA activo · La IA responde automáticamente en su turno.' : 'Modo 1 vs 1 activo · Jaque, mate, ahogado, enroque y coronación.';
      if (bannerFin) {
        if (aj.fin_estado === 'jaque_mate') {
          bannerFin.textContent = '¡Jaque mate! Ganaron ' + (aj.ganador_bando === 'B' ? 'Negras' : 'Blancas') + '.';
          bannerFin.style.display = 'block';
        } else if (aj.fin_estado === 'ahogado') {
          bannerFin.textContent = 'Partida en tablas por ahogado.';
          bannerFin.style.display = 'block';
        } else { bannerFin.style.display = 'none'; bannerFin.textContent = ''; }
      }
      if (jugadoresTxt) jugadoresTxt.textContent = 'Puesto 1: ' + (aj.ap1 || 'Jugador 1') + ' · Puesto 2: ' + (aj.ap2 || (esIa ? 'IA' : 'Jugador 2'));
      if (jaqueTxt) jaqueTxt.textContent = aj.en_jaque ? ('¡JAQUE al rey de ' + (aj.en_jaque === 'W' ? 'Blancas' : 'Negras') + '!') : '';
      if (resumenTxt) resumenTxt.textContent = 'Movimientos: ' + Number(aj.movimientos || 0) + ' · Último: ' + (aj.ultimo_txt || '—');

      const reyJaquePos = aj.en_jaque ? ajEncontrarRey(b, aj.en_jaque) : null;
      const ult = aj.ultimo_mov || null;
      const cont = document.getElementById('ajedrezTablero');
      if (cont) {
        cont.innerHTML = '';
        for (let r = 0; r < 8; r++) {
          for (let c = 0; c < 8; c++) {
            const p = b[r]?.[c] || '';
            const btn = document.createElement('button');
            btn.type = 'button';
            const esClara = (r + c) % 2 === 0;
            btn.className = 'casilla-aj ' + (esClara ? 'clara' : 'oscura');
            if (p) btn.classList.add(ajEsBlanca(p) ? 'pieza-blanca' : 'pieza-negra');
            if (AJ_SEL && AJ_SEL.r === r && AJ_SEL.c === c) btn.classList.add('seleccionada');
            if (AJ_DESTINOS.includes(r + ',' + c)) btn.classList.add('destino-valido');
            if (ult && ((ult.r1 === r && ult.c1 === c) || (ult.r2 === r && ult.c2 === c))) btn.classList.add('ultimo-mov');
            if (reyJaquePos && reyJaquePos.r === r && reyJaquePos.c === c) btn.classList.add('en-jaque');
            if (!aj.puede_mover) btn.classList.add('bloqueada-turno');
            btn.textContent = p ? (GLIFOS_AJEDREZ[p] || p) : '';
            btn.onclick = () => manejarClicCasillaAjedrez(r, c);
            cont.appendChild(btn);
          }
        }
      }
      if (!aj.fin_estado && esIa && turno === aj.bando_ia) {
        clearTimeout(renderizarAjedrez._iaTimer);
        renderizarAjedrez._iaTimer = setTimeout(() => {
          if (ESTADO_SALA && ESTADO_SALA.juego === 'ajedrez' && ESTADO_SALA.ajedrez?.modo === 'ia' && !ESTADO_SALA.ajedrez?.fin_estado && ESTADO_SALA.ajedrez?.turno === ESTADO_SALA.ajedrez?.bando_ia) {
            enviarAccion('ajedrez_movimiento', { es_ia: '1' }, false);
          }
        }, 280);
      }
    }

    function guardarApuesta() {
      const inp = document.getElementById('inputApuesta');
      const txt = (inp ? inp.value : '').trim().slice(0, 120);
      if (!txt) { mostrarToast('Escribe un reto primero'); return; }
      enviarAccion('guardar_apuesta', { apuesta: txt }).then((res) => { if (res && res.ok && inp) inp.value = ''; });
    }
    function limpiarApuesta() { enviarAccion('guardar_apuesta', { apuesta: '' }); }

    function renderizarRanking() {
      const ul = document.getElementById('listaRanking');
      if (!ul) return;
      const lista = Array.isArray(RANKING_DATOS) ? RANKING_DATOS : [];
      if (lista.length === 0) {
        ul.innerHTML = '<li class="hist-item"><span class="muted">Aún no hay puntos registrados esta semana.</span></li>';
        return;
      }
      ul.innerHTML = lista.map((item, idx) => {
        const pos = idx + 1;
        const medalla = pos === 1 ? '🥇' : (pos === 2 ? '🥈' : (pos === 3 ? '🥉' : ('#' + pos)));
        const topClass = pos <= 3 ? (' top-' + pos) : '';
        const nom = String(item.apodo || 'Jugador').replace(/[<>&"]/g, '');
        return '<li class="rank-item' + topClass + '"><span class="rank-jugador"><strong>' + medalla + '</strong> <span>' + nom + '</span></span><span class="rank-metrica"><span class="badge-juego">' + Number(item.victorias || 0) + ' vic.</span><span class="rank-pts">' + Number(item.puntos || 0) + ' pts</span></span></li>';
      }).join('');
    }

    function renderizarHistorial() {
      const ul = document.getElementById('listaHistorial');
      if (!ul) return;
      const hist = Array.isArray(ESTADO_SALA?.historial) ? ESTADO_SALA.historial : [];
      if (hist.length === 0) {
        ul.innerHTML = '<li class="hist-item"><span class="muted">Sin actividad todavía.</span></li>';
        return;
      }
      const recientes = hist.slice(-10).reverse();
      ul.innerHTML = recientes.map((linea) => {
        const safe = String(linea || '').replace(/[<>&"]/g, '');
        return '<li class="hist-item"><span class="hist-texto">' + safe + '</span></li>';
      }).join('');
    }

    function renderizarTodo() {
      const s = ESTADO_SALA;
      if (!s) return;
      const juego = s.juego || 'triqui';
      aplicarTemaPorJuego(juego);
      const selJuego = document.getElementById('selectJuego');
      if (selJuego && selJuego.value !== juego) selJuego.value = juego;
      const titulo = document.getElementById('tituloJuego');
      if (titulo) titulo.textContent = 'Sala ' + (s.codigo || CODIGO_SALA) + ' · ' + (NOMBRES_JUEGO_JS[juego] || 'Triqui');

      const badgeAp = document.getElementById('badgeApertura');
      if (badgeAp) badgeAp.textContent = 'Abre: ' + nombreQuienAbre(s.quien_abre || 'J1');

      const badgeRacha = document.getElementById('badgeRacha');
      if (badgeRacha) {
        const r = s.racha || {};
        badgeRacha.textContent = (r.quien && Number(r.num || 0) >= 2) ? ('Racha: ' + r.quien + ' (' + r.num + ')') : '';
      }

      const paneles = {
        triqui: 'panelTriqui', ahorcado: 'panelAhorcado', ppt: 'panelPpt',
        dados: 'panelDados', sopa: 'panelSopa', bloques: 'panelBloques', ajedrez: 'panelAjedrez',
      };
      for (const [k, id] of Object.entries(paneles)) {
        const el = document.getElementById(id);
        if (el) el.style.display = (k === juego) ? 'block' : 'none';
      }

      if (juego === 'triqui') renderizarTriqui();
      else if (juego === 'ahorcado') renderizarAhorcado();
      else if (juego === 'ppt') renderizarPpt();
      else if (juego === 'dados') renderizarDados();
      else if (juego === 'sopa') renderizarSopa();
      else if (juego === 'bloques') renderizarBloques();
      else if (juego === 'ajedrez') renderizarAjedrez();

      const placa = document.getElementById('apuestaPlaca');
      if (placa) placa.textContent = s.apuesta ? ('Reto de sala: ' + s.apuesta) : 'Sin reto fijado por ahora.';

      renderizarRanking();
      renderizarHistorial();
    }

    document.addEventListener('keydown', (ev) => {
      if (ev.key === 'Escape') { cerrarLightbox(); return; }
      const tag = document.activeElement ? document.activeElement.tagName : '';
      if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
      if (ESTADO_SALA && ESTADO_SALA.juego === 'bloques') {
        if (ev.key === 'ArrowLeft' || ev.key === 'a' || ev.key === 'A') { ev.preventDefault(); bloquesMover(-1, 0); }
        else if (ev.key === 'ArrowRight' || ev.key === 'd' || ev.key === 'D') { ev.preventDefault(); bloquesMover(1, 0); }
        else if (ev.key === 'ArrowDown' || ev.key === 's' || ev.key === 'S') { ev.preventDefault(); bloquesMover(0, 1); }
        else if (ev.key === 'ArrowUp' || ev.key === 'w' || ev.key === 'W') { ev.preventDefault(); bloquesRotar(); }
        else if (ev.code === 'Space') { ev.preventDefault(); bloquesBajarRapido(); }
      }
    });

    window.addEventListener('resize', () => { inicializarMundo(); });

    (function init() {
      obtenerUid();
      const apBox = document.getElementById('inputApodo');
      const apGuardado = obtenerApodoGuardado();
      if (apBox && apGuardado) apBox.value = apGuardado;

      try {
        const escGuardado = window.localStorage.getItem('jg_escenario_v1') || 'auto';
        MODO_ESCENARIO_PREF = escGuardado;
        const selEsc = document.getElementById('selectEscenarioMundo');
        if (selEsc) selEsc.value = escGuardado;

        const pielGuardada = window.localStorage.getItem('jg_piel_v1') || 'defecto';
        const selPiel = document.getElementById('selectPielVisual');
        if (selPiel) selPiel.value = pielGuardada;
        aplicarPielVisual();

        if (window.localStorage.getItem('jg_contraste_v1') === '1') {
          document.body.classList.add('alto-contraste');
        }
      } catch (e) {}

      inicializarMundo();
      actualizarEtiquetaEscenario();
      requestAnimationFrame(actualizarYRenderizarMundo);

      actualizarOpcionModoInicio();
      renderizarRanking();

      if (CODIGO_SALA && ESTADO_SALA) {
        renderizarTodo();
        setInterval(() => { if (!document.hidden) sincronizarAhora(false, false); }, 1100);
        setInterval(() => {
          if (!document.hidden && ESTADO_SALA?.juego === 'triqui' && ESTADO_SALA?.modo === 'infinito' && !ESTADO_SALA?.ganador && !ESTADO_SALA?.empate) {
            actualizarRelojesVisibles();
          }
        }, 1000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) sincronizarAhora(false, true); });
      }
    })();
  </script>
</body>
</html>