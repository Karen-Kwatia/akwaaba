<?php
/*
 * upload.php
 *
 * PURPOSE
 * Lets a tourist share a video of their own experience at a heritage site.
 * It shows the form, and it also handles the form when it is submitted.
 *
 * WHAT HAPPENS WHEN A VIDEO IS SUBMITTED
 * 1. Check that a site was chosen.
 * 2. Check that a file arrived and is not too big.
 * 3. Check the real type of the file, not just its name.
 * 4. Give the file a random name and move it into the uploads folder.
 * 5. Save a row in the posts table with post_type video and the default
 *    status pending, so the admin can approve it before it goes public.
 *
 * DATABASE NAMES USED HERE (from Nkunim's database)
 *   sites : id, name, status
 *   users : id
 *   posts : user_id, site_id, post_type, media_url, caption, status
 */

// Start (or continue) the visitor's session.
session_start();

// Load the shared database connection. It creates a mysqli object in $conn.
require_once __DIR__ . '/../config/db.php';

// TEMPORARY LINE FOR TESTING ONLY.
// The login system belongs to another teammate. Until it is merged, this
// pretends that user number 1 is logged in. A user with id 1 must exist in
// the users table, or the insert below will be refused. Delete this block
// once the real login saves $_SESSION['user_id'].
if (!isset($_SESSION['user_id'])) {
    $_SESSION['user_id'] = 1;
}

// The logged in user's id. The (int) forces it to be a whole number, which is
// a simple safety measure.
$user_id = (int) $_SESSION['user_id'];

// $message is the text shown after the form is submitted. $success decides
// whether it is styled as good news or as an error.
$message = "";
$success = false;

// Fetch the active sites to fill the dropdown list. Inactive sites are
// hidden so nobody can post about a site that is switched off.
// In Nkunim's database the primary key of the sites table is called id.
$sites = $conn->query(
    "SELECT id, name FROM sites WHERE status = 'active' ORDER BY name"
);

// This block only runs when the form was submitted. When the visitor first
// opens the page the request method is GET, so the block is skipped.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // The chosen site. The ?? 0 part means use 0 if nothing was sent.
    $site_id = (int) ($_POST['site_id'] ?? 0);

    // The caption. trim removes spaces at both ends, and mb_substr cuts it to
    // at most 300 characters.
    $caption = mb_substr(trim($_POST['caption'] ?? ''), 0, 300);

    // Information about the uploaded file. It is null if no file was sent.
    $file = $_FILES['video'] ?? null;

    // The video types we accept. The left side is the real type found by
    // looking inside the file, and the right side is the extension we give
    // the saved file.
    $allowed = [
        'video/mp4' => 'mp4',
        'video/webm' => 'webm',
        'video/quicktime' => 'mov',
    ];

    if ($site_id <= 0) {
        // Check 1: no site was chosen.
        $message = "Please choose the site you visited.";

    } elseif (!$file || $file['error'] !== UPLOAD_ERR_OK) {
        // Check 2: no file arrived, or PHP reported a problem. A common cause
        // is a video bigger than the limits set in php.ini.
        $message = "Upload failed. Choose a video under 50 MB.";

    } elseif ($file['size'] > 50 * 1024 * 1024) {
        // Check 3: the file is larger than 50 megabytes.
        // 1024 bytes make a kilobyte and 1024 kilobytes make a megabyte.
        $message = "Video is too large. Maximum is 50 MB.";

    } else {
        // Check 4: look inside the file to find its real type. Someone could
        // rename a harmful file to end in .mp4, so we never trust the name.
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!isset($allowed[$mime])) {
            // The real type is not on our approved list.
            $message = "Only MP4, WebM or MOV videos are allowed.";

        } else {
            // Every check passed, so now we save the file.

            // The folder for videos, one level above the feed folder.
            $dir = __DIR__ . '/../uploads/videos/';

            // Create the folder the first time. The value 0777 gives read and
            // write permission, and true lets PHP create the uploads folder and
            // the videos folder inside it in one go.
            if (!is_dir($dir)) {
                mkdir($dir, 0777, true);
            }

            // A random file name such as 9f3a1c0e5b7d2a46.mp4. It stops two
            // people with the same file name from overwriting each other and
            // hides the original name.
            $name = bin2hex(random_bytes(8)) . '.' . $allowed[$mime];

            // Move the file from PHP's temporary place to its permanent home.
            // This returns true when it works.
            if (move_uploaded_file($file['tmp_name'], $dir . $name)) {

                // The path we store in the media_url column. It is relative to
                // the project root, so it keeps working if the project moves.
                $path = 'uploads/videos/' . $name;

                // A prepared statement keeps user input separate from the SQL
                // command, which blocks SQL injection attacks. Each question
                // mark is a slot that is filled in safely below.
                // post_type is written directly as 'video' because this form
                // only accepts videos. The status column fills itself with
                // 'pending' because that is its default value.
                $stmt = $conn->prepare(
                    "INSERT INTO posts (user_id, site_id, post_type, media_url, caption)
                     VALUES (?, ?, 'video', ?, ?)"
                );

                // The letters "iiss" describe the four slots in order:
                // integer, integer, string, string.
                $stmt->bind_param("iiss", $user_id, $site_id, $path, $caption);

                // Run the command. It returns false if the database refused it.
                if ($stmt->execute()) {
                    $success = true;
                    $message = "Thank you! Your video will appear once it is approved.";
                } else {
                    // Most often the user id does not exist in the users table.
                    $message = "Could not save your post. Please try again.";
                }

            } else {
                // The move failed, usually because of folder permissions.
                $message = "Could not save the video. Please try again.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <?php // The viewport tag makes the page fit a phone screen properly. ?>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Share your experience | Akwaaba 360</title>
    <link rel="stylesheet" href="feed.css">
</head>
<?php // The upload-page class switches on the light background used by this page. ?>

<body class="upload-page">

    <main class="upload-card">
        <h1>Share your experience</h1>

        <?php if ($message): ?>
            <?php // The class is ok for good news and err for errors. The CSS colours each one. ?>
            <p class="msg <?= $success ? 'ok' : 'err' ?>">
                <?= htmlspecialchars($message) ?>
            </p>
        <?php endif; ?>

        <?php // method post sends the data in the request body instead of the URL. ?>
        <?php // enctype multipart/form-data is REQUIRED for file uploads. Without it the video never reaches PHP. ?>
        <form method="post" enctype="multipart/form-data" id="uploadForm">

            <label for="site_id">Site you visited</label>
            <select name="site_id" id="site_id" required>
                <option value="">Choose a site</option>
                <?php // One option for every active site. The value sent to PHP is the site id. ?>
                <?php while ($s = $sites->fetch_assoc()): ?>
                    <option value="<?= (int) $s['id'] ?>">
                        <?= htmlspecialchars($s['name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label for="video">Your video (max 60 seconds, 50 MB)</label>
            <?php // The accept attribute only filters the file picker. PHP checks the file again. ?>
            <input type="file" name="video" id="video" accept="video/mp4,video/webm,video/quicktime" required>

            <label for="caption">Caption</label>
            <textarea name="caption" id="caption" maxlength="300" rows="3"
                placeholder="Tell others about your visit"></textarea>

            <button type="submit">Post</button>
        </form>

        <a class="back" href="feed.php">&larr; Back to feed</a>
    </main>

    <?php // upload.js checks the video length before the upload starts. ?>
    <script src="upload.js"></script>
</body>

</html>