<?php
/*
 * =====================================================
 * AKWAABA 360
 * EXPERIENCE VIDEO UPLOAD
 * =====================================================
 *
 * PURPOSE
 * Allows authenticated tourists to:
 * 1. Select an active tourist destination.
 * 2. Upload an existing video from their device.
 * 3. Add a caption to their experience.
 * 4. Submit the experience for administrator approval.
 *
 * The dedicated capture.php page handles camera recording.
 *
 * SECURITY
 * 1. Only authenticated tourists may access this page.
 * 2. CSRF protection prevents unauthorized submissions.
 * 3. Only active destinations may be selected.
 * 4. Actual MIME types are checked on the server.
 * 5. Random filenames prevent file overwriting.
 * 6. New posts are saved with pending approval status.
 */

// Load authentication, session information and the PDO connection.
require_once __DIR__ . '/../includes/auth.php';

// Only logged-in tourists may share experiences.
requireRole(['tourist'], '/akwaaba/auth/login.php');

// =====================================================
// HELPER FUNCTION
// =====================================================

// Safely escape values before displaying them in HTML.
function uploadEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// =====================================================
// INITIAL PAGE VARIABLES
// =====================================================

$message = '';
$success = false;
$caption = '';
$selectedSiteId = 0;

// Read the destination ID supplied through the URL.
if (
    isset($_GET['site_id']) &&
    ctype_digit((string) $_GET['site_id'])
) {
    $selectedSiteId = (int) $_GET['site_id'];
}

// =====================================================
// CSRF PROTECTION
// =====================================================

// Generate a security token if one does not already exist.
if (empty($_SESSION['experience_upload_csrf'])) {
    $_SESSION['experience_upload_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['experience_upload_csrf'];

// =====================================================
// RETRIEVE ACTIVE DESTINATIONS
// =====================================================

// Only active tourist destinations should appear in the dropdown.
$siteQuery = $pdo->prepare(
    "SELECT id, name
     FROM sites
     WHERE status = 'active'
     ORDER BY name ASC"
);

$siteQuery->execute();

$sites = $siteQuery->fetchAll(PDO::FETCH_ASSOC);

// Read optional Cloudinary direct-upload credentials (bypasses Vercel's 4.5 MB serverless body limit).
$cloudinaryCloud = trim((string) (getenv('CLOUDINARY_CLOUD_NAME') ?: '')); // Cloudinary cloud name from env
$cloudinaryPreset = trim((string) (getenv('CLOUDINARY_UPLOAD_PRESET') ?: '')); // Cloudinary unsigned upload preset from env
$isVercelEnv = (bool) getenv('VERCEL'); // Detect Vercel serverless runtime

// =====================================================
// HANDLE VIDEO SUBMISSION
// =====================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Retrieve the submitted destination, caption, and optional direct-uploaded cloud video URL.
    $selectedSiteId = (int) ($_POST['site_id'] ?? 0);
    $caption = mb_substr(trim($_POST['caption'] ?? ''), 0, 300);
    $cloudVideoUrl = trim((string) ($_POST['cloud_video_url'] ?? '')); // HTTPS video URL uploaded directly from browser to Cloudinary

    // Retrieve the submitted security token.
    $submittedToken = $_POST['csrf_token'] ?? '';

    // Accept either a camera-recorded video (from capture.php)
    // or an uploaded existing video (from upload.php or capture.php gallery).
    $cameraFile = $_FILES['camera_video'] ?? null; // Read video recorded via in-browser camera if submitted
    $uploadedFile = $_FILES['uploaded_video'] ?? null; // Read video chosen from device storage if submitted

    if ($cameraFile && isset($cameraFile['error']) && $cameraFile['error'] !== UPLOAD_ERR_NO_FILE) { // Prefer camera_video when a recording was uploaded
        $file = $cameraFile; // Use the camera-recorded video file for validation and saving
    } else { // Otherwise fall back to the standard file upload field
        $file = $uploadedFile; // Use the device-uploaded video file
    }

    // Verify the CSRF token before processing the upload.
    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {

        $message = 'Your form session has expired. Please refresh the page and try again.';

    } else {

        // Confirm that the selected destination is active.
        $siteCheck = $pdo->prepare(
            "SELECT id
             FROM sites
             WHERE id = ?
             AND status = 'active'
             LIMIT 1"
        );

        $siteCheck->execute([$selectedSiteId]);

        $validSite = $siteCheck->fetch(PDO::FETCH_ASSOC);

        if (!$validSite) {

            $message = 'Please choose a valid active destination.';

        } elseif ($cloudVideoUrl !== '') { // Handle video uploaded directly from browser to Cloudinary cloud storage

            $parsedCloud = parse_url($cloudVideoUrl); // Parse submitted cloud video URL safely
            $cloudScheme = strtolower((string) ($parsedCloud['scheme'] ?? '')); // Extract URL scheme
            $cloudHost = strtolower((string) ($parsedCloud['host'] ?? '')); // Extract URL host
            $cloudPath = (string) ($parsedCloud['path'] ?? ''); // Extract URL path
            $isValidCloudHost = ($cloudScheme === 'https' && ($cloudHost === 'res.cloudinary.com' || str_ends_with($cloudHost, '.cloudinary.com'))); // Enforce trusted HTTPS Cloudinary host
            $matchesConfiguredCloud = ($cloudinaryCloud === '' || str_starts_with($cloudPath, '/' . $cloudinaryCloud . '/video/upload/')); // Verify URL belongs to configured Cloudinary account

            if (!filter_var($cloudVideoUrl, FILTER_VALIDATE_URL) || !$isValidCloudHost || !$matchesConfiguredCloud) { // Reject tampered or untrusted URLs
                $message = 'Invalid cloud video URL. Please upload your video again.'; // Friendly validation error
            } else { // Persist direct cloud video post for administrator review
                try { // Save pending video post referencing permanent HTTPS Cloudinary URL
                    $userId = (int) $_SESSION['user_id']; // Active tourist ID
                    $insertPost = $pdo->prepare( // Insert approved-pending video experience row
                        "INSERT INTO posts
                            (user_id, site_id, post_type, media_url, caption, status)
                         VALUES
                            (?, ?, 'video', ?, ?, 'pending')"
                    );
                    $insertPost->execute([$userId, $selectedSiteId, $cloudVideoUrl, $caption]); // Execute parameterized insert
                    $success = true; // Flag submission success
                    $message = 'Thank you! Your video has been submitted. It will appear in the Experience Feed once approved.'; // Success message
                    $caption = ''; // Clear caption box
                    $_SESSION['experience_upload_csrf'] = bin2hex(random_bytes(32)); // Rotate CSRF token
                    $csrfToken = $_SESSION['experience_upload_csrf']; // Sync new token
                } catch (PDOException $exception) { // Handle SQL errors cleanly
                    error_log('Cloud experience upload DB error: ' . $exception->getMessage()); // Log privately
                    $message = 'Could not save your experience. Please try again.'; // Friendly error notice
                }
            }

        } elseif (
            !$file ||
            !isset($file['error']) ||
            $file['error'] === UPLOAD_ERR_NO_FILE
        ) {

            $message = 'Please choose a video from your device.';

        } elseif ($file['error'] !== UPLOAD_ERR_OK) {

            // Handle unsuccessful file uploads.
            $message = 'Video upload failed. Please try again.';

        } elseif (
            !isset($file['size']) ||
            $file['size'] <= 0 ||
            $file['size'] > 50 * 1024 * 1024
        ) {

            // Enforce the 50 MB upload limit.
            $message = 'Video must be larger than 0 bytes and no more than 50 MB.';

        } elseif (
            empty($file['tmp_name']) ||
            !is_uploaded_file($file['tmp_name'])
        ) {

            // Confirm that PHP received a genuine uploaded file.
            $message = 'Invalid video file. Please try again.';

        } else {

            // =================================================
            // VIDEO TYPE VALIDATION
            // =================================================

            // Map accepted MIME types to safe file extensions.
            // Chromium MediaRecorder WebM blobs are sometimes detected as video/x-matroska by finfo.
            $allowedTypes = [ // Whitelist of permitted video MIME types and their safe file extensions
                'video/mp4' => 'mp4', // Standard MP4 video files
                'video/webm' => 'webm', // Standard WebM video recordings
                'video/x-matroska' => 'webm', // Chromium MediaRecorder WebM files detected as Matroska container
                'video/quicktime' => 'mov' // Apple QuickTime MOV video files
            ];

            // Inspect the actual contents of the uploaded file.
            $finfo = finfo_open(FILEINFO_MIME_TYPE);

            if ($finfo === false) {

                $message = 'Could not verify the video file. Please try again.';

            } else {

                $mimeType = finfo_file($finfo, $file['tmp_name']);

                finfo_close($finfo);

                if (!isset($allowedTypes[$mimeType])) {

                    $message = 'Only MP4, WebM and MOV videos are allowed.';

                } else {

                    // =================================================
                    // VIDEO STORAGE (DISK ON XAMPP / DB BLOB ON VERCEL)
                    // =================================================

                    // Define the folder where uploaded videos are stored on writable local servers.
                    $uploadDirectory = __DIR__ . '/../uploads/videos/'; // Local disk directory for uploaded videos
                    $useDatabaseStorage = (bool) getenv('VERCEL'); // Vercel serverless /var/task/user is read-only; store video in TiDB post_media

                    if (!$useDatabaseStorage) { // Attempt local disk folder check/creation only on non-Vercel servers
                        if (!is_dir($uploadDirectory) && !@mkdir($uploadDirectory, 0755, true)) { // Suppress warning if host filesystem is read-only
                            $useDatabaseStorage = true; // Fall back seamlessly to database post_media storage
                        } elseif (!is_writable($uploadDirectory)) { // Confirm local folder is writable
                            $useDatabaseStorage = true; // Fall back to database storage when directory is read-only
                        }
                    }

                    $mediaPath = ''; // Will hold either 'uploads/videos/<file>' or 'feed/media.php?id=<id>'
                    $destinationPath = ''; // Tracks local disk path for cleanup if posts INSERT fails
                    $createdMediaId = 0; // Tracks post_media row ID for cleanup if posts INSERT fails

                    if ($useDatabaseStorage) { // Store video binary safely inside MySQL/TiDB post_media table
                        $binaryVideo = @file_get_contents($file['tmp_name']); // Read verified uploaded video bytes
                        if ($binaryVideo === false || strlen($binaryVideo) === 0) { // Ensure file bytes were read cleanly
                            $message = 'Could not read the uploaded video. Please try again.'; // Friendly read error
                        } else {
                            try { // Ensure post_media table exists and save binary video record
                                $pdo->exec( // Lazily create post_media table if not yet present in TiDB/MySQL
                                    "CREATE TABLE IF NOT EXISTS post_media (
                                        id INT AUTO_INCREMENT PRIMARY KEY,
                                        mime_type VARCHAR(100) NOT NULL,
                                        file_size INT UNSIGNED NOT NULL,
                                        data LONGBLOB NOT NULL,
                                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                                    ) ENGINE=InnoDB"
                                );
                                $storedMime = ($mimeType === 'video/x-matroska') ? 'video/webm' : $mimeType; // Normalize Matroska WebM MIME for Safari/Chrome playback
                                $insertMedia = $pdo->prepare( // Insert validated video binary into post_media
                                    "INSERT INTO post_media (mime_type, file_size, data) VALUES (?, ?, ?)"
                                );
                                $insertMedia->execute([ // Bind MIME type, byte length, and binary video payload
                                    $storedMime, // Validated displayable MIME type
                                    strlen($binaryVideo), // Exact byte length
                                    $binaryVideo // Binary video content
                                ]);
                                $createdMediaId = (int) $pdo->lastInsertId(); // Retrieve new media record ID
                                $mediaPath = 'feed/media.php?id=' . $createdMediaId; // Point post media_url to Range-enabled streaming endpoint
                            } catch (PDOException $mediaEx) { // Handle DB blob insert failures gracefully
                                error_log('Database video storage error: ' . $mediaEx->getMessage()); // Log technical detail privately
                                $message = 'Could not save your video to cloud storage. Please try a shorter video clip or try again.'; // Friendly feedback
                            }
                        }
                    } else { // Store uploaded video directly on writable local disk (XAMPP / VPS)
                        // Generate a random filename to prevent overwriting.
                        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mimeType]; // Random unique video filename
                        $destinationPath = $uploadDirectory . $fileName; // Full local disk destination path

                        // Move the uploaded video into permanent local storage.
                        if (move_uploaded_file($file['tmp_name'], $destinationPath)) { // Move temp file safely
                            $mediaPath = 'uploads/videos/' . $fileName; // Store relative disk path in database
                        } else {
                            $message = 'Could not save the video. Please try again.'; // Report disk write failure
                        }
                    }

                    if ($mediaPath !== '') { // Proceed to insert experience post once video storage succeeded

                        // =================================================
                        // SAVE EXPERIENCE POST
                        // =================================================

                        try {

                            // Get the ID of the currently logged-in tourist.
                            $userId = (int) $_SESSION['user_id'];

                            // Save the experience for administrator review.
                            $insertPost = $pdo->prepare(
                                "INSERT INTO posts
                                    (user_id, site_id, post_type, media_url, caption, status)
                                 VALUES
                                    (?, ?, 'video', ?, ?, 'pending')"
                            );

                            $insertPost->execute([
                                $userId,
                                $selectedSiteId,
                                $mediaPath,
                                $caption
                            ]);

                            // Report successful submission.
                            $success = true;

                            $message = 'Thank you! Your video has been submitted. It will appear in the Experience Feed once approved.';

                            // Clear the caption after successful submission.
                            $caption = '';

                            // Generate a fresh security token.
                            $_SESSION['experience_upload_csrf'] = bin2hex(random_bytes(32));

                            $csrfToken = $_SESSION['experience_upload_csrf'];

                        } catch (PDOException $exception) {

                            // Remove stored disk file or database media blob if the post insert fails.
                            if ($destinationPath !== '' && file_exists($destinationPath)) { // Clean up local disk file on failure
                                @unlink($destinationPath); // Delete orphaned local upload
                            }
                            if ($createdMediaId > 0) { // Clean up orphaned post_media blob on failure
                                try {
                                    $pdo->prepare("DELETE FROM post_media WHERE id = ?")->execute([$createdMediaId]); // Remove unused DB blob
                                } catch (Throwable $cleanupEx) {
                                    // Ignore cleanup failure cleanly.
                                }
                            }

                            // Record the technical error for debugging.
                            error_log(
                                'Experience upload database error: ' .
                                $exception->getMessage()
                            );

                            $message = 'Could not save your experience. Please try again.';
                        }
                    }
                }
            }
        }
    }
}

// =====================================================
// SHARED WEBSITE HEADER
// =====================================================

require_once __DIR__ . '/../includes/header.php';
?>

<section class="upload-page">

    <div class="upload-card">

        <!-- Page heading and shortcut to the dedicated capture page. -->
        <div class="upload-heading">

            <div class="upload-heading-text">

                <h1><?php echo ak360_t('share_your_experience'); ?></h1>

                <p>
                    <?php echo ak360_t('upload_desc'); ?>
                </p>

            </div>

            <!-- This circular plus button opens capture.php. -->
            <a
                href="capture.php<?= $selectedSiteId > 0 ? '?site_id=' . $selectedSiteId : '' ?>"
                class="capture-plus-button"
                aria-label="Open video capture page"
                title="Record a new video"
            >
                +
            </a>

        </div>

        <!-- Display submission feedback. -->
        <?php if ($message !== ''): ?>

            <p class="msg <?= $success ? 'ok' : 'err' ?>">
                <?= uploadEscape($message) ?>
            </p>

        <?php endif; ?>

        <form
            method="POST"
            enctype="multipart/form-data"
            id="uploadForm"
        >

            <!-- CSRF security token. -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= uploadEscape($csrfToken) ?>"
            >

            <!-- Populated automatically when direct browser-to-Cloudinary upload is configured. -->
            <input
                type="hidden"
                name="cloud_video_url"
                id="cloudVideoUrl"
                value=""
            >

            <!-- Destination selection. -->
            <label for="site_id"><?php echo ak360_t('site_you_visited'); ?></label>

            <select name="site_id" id="site_id" required>

                <option value=""><?php echo ak360_t('choose_a_site'); ?></option>

                <?php foreach ($sites as $site): ?>

                    <option
                        value="<?= (int) $site['id'] ?>"
                        <?= $selectedSiteId === (int) $site['id'] ? 'selected' : '' ?>
                    >
                        <?= uploadEscape($site['name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <!-- Existing video upload. -->
            <div class="recording-section">

                <h3><?php echo ak360_t('choose_existing_video'); ?></h3>

                <p>
                    <?php echo ak360_t('choose_existing_video_desc'); ?>
                </p>

                <label
                    for="uploaded_video"
                    class="camera-button upload-choice-button"
                >
                    <?php echo ak360_t('choose_video_btn'); ?>
                </label>

                <input
                    type="file"
                    name="uploaded_video"
                    id="uploaded_video"
                    accept="video/mp4,video/webm,video/quicktime"
                    class="hidden-file-input"
                >

            </div>

            <!-- Display the selected video's filename. -->
            <p id="selectedVideoName" class="selected-video-name">
                <?php echo ak360_t('no_video_selected'); ?>
            </p>

            <!-- Translated upload constraints notice. -->
            <small>
                <?php echo ak360_t('upload_max_duration'); // Output translated 60s duration limit ?>
                <?php echo ak360_t('upload_max_size'); // Output translated 50MB size limit ?>
                <?php echo ak360_t('upload_supported_formats'); // Output translated supported formats list ?>
            </small>

            <!-- Optional experience caption. -->
            <label for="caption"><?php echo ak360_t('caption_label'); ?></label>

            <textarea
                name="caption"
                id="caption"
                maxlength="300"
                rows="4"
                placeholder="<?php echo ak360_t('caption_placeholder'); ?>"
            ><?= uploadEscape($caption) ?></textarea>

            <!-- Submit the video for administrator approval. -->
            <button
                type="submit"
                id="submitExperience"
            >
                <?php echo ak360_t('share_experience_submit'); ?>
            </button>

        </form>

        <!-- Return to the relevant Experience Feed page. -->
        <?php if ($selectedSiteId > 0): ?>

            <a
                class="back"
                href="/akwaaba/feed/feed.php?site_id=<?= $selectedSiteId ?>"
            >
                &larr; <?php echo ak360_t('back_to_dest_experiences'); ?>
            </a>

        <?php else: ?>

            <a class="back" href="/akwaaba/feed/feed.php">
                &larr; <?php echo ak360_t('back_to_feed'); ?>
            </a>

        <?php endif; ?>

    </div>

</section>

<style>

/* =====================================================
   SHARE EXPERIENCE PAGE HEADING
   ===================================================== */

.upload-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 22px;
    margin-bottom: 25px;
}

.upload-heading-text {
    flex: 1;
    min-width: 0;
}

.upload-heading-text h1 {
    margin-top: 0;
}

/* =====================================================
   CIRCULAR PLUS BUTTON
   ===================================================== */

.capture-plus-button {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;

    width: 68px;
    height: 68px;

    border-radius: 50%;
    background: var(--night, #12100c);
    color: var(--gold, #d9a227);
    border: 1px solid rgba(217, 162, 39, 0.45);

    font-family: var(--f-body, sans-serif);
    font-size: 38px;
    font-weight: 300;
    line-height: 1;

    text-decoration: none;

    box-shadow: 0 8px 22px rgba(18, 16, 12, 0.18);

    transition:
        background 0.25s ease,
        color 0.25s ease,
        transform 0.25s ease,
        box-shadow 0.25s ease;
}

.capture-plus-button:hover {
    transform: translateY(-3px);
    background: var(--gold, #d9a227);
    color: var(--night, #12100c);
    box-shadow: 0 12px 26px rgba(217, 162, 39, 0.28);
}

.capture-plus-button:focus-visible {
    outline: 3px solid var(--gold, #d9a227);
    outline-offset: 4px;
}

/* =====================================================
   VIDEO UPLOAD SECTION
   ===================================================== */

.recording-section {
    margin-top: 22px;
    padding: 22px;
    border: 1px dashed rgba(27, 24, 19, 0.22);
    border-radius: 8px;
    background: var(--paper, #f4ede1);
}

.recording-section h3 {
    margin: 0 0 8px;
    color: var(--ink, #1b1813);
    font-family: var(--f-display, Georgia, serif);
    font-size: 23px;
    font-weight: 500;
}

.recording-section p {
    color: var(--ink-soft, #5b5348);
    line-height: 1.6;
    font-size: 14px;
}

/* Upload selection button. */
.camera-button {
    display: inline-block;
    margin: 8px 5px 4px 0;
    padding: 12px 20px;

    border: 1px solid var(--gold, #d9a227);
    border-radius: 4px;

    background: var(--gold, #d9a227);
    color: var(--night, #12100c);

    font-size: 11px;
    font-weight: 600;
    letter-spacing: 0.18em;
    text-transform: uppercase;

    cursor: pointer;
    transition: background 0.2s ease, transform 0.2s ease;
}

.camera-button:hover {
    background: var(--gold-light, #edbd55);
    transform: translateY(-1px);
}

.upload-choice-button {
    background: var(--gold, #d9a227);
    color: var(--night, #12100c);
}

.upload-choice-button:hover {
    background: var(--gold-light, #edbd55);
    color: var(--night, #12100c);
}

/* Hide the native file input while keeping it functional. */
.hidden-file-input {
    display: none;
}

/* Selected video information. */
.selected-video-name {
    margin: 18px 0 8px;
    color: #1f4a35;
    font-size: 14px;
    font-weight: 600;
    overflow-wrap: anywhere;
}

/* =====================================================
   RESPONSIVE DESIGN
   ===================================================== */

@media (max-width: 520px) {

    .upload-heading {
        align-items: flex-start;
        gap: 12px;
    }

    .capture-plus-button {
        width: 62px;
        height: 62px;
        font-size: 40px;
    }
}

</style>

<script>
// =====================================================
// AKWAABA 360 VIDEO UPLOAD
// =====================================================

// Get the elements needed for video selection and submission.
const existingInput = document.getElementById('uploaded_video');
const selectedVideoName = document.getElementById('selectedVideoName');
const uploadForm = document.getElementById('uploadForm');
const submitButton = document.getElementById('submitExperience');

// Maximum permitted video size: 50 MB (or 4 MB direct fallback on Vercel when Cloudinary is not configured).
const maximumFileSize = 50 * 1024 * 1024;
const cloudConfig = { // Cloud direct upload settings injected safely from server env
    cloudName: <?php echo json_encode($cloudinaryCloud); ?>, // Cloudinary cloud name
    uploadPreset: <?php echo json_encode($cloudinaryPreset); ?>, // Cloudinary unsigned preset
    isVercel: <?php echo $isVercelEnv ? 'true' : 'false'; ?> // True when running on Vercel serverless
};
const cloudVideoUrlInput = document.getElementById('cloudVideoUrl'); // Hidden cloud URL input

// Upload video file directly from the browser to Cloudinary with live percentage feedback.
function uploadDirectToCloudinary(file, onProgress) { // Bypass Vercel's 4.5 MB body limit completely
    return new Promise(function (resolve, reject) { // Wrap XHR upload in Promise for async/await
        const endpoint = 'https://api.cloudinary.com/v1_1/' + encodeURIComponent(cloudConfig.cloudName) + '/video/upload'; // Cloudinary video upload endpoint
        const fd = new FormData(); // Multipart payload for Cloudinary
        fd.append('file', file); // Attach selected video file
        fd.append('upload_preset', cloudConfig.uploadPreset); // Attach unsigned upload preset
        fd.append('folder', 'akwaaba360/experiences'); // Organize uploads cleanly in Cloudinary folder
        const xhr = new XMLHttpRequest(); // Use XHR for real upload progress events
        xhr.open('POST', endpoint, true); // Open asynchronous POST
        xhr.upload.onprogress = function (evt) { // Report live upload percentage
            if (evt.lengthComputable && typeof onProgress === 'function') { // Compute percentage safely
                onProgress(Math.min(99, Math.round((evt.loaded / evt.total) * 100))); // Pass 0..99% progress
            }
        };
        xhr.onload = function () { // Parse Cloudinary JSON response
            try { // Decode response JSON safely
                const res = JSON.parse(xhr.responseText || '{}'); // Parse response payload
                if (xhr.status >= 200 && xhr.status < 300 && res.secure_url) { // Confirm HTTPS video URL returned
                    resolve(res.secure_url); // Return permanent HTTPS Cloudinary video URL
                } else { // Surface Cloudinary error message
                    reject(new Error((res.error && res.error.message) ? res.error.message : 'Cloud upload failed.')); // Reject with reason
                }
            } catch (e) { // Handle malformed JSON cleanly
                reject(new Error('Unexpected response from cloud storage.')); // Reject cleanly
            }
        };
        xhr.onerror = function () { reject(new Error('Network error during video upload.')); }; // Handle offline/network failure
        xhr.send(fd); // Transmit video directly to Cloudinary
    });
}

// =====================================================
// DISPLAY SELECTED VIDEO
// =====================================================

// Display the name of the video selected by the tourist.
existingInput.addEventListener('change', function () {

    const file = existingInput.files[0];

    if (!file) {

        selectedVideoName.textContent = 'No video selected yet.';

        return;
    }

    selectedVideoName.textContent = 'Selected video: ' + file.name;
});

// =====================================================
// VALIDATE VIDEO DURATION
// =====================================================

// Check that the selected video does not exceed 60 seconds.
function validateVideoDuration(file) {

    return new Promise(function (resolve) {

        const temporaryVideo = document.createElement('video');
        const temporaryUrl = URL.createObjectURL(file);

        temporaryVideo.preload = 'metadata';

        temporaryVideo.onloadedmetadata = function () {

            const duration = temporaryVideo.duration;

            URL.revokeObjectURL(temporaryUrl);

            resolve(
                Number.isFinite(duration) &&
                duration > 0 &&
                duration <= 60
            );
        };

        temporaryVideo.onerror = function () {

            URL.revokeObjectURL(temporaryUrl);

            resolve(false);
        };

        temporaryVideo.src = temporaryUrl;
    });
}

// =====================================================
// FORM SUBMISSION
// =====================================================

// Validate the selected video before sending it to PHP.
uploadForm.addEventListener('submit', async function (event) {

    const file = existingInput.files[0];

    // Ensure that a video has been selected.
    if (!file) {

        event.preventDefault();

        alert('Please choose a video from your device.');

        return;
    }

    // Check that the file is within the permitted size.
    if (file.size <= 0 || file.size > maximumFileSize) {

        event.preventDefault();

        alert('Your video must be larger than 0 bytes and no more than 50 MB.');

        return;
    }

    // Prevent submission until duration validation finishes.
    event.preventDefault();

    submitButton.disabled = true;
    submitButton.textContent = 'Checking Video...';

    // Check the video's actual duration.
    const validDuration = await validateVideoDuration(file);

    if (!validDuration) {

        submitButton.disabled = false;
        submitButton.textContent = 'Share Experience';

        alert('Your video must be longer than 0 seconds and no longer than 60 seconds.');

        return;
    }

    // Upload directly to Cloudinary when configured (supports up to 50 MB on Vercel cleanly).
    if (cloudConfig.cloudName && cloudConfig.uploadPreset) { // Direct browser-to-cloud upload path
        try { // Upload file to Cloudinary and submit only the resulting HTTPS URL to PHP
            submitButton.textContent = 'Uploading 0%...'; // Show initial progress
            const secureUrl = await uploadDirectToCloudinary(file, function (pct) { // Update button with live %
                submitButton.textContent = 'Uploading ' + pct + '%...'; // Live upload percentage
            });
            if (cloudVideoUrlInput) cloudVideoUrlInput.value = secureUrl; // Populate hidden HTTPS cloud URL
            existingInput.value = ''; // Clear raw file input so Vercel receives only a tiny ~300-byte POST
            submitButton.textContent = 'Saving...'; // Finalize submission
            uploadForm.submit(); // Submit metadata + cloud URL to PHP
            return; // Done
        } catch (uploadErr) { // Recover cleanly on cloud upload failure
            submitButton.disabled = false; // Re-enable button
            submitButton.textContent = 'Share Experience'; // Restore label
            alert('Video upload failed: ' + (uploadErr && uploadErr.message ? uploadErr.message : 'Please try again.')); // Show clear error
            return; // Stop submission
        }
    }

    // Prevent raw Vercel 413 FUNCTION_PAYLOAD_TOO_LARGE errors when Cloudinary env vars are not set yet.
    if (cloudConfig.isVercel && file.size > 4 * 1024 * 1024) { // Enforce Vercel's 4 MB safe direct limit without Cloudinary
        submitButton.disabled = false; // Re-enable button
        submitButton.textContent = 'Share Experience'; // Restore label
        const mb = (file.size / (1024 * 1024)).toFixed(1); // Format video size in MB
        alert('This video is ' + mb + ' MB, which exceeds Vercel\'s 4.5 MB direct upload limit. To upload larger videos (up to 50 MB), add CLOUDINARY_CLOUD_NAME and CLOUDINARY_UPLOAD_PRESET in your Vercel Environment Variables, or record a shorter clip using the + Camera button.'); // Clear actionable guidance
        return; // Prevent ugly 413 error page
    }

    // Submit the form to the PHP backend (local XAMPP or small direct clip).
    submitButton.textContent = 'Submitting...';

    uploadForm.submit();
});

</script>

<?php
// Load the shared Akwaaba 360 footer.
require_once __DIR__ . '/../includes/footer.php';
?>
