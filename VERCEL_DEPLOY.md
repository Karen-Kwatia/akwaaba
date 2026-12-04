# Deploying Akwaaba 360 to Vercel

This project is configured to run on **Vercel** using the community PHP runtime (`vercel-php@0.7.4`) via a single serverless router (`api/index.php`) and MySQL-backed PHP sessions (`includes/session_handler.php`), while remaining 100% compatible with local XAMPP.

---

## Step 1: Create a Free Cloud MySQL Database
Vercel does not host MySQL databases, so create a free cloud MySQL instance on one of these providers:
- **Aiven for MySQL** (free tier): https://aiven.io/
- **TiDB Cloud Serverless** (MySQL-compatible free tier): https://tidbcloud.com/
- **Filess.io** (free MySQL): https://filess.io/

Once created, import these 3 SQL files into your cloud database (using MySQL Workbench, TablePlus, phpMyAdmin, or the MySQL CLI):
1. `database/schema.sql` *(creates all 22 tables including `php_sessions`)*
2. `database/sample_data.sql` *(seeds 7 destinations across 6 Ghanaian regions, 8 guides, tour slots, feed videos, reviews, and demo accounts)*
3. `database/destination_videos.sql` *(seeds all 21 curated destination YouTube videos)*

> **Tip:** If your cloud database already has a fixed database name (such as `defaultdb` on Aiven or `test` on TiDB), remove or change the `CREATE DATABASE akwaaba360;` / `USE akwaaba360;` lines at the top of the SQL files to match your cloud database name.

---

## Step 2: Import Your Repository on Vercel
1. Go to **https://vercel.com/new** and sign in with GitHub.
2. Click **Import** next to **`Karen-Kwatia/akwaaba`**.
3. Set **Framework Preset** to **Other** (leave Build Command and Output Directory blank).
4. Under **Environment Variables**, add your cloud MySQL credentials:

| Variable | Example Value |
| :--- | :--- |
| `DB_HOST` | `mysql-xxxx.aivencloud.com` |
| `DB_PORT` | `12345` *(or `3306` / `4000`)* |
| `DB_NAME` | `defaultdb` *(or `akwaaba360`)* |
| `DB_USER` | `avnadmin` |
| `DB_PASS` | `your-cloud-db-password` |
| `DB_SSL` | `true` *(required for Aiven / TiDB Cloud)* |

*(Optional: you can also set `SMTP_HOST`, `SMTP_PORT`, `SMTP_USER`, `SMTP_PASS` to override Gmail SMTP credentials via environment variables.)*

5. Click **Deploy**!
   - If you want Vercel to deploy from the **`integration-testing`** branch as your main production URL, open **Project Settings → Git → Production Branch** and set it to `integration-testing` (or push/merge to `main` when ready).

---

## Important Notes on Vercel Serverless Limits
- **Logins, CSRF, Language Switching, Bookings, QR Passes, Reviews, 3D Tours, Dashboards, Likes/Comments/Deletes:** All work seamlessly via MySQL (`php_sessions` + `akwaaba360` tables).
- **Local Video Uploads (`feed/upload.php`):** Vercel's serverless filesystem is read-only/ephemeral and caps HTTP bodies at **4.5 MB**, so newly uploaded raw videos from a user's device will not persist across restarts unless connected to external cloud storage (e.g., Cloudinary or AWS S3). All seeded YouTube videos and destination 360° tours work normally.
