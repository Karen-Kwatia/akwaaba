<?php
// =====================================================
// booking/book.php - CHOOSE A LANGUAGE, DATE AND TIME
// Owner: Yayra (booking system)
//
// This is the first step of booking a tour.
// A tourist arrives here from a site page, for example:
//   /akwaaba/booking/book.php?site_id=1
// They pick a language, then a date, then a time slot.
// Then they press "Continue" to choose tickets (next step).
//
// If no site is given in the address, we show a list of
// sites to choose from instead.
// =====================================================

// Load the shared login system. This starts the session,
// so the header can show whether someone is logged in.
// It also gives us $pdo, our database connection.
require_once __DIR__ . '/../includes/auth.php';
// Load shared slot availability helpers and disable stale caching.
require_once __DIR__ . '/slot_helpers.php'; // Import sendNoCacheHeaders() helper
sendNoCacheHeaders(); // Always serve fresh live availability from MySQL

// Tour booking is for tourists (and browsing guests), not admins or guides.
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'tourist') { // Check if the signed-in user is not a tourist
    $roleHome = $_SESSION['user_role'] === 'admin' // Pick the matching dashboard for admin vs guide
        ? '/akwaaba/admin/dashboard.php' // Send administrators back to the Admin Dashboard
        : '/akwaaba/guide/dashboard.php'; // Send tour guides back to the Guide Dashboard
    header('Location: ' . $roleHome); // Redirect non-tourist accounts away from booking
    exit; // Stop executing the booking page immediately
}

// -----------------------------------------------------
// 1. WORK OUT WHICH SITE THE TOURIST WANTS TO BOOK
// -----------------------------------------------------

// Read site_id from the address (?site_id=1).
// (int) turns it into a whole number, so text or
// harmful input becomes 0 and can't break our SQL.
$siteId = isset($_GET['site_id']) ? (int) $_GET['site_id'] : 0;

// This will hold the chosen site's details, if we find it.
$site = null;

// Only look the site up if a real number was given.
if ($siteId > 0) {

    // Prepare a query to find the active site with this id.
    // The ? is a placeholder: PDO fills it in safely.
    $siteQuery = $pdo->prepare(
        "SELECT id, name, region, description, opening_hours
         FROM sites
         WHERE id = ? AND status = 'active'"
    );

    // Run the query, putting $siteId in place of the ?.
    $siteQuery->execute([$siteId]);

    // Get the matching site (or false if none exists).
    $site = $siteQuery->fetch();
}

// -----------------------------------------------------
// 2. IF WE FOUND THE SITE, GET ITS PRICES AND LANGUAGES
// -----------------------------------------------------

// Start with empty lists, in case there is no site.
$prices = [];
$languages = [];

if ($site) {

    // Get the ticket prices for this site
    // (Ghanaian, foreigner, student, child).
    $priceQuery = $pdo->prepare(
        "SELECT ticket_type, price_ghs
         FROM site_prices
         WHERE site_id = ?
         ORDER BY price_ghs DESC"
    );
    $priceQuery->execute([$siteId]);

    // Store all price rows in a list.
    $prices = $priceQuery->fetchAll();

    // Get only the languages that have at least one upcoming tour slot
    // with free spaces calculated live from the bookings table.
    $languageQuery = $pdo->prepare( // Prepare query checking live remaining capacity per language
        "SELECT DISTINCT languages.id, languages.name
         FROM tour_slots
         INNER JOIN languages ON tour_slots.language_id = languages.id
         WHERE tour_slots.site_id = ?
           -- compare capacity against live non-cancelled seats in bookings
           AND COALESCE((
               SELECT SUM(b.num_people)
               FROM bookings b
               WHERE b.slot_id = tour_slots.id
                 AND b.status IN ('pending', 'confirmed', 'completed')
           ), 0) < tour_slots.capacity
           -- the slot must be in the future
           AND (tour_slots.tour_date > CURDATE()
                OR (tour_slots.tour_date = CURDATE()
                    AND tour_slots.start_time > CURTIME()))
         ORDER BY languages.name"
    );
    $languageQuery->execute([$siteId]);

    // Store the available languages in a list.
    $languages = $languageQuery->fetchAll();
}

// -----------------------------------------------------
// 3. IF THERE IS NO VALID SITE, GET ALL SITES TO CHOOSE
// -----------------------------------------------------

// This list is only used when no site was chosen.
$allSites = [];

if (!$site) {

    // Get every active site's id, name and region, A to Z.
    // query() is fine here because there is no user input.
    $allSites = $pdo->query(
        "SELECT id, name, region FROM sites WHERE status = 'active' ORDER BY name"
    )->fetchAll();
}

// Show the shared header and navigation at the top of the page.
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Load our own booking styles. The shared header only loads
     the main style.css, so each feature adds its own file here
     instead of editing the shared header. -->
<link rel="stylesheet" href="/akwaaba/assets/css/booking.css">

<?php if (!$site): ?>

    <!-- =================================================
         NO SITE CHOSEN: show a list of sites to pick from
         ================================================= -->
    <section class="content-card">

        <div class="booking-header-row">
            <div>
                <span class="calm-eyebrow calm-eyebrow--dark"><?php echo ak360_t('guided_tours'); ?></span>
                <h1><?php echo ak360_t('book_a_tour'); ?></h1>
            </div>
            <!-- Show a quick shortcut to My Bookings for signed-in tourists. -->
            <?php if (($_SESSION['user_role'] ?? '') === 'tourist'): ?>
                <a href="my_bookings.php" class="btn btn-outline"><?php echo ak360_t('my_bookings'); ?></a>
            <?php endif; ?>
        </div>

        <!-- If the address had a site_id that doesn't exist, say so. -->
        <?php if ($siteId > 0): ?>
            <p class="booking-message"><?php echo ak360_t('site_not_found_prompt'); ?></p>
        <?php else: ?>
            <p><?php echo ak360_t('choose_site_prompt'); ?></p>
        <?php endif; ?>

        <!-- One link per site. Each link opens this same page
             with that site's id, e.g. book.php?site_id=2 -->
        <ul class="site-choice-list">
            <?php foreach ($allSites as $oneSite): ?>
                <li>
                    <a class="site-choice" href="book.php?site_id=<?php echo (int) $oneSite['id']; ?>">
                        <!-- htmlspecialchars() makes text safe to show,
                             so stored text can't run as code in the page. -->
                        <strong><?php echo htmlspecialchars($oneSite['name']); ?></strong>
                        <span><?php echo htmlspecialchars($oneSite['region']); ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

    </section>

<?php else: ?>

    <!-- =================================================
         SITE CHOSEN: show its details and the slot picker
         ================================================= -->
    <section class="content-card">

        <div class="booking-header-row">
            <div>
                <span class="calm-eyebrow calm-eyebrow--dark"><?php echo ak360_t('step_select_session'); ?></span>
                <h1><?php echo ak360_t('book_a_tour'); ?>: <?php echo htmlspecialchars($site['name']); ?></h1>
            </div>
            <a href="book.php" class="btn btn-outline">&larr; <?php echo ak360_t('all_sites_btn'); ?></a>
        </div>
        <p class="site-meta">
            <?php echo htmlspecialchars($site['region']); ?>
            &middot;
            <?php echo htmlspecialchars($site['opening_hours'] ?? ''); ?>
        </p>

        <!-- Ticket prices, so the tourist knows the cost before choosing. -->
        <?php if ($prices): ?>
            <h2><?php echo ak360_t('ticket_prices'); ?></h2>
            <ul class="price-list">
                <?php foreach ($prices as $price): ?>
                    <li>
                        <!-- Output translated ticket category name (Ghanaian, Foreigner, Student, Child). -->
                        <span><?php echo ak360_t_value('ticket', $price['ticket_type']); // Translate ticket category ?></span>
                        <strong>GHS <?php echo number_format((float) $price['price_ghs'], 2); ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

    </section>

    <section class="content-card">

        <h2><?php echo ak360_t('choose_your_tour'); ?></h2>

        <?php if (!$languages): ?>

            <p class="booking-message">
                <?php echo ak360_t('no_tours_available'); ?>
            </p>

        <?php else: ?>

            <form id="slot-form" action="details.php" method="get">

                <!-- STEP 1: LANGUAGE -->
                <label for="language"><?php echo ak360_t('step_language'); ?></label>

                <!-- Pass translated JS status messages via data attributes for booking.js. -->
                <select id="language" name="language_id" data-site-id="<?php echo (int) $site['id']; ?>"
                        data-msg-loading="<?php echo ak360_t('js_loading_dates'); ?>"
                        data-msg-error="<?php echo ak360_t('js_load_dates_error'); ?>"
                        data-msg-empty="<?php echo ak360_t('js_no_tours_lang'); ?>"
                        data-label-of="<?php echo ak360_t('js_spaces_of'); ?>"
                        data-label-left="<?php echo ak360_t('js_spaces_left_suffix'); ?>"
                        data-label-guide="<?php echo ak360_t('label_guide'); ?>"
                        required>

                    <option value=""><?php echo ak360_t('choose_language_option'); ?></option>

                    <?php foreach ($languages as $language): ?>
                        <!-- Display each tour language translated into the user's active UI language. -->
                        <option value="<?php echo (int) $language['id']; ?>">
                            <?php echo ak360_t_value('lang', $language['name']); // Translate language option label ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <!-- STEP 2: DATE -->
                <div id="date-step" class="booking-step" hidden>
                    <p class="step-label"><?php echo ak360_t('step_date'); ?></p>
                    <div id="date-options" class="option-grid"></div>
                </div>

                <!-- STEP 3: TIME -->
                <div id="time-step" class="booking-step" hidden>
                    <p class="step-label"><?php echo ak360_t('step_time'); ?></p>
                    <div id="time-options" class="option-grid"></div>
                </div>

                <p id="slot-message" class="booking-message" aria-live="polite"></p>

                <input type="hidden" id="slot-id" name="slot_id" value="">

                <button type="submit" id="continue-button" class="btn btn-primary" disabled>
                    <?php echo ak360_t('continue_button'); ?>
                </button>

            </form>

        <?php endif; ?>

    </section>

    <!-- Load the JavaScript that makes the date and time
         buttons work. It only runs on this page. -->
    <script src="/akwaaba/assets/js/booking.js"></script>

<?php endif; ?>

<?php
// Show the shared footer at the bottom of the page.
require_once __DIR__ . '/../includes/footer.php';
?>
