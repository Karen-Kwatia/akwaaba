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

    <!-- Vibrant photographic confirmation hero with live booking quick-fact chips. -->
    <section class="ak-hero" style="--ak-hero-img: url('/akwaaba/images/home/cc_hero.jpg');">
        <div>
            <span class="ak-hero-eyebrow">&#10003; <?php echo ak360_t('booking_received'); // Translated booking received eyebrow ?></span>
            <h1><?php echo htmlspecialchars($booking['site_name']); // Booked destination name ?></h1>
            <div class="ak-hero-chips">
                <span class="ak-hero-chip">&#128197; <strong><?php echo date('D j M Y', strtotime($booking['tour_date'])); // Tour date ?></strong></span>
                <span class="ak-hero-chip">&#128337; <strong><?php echo date('g:i A', strtotime($booking['start_time'])); // Tour start time ?></strong></span>
                <span class="ak-hero-chip">&#128101; <strong><?php echo (int) $booking['num_people']; // Party size ?></strong> <?php echo ak360_t('label_people'); // Translated people label ?></span>
                <span class="ak-hero-chip">&#127915; <strong><?php echo htmlspecialchars($reference); // Booking reference ?></strong></span>
            </div>
        </div>
        <a href="my_bookings.php"><?php echo ak360_t('my_bookings'); // Translated My Bookings shortcut ?> &rarr;</a>
    </section>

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
                <li><span><?php echo ak360_t('label_region'); ?></span><strong><?php echo ak360_t_value('region', $booking['site_region']); // Translated region name ?></strong></li>
                <li><span><?php echo ak360_t('label_date'); ?></span><strong><?php echo date('l j F Y', strtotime($booking['tour_date'])); ?></strong></li>
                <li><span><?php echo ak360_t('label_time'); ?></span><strong><?php echo date('g:i A', strtotime($booking['start_time'])); ?></strong></li>
                <li><span><?php echo ak360_t('label_language'); ?></span><strong><?php echo ak360_t_value('lang', $booking['language_name']); // Translated language name ?></strong></li>
                <li><span><?php echo ak360_t('label_guide'); ?></span><strong><?php echo htmlspecialchars($booking['guide_name']); ?></strong></li>
                <li><span><?php echo ak360_t('label_people'); ?></span><strong><?php echo (int) $booking['num_people']; ?></strong></li>
                <li><span><?php echo ak360_t('label_total'); ?></span><strong>GHS <?php echo number_format((float) $booking['total_ghs'], 2); ?></strong></li>
            </ul>

            <div class="ticket-qr">
                <!-- QR code canvas rendered immediately via qrcode.js with instant PNG download support. -->
                <div
                    id="qr-code"
                    data-token="<?php echo htmlspecialchars($booking['qr_token']); ?>"
                    data-ref="<?php echo htmlspecialchars($reference); ?>"
                    data-site="<?php echo htmlspecialchars($booking['site_name']); ?>"
                    data-datetime="<?php echo htmlspecialchars(date('D j M Y', strtotime($booking['tour_date'])) . ' · ' . date('g:i A', strtotime($booking['start_time']))); ?>"
                ></div>
                <p class="small-print"><?php echo ak360_t('show_qr_note'); ?></p>
                <!-- One-click Download QR Code button saving a crisp branded PNG pass. -->
                <button type="button" id="download-qr-btn" class="btn btn-secondary" style="margin-top: 12px; width: 100%;">
                    &#8595; <?php echo ak360_t('download_qr_btn'); // Output translated Download QR Code label ?>
                </button>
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
            <button type="button" class="btn btn-primary" onclick="document.getElementById('download-qr-btn')?.click()"><?php echo ak360_t('download_qr_btn'); // Download QR button ?></button>
            <button type="button" class="btn btn-secondary" onclick="window.print()"><?php echo ak360_t('print_ticket'); ?></button>
            <a href="book.php" class="btn btn-outline"><?php echo ak360_t('book_another_tour'); ?></a>
            <a href="my_bookings.php" class="btn btn-outline"><?php echo ak360_t('my_bookings'); ?></a>
        </div>

    </section>

    <!-- qrcode.js draws crisp scannable QR codes right in the browser. -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>

    <script>
        // Find the QR container and download button.
        const qrBox = document.getElementById('qr-code'); // QR code host element
        const downloadQrBtn = document.getElementById('download-qr-btn'); // Download PNG button

        // Render QR code immediately when qrcode.js loads.
        if (qrBox && typeof QRCode !== 'undefined') { // Verify container and QR library exist
            new QRCode(qrBox, { // Draw QR code for unique booking token
                text: qrBox.dataset.token, // Encode unique booking token
                width: 196, // Crisp 196px width
                height: 196, // Crisp 196px height
                correctLevel: QRCode.CorrectLevel.M // Medium error correction for reliable scanning
            });
        } else if (qrBox) { // Offline fallback when CDN is unreachable
            qrBox.textContent = qrBox.dataset.token || ''; // Show raw token text
            qrBox.style.fontFamily = 'monospace'; // Monospace readability
            qrBox.style.fontSize = '12px'; // Compact text size
            qrBox.style.wordBreak = 'break-all'; // Wrap long tokens cleanly
        }

        // Export a crisp branded Akwaaba 360 PNG QR ticket pass when "Download QR Code" is clicked.
        if (downloadQrBtn && qrBox) { // Wire download button click handler
            downloadQrBtn.addEventListener('click', function () { // Generate & trigger PNG file download
                const srcCanvas = qrBox.querySelector('canvas'); // Prefer QR canvas element
                const srcImg = qrBox.querySelector('img'); // Fallback QR image element
                const ref = qrBox.dataset.ref || 'AK360-TICKET'; // Booking reference code
                const siteName = qrBox.dataset.site || 'Akwaaba 360 Tour'; // Destination name
                const dtLabel = qrBox.dataset.datetime || ''; // Tour date & time string

                // Draw a clean white 420x520 PNG pass card with Ghana flag accent, QR code, and ticket info.
                const out = document.createElement('canvas'); // Offscreen export canvas
                out.width = 420; // High-DPI card width
                out.height = 520; // High-DPI card height
                const ctx = out.getContext('2d'); // 2D drawing context

                ctx.fillStyle = '#fbf8f2'; // Warm ivory card background
                ctx.fillRect(0, 0, out.width, out.height); // Fill card background

                // Draw Ghana flag tricolor header stripe (Red, Gold, Green).
                ctx.fillStyle = '#CE1126'; ctx.fillRect(0, 0, 140, 10); // Red band
                ctx.fillStyle = '#FCD116'; ctx.fillRect(140, 0, 140, 10); // Gold band
                ctx.fillStyle = '#006B3F'; ctx.fillRect(280, 0, 140, 10); // Green band

                // Header branding and booking reference.
                ctx.fillStyle = '#12100c'; // Obsidian ink
                ctx.font = 'bold 20px Georgia, serif'; // Editorial serif title
                ctx.textAlign = 'center'; // Center text
                ctx.fillText('AKWAABA 360 · TOUR PASS', 210, 48); // Ticket heading
                ctx.fillStyle = '#006B3F'; // Forest green accent
                ctx.font = 'bold 16px sans-serif'; // Reference code font
                ctx.fillText(ref, 210, 74); // Print booking reference

                // Draw white QR backing box and composite the scannable QR graphic.
                ctx.fillStyle = '#ffffff'; // Pure white quiet zone for reliable scanning
                ctx.fillRect(88, 96, 244, 244); // Quiet-zone padding around QR
                ctx.strokeStyle = '#d9a227'; // Gold border around QR
                ctx.lineWidth = 2; // Crisp 2px border
                ctx.strokeRect(88, 96, 244, 244); // Stroke QR frame

                const drawAndSave = function (sourceEl) { // Draw QR source and trigger browser download
                    if (sourceEl) { // Copy QR bitmap centered inside quiet zone
                        ctx.drawImage(sourceEl, 108, 116, 204, 204); // Draw sharp QR code
                    }
                    // Print destination name and tour date/time underneath the QR code.
                    ctx.fillStyle = '#1b1813'; // Ink dark
                    ctx.font = 'bold 18px Georgia, serif'; // Destination name font
                    ctx.fillText(siteName, 210, 384); // Render site name
                    ctx.fillStyle = '#5b5348'; // Muted ink
                    ctx.font = '14px sans-serif'; // Date/time font
                    ctx.fillText(dtLabel, 210, 412); // Render tour date & time
                    ctx.fillStyle = '#7a7062'; // Subtle footer text
                    ctx.font = '11px monospace'; // Token text font
                    ctx.fillText('Token: ' + (qrBox.dataset.token || '').slice(0, 18) + '...', 210, 452); // Render token snippet

                    // Bottom Ghana flag accent strip.
                    ctx.fillStyle = '#CE1126'; ctx.fillRect(0, 510, 140, 10); // Red band
                    ctx.fillStyle = '#FCD116'; ctx.fillRect(140, 510, 140, 10); // Gold band
                    ctx.fillStyle = '#006B3F'; ctx.fillRect(280, 510, 140, 10); // Green band

                    // Trigger PNG file download immediately.
                    const link = document.createElement('a'); // Temporary download anchor
                    link.download = ref + '-QR-Pass.png'; // Descriptive filename
                    link.href = out.toDataURL('image/png'); // Encode canvas as PNG data URL
                    document.body.appendChild(link); // Mount anchor
                    link.click(); // Initiate download
                    document.body.removeChild(link); // Clean up anchor
                };

                if (srcCanvas) { // Draw directly from QR canvas when available
                    drawAndSave(srcCanvas); // Export PNG immediately
                } else if (srcImg && srcImg.complete) { // Fallback to QR <img> element
                    drawAndSave(srcImg); // Export PNG immediately
                } else { // Fallback if offline without QR library
                    drawAndSave(null); // Still export branded text pass
                }
            });
        }
    </script>

<?php endif; ?>

<?php
// Show the shared footer.
require_once __DIR__ . '/../includes/footer.php';
?>
