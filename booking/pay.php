<?php
// =====================================================
// booking/pay.php - PAYMENT PAGE (DEMO, NO REAL MONEY)
// Owner: Yayra (booking system)
//
// Opened from the "Pay now" button on the ticket page or
// My bookings, for example:
//   /akwaaba/booking/pay.php?booking_id=5
//
// The tourist chooses how to pay:
//   - Mobile Money (MTN, Telecel or AT)
//   - Card
//   - Pay at site (pay the guide on the day)
//
// This is a SIMULATED payment for our school project: it
// checks the details look right, but no money moves and we
// don't connect to Paystack. process_payment.php does the work.
// =====================================================

// Load the shared login system: session, $pdo and requireLogin().
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in tourists can pay for tour bookings.
requireRole(['tourist'], '../auth/login.php');

// Make sure there is a security token for our form (CSRF protection).
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Read which booking to pay for. (int) makes it a safe number.
$bookingId = isset($_GET['booking_id']) ? (int) $_GET['booking_id'] : 0;

// -----------------------------------------------------
// 1. GET THE BOOKING (ONLY IF IT'S THIS TOURIST'S)
// -----------------------------------------------------
$bookingQuery = $pdo->prepare(
    "SELECT bookings.id, bookings.num_people, bookings.total_ghs, bookings.status,
            tour_slots.tour_date, tour_slots.start_time,
            sites.name AS site_name,
            -- 1 if the tour hasn't started yet
            (TIMESTAMP(tour_slots.tour_date, tour_slots.start_time) > NOW()) AS is_upcoming
     FROM bookings
     INNER JOIN tour_slots ON bookings.slot_id = tour_slots.id
     INNER JOIN sites      ON tour_slots.site_id = sites.id
     WHERE bookings.id = ? AND bookings.user_id = ?"
);
$bookingQuery->execute([$bookingId, $_SESSION['user_id']]);
$booking = $bookingQuery->fetch();

// Only bookings that are still "pending" (awaiting payment)
// and haven't happened yet can be paid for.
$canPay = $booking && $booking['status'] === 'pending' && $booking['is_upcoming'];

// -----------------------------------------------------
// 2. ANY ERROR FROM process_payment.php (e.g. declined)
// -----------------------------------------------------
$errorMessage = $_SESSION['payment_error'] ?? '';
unset($_SESSION['payment_error']);

// Show the shared header.
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Load our booking styles. -->
<link rel="stylesheet" href="/akwaaba/assets/css/booking.css">

<?php if (!$canPay): ?>

    <section class="content-card">
        <h1><?php echo ak360_t('payment_not_needed'); ?></h1>
        <p class="booking-message"><?php echo ak360_t('payment_not_needed_desc'); ?></p>
        <a href="my_bookings.php" class="btn btn-primary"><?php echo ak360_t('back_to_my_bookings'); ?></a>
    </section>

<?php else: ?>

    <!-- Vibrant photographic payment hero with booking total and quick-fact chips. -->
    <section class="ak-hero" style="--ak-hero-img: url('/akwaaba/images/home/nz_hero.jpg');">
        <div>
            <span class="ak-hero-eyebrow">&#128179; <?php echo ak360_t('pay_for_tour'); // Translated Pay for Tour eyebrow ?></span>
            <h1><?php echo htmlspecialchars($booking['site_name']); // Booked destination name ?></h1>
            <div class="ak-hero-chips">
                <span class="ak-hero-chip">&#128197; <strong><?php echo date('D j M Y', strtotime($booking['tour_date'])); // Tour date ?></strong></span>
                <span class="ak-hero-chip">&#128337; <strong><?php echo date('g:i A', strtotime($booking['start_time'])); // Tour time ?></strong></span>
                <span class="ak-hero-chip">&#128176; <strong>GHS <?php echo number_format((float) $booking['total_ghs'], 2); // Amount due ?></strong></span>
            </div>
        </div>
        <a href="my_bookings.php">&larr; <?php echo ak360_t('back_to_my_bookings'); // Translated back link ?></a>
    </section>

    <section class="content-card">

        <p class="demo-banner"><?php echo ak360_t('demo_payment_banner'); ?></p>

        <h1><?php echo ak360_t('pay_for_tour'); ?></h1>

        <p>
            <strong><?php echo htmlspecialchars($booking['site_name']); ?></strong>
            &middot; <?php echo date('D j M Y', strtotime($booking['tour_date'])); ?>
            &middot; <?php echo date('g:i A', strtotime($booking['start_time'])); ?>
            &middot; <?php echo (int) $booking['num_people']; ?> <?php echo ak360_t('label_people'); ?>
            &middot; AK360-<?php echo str_pad($booking['id'], 6, '0', STR_PAD_LEFT); ?>
        </p>

        <p class="pay-amount">GHS <?php echo number_format((float) $booking['total_ghs'], 2); ?></p>

        <?php if ($errorMessage): ?>
            <p class="booking-error"><?php echo htmlspecialchars($errorMessage); ?></p>
        <?php endif; ?>

        <form id="payment-form" action="process_payment.php" method="post">

            <input type="hidden" name="booking_id" value="<?php echo (int) $booking['id']; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">

            <p class="step-label"><?php echo ak360_t('how_to_pay'); ?></p>

            <div class="pay-methods">
                <label class="pay-method">
                    <input type="radio" name="method" value="momo" checked>
                    <span><strong><?php echo ak360_t('pay_momo'); ?></strong><?php echo ak360_t('pay_momo_desc'); ?></span>
                </label>
                <label class="pay-method">
                    <input type="radio" name="method" value="card">
                    <span><strong><?php echo ak360_t('pay_card'); ?></strong><?php echo ak360_t('pay_card_desc'); ?></span>
                </label>
                <label class="pay-method">
                    <input type="radio" name="method" value="pay_at_site">
                    <span><strong><?php echo ak360_t('pay_at_site'); ?></strong><?php echo ak360_t('pay_at_site_desc'); ?></span>
                </label>
            </div>

            <!-- ============ MOBILE MONEY FIELDS ============ -->
            <!-- data-method="momo" tells payment.js to show this box
                 only when Mobile Money is chosen. -->
            <div class="pay-fields" data-method="momo">

                <!-- Translated Mobile Money network selector label. -->
                <label for="network"><?php echo ak360_t('momo_network_label'); // Output translated Network label ?></label>
                <select id="network" name="network">
                    <option value="MTN">MTN Mobile Money</option>
                    <option value="Telecel">Telecel Cash</option>
                    <option value="AT">AT Money</option>
                </select>

                <!-- inputmode="numeric" shows a number keypad on phones. -->
                <label for="momo-number"><?php echo ak360_t('momo_number_label'); // Output translated Mobile Money number label ?></label>
                <input type="tel" id="momo-number" name="momo_number"
                       inputmode="numeric" maxlength="10" placeholder="024 123 4567">
                <!-- Translated demo guidance note for Mobile Money testing. -->
                <p class="small-print"><?php echo ak360_t('momo_demo_tip'); // Output translated MoMo demo tip ?></p>
            </div>

            <!-- ============ CARD FIELDS ============ -->
            <!-- hidden: payment.js shows this box only when Card is chosen. -->
            <div class="pay-fields" data-method="card" hidden>

                <!-- Translated cardholder name label. -->
                <label for="card-name"><?php echo ak360_t('card_name_label'); // Output translated Name on card label ?></label>
                <input type="text" id="card-name" name="card_name" autocomplete="cc-name">

                <!-- Translated card number label. -->
                <label for="card-number"><?php echo ak360_t('card_number_label'); // Output translated Card number label ?></label>
                <input type="text" id="card-number" name="card_number"
                       inputmode="numeric" maxlength="23" placeholder="4242 4242 4242 4242" autocomplete="cc-number">

                <!-- Expiry and CVV side by side. -->
                <div class="pay-row">
                    <div>
                        <!-- Translated card expiry label. -->
                        <label for="card-expiry"><?php echo ak360_t('card_expiry_label'); // Output translated Expiry label ?></label>
                        <input type="text" id="card-expiry" name="card_expiry"
                               inputmode="numeric" maxlength="5" placeholder="08/28" autocomplete="cc-exp">
                    </div>
                    <div>
                        <!-- Translated card CVV label. -->
                        <label for="card-cvv"><?php echo ak360_t('card_cvv_label'); // Output translated CVV label ?></label>
                        <input type="password" id="card-cvv" name="card_cvv"
                               inputmode="numeric" maxlength="4" placeholder="123" autocomplete="cc-csc">
                    </div>
                </div>
                <!-- Translated demo guidance note for card testing. -->
                <p class="small-print"><?php echo ak360_t('card_demo_tip'); // Output translated card demo tip ?></p>
            </div>

            <!-- ============ PAY AT SITE ============ -->
            <div class="pay-fields" data-method="pay_at_site" hidden>
                <!-- Translated pay-at-site reservation notice. -->
                <p><?php echo ak360_t('pay_at_site_note'); // Output translated pay-at-site note ?></p>
            </div>

            <!-- Messages from payment.js, e.g. "Enter a 10-digit number". -->
            <p id="payment-message" class="booking-error" aria-live="polite"></p>

            <!-- Submit button. payment.js changes its text for each method. -->
            <!-- data-amount stores the price so payment.js can write
                 e.g. "Pay GHS 105.00" on the button. -->
            <button type="submit" id="pay-button" class="btn btn-primary"
                    data-amount="<?php echo number_format((float) $booking['total_ghs'], 2); ?>">
                <?php echo ak360_t('pay_amount_prefix'); // Output translated Pay verb ?> GHS <?php echo number_format((float) $booking['total_ghs'], 2); ?>
            </button>
            <a href="confirmation.php?booking_id=<?php echo (int) $booking['id']; ?>" class="btn btn-outline"><?php echo ak360_t('pay_later'); ?></a>
        </form>

    </section>

    <!-- JavaScript that shows the right fields and checks them. -->
    <script src="/akwaaba/assets/js/payment.js"></script>

<?php endif; ?>

<?php
// Show the shared footer.
require_once __DIR__ . '/../includes/footer.php';
?>
