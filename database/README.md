# Akwaaba 360 — Local Database Setup (XAMPP / phpMyAdmin)

Follow these steps after cloning the repository into `C:\xampp\htdocs\akwaaba`:

## 1. Import into phpMyAdmin
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open **http://localhost/phpmyadmin**.
3. Click the **Import** tab at the top, choose **`database/schema.sql`**, and click **Import**.
   - This automatically creates the `akwaaba360` database and all 21 tables (including `site_panoramas`, `guide_inquiries`, and `site_reviews`).
4. Select the **`akwaaba360`** database in the left sidebar, click **Import**, choose **`database/sample_data.sql`**, and click **Import**.
   - This seeds **7 destinations across 6 Ghanaian regions** (Central, Savannah, Greater Accra, Ashanti, Western, Volta), 8 certified tour guides, admission prices, gallery images, 13 interactive 360° panoramic viewpoints, tour slots in **English, Twi, French, and Spanish**, curated Experience Feed YouTube videos, visitor reviews, and demo accounts.
5. *(Recommended)* Import **`database/destination_videos.sql`** for all 21 scrollable YouTube destination videos (3 per site).

## 2. Database Connection Settings
The application connects via [includes/db.php](../includes/db.php) using standard XAMPP defaults:
- **Host:** `localhost`
- **Database:** `akwaaba360`
- **Username:** `root`
- **Password:** *(empty)*

## 3. Demo Accounts for Local Testing
All seeded accounts use the same demo password: **`Password123!`**

| Role | Email | Password |
| :--- | :--- | :--- |
| Administrator | `admin@example.com` | `Password123!` |
| Tour Guide (Cape Coast) | `yaa@example.com` | `Password123!` |
| Tour Guide (Cape Coast) | `samuel.guide@example.com` | `Password123!` |
| Tour Guide (Kakum) | `kofi.guide@example.com` | `Password123!` |
| Tour Guide (Mole) | `ibrahim.guide@example.com` | `Password123!` |
| Tour Guide (Accra) | `abena.guide@example.com` | `Password123!` |
| Tour Guide (Kumasi) | `kwaku.guide@example.com` | `Password123!` |
| Tour Guide (Nzulezu) | `esi.guide@example.com` | `Password123!` |
| Tour Guide (Wli Falls) | `delali.guide@example.com` | `Password123!` |
| Tourist (English) | `ama@example.com` | `Password123!` |
| Tourist (Twi) | `kwame@example.com` | `Password123!` |

## 4. Open the App
Visit **http://localhost/akwaaba** in your browser.
