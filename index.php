<?php
// =====================================================
// AKWAABA 360 - HOMEPAGE (Option A: Cinematic Slider)
//
// This page:
// 1. Loads authentication and session information.
// 2. Includes the shared website header and footer.
// 3. Shows a full-screen cinematic slider where the next card
//    grows into the background.
// 4. Introduces the platform's main features.
// 5. Shows top destinations and a by-region directory.
// 6. Presents a visitor-inspired quotation.
// =====================================================


// Load the authentication system and start the session.
require_once __DIR__ . '/includes/auth.php';

// Load shared site functions so destination links go to active site pages.
require_once __DIR__ . '/includes/site_functions.php';

// Build a lowercase name-to-ID map of active destinations for direct links.
$activeSitesByName = [];
try {
    foreach (getActiveSites() as $activeSite) {
        $activeSitesByName[strtolower(trim($activeSite['name']))] = (int) $activeSite['id'];
    }
} catch (Throwable $e) {
    // Fall back to an empty map so links go to explore_sites.php.
    $activeSitesByName = [];
}

// Include the shared website header and translation system.
require_once __DIR__ . '/includes/header.php';


// =====================================================
// HOMEPAGE IMAGE + DESTINATION CONFIGURATION
// =====================================================

// Folder containing the homepage photographs.
$img = '/akwaaba/images/home/';

// Destinations used by the slider, the top-four grid and the region list (fully translated across EN/TW/FR/ES).
$places = [ // Localized destination showcase entries
    ['name' => 'Cape Coast Castle',      'word' => 'Cape Coast', 'region_raw' => 'Central Region',  'region' => ak360_translate('region_central_region'),  'cat' => ak360_translate('category_heritage'),   'file' => 'cc_hero.jpg', 'lead' => ak360_translate('home_lead_cc')], // Cape Coast Castle localized entry
    ['name' => 'Elmina Castle',          'word' => 'Elmina',     'region_raw' => 'Central Region',  'region' => ak360_translate('region_central_region'),  'cat' => ak360_translate('category_heritage'),   'file' => 'el_hero.jpg', 'lead' => ak360_translate('home_lead_el')], // Elmina Castle localized entry
    ['name' => 'Kakum National Park',    'word' => 'Kakum',      'region_raw' => 'Central Region',  'region' => ak360_translate('region_central_region'),  'cat' => ak360_translate('category_rainforest'), 'file' => 'ka_hero.jpg', 'lead' => ak360_translate('home_lead_ka')], // Kakum National Park localized entry
    ['name' => 'Mole National Park',     'word' => 'Mole',       'region_raw' => 'Savannah Region', 'region' => ak360_translate('region_savannah_region'), 'cat' => ak360_translate('category_wildlife'),   'file' => 'mo_hero.jpg', 'lead' => ak360_translate('home_lead_mo')], // Mole National Park localized entry
    ['name' => 'Wli Waterfalls',         'word' => 'Wli',        'region_raw' => 'Volta Region',    'region' => ak360_translate('region_volta_region'),    'cat' => ak360_translate('category_nature'),     'file' => 'wl_hero.jpg', 'lead' => ak360_translate('home_lead_wl')], // Wli Waterfalls localized entry
    ['name' => 'Lake Bosomtwe',          'word' => 'Bosomtwe',   'region_raw' => 'Ashanti Region',  'region' => ak360_translate('region_ashanti_region'),  'cat' => ak360_translate('category_nature'),     'file' => 'bo_hero.jpg', 'lead' => ak360_translate('home_lead_bo')], // Lake Bosomtwe localized entry
    ['name' => 'Nzulezu Stilt Village',  'word' => 'Nzulezu',    'region_raw' => 'Western Region',  'region' => ak360_translate('region_western_region'),  'cat' => ak360_translate('category_culture'),    'file' => 'nz_hero.jpg', 'lead' => ak360_translate('home_lead_nz')], // Nzulezu Stilt Village localized entry
    ['name' => 'Larabanga Mosque',       'word' => 'Larabanga',  'region_raw' => 'Savannah Region', 'region' => ak360_translate('region_savannah_region'), 'cat' => ak360_translate('category_heritage'),   'file' => 'la_hero.jpg', 'lead' => ak360_translate('home_lead_la')], // Larabanga Mosque localized entry
];

// Attach a link and full image URL to every destination.
foreach ($places as $k => $p) {
    $matchedSiteId = $activeSitesByName[strtolower(trim($p['name']))] ?? null;
    $places[$k]['href'] = $matchedSiteId
        ? '/akwaaba/destination.php?id=' . $matchedSiteId
        : '/akwaaba/explore_sites.php';
    $places[$k]['img'] = $img . rawurlencode($p['file']);
}

// Group destinations by region for the "By region" directory.
$byRegion = [];
foreach ($places as $p) {
    $byRegion[$p['region']][] = $p;
}

// Data handed to the slider script (JSON_HEX_* keeps it safe inside <script>).
$sliderData = json_encode(
    array_map(function ($p) {
        return [
            'name'   => $p['name'],
            'word'   => $p['word'],
            'region' => $p['region'],
            'cat'    => $p['cat'],
            'lead'   => $p['lead'],
            'img'    => $p['img'],
            'href'   => $p['href'],
        ];
    }, $places),
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
);


// =====================================================
// HEADING FORMATTING HELPER
// =====================================================

// Highlights the final word of a heading in gold.
// HTML escaping protects translated text from unsafe markup.
function ak360_gold_last_word(string $text): string
{
    $text = trim($text);
    $words = explode(' ', $text);

    $last = array_pop($words);

    $head = htmlspecialchars(implode(' ', $words), ENT_QUOTES, 'UTF-8');
    $last = htmlspecialchars($last, ENT_QUOTES, 'UTF-8');

    return ($head !== '' ? $head . ' ' : '') . '<em>' . $last . '</em>';
}


// Determine whether a user is currently logged in.
$loggedIn = isset($_SESSION['user_id']);

// Safely retrieve the logged-in user's display name.
$displayName = htmlspecialchars($_SESSION['user_name'] ?? '', ENT_QUOTES, 'UTF-8');

?>

<!-- Fonts for the Option A look: condensed capitals + Work Sans body. -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link
    rel="stylesheet"
    href="https://fonts.googleapis.com/css2?family=Big+Shoulders+Display:wght@700;800;900&family=Work+Sans:wght@400;500;600;700&display=swap"
>


<style>

/* =====================================================
   AKWAABA 360 - HOMEPAGE DESIGN SYSTEM (OPTION A)
   Dark "night" sections for the hero and bands,
   warm cream "paper" sections for lists.
   ===================================================== */

.calm {
    --night: #12100c;
    --paper: #f4ede1;
    --paper-2: #ebe2d2;
    --ink: #1b1813;
    --ink-soft: #5b5348;
    --line: #d8ccb8;
    --gold: #d9a227;
    --clay: #b5482a;
    --forest: #1f4a35;
    --radius: 6px;
    --max: 1240px;
    --f-display: 'Big Shoulders Display', 'Oswald', 'Arial Narrow', sans-serif;
    --f-body: 'Work Sans', system-ui, sans-serif;

    font-family: var(--f-body);
    color: var(--ink);
    background: var(--paper);
    line-height: 1.6;
}

.calm *,
.calm *::before,
.calm *::after { box-sizing: border-box; }

.calm a { color: inherit; }
.calm :focus-visible { outline: 2px solid var(--gold); outline-offset: 3px; }
.calm [hidden] { display: none !important; }

/* Small uppercase section labels. */
.calm .kicker {
    font-size: 12px;
    letter-spacing: .18em;
    text-transform: uppercase;
    color: var(--clay);
    margin: 0 0 10px;
    font-weight: 600;
}
.calm .kicker--gold { color: var(--gold); }

/* Big condensed section heading. */
.calm .h-display {
    font-family: var(--f-display);
    font-weight: 800;
    font-size: clamp(36px, 5.5vw, 64px);
    line-height: 1;
    margin: 0 0 16px;
    text-transform: uppercase;
    letter-spacing: .01em;
}
.calm .h-display em { font-style: normal; color: var(--gold); }

/* Buttons. */
.calm .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    min-height: 46px;
    padding: 0 22px;
    border-radius: var(--radius);
    border: 1px solid var(--ink);
    background: var(--ink);
    color: var(--paper);
    text-decoration: none;
    font-weight: 600;
    font-size: 15px;
    transition: transform .2s, background .2s, color .2s, border-color .2s;
}
.calm .btn:hover { transform: translateY(-1px); background: var(--forest); border-color: var(--forest); }
.calm .btn--light { background: var(--paper); color: var(--night); border-color: var(--paper); }
.calm .btn--light:hover { background: var(--gold); border-color: var(--gold); color: var(--night); }
.calm .btn--line { background: transparent; color: var(--paper); border-color: rgba(244, 237, 225, .6); }
.calm .btn--line:hover { background: var(--paper); color: var(--night); border-color: var(--paper); }
.calm .row { display: flex; align-items: center; }
.calm .gap { gap: 12px; }
.calm .wrap { flex-wrap: wrap; }

/* Round arrow buttons. */
.calm .round {
    width: 44px; height: 44px;
    border-radius: 50%;
    border: 1px solid rgba(255, 255, 255, .5);
    background: transparent;
    color: #fff;
    font: inherit;
    font-size: 22px;
    line-height: 1;
    cursor: pointer;
}
.calm .round:hover { background: #fff; color: var(--night); }

/* Cream content sections. */
.calm .sheet {
    max-width: var(--max);
    margin: 0 auto;
    padding: clamp(32px, 6vw, 72px) clamp(16px, 4vw, 48px);
}


/* =====================================================
   CINEMATIC SLIDER
   ===================================================== */

.calm .slider {
    position: relative;
    height: calc(100svh - 72px);
    min-height: 640px;
    overflow: hidden;
    background: var(--night);
    color: #fff;
    isolation: isolate;
}

.calm .slider__bg {
    position: absolute; inset: 0;
    background-size: cover;
    background-position: center;
    opacity: 0;
    transform: scale(1.06);
    transition: opacity 1s, transform 7s linear;
}
.calm .slider__bg.is-on { opacity: 1; transform: scale(1); }

.calm .slider__shade {
    position: absolute; inset: 0;
    background:
        linear-gradient(90deg, rgba(12, 10, 7, .82) 0%, rgba(12, 10, 7, .35) 55%, rgba(12, 10, 7, .1)),
        linear-gradient(0deg, rgba(12, 10, 7, .7), transparent 40%);
    pointer-events: none;
}

.calm .slider__text {
    position: absolute;
    left: clamp(20px, 6vw, 96px);
    top: 50%;
    transform: translateY(-50%);
    max-width: 520px;
    z-index: 2;
    transition: opacity .28s, transform .28s;
}
.calm .slider__text.is-out { opacity: 0; transform: translateY(-46%); }

.calm .slider__hello {
    font-size: 13px;
    letter-spacing: .2em;
    text-transform: uppercase;
    color: #e4d8c4;
    margin: 0 0 22px;
}
.calm .slider__hello em { font-style: normal; color: var(--gold); }

.calm .slider__kicker {
    font-size: 13px;
    letter-spacing: .2em;
    text-transform: uppercase;
    color: var(--gold);
    margin: 0 0 6px;
}
.calm .slider__kicker::before {
    content: '';
    display: inline-block;
    width: 28px; height: 1px;
    background: var(--gold);
    vertical-align: middle;
    margin-right: 10px;
}

.calm .slider__title {
    font-family: var(--f-display);
    font-weight: 900;
    font-size: clamp(64px, 11vw, 150px);
    line-height: .86;
    margin: 0 0 18px;
    text-transform: uppercase;
    letter-spacing: -.005em;
    color: #fff;
}
.calm .slider__lead { font-size: 17px; max-width: 40ch; color: #e8dfcf; margin: 0 0 24px; }

/* Small preview cards on the right. */
.calm .slider__cards {
    position: absolute;
    right: 0; bottom: 120px;
    display: flex; gap: 16px;
    width: 52%;
    overflow: hidden;
    z-index: 2;
}
.calm .scard {
    flex: 0 0 170px;
    height: 250px;
    border: 0;
    border-radius: 12px;
    background-size: cover;
    background-position: center;
    position: relative;
    color: #fff;
    text-align: left;
    padding: 14px;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    box-shadow: 0 20px 40px -20px #000;
    transition: transform .35s;
    overflow: hidden;
    font: inherit;
    cursor: pointer;
}
.calm .scard::before {
    content: '';
    position: absolute; inset: 0;
    background: linear-gradient(0deg, rgba(0, 0, 0, .75), transparent 60%);
}
.calm .scard span, .calm .scard b { position: relative; }
.calm .scard span { font-size: 10px; letter-spacing: .16em; text-transform: uppercase; color: var(--gold); }
.calm .scard b { font-family: var(--f-display); font-weight: 800; font-size: 20px; line-height: 1; text-transform: uppercase; }
.calm .scard:hover { transform: translateY(-8px); }
.calm .scard:first-child { animation: cardIn .6s both; }
@keyframes cardIn { from { opacity: 0; transform: translateX(40px); } }

/* The card that grows into the full-screen background. */
.calm .grow {
    position: absolute;
    z-index: 1;
    background-size: cover;
    background-position: center;
    border-radius: 12px;
    transition: all .8s cubic-bezier(.7, 0, .2, 1);
}

/* Arrows, progress line and big slide number. */
.calm .slider__ctrl {
    position: absolute;
    left: clamp(20px, 6vw, 96px);
    right: clamp(20px, 6vw, 96px);
    bottom: 40px;
    display: flex;
    align-items: center;
    gap: 14px;
    z-index: 3;
}
.calm .slider__track { flex: 1; height: 1px; background: rgba(255, 255, 255, .25); max-width: 480px; margin-left: auto; }
.calm .slider__track i { display: block; height: 2px; margin-top: -.5px; width: 0; background: var(--gold); transition: width 7s linear; }
.calm .slider__num { font-family: var(--f-display); font-weight: 900; font-size: 54px; line-height: 1; }

/* Vertical slide counter. */
.calm .slider__count {
    position: absolute;
    right: clamp(16px, 2.5vw, 36px);
    top: 90px;
    list-style: none;
    margin: 0; padding: 0;
    z-index: 3;
    font-size: 12px;
    color: rgba(255, 255, 255, .45);
    text-align: right;
}
.calm .slider__count li { padding: 3px 0; transition: .3s; }
.calm .slider__count li.is-on { color: #fff; font-size: 18px; font-weight: 700; }
.calm .slider__count li.is-on::before {
    content: '';
    display: inline-block;
    width: 24px; height: 1px;
    background: #fff;
    vertical-align: middle;
    margin-right: 8px;
}


/* =====================================================
   INTRO (welcome / hero copy) - cream
   ===================================================== */

.calm .intro { max-width: var(--max); margin: 0 auto; padding: clamp(56px, 8vw, 110px) clamp(16px, 4vw, 48px) clamp(24px, 4vw, 48px); }
.calm .intro__p { color: var(--ink-soft); font-size: 18px; max-width: 60ch; margin: 0 0 26px; }
.calm .intro .btn--ghost { background: transparent; color: var(--ink); }
.calm .intro .btn--ghost:hover { background: var(--ink); color: var(--paper); border-color: var(--ink); }


/* =====================================================
   FEATURES BAND - dark, big gold numbers
   ===================================================== */

.calm .facts-band { background: var(--night); color: var(--paper); border-top: 1px solid #2a251c; }
.calm .facts-band__head { max-width: var(--max); margin: 0 auto; padding: clamp(48px, 7vw, 88px) clamp(16px, 4vw, 48px) 0; }
.calm .facts-band__head .h-display { color: var(--paper); }
.calm .facts-band__intro { color: #cfc6b6; max-width: 52ch; margin: 0; }
.calm .facts-band__in {
    max-width: var(--max);
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 32px;
    padding: 40px clamp(16px, 4vw, 48px) clamp(48px, 7vw, 88px);
}
.calm .facts-band b.num { display: block; font-family: var(--f-display); font-weight: 900; font-size: 72px; line-height: .9; color: var(--gold); }
.calm .facts-band h3 { font-family: var(--f-display); font-weight: 800; font-size: 28px; text-transform: uppercase; margin: 10px 0 6px; color: var(--paper); line-height: 1.05; }
.calm .facts-band p.desc { color: #cfc6b6; max-width: 34ch; margin: 0; }


/* =====================================================
   TOP DESTINATIONS GRID
   ===================================================== */

.calm .top__head { display: flex; flex-direction: column; margin-bottom: 28px; }
.calm .top__grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; }
.calm .top__card { text-decoration: none; display: flex; flex-direction: column; gap: 2px; }
.calm .top__card figure {
    margin: 0 0 12px;
    aspect-ratio: 3 / 4;
    border-radius: 10px;
    background-size: cover;
    background-position: center;
    transition: transform .5s;
}
.calm .top__card:hover figure { transform: translateY(-6px); }
.calm .top__rank { font-size: 12px; letter-spacing: .14em; text-transform: uppercase; color: var(--clay); font-weight: 700; }
.calm .top__card b { font-family: var(--f-display); font-weight: 800; font-size: 24px; text-transform: uppercase; line-height: 1.05; }
.calm .top__card em { font-style: normal; color: var(--ink-soft); font-size: 14px; }


/* =====================================================
   STORY / QUOTATION
   ===================================================== */

.calm .story {
    position: relative;
    min-height: 86vh;
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    gap: 32px;
    flex-wrap: wrap;
    padding: 80px clamp(20px, 6vw, 96px);
    color: #fff;
    background:
        linear-gradient(90deg, rgba(12, 10, 7, .85), rgba(12, 10, 7, .2)),
        var(--bg) center / cover;
}
.calm .story__in { max-width: 620px; }
.calm .story blockquote {
    font-family: var(--f-display);
    font-weight: 900;
    font-size: clamp(40px, 6vw, 84px);
    line-height: .95;
    text-transform: uppercase;
    margin: 0 0 18px;
}
.calm .story__by { font-size: 12px; letter-spacing: .24em; text-transform: uppercase; color: #e6ddcd; margin: 0 0 26px; }


/* =====================================================
   BY REGION DIRECTORY
   ===================================================== */

.calm .regions__list { border-top: 1px solid var(--line); }
.calm .regions__row { display: grid; grid-template-columns: 1fr 2fr; gap: 24px; padding: 22px 0; border-bottom: 1px solid var(--line); align-items: baseline; }
.calm .regions__row h3 { margin: 0; font-family: var(--f-display); font-weight: 900; font-size: clamp(36px, 5vw, 60px); text-transform: uppercase; line-height: .9; }
.calm .regions__row a { display: inline-block; margin: 0 22px 8px 0; text-decoration: none; font-size: 18px; border-bottom: 1px solid var(--line); }
.calm .regions__row a:hover { border-color: var(--clay); color: var(--clay); }


/* =====================================================
   PHOTO CREDITS
   ===================================================== */

.calm .credits {
    background: var(--night);
    color: #8d8473;
    font-size: 11px;
    letter-spacing: .04em;
    padding: 18px clamp(20px, 7vw, 120px);
    text-align: center;
    margin: 0;
}


/* =====================================================
   SCROLL REVEAL
   ===================================================== */

.calm [data-reveal] { opacity: 0; transform: translateY(28px); transition: opacity .9s, transform .9s cubic-bezier(.2, .8, .2, 1); }
.calm [data-reveal].is-in { opacity: 1; transform: none; }


/* =====================================================
   TABLET + MOBILE
   ===================================================== */

@media (max-width: 900px) {
    .calm .slider { height: 92vh; }
    .calm .slider__text { top: 18%; transform: none; }
    .calm .slider__text.is-out { transform: translateY(-8px); }
    .calm .slider__cards { width: 100%; left: 20px; bottom: 100px; }
    .calm .scard { flex-basis: 120px; height: 170px; }
    .calm .slider__count { display: none; }
    .calm .slider__num { font-size: 36px; }
    .calm .facts-band__in { grid-template-columns: 1fr; gap: 36px; }
    .calm .top__grid { grid-template-columns: 1fr 1fr; }
    .calm .regions__row { grid-template-columns: 1fr; }
}

@media (max-width: 600px) {
    .calm .slider { min-height: 650px; max-height: 850px; }
    .calm .slider__lead { font-size: 15px; }
    .calm .credits { font-size: 10px; line-height: 1.8; }
}

@media (prefers-reduced-motion: reduce) {
    .calm *, .calm *::before, .calm *::after {
        animation-duration: .01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: .01ms !important;
        scroll-behavior: auto !important;
    }
}

</style>


<!-- =====================================================
     BEGIN HOMEPAGE CONTENT
     ===================================================== -->

<div class="calm">


    <!-- =================================================
         CINEMATIC SLIDER
         The next card grows into the full-screen background.
         Slide text, cards and counters are drawn by the script below.
         ================================================= -->

    <section class="slider" id="slider" aria-roledescription="carousel" aria-label="Welcome to Akwaaba 360">

        <?php foreach ($places as $i => $p): ?>
            <div
                class="slider__bg<?php echo $i === 0 ? ' is-on' : ''; ?>"
                data-i="<?php echo $i; ?>"
                aria-hidden="true"
                style="background-image:url('<?php echo htmlspecialchars($p['img'], ENT_QUOTES, 'UTF-8'); ?>')"
            ></div>
        <?php endforeach; ?>

        <div class="slider__shade" aria-hidden="true"></div>

        <!-- Slide text (greeting + destination). Redrawn on each slide change. -->
        <div class="slider__text" id="slideText" aria-live="polite">

            <p class="slider__hello">
                <?php if ($loggedIn): ?>
                    <?php echo htmlspecialchars(ak360_translate('welcome_back'), ENT_QUOTES, 'UTF-8'); ?>
                    <em><?php echo $displayName; ?>.</em>
                <?php else: ?>
                    <?php echo htmlspecialchars(ak360_translate('hero_label'), ENT_QUOTES, 'UTF-8'); ?>
                <?php endif; ?>
            </p>

            <p class="slider__kicker"><?php echo htmlspecialchars($places[0]['region'] . ' · ' . $places[0]['cat'], ENT_QUOTES, 'UTF-8'); ?></p>
            <h1 class="slider__title"><?php echo htmlspecialchars(strtoupper($places[0]['word']), ENT_QUOTES, 'UTF-8'); ?></h1>
            <p class="slider__lead"><?php echo htmlspecialchars($places[0]['lead'], ENT_QUOTES, 'UTF-8'); ?></p>

            <div class="row gap wrap">
                <a class="btn btn--light" href="<?php echo htmlspecialchars($places[0]['href'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo ak360_t('home_discover_btn'); // Translated Discover button ?></a>
                <a class="btn btn--line" href="/akwaaba/explore_sites.php">
                    <?php echo htmlspecialchars(ak360_translate('explore_ghana'), ENT_QUOTES, 'UTF-8'); ?>
                </a>
            </div>

        </div>

        <!-- Preview cards: the following destinations. -->
        <div class="slider__cards" id="cards">
            <?php foreach (array_slice($places, 1, null, true) as $i => $p): ?>
                <button
                    class="scard"
                    type="button"
                    data-goto="<?php echo $i; ?>"
                    style="background-image:url('<?php echo htmlspecialchars($p['img'], ENT_QUOTES, 'UTF-8'); ?>')"
                >
                    <span><?php echo htmlspecialchars($p['region'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <b><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></b>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- Arrows, progress line and slide number. -->
        <div class="slider__ctrl">
            <button class="round" type="button" data-slide="-1" aria-label="Previous destination">&lsaquo;</button>
            <button class="round" type="button" data-slide="1" aria-label="Next destination">&rsaquo;</button>
            <div class="slider__track" aria-hidden="true"><i id="track"></i></div>
            <b class="slider__num" id="num" aria-hidden="true">01</b>
        </div>

        <!-- Vertical slide counter. -->
        <ol class="slider__count" id="count" aria-hidden="true">
            <?php foreach ($places as $i => $p): ?>
                <li class="<?php echo $i === 0 ? 'is-on' : ''; ?>"><?php echo str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT); ?></li>
            <?php endforeach; ?>
        </ol>

    </section>



    <!-- =================================================
         INTRO
         Welcome copy and account actions.
         ================================================= -->

    <section class="intro">

        <div data-reveal>

            <p class="kicker">
                <?php echo htmlspecialchars(
                    ak360_translate($loggedIn ? 'welcome_label' : 'hero_label'),
                    ENT_QUOTES,
                    'UTF-8'
                ); ?>
            </p>

            <h2 class="h-display">
                <?php if ($loggedIn): ?>
                    <?php echo htmlspecialchars(ak360_translate('welcome_back'), ENT_QUOTES, 'UTF-8'); ?>
                    <em><?php echo $displayName; ?>.</em>
                <?php else: ?>
                    <?php echo ak360_gold_last_word(ak360_translate('hero_title')); ?>
                <?php endif; ?>
            </h2>

            <p class="intro__p">
                <?php echo htmlspecialchars(ak360_translate('hero_description'), ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <div class="row gap wrap">
                <a class="btn" href="/akwaaba/explore_sites.php">
                    <?php echo htmlspecialchars(ak360_translate('explore_ghana'), ENT_QUOTES, 'UTF-8'); ?>
                </a>

                <?php if (!$loggedIn): ?>
                    <a class="btn btn--ghost" href="/akwaaba/auth/register.php">
                        <?php echo htmlspecialchars(ak360_translate('create_account'), ENT_QUOTES, 'UTF-8'); ?>
                    </a>
                <?php endif; ?>
            </div>

        </div>

    </section>



    <!-- =================================================
         THREE MAIN PLATFORM FEATURES
         ================================================= -->

    <section class="facts-band">

        <div class="facts-band__head" data-reveal>

            <p class="kicker kicker--gold">
                <?php echo htmlspecialchars(ak360_translate('journey_label'), ENT_QUOTES, 'UTF-8'); ?>
            </p>

            <h2 class="h-display">
                <?php echo ak360_gold_last_word(ak360_translate('features_title')); ?>
            </h2>

            <p class="facts-band__intro">
                <?php echo htmlspecialchars(ak360_translate('features_description'), ENT_QUOTES, 'UTF-8'); ?>
            </p>

        </div>

        <div class="facts-band__in">

            <div data-reveal>
                <b class="num">01</b>
                <h3><?php echo htmlspecialchars(ak360_translate('virtual_experiences'), ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="desc"><?php echo htmlspecialchars(ak360_translate('virtual_description'), ENT_QUOTES, 'UTF-8'); ?></p>
            </div>

            <div data-reveal style="transition-delay:.1s">
                <b class="num">02</b>
                <h3><?php echo htmlspecialchars(ak360_translate('local_guides'), ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="desc"><?php echo htmlspecialchars(ak360_translate('guides_description'), ENT_QUOTES, 'UTF-8'); ?></p>
            </div>

            <div data-reveal style="transition-delay:.2s">
                <b class="num">03</b>
                <h3><?php echo htmlspecialchars(ak360_translate('share_experiences'), ENT_QUOTES, 'UTF-8'); ?></h3>
                <p class="desc"><?php echo htmlspecialchars(ak360_translate('share_description'), ENT_QUOTES, 'UTF-8'); ?></p>
            </div>

        </div>

    </section>



    <!-- =================================================
         TOP DESTINATIONS
         ================================================= -->

    <section class="sheet top">

        <div class="top__head" data-reveal>
            <p class="kicker"><?php echo ak360_t('places_label'); ?></p>
            <h2 class="h-display">
                <?php echo htmlspecialchars(ak360_translate('explore_ghana'), ENT_QUOTES, 'UTF-8'); ?>
            </h2>
        </div>

        <div class="top__grid">
            <?php foreach (array_slice($places, 0, 4, true) as $i => $p): ?>
                <a
                    class="top__card"
                    href="<?php echo htmlspecialchars($p['href'], ENT_QUOTES, 'UTF-8'); ?>"
                    aria-label="<?php echo htmlspecialchars($p['name'] . ', ' . $p['region'], ENT_QUOTES, 'UTF-8'); ?>"
                    data-reveal
                    style="transition-delay:<?php echo $i * 90; ?>ms"
                >
                    <figure
                        style="background-image:url('<?php echo htmlspecialchars($p['img'], ENT_QUOTES, 'UTF-8'); ?>')"
                        aria-hidden="true"
                    ></figure>
                    <span class="top__rank"><?php echo str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT); ?> · <?php echo htmlspecialchars($p['cat'], ENT_QUOTES, 'UTF-8'); ?></span>
                    <b><?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?></b>
                    <em><?php echo htmlspecialchars($p['region'], ENT_QUOTES, 'UTF-8'); ?></em>
                </a>
            <?php endforeach; ?>
        </div>

    </section>



    <!-- =================================================
         GHANAIAN TRAVEL STORYTELLING SECTION
         ================================================= -->

    <section
        class="story"
        style="--bg:url('<?php echo htmlspecialchars($img, ENT_QUOTES, 'UTF-8'); ?>el_3.jpg')"
    >

        <div class="story__in" data-reveal>

            <!-- Translated editorial quote about Elmina harbour. -->
            <blockquote>&ldquo;<?php echo ak360_t('home_quote'); ?>&rdquo;</blockquote>

            <p class="story__by">Chiara, Milan</p>

            <a class="btn btn--light" href="/akwaaba/explore_sites.php">
                <?php echo htmlspecialchars(ak360_translate('explore_ghana'), ENT_QUOTES, 'UTF-8'); ?>
            </a>

        </div>

    </section>



    <!-- =================================================
         BY REGION
         Every destination, grouped by region.
         ================================================= -->

    <section class="sheet regions">

        <p class="kicker" data-reveal><?php echo ak360_t('home_by_region'); // Translated By Region kicker ?></p>

        <div class="regions__list">
            <?php foreach ($byRegion as $region => $list): ?>
                <div class="regions__row" data-reveal>
                    <h3><?php echo htmlspecialchars($region, ENT_QUOTES, 'UTF-8'); // Display localized region heading ?></h3>
                    <div>
                        <?php foreach ($list as $p): ?>
                            <a href="<?php echo htmlspecialchars($p['href'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars($p['name'], ENT_QUOTES, 'UTF-8'); ?> &rarr;
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    </section>



    <!-- =================================================
         PHOTOGRAPH ACKNOWLEDGEMENTS
         ================================================= -->

    <p class="credits">
        <?php echo ak360_t('home_photos_credit'); ?>
        Bineys (CC BY 4.0),
        Oluwolehammond,
        Bullionmc,
        Jones Anlimah,
        Kradolferp,
        Jdjdiwla,
        Kwameghana (CC BY-SA 4.0),
        Dieu-Donn&eacute; Gameli (CC BY-SA 3.0).
    </p>


</div>


<script>

/* =====================================================
   AKWAABA 360 - HOMEPAGE INTERACTIONS (OPTION A)
   Cinematic slider: the next card grows into the background.
   ===================================================== */

(function () {

    var SITES = <?php echo $sliderData; ?>;

    var root = document.getElementById('slider');
    if (!root || !SITES.length) { return; }

    var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var exploreLabel = <?php echo json_encode(ak360_translate('explore_ghana'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>;
    var discoverLabel = <?php echo json_encode(ak360_translate('home_discover_btn'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>; // Translated Discover button label for dynamic slides
    var helloHtml = document.querySelector('#slideText .slider__hello');
    var helloMarkup = helloHtml ? helloHtml.outerHTML : '';

    function esc(s) {
        return String(s).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }

    function slideText(s) {
        return helloMarkup +
            '<p class="slider__kicker">' + esc(s.region) + ' · ' + esc(s.cat) + '</p>' +
            '<h1 class="slider__title">' + esc(s.word.toUpperCase()) + '</h1>' +
            '<p class="slider__lead">' + esc(s.lead) + '</p>' +
            '<div class="row gap wrap">' +
                '<a class="btn btn--light" href="' + esc(s.href) + '">' + esc(discoverLabel) + '</a>' + // Use translated Discover label
                '<a class="btn btn--line" href="/akwaaba/explore_sites.php">' + esc(exploreLabel) + '</a>' +
            '</div>';
    }

    function card(s, i) {
        return '<button class="scard" type="button" data-goto="' + i + '" style="background-image:url(\'' + esc(s.img) + '\')">' +
            '<span>' + esc(s.region) + '</span><b>' + esc(s.name) + '</b></button>';
    }

    var timer = null;
    var current = 0;
    var busy = false;

    function go(n) {
        if (busy) { return; }
        busy = true;

        var nextI = (n + SITES.length) % SITES.length;
        var cardEl = root.querySelector('.scard[data-goto="' + nextI + '"]');

        function done() {
            root.querySelectorAll('.slider__bg').forEach(function (b) {
                b.classList.toggle('is-on', Number(b.dataset.i) === nextI);
            });

            var txt = document.getElementById('slideText');
            txt.classList.add('is-out');
            setTimeout(function () {
                txt.innerHTML = slideText(SITES[nextI]);
                txt.classList.remove('is-out');
            }, 280);

            // Rotate the cards so the following destinations come next.
            var order = [];
            for (var k = 1; k < SITES.length; k++) { order.push((nextI + k) % SITES.length); }
            document.getElementById('cards').innerHTML = order.map(function (k) { return card(SITES[k], k); }).join('');

            document.getElementById('num').textContent = String(nextI + 1).padStart(2, '0');
            document.querySelectorAll('#count li').forEach(function (li, k) {
                li.classList.toggle('is-on', k === nextI);
            });

            var tr = document.getElementById('track');
            tr.style.transition = 'none';
            tr.style.width = '0';
            requestAnimationFrame(function () { tr.style.transition = ''; tr.style.width = '100%'; });

            current = nextI;
            busy = false;
        }

        if (!cardEl || reduce) { done(); return; }

        // Grow the clicked card from its spot to fill the slider.
        var r = cardEl.getBoundingClientRect();
        var R = root.getBoundingClientRect();
        var ghost = document.createElement('div');
        ghost.className = 'grow';
        ghost.style.cssText =
            'left:' + (r.left - R.left) + 'px;top:' + (r.top - R.top) + 'px;' +
            'width:' + r.width + 'px;height:' + r.height + 'px;' +
            "background-image:url('" + SITES[nextI].img + "')";
        root.appendChild(ghost);

        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                ghost.style.cssText += ';left:0;top:0;width:100%;height:100%;border-radius:0';
            });
        });

        setTimeout(function () {
            done();
            setTimeout(function () { ghost.remove(); }, 60);
        }, 820);
    }

    // Advance automatically every 7 seconds (not with reduced motion).
    function loop() {
        clearInterval(timer);
        if (reduce) { return; }
        timer = setInterval(function () {
            if (!document.hidden) { go(current + 1); }
        }, 7000);
    }

    var tr0 = document.getElementById('track');
    if (!reduce) { requestAnimationFrame(function () { tr0.style.width = '100%'; }); }
    loop();

    root.addEventListener('click', function (e) {
        var g = e.target.closest('[data-goto]');
        var s = e.target.closest('[data-slide]');
        if (g) { go(Number(g.dataset.goto)); loop(); }
        if (s) { go(current + Number(s.dataset.slide)); loop(); }
    });

    root.addEventListener('mouseenter', function () { clearInterval(timer); });
    root.addEventListener('mouseleave', loop);

    document.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowRight') { go(current + 1); loop(); }
        if (e.key === 'ArrowLeft') { go(current - 1); loop(); }
    });


    // -------------------------------------------------
    // SCROLL REVEAL ANIMATIONS
    // -------------------------------------------------

    var items = document.querySelectorAll('.calm [data-reveal]');

    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.15 });

        items.forEach(function (el) { observer.observe(el); });
    } else {
        items.forEach(function (el) { el.classList.add('is-in'); });
    }

})();

</script>


<?php

// Include the shared website footer.
require_once __DIR__ . '/includes/footer.php';

?>
