# Akwaaba 360 — Local Database Setup (XAMPP / phpMyAdmin)

Follow these steps after cloning the repository into `C:\xampp\htdocs\akwaaba`:

## 1. Import into phpMyAdmin
1. Start **Apache** and **MySQL** in the XAMPP Control Panel.
2. Open **http://localhost/phpmyadmin**.
3. Click the **Import** tab at the top, choose **`database/schema.sql`**, and click **Import**.
   - This automatically creates the `akwaaba360` database and all 19 tables (including `site_panoramas` for 360° viewpoints).
4. Select the **`akwaaba360`** database in the left sidebar, click **Import**, choose **`database/sample_data.sql`**, and click **Import**.
   - This seeds the 3 active destinations (`Cape Coast Castle`, `Kakum National Park`, `Mole National Park`), admission prices, gallery images, 9 360° panoramic viewpoints (`site_panoramas`), tour slots in **English, Twi, French, and Spanish**, sample bookings, and demo accounts.
5. *(Optional)* Import **`database/destination_videos.sql`** for real YouTube destination showcase videos.

## 2. Database Connection Settings
The application connects via [includes/db.php](../includes/db.php) using standard XAMPP defaults:
- **Host:** `localhost`
- **Database:** `akwaaba360`
- **Username:** `root`
- **Password:** *(empty)*

## 3. Demo Accounts for Local Testing
All four seeded accounts use the same demo password: **`Password123!`**

| Role | Email | Password |
| :--- | :--- | :--- |
| Administrator | `admin@example.com` | `Password123!` |
| Tour Guide | `yaa@example.com` | `Password123!` |
| Tourist (English) | `ama@example.com` | `Password123!` |
| Tourist (Twi) | `kwame@example.com` | `Password123!` |

## 4. Open the App
Visit **http://localhost/akwaaba** in your browser.
