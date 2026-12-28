# القیوم الیکٹرانکس — قسط کھاتہ

یہ ایک دکان کے لیے قسطوں کا نظام ہے۔ ایک دکاندار لاگ ان کرتا ہے۔ رجسٹریشن بند ہے۔

## 1. ونڈوز پر XAMPP سیٹ اپ

1. XAMPP انسٹال کریں اور Apache اور MySQL چالو کریں۔ اس پروجیکٹ کے لیے PHP 8.3 یا اس سے نیا ہونا چاہیے۔
2. پروجیکٹ فولڈر کو `C:\xampp\htdocs\qayyum` میں رکھیں، یا جہاں آپ کام کرتے ہیں۔
3. کمانڈ ونڈو میں پروجیکٹ فولڈر کھولیں اور یہ چلائیں:

```bat
composer install
copy .env.example .env
php artisan key:generate
```

4. phpMyAdmin میں ڈیٹا بیس `al_qayyum` بنائیں، کیریکٹر سیٹ `utf8mb4`۔
5. `.env` میں یہ قدریں لکھیں:

```
APP_URL=http://localhost:8000
APP_TIMEZONE=Asia/Karachi
APP_LOCALE=ur
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=al_qayyum
DB_USERNAME=root
DB_PASSWORD=
SESSION_LIFETIME=30
SHOPKEEPER_NAME="دکاندار"
SHOPKEEPER_EMAIL=alqayyum@shop
SHOPKEEPER_PASSWORD=یہاں-مضبوط-پاس-ورڈ
MYSQLDUMP_PATH=C:\xampp\mysql\bin\mysqldump.exe
MYSQL_PATH=C:\xampp\mysql\bin\mysql.exe
```

پاس ورڈ کم از کم 10 حروف کا ہو، جس میں بڑا حرف، چھوٹا حرف، عدد اور علامت ہو۔

6. ٹیبل اور نمونہ ڈیٹا بنائیں:

```bat
php artisan migrate --seed
php artisan storage:link
```

پہلا دکاندار `.env` کی ای میل اور پاس ورڈ سے بنتا ہے۔

7. روزمرہ چلانے کے لیے:

```bat
php artisan serve
```

پھر براؤزر میں `http://127.0.0.1:8000` کھولیں۔ بڑی رپورٹیں قطار میں بنتی ہیں، اس لیے یہ بھی چلائیں:

```bat
php artisan queue:work
```

8. شیڈولر، روزانہ بیک اپ کے لیے:

Windows Task Scheduler کھولیں۔ نیا ٹاسک بنائیں جس کا نام `Al Qayyum Scheduler` ہو۔
ٹرگر Daily رکھیں، پھر Repeat every 1 minute اور duration 1 day۔
Action: Start a program
- Program: `C:\xampp\php\php.exe`
- Arguments: `artisan schedule:run`
- Start in: پروجیکٹ فولڈر، مثلاً `C:\xampp\htdocs\qayyum`

کمپیوٹر چلتا رہے ورنہ شیڈولر نہیں چلے گا۔ شیڈولر روز رات 23:30 پر `backup:run` چلاتا ہے۔ فائلیں `storage\app\backups` میں بنتی ہیں، `public` فولڈر میں نہیں۔ آخری 30 بیک اپ رہتے ہیں۔

نمونہ ڈیٹا دوبارہ بھرنے کے لیے:

```bat
php artisan shop:reset-demo
```

یہ موجودہ دکان کا ڈیٹا مٹا دیتا ہے۔ پہلے بیک اپ لے لیں۔

## 2. بعد میں آن لائن لے جانا

مشترکہ ہوسٹنگ یا VPS چیک لسٹ:

1. PHP 8.3+، MySQL، Composer، اور `mysqldump`/`mysql` دستیاب ہوں۔
2. فائلیں سرور پر کاپی کریں۔ `vendor` سرور پر `composer install --no-dev --optimize-autoloader` سے بنائیں۔
3. `.env` میں یہ بدلیں:
   - `APP_ENV=production`
   - `APP_DEBUG=false`
   - `APP_URL=https://آپ-کا-ڈومین`
   - ڈیٹا بیس نام، صارف، پاس ورڈ
   - `SESSION_LIFETIME=30`
   - دکاندار کی ای میل اور نیا مضبوط پاس ورڈ
   - `MYSQLDUMP_PATH` اور `MYSQL_PATH` سرور کے راستے
4. `php artisan key:generate` صرف نئی تنصیب پر، اگر `APP_KEY` خالی ہو۔
5. HTTPS آن کریں۔ سرٹیفکیٹ لگنے کے بعد `APP_URL` کو `https://` سے شروع کریں۔
6. `php artisan migrate --force`
7. `php artisan storage:link`
8. فولڈر اجازتیں: `storage` اور `bootstrap/cache` لکھنے کے قابل ہوں۔ `storage/app/backups` عوامی نہ ہو۔
9. پرانا ڈیٹا لانے کے لیے پرانے سسٹم سے بیک اپ فائل لیں، نئے سسٹم میں لاگ ان کریں، بیک اپ صفحہ کھولیں، بحالی کریں۔ بحالی سے پہلے نظام خود موجودہ ڈیٹا کا بیک اپ بناتا ہے۔
10. شیڈولر: VPS پر cron میں `* * * * * php /path/to/artisan schedule:run`۔ مشترکہ ہوسٹنگ پر ہر منٹ `php artisan schedule:run` چلانے والا cron سیٹ کریں۔
11. قطار کے لیے `php artisan queue:work` یا ہوسٹنگ کا worker۔
12. `php artisan config:cache` اور `php artisan route:cache` آخر میں چلائیں۔

Google Drive یا Dropbox پر اپ لوڈ بعد میں اختیاری طور پر شامل کیا جا سکتا ہے۔ کوئی ادائیگی والی سروس استعمال نہیں ہوتی۔

## 3. لائیو کرنے سے پہلے کیا چیک کریں

- لاگ ان درست ای میل اور پاس ورڈ سے ہو، غلط پاس ورڈ رد ہو، رجسٹریشن صفحہ نہ کھلے۔
- 30 منٹ بغیر کام کے بعد دوبارہ لاگ ان مانگا جائے۔
- گاہک، ضامن، نئی فروخت، اقرار نامہ پرنٹ، قسط کارڈ۔
- رقم وصول، رسید پرنٹ، ادائیگی واپسی پر تصدیق۔
- تلاش نام، کھاتہ، فون اور شناختی کارڈ سے۔
- ڈیش بورڈ پر آج کی قسطیں، تاخیر، آخری بیک اپ کی تاریخ۔
- رپورٹس، ایکسل، پی ڈی ایف، پرنٹ۔
- ترتیبات محفوظ ہوں اور رسید/اقرار نامے پر نیا نام آئے۔
- بیک اپ بنائیں، ڈاؤن لوڈ کریں، USB پر کاپی کریں۔
- بحالی دو تصدیقوں اور پاس ورڈ کے بغیر نہ چلے۔
- سرگرمی لاگ میں فروخت، وصولی، واپسی، ترمیم، حذف، بیک اپ، بحالی اور ترتیبات نظر آئیں۔
- لاگ ان کے بغیر کوئی صفحہ نہ کھلے۔
- فون براؤزر پر مینو اور فارم استعمال ہو سکیں۔
- 404 صفحہ اردو میں آئے۔
