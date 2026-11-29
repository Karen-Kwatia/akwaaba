// upload.js
//
// PURPOSE
// Check how long a chosen video is, and reject it right away if it is longer
// than 60 seconds. This saves the visitor from waiting for a big upload that
// would be refused anyway.
//
// IMPORTANT
// This check runs in the browser, so a determined person could bypass it. It
// is only for convenience. The server side checks in upload.php for file type
// and size are the ones that actually protect the site.

// Find the file picker on the page using its id.
const input = document.getElementById("video");

// Only continue if the file picker exists on this page. This stops an error
// if the script is ever loaded on a page that has no file picker.
if (input) {

  // The change event fires whenever the visitor picks a file.
  input.addEventListener("change", () => {

    // input.files is a list of chosen files. We only allow one, so we take the
    // first item. It is undefined if the visitor cancelled the picker.
    const file = input.files[0];

    // Nothing chosen, so there is nothing to check.
    if (!file) return;

    // Create a hidden video element in memory. It is never added to the page.
    // We only use it to read the length of the chosen file.
    const probe = document.createElement("video");

    // Ask the browser to load only the basic details, such as the length, and
    // not the whole video. This makes the check fast.
    probe.preload = "metadata";

    // Turn the chosen file into a temporary local address that the video
    // element can read from, without uploading anything yet.
    probe.src = URL.createObjectURL(file);

    // This runs once the browser has read the video details.
    probe.onloadedmetadata = () => {

      // Release the temporary address. This frees memory we no longer need.
      URL.revokeObjectURL(probe.src);

      // probe.duration is the length of the video in seconds.
      if (probe.duration > 60) {

        // Warn the visitor.
        alert("Please choose a video of 60 seconds or less.");

        // Clear the file picker so the long video is not submitted.
        input.value = "";
      }
    };
  });
}