# Windows Setup Guide for Shopify Laravel App

Your system is missing PHP and Composer. Follow these steps to set up your development environment.

## Option 1: Quick Setup with XAMPP (Recommended for Indonesian Users) ⭐

**XAMPP** is the most popular all-in-one package in Indonesia. It includes PHP, MySQL, Apache, and more.

### Step 1: Download & Install XAMPP
1. Visit [apachefriends.org](https://www.apachefriends.org/)
2. Download **XAMPP for Windows** (PHP 8.2 or higher)
3. Run the installer (`xampp-windows-x64-8.2-installer.exe`)
4. Choose installation folder: `C:\xampp` (default)
5. Click "Next" through the setup
6. Check "Apache" and "MySQL" (required)
7. Complete installation

### Step 2: Start XAMPP
1. Open `C:\xampp\xampp-control-panel.exe`
2. Click "Start" next to Apache
3. Click "Start" next to MySQL
4. Both should show green and say "Running"

### Step 3: Install Composer
1. Visit [getcomposer.org/download](https://getcomposer.org/download/)
2. Download and run `Composer-Setup.exe`
3. When asked for PHP executable, browse to: `C:\xampp\php\php.exe`
4. Complete installation

### Step 4: Setup Project (Move to XAMPP htdocs folder, optional)

**Option A: Keep project where it is**
```powershell
cd C:\Users\najib\my-app
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan serve
```

**Option B: Move project to XAMPP folder** (recommended)
```powershell
# Move project to XAMPP
Move-Item C:\Users\najib\my-app C:\xampp\htdocs\my-app

# Navigate and install
cd C:\xampp\htdocs\my-app
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan serve
```

### Step 5: Verify Installation
```powershell
php -v
composer --version
```

Both should show version numbers.

### Step 6: Start Development
```powershell
# Terminal 1: Start Laravel server
cd C:\xampp\htdocs\my-app  # or C:\Users\najib\my-app
php artisan serve
```

Visit: **http://localhost:8000**

```powershell
# Terminal 2: Start queue worker
cd C:\xampp\htdocs\my-app
php artisan queue:work database
```

✅ **XAMPP Setup Complete!**

---

## Option 2: Setup with Laragon (All-in-one alternative)

### Step 1: Download & Install Laragon
1. Visit [laragon.org](https://laragon.org/)
2. Download the full version (includes PHP, Composer, Node.js)
3. Run the installer and follow the setup wizard
4. Install to default location: `C:\laragon`

### Step 2: Add Laragon to PATH
1. Open Settings → System → About → Advanced system settings
2. Click "Environment Variables"
3. Click "New" under System variables:
   - Variable name: `PATH`
   - Variable value: `C:\laragon\bin\php\php-8.2-latest`
4. Add another PATH entry:
   - Variable value: `C:\laragon\bin\composer`
5. Click OK and restart PowerShell

### Step 3: Verify Installation
```powershell
php -v
composer --version
node -v
npm -v
```

All should show version numbers.

### Step 4: Navigate to Project and Install
```powershell
cd C:\Users\najib\my-app
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan serve
```

---

## Option 2: Manual Installation

### Step 1: Install PHP 8.2+

1. **Download PHP**
   - Visit [windows.php.net/download](https://windows.php.net/download/)
   - Download "VS16 x64 Thread Safe" (latest 8.2+)
   - Click on `.zip` download

2. **Extract PHP**
   - Extract to: `C:\php`

3. **Add to PATH**
   - Open Settings → System → About → Advanced system settings
   - Click "Environment Variables"
   - Under "System variables", click "New":
     - Variable name: `PATH`
     - Variable value: `C:\php`
   - Click OK

4. **Enable Extensions**
   - Locate `php.ini-production` in `C:\php`
   - Copy and rename to `php.ini`
   - Open with Notepad and find these lines (search for them):
     ```
     ;extension=curl
     ;extension=openssl
     ;extension=pdo_sqlite
     ```
   - Remove the `;` from the beginning of each line
   - Save the file

5. **Verify PHP Installation**
   ```powershell
   php -v
   ```
   Should show PHP 8.2.x or higher

### Step 2: Install Composer

1. **Download Composer Installer**
   - Visit [getcomposer.org/download](https://getcomposer.org/download/)
   - Download "Composer-Setup.exe"

2. **Run Installer**
   - Run the installer
   - When asked for PHP executable, browse to: `C:\php\php.exe`
   - Complete installation

3. **Verify Composer**
   ```powershell
   composer --version
   ```
   Should show Composer version

### Step 3: Install Node.js

1. Visit [nodejs.org](https://nodejs.org/)
2. Download LTS version
3. Run installer and complete setup
4. Verify installation:
   ```powershell
   node -v
   npm -v
   ```

### Step 4: Run Laravel App

```powershell
cd C:\Users\najib\my-app
composer install
npm install
php artisan key:generate
php artisan migrate
php artisan serve
```

---

## Option 3: Use Windows Subsystem for Linux (WSL2)

If you prefer a Linux environment:

1. Install WSL2: [microsoft.com/wsl](https://microsoft.com/wsl)
2. Install Ubuntu from Microsoft Store
3. Open Ubuntu terminal and run:
   ```bash
   sudo apt update
   sudo apt install php php-cli php-xml php-curl composer nodejs npm
   cd /mnt/c/Users/najib/my-app
   composer install
   npm install
   php artisan serve
   ```

---

## After Installation: Start Development

Once everything is installed:

```powershell
# Terminal 1: Start Laravel server
cd C:\Users\najib\my-app
php artisan serve
```

Visit: **http://localhost:8000**

```powershell
# Terminal 2: Start queue worker
cd C:\Users\najib\my-app
php artisan queue:work database
```

```powershell
# Terminal 3: Watch for file changes (optional)
cd C:\Users\najib\my-app
npm run dev
```

---

## Troubleshooting

### "php is not recognized"
- PHP is not in your PATH
- Solution: Add `C:\php` to System PATH (see steps above)
- Restart PowerShell after adding to PATH

### "composer is not recognized"
- Composer is not installed
- Solution: Run Composer installer from [getcomposer.org](https://getcomposer.org)

### "extension_dir not found"
- Edit `php.ini` and set:
  ```
  extension_dir = "C:\php\ext"
  ```

### Port 8000 already in use
```powershell
php artisan serve --port=8001
```

### Database not found
```powershell
php artisan migrate
```

---

## Quick Path Verification

Run this to check current PATH:
```powershell
$env:PATH
```

Should include:
- `C:\php` (or `C:\laragon\bin\php\...`)
- `C:\laragon\bin\composer` (if using Laragon)
- `C:\Program Files\nodejs`

---

## Next Steps After Setup

1. **Get Shopify Credentials**
   - Go to [partners.shopify.com](https://partners.shopify.com)
   - Create a development app
   - Copy API Key and Secret

2. **Configure .env**
   ```
   SHOPIFY_API_KEY=your_key
   SHOPIFY_API_SECRET=your_secret
   ```

3. **Start Development**
   - Run `php artisan serve`
   - Read **SHOPIFY-SETUP.md** for webhooks testing

4. **Deploy to Production**
   - Follow **SHOPIFY-DEPLOY.md** for Railway deployment

---

## Recommended: Use Laragon

**Why?** Laragon includes:
- ✅ PHP 8.2+ (latest versions)
- ✅ Composer (latest)
- ✅ Node.js & npm
- ✅ MySQL/MariaDB
- ✅ Git
- ✅ Easy to manage multiple PHP versions

One download solves everything! Download from [laragon.org](https://laragon.org/)

---

**Need help?** Once you have PHP and Composer installed, reply and we can continue with setting up your Shopify app! 🚀
