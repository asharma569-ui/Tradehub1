# TradeHub — B2B Marketplace

## Setup Instructions

### 1. Database Setup
Import the SQL file into MySQL:
```
mysql -u root -p < tradehub_complete.sql
```

### 2. Configure Database
Edit `db_connect.php` with your credentials:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'your_password');
define('DB_NAME', 'tradehub');
```

### 3. Deploy
Copy the entire `tradehub/` folder to your web server root (e.g. `/var/www/html/tradehub/` or XAMPP `htdocs/tradehub/`).

### 4. Access the site
- Home: `http://localhost/tradehub/`
- Login: `http://localhost/tradehub/pages/login.php`

### Test Credentials
| Role   | Email                    | Password   |
|--------|--------------------------|------------|
| Seller | seller1@tradehub.com     | password   |
| Seller | seller2@tradehub.com     | password   |
| Buyer  | buyer1@tradehub.com      | password   |
| Buyer  | buyer2@tradehub.com      | password   |
| Buyer  | buyer3@tradehub.com      | password   |

### File Structure
```
tradehub/
├── index.php              ← Homepage
├── auth.php               ← Auth functions
├── check_session.php      ← Session helpers
├── db_connect.php         ← DB connection (edit this)
├── buyer_check.php        ← Root-level buyer guard
├── seller_check.php       ← Root-level seller guard
├── logo.png               ← Site logo
├── css/
│   └── global.css         ← Global styles
├── includes/
│   └── navbar.php         ← Shared navbar
├── pages/
│   ├── login.php
│   ├── logout.php
│   ├── signup.php
│   ├── profile.php
│   ├── rfq.php            ← Public RFQ form
│   ├── suppliers.php      ← Suppliers listing
│   ├── categoris.php      ← Products/Categories
│   ├── about.php          ← About page
│   ├── help.php           ← Help center
│   ├── buyer/
│   │   ├── dashboard.php
│   │   ├── orders.php
│   │   └── rfq.php        ← Buyer RFQ manager
│   └── seller/
│       └── dashboard.php
└── tradehub_complete.sql
```
