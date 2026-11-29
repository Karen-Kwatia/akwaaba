<?php
// =====================================================
// booking/booking_lang.php - BOOKING TRANSLATIONS
// Owner: Yayra (booking system)
//
// Makes every booking page follow the language the tourist
// picked in Preferences (English, Twi, French or Spanish).
//
// It plugs into Nkunim's shared language system
// (includes/language.php), which works out the current
// language and stores it in $currentLanguage.
//
// How to use it in a booking page:
//   require_once __DIR__ . '/booking_lang.php';
//   echo bt('choose_tour');                 // "Choose your tour"
//   echo bt('spaces_left_of', 13, 15);      // "13 of 15 left"
//   echo bookingDate('2026-12-05');         // "Sat 5 Dec 2026"
//
// Twi wording: please ask a Twi speaker on the team to check
// the 'tw' section and improve anything that sounds unnatural.
// =====================================================

// Load Nkunim's language system. It starts the session and
// sets $currentLanguage to 'en', 'tw', 'fr' or 'es'.
require_once __DIR__ . '/../includes/language.php';

// -----------------------------------------------------
// 1. ALL BOOKING TEXT, IN FOUR LANGUAGES
// -----------------------------------------------------
// %s and %d are placeholders that bt() fills in,
// e.g. bt('guide_label', 'Yaa Boateng') -> "Guide: Yaa Boateng".
$bookingText = [

    // =================== ENGLISH ===================
    'en' => [
        // Step 1: choose a site, language, date and time
        'book_title' => 'Book a Tour',
        'book_tour_at' => 'Book a Tour: %s',
        'choose_site' => 'Choose the site you would like to visit.',
        'site_not_found' => "Sorry, we couldn't find that site. Please choose one below.",
        'ticket_prices' => 'Ticket prices',
        'choose_tour' => 'Choose your tour',
        'no_tours_site' => 'There are no tours available to book at this site right now. Please check back soon.',
        'step_language' => '1. Tour language',
        'choose_language' => 'Choose a language',
        'no_tours_yet' => '%s (no tours yet)',
        'step_date' => '2. Choose a date',
        'step_time' => '3. Choose a time',
        'continue' => 'Continue',
        'loading_dates' => 'Loading available dates...',
        'load_error' => 'Sorry, we could not load the tour dates. Please try again.',
        'no_tours_lang' => 'No tours are available in this language right now.',
        'spaces_left_of' => '%1$d of %2$d left',
        'guide_label' => 'Guide: %s',
        'guide_tbc' => 'Guide to be confirmed',
        'almost_full' => 'Almost full',

        // Step 2: tickets
        'tour_not_available' => 'Tour not available',
        'tour_not_found_text' => "Sorry, we couldn't find that tour, or it has already taken place.",
        'choose_a_tour' => 'Choose a tour',
        'your_tour' => 'Your tour',
        'site' => 'Site',
        'region' => 'Region',
        'date' => 'Date',
        'time' => 'Time',
        'language' => 'Language',
        'guide' => 'Guide',
        'spaces_left' => 'Spaces left',
        'people' => 'People',
        'total' => 'Total',
        'spaces_of' => '%1$d of %2$d',
        'choose_different_time' => '← Choose a different time',
        'tour_full' => 'This tour is full',
        'tour_full_text' => 'Sorry, all spaces on this tour have just been taken.',
        'choose_another_time' => 'Choose another time',
        'login_to_book' => 'Log in to book',
        'login_to_book_text' => 'You need an Akwaaba 360 account to book a tour. After logging in, come back to this page to finish your booking.',
        'log_in' => 'Log in',
        'create_account' => 'Create an account',
        'tourist_only' => 'Tourist accounts only',
        'tourist_only_text' => 'Only tourist accounts can book tours. Please log in with a tourist account.',
        'choose_tickets' => 'Choose your tickets',
        'each' => '%s each',
        'ticket_ghanaian' => 'Ghanaian',
        'ticket_foreigner' => 'Foreigner',
        'ticket_student' => 'Student',
        'ticket_child' => 'Child',
        'people_label' => 'People:',
        'total_label' => 'Total:',
        'confirm_booking' => 'Confirm booking',
        'prices_rechecked' => 'Prices are checked again when you confirm.',
        'only_spaces_left' => 'Only %d spaces are left on this tour.',
        'booking_wait' => 'Booking...',
        'err_tourist_only' => 'Only tourist accounts can book tours.',
        'err_session' => 'Your session expired. Please try again.',
        'err_unavailable' => 'This tour is no longer available.',
        'err_negative' => 'Ticket numbers cannot be negative.',
        'err_at_least_one' => 'Please choose at least one ticket.',
        'err_generic' => 'Sorry, something went wrong. Please try again.',

        // Step 3: confirmation / ticket
        'booking_not_found' => 'Booking not found',
        'booking_not_found_text' => "We couldn't find that booking on your account.",
        'book_a_tour' => 'Book a tour',
        'booking_received' => 'Your booking has been received!',
        'status_pending' => 'Awaiting payment',
        'status_confirmed' => 'Confirmed',
        'status_cancelled' => 'Cancelled',
        'status_completed' => 'Completed',
        'show_qr' => 'Show this QR code to your guide at the site.',
        'please_pay' => 'Please pay to confirm your place.',
        'pay_now' => 'Pay now',
        'payment' => 'Payment',
        'payment_status' => 'Payment status',
        'transaction_ref' => 'Transaction ref',
        'method_momo' => 'Mobile Money',
        'method_card' => 'Card',
        'method_pay_at_site' => 'Pay at site',
        'pstatus_paid' => 'Paid',
        'pstatus_pending' => 'To pay at the site',
        'pstatus_refunded' => 'Refunded',
        'print_ticket' => 'Print ticket',
        'book_another' => 'Book another tour',
        'my_bookings' => 'My bookings',

        // My bookings, cancel and reschedule
        'upcoming' => 'Upcoming',
        'no_upcoming' => 'You have no upcoming tours.',
        'view_ticket' => 'View ticket',
        'reschedule' => 'Reschedule',
        'cancel_booking' => 'Cancel booking',
        'cancel_confirm' => 'Cancel this booking? This cannot be undone.',
        'within_24h' => 'This tour starts within 24 hours, so it can no longer be changed or cancelled online.',
        'past_cancelled' => 'Past and cancelled',
        'people_n' => '%d people',
        'date_at_time' => '%1$s at %2$s',
        'msg_cancelled' => 'Booking %s has been cancelled.',
        'err_booking_not_found' => 'We could not find that booking.',
        'err_cannot_cancel' => 'This booking can no longer be cancelled.',
        'err_24h_cancel' => 'Tours can only be cancelled more than 24 hours before they start.',
        'reschedule_title' => 'Reschedule your tour',
        'currently' => 'currently %s',
        'no_other_times' => 'Sorry, there are no other times with enough spaces for your group right now.',
        'back_to_bookings' => 'Back to my bookings',
        'choose_new_time' => 'Choose a new time',
        'move_booking' => 'Move my booking',
        'keep_time' => 'Keep current time',
        'msg_moved' => 'Booking %s has been moved to the new time.',
        'err_cannot_reschedule' => 'This booking can no longer be rescheduled.',
        'err_choose_different' => 'Please choose a different time.',
        'err_time_unavailable' => 'That time is not available. Please choose another.',
        'err_not_enough_spaces' => 'Sorry, that time no longer has enough spaces for your group.',
        'spaces_left_n' => '%d spaces left',

        // Payment (demo)
        'payment_not_needed' => 'Payment not needed',
        'payment_not_needed_text' => "This booking doesn't need paying for. It may already be paid, cancelled or in the past.",
        'demo_banner' => 'Demo payment: no real money is charged.',
        'pay_for_tour' => 'Pay for your tour',
        'how_pay' => 'How would you like to pay?',
        'momo_sub' => 'MTN, Telecel or AT',
        'card_sub' => 'Visa or Mastercard',
        'site_sub' => 'Pay your guide on the day',
        'network' => 'Network',
        'momo_number' => 'Mobile Money number',
        'momo_tip' => 'Demo tip: a number ending in 0000 is declined, to show a failed payment.',
        'name_on_card' => 'Name on card',
        'card_number' => 'Card number',
        'expiry' => 'Expiry (MM/YY)',
        'cvv' => 'CVV',
        'card_tip' => 'Demo tip: use 4242 4242 4242 4242 to succeed, or 4000 0000 0000 0002 to see a declined card.',
        'site_text' => 'Your place will be reserved. Please pay your guide in cash or Mobile Money when you arrive.',
        'pay_amount' => 'Pay GHS %s',
        'pay_later' => 'Pay later',
        'reserve_site' => 'Reserve and pay at site',
        'processing' => 'Processing payment...',
        'err_choose_method' => 'Please choose a payment method.',
        'err_momo_number' => 'Please enter a valid 10-digit Mobile Money number, e.g. 0241234567.',
        'err_network' => 'Please choose your Mobile Money network.',
        'err_card_number' => 'Please enter a valid card number.',
        'err_card_name' => 'Please enter the name on the card.',
        'err_expiry' => 'Please enter the expiry date as MM/YY, e.g. 08/28.',
        'err_card_expired' => 'This card has expired.',
        'err_cvv' => 'Please enter the 3 or 4 digit CVV.',
        'declined_momo' => 'Mobile Money payment declined: insufficient balance (demo).',
        'declined_card' => 'Card declined by the bank (demo).',
        'err_no_payment_needed' => 'This booking does not need paying for.',
    ],

    // =================== TWI ===================
    // (Please have a Twi speaker check this section.)
    'tw' => [
        'book_title' => 'Hyɛ Tour Bi',
        'book_tour_at' => 'Hyɛ Tour: %s',
        'choose_site' => 'Paw beae a wopɛ sɛ wokɔ hɔ.',
        'site_not_found' => 'Kafra, yɛanhu saa beae no. Yɛsrɛ wo, paw baako wɔ ase ha.',
        'ticket_prices' => 'Tiketi ho ka',
        'choose_tour' => 'Paw wo tour',
        'no_tours_site' => 'Tour biara nni hɔ seesei a wobɛtumi ahyɛ wɔ beae yi. Yɛsrɛ wo, san bra bio.',
        'step_language' => '1. Kasa a wɔde bɛyɛ tour no',
        'choose_language' => 'Paw kasa bi',
        'no_tours_yet' => '%s (tour biara nni hɔ da)',
        'step_date' => '2. Paw da',
        'step_time' => '3. Paw bere',
        'continue' => 'Toa so',
        'loading_dates' => 'Yɛrehwehwɛ nna a ɛwɔ hɔ...',
        'load_error' => 'Kafra, yɛantumi amfa nna no amma. Yɛsrɛ wo, san sɔ hwɛ.',
        'no_tours_lang' => 'Tour biara nni hɔ wɔ kasa yi mu seesei.',
        'spaces_left_of' => 'Aka %1$d wɔ %2$d mu',
        'guide_label' => 'Ɔkyerɛkwan: %s',
        'guide_tbc' => 'Yɛbɛkyerɛ ɔkyerɛkwan no akyiri yi',
        'almost_full' => 'Ɛreyɛ ma',
        'tour_not_available' => 'Tour no nni hɔ',
        'tour_not_found_text' => 'Kafra, yɛanhu saa tour no, anaa ɛbaa awie dedaw.',
        'choose_a_tour' => 'Paw tour bi',
        'your_tour' => 'Wo tour',
        'site' => 'Beae',
        'region' => 'Mantam',
        'date' => 'Da',
        'time' => 'Bere',
        'language' => 'Kasa',
        'guide' => 'Ɔkyerɛkwan',
        'spaces_left' => 'Baabi a aka',
        'people' => 'Nnipa',
        'total' => 'Ne nyinaa',
        'spaces_of' => '%1$d wɔ %2$d mu',
        'choose_different_time' => '← Paw bere foforo',
        'tour_full' => 'Tour yi ayɛ ma',
        'tour_full_text' => 'Kafra, afoforo afa baabi a ɛwɔ tour yi so nyinaa.',
        'choose_another_time' => 'Paw bere foforo',
        'login_to_book' => 'Kɔ mu na hyɛ',
        'login_to_book_text' => 'Ɛsɛ sɛ wowɔ Akwaaba 360 akawnt ansa na woahyɛ tour. Sɛ wokɔ mu wie a, san bra kratafa yi so na wie wo nhyehyɛe no.',
        'log_in' => 'Kɔ mu',
        'create_account' => 'Yɛ akawnt',
        'tourist_only' => 'Tourist akawnt nkutoo',
        'tourist_only_text' => 'Tourist akawnt nkutoo na ɛtumi hyɛ tour. Yɛsrɛ wo, fa tourist akawnt kɔ mu.',
        'choose_tickets' => 'Paw wo tiketi',
        'each' => '%s biara',
        'ticket_ghanaian' => 'Ghanani',
        'ticket_foreigner' => 'Ɔhɔho',
        'ticket_student' => 'Sukuuni',
        'ticket_child' => 'Abofra',
        'people_label' => 'Nnipa:',
        'total_label' => 'Ne nyinaa:',
        'confirm_booking' => 'Si nhyehyɛe no so dua',
        'prices_rechecked' => 'Yɛsan hwɛ ka no bio bere a wosi so dua no.',
        'only_spaces_left' => 'Baabi %d pɛ na aka wɔ tour yi so.',
        'booking_wait' => 'Yɛrehyɛ...',
        'err_tourist_only' => 'Tourist akawnt nkutoo na ɛtumi hyɛ tour.',
        'err_session' => 'Wo bere atwam. Yɛsrɛ wo, san sɔ hwɛ.',
        'err_unavailable' => 'Tour yi nni hɔ bio.',
        'err_negative' => 'Tiketi dodow ntumi nyɛ ɔhwea.',
        'err_at_least_one' => 'Yɛsrɛ wo, paw tiketi baako pɛ, anyɛ yiye koraa.',
        'err_generic' => 'Kafra, biribi ankɔ yiye. Yɛsrɛ wo, san sɔ hwɛ.',
        'booking_not_found' => 'Yɛanhu nhyehyɛe no',
        'booking_not_found_text' => 'Yɛanhu saa nhyehyɛe no wɔ wo akawnt so.',
        'book_a_tour' => 'Hyɛ tour bi',
        'booking_received' => 'Yɛanya wo nhyehyɛe no!',
        'status_pending' => 'Ɛretwɛn sika',
        'status_confirmed' => 'Wɔasi so dua',
        'status_cancelled' => 'Wɔatwa mu',
        'status_completed' => 'Awie',
        'show_qr' => 'Kyerɛ wo ɔkyerɛkwan QR code yi wɔ beae hɔ.',
        'please_pay' => 'Yɛsrɛ wo, tua ka na wo baabi asi pi.',
        'pay_now' => 'Tua seesei',
        'payment' => 'Sika tua',
        'payment_status' => 'Sika tua tebea',
        'transaction_ref' => 'Nsɛm nkyerɛkyerɛmu nɔma',
        'method_momo' => 'Mobile Money',
        'method_card' => 'Kaad',
        'method_pay_at_site' => 'Tua wɔ beae hɔ',
        'pstatus_paid' => 'Wɔatua',
        'pstatus_pending' => 'Wobɛtua wɔ beae hɔ',
        'pstatus_refunded' => 'Wɔde sika no asan aba',
        'print_ticket' => 'Tintim tiketi no',
        'book_another' => 'Hyɛ tour foforo',
        'my_bookings' => 'Me nhyehyɛe',
        'upcoming' => 'Deɛ ɛreba',
        'no_upcoming' => 'Wonni tour biara a ɛreba.',
        'view_ticket' => 'Hwɛ tiketi no',
        'reschedule' => 'Sesa bere no',
        'cancel_booking' => 'Twa nhyehyɛe no mu',
        'cancel_confirm' => 'Wopɛ sɛ wotwa nhyehyɛe yi mu? Wontumi nsan nsesa.',
        'within_24h' => 'Tour yi befi ase nnɔnhwerew 24 mu, enti wontumi nsesa anaa ntwa mu wɔ intanɛt so bio.',
        'past_cancelled' => 'Deɛ atwam ne deɛ wɔatwa mu',
        'people_n' => 'Nnipa %d',
        'date_at_time' => '%1$s, %2$s',
        'msg_cancelled' => 'Wɔatwa nhyehyɛe %s mu.',
        'err_booking_not_found' => 'Yɛanhu saa nhyehyɛe no.',
        'err_cannot_cancel' => 'Wontumi ntwa nhyehyɛe yi mu bio.',
        'err_24h_cancel' => 'Wobɛtumi atwa tour mu ansa na nnɔnhwerew 24 aka ama afi ase nkutoo.',
        'reschedule_title' => 'Sesa wo tour bere',
        'currently' => 'seesei %s',
        'no_other_times' => 'Kafra, bere foforo biara nni hɔ seesei a baabi dɔɔso ma wo kuw no.',
        'back_to_bookings' => 'San kɔ me nhyehyɛe',
        'choose_new_time' => 'Paw bere foforo',
        'move_booking' => 'Sesa me nhyehyɛe',
        'keep_time' => 'Gyaw bere a ɛwɔ hɔ no',
        'msg_moved' => 'Wɔde nhyehyɛe %s akɔ bere foforo no so.',
        'err_cannot_reschedule' => 'Wontumi nsesa nhyehyɛe yi bere bio.',
        'err_choose_different' => 'Yɛsrɛ wo, paw bere foforo.',
        'err_time_unavailable' => 'Saa bere no nni hɔ. Yɛsrɛ wo, paw foforo.',
        'err_not_enough_spaces' => 'Kafra, baabi a ɛwɔ saa bere no nnɔɔso mma wo kuw no bio.',
        'spaces_left_n' => 'Baabi %d na aka',
        'payment_not_needed' => 'Ɛho nhia sɛ wotua',
        'payment_not_needed_text' => 'Ɛho nhia sɛ wotua nhyehyɛe yi ho ka. Ebia wɔatua dedaw, wɔatwa mu, anaa atwam.',
        'demo_banner' => 'Demo sika tua: wɔnnye sika ankasa biara.',
        'pay_for_tour' => 'Tua wo tour ho ka',
        'how_pay' => 'Ɔkwan bɛn so na wopɛ sɛ wotua?',
        'momo_sub' => 'MTN, Telecel anaa AT',
        'card_sub' => 'Visa anaa Mastercard',
        'site_sub' => 'Tua wo ɔkyerɛkwan da no',
        'network' => 'Network',
        'momo_number' => 'Mobile Money nɔma',
        'momo_tip' => 'Demo afotu: nɔma a ɛde 0000 awie no, wɔmpene so, na ɛkyerɛ sika tua a ɛnkɔɔ yiye.',
        'name_on_card' => 'Din a ɛwɔ kaad no so',
        'card_number' => 'Kaad nɔma',
        'expiry' => 'Da a ɛbɛsa (MM/YY)',
        'cvv' => 'CVV',
        'card_tip' => 'Demo afotu: fa 4242 4242 4242 4242 na ɛbɛkɔ yiye, anaa 4000 0000 0000 0002 na ɛnkɔ yiye.',
        'site_text' => 'Yɛbɛkora wo baabi so. Yɛsrɛ wo, tua wo ɔkyerɛkwan sika anaa Mobile Money bere a woduru hɔ.',
        'pay_amount' => 'Tua GHS %s',
        'pay_later' => 'Tua akyiri yi',
        'reserve_site' => 'Kora baabi na tua wɔ beae hɔ',
        'processing' => 'Yɛreyɛ sika tua no ho adwuma...',
        'err_choose_method' => 'Yɛsrɛ wo, paw ɔkwan a wobɛfa so atua.',
        'err_momo_number' => 'Yɛsrɛ wo, hyɛ Mobile Money nɔma a ɛyɛ nɔma 10, te sɛ 0241234567.',
        'err_network' => 'Yɛsrɛ wo, paw wo Mobile Money network.',
        'err_card_number' => 'Yɛsrɛ wo, hyɛ kaad nɔma a ɛyɛ papa.',
        'err_card_name' => 'Yɛsrɛ wo, hyɛ din a ɛwɔ kaad no so.',
        'err_expiry' => 'Yɛsrɛ wo, hyɛ da a ɛbɛsa sɛ MM/YY, te sɛ 08/28.',
        'err_card_expired' => 'Kaad yi bere atwam.',
        'err_cvv' => 'Yɛsrɛ wo, hyɛ CVV nɔma 3 anaa 4 no.',
        'declined_momo' => 'Wɔampene Mobile Money sika tua no so: sika nnɔɔso (demo).',
        'declined_card' => 'Sikakorabea ampene kaad no so (demo).',
        'err_no_payment_needed' => 'Ɛho nhia sɛ wotua nhyehyɛe yi ho ka.',
    ],

    // =================== FRENCH ===================
    'fr' => [
        'book_title' => 'Réserver une visite',
        'book_tour_at' => 'Réserver une visite : %s',
        'choose_site' => 'Choisissez le site que vous souhaitez visiter.',
        'site_not_found' => "Désolé, nous n'avons pas trouvé ce site. Choisissez-en un ci-dessous.",
        'ticket_prices' => 'Prix des billets',
        'choose_tour' => 'Choisissez votre visite',
        'no_tours_site' => "Aucune visite n'est disponible sur ce site pour le moment. Revenez bientôt.",
        'step_language' => '1. Langue de la visite',
        'choose_language' => 'Choisissez une langue',
        'no_tours_yet' => '%s (pas encore de visites)',
        'step_date' => '2. Choisissez une date',
        'step_time' => '3. Choisissez une heure',
        'continue' => 'Continuer',
        'loading_dates' => 'Chargement des dates disponibles...',
        'load_error' => 'Désolé, impossible de charger les dates. Veuillez réessayer.',
        'no_tours_lang' => "Aucune visite n'est disponible dans cette langue pour le moment.",
        'spaces_left_of' => '%1$d places sur %2$d',
        'guide_label' => 'Guide : %s',
        'guide_tbc' => 'Guide à confirmer',
        'almost_full' => 'Presque complet',
        'tour_not_available' => 'Visite indisponible',
        'tour_not_found_text' => "Désolé, nous n'avons pas trouvé cette visite, ou elle a déjà eu lieu.",
        'choose_a_tour' => 'Choisir une visite',
        'your_tour' => 'Votre visite',
        'site' => 'Site',
        'region' => 'Région',
        'date' => 'Date',
        'time' => 'Heure',
        'language' => 'Langue',
        'guide' => 'Guide',
        'spaces_left' => 'Places restantes',
        'people' => 'Personnes',
        'total' => 'Total',
        'spaces_of' => '%1$d sur %2$d',
        'choose_different_time' => '← Choisir un autre horaire',
        'tour_full' => 'Cette visite est complète',
        'tour_full_text' => 'Désolé, toutes les places de cette visite viennent d’être réservées.',
        'choose_another_time' => 'Choisir un autre horaire',
        'login_to_book' => 'Connectez-vous pour réserver',
        'login_to_book_text' => 'Il vous faut un compte Akwaaba 360 pour réserver une visite. Après connexion, revenez sur cette page pour terminer votre réservation.',
        'log_in' => 'Se connecter',
        'create_account' => 'Créer un compte',
        'tourist_only' => 'Comptes touristes uniquement',
        'tourist_only_text' => 'Seuls les comptes touristes peuvent réserver. Veuillez vous connecter avec un compte touriste.',
        'choose_tickets' => 'Choisissez vos billets',
        'each' => '%s chacun',
        'ticket_ghanaian' => 'Ghanéen',
        'ticket_foreigner' => 'Étranger',
        'ticket_student' => 'Étudiant',
        'ticket_child' => 'Enfant',
        'people_label' => 'Personnes :',
        'total_label' => 'Total :',
        'confirm_booking' => 'Confirmer la réservation',
        'prices_rechecked' => 'Les prix sont vérifiés à nouveau lors de la confirmation.',
        'only_spaces_left' => 'Il ne reste que %d places pour cette visite.',
        'booking_wait' => 'Réservation...',
        'err_tourist_only' => 'Seuls les comptes touristes peuvent réserver.',
        'err_session' => 'Votre session a expiré. Veuillez réessayer.',
        'err_unavailable' => "Cette visite n'est plus disponible.",
        'err_negative' => 'Le nombre de billets ne peut pas être négatif.',
        'err_at_least_one' => 'Veuillez choisir au moins un billet.',
        'err_generic' => 'Désolé, une erreur est survenue. Veuillez réessayer.',
        'booking_not_found' => 'Réservation introuvable',
        'booking_not_found_text' => "Nous n'avons pas trouvé cette réservation sur votre compte.",
        'book_a_tour' => 'Réserver une visite',
        'booking_received' => 'Votre réservation a bien été reçue !',
        'status_pending' => 'En attente de paiement',
        'status_confirmed' => 'Confirmée',
        'status_cancelled' => 'Annulée',
        'status_completed' => 'Terminée',
        'show_qr' => 'Présentez ce code QR à votre guide sur le site.',
        'please_pay' => 'Veuillez payer pour confirmer votre place.',
        'pay_now' => 'Payer maintenant',
        'payment' => 'Paiement',
        'payment_status' => 'Statut du paiement',
        'transaction_ref' => 'Réf. de transaction',
        'method_momo' => 'Mobile Money',
        'method_card' => 'Carte',
        'method_pay_at_site' => 'Paiement sur place',
        'pstatus_paid' => 'Payé',
        'pstatus_pending' => 'À payer sur place',
        'pstatus_refunded' => 'Remboursé',
        'print_ticket' => 'Imprimer le billet',
        'book_another' => 'Réserver une autre visite',
        'my_bookings' => 'Mes réservations',
        'upcoming' => 'À venir',
        'no_upcoming' => "Vous n'avez aucune visite à venir.",
        'view_ticket' => 'Voir le billet',
        'reschedule' => 'Changer de date',
        'cancel_booking' => 'Annuler la réservation',
        'cancel_confirm' => 'Annuler cette réservation ? Cette action est définitive.',
        'within_24h' => 'Cette visite commence dans moins de 24 heures : elle ne peut plus être modifiée ni annulée en ligne.',
        'past_cancelled' => 'Passées et annulées',
        'people_n' => '%d personnes',
        'date_at_time' => '%1$s à %2$s',
        'msg_cancelled' => 'La réservation %s a été annulée.',
        'err_booking_not_found' => "Nous n'avons pas trouvé cette réservation.",
        'err_cannot_cancel' => 'Cette réservation ne peut plus être annulée.',
        'err_24h_cancel' => "Une visite ne peut être annulée que plus de 24 heures avant son début.",
        'reschedule_title' => 'Changer la date de votre visite',
        'currently' => 'actuellement le %s',
        'no_other_times' => "Désolé, aucun autre horaire n'a assez de places pour votre groupe pour le moment.",
        'back_to_bookings' => 'Retour à mes réservations',
        'choose_new_time' => 'Choisissez un nouvel horaire',
        'move_booking' => 'Déplacer ma réservation',
        'keep_time' => "Garder l'horaire actuel",
        'msg_moved' => 'La réservation %s a été déplacée au nouvel horaire.',
        'err_cannot_reschedule' => 'Cette réservation ne peut plus être modifiée.',
        'err_choose_different' => 'Veuillez choisir un autre horaire.',
        'err_time_unavailable' => "Cet horaire n'est pas disponible. Veuillez en choisir un autre.",
        'err_not_enough_spaces' => "Désolé, cet horaire n'a plus assez de places pour votre groupe.",
        'spaces_left_n' => '%d places restantes',
        'payment_not_needed' => 'Aucun paiement nécessaire',
        'payment_not_needed_text' => "Cette réservation n'a pas besoin d'être payée. Elle est peut-être déjà payée, annulée ou passée.",
        'demo_banner' => 'Paiement de démonstration : aucun argent réel n’est débité.',
        'pay_for_tour' => 'Payer votre visite',
        'how_pay' => 'Comment souhaitez-vous payer ?',
        'momo_sub' => 'MTN, Telecel ou AT',
        'card_sub' => 'Visa ou Mastercard',
        'site_sub' => 'Payez votre guide le jour même',
        'network' => 'Réseau',
        'momo_number' => 'Numéro Mobile Money',
        'momo_tip' => 'Astuce démo : un numéro se terminant par 0000 est refusé, pour montrer un paiement échoué.',
        'name_on_card' => 'Nom sur la carte',
        'card_number' => 'Numéro de carte',
        'expiry' => 'Expiration (MM/AA)',
        'cvv' => 'CVV',
        'card_tip' => 'Astuce démo : 4242 4242 4242 4242 fonctionne, 4000 0000 0000 0002 est refusée.',
        'site_text' => 'Votre place sera réservée. Payez votre guide en espèces ou par Mobile Money à votre arrivée.',
        'pay_amount' => 'Payer GHS %s',
        'pay_later' => 'Payer plus tard',
        'reserve_site' => 'Réserver et payer sur place',
        'processing' => 'Paiement en cours...',
        'err_choose_method' => 'Veuillez choisir un moyen de paiement.',
        'err_momo_number' => 'Veuillez saisir un numéro Mobile Money valide à 10 chiffres, par ex. 0241234567.',
        'err_network' => 'Veuillez choisir votre réseau Mobile Money.',
        'err_card_number' => 'Veuillez saisir un numéro de carte valide.',
        'err_card_name' => 'Veuillez saisir le nom figurant sur la carte.',
        'err_expiry' => "Veuillez saisir la date d'expiration au format MM/AA, par ex. 08/28.",
        'err_card_expired' => 'Cette carte a expiré.',
        'err_cvv' => 'Veuillez saisir le CVV à 3 ou 4 chiffres.',
        'declined_momo' => 'Paiement Mobile Money refusé : solde insuffisant (démo).',
        'declined_card' => 'Carte refusée par la banque (démo).',
        'err_no_payment_needed' => "Cette réservation n'a pas besoin d'être payée.",
    ],

    // =================== SPANISH ===================
    'es' => [
        'book_title' => 'Reservar un tour',
        'book_tour_at' => 'Reservar un tour: %s',
        'choose_site' => 'Elige el lugar que te gustaría visitar.',
        'site_not_found' => 'Lo sentimos, no encontramos ese lugar. Elige uno a continuación.',
        'ticket_prices' => 'Precios de las entradas',
        'choose_tour' => 'Elige tu tour',
        'no_tours_site' => 'Por ahora no hay tours disponibles en este lugar. Vuelve pronto.',
        'step_language' => '1. Idioma del tour',
        'choose_language' => 'Elige un idioma',
        'no_tours_yet' => '%s (aún no hay tours)',
        'step_date' => '2. Elige una fecha',
        'step_time' => '3. Elige una hora',
        'continue' => 'Continuar',
        'loading_dates' => 'Cargando fechas disponibles...',
        'load_error' => 'Lo sentimos, no pudimos cargar las fechas. Inténtalo de nuevo.',
        'no_tours_lang' => 'Por ahora no hay tours en este idioma.',
        'spaces_left_of' => 'Quedan %1$d de %2$d',
        'guide_label' => 'Guía: %s',
        'guide_tbc' => 'Guía por confirmar',
        'almost_full' => 'Casi lleno',
        'tour_not_available' => 'Tour no disponible',
        'tour_not_found_text' => 'Lo sentimos, no encontramos ese tour o ya se ha realizado.',
        'choose_a_tour' => 'Elegir un tour',
        'your_tour' => 'Tu tour',
        'site' => 'Lugar',
        'region' => 'Región',
        'date' => 'Fecha',
        'time' => 'Hora',
        'language' => 'Idioma',
        'guide' => 'Guía',
        'spaces_left' => 'Plazas libres',
        'people' => 'Personas',
        'total' => 'Total',
        'spaces_of' => '%1$d de %2$d',
        'choose_different_time' => '← Elegir otra hora',
        'tour_full' => 'Este tour está completo',
        'tour_full_text' => 'Lo sentimos, todas las plazas de este tour acaban de reservarse.',
        'choose_another_time' => 'Elegir otra hora',
        'login_to_book' => 'Inicia sesión para reservar',
        'login_to_book_text' => 'Necesitas una cuenta de Akwaaba 360 para reservar un tour. Después de iniciar sesión, vuelve a esta página para terminar tu reserva.',
        'log_in' => 'Iniciar sesión',
        'create_account' => 'Crear una cuenta',
        'tourist_only' => 'Solo cuentas de turista',
        'tourist_only_text' => 'Solo las cuentas de turista pueden reservar tours. Inicia sesión con una cuenta de turista.',
        'choose_tickets' => 'Elige tus entradas',
        'each' => '%s cada una',
        'ticket_ghanaian' => 'Ghanés',
        'ticket_foreigner' => 'Extranjero',
        'ticket_student' => 'Estudiante',
        'ticket_child' => 'Niño',
        'people_label' => 'Personas:',
        'total_label' => 'Total:',
        'confirm_booking' => 'Confirmar reserva',
        'prices_rechecked' => 'Los precios se comprueban de nuevo al confirmar.',
        'only_spaces_left' => 'Solo quedan %d plazas en este tour.',
        'booking_wait' => 'Reservando...',
        'err_tourist_only' => 'Solo las cuentas de turista pueden reservar tours.',
        'err_session' => 'Tu sesión ha caducado. Inténtalo de nuevo.',
        'err_unavailable' => 'Este tour ya no está disponible.',
        'err_negative' => 'El número de entradas no puede ser negativo.',
        'err_at_least_one' => 'Elige al menos una entrada.',
        'err_generic' => 'Lo sentimos, algo salió mal. Inténtalo de nuevo.',
        'booking_not_found' => 'Reserva no encontrada',
        'booking_not_found_text' => 'No encontramos esa reserva en tu cuenta.',
        'book_a_tour' => 'Reservar un tour',
        'booking_received' => '¡Hemos recibido tu reserva!',
        'status_pending' => 'Pendiente de pago',
        'status_confirmed' => 'Confirmada',
        'status_cancelled' => 'Cancelada',
        'status_completed' => 'Completada',
        'show_qr' => 'Muestra este código QR a tu guía en el lugar.',
        'please_pay' => 'Paga para confirmar tu plaza.',
        'pay_now' => 'Pagar ahora',
        'payment' => 'Pago',
        'payment_status' => 'Estado del pago',
        'transaction_ref' => 'Ref. de transacción',
        'method_momo' => 'Mobile Money',
        'method_card' => 'Tarjeta',
        'method_pay_at_site' => 'Pago en el lugar',
        'pstatus_paid' => 'Pagado',
        'pstatus_pending' => 'Pago en el lugar',
        'pstatus_refunded' => 'Reembolsado',
        'print_ticket' => 'Imprimir entrada',
        'book_another' => 'Reservar otro tour',
        'my_bookings' => 'Mis reservas',
        'upcoming' => 'Próximas',
        'no_upcoming' => 'No tienes tours próximos.',
        'view_ticket' => 'Ver entrada',
        'reschedule' => 'Cambiar fecha',
        'cancel_booking' => 'Cancelar reserva',
        'cancel_confirm' => '¿Cancelar esta reserva? No se puede deshacer.',
        'within_24h' => 'Este tour empieza en menos de 24 horas, así que ya no se puede cambiar ni cancelar en línea.',
        'past_cancelled' => 'Pasadas y canceladas',
        'people_n' => '%d personas',
        'date_at_time' => '%1$s a las %2$s',
        'msg_cancelled' => 'La reserva %s ha sido cancelada.',
        'err_booking_not_found' => 'No encontramos esa reserva.',
        'err_cannot_cancel' => 'Esta reserva ya no se puede cancelar.',
        'err_24h_cancel' => 'Los tours solo se pueden cancelar con más de 24 horas de antelación.',
        'reschedule_title' => 'Cambia la fecha de tu tour',
        'currently' => 'actualmente %s',
        'no_other_times' => 'Lo sentimos, ahora mismo no hay otros horarios con plazas suficientes para tu grupo.',
        'back_to_bookings' => 'Volver a mis reservas',
        'choose_new_time' => 'Elige un nuevo horario',
        'move_booking' => 'Mover mi reserva',
        'keep_time' => 'Mantener el horario actual',
        'msg_moved' => 'La reserva %s se ha movido al nuevo horario.',
        'err_cannot_reschedule' => 'Esta reserva ya no se puede cambiar de fecha.',
        'err_choose_different' => 'Elige un horario diferente.',
        'err_time_unavailable' => 'Ese horario no está disponible. Elige otro.',
        'err_not_enough_spaces' => 'Lo sentimos, ese horario ya no tiene plazas suficientes para tu grupo.',
        'spaces_left_n' => 'Quedan %d plazas',
        'payment_not_needed' => 'No hace falta pagar',
        'payment_not_needed_text' => 'Esta reserva no necesita pago. Puede que ya esté pagada, cancelada o en el pasado.',
        'demo_banner' => 'Pago de demostración: no se cobra dinero real.',
        'pay_for_tour' => 'Paga tu tour',
        'how_pay' => '¿Cómo quieres pagar?',
        'momo_sub' => 'MTN, Telecel o AT',
        'card_sub' => 'Visa o Mastercard',
        'site_sub' => 'Paga a tu guía el mismo día',
        'network' => 'Red',
        'momo_number' => 'Número de Mobile Money',
        'momo_tip' => 'Consejo demo: un número que termina en 0000 se rechaza, para mostrar un pago fallido.',
        'name_on_card' => 'Nombre en la tarjeta',
        'card_number' => 'Número de tarjeta',
        'expiry' => 'Caducidad (MM/AA)',
        'cvv' => 'CVV',
        'card_tip' => 'Consejo demo: 4242 4242 4242 4242 funciona, 4000 0000 0000 0002 se rechaza.',
        'site_text' => 'Tu plaza quedará reservada. Paga a tu guía en efectivo o con Mobile Money cuando llegues.',
        'pay_amount' => 'Pagar GHS %s',
        'pay_later' => 'Pagar más tarde',
        'reserve_site' => 'Reservar y pagar en el lugar',
        'processing' => 'Procesando el pago...',
        'err_choose_method' => 'Elige un método de pago.',
        'err_momo_number' => 'Introduce un número de Mobile Money válido de 10 dígitos, p. ej. 0241234567.',
        'err_network' => 'Elige tu red de Mobile Money.',
        'err_card_number' => 'Introduce un número de tarjeta válido.',
        'err_card_name' => 'Introduce el nombre que aparece en la tarjeta.',
        'err_expiry' => 'Introduce la caducidad como MM/AA, p. ej. 08/28.',
        'err_card_expired' => 'Esta tarjeta ha caducado.',
        'err_cvv' => 'Introduce el CVV de 3 o 4 dígitos.',
        'declined_momo' => 'Pago con Mobile Money rechazado: saldo insuficiente (demo).',
        'declined_card' => 'Tarjeta rechazada por el banco (demo).',
        'err_no_payment_needed' => 'Esta reserva no necesita pago.',
    ],
];

// -----------------------------------------------------
// 2. LANGUAGE NAMES, DAYS AND MONTHS
// -----------------------------------------------------

// How each tour language is called in the tourist's language,
// using the language codes from the `languages` table.
$bookingLanguageNames = [
    'en' => ['en' => 'English', 'tw' => 'Twi', 'fr' => 'French', 'es' => 'Spanish'],
    'tw' => ['en' => 'Borɔfo', 'tw' => 'Twi', 'fr' => 'Frɛnkye', 'es' => 'Spain kasa'],
    'fr' => ['en' => 'Anglais', 'tw' => 'Twi', 'fr' => 'Français', 'es' => 'Espagnol'],
    'es' => ['en' => 'Inglés', 'tw' => 'Twi', 'fr' => 'Francés', 'es' => 'Español'],
];

// Short day names, Sunday first (same order as PHP's date('w')).
$bookingDays = [
    'en' => ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'],
    'tw' => ['Kwasiada', 'Edwoada', 'Ebenada', 'Wukuada', 'Yawoada', 'Efiada', 'Memeneda'],
    'fr' => ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'],
    'es' => ['dom', 'lun', 'mar', 'mié', 'jue', 'vie', 'sáb'],
];

// Month names, January first.
$bookingMonths = [
    'en' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
    'tw' => ['Ɔpɛpɔn', 'Ɔgyefuo', 'Ɔbɛnem', 'Oforisuo', 'Kotonimma', 'Ayɛwohomumu', 'Kutawonsa', 'Ɔsanaa', 'Ɛbɔ', 'Ahinime', 'Obubuo', 'Ɔpɛnimma'],
    'fr' => ['janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'],
    'es' => ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'],
];

// The language booking pages use: the tourist's choice if we
// have booking text for it, otherwise English.
$bookingLang = isset($bookingText[$currentLanguage]) ? $currentLanguage : 'en';

// -----------------------------------------------------
// 3. HELPER FUNCTIONS
// -----------------------------------------------------

// Get a piece of booking text in the current language.
// Any extra values fill the %s / %d placeholders in order.
function bt($key, ...$values)
{
    // Use the text arrays defined above.
    global $bookingText, $bookingLang;

    // The current language's text, then English, then the key itself.
    $text = $bookingText[$bookingLang][$key] ?? $bookingText['en'][$key] ?? $key;

    // Fill in placeholders if values were given, e.g. "13 of 15 left".
    return $values ? vsprintf($text, $values) : $text;
}

// A tour language's name in the tourist's language.
// $code is the language code from the database, e.g. 'fr'.
function bookingLanguageName($code, $fallback = '')
{
    global $bookingLanguageNames, $bookingLang;
    return $bookingLanguageNames[$bookingLang][$code] ?? ($fallback ?: $code);
}

// A friendly date in the tourist's language,
// e.g. "Sat 5 Dec 2026", "sam. 5 déc. 2026", "sáb 5 dic 2026".
function bookingDate($ymd)
{
    global $bookingDays, $bookingMonths, $bookingLang;

    // Turn "2026-12-05" into a timestamp we can read parts from.
    $stamp = strtotime($ymd);

    // Day name, day number, month name and year.
    $day = $bookingDays[$bookingLang][(int) date('w', $stamp)];
    $month = $bookingMonths[$bookingLang][(int) date('n', $stamp) - 1];

    return $day . ' ' . date('j', $stamp) . ' ' . $month . ' ' . date('Y', $stamp);
}

// A friendly time in the tourist's language.
// English and Twi: "9:00 AM". French: "9 h 00". Spanish: "9:00".
function bookingTime($time)
{
    global $bookingLang;
    $stamp = strtotime($time);

    if ($bookingLang === 'fr') {
        return date('G \h i', $stamp);
    }
    if ($bookingLang === 'es') {
        return date('G:i', $stamp);
    }
    return date('g:i A', $stamp);
}

// The status of a booking in the tourist's language,
// e.g. 'pending' -> "Awaiting payment".
function bookingStatus($status)
{
    return bt('status_' . $status);
}

// Text the JavaScript files need, as a list of key => text.
// The page prints it as window.BOOKING_TEXT for booking.js etc.
function bookingJsText(array $keys)
{
    $out = [];
    foreach ($keys as $key) {
        $out[$key] = bt($key);
    }
    return json_encode($out, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG);
}
