<?php

require __DIR__ . '/bootstrap.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$base = demo_base();
$rawPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$rawPath = is_string($rawPath) && $rawPath !== '' ? $rawPath : '/';

if ($base !== '' && ($rawPath === $base || strpos($rawPath, $base . '/') === 0)) {
    $rawPath = substr($rawPath, strlen($base));
    $rawPath = $rawPath === '' || $rawPath === false ? '/' : $rawPath;
}

$path = '/' . trim($rawPath, '/');
$url = function ($target) use ($base) {
    return $base . $target;
};
$pageUrl = function ($target) use ($base) {
    return $base . rtrim($target, '/') . '/';
};

$properties = [
    'casa-1' => [
        'name' => 'Casa en Condominio Los Robles',
        'price' => 'UF 8.900',
        'meta' => '4 dormitorios · 3 baños · 220 m²',
        'description' => 'Amplia casa de dos pisos con jardín, terraza y quincho. Ubicada en un condominio tranquilo con acceso controlado y áreas verdes.',
        'features' => ['Jardín de 180 m²', 'Quincho equipado', 'Estacionamiento para 2 autos', 'Acceso controlado 24/7'],
        'theme' => 'theme-green',
    ],
    'departamento-2' => [
        'name' => 'Departamento con vista al parque',
        'price' => 'UF 4.650',
        'meta' => '2 dormitorios · 2 baños · 78 m²',
        'description' => 'Luminoso departamento en piso 12 con vista despejada al parque. Edificio con piscina, gimnasio y sala de coworking.',
        'features' => ['Vista al parque', 'Piscina y gimnasio', 'Bodega y estacionamiento', 'Gastos comunes bajos'],
        'theme' => 'theme-sand',
    ],
];

$route = $path;
$selectedProperty = null;

if (strpos($path, '/propiedades/') === 0) {
    $slug = substr($path, strlen('/propiedades/'));

    if (isset($properties[$slug])) {
        $selectedProperty = $properties[$slug];
        $selectedProperty['slug'] = $slug;
        $route = '/propiedades/detalle';
    }
}

$pages = [
    '/' => [
        'nav' => 'Inicio',
        'title' => 'Encuentra un lugar para vivir',
        'eyebrow' => 'Corredora de propiedades',
        'scenario' => 'El popup de <code>target_pages: ["/"]</code> se muestra al cargar con prioridad 20. Además, en esta página se ven las posiciones <code>top_bar</code>, <code>homepage_hero</code> y <code>footer</code>.',
    ],
    '/propiedades' => [
        'nav' => 'Propiedades',
        'title' => 'Propiedades destacadas',
        'eyebrow' => 'Catálogo',
        'scenario' => 'Este popup tiene <code>trigger: delay</code> con <code>trigger_delay: 2</code> y coincide solo con <code>/propiedades</code>. Además se muestran <code>top_bar</code>, <code>below_header</code> y <code>footer</code>.',
    ],
    '/propiedades/detalle' => [
        'nav' => 'Propiedades',
        'title' => $selectedProperty ? $selectedProperty['name'] : 'Propiedad',
        'eyebrow' => 'Detalle de propiedad',
        'scenario' => 'Este popup usa <code>target_pages: ["/propiedades/*"]</code> y <code>trigger: exit_intent</code>. En escritorio, mueve el cursor fuera de la ventana por el borde superior; en táctil aparece a los 15 segundos. También verás <code>top_bar</code>, <code>below_header</code> y <code>footer</code>.',
    ],
    '/contacto' => [
        'nav' => 'Contacto',
        'title' => 'Conversemos sobre tu próxima propiedad',
        'eyebrow' => 'Contacto',
        'scenario' => 'Este popup tiene <code>is_dismissible: 0</code>: se puede cerrar, pero no se guarda el descarte, así que vuelve a aparecer en cada visita a <code>/contacto</code>. También verás <code>top_bar</code> y <code>footer</code>.',
    ],
    '/nosotros' => [
        'nav' => 'Nosotros',
        'title' => 'Una corredora cercana, con mirada local',
        'eyebrow' => 'Nosotros',
        'scenario' => 'Esta página no tiene un popup propio. Se muestra el aviso global de menor prioridad (5), que coincide con todas las páginas porque su <code>target_pages</code> está vacío. También verás <code>top_bar</code> y <code>footer</code>.',
    ],
    '/posiciones' => [
        'nav' => 'Posiciones',
        'title' => 'Las cinco posiciones de un aviso',
        'eyebrow' => 'Placements',
        'scenario' => 'Esta página reúne todas las posiciones disponibles: <code>top_bar</code>, <code>below_header</code>, <code>homepage_hero</code>, <code>footer</code> y el <code>popup</code> modal. Cada bloque llama a <code>allForDisplay($placement, $path)</code> por separado.',
    ],
];

if (!isset($pages[$route])) {
    http_response_code(404);
    $route = '/404';
    $pages[$route] = [
        'nav' => '',
        'title' => 'Página no encontrada',
        'eyebrow' => 'Error 404',
        'scenario' => 'Ruta de demostración no encontrada. Usa la navegación superior para volver a los escenarios disponibles.',
    ];
}

$page = $pages[$route];
$active = function ($href) use ($path, $route) {
    if ($href === '/propiedades') {
        return strpos($path, '/propiedades') === 0;
    }

    return $path === $href;
};
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= h($page['title']) ?> · Terranova Propiedades</title>
    <link rel="stylesheet" href="<?= h($base) ?>/assets/style.css">
    <script src="/public/announcements.js" data-endpoint="<?= h($base) ?>/api.php" defer></script>
    <script src="<?= h($base) ?>/assets/placements.js" data-endpoint="<?= h($base) ?>/api.php" defer></script>
</head>
<body>
    <div class="demo-bar">
        <div class="demo-bar-inner">
            <span class="demo-badge">DEMO</span>
            <span class="demo-bar-text"><strong>announcements-core</strong> · avisos con ubicación, vigencia, prioridad y páginas de destino</span>
            <button type="button" id="reset-dismissed" class="demo-reset">Limpiar descartes</button>
        </div>
    </div>

    <div class="placement-slot placement-slot-top-bar" data-announcement-placement="top_bar"></div>

    <header class="site-header">
        <div class="container header-inner">
            <a class="brand" href="<?= h($pageUrl('/')) ?>" aria-label="Terranova Propiedades, inicio">
                <span class="brand-mark" aria-hidden="true">
                    <svg viewBox="0 0 32 32" width="28" height="28" fill="none">
                        <path d="M4 16 16 5l12 11" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
                        <path d="M8 15v11h16V15" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>
                        <path d="M13 26v-7h6v7" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round"/>
                    </svg>
                </span>
                <span class="brand-name">Terranova</span>
                <span class="brand-sub">Propiedades</span>
            </a>

            <nav class="main-nav" aria-label="Navegación principal">
                <?php foreach (['/' => 'Inicio', '/propiedades' => 'Propiedades', '/posiciones' => 'Posiciones', '/contacto' => 'Contacto', '/nosotros' => 'Nosotros'] as $href => $label): ?>
                    <a href="<?= h($pageUrl($href)) ?>" class="<?= $active($href) ? 'is-active' : '' ?>"><?= h($label) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
    </header>

    <div class="placement-slot placement-slot-below-header" data-announcement-placement="below_header"></div>

    <main>
        <?php if ($route === '/'): ?>
            <section class="hero">
                <div class="container hero-placement-slot">
                    <div class="placement-slot" data-announcement-placement="homepage_hero"></div>
                </div>
                <div class="container hero-inner">
                    <div class="hero-copy">
                        <p class="eyebrow"><?= h($page['eyebrow']) ?></p>
                        <h1><?= h($page['title']) ?></h1>
                        <p class="lede">Casas y departamentos seleccionados con acompañamiento real: visitas, negociación, financiamiento y escrituración.</p>
                        <div class="actions">
                            <a class="button" href="<?= h($pageUrl('/propiedades')) ?>">Ver propiedades</a>
                            <a class="button button-ghost" href="<?= h($pageUrl('/contacto')) ?>">Hablar con un asesor</a>
                        </div>
                    </div>
                    <div class="hero-art" aria-hidden="true">
                        <div class="hero-art-card">
                            <span class="hero-art-kicker">Destacado</span>
                            <strong>Casa en Los Robles</strong>
                            <span>4 dorm · 220 m² · UF 8.900</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="container section">
                <div class="feature-grid">
                    <article class="feature-card">
                        <span class="feature-icon">01</span>
                        <h2>Propiedades verificadas</h2>
                        <p>Revisamos documentación, superficie y estado antes de publicar cada propiedad.</p>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon">02</span>
                        <h2>Acompañamiento completo</h2>
                        <p>Te guiamos desde la primera visita hasta la firma de la escritura.</p>
                    </article>
                    <article class="feature-card">
                        <span class="feature-icon">03</span>
                        <h2>Financiamiento claro</h2>
                        <p>Simulamos tu crédito y comparamos alternativas sin letra chica.</p>
                    </article>
                </div>
            </section>
        <?php elseif ($route === '/propiedades'): ?>
            <section class="container page-head">
                <p class="eyebrow"><?= h($page['eyebrow']) ?></p>
                <h1><?= h($page['title']) ?></h1>
                <p class="lede">Explora una pequeña selección de propiedades disponibles. Entra al detalle para ver otra variante del popup.</p>
            </section>

            <section class="container section-tight">
                <div class="property-grid">
                    <?php foreach ($properties as $slug => $property): ?>
                        <article class="property-card">
                            <a class="property-media <?= h($property['theme']) ?>" href="<?= h($pageUrl('/propiedades/' . rawurlencode($slug))) ?>" aria-label="Ver <?= h($property['name']) ?>">
                                <span class="property-tag">Disponible</span>
                                <svg viewBox="0 0 360 220" aria-hidden="true" preserveAspectRatio="none">
                                    <path d="M28 176h304" stroke="rgba(255,255,255,.55)" stroke-width="2"/>
                                    <path d="M84 176V98l78-48 78 48v78" fill="rgba(255,255,255,.22)" stroke="rgba(255,255,255,.8)" stroke-width="2.5" stroke-linejoin="round"/>
                                    <path d="M150 176v-44h24v44" fill="rgba(255,255,255,.55)"/>
                                    <rect x="108" y="112" width="18" height="18" rx="3" fill="rgba(255,255,255,.65)"/>
                                    <rect x="196" y="112" width="18" height="18" rx="3" fill="rgba(255,255,255,.65)"/>
                                    <circle cx="286" cy="66" r="20" fill="rgba(255,255,255,.35)"/>
                                </svg>
                            </a>
                            <div class="property-body">
                                <div class="property-topline">
                                    <span><?= h($property['price']) ?></span>
                                    <span><?= h($property['meta']) ?></span>
                                </div>
                                <h2><a href="<?= h($pageUrl('/propiedades/' . rawurlencode($slug))) ?>"><?= h($property['name']) ?></a></h2>
                                <p><?= h($property['description']) ?></p>
                                <a class="text-link" href="<?= h($pageUrl('/propiedades/' . rawurlencode($slug))) ?>">Ver detalle →</a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php elseif ($route === '/propiedades/detalle' && $selectedProperty): ?>
            <section class="container page-head page-head-compact">
                <p class="breadcrumb"><a href="<?= h($pageUrl('/propiedades')) ?>">Propiedades</a> / <?= h($selectedProperty['name']) ?></p>
                <h1><?= h($selectedProperty['name']) ?></h1>
                <p class="lede"><?= h($selectedProperty['meta']) ?> · <?= h($selectedProperty['price']) ?></p>
            </section>

            <section class="container section-tight detail-layout">
                <div class="detail-media <?= h($selectedProperty['theme']) ?>" aria-hidden="true">
                    <svg viewBox="0 0 640 420" preserveAspectRatio="none">
                        <path d="M70 340h500" stroke="rgba(255,255,255,.55)" stroke-width="2"/>
                        <path d="M160 340V196l160-100 160 100v144" fill="rgba(255,255,255,.22)" stroke="rgba(255,255,255,.85)" stroke-width="3" stroke-linejoin="round"/>
                        <path d="M292 340v-88h56v88" fill="rgba(255,255,255,.6)"/>
                        <rect x="202" y="216" width="44" height="40" rx="5" fill="rgba(255,255,255,.65)"/>
                        <rect x="392" y="216" width="44" height="40" rx="5" fill="rgba(255,255,255,.65)"/>
                        <circle cx="498" cy="116" r="34" fill="rgba(255,255,255,.35)"/>
                    </svg>
                </div>

                <div class="detail-panel">
                    <h2>Sobre esta propiedad</h2>
                    <p><?= h($selectedProperty['description']) ?></p>
                    <ul class="check-list">
                        <?php foreach ($selectedProperty['features'] as $feature): ?>
                            <li><?= h($feature) ?></li>
                        <?php endforeach; ?>
                    </ul>
                    <a class="button" href="<?= h($pageUrl('/contacto')) ?>">Agendar una visita</a>
                </div>
            </section>
        <?php elseif ($route === '/contacto'): ?>
            <section class="container page-head">
                <p class="eyebrow"><?= h($page['eyebrow']) ?></p>
                <h1><?= h($page['title']) ?></h1>
                <p class="lede">Cuéntanos qué buscas y te responderemos con opciones concretas.</p>
            </section>

            <section class="container section-tight contact-layout">
                <form class="contact-form" onsubmit="event.preventDefault(); document.getElementById('form-status').textContent = 'Formulario de demostración: el envío está desactivado.';">
                    <label>
                        Nombre
                        <input type="text" name="name" placeholder="Tu nombre" autocomplete="name">
                    </label>
                    <label>
                        Correo electrónico
                        <input type="email" name="email" placeholder="tu@correo.cl" autocomplete="email">
                    </label>
                    <label>
                        ¿Qué estás buscando?
                        <textarea name="message" rows="4" placeholder="Ej: casa de 3 dormitorios cerca de un colegio"></textarea>
                    </label>
                    <button type="submit" class="button">Enviar mensaje</button>
                    <p id="form-status" class="form-status" role="status"></p>
                </form>

                <aside class="contact-aside">
                    <h2>Atención</h2>
                    <p><strong>Lunes a viernes</strong><br>09:00 a 18:30</p>
                    <p><strong>Sábado</strong><br>10:00 a 14:00</p>
                    <p><strong>Teléfono</strong><br>+56 2 5555 0101</p>
                    <p><strong>Correo</strong><br>hola@terranova.demo</p>
                </aside>
            </section>
        <?php elseif ($route === '/nosotros'): ?>
            <section class="container page-head">
                <p class="eyebrow"><?= h($page['eyebrow']) ?></p>
                <h1><?= h($page['title']) ?></h1>
                <p class="lede">Somos un equipo pequeño que conoce cada barrio y acompaña cada decisión con información clara.</p>
            </section>

            <section class="container section-tight two-column">
                <div class="prose">
                    <h2>Nuestra forma de trabajar</h2>
                    <p>Escuchamos lo que necesitas, filtramos opciones realistas y coordinamos visitas sin apuro. Antes de ofertar, revisamos antecedentes y costos asociados para que no haya sorpresas.</p>
                    <p>Esta página existe en la demo para mostrar un caso sin aviso específico: entra el aviso global de menor prioridad, configurado con <code>target_pages</code> vacío para aplicar a todas las páginas.</p>
                </div>
                <div class="stat-stack">
                    <div class="stat-card"><strong>12 años</strong><span>de experiencia local</span></div>
                    <div class="stat-card"><strong>300+</strong><span>familias acompañadas</span></div>
                    <div class="stat-card"><strong>48 h</strong><span>para coordinar una visita</span></div>
                </div>
            </section>
        <?php elseif ($route === '/posiciones'): ?>
            <section class="container page-head">
                <p class="eyebrow"><?= h($page['eyebrow']) ?></p>
                <h1><?= h($page['title']) ?></h1>
                <p class="lede">Todas las posiciones usan el mismo modelo de aviso. Cambia <code>placement</code> y el front decide dónde montarlo; el servicio filtra por ubicación, vigencia y página.</p>
            </section>

            <section class="container section-tight">
                <div class="placement-stage">
                    <div class="placement-stage-head">
                        <span class="placement-chip">homepage_hero</span>
                        <span>Banner destacado dentro del hero de la portada.</span>
                    </div>
                    <div class="placement-slot" data-announcement-placement="homepage_hero"></div>
                </div>
            </section>

            <section class="container section-tight">
                <div class="placement-guide">
                    <article class="placement-guide-card">
                        <span class="placement-chip">top_bar</span>
                        <h2>Franja superior</h2>
                        <p>Ocupa el borde superior del sitio. En esta demo muestra el horario especial en todas las páginas.</p>
                        <code>allForDisplay('top_bar', $path)</code>
                    </article>
                    <article class="placement-guide-card">
                        <span class="placement-chip">below_header</span>
                        <h2>Bajo el header</h2>
                        <p>Franja contextual para promociones o avisos de sección. Aparece en <code>/propiedades</code>, <code>/propiedades/*</code> y aquí.</p>
                        <code>allForDisplay('below_header', $path)</code>
                    </article>
                    <article class="placement-guide-card">
                        <span class="placement-chip">homepage_hero</span>
                        <h2>Hero de portada</h2>
                        <p>Banner promocional con imagen para el hero. En esta demo se muestra en <code>/</code> y en esta página.</p>
                        <code>allForDisplay('homepage_hero', $path)</code>
                    </article>
                    <article class="placement-guide-card">
                        <span class="placement-chip">footer</span>
                        <h2>Sobre el pie</h2>
                        <p>Bloque de llamado a la acción antes del footer. Aquí se muestra en todas las páginas.</p>
                        <code>allForDisplay('footer', $path)</code>
                    </article>
                    <article class="placement-guide-card placement-guide-card-wide">
                        <span class="placement-chip">popup</span>
                        <h2>Modal centrado</h2>
                        <p>Se abre sobre la página con <code>public/announcements.js</code>; soporta <code>page_load</code>, <code>delay</code>, <code>exit_intent</code> y recuerda el descarte por versión. Aparece al cargar esta página.</p>
                        <code>allForDisplay('popup', $path)</code>
                    </article>
                </div>
            </section>
        <?php else: ?>
            <section class="container page-head">
                <p class="eyebrow"><?= h($page['eyebrow']) ?></p>
                <h1><?= h($page['title']) ?></h1>
                <p class="lede">La ruta solicitada no forma parte de esta demo.</p>
                <div class="actions">
                    <a class="button" href="<?= h($pageUrl('/')) ?>">Volver al inicio</a>
                </div>
            </section>
        <?php endif; ?>

        <section class="container section-tight">
            <div class="demo-note">
                <span class="demo-note-label">Aviso esperado en esta página</span>
                <p><?= $page['scenario'] ?></p>
            </div>
        </section>
    </main>

    <div class="placement-slot placement-slot-footer" data-announcement-placement="footer"></div>

    <footer class="site-footer">
        <div class="container footer-inner">
            <div>
                <strong>Terranova Propiedades</strong>
                <p>Demo visual de <code>announcements-core</code>: los avisos salen de <code>/api.php</code> y se montan en su posición; el popup usa <code>public/announcements.js</code>.</p>
            </div>
            <a href="<?= h($url('/api.php')) ?>?placement=popup&amp;path=<?= h(rawurlencode($path)) ?>" target="_blank" rel="noopener">Ver JSON actual</a>
        </div>

        <div class="container">
            <details class="api-debug">
                <summary>Ver respuesta de <code>/api.php</code> para esta página</summary>
                <pre id="api-preview">Cargando…</pre>
            </details>
        </div>
    </footer>

    <script>
        (function () {
            var preview = document.getElementById('api-preview');

            if (preview) {
                fetch('<?= h($base) ?>/api.php?placement=popup&path=' + encodeURIComponent(window.location.pathname))
                    .then(function (response) { return response.json(); })
                    .then(function (data) { preview.textContent = JSON.stringify(data, null, 2); })
                    .catch(function () { preview.textContent = 'No se pudo consultar la API.'; });
            }

            var reset = document.getElementById('reset-dismissed');

            if (reset) {
                reset.addEventListener('click', function () {
                    try {
                        Object.keys(localStorage).forEach(function (key) {
                            if (key.indexOf('announcement:') === 0) {
                                localStorage.removeItem(key);
                            }
                        });
                    } catch (e) {}

                    window.location.reload();
                });
            }
        })();
    </script>
</body>
</html>
