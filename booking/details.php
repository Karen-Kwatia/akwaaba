<?php
// =====================================================
// booking/details.php - CHOOSE TICKETS AND SEE THE TOTAL
// Owner: Yayra (booking system)
//
// Second step of booking. The tourist arrives here after
// choosing a time on book.php, for example:
//   /akwaaba/booking/details.php?slot_id=3
//
// This page:
//   1. Shows a summary of the chosen tour.
//   2. Asks how many people of each ticket type.
//   3. Shows the total price, updating live (JavaScript).
//   4. Sends the choices to process_booking.php to save.
// Only logged-in tourists can book.
// =====================================================

// Load the shared login system: starts the session and
// gives us $pdo (database) and requireLogin()/requireRole().
require_once __DIR__ . '/../includes/auth.php';
// Disable browser caching so remaining spaces are always fresh from MySQL.
require_once __DIR__ . '/slot_helpers.php'; // Import sendNoCacheHeaders() helper
sendNoCacheHeaders(); // Send no-store headers before rendering live availability

// Tour booking is for tourists (and browsing guests), not admins or guides.
if (isset($_SESSION['user_role']) && $_SESSION['user_role'] !== 'tourist') { // Check if the signed-in user is not a tourist
    $roleHome = $_SESSION['user_role'] === 'admin' // Choose the appropriate role dashboard URL
        ? '/akwaaba/admin/dashboard.php' // Admin dashboard redirect target
        : '/akwaaba/guide/dashboard.php'; // Guide dashboard redirect target
    header('Location: ' . $roleHome); // Redirect admins and guides away from ticket selection
    exit; // Halt script execution immediately after redirect
}

// -----------------------------------------------------
// 1. READ THE CHOSEN SLOT FROM THE ADDRESS
// -----------------------------------------------------

// Read slot_id from the address (?slot_id=3).
// (int) turns it into a whole number, so bad input becomes 0.
$slotId = isset($_GET['slot_id']) ? (int) $_GET['slot_id'] : 0;

// This will hold the slot's details if we find it.
$slot = null;

if ($slotId > 0) {

    // Get everything we need to describe the tour in one query,
    // computing spaces_left live directly from active rows in bookings.
    $slotQuery = $pdo->prepare( // Prepare live slot summary query
        "SELECT tour_slots.id,
                tour_slots.site_id,
                tour_slots.tour_date,
                tour_slots.start_time,
                tour_slots.capacity,
                -- spaces left = capacity minus live non-cancelled seats in bookings
                GREATEST(0, tour_slots.capacity - COALESCE((
                    SELECT SUM(b.num_people)
                    FROM bookings b
                    WHERE b.slot_id = tour_slots.id
                      AND b.status IN ('pending', 'confirmed', 'completed')
                ), 0)) AS spaces_left,
                sites.name      AS site_name,
                languages.name  AS language_name,
                users.name      AS guide_name
         FROM tour_slots
         INNER JOIN sites     ON tour_slots.site_id = sites.id
         INNER JOIN languages ON tour_slots.language_id = languages.id
         INNER JOIN guides    ON tour_slots.guide_id = guides.id
         INNER JOIN users     ON guides.user_id = users.id
         WHERE tour_slots.id = ?
           -- the tour must still be in the future
           AND (tour_slots.tour_date > CURDATE()
                OR (tour_slots.tour_date = CURDATE()
                    AND tour_slots.start_time > CURTIME()))"
    );

    // Run the query with the slot id filled in safely.
    $slotQuery->execute([$slotId]);

    // Get the slot (or false if it doesn't exist or is in the past).
    $slot = $slotQuery->fetch();
}

// -----------------------------------------------------
// 2. GET THE TICKET PRICES FOR THIS SITE
// -----------------------------------------------------

// Start with an empty list, in case there is no slot.
$prices = [];

if ($slot) {

    // Get each ticket type and its price for the slot's site.
    $priceQuery = $pdo->prepare(
        "SELECT ticket_type, price_ghs
         FROM site_prices
         WHERE site_id = ?
         ORDER BY price_ghs DESC"
    );
    $priceQuery->execute([$slot['site_id']]);
    $prices = $priceQuery->fetchAll();
}

// -----------------------------------------------------
// 3. WORK OUT WHO IS LOOKING AT THE PAGE
// -----------------------------------------------------

// True if someone is logged in (the login system sets user_id).
$isLoggedIn = isset($_SESSION['user_id']);

// True only if the logged-in person has a tourist account.
// Guides and admins can't book tours for themselves.
$isTourist = $isLoggedIn && ($_SESSION['user_role'] ?? '') === 'tourist';

// -----------------------------------------------------
// 4. SECURITY TOKEN FOR THE FORM (CSRF PROTECTION)
// -----------------------------------------------------

// A CSRF token is a secret random code stored in the session
// and hidden in our form. When the form is sent, we check the
// codes match. This stops other websites from secretly
// submitting a booking using the tourist's login.
if (empty($_SESSION['csrf_token'])) {

    // random_bytes(32) makes 32 random bytes; bin2hex() turns
    // them into 64 letters and numbers we can put in a form.
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// -----------------------------------------------------
// 5. ANY ERROR MESSAGE FROM process_booking.php
// -----------------------------------------------------

// If saving the booking failed, process_booking.php stores a
// message in the session and sends the tourist back here.
$errorMessage = $_SESSION['booking_error'] ?? '';

// Remove it so it only shows once.
unset($_SESSION['booking_error']);

// Show the shared header and navigation.
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Load our booking styles (the shared header only loads style.css). -->
<link rel="stylesheet" href="/akwaaba/assets/css/booking.css">

<?php if (!$slot): ?>

    <section class="content-card">
        <h1><?php echo ak360_t('tour_not_available'); ?></h1>
        <p class="booking-message"><?php echo ak360_t('tour_not_available_desc'); ?></p>

        <a href="book.php" class="btn btn-primary"><?php echo ak360_t('choose_a_tour'); ?></a>
    </section>

<?php else: ?>

    <section class="content-card">

        <h1><?php echo ak360_t('your_tour'); ?></h1>

        <ul class="tour-summary">
            <li><span><?php echo ak360_t('label_site'); ?></span><strong><?php echo htmlspecialchars($slot['site_name']); ?></strong></li>
            <li><span><?php echo ak360_t('label_date'); ?></span><strong><?php echo date('l j F Y', strtotime($slot['tour_date'])); ?></strong></li>
            <li><span><?php echo ak360_t('label_time'); ?></span><strong><?php echo date('g:i A', strtotime($slot['start_time'])); ?></strong></li>
            <li><span><?php echo ak360_t('label_language'); ?></span><strong><?php echo htmlspecialchars($slot['language_name']); ?></strong></li>
            <li><span><?php echo ak360_t('label_guide'); ?></span><strong><?php echo htmlspecialchars($slot['guide_name']); ?></strong></li>
            <li><span><?php echo ak360_t('label_spaces_left'); ?></span><strong><?php echo (int) $slot['spaces_left']; ?> / <?php echo (int) $slot['capacity']; ?></strong></li>
        </ul>

        <a href="book.php?site_id=<?php echo (int) $slot['site_id']; ?>">&larr; <?php echo ak360_t('choose_different_time'); ?></a>

    </section>

    <section class="content-card">

        <?php if ((int) $slot['spaces_left'] <= 0): ?>

            <h2><?php echo ak360_t('tour_full'); ?></h2>
            <p class="booking-message"><?php echo ak360_t('tour_full_desc'); ?></p>
            <a href="book.php?site_id=<?php echo (int) $slot['site_id']; ?>" class="btn btn-primary"><?php echo ak360_t('choose_another_time'); ?></a>

        <?php elseif (!$isLoggedIn): ?>

            <h2><?php echo ak360_t('login_to_book'); ?></h2>
            <p><?php echo ak360_t('login_to_book_desc'); ?></p>
            <!-- Build a return URL so logging in brings the tourist straight back to this slot. -->
            <?php $bookingReturnUrl = 'booking/details.php?slot_id=' . (int) $slot['id']; ?>
            <div class="button-group">
                <a href="/akwaaba/auth/login.php?redirect=<?php echo rawurlencode($bookingReturnUrl); ?>" class="btn btn-primary"><?php echo ak360_t('login'); ?></a>
                <a href="/akwaaba/auth/register.php" class="btn btn-secondary"><?php echo ak360_t('create_account'); ?></a>
            </div>

        <?php elseif (!$isTourist): ?>

            <h2><?php echo ak360_t('tourist_accounts_only'); ?></h2>
            <p class="booking-message"><?php echo ak360_t('tourist_accounts_only_desc'); ?></p>

        <?php else: ?>

            <h2><?php echo ak360_t('choose_tickets'); ?></h2>

            <?php if ($errorMessage): ?>
                <p class="booking-error"><?php echo htmlspecialchars($errorMessage); ?></p>
            <?php endif; ?>

            <form id="ticket-form" action="process_booking.php" method="post"
                  data-spaces-left="<?php echo (int) $slot['spaces_left']; ?>">

                <input type="hidden" name="slot_id" value="<?php echo (int) $slot['id']; ?>">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

                <div class="ticket-rows">
                    <?php foreach ($prices as $price): ?>
                        <?php
                        $inputId = 'qty-' . strtolower($price['ticket_type']);
                        ?>
                        <div class="ticket-row">

                            <label for="<?php echo $inputId; ?>">
                                <!-- Output translated ticket category name. -->
                                <strong><?php echo ak360_t_value('ticket', $price['ticket_type']); // Translate ticket category ?></strong>
                                <span>GHS <?php echo number_format((float) $price['price_ghs'], 2); ?> <?php echo ak360_t('each_label'); ?></span>
                            </label>

                            <input type="number"
                                   id="<?php echo $inputId; ?>"
                                   class="ticket-qty"
                                   name="qty[<?php echo htmlspecialchars($price['ticket_type']); ?>]"
                                   value="0"
                                   min="0"
                                   max="<?php echo (int) $slot['spaces_left']; ?>"
                                   data-price="<?php echo htmlspecialchars($price['price_ghs']); ?>">
                        </div>
                    <?php endforeach; ?>
                </div>

                <p class="ticket-total">
                    <?php echo ak360_t('label_people'); ?>: <strong id="people-count">0</strong>
                    &middot;
                    <?php echo ak360_t('label_total'); ?>: <strong>GHS <span id="total-price">0.00</span></strong>
                </p>

                <p id="ticket-message" class="booking-error" aria-live="polite"></p>

                <button type="submit" id="book-button" class="btn btn-primary" disabled>
                    <?php echo ak360_t('confirm_booking'); ?>
                </button>

                <p class="small-print"><?php echo ak360_t('prices_rechecked_note'); ?></p>
            </form>

            <!-- JavaScript for the live total. Only loaded when the form is shown. -->
            <script src="/akwaaba/assets/js/booking-details.js"></script>

        <?php endif; ?>

    </section>

<?php endif; ?>

<?php
// Show the shared footer.
require_once __DIR__ . '/../includes/footer.php';
?>
