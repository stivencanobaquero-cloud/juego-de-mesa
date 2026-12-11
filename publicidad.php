<?php
declare(strict_types=1);

/**
 * Configura aquí tus anuncios de imagen o video.
 * Tipos admitidos: 'imagen', 'video' o 'texto'.
 * Coloca tus archivos en una carpeta como /ads/banner.jpg o /ads/promo.mp4
 */
const ANUNCIOS_CONFIG = [
    'inicio' => [
        'etiqueta' => 'Publicidad',
        'tipo' => 'texto', // Cambia a 'imagen' o 'video' cuando tengas tu archivo
        'src' => 'ads/banner-inicio.jpg',
        'poster' => 'ads/poster-inicio.jpg',
        'titulo' => 'Espacio publicitario · Imagen o Video',
        'texto' => 'Edita publicidad.php para mostrar una imagen o video promocional sin tocar index.php.',
        'link' => '',
    ],
    'lateral' => [
        'etiqueta' => 'Patrocinado',
        'tipo' => 'texto', // Cambia a 'imagen' o 'video' cuando tengas tu archivo
        'src' => 'ads/promo-lateral.mp4',
        'poster' => 'ads/poster-lateral.jpg',
        'titulo' => 'Torneos y retos en vivo',
        'texto' => 'Configura aquí tu banner o clip corto para el panel lateral.',
        'link' => '',
    ],
    'sala' => [
        'etiqueta' => 'Publicidad',
        'tipo' => 'texto', // Cambia a 'imagen' o 'video' cuando tengas tu archivo
        'src' => 'ads/banner-sala.jpg',
        'poster' => '',
        'titulo' => 'Patrocina esta sala',
        'texto' => 'Comparte el enlace de la sala o muestra aquí tu marca en imagen o video.',
        'link' => '',
    ],
];

function renderizarPublicidad(string $slot): void {
    $cfg = ANUNCIOS_CONFIG[$slot] ?? [
        'etiqueta' => 'Publicidad',
        'tipo' => 'texto',
        'src' => '',
        'poster' => '',
        'titulo' => 'Espacio publicitario',
        'texto' => '',
        'link' => '',
    ];

    $etiqueta = htmlspecialchars((string) ($cfg['etiqueta'] ?? 'Publicidad'), ENT_QUOTES, 'UTF-8');
    $tipo = (string) ($cfg['tipo'] ?? 'texto');
    $srcRaw = trim((string) ($cfg['src'] ?? ''));
    $posterRaw = trim((string) ($cfg['poster'] ?? ''));
    $titulo = htmlspecialchars((string) ($cfg['titulo'] ?? ''), ENT_QUOTES, 'UTF-8');
    $texto = htmlspecialchars((string) ($cfg['texto'] ?? ''), ENT_QUOTES, 'UTF-8');
    $linkRaw = trim((string) ($cfg['link'] ?? ''));

    $esUrlExterna = preg_match('#^https?://#i', $srcRaw) === 1;
    $archivoLocalExiste = (!$esUrlExterna && $srcRaw !== '' && is_file(__DIR__ . '/' . ltrim($srcRaw, '/\\')));
    $srcEsc = htmlspecialchars($srcRaw, ENT_QUOTES, 'UTF-8');
    $posterEsc = htmlspecialchars($posterRaw, ENT_QUOTES, 'UTF-8');
    $linkValido = preg_match('#^https?://#i', $linkRaw) === 1 ? htmlspecialchars($linkRaw, ENT_QUOTES, 'UTF-8') : '';

    echo '<div class="ad-box" aria-label="' . $etiqueta . '">';
    echo '<span class="ad-tag">' . $etiqueta . '</span>';

    if ($linkValido !== '') {
        echo '<a href="' . $linkValido . '" target="_blank" rel="noopener noreferrer" style="text-decoration:none;color:inherit;display:block;">';
    }

    if ($tipo === 'imagen' && ($esUrlExterna || $archivoLocalExiste) && $srcEsc !== '') {
        echo '<img class="ad-media" src="' . $srcEsc . '" alt="' . ($titulo !== '' ? $titulo : $etiqueta) . '" loading="lazy" />';
        if ($titulo !== '') {
            echo '<div class="ad-caption-title">' . $titulo . '</div>';
        }
        if ($texto !== '') {
            echo '<p class="muted ad-caption-text">' . $texto . '</p>';
        }
    } elseif ($tipo === 'video' && ($esUrlExterna || $archivoLocalExiste) && $srcEsc !== '') {
        $posterAttr = $posterEsc !== '' ? ' poster="' . $posterEsc . '"' : '';
        echo '<video class="ad-media" src="' . $srcEsc . '"' . $posterAttr . ' controls muted loop playsinline preload="metadata"></video>';
        if ($titulo !== '') {
            echo '<div class="ad-caption-title">' . $titulo . '</div>';
        }
        if ($texto !== '') {
            echo '<p class="muted ad-caption-text">' . $texto . '</p>';
        }
    } else {
        if ($titulo !== '') {
            echo '<h3 style="margin-bottom:4px;">' . $titulo . '</h3>';
        }
        if ($texto !== '') {
            echo '<p class="muted" style="margin:0;">' . $texto . '</p>';
        }
        if (($tipo === 'imagen' || $tipo === 'video') && $srcEsc !== '') {
            echo '<p class="muted" style="margin:6px 0 0;font-size:0.78rem;">Archivo pendiente en: <code>' . $srcEsc . '</code></p>';
        }
    }

    if ($linkValido !== '') {
        echo '</a>';
    }

    echo '</div>';
}