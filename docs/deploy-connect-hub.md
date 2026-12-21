# Panduan Deploy & CI/CD: `connect-hub.synbarra.com`

**Target VPS:** `root@201.18.218.42`
**Domain:** `https://connect-hub.synbarra.com`
**Repository:** `git@github.com:hasanarofid/synbarra-connect-hub.git` (branch `master`)
**Stack:** Laravel 13 (PHP 8.5.4) + Inertia Vue 3 + Vite + MySQL + Nginx

---

## 1. Verifikasi DNS (`synbarra.com` di Hostinger)

Berdasarkan DNS Hostinger Anda, record berikut sudah terdaftar:

| Type | Name | Content / Value | TTL |
| :--- | :--- | :--- | :--- |
| `A` | `connect-hub` | `201.18.218.42` | `14400` |

Verifikasi propagasi dari terminal lokal atau VPS:

```bash
dig +short connect-hub.synbarra.com
# Output harus: 201.18.218.42
```

---

## 2. Persiapan PHP 8.5 & Database di VPS (`201.18.218.42`)

Login ke VPS:

```bash
ssh root@201.18.218.42
```

Pastikan **PHP 8.5** dan ekstensi yang dibutuhkan sudah terpasang (Ubuntu 26.04 `resolute`):

```bash
php -v
apt install -y php8.5-fpm php8.5-mysql php8.5-mbstring php8.5-xml php8.5-bcmath php8.5-curl php8.5-zip php8.5-gd
```

Buat database & user MySQL khusus `connect-hub`:

```bash
mysql -u root
```

```sql
CREATE DATABASE IF NOT EXISTS db_connect_hub CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'connect_hub_user'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_PASSWORD_KUAT';
GRANT ALL PRIVILEGES ON db_connect_hub.* TO 'connect_hub_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

---

## 3. Clone Repo & Konfigurasi Aplikasi di VPS

*(Jika repository bersifat private, pastikan deploy key VPS atau SSH key sudah ditambahkan ke GitHub Repo → **Settings → Deploy keys**.)*

```bash
mkdir -p /var/www/connect-hub
git clone -b master git@github.com:hasanarofid/synbarra-connect-hub.git /var/www/connect-hub
cd /var/www/connect-hub

composer install --no-dev --optimize-autoloader
npm ci && npm run build

cp .env.example .env
php artisan key:generate
```

Edit `/var/www/connect-hub/.env` sesuai environment produksi:

```env
APP_NAME="Synbarra Content Hub"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://connect-hub.synbarra.com

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_connect_hub
DB_USERNAME=connect_hub_user
DB_PASSWORD=GANTI_DENGAN_PASSWORD_KUAT

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
```

Jalankan migrasi, seeder role/permission, dan permission folder:

```bash
php artisan migrate --force
php artisan db:seed --class=RoleAndPermissionSeeder --force
php artisan storage:link

chown -R www-data:www-data /var/www/connect-hub/storage /var/www/connect-hub/bootstrap/cache
chmod -R 775 /var/www/connect-hub/storage /var/www/connect-hub/bootstrap/cache
```

### Buat Akun Admin Awal (via Tinker)

Karena registrasi publik dinonaktifkan, buat akun admin pertama secara aman lewat `tinker`:

```bash
php artisan tinker
```

```php
$org = \App\Models\Organization::firstOrCreate(
    ['slug' => 'synbarra'],
    ['name' => 'Synbarra Internal', 'timezone' => 'Asia/Jakarta']
);

$user = \App\Models\User::updateOrCreate(
    ['email' => 'admin@synbarra.com'],
    [
        'name' => 'Synbarra Administrator',
        'password' => \Illuminate\Support\Facades\Hash::make('GANTI_PASSWORD_ADMIN_KUAT'),
        'organization_id' => $org->id,
    ]
);
$user->forceFill(['email_verified_at' => now()])->save();
$user->assignRole('admin');
exit
```

---

## 4. Konfigurasi Nginx & SSL (`connect-hub.synbarra.com`)

Buat file `/etc/nginx/sites-available/connect-hub.synbarra.com`:

```nginx
server {
    listen 80;
    server_name connect-hub.synbarra.com;

    root /var/www/connect-hub/public;
    index index.php index.html;

    # Mendukung upload Media Library hingga 50 MiB
    client_max_body_size 64M;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/var/run/php/php8.5-fpm.sock;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

Pastikan juga limit upload PHP 8.5 FPM mendukung Media Library (`/etc/php/8.5/fpm/php.ini`):

```ini
upload_max_filesize = 50M
post_max_size = 55M
```

Aktifkan virtual host, reload Nginx & PHP-FPM, lalu pasang SSL Let's Encrypt:

```bash
ln -s /etc/nginx/sites-available/connect-hub.synbarra.com /etc/nginx/sites-enabled/
nginx -t && systemctl reload php8.5-fpm && systemctl reload nginx
certbot --nginx -d connect-hub.synbarra.com
```

---

## 5. Setup CI/CD (Auto-Deploy via GitHub Actions)

### Langkah 1: Ambil Private Key Deploy dari VPS

Di VPS (`root@201.18.218.42`), jika `~/.ssh/github_deploy` sudah ada:

```bash
cat ~/.ssh/github_deploy
```

*(Pastikan `~/.ssh/github_deploy.pub` sudah ada di `~/.ssh/authorized_keys`.)*

### Langkah 2: Tambahkan Secrets di GitHub Repository

Buka repo `hasanarofid/synbarra-connect-hub` → **Settings → Secrets and variables → Actions → New repository secret**:

- `VPS_HOST`: `201.18.218.42`
- `VPS_USER`: `root`
- `VPS_SSH_KEY`: *(paste seluruh isi `~/.ssh/github_deploy`)*

### Langkah 3: File Workflow (`.github/workflows/deploy.yml`)

Buat file `.github/workflows/deploy.yml` di repository ini (perhatikan branch menggunakan `master`):

```yaml
name: Deploy Connect Hub to VPS

on:
  push:
    branches: [ master ]

jobs:
  deploy:
    runs-on: ubuntu-latest
    steps:
      - name: Deploy via SSH
        uses: appleboy/ssh-action@v1.0.3
        with:
          host: ${{ secrets.VPS_HOST }}
          username: ${{ secrets.VPS_USER }}
          key: ${{ secrets.VPS_SSH_KEY }}
          script: |
            set -e
            cd /var/www/connect-hub
            git pull origin master
            composer install --no-dev --optimize-autoloader
            npm ci && npm run build
            php artisan migrate --force
            php artisan optimize:clear
            php artisan config:cache
            php artisan route:cache
            php artisan view:cache
            chown -R www-data:www-data storage bootstrap/cache
            systemctl reload php8.5-fpm
            systemctl reload nginx
```

---

## 6. Checklist Verifikasi Akhir

- [ ] `https://connect-hub.synbarra.com` terbuka dengan SSL aktif (HTTPS).
- [ ] `/login` berhasil masuk dengan akun admin, `/register` tetap 404.
- [ ] **Pengaturan → Integrations** bisa menyimpan API key terenkripsi.
- [ ] **Content Studio → Media Library** bisa upload & preview file privat.
- [ ] Test `git push origin master` → tab **Actions** di GitHub hijau dan perubahan live di `connect-hub.synbarra.com`.
