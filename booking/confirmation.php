<?php
// =====================================================
// booking/confirmation.php - BOOKING CONFIRMATION AND TICKET
// Owner: Yayra (booking system)
//
// Third step of booking. After process_booking.php saves a
// booking, it sends the tourist here, for example:
//   /akwaaba/booking/confirmation.php?booking_id=3
//
// This page shows:
//   - a booking reference (e.g. AK360-000003)
//   - the tour details and how much it costs
//   - a QR code ticket the guide scans at the site
// Tourists can only see THEIR OWN bookings.
// =====================================================

// Load the shared login system: session, $pdo and requireLogin().
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in tourists can view their booking ticket.
requireRole(['tourist'], '../auth/login.php');

// -----------------------------------------------------
// 1. READ WHICH BOOKING TO SHOW
// -----------------------------------------------------

// Read booking_id from the address. (int) makes it a safe number.
$bookingId = isset($_GET['booking_id']) ? (int) $_GET['booking_id'] : 0;

// -----------------------------------------------------
// 2. GET THE BOOKING, BUT ONLY IF IT BELONGS TO THIS USER
// -----------------------------------------------------

// Get the booking with its slot, site, language and guide.
// "bookings.user_id = ?" makes sure people can't see someone
// else's booking just by changing the number in the address.
$bookingQuery = $pdo->prepare(
    "SELECT bookings.id,
            bookings.num_people,
            bookings.total_ghs,
            bookings.status,
            bookings.qr_token,
            bookings.created_at,
            tour_slots.tour_date,
            tour_slots.start_time,
            tour_slots.site_id,
            sites.name      AS site_name,
            sites.region    AS site_region,
            languages.name  AS language_name,
            users.name      AS guide_name
     FROM bookings
     INNER JOIN tour_slots ON bookings.slot_id = tour_slots.id
     INNER JOIN sites      ON tour_slots.site_id = sites.id
     INNER JOIN languages  ON tour_slots.language_id = languages.id
     INNER JOIN guides     ON tour_slots.guide_id = guides.id
     INNER JOIN users      ON guides.user_id = users.id
     WHERE bookings.id = ?
       AND bookings.user_id = ?"
);

// Run it with the booking id and the logged-in user's id.
$bookingQuery->execute([$bookingId, $_SESSION['user_id']]);

// Get the booking (or false if not found / not theirs).
$booking = $bookingQuery->fetch();

// -----------------------------------------------------
// 3. PREPARE THINGS TO SHOW
// -----------------------------------------------------

if ($booking) {

    // A friendly booking reference: "AK360-" plus the id padded
    // with zeros to 6 digits, e.g. booking 3 becomes AK360-000003.
    $reference = 'AK360-' . str_pad($booking['id'], 6, '0', STR_PAD_LEFT);

    // A friendly label for each booking status.
    $statusLabels = [
        'pending'   => 'Awaiting payment',
        'confirmed' => 'Confirmed',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ];

    // Pick this booking's label (or show the raw status if unknown).
    $statusLabel = $statusLabels[$booking['status']] ?? $booking['status'];

    // Get the latest successful (or pay-at-site) payment for this
    // booking, if there is one, to show how it was paid.
    $paymentQuery = $pdo->prepare(
        "SELECT method, status, provider_ref, created_at
         FROM payments
         WHERE booking_id = ? AND status IN ('paid', 'pending', 'refunded')
         ORDER BY id DESC
         LIMIT 1"
    );
    $paymentQuery->execute([$booking['id']]);
    $payment = $paymentQuery->fetch();

    // Friendly names for the payment methods and statuses.
    $methodLabels = ['momo' => 'Mobile Money', 'card' => 'Card', 'pay_at_site' => 'Pay at site'];
    $paymentStatusLabels = ['paid' => 'Paid', 'pending' => 'To pay at the site', 'refunded' => 'Refunded'];
}

// Show the shared header and navigation.
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Load our booking styles. -->
<link rel="stylesheet" href="/akwaaba/assets/css/booking.css">

<?php if (!$booking): ?>

    <section class="content-card">
        <h1><?php echo ak360_t('booking_not_found'); ?></h1>
        <p class="booking-message"><?php echo ak360_t('booking_not_found_desc'); ?></p>
        <a href="book.php" class="btn btn-primary"><?php echo ak360_t('book_a_tour'); ?></a>
    </section>

<?php else: ?>

    <section class="content-card ticket">

        <p class="ticket-success"><?php echo ak360_t('booking_received'); ?></p>

        <h1><?php echo htmlspecialchars($reference); ?></h1>

        <p>
            <span class="status-badge status-<?php echo htmlspecialchars($booking['status']); ?>">
                <?php echo ak360_t('status_' . $booking['status']); ?>
            </span>
        </p>

        <div class="ticket-body">

            <ul class="tour-summary">
                <li><span><?php echo ak360_t('label_site'); ?></span><strong><?php echo htmlspecialchars($booking['site_name']); ?></strong></li>
                <li><span><?php echo ak360_t('label_region'); ?></span><strong><?php echo htmlspecialchars($booking['site_region']); ?></strong></li>
                <li><span><?php echo ak360_t('label_date'); ?></span><strong><?php echo date('l j F Y', strtotime($booking['tour_date'])); ?></strong></li>
                <li><span><?php echo ak360_t('label_time'); ?></span><strong><?php echo date('g:i A', strtotime($booking['start_time'])); ?></strong></li>
                <li><span><?php echo ak360_t('label_language'); ?></span><strong><?php echo htmlspecialchars($booking['language_name']); ?></strong></li>
                <li><span><?php echo ak360_t('label_guide'); ?></span><strong><?php echo htmlspecialchars($booking['guide_name']); ?></strong></li>
                <li><span><?php echo ak360_t('label_people'); ?></span><strong><?php echo (int) $booking['num_people']; ?></strong></li>
                <li><span><?php echo ak360_t('label_total'); ?></span><strong>GHS <?php echo number_format((float) $booking['total_ghs'], 2); ?></strong></li>
            </ul>

            <div class="ticket-qr">
                <div id="qr-code" data-token="<?php echo htmlspecialchars($booking['qr_token']); ?>"></div>
                <p class="small-print"><?php echo ak360_t('show_qr_note'); ?></p>
            </div>
        </div>

        <?php if ($booking['status'] === 'pending'): ?>

            <p class="booking-message"><?php echo ak360_t('please_pay_note'); ?></p>
            <a href="pay.php?booking_id=<?php echo (int) $booking['id']; ?>" class="btn btn-primary"><?php echo ak360_t('pay_now'); ?></a>

        <?php elseif ($payment): ?>

            <!-- Translated payment method, status, and transaction reference summary. -->
            <ul class="tour-summary payment-summary">
                <!-- Payment method row. -->
                <li><span><?php echo ak360_t('payment_label'); // Translated Payment label ?></span><strong><?php echo ak360_t('pay_' . $payment['method']); // Translate payment method ?></strong></li>
                <!-- Payment status row. -->
                <li><span><?php echo ak360_t('payment_status_label'); // Translated Payment status label ?></span><strong><?php echo ak360_t_value('pay_status', $payment['status']); // Translate payment status ?></strong></li>
                <!-- Transaction reference row. -->
                <li><span><?php echo ak360_t('transaction_ref_label'); // Translated Transaction ref label ?></span><strong><?php echo htmlspecialchars($payment['provider_ref']); ?></strong></li>
            </ul>

        <?php endif; ?>

        <div class="ticket-actions">
            <button type="button" class="btn btn-primary" onclick="window.print()"><?php echo ak360_t('print_ticket'); ?></button>
            <a href="book.php" class="btn btn-secondary"><?php echo ak360_t('book_another_tour'); ?></a>
            <a href="my_bookings.php" class="btn btn-outline"><?php echo ak360_t('my_bookings'); ?></a>
        </div>

    </section>

    <!-- qrcode.js: a small free library that draws QR codes.
         We load it from cdnjs, a trusted public library host. -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <script>
        // Find the empty box where the QR code goes.
        const qrBox = document.getElementById('qr-code');

        // Check that both the QR target box and the QRCode library loaded successfully.
        if (qrBox && typeof QRCode !== 'undefined') { // Verify QR container and CDN library exist
            // Draw a QR code containing the booking's secret token.
            new QRCode(qrBox, { // Instantiate the QR code canvas/image inside qrBox
                text: qrBox.dataset.token, // Encode the unique booking QR token
                width: 180, // Render QR graphic at 180px wide
                height: 180, // Render QR graphic at 180px tall
                correctLevel: QRCode.CorrectLevel.M // Use medium error correction for reliable scanning
            });
        } else if (qrBox) { // Handle offline environments where cdnjs could not load
            // Graceful fallback if the QR library cannot load offline.
            qrBox.textContent = qrBox.dataset.token || ''; // Display the raw booking token text instead
            qrBox.style.fontFamily = 'monospace'; // Render token in fixed-width monospace font
            qrBox.style.fontSize = '12px'; // Keep long token legible inside the card
            qrBox.style.wordBreak = 'break-all'; // Wrap long tokens cleanly on narrow screens
        }
    </script>

<?php endif; ?>

<?php
// Show the shared footer.
require_once __DIR__ . '/../includes/footer.php';
?>
