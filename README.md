# សិប្បកម្មបន្ទាយឆ្មា · BANTEAYCHMAR

One Laravel 12 application for a Khmer public catalog and a private Khmer admin dashboard. Inquiries go directly to the business. Public registration is disabled.

## Run this workspace

Start MySQL in XAMPP. This workspace already has a configured .env and migrations. Keep the existing application key and database. From PowerShell run

```powershell
Set-Location C:\xampp\htdocs\btc
php artisan migrate:status
php artisan admin:create you@example.com
php artisan serve
```

Substitute your own new admin email. Enter a long unique password twice (12 or more characters, up to 72 bytes). Windows PowerShell shows asterisks while you type. Other terminals may show nothing. The command refuses existing emails. Only run it when creating a new administrator. If the server is already running, leave it in its terminal and use another terminal for Artisan.

For an existing administrator, run the following in PowerShell with the account's email. Enter a new password twice at the hidden prompts. Laravel hashes it before saving. Use this command to replace a password entered as plain text in phpMyAdmin.

```powershell
php artisan admin:password you@example.com
```

For manual entry in phpMyAdmin, run `php artisan admin:hash` and enter the password twice. This only prints the hash. Copy the complete result into the password field or use [the new admin SQL script](database/sql/create-admin.sql). Keep the password itself out of SQL.

- [Public site](http://127.0.0.1:8000/)
- [Admin login](http://127.0.0.1:8000/admin/login)

Admin login uses a local five-digit image CAPTCHA generated with PHP GD. Enter the digits shown or select **ប្ដូរលេខ** to request another image. Each code expires after five minutes or one attempt. The form accepts Khmer and Western digits. No external CAPTCHA keys are needed.

## Install in a fresh directory

Use PHP 8.2+ with Laravel extensions including GD, mbstring, fileinfo, openssl, PDO MySQL and PDO SQLite for testing, Composer 2, MySQL 8 or a compatible MariaDB server, Node 22.12+ and npm. Use utf8mb4. Read the installed dependencies from the lock files.

```powershell
composer install
if (!(Test-Path .env)) { Copy-Item .env.example .env }
notepad .env
```

For a fresh MySQL installation, create a database and grant a dedicated local user access. For example, using a MySQL administrator in PowerShell

```powershell
mysql -h 127.0.0.1 -P 3334 -u root -p -e "CREATE DATABASE IF NOT EXISTS pizza_myo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
```

This machine uses port 3334. Change it in both the command and .env if your MySQL uses another port. Replace the placeholders with the credentials provisioned for this database.

```dotenv
APP_NAME=BANTEAYCHMAR
APP_ENV=local
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3334
DB_DATABASE=pizza_myo
DB_USERNAME=your_database_user
DB_PASSWORD="your_database_password"
SESSION_DRIVER=file
CACHE_STORE=file
```

Only for a brand new .env with an empty APP_KEY, run `php artisan key:generate` once. Verify the target database before migrating. Back up existing data and private files before upgrades.

```powershell
php artisan config:clear
php artisan migrate
npm ci
npm run build
php artisan admin:create you@example.com
php artisan serve
```

Run `npm run build` after changing CSS or JavaScript. This generates public/build/manifest.json and local font assets. For live frontend changes run `npm run dev` in a second terminal.

## Start the catalog

The optional command below creates the two known products as **drafts**, with featured selected, under a Sauces category. It skips existing slugs and leaves unknown business data and packaging empty. Keep the initial slugs `mayonnaise` and `pizza-sauce` if you plan to rerun the seeder. No demo account is created.

```powershell
php artisan db:seed --class=ShowcaseSeeder
```

1. Open **Products**, edit each draft, remove its Demo summary and supply approved copy. Check the photo and its alt text. The two original files in resources/photos were copied from the adjacent mayonnaise project. Verify both before launch, especially the orange pouch. The header uses the brand name alone unless you upload an optional logo.
2. Enter each pack label and any verified net amount plus unit. Enter units per case separately. Use **Add pack** for another option. Leave unknown values blank. The lower order number appears first.
3. Save, open **Private preview**, then change the status to **Published** and save. Every published product is listed under /products. The home page lists up to six featured products and uses up to two published cover photos, prioritizing featured items. Before any products exist it displays the two original brand photos. Once drafts exist, only published product photos are eligible.
4. For a new product use **Categories** to create a category if needed, then **Products → Add new**. The slug can be left blank to generate a stable URL. Renaming a product preserves the slug. Changing a slug explicitly changes its public URL.
5. Use **Draft** to unpublish or **Archived** to retire a product. Category deletion requires a replacement when products still use it. Create the replacement category first.

## Manage content

- **Serving ideas** appear on Home and About. Each entry in `config/servings.php` uses the product slug and an example dish from `public/images/servings/`. Keep the key in sync if you rename a slug. Only published products can appear here. The catalog and gallery use uploaded product photos.
- **Gallery** accepts JPEG, PNG and WebP, up to 5 MB and 6000 pixels per dimension. Add photos, set descriptions and order numbers, and save. The first is the cover. To replace a file choose a new file in the corresponding row. Select Remove and save to remove a photo or pack.
- **About** shows the photo from Admin → About first, followed by the seeded carton photos of the two published products selected for the home cover. Duplicate photos appear once. With multiple photos, visitors can use the arrows or swipe.
- **Workshop activities** at `/admin/production` manages the gallery at `/production`. Add one entry per photo or video. Each entry has a title, optional description, display order and visibility. Leave it hidden to save and preview privately. Adding a photo to a video uses the photo as its cover. A photo on its own opens full size. About links to the first three visible activities with media. Admin search and filters apply across all pages. Filter by video to include uploads and links with or without cover photos.
- **Production on Home** appears below the featured products at `/#production`. Visitors can jump to it from the homepage menu. It shows up to three public photos or videos from `/admin/production` in display order. Setting an introduction in `/admin/video/edit` creates a playlist with the introduction first, followed by public activity videos. A separate slideshow shows up to three public photos beside the player on desktop and below it on mobile. Visitors can swipe, use the arrows or open a photo full size.
- **Video** accepts an MP4 or WebM up to 100 MB, or a YouTube watch, youtu.be, Shorts or numeric Vimeo URL. With JavaScript enabled, the activity and introduction editors split large videos into 4 MB requests and show upload progress. Without JavaScript, PHP's upload and request limits apply to the entire file. Clear an existing URL before uploading. Saving a URL replaces an uploaded video. The separate introduction video appears on Home and at the start of the gallery. The About photo also appears at the end of the gallery. The photo and video filters appear when both formats are present.
- **Certificates** accepts a real JPEG, PNG, WebP or PDF up to 8 MB. Save hidden first, preview it, verify optional issuer and dates, then select Published. Uncheck Published to hide it again.
- **FAQ** has a publication checkbox and optional page link. **Wholesale** provides additional verified wholesale information.
- **Site settings** controls the brand, logo, address, hours, phone, Telegram business username (without @) and HTTPS Google Maps or OpenStreetMap location. Use the business phone with country code. Only supply verified values. Blank contact fields hide the matching links. Settings and page copy take effect when saved.
- Uploaded files live in storage/app/private/showcase. Laravel checks visibility on each media request. Do not link this folder into public storage. Back it up with the database.

The customer gallery opens photos and videos in one viewer. On the activities page the viewer follows the current search and media filter. Use the thumbnail strip, arrows, keyboard or a horizontal swipe to change items. For an uploaded clip without a cover, the gallery tries to preview a frame one third of the way into the clip, up to five seconds in. To choose the exact cover, upload a still image with the video in the activity editor.

## Verification

Run `php artisan config:clear` then `php artisan test` with PDO SQLite enabled. Tests check for SQLite :memory: before applying migrations and use fake storage. No database reset command is required. Check mobile navigation, the gallery, product editing, video playback and the supplied contact destinations on real devices before launch.

## Hostinger deployment notes

Use a PHP hosting plan with compatible extensions and a MySQL database. Keep the application outside the public document root and point the domain only at public/. If the host fixes public_html, put only the public directory contents there and update the bootstrap and autoload paths in index.php as needed. Never expose .env, vendor, resources or storage. Preserve public/.htaccess, public/build and private storage across releases. Configure HTTPS, APP_URL, APP_ENV=production, APP_DEBUG=false, SESSION_SECURE_COOKIE=true and the host-provided database credentials. Keep one persistent APP_KEY. Make storage and bootstrap/cache writable by PHP.

Build assets locally with `npm ci` and `npm run build`. Install PHP dependencies with `composer install --no-dev --optimize-autoloader`. After a backup and checking the target environment, run `php artisan migrate --force` and `php artisan optimize`. Create the administrator over SSH or a private terminal. Verify uploads, the public and admin URLs, and access restrictions. The demo seeder is optional and should stay out of automated deployments.

