<?php
// Load the serverless-safe MySQL session helper and start the session.
require_once __DIR__ . '/../includes/session_handler.php'; // Register MySQL session handler on Vercel
ak360_start_session(); // Start or resume session cleanly across serverless requests

// Load the reusable database connection.
require_once __DIR__ . '/../includes/db.php';

// Load the central translation system.
require_once __DIR__ . '/../includes/language.php';

// Define the languages available on the login page.
$availableLanguages = [
    'en' => 'English',
    'tw' => 'Twi',
    'fr' => 'Français',
    'es' => 'Español'
];

/**
 * Validate a redirect destination.
 *
 * Only safe application-relative paths are accepted.
 * External URLs and directory traversal attempts are rejected.
 */
function getSafeLoginRedirect($destination)
{
    // Reject missing, non-string or excessively long destinations.
    if (!is_string($destination) || $destination === '' || strlen($destination) > 2048) {
        return null;
    }

    // Reject control characters and backslashes.
    if (preg_match('/[\x00-\x1F\x7F\\\\]/', $destination)) {
        return null;
    }

    // Parse the supplied destination.
    $parts = parse_url($destination);

    // Reject invalid URLs.
    if ($parts === false) {
        return null;
    }

    // Reject external URLs and protocol-relative URLs.
    if (
        isset($parts['scheme']) ||
        isset($parts['host']) ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        isset($parts['port']) ||
        isset($parts['fragment'])
    ) {
        return null;
    }

    // Retrieve the destination path.
    $path = $parts['path'] ?? '';

    // Only allow non-empty relative paths.
    if (
        $path === '' ||
        str_starts_with($path, '/') ||
        str_contains($path, '//')
    ) {
        return null;
    }

    // Decode the path before checking for directory traversal.
    $decodedPath = rawurldecode($path);

    // Reject attempts to navigate outside the application directory.
    foreach (explode('/', $decodedPath) as $segment) {
        if ($segment === '..' || $segment === '.') {
            return null;
        }
    }

    // Allow only ordinary application path characters.
    if (!preg_match('/^[A-Za-z0-9._\/-]+$/', $path)) {
        return null;
    }

    // Prevent redirecting back to the login page itself.
    if (strtolower($path) === 'auth/login.php') {
        return null;
    }

    // Return the validated destination, including its query string.
    return $destination;
}

// Get the requested redirect from the current request.
$requestedRedirect = $_POST['redirect'] ?? $_GET['redirect'] ?? '';

// Validate the requested destination.
$redirectDestination = getSafeLoginRedirect($requestedRedirect);

// Prepare a safe redirect query string for related authentication links.
$redirectQuery = $redirectDestination !== null
    ? '?redirect=' . rawurlencode($redirectDestination)
    : '';

// Check whether the visitor selected a different language.
if (isset($_GET['language'])) {

    // Retrieve the selected language.
    $selectedPageLanguage = $_GET['language'];

    // Make sure the selected language is supported.
    if (array_key_exists($selectedPageLanguage, $availableLanguages)) {

        // Update the language used on the login page.
        $currentLanguage = $selectedPageLanguage;

        // Save the temporary language preference in the session.
        $_SESSION['preferred_language'] = $selectedPageLanguage;

        // Set the cookie expiry to one year from now.
        $expiry = time() + (365 * 24 * 60 * 60);

        // Save the selected language in the browser cookie.
        setcookie('preferred_language', $selectedPageLanguage, [
            'expires' => $expiry,
            'path' => '/', // Root cookie path compatible with both local XAMPP and Vercel
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
}

// Make sure the current language is supported.
if (!array_key_exists($currentLanguage, $availableLanguages)) {
    $currentLanguage = 'en';
}

// Initialise a variable for displaying login messages.
$message = '';

// Preserve the email address after an unsuccessful login.
$email = '';

// Process the login form when it is submitted.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Collect the submitted email and password.
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    // Prepare a query to find the user using their email.
    // Also retrieve their account status and saved preferences.
    $query = $pdo->prepare(
        "SELECT id, name, email, password_hash, role, status, preferred_language, preferred_currency
         FROM users
         WHERE email = ?"
    );

    // Execute the query using the submitted email.
    $query->execute([$email]);

    // Retrieve the matching user record.
    $user = $query->fetch();

    // Check whether the user exists and the password is correct.
    if ($user && password_verify($password, $user['password_hash'])) {

        // Block suspended accounts with a clear explanation.
        if (($user['status'] ?? 'active') !== 'active') { // Check whether the matched account has been suspended
            $message = ak360_translate('account_suspended'); // Show translated account-suspended error message
        } else { // Proceed with login only for active accounts

        // Check whether this browser already has a remember-me token.
        if (isset($_COOKIE['remember_token'])) {

            // Hash the existing token before searching the database.
            $oldTokenHash = hash('sha256', $_COOKIE['remember_token']);

            // Remove the old token from the database.
            $deleteOldToken = $pdo->prepare(
                "DELETE FROM remember_tokens WHERE token_hash = ?"
            );

            // Execute the deletion using the hashed token.
            $deleteOldToken->execute([$oldTokenHash]);

            // Expire the old browser cookie.
            setcookie('remember_token', '', [
                'expires' => time() - 3600,
                'path' => '/', // Root cookie path compatible with both local XAMPP and Vercel
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        // Check whether the user selected Remember Me.
        if (isset($_POST['remember_me'])) {

            // Generate a random token that is difficult to guess.
            $token = bin2hex(random_bytes(32));

            // Hash the token before storing it in the database.
            $tokenHash = hash('sha256', $token);

            // Set the token to expire after 30 days.
            $expiresTimestamp = time() + (30 * 24 * 60 * 60);

            // Convert the expiry timestamp into a MySQL date format.
            $expiresAt = date('Y-m-d H:i:s', $expiresTimestamp);

            // Prepare a query to save the hashed token.
            $saveToken = $pdo->prepare(
                "INSERT INTO remember_tokens (user_id, token_hash, expires_at)
                 VALUES (?, ?, ?)"
            );

            // Save the user's ID, token hash and expiry date.
            $saveToken->execute([
                $user['id'],
                $tokenHash,
                $expiresAt
            ]);

            // Save the original token in the browser for 30 days.
            setcookie('remember_token', $token, [
                'expires' => $expiresTimestamp,
                'path' => '/', // Root cookie path compatible with both local XAMPP and Vercel
                'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
        }

        // Regenerate the session ID to prevent session fixation.
        session_regenerate_id(true);

        // Store the user's ID in the session.
        $_SESSION['user_id'] = $user['id'];

        // Store the user's name in the session.
        $_SESSION['user_name'] = $user['name'];

        // Store the user's email in the session.
        $_SESSION['user_email'] = $user['email'];

        // Store the user's role in the session.
        $_SESSION['user_role'] = $user['role'];

        // Keep the language chosen on the login screen (POST hidden field, GET query, or active session/cookie).
        $chosenLoginLang = trim((string) ($_POST['selected_language'] ?? $_GET['language'] ?? $currentLanguage)); // Read active language on login screen
        if (!array_key_exists($chosenLoginLang, $availableLanguages)) { // Fall back to stored user preference if invalid
            $chosenLoginLang = $user['preferred_language'] ?? 'en'; // Read account language fallback
        }
        if (!array_key_exists($chosenLoginLang, $availableLanguages)) { // Final safety fallback to English
            $chosenLoginLang = 'en'; // Default to English
        }

        // Persist the chosen login-screen language to session, cookie, and the user's database record.
        $_SESSION['preferred_language'] = $chosenLoginLang; // Keep chosen language active after signing in
        $_SESSION['preferred_currency'] = $user['preferred_currency'] ?? 'GHS'; // Restore user display currency

        try { // Sync the user's database preferred_language with the language chosen on login
            $syncLangStmt = $pdo->prepare("UPDATE users SET preferred_language = ? WHERE id = ?"); // Prepare DB language sync
            $syncLangStmt->execute([$chosenLoginLang, (int) $user['id']]); // Persist chosen language to user profile
        } catch (Throwable $langSyncErr) { // Log cleanly without interrupting login
            error_log('Login language sync warning: ' . $langSyncErr->getMessage()); // Record warning privately
        }

        // Update the browser cookie to match the chosen language.
        setcookie('preferred_language', $chosenLoginLang, [
            'expires' => time() + (365 * 24 * 60 * 60),
            'path' => '/', // Root cookie path compatible with both local XAMPP and Vercel
            'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        // If an explicit protected-page redirect was supplied, return there; otherwise go straight to the homepage.
        if ($redirectDestination !== null) { // Honor explicit return destination (e.g. booking/upload)
            header('Location: ../' . $redirectDestination); // Redirect back to requested flow
        } else { // Default post-login destination for all users is the homepage
            header('Location: ../index.php'); // Take user directly to Akwaaba 360 homepage
        }

        // Stop executing the remaining code after redirection.
        exit;
        }

    } else {

        // Display the translated error message for invalid credentials.
        $message = ak360_translate('invalid_credentials');
    }
}
?>

<!DOCTYPE html>
<html lang="<?php echo htmlspecialchars($currentLanguage); ?>">

<head>

    <!-- Set the character encoding and responsive viewport. -->
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- Set the browser tab title using the selected language. -->
    <title>
        <?php echo htmlspecialchars(ak360_translate('login_title')); ?>
        | Akwaaba 360
    </title>

    <!-- Load the shared website stylesheet and Calm Premium design system. -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/calm.css">

    <!-- Load the editorial fonts used throughout Akwaaba 360. -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;1,400&family=Jost:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--paper, #f4ede1);
            font-family: var(--f-body, 'Jost', sans-serif);
            color: var(--ink, #1b1813);
        }

        .login-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.08fr) minmax(420px, 0.92fr);
            min-height: 100vh;
        }

        .login-visual {
            position: relative;
            min-height: 700px;
            overflow: hidden;
            background: var(--night, #12100c);
            color: #FFFFFF;
        }

        .login-slide {
            position: absolute;
            inset: 0;
            background-size: cover;
            background-position: center;
            opacity: 0;
            transform: scale(1.07);
            transition: opacity 1.8s ease, transform 8s ease;
        }

        .login-slide.is-active {
            opacity: 1;
            transform: scale(1);
        }

        .login-visual::after {
            content: "";
            position: absolute;
            inset: 0;
            background:
                linear-gradient(180deg, rgba(18, 16, 12, .58), transparent 36%),
                linear-gradient(90deg, rgba(18, 16, 12, .56), rgba(18, 16, 12, .12)),
                linear-gradient(0deg, rgba(18, 16, 12, .84), transparent 65%);
            z-index: 1;
        }

        .login-visual-brand {
            position: absolute;
            z-index: 2;
            top: 42px;
            left: clamp(25px, 5vw, 75px);
            display: flex;
            align-items: center;
            gap: 13px;
            color: var(--paper, #f4ede1);
            text-decoration: none;
        }

        .brand-symbol {
            width: 36px;
            height: 48px;
            display: grid;
            place-items: center;
            color: var(--gold, #FCD116);
            flex-shrink: 0;
        }

        .login-visual-brand strong {
            display: block;
            font-family: var(--f-body, 'Jost', sans-serif);
            font-size: 14px;
            font-weight: 500;
            letter-spacing: .32em;
            text-transform: uppercase;
        }

        .login-visual-brand small {
            display: block;
            margin-top: 3px;
            color: #d8cebd;
            font-size: 10px;
            letter-spacing: .22em;
            text-transform: uppercase;
        }

        .login-visual-content {
            position: absolute;
            z-index: 2;
            left: clamp(25px, 5vw, 75px);
            right: 35px;
            bottom: 105px;
            max-width: 620px;
        }

        .visual-eyebrow {
            margin: 0 0 20px;
            color: var(--gold, #d9a227);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .3em;
            text-transform: uppercase;
        }

        .login-visual-content h1 {
            margin: 0;
            max-width: 620px;
            font-family: var(--f-display, 'Cormorant Garamond', serif);
            font-size: clamp(46px, 5.4vw, 82px);
            font-weight: 300;
            line-height: 1.0;
            letter-spacing: -.02em;
            color: #FFFFFF;
        }

        .login-visual-content h1 span {
            color: var(--gold, #d9a227);
            font-style: italic;
        }

        .visual-description {
            max-width: 430px;
            margin: 22px 0 0;
            color: #e4d9c7;
            font-size: 15px;
            font-weight: 300;
            line-height: 1.8;
        }

        .visual-divider {
            width: 54px;
            height: 1px;
            margin: 28px 0 16px;
            background: var(--gold, #d9a227);
        }

        .visual-caption {
            margin: 0;
            color: #f0e7d5;
            font-size: 11px;
            letter-spacing: .2em;
            text-transform: uppercase;
        }

        .visual-location {
            position: absolute;
            z-index: 2;
            right: clamp(25px, 5vw, 75px);
            bottom: 38px;
            color: rgba(244, 237, 225, .72);
            font-size: 10px;
            letter-spacing: .2em;
            text-transform: uppercase;
        }

        /* ==========================================
           RIGHT LOGIN FORM PANEL
        ========================================== */

        /* Right-hand warm parchment panel holding the sign-in form. */
        .login-panel {
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 48px clamp(25px, 5vw, 85px);
            background: var(--paper, #f4ede1);
        }

        /* Keep the form at a comfortable reading width. */
        .login-content {
            width: 100%;
            max-width: 440px;
        }

        /* Show the compact mobile brand header only on smaller screens. */
        .mobile-brand {
            display: none;
        }

        /* Login heading block and editorial eyebrow. */
        .login-heading {
            margin-bottom: 28px;
        }

        .login-heading .eyebrow {
            display: block;
            margin: 0 0 12px;
            color: var(--forest, #1f4a35);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .28em;
            text-transform: uppercase;
        }

        .login-heading h2 {
            margin: 0;
            color: var(--ink, #1b1813);
            font-family: var(--f-display, 'Cormorant Garamond', serif);
            font-size: clamp(34px, 3.2vw, 46px);
            font-weight: 400;
            line-height: 1.1;
        }

        .login-description {
            margin: 12px 0 0;
            color: var(--ink-soft, #5b5348);
            font-size: 14px;
            line-height: 1.7;
        }

        /* Keep the language label and dropdown perfectly aligned. */
        .language-selector {
            display: flex !important;
            flex-direction: row !important;
            justify-content: flex-end !important;
            align-items: center !important;
            gap: 10px !important;
            width: 100%;
            margin: 0 0 27px !important;
            padding: 0 !important;
        }

        /* Prevent the language label from stretching or moving vertically. */
        .language-selector > label {
            display: inline-flex !important;
            align-items: center !important;
            flex: 0 0 auto !important;
            width: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            color: #626B64;
            font-size: 12px;
            font-weight: 600;
            line-height: 38px !important;
            white-space: nowrap;
        }

        /* Remove unwanted spacing and layout rules from the language form. */
        .language-selector form {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            flex: 0 0 auto !important;
            width: auto !important;
            max-width: none !important;
            margin: 0 !important;
            padding: 0 !important;
            gap: 0 !important;
        }

        /* Prevent hidden form fields from affecting alignment. */
        .language-selector form input[type="hidden"] {
            display: none !important;
        }

        /* Style the language dropdown. */
        .language-selector select {
            display: block !important;
            flex: 0 0 auto !important;
            width: auto !important;
            max-width: 145px;
            height: 38px !important;
            min-height: 38px !important;
            margin: 0 !important;
            padding: 0 30px 0 11px !important;
            border: 1px solid #DCE4DC;
            border-radius: 7px;
            background: #FFFFFF;
            color: #12372A;
            font-family: inherit;
            font-size: 12px;
            line-height: normal !important;
            cursor: pointer;
        }

        /* Make the language selector accessible by keyboard. */
        .language-selector select:focus-visible {
            outline: 2px solid #2E8B70;
            outline-offset: 2px;
        }

        /* Separate each input group from the next. */
        .form-group {
            margin-bottom: 21px;
        }

        /* Style the input labels. */
        .form-group label {
            display: block;
            margin-bottom: 9px;
            color: #12372A;
            font-size: 13px;
            font-weight: 700;
        }

        /* Style the email and password input fields. */
        .form-group input {
            width: 100%;
            min-height: 49px;
            padding: 13px 15px;
            border: 1px solid #DCE4DC;
            border-radius: 8px;
            background: #FFFFFF;
            color: #252525;
            font-family: inherit;
            font-size: 14px;
            transition: border-color .2s, box-shadow .2s;
        }

        /* Highlight input fields when users interact with them. */
        .form-group input:focus {
            outline: none;
            border-color: #2E8B70;
            box-shadow: 0 0 0 3px rgba(46, 139, 112, .12);
        }

        /* Give placeholder text a softer appearance. */
        .form-group input::placeholder {
            color: #A0A79F;
        }

        /* Position the password visibility button inside the field. */
        .password-wrapper {
            position: relative;
        }

        /* Leave enough space for the eye icon. */
        .password-wrapper input {
            padding-right: 55px;
        }

        /* Style the eye icon button. */
        .toggle-password {
            position: absolute;
            top: 50%;
            right: 12px;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 7px;
            border: none;
            border-radius: 6px;
            background: transparent;
            color: #2E8B70;
            cursor: pointer;
        }

        .toggle-password:hover {
            background: #E5F2EB;
            color: #12372A;
        }

        .toggle-password:focus-visible {
            outline: 2px solid #2E8B70;
            outline-offset: 2px;
        }

        .toggle-password svg {
            width: 20px;
            height: 20px;
        }

        /* Hide the eye-off icon until the password is visible. */
        .eye-off-icon {
            display: none;
        }

        /* Align Remember Me and Forgot Password in one row. */
        .remember-row {
            display: flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: space-between !important;
            gap: 12px !important;
            width: 100%;
            margin: 4px 0 25px !important;
            padding: 0 !important;
        }

        /* Keep the checkbox and its text together without stretching. */
        .remember-option {
            display: inline-flex !important;
            flex-direction: row !important;
            align-items: center !important;
            justify-content: flex-start !important;
            flex: 0 0 auto !important;
            width: auto !important;
            gap: 9px !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        /* Override shared input rules that could stretch the checkbox. */
        .remember-option input[type="checkbox"] {
            display: block !important;
            flex: 0 0 16px !important;
            width: 16px !important;
            min-width: 16px !important;
            max-width: 16px !important;
            height: 16px !important;
            min-height: 16px !important;
            margin: 0 !important;
            padding: 0 !important;
            border: 1px solid #AEB9AF;
            border-radius: 3px;
            accent-color: #2E8B70;
            appearance: auto;
            -webkit-appearance: checkbox;
            cursor: pointer;
        }

        /* Keep the Remember Me text vertically centred beside the checkbox. */
        .remember-option label {
            display: inline-block !important;
            flex: 0 0 auto !important;
            width: auto !important;
            margin: 0 !important;
            padding: 0 !important;
            color: #555F58;
            font-size: 12px;
            font-weight: 400;
            line-height: 16px !important;
            white-space: nowrap;
            cursor: pointer;
        }

        /* Style the forgotten-password link. */
        .forgot-link {
            display: inline-block;
            flex: 0 0 auto;
            margin: 0;
            padding: 0;
            color: #2E8B70;
            font-size: 12px;
            font-weight: 700;
            line-height: 16px;
            text-decoration: none;
        }

        .forgot-link:hover {
            color: #12372A;
            text-decoration: underline;
        }

        .login-submit {
            width: 100%;
            min-height: 51px;
            padding: 14px 18px;
            border: 1px solid var(--night, #12100c);
            border-radius: 4px;
            background: var(--night, #12100c);
            color: var(--paper, #f4ede1);
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            letter-spacing: .2em;
            text-transform: uppercase;
            cursor: pointer;
            transition: background .25s, color .25s, border-color .25s, transform .2s, box-shadow .2s;
        }

        .login-submit:hover {
            background: var(--gold, #d9a227);
            border-color: var(--gold, #d9a227);
            color: var(--night, #12100c);
            box-shadow: 0 10px 22px rgba(217, 162, 39, .24);
            transform: translateY(-2px);
        }

        .login-submit:active {
            transform: translateY(0);
        }

        .login-submit:focus-visible {
            outline: 3px solid rgba(46, 139, 112, .4);
            outline-offset: 3px;
        }

        /* Display invalid login feedback clearly. */
        .login-error {
            margin-bottom: 21px;
            padding: 13px 15px;
            border: 1px solid #E8B9AE;
            border-radius: 8px;
            background: #FCEDEA;
            color: #9E3025;
            font-size: 13px;
            line-height: 1.5;
        }

        /* Separate the account links from the login button. */
        .login-links {
            margin-top: 27px;
            text-align: center;
            color: #626B64;
            font-size: 13px;
        }

        .login-links p {
            margin: 10px 0;
        }

        .login-links a {
            color: #2E8B70;
            font-weight: 700;
            text-decoration: none;
        }

        .login-links a:hover {
            color: #12372A;
            text-decoration: underline;
        }

        /* Add a subtle footer below the form. */
        .login-footer {
            margin-top: 38px;
            padding-top: 19px;
            border-top: 1px solid #E3E9E4;
            color: #858D85;
            font-size: 11px;
            line-height: 1.6;
            text-align: center;
        }

        /* Adjust the layout for tablets and smaller laptops. */
        @media (max-width: 950px) {
            .login-layout {
                grid-template-columns: minmax(0, 1fr) minmax(380px, .95fr);
            }

            .login-panel {
                padding: 38px 28px;
            }

            .login-visual-content h1 {
                font-size: clamp(40px, 5vw, 58px);
            }
        }

        /* Stack the panels on smaller screens. */
        @media (max-width: 720px) {
            .login-layout {
                display: flex;
                flex-direction: column;
                min-height: 100vh;
            }

            /* Keep the photograph as a shorter welcome banner. */
            .login-visual {
                min-height: 300px;
                height: 36vh;
                max-height: 420px;
            }

            .login-visual-brand {
                top: 22px;
                left: 23px;
            }

            .login-visual-content {
                left: 24px;
                right: 24px;
                bottom: 27px;
            }

            .login-visual-content h1 {
                max-width: 500px;
                font-size: clamp(34px, 8vw, 49px);
            }

            .visual-eyebrow {
                margin-bottom: 10px;
                font-size: 9px;
            }

            .visual-description {
                display: none;
            }

            .visual-divider {
                margin: 14px 0 9px;
            }

            .visual-caption {
                font-size: 9px;
            }

            .visual-location {
                display: none;
            }

            .login-panel {
                flex: 1;
                padding: 38px 23px 30px;
            }

            .login-content {
                max-width: 460px;
            }

            .login-heading h2 {
                font-size: 34px;
            }

            .login-footer {
                margin-top: 27px;
            }
        }

        /* Make the form comfortable on very narrow phones. */
        @media (max-width: 380px) {
            .login-panel {
                padding-right: 17px;
                padding-left: 17px;
            }

            .login-heading h2 {
                font-size: 30px;
            }

            .remember-row {
                gap: 8px !important;
            }

            .remember-option {
                gap: 6px !important;
            }

            .remember-option label,
            .forgot-link {
                font-size: 11px;
            }

            .forgot-link {
                text-align: right;
            }
        }

        /* Respect visitors who prefer reduced motion. */
        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                animation-duration: .01ms !important;
                transition-duration: .01ms !important;
            }
        }

    </style>

</head>

<body>

    <!-- Main two-column login page. -->
    <main class="login-layout">

        <!-- LEFT SIDE: Rotating Ghanaian destination photographs. -->
        <section class="login-visual" aria-label="Discover Ghana">

            <!-- Load the existing homepage photographs as the background slides. -->
            <div
                class="login-slide is-active"
                data-caption="Cape Coast Castle · Central Region"
                style="background-image: url('/akwaaba/images/home/cc_hero.jpg');"
            ></div>

            <div
                class="login-slide"
                data-caption="Wli Waterfalls · Volta Region"
                style="background-image: url('/akwaaba/images/home/wl_hero.jpg');"
            ></div>

            <div
                class="login-slide"
                data-caption="Kakum National Park · Central Region"
                style="background-image: url('/akwaaba/images/home/ka_hero.jpg');"
            ></div>

            <div
                class="login-slide"
                data-caption="Nzulezu Stilt Village · Western Region"
                style="background-image: url('/akwaaba/images/home/nz_hero.jpg');"
            ></div>

            <!-- Display the Akwaaba 360 brand over the photographs. -->
            <a href="/akwaaba/index.php" class="login-visual-brand">

                <!-- Geographically accurate outline of the map of Ghana (no outer circle) beside Akwaaba 360. -->
                <span class="brand-symbol" aria-hidden="true">
                    <svg viewBox="0 0 100 145" width="32" height="44" fill="none" aria-hidden="true">
                        <!-- Authentic geographic silhouette of Ghana from Lawra/Bawku down to Cape Three Points & Keta. -->
                        <path d="M13 8 L48 8 L69 5 L78 16 L79 36 L82 60 L84 80 L83 99 L96 111 L84 118 L67 123 L45 132 L27 140 L6 134 L13 128 L3 110 L7 82 L15 58 L12 27 Z" stroke="#FCD116" stroke-width="4.2" stroke-linejoin="round" fill="rgba(252,209,22,0.14)"/>
                        <!-- Subtle star marking the heart of Ghana. -->
                        <polygon points="48,56 51.2,65.5 61.2,65.5 53.1,71.4 56.2,80.9 48,75 39.8,80.9 42.9,71.4 34.8,65.5 44.8,65.5" fill="#FCD116"/>
                    </svg>
                </span>

                <span>
                    <strong>Akwaaba 360</strong>
                    <!-- Translated brand tagline. -->
                    <small><?php echo ak360_t('discover_ghana'); // Output translated Discover Ghana tagline ?></small>
                </span>

            </a>

            <!-- Display the editorial welcome message. -->
            <div class="login-visual-content">

                <!-- Translated editorial eyebrow above the login hero headline. -->
                <p class="visual-eyebrow"><?php echo ak360_t('journey_label'); // Output translated journey eyebrow ?></p>

                <h1>
                    <!-- Translated two-part login hero headline. -->
                    <?php echo ak360_t('login_hero_title_1'); // Output first hero line ?>
                    <span><?php echo ak360_t('login_hero_title_2'); // Output accented second hero line ?></span>
                </h1>

                <!-- Translated login hero description. -->
                <p class="visual-description">
                    <?php echo ak360_t('login_hero_desc'); // Output translated hero description ?>
                </p>

                <div class="visual-divider"></div>

                <!-- Update this caption whenever the background photograph changes. -->
                <p class="visual-caption" id="loginPhotoCaption">
                    Cape Coast Castle · Central Region
                </p>

            </div>

            <!-- Display a small location signature. -->
            <p class="visual-location"><?php echo ak360_t('register_hero_title_2'); ?> · Akwaaba 360</p>

        </section>

        <!-- RIGHT SIDE: Login form. -->
        <section class="login-panel">

            <div class="login-content">

                <!-- Brand link for smaller screens. -->
                <a href="/akwaaba/index.php" class="mobile-brand">
                    Akwaaba 360
                </a>

                <!-- Display the translated login heading and introduction. -->
                <div class="login-heading">

                    <!-- Translated welcome-back eyebrow above login title. -->
                    <span class="eyebrow"><?php echo ak360_t('login_welcome_eyebrow'); // Output translated welcome eyebrow ?></span>

                    <h2>
                        <?php echo htmlspecialchars(ak360_translate('login_title')); ?>
                    </h2>

                    <p class="login-description">
                        <?php echo htmlspecialchars(ak360_translate('login_description')); ?>
                    </p>

                </div>

                <!-- Allow visitors to select their preferred language. -->
                <div class="language-selector">

                    <label for="page-language">
                        <?php echo htmlspecialchars(ak360_translate('language_label')); ?>
                    </label>

                    <!-- Changing the language reloads the login page using GET. -->
                    <form method="GET" action="">

                        <!-- Preserve the requested destination when changing language. -->
                        <input
                            type="hidden"
                            name="redirect"
                            value="<?php echo htmlspecialchars($redirectDestination ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                        >

                        <select
                            id="page-language"
                            name="language"
                            onchange="this.form.submit()"
                            aria-label="<?php echo htmlspecialchars(ak360_translate('language_label')); ?>"
                        >

                            <?php foreach ($availableLanguages as $code => $name): ?>

                                <option
                                    value="<?php echo htmlspecialchars($code); ?>"
                                    <?php echo ($currentLanguage === $code) ? 'selected' : ''; ?>
                                >
                                    <?php echo htmlspecialchars($name); ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </form>

                </div>

                <!-- Display login feedback safely. -->
                <?php if ($message !== ''): ?>

                    <div class="login-error" role="alert">
                        <?php echo htmlspecialchars($message); ?>
                    </div>

                <?php endif; ?>

                <!-- Main login form. -->
                <form method="POST" action="">

                    <!-- Preserve the validated destination after form submission. -->
                    <input
                        type="hidden"
                        name="redirect"
                        value="<?php echo htmlspecialchars($redirectDestination ?? '', ENT_QUOTES, 'UTF-8'); ?>"
                    >
                    <!-- Preserve the language selected on the login screen through POST sign-in. -->
                    <input
                        type="hidden"
                        name="selected_language"
                        value="<?php echo htmlspecialchars($currentLanguage, ENT_QUOTES, 'UTF-8'); ?>"
                    >

                    <!-- Collect the user's email address. -->
                    <div class="form-group">

                        <label for="email">
                            <?php echo htmlspecialchars(ak360_translate('email_address')); ?>
                        </label>

                        <input
                            type="email"
                            id="email"
                            name="email"
                            value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>"
                            placeholder="<?php echo htmlspecialchars(ak360_translate('email_placeholder')); ?>"
                            autocomplete="email"
                            required
                        >

                    </div>

                    <!-- Collect the user's password. -->
                    <div class="form-group">

                        <label for="password">
                            <?php echo htmlspecialchars(ak360_translate('password')); ?>
                        </label>

                        <div class="password-wrapper">

                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="<?php echo htmlspecialchars(ak360_translate('password_placeholder')); ?>"
                                autocomplete="current-password"
                                required
                            >

                            <!-- Allow visitors to show or hide their password. -->
                            <button
                                type="button"
                                class="toggle-password"
                                id="togglePassword"
                                aria-label="<?php echo htmlspecialchars(ak360_translate('show_password')); ?>"
                                aria-pressed="false"
                                title="<?php echo htmlspecialchars(ak360_translate('show_password')); ?>"
                            >

                                <!-- Eye icon displayed when the password is hidden. -->
                                <svg
                                    class="eye-icon"
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7z"/>
                                    <circle cx="12" cy="12" r="3"/>
                                </svg>

                                <!-- Eye-off icon displayed when the password is visible. -->
                                <svg
                                    class="eye-off-icon"
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 24 24"
                                    fill="none"
                                    stroke="currentColor"
                                    stroke-width="2"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    aria-hidden="true"
                                >
                                    <path d="M3 3l18 18"/>
                                    <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                                    <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-4 4.8"/>
                                    <path d="M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7c1.1 0 2.1-.2 3-.5"/>
                                </svg>

                            </button>

                        </div>

                    </div>

                    <!-- Keep Remember Me and Forgot Password on one line. -->
                    <div class="remember-row">

                        <div class="remember-option">

                            <input
                                type="checkbox"
                                id="remember_me"
                                name="remember_me"
                                value="1"
                            >

                            <label for="remember_me">
                                <?php echo htmlspecialchars(ak360_translate('remember_me')); ?>
                            </label>

                        </div>

                        <!-- Preserve the requested destination during password recovery. -->
                        <a
                            href="forgot_password.php<?php echo htmlspecialchars($redirectQuery, ENT_QUOTES, 'UTF-8'); ?>"
                            class="forgot-link"
                        >
                            <?php echo htmlspecialchars(ak360_translate('forgot_password')); ?>
                        </a>

                    </div>

                    <!-- Submit the login form. -->
                    <button type="submit" class="login-submit">
                        <?php echo htmlspecialchars(ak360_translate('login_button')); ?>
                    </button>

                </form>

                <!-- Provide a link for visitors who do not have an account. -->
                <div class="login-links">

                    <p>
                        <?php echo htmlspecialchars(ak360_translate('no_account')); ?>

                        <a href="register.php<?php echo htmlspecialchars($redirectQuery, ENT_QUOTES, 'UTF-8'); ?>">
                            <?php echo htmlspecialchars(ak360_translate('create_account_link')); ?>
                        </a>
                    </p>

                </div>

                <!-- Display the translated brand message. -->
                <div class="login-footer">
                    <?php echo htmlspecialchars(ak360_translate('login_footer')); ?>
                </div>

            </div>

        </section>

    </main>

    <script>

        // ==========================================
        // PASSWORD VISIBILITY
        // ==========================================

        // Get the password input field.
        const passwordInput = document.getElementById('password');

        // Get the password visibility button.
        const togglePasswordButton = document.getElementById('togglePassword');

        // Get the two password visibility icons.
        const eyeIcon = document.querySelector('.eye-icon');
        const eyeOffIcon = document.querySelector('.eye-off-icon');

        // Store translated accessibility labels from PHP.
        const showPasswordText = <?php echo json_encode(ak360_translate('show_password')); ?>;
        const hidePasswordText = <?php echo json_encode(ak360_translate('hide_password')); ?>;

        // Toggle password visibility when the eye button is clicked.
        togglePasswordButton.addEventListener('click', function () {

            // Check whether the password is currently hidden.
            const isPasswordHidden = passwordInput.type === 'password';

            // Show or hide the password.
            passwordInput.type = isPasswordHidden ? 'text' : 'password';

            // Display the appropriate eye icon.
            eyeIcon.style.display = isPasswordHidden ? 'none' : 'block';
            eyeOffIcon.style.display = isPasswordHidden ? 'block' : 'none';

            // Update the translated accessibility description.
            togglePasswordButton.setAttribute(
                'aria-label',
                isPasswordHidden ? hidePasswordText : showPasswordText
            );

            // Update the button tooltip.
            togglePasswordButton.setAttribute(
                'title',
                isPasswordHidden ? hidePasswordText : showPasswordText
            );

            // Update the button's pressed state.
            togglePasswordButton.setAttribute(
                'aria-pressed',
                isPasswordHidden ? 'true' : 'false'
            );

        });

        // ==========================================
        // ROTATING DESTINATION PHOTOGRAPHS
        // ==========================================

        // Find all photographs in the left-hand panel.
        const loginSlides = document.querySelectorAll('.login-slide');

        // Find the caption displayed below the welcome message.
        const loginPhotoCaption = document.getElementById('loginPhotoCaption');

        // Check whether the visitor prefers reduced motion.
        const prefersReducedMotion = window.matchMedia(
            '(prefers-reduced-motion: reduce)'
        ).matches;

        // Rotate the photographs only when motion is permitted.
        if (loginSlides.length > 1 && !prefersReducedMotion) {

            // Start with the first photograph.
            let currentSlide = 0;

            // Change photographs every seven seconds.
            setInterval(function () {

                // Hide the current photograph.
                loginSlides[currentSlide].classList.remove('is-active');

                // Move to the next photograph.
                currentSlide = (currentSlide + 1) % loginSlides.length;

                // Display the next photograph.
                loginSlides[currentSlide].classList.add('is-active');

                // Update the caption to match the photograph.
                if (loginPhotoCaption) {
                    loginPhotoCaption.textContent =
                        loginSlides[currentSlide].dataset.caption;
                }

            }, 7000);
        }

    </script>

</body>
</html>
