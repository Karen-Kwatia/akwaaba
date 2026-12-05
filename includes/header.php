<?php
// Load the central translation system.
require_once __DIR__ . '/language.php';

// Determine the current user's role and name.
$userRole = $_SESSION['user_role'] ?? null;
$userName = $_SESSION['user_name'] ?? null;

// Provide the booking navigation label from the central translation table.
$bookingLabel = ak360_translate('book_a_tour'); // Look up the translated "Book a Tour" nav label

// Preserve existing GET query parameters when switching language from any page.
$langSwitchParams = $_GET; // Copy current URL query parameters
unset($langSwitchParams['lang']); // Exclude any existing lang parameter so it is replaced cleanly
$langSwitchBase = strtok($_SERVER['REQUEST_URI'] ?? '', '?') ?: '/akwaaba/index.php'; // Extract current page path without query string

// Identify the current PHP script and page for active-nav states without colliding with page pagination variables.
$currentScript = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''); // Normalize script path slashes across Windows/Linux
$headerCurrentPage = basename($currentScript); // Extract the active PHP filename safely without overwriting $currentPage

// Load the Experience Feed stylesheet on all Experience Feed pages.
$isExperiencePage = in_array( // Check whether the active page belongs to the Experience Feed workflow
    $headerCurrentPage, // Current script filename
    ['feed.php', 'upload.php', 'capture.php'], // List of Experience Feed pages
    true // Use strict string comparison
);

// Helper to determine active navigation state.
$isHomeNav = $currentScript === '/akwaaba/index.php'; // True when viewing the homepage
$isSitesNav = in_array($headerCurrentPage, ['explore_sites.php', 'destination.php', 'virtual_tour.php'], true); // True when viewing destinations or 3D virtual tours under Explore Sites
$isFeedNav = $isExperiencePage; // True when viewing any Experience Feed page
$isMyBookingsNav = in_array($headerCurrentPage, ['my_bookings.php', 'confirmation.php', 'reschedule.php'], true); // True when viewing tourist bookings
$isBookNav = in_array($headerCurrentPage, ['book.php', 'details.php', 'pay.php'], true); // True when inside the tour booking flow
$isTouristDashNav = str_ends_with($currentScript, '/auth/dashboard.php'); // True when viewing the tourist dashboard
$isGuideDashNav = str_contains($currentScript, '/guide/'); // True when inside the guide section
$isAdminDashNav = str_contains($currentScript, '/admin/'); // True when inside the admin section
$isLoginNav = $headerCurrentPage === 'login.php'; // True when viewing the login page
$isRegisterNav = $headerCurrentPage === 'register.php'; // True when viewing the registration page
?>

<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($currentLanguage, ENT_QUOTES, 'UTF-8'); ?>">

<head>
    <!-- Set the character encoding for the website. -->
    <meta charset="UTF-8">

    <!-- Make the website responsive on mobile devices. -->
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Display the website title. -->
    <title><?php echo htmlspecialchars(ak360_translate('site_title'), ENT_QUOTES, 'UTF-8'); ?></title>

    <!-- Provide a translated description for search engines. -->
    <meta
        name="description"
        content="<?php echo htmlspecialchars(ak360_translate('site_description'), ENT_QUOTES, 'UTF-8'); ?>"
    >

    <!-- Load the shared Akwaaba 360 base stylesheet and Calm Premium design system with automatic cache-busting. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <!-- Load editorial Google Fonts asynchronously without blocking first paint. -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Jost:wght@400;500;600;700&display=swap" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Jost:wght@400;500;600;700&display=swap"></noscript>
    <!-- Content-hash asset versioning guarantees instant cache refresh on Vercel Lambda where filemtime() stays constant. -->
    <link rel="stylesheet" href="/akwaaba/assets/css/style.css?v=<?php echo substr((string) (@md5_file(__DIR__ . '/../assets/css/style.css') ?: '1'), 0, 10); // Content hash for style.css ?>">
    <link rel="stylesheet" href="/akwaaba/assets/css/calm.css?v=<?php echo substr((string) (@md5_file(__DIR__ . '/../assets/css/calm.css') ?: '1'), 0, 10); // Content hash for calm.css ?>">

    <?php if ($isExperiencePage): ?>

        <!-- Load additional styles for the Experience Feed, upload, and capture pages. -->
        <link rel="stylesheet" href="/akwaaba/feed/feed.css?v=<?php echo substr((string) (@md5_file(__DIR__ . '/../feed/feed.css') ?: '1'), 0, 10); // Content hash for feed.css ?>">

    <?php endif; ?>

    <style>
        /* Arrange navigation icons and labels horizontally. */
        .nav-links a {
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        /* Give navigation icons a consistent appearance. */
        .nav-icon {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.7;
            stroke-linecap: round;
            stroke-linejoin: round;
            vertical-align: middle;
            transition: transform 0.2s ease, opacity 0.2s ease;
        }

        /* Add a small movement effect when a link is hovered. */
        .nav-links a:hover .nav-icon {
            transform: translateY(-1px);
        }

        /* Style the hamburger menu button. */
        .nav-toggle {
            display: none;
            width: 42px;
            height: 42px;
            padding: 8px;
            border: 1px solid rgba(244, 237, 225, 0.28);
            border-radius: 6px;
            background: transparent;
            color: #f4ede1;
            cursor: pointer;
            align-items: center;
            justify-content: center;
            transition: border-color 0.2s ease, color 0.2s ease, background 0.2s ease;
        }

        /* Set the size of the hamburger and close icons. */
        .nav-toggle svg {
            width: 22px;
            height: 22px;
            stroke: currentColor;
            fill: none;
            stroke-width: 1.8;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* Hide the close icon until the menu is opened. */
        .nav-close-icon {
            display: none;
        }

        /* Add a visible hover effect to the menu button. */
        .nav-toggle:hover {
            background: rgba(217, 162, 39, 0.12);
            border-color: #d9a227;
            color: #d9a227;
        }

        /* Show a clear keyboard focus indicator. */
        .nav-toggle:focus-visible {
            outline: 2px solid #d9a227;
            outline-offset: 3px;
        }

        /* Hide text intended only for screen readers. */
        .visually-hidden {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        /* Configure the collapsible mobile navigation. */
        @media (max-width: 1024px) {

            .nav-container {
                flex-direction: row;
                justify-content: space-between;
                align-items: center;
                text-align: left;
                flex-wrap: wrap;
                gap: 12px;
            }

            .nav-toggle {
                display: inline-flex;
            }

            .site-navigation {
                display: none;
                width: 100%;
                flex-basis: 100%;
            }

            .site-navigation.is-open {
                display: block;
            }

            .nav-links {
                display: flex;
                flex-direction: column;
                align-items: stretch;
                justify-content: flex-start;
                flex-wrap: nowrap;
                gap: 2px;
                width: 100%;
                padding-top: 14px;
                border-top: 1px solid rgba(244, 237, 225, 0.1);
                margin-top: 6px;
            }

            .nav-links li {
                width: 100%;
            }

            .nav-links a {
                display: flex;
                align-items: center;
                width: 100%;
                padding: 13px 10px;
                font-size: 12px;
                border-radius: 0;
                border-bottom: 1px solid rgba(244, 237, 225, 0.08);
            }

            .nav-links a:hover {
                transform: none;
            }
        }

        /* Keep the menu comfortable on very small screens. */
        @media (max-width: 480px) {
            .logo {
                font-size: 25px;
            }

            .nav-links a {
                padding: 13px;
            }
        }

        /* Respect users who prefer reduced animation. */
        @media (prefers-reduced-motion: reduce) {
            .nav-icon,
            .nav-toggle,
            .nav-links a {
                transition: none;
            }
        }
    </style>
</head>

<body>

    <!-- Create the shared website header. -->
    <header class="site-header">

        <div class="nav-container">

            <!-- Display the Akwaaba 360 brand with the Ghana flag emblem. -->
            <a href="/akwaaba/index.php" class="logo">
                <!-- Authentic Ghana flag SVG emblem beside Akwaaba 360. -->
                <svg class="logo-ghana-flag" viewBox="0 0 36 24" width="28" height="19" aria-hidden="true">
                    <!-- Top red stripe representing Ghana's independence struggle. -->
                    <rect width="36" height="8" y="0" fill="#CE1126"/>
                    <!-- Middle gold stripe representing Ghana's mineral wealth. -->
                    <rect width="36" height="8" y="8" fill="#FCD116"/>
                    <!-- Bottom green stripe representing Ghana's rich forests. -->
                    <rect width="36" height="8" y="16" fill="#006B3F"/>
                    <!-- Centered Black Star of African freedom. -->
                    <polygon points="18,8.7 19.1,11.8 22.4,11.8 19.7,13.7 20.7,16.8 18,14.9 15.3,16.8 16.3,13.7 13.6,11.8 16.9,11.8" fill="#111111"/>
                </svg>
                <span>Akwaaba 360</span>
            </a>

            <!-- Mobile navigation button. -->
            <button
                type="button"
                class="nav-toggle"
                id="nav-toggle"
                aria-label="Open navigation menu"
                aria-expanded="false"
                aria-controls="main-navigation"
            >

                <!-- Hamburger icon. -->
                <svg
                    class="nav-menu-icon"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path d="M4 6h16"/>
                    <path d="M4 12h16"/>
                    <path d="M4 18h16"/>
                </svg>

                <!-- Close icon. -->
                <svg
                    class="nav-close-icon"
                    viewBox="0 0 24 24"
                    aria-hidden="true"
                >
                    <path d="m18 6-12 12"/>
                    <path d="m6 6 12 12"/>
                </svg>

                <span class="visually-hidden">Toggle navigation menu</span>

            </button>

            <!-- Main website navigation. -->
            <nav
                class="site-navigation"
                id="main-navigation"
                aria-label="Main navigation"
            >
                <ul class="nav-links">

                    <!-- Homepage link. -->
                    <li>
                        <a href="/akwaaba/index.php" class="<?php echo $isHomeNav ? 'is-active' : ''; ?>"<?php echo $isHomeNav ? ' aria-current="page"' : ''; ?>>
                            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="m3 10 9-7 9 7"/>
                                <path d="M5 9v12h14V9"/>
                                <path d="M9 21v-7h6v7"/>
                            </svg>

                            <?php echo htmlspecialchars(ak360_translate('home')); ?>
                        </a>
                    </li>

                    <!-- Tourist destinations link. -->
                    <li>
                        <a href="/akwaaba/explore_sites.php" class="<?php echo $isSitesNav ? 'is-active' : ''; ?>"<?php echo $isSitesNav ? ' aria-current="page"' : ''; ?>>
                            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/>
                                <circle cx="12" cy="10" r="2.5"/>
                            </svg>

                            <?php echo htmlspecialchars(ak360_translate('explore_sites')); ?>
                        </a>
                    </li>

                    <!-- Public Experience Feed link. -->
                    <li>
                        <a href="/akwaaba/feed/feed.php" class="<?php echo $isFeedNav ? 'is-active' : ''; ?>"<?php echo $isFeedNav ? ' aria-current="page"' : ''; ?>>
                            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="3"/>
                                <path d="m10 8 6 4-6 4V8Z"/>
                            </svg>

                            <?php echo htmlspecialchars(ak360_translate('experiences')); ?>
                        </a>
                    </li>

                    <?php if ($userRole === null || $userRole === 'tourist'): ?>

                        <!-- Booking system link (tourists and guests only). -->
                        <li>
                            <a href="/akwaaba/booking/book.php" class="<?php echo $isBookNav ? 'is-active' : ''; ?>"<?php echo $isBookNav ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M2 9a3 3 0 0 0 0 6v3h20v-3a3 3 0 0 1 0-6V6H2v3Z"/>
                                    <path d="M13 6v2"/>
                                    <path d="M13 11v2"/>
                                    <path d="M13 16v2"/>
                                </svg>

                                <?php echo htmlspecialchars($bookingLabel); ?>
                            </a>
                        </li>

                    <?php endif; ?>

                    <?php if ($userRole === 'tourist'): ?>

                        <!-- Tourist's saved bookings link. -->
                        <li>
                            <a href="/akwaaba/booking/my_bookings.php" class="<?php echo $isMyBookingsNav ? 'is-active' : ''; ?>"<?php echo $isMyBookingsNav ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                                    <path d="M16 2v4M8 2v4M3 10h18"/>
                                </svg>

                                <?php echo htmlspecialchars(ak360_translate('my_bookings')); ?>
                            </a>
                        </li>

                        <!-- Tourist dashboard link. -->
                        <li>
                            <a href="/akwaaba/auth/dashboard.php" class="<?php echo $isTouristDashNav ? 'is-active' : ''; ?>"<?php echo $isTouristDashNav ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="3" width="8" height="8" rx="1"/>
                                    <rect x="13" y="3" width="8" height="5" rx="1"/>
                                    <rect x="13" y="10" width="8" height="11" rx="1"/>
                                    <rect x="3" y="13" width="8" height="8" rx="1"/>
                                </svg>

                                <?php echo htmlspecialchars(ak360_translate('dashboard')); ?>
                            </a>
                        </li>

                    <?php elseif ($userRole === 'guide'): ?>

                        <!-- Guide dashboard link. -->
                        <li>
                            <a href="/akwaaba/guide/dashboard.php" class="<?php echo $isGuideDashNav ? 'is-active' : ''; ?>"<?php echo $isGuideDashNav ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <rect x="3" y="7" width="18" height="14" rx="2"/>
                                    <path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                    <path d="M3 12h18"/>
                                    <path d="M10 12v2h4v-2"/>
                                </svg>

                                <?php echo htmlspecialchars(ak360_translate('guide_dashboard')); ?>
                            </a>
                        </li>

                    <?php elseif ($userRole === 'admin'): ?>

                        <!-- Administrator dashboard link. -->
                        <li>
                            <a href="/akwaaba/admin/dashboard.php" class="<?php echo $isAdminDashNav ? 'is-active' : ''; ?>"<?php echo $isAdminDashNav ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/>
                                    <path d="m9 12 2 2 4-4"/>
                                </svg>

                                <?php echo htmlspecialchars(ak360_translate('admin_dashboard')); ?>
                            </a>
                        </li>

                    <?php endif; ?>

                    <?php if ($userRole): ?>

                        <!-- Logout link for authenticated users. -->
                        <li>
                            <a href="/akwaaba/auth/logout.php">
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M10 17l5-5-5-5"/>
                                    <path d="M15 12H3"/>
                                    <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                                </svg>

                                <?php echo htmlspecialchars(ak360_translate('logout')); ?>
                            </a>
                        </li>

                    <?php else: ?>

                        <!-- Login link for visitors. -->
                        <li>
                            <a href="/akwaaba/auth/login.php" class="<?php echo $isLoginNav ? 'is-active' : ''; ?>"<?php echo $isLoginNav ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <path d="M10 17l5-5-5-5"/>
                                    <path d="M15 12H3"/>
                                    <path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>
                                </svg>

                                <?php echo htmlspecialchars(ak360_translate('login')); ?>
                            </a>
                        </li>

                        <!-- Registration link for visitors. -->
                        <li>
                            <a href="/akwaaba/auth/register.php" class="<?php echo $isRegisterNav ? 'is-active' : ''; ?>"<?php echo $isRegisterNav ? ' aria-current="page"' : ''; ?>>
                                <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                                    <circle cx="9" cy="8" r="4"/>
                                    <path d="M3 21v-2a6 6 0 0 1 12 0v2"/>
                                    <path d="M19 8v6"/>
                                    <path d="M16 11h6"/>
                                </svg>

                                <?php echo htmlspecialchars(ak360_translate('register')); ?>
                            </a>
                        </li>

                    <?php endif; ?>

                    <!-- Global language switcher (works on every page). -->
                    <li class="nav-lang-item">
                        <!-- Submit language selection back to the current page path via GET. -->
                        <form method="GET" action="<?php echo htmlspecialchars($langSwitchBase, ENT_QUOTES, 'UTF-8'); ?>" class="nav-lang-form">
                            <!-- Preserve all existing query parameters (e.g., site_id, id) when switching language. -->
                            <?php foreach ($langSwitchParams as $paramKey => $paramVal): // Loop through existing query parameters ?>
                                <?php if (is_scalar($paramVal)): // Only preserve simple scalar parameter values ?>
                                    <!-- Carry forward each existing query parameter as a hidden form field. -->
                                    <input type="hidden" name="<?php echo htmlspecialchars((string) $paramKey, ENT_QUOTES, 'UTF-8'); ?>" value="<?php echo htmlspecialchars((string) $paramVal, ENT_QUOTES, 'UTF-8'); ?>">
                                <?php endif; ?>
                            <?php endforeach; ?>
                            <!-- Accessible screen-reader label for the language dropdown. -->
                            <label for="global-lang-select" class="visually-hidden"><?php echo ak360_t('language_label'); ?></label>
                            <!-- Auto-submitting dropdown listing all supported site languages. -->
                            <select
                                id="global-lang-select"
                                name="lang"
                                class="nav-lang-select"
                                onchange="this.form.submit()"
                                aria-label="<?php echo ak360_t('language_label'); ?>"
                            >
                                <?php foreach ($supportedLanguageNames as $langCode => $langDisplay): // Render an option for each supported language ?>
                                    <!-- Mark the user's currently active language as selected. -->
                                    <option value="<?php echo htmlspecialchars($langCode, ENT_QUOTES, 'UTF-8'); ?>"<?php echo $currentLanguage === $langCode ? ' selected' : ''; ?>>
                                        <?php echo htmlspecialchars($langDisplay, ENT_QUOTES, 'UTF-8'); // Output the display label safely ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    </li>

                </ul>
            </nav>

        </div>

    </header>

    <!-- Control the opening and closing of the mobile navigation. -->
    <script>
        // Retrieve the mobile menu controls.
        const navigationToggle = document.getElementById('nav-toggle');
        const mainNavigation = document.getElementById('main-navigation');

        const menuIcon = navigationToggle.querySelector('.nav-menu-icon');
        const closeIcon = navigationToggle.querySelector('.nav-close-icon');

        // Open or close the navigation menu.
        function toggleNavigation() {
            const menuIsOpen =
                navigationToggle.getAttribute('aria-expanded') === 'true';

            mainNavigation.classList.toggle('is-open', !menuIsOpen);

            navigationToggle.setAttribute(
                'aria-expanded',
                String(!menuIsOpen)
            );

            navigationToggle.setAttribute(
                'aria-label',
                menuIsOpen ? 'Open navigation menu' : 'Close navigation menu'
            );

            menuIcon.style.display = menuIsOpen ? 'block' : 'none';
            closeIcon.style.display = menuIsOpen ? 'none' : 'block';
        }

        // Listen for clicks on the mobile navigation button.
        navigationToggle.addEventListener('click', toggleNavigation);

        // Close the mobile menu when a navigation link is selected.
        mainNavigation.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                if (window.innerWidth <= 1024) {
                    mainNavigation.classList.remove('is-open');

                    navigationToggle.setAttribute('aria-expanded', 'false');
                    navigationToggle.setAttribute(
                        'aria-label',
                        'Open navigation menu'
                    );

                    menuIcon.style.display = 'block';
                    closeIcon.style.display = 'none';
                }
            });
        });

        // Close the menu when the Escape key is pressed.
        document.addEventListener('keydown', function (event) {
            if (
                event.key === 'Escape' &&
                navigationToggle.getAttribute('aria-expanded') === 'true'
            ) {
                toggleNavigation();
                navigationToggle.focus();
            }
        });

        // Reset the menu when returning to desktop screen size.
        window.addEventListener('resize', function () {
            if (window.innerWidth > 1024) {
                mainNavigation.classList.remove('is-open');

                navigationToggle.setAttribute('aria-expanded', 'false');
                navigationToggle.setAttribute(
                    'aria-label',
                    'Open navigation menu'
                );

                menuIcon.style.display = 'block';
                closeIcon.style.display = 'none';
            }
        });
    </script>

    <!-- Begin the main content area used by all website pages. -->
    <main class="container">
