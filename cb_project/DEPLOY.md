# Cognitive Blueprint™ — VPS Deployment Guide
# brainpowerrocks.com — Hostinger VPS
# Read every step fully before running any command.

---

## Before You Start — What You Need

- VPS IP address and root password (from Hostinger welcome email)
- SSH client: Terminal on Mac, PuTTY or Windows Terminal on Windows
- The cb_project folder (this zip)
- Stripe test keys ready (from Stripe Dashboard)
- Hostinger email account created for brainpowerrocks.com
- 45 minutes uninterrupted

---

## PART 1 — SERVER SETUP

### Step 1 — SSH Into the Server

Mac/Linux:
```bash
ssh root@YOUR_VPS_IP
```

Windows (PowerShell):
```powershell
ssh root@YOUR_VPS_IP
```

Enter the root password when prompted. You are now inside the server.

---

### Step 2 — Install Everything

Run this entire block at once. It will take 3-5 minutes.

```bash
apt update && apt upgrade -y && \
apt install -y apache2 mysql-server php8.2 php8.2-mysql php8.2-mbstring \
  php8.2-xml php8.2-curl php8.2-zip php8.2-intl unzip curl git && \
curl -sS https://getcomposer.org/installer | php && \
mv composer.phar /usr/local/bin/composer && \
chmod +x /usr/local/bin/composer && \
a2enmod rewrite headers ssl && \
systemctl enable apache2 mysql && \
systemctl restart apache2
```

Verify it worked:
```bash
php -v
# Must show PHP 8.2.x or higher

apache2 -v
# Must show Apache/2.x

mysql --version
# Must show mysql  Ver 8.x
```

---

### Step 3 — Create the Database

```bash
mysql -u root -p
```

Press Enter if no password is set yet, or enter the root password.
Then paste all of this at once:

```sql
CREATE DATABASE u_cb CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'u_cb'@'localhost' IDENTIFIED BY 'CHOOSE_STRONG_PASSWORD_HERE';
GRANT ALL PRIVILEGES ON u_cb.* TO 'u_cb'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

Replace CHOOSE_STRONG_PASSWORD_HERE with a real password.
Write it down — you need it in Step 6.

---

## PART 2 — UPLOAD AND CONFIGURE

### Step 4 — Upload Files

From your local machine (not the server), open a new terminal window:

```bash
scp -r /path/to/cb_project/* root@YOUR_VPS_IP:/var/www/html/
```

On Windows with PowerShell:
```powershell
scp -r C:\path\to\cb_project\* root@YOUR_VPS_IP:/var/www/html/
```

Alternatively: zip the cb_project folder, upload via Hostinger hPanel File Manager,
extract it in /var/www/html/

After uploading, back in the server terminal:
```bash
ls /var/www/html/
# Must show: index.php  assessment.php  register.php  login.php  config/  etc.
```

---

### Step 5 — Run the Database Schema

```bash
mysql -u u_cb -p u_cb < /var/www/html/db_setup.sql
```

Enter the DB password you created in Step 3.

Confirm tables exist:
```bash
mysql -u u_cb -p u_cb -e "SHOW TABLES;"
```

Must show: users, assessment_results, orders, report_deliveries

---

### Step 6 — Install PHP Dependencies

```bash
cd /var/www/html
composer install --no-dev --optimize-autoloader
```

This creates the vendor/ folder with Stripe SDK and PHPMailer.
Takes about 30 seconds.

---

### Step 7 — Fill In Configuration

```bash
nano /var/www/html/config/config.php
```

Fill in every CHANGE_ME value. Reference:

| Setting | Where to find it |
|---|---|
| DB_NAME | u_cb (what you created in Step 3) |
| DB_USER | u_cb |
| DB_PASS | The password from Step 3 |
| STRIPE_SECRET_KEY | Stripe Dashboard → Developers → API Keys |
| STRIPE_PUBLISHABLE_KEY | Stripe Dashboard → Developers → API Keys |
| STRIPE_WEBHOOK_SECRET | After Step 9 below |
| STRIPE_PRICE_ID | After Step 8 below |
| MAIL_USER | Your Hostinger email address |
| MAIL_PASS | Your Hostinger email PASSWORD (not hPanel login) |
| MAIL_FROM | Same as MAIL_USER |
| ADMIN_PASSWORD | Choose something strong |

Save: Ctrl+O then Enter then Ctrl+X

---

## PART 3 — STRIPE SETUP

### Step 8 — Create the Product and Price

1. Go to dashboard.stripe.com
2. Make sure Test mode is ON (toggle top right)
3. Click Products → Add product
4. Name: Cognitive Blueprint™ Deep Dive Report
5. Pricing: $49.00, One time
6. Click Save product
7. On the product page, find the Price ID under the price — looks like price_1ABC...
8. Copy it and paste as STRIPE_PRICE_ID in config/config.php

---

### Step 9 — Register the Stripe Webhook

SSL must be installed first (Step 11). Do this after SSL is done.

1. Go to Stripe Dashboard → Developers → Webhooks
2. Click Add endpoint
3. Endpoint URL: https://brainpowerrocks.com/stripe_webhook.php
4. Click Select events → find and select: checkout.session.completed
5. Click Add endpoint
6. Click the webhook you just created
7. Click Reveal next to Signing secret
8. Copy the whsec_... value
9. Paste as STRIPE_WEBHOOK_SECRET in config/config.php

---

## PART 4 — APACHE AND SSL

### Step 10 — Configure Apache Virtual Host

```bash
nano /etc/apache2/sites-available/brainpowerrocks.conf
```

Paste exactly:

```apache
<VirtualHost *:80>
    ServerName brainpowerrocks.com
    ServerAlias www.brainpowerrocks.com
    DocumentRoot /var/www/html

    <Directory /var/www/html>
        AllowOverride All
        Require all granted
        Options -Indexes
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/cb_error.log
    CustomLog ${APACHE_LOG_DIR}/cb_access.log combined
</VirtualHost>
```

Save. Then:

```bash
a2ensite brainpowerrocks.conf
a2dissite 000-default.conf
systemctl reload apache2
```

Point your domain DNS to this VPS IP in Hostinger hPanel → DNS Zone.
Wait 5-10 minutes for DNS to propagate before the next step.

---

### Step 11 — Install SSL Certificate

```bash
apt install -y certbot python3-certbot-apache
certbot --apache -d brainpowerrocks.com -d www.brainpowerrocks.com
```

Follow prompts. Choose option 2 to redirect HTTP to HTTPS automatically.

Test renewal works:
```bash
certbot renew --dry-run
```

---

## PART 5 — PERMISSIONS AND SECURITY

### Step 12 — Set Permissions

```bash
chown -R www-data:www-data /var/www/html
chmod -R 755 /var/www/html
chmod -R 750 /var/www/html/reports
chmod -R 750 /var/www/html/config
chmod 600 /var/www/html/config/config.php
mkdir -p /var/www/html/logs
chmod 750 /var/www/html/logs
chown www-data:www-data /var/www/html/logs
mkdir -p /var/www/html/reports/cheatsheets
mkdir -p /var/www/html/reports/deepdive
chown -R www-data:www-data /var/www/html/reports
```

---

### Step 13 — Test Email

```bash
cd /var/www/html
php -r "
require_once 'config/config.php';
require_once 'includes/mailer.php';
\$mail = createMailer();
\$mail->addAddress('your@email.com');
\$mail->Subject = 'CB SMTP Test';
\$mail->Body    = 'SMTP working on production.';
\$mail->send();
echo 'Email sent OK' . PHP_EOL;
"
```

If it prints Email sent OK, email is working.
If it throws an error, the MAIL_PASS in config.php is wrong.

---

## PART 6 — RENDER.COM ALLOWLIST (Zoom call with Melissa)

### Step 14 — Get VPS IP and Allowlist on Render.com

```bash
curl -s ifconfig.me
```

Copy that IP address.

On the Zoom call:
1. Melissa logs into render.com
2. Finds the cb-pdf-api service
3. Goes to Environment tab
4. Finds the ALLOWED_ORIGINS or ALLOWED_IPS variable
5. Adds the VPS IP to the list
6. Clicks Save — service restarts automatically

Until this is done: free cheatsheet downloads via client-side jsPDF still work.
Deep dive report generation will not work until the IP is added.

---

## PART 7 — FINAL CHECKS

### Step 15 — Full Test Checklist

Work through every item:

```
[ ] https://brainpowerrocks.com loads and redirects to register.php
[ ] Register a new account
[ ] Verification email arrives in inbox (not spam)
[ ] Verification link works — lands on assessment.php
[ ] Complete all 26 questions
[ ] Click Reveal My Results — results display correctly
[ ] Check DB: SELECT * FROM assessment_results;  — row exists with raw answers
[ ] Click Download my Cheatsheet — PDF downloads in browser
[ ] Click Unlock my Deep Dive — goes to product.php
[ ] Click Get my Deep Dive Report — redirects to Stripe checkout
[ ] Check DB: SELECT * FROM orders;  — pending row exists
[ ] Pay with test card: 4242 4242 4242 4242 / any future date / any CVC
[ ] payment_success.php loads with confirmation message
[ ] Check DB: orders.status = fulfilled
[ ] Check DB: report_deliveries has a row
[ ] Report email arrives with PDF attached
[ ] Dashboard shows both report cards
[ ] Download deep dive from dashboard — file serves correctly
[ ] https://brainpowerrocks.com/admin/ — login works
[ ] Admin dashboard shows stats correctly
[ ] Admin results shows test user with raw answers
[ ] Admin orders shows fulfilled order
```

All green = ready to switch to live Stripe keys.

---

## Switching to Live Payments

When all tests pass with test card:

1. Stripe Dashboard → toggle OFF Test mode
2. Copy the live sk_live_... and pk_live_... keys
3. Create the same product in live mode, copy the live price_... ID
4. Update config/config.php with all three live values
5. Register a new webhook endpoint in live mode (same URL)
6. Update STRIPE_WEBHOOK_SECRET with the live whsec_... value
7. Done — real payments will now process

---

## Common Problems

**White page or 500 error:**
```bash
tail -50 /var/log/apache2/cb_error.log
```
Most likely: a CHANGE_ME value still in config.php, or vendor/ missing.

**Emails not sending:**
MAIL_PASS must be the email account password from hPanel Email, not the hPanel login password.
These are two different passwords on Hostinger.

**Stripe webhook not receiving events:**
SSL must be installed before the webhook will work.
Test from Stripe Dashboard → Webhooks → your endpoint → Send test event.

**Deep dive not generating:**
Render.com allowlist not updated yet. Check logs:
```bash
grep "Render" /var/www/html/logs/error.log
```
Use Admin → Orders → Redeliver button after allowlist is fixed.

**Permission denied on reports folder:**
```bash
chown -R www-data:www-data /var/www/html/reports
chmod -R 750 /var/www/html/reports
```

---

## Admin Panel

URL: https://brainpowerrocks.com/admin/
Username: melissa
Password: whatever you set as ADMIN_PASSWORD in config.php

---

## File Structure

/var/www/html/
├── index.php               Root redirect
├── register.php            Signup
├── login.php               Login
├── logout.php
├── verify.php              Email verification
├── verify_pending.php      Check your email page
├── assessment.php          The quiz
├── save_result.php         Saves result to DB after scoring
├── save_cheatsheet.php     Saves server copy of free PDF
├── product.php             Deep dive sales page
├── create_checkout.php     Creates Stripe session
├── stripe_webhook.php      Payment confirmed → generate + deliver report
├── payment_success.php     Post-payment confirmation
├── payment_cancel.php      Cancelled payment
├── check_order.php         Polling endpoint for success page
├── download.php            Secure gated file download
├── dashboard.php           User dashboard
├── db_setup.sql            Run once to create tables
├── composer.json           PHP dependencies
├── .htaccess               Security + HTTPS redirect
├── config/config.php       ALL settings — fill before deploying
├── includes/               PHP functions and helpers
├── assets/css/app.css      Styles
├── reports/                Protected PDFs (cheatsheets + deepdive)
├── vendor/                 Created by composer install
├── logs/                   PHP error logs
└── admin/                  Admin panel (4 pages)
