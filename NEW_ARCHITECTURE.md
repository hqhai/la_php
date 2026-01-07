# Twitter Clone - New MVC-Lite Architecture

## Overview

This document describes the refactored MVC-lite architecture for the Twitter Clone project. The new architecture follows modern PHP practices with proper namespacing, autoloading, and separation of concerns.

## Directory Structure

```
twitter-clone/
├── app/
│   ├── Controllers/         # HTTP request handlers
│   │   ├── AuthController.php
│   │   ├── HomeController.php
│   │   └── ProfileController.php
│   ├── Core/               # Core framework classes
│   │   └── Router.php
│   ├── Helpers/            # Utility classes
│   │   ├── CSRF.php
│   │   └── Session.php
│   ├── Models/             # Data models
│   │   ├── Database/
│   │   │   └── Connection.php
│   │   ├── Model.php
│   │   ├── User.php
│   │   ├── Tweet.php
│   │   └── Follow.php
│   └── Services/           # Business logic services
│       └── ImageService.php
├── config/                 # Configuration files
│   ├── app.php
│   ├── database.php
│   └── mail.php
├── routes/                 # Route definitions
│   └── web.php
├── public/                 # Public web root (document root)
│   ├── assets/            # CSS, JS, images
│   │   ├── css/
│   │   ├── js/
│   │   └── images/
│   ├── index.php          # Single entry point
│   └── .htaccess          # URL rewriting
├── resources/             # View templates
│   └── views/
│       ├── auth/
│       ├── errors/
│       ├── partials/
│       ├── home.php
│       ├── profile.php
│       └── account.php
├── bootstrap/              # Application bootstrap
│   └── app.php
└── storage/               # Application storage (logs, cache, etc.)
```

## Key Components

### 1. Models (`app/Models/`)

**Base Model (`Model.php`)**
- Provides common CRUD operations
- Handles database connections via `Connection` class
- Uses late static binding for table name resolution

**User Model**
- User authentication (login, register, logout)
- User data CRUD operations
- Email/username validation
- Search functionality
- Notification management

**Tweet Model**
- Tweet/Post operations
- Timeline queries (home, user profile, liked, media)
- Like/Retweet functionality
- Comment system
- Hashtag and mention processing
- Time formatting helpers

**Follow Model**
- Follow/unfollow operations
- Follower/following counts
- "Who to follow" suggestions
- Follow relationship checks

### 2. Controllers (`app/Controllers/`)

Controllers handle HTTP requests and coordinate between models and views.

**AuthController**
- `showLogin()` - Display login form
- `login()` - Process login
- `showRegister()` - Display registration form
- `register()` - Process registration
- `logout()` - Handle logout

**HomeController**
- `index()` - Home page with timeline
- `home()` - Timeline view
- `profile()` - Profile view
- `createTweet()` - Create new tweet
- `likeTweet()` - AJAX like/unlike
- `retweet()` - AJAX retweet/unretweet
- `addComment()` - AJAX add comment
- `notifications()` - Notifications page

**ProfileController**
- `show($username)` - Show user profile
- `settings()` - Account settings page
- `update()` - Update profile
- `updatePassword()` - Update password
- `delete()` - Delete account
- `follow()` - AJAX follow/unfollow
- `search()` - User search

### 3. Helpers (`app/Helpers/`)

**CSRF Helper**
- Token generation and validation
- Form field helper
- Request validation
- Token regeneration

**Session Helper**
- Secure session management
- Flash messages
- Old input handling (form repopulation)
- Session destruction

### 4. Services (`app/Services/`)

**ImageService**
- Image upload handling
- File validation (type, size, dimensions)
- Security sanitization
- Image deletion
- URL generation

### 5. Routing (`app/Core/Router.php`)

The router provides:
- Pattern-based route matching
- Dynamic parameters (e.g., `/profile/{username}`)
- HTTP method matching (GET, POST)
- Controller method dispatch
- 404 handling

**Route Definition Example:**
```php
// routes/web.php
return [
    ['GET', '/', [HomeController::class, 'index']],
    ['GET', '/profile/{username}', [ProfileController::class, 'show']],
    ['POST', '/tweet/create', [HomeController::class, 'createTweet']],
];
```

### 6. Single Entry Point (`public/index.php`)

All HTTP requests go through `public/index.php`, which:
1. Loads the bootstrap
2. Initializes the router
3. Matches the request to a route
4. Dispatches to the appropriate controller

### 7. URL Rewriting (`public/.htaccess`)

The `.htaccess` file:
- Rewrites all URLs to `index.php`
- Adds security headers
- Enables gzip compression
- Sets cache control for static assets
- Protects sensitive files

## Namespacing & Autoloading

All classes use PSR-4 style namespacing under the `App\` namespace:

```php
namespace App\Models;

class User extends Model
{
    // ...
}
```

The autoloader is defined in `bootstrap/app.php`:
- Maps `App\` namespace to `app/` directory
- Supports legacy class names for backward compatibility

## Security Features

### CSRF Protection
- Tokens generated for each session
- Tokens validated on POST requests
- Helper function for form fields: `CSRF::field()`

### Session Security
- HTTP-only cookies
- SameSite cookie protection
- Secure session ID regeneration
- Automatic session timeout

### Input Sanitization
- `User::checkInput()` sanitizes all user input
- Special characters escaped
- Leading/trailing whitespace trimmed
- Slashes stripped

### Password Security
- Uses `password_hash()` with PASSWORD_DEFAULT
- Current hashing algorithm: bcrypt
- No MD5 (legacy approach removed)

### File Upload Security
- MIME type validation
- File extension whitelist
- Maximum file size limits
- Image dimension validation
- Directory traversal prevention
- File existence verification

## Configuration

### Application Config (`config/app.php`)
- Application name and environment
- Base URL
- Timezone setting
- Session configuration
- Security settings
- Upload limits
- Pagination settings

### Database Config (`config/database.php`)
- Database credentials
- Connection options
- PDO attributes

## Usage Examples

### Creating a New Route

1. Add route to `routes/web.php`:
```php
['GET', '/my-page', [MyController::class, 'index']],
```

2. Create controller:
```php
namespace App\Controllers;

class MyController
{
    public function index()
    {
        require_once BASE_PATH . '/resources/views/my-page.php';
    }
}
```

### Creating a New Model

```php
namespace App\Models;

use App\Models\Model;

class Comment extends Model
{
    protected static $table = 'comments';

    public static function getByPost($post_id)
    {
        $stmt = self::getConnection()->prepare(
            "SELECT * FROM comments WHERE post_id = :post_id"
        );
        $stmt->execute(['post_id' => $post_id]);
        return $stmt->fetchAll(PDO::FETCH_OBJ);
    }
}
```

### Using Helpers

**CSRF:**
```php
// In forms
<?= CSRF::field() ?>

// In controllers
CSRF::validate();
```

**Session:**
```php
// Set flash message
Session::setFlash('success', 'Operation successful!');

// Get flash message
$success = Session::getFlash('success');

// Get old input
$email = Session::getOldInput('email');
```

## Migration from Old Architecture

### Key Changes

1. **No more direct file access** - All routes go through `public/index.php`
2. **Namespaced classes** - Use `use` statements to import classes
3. **Controller-based routing** - Instead of individual PHP files
4. **Security enhancements** - CSRF protection, secure sessions
5. **Better separation of concerns** - Models, views, controllers separated

### Updating Old Code

**Old:**
```php
<?php
include 'core/init.php';
if (User::checkLogIn()) {
    // ...
}
?>
```

**New:**
```php
<?php
namespace App\Controllers;

use App\Models\User;

class MyController
{
    public function index()
    {
        if (!User::checkLogIn()) {
            $this->redirect('/login');
        }
        // ...
    }
}
```

## Next Steps

1. **Create view templates** in `resources/views/`
2. **Migrate existing views** from root directory
3. **Update asset references** to use `/assets/` path
4. **Add middleware support** for auth checks
5. **Implement validation layer**
6. **Add API endpoints** for future mobile app

## Server Configuration

### Apache
- Enable `mod_rewrite`
- Document root: `public/`
- AllowOverride: All

### PHP
- Version: 7.4 or higher
- Extensions: pdo_mysql, mbstring, gd, fileinfo

### Database
- MySQL 5.7+ or MariaDB 10.2+
- Database name: `twitter`

## Development Workflow

1. Start development server:
   ```bash
   php -S localhost:8000 -t public
   ```

2. Access application at: `http://localhost:8000`

3. For production, configure Apache virtual host:
   ```apache
   <VirtualHost *:80>
       ServerName twitter.local
       DocumentRoot /path/to/twitter-clone/public
       <Directory /path/to/twitter-clone/public>
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```

## Troubleshooting

### 404 Errors
- Verify `.htaccess` is being loaded
- Check `mod_rewrite` is enabled
- Ensure document root points to `public/`

### Class Not Found
- Check namespace matches file path
- Verify autoloader in `bootstrap/app.php`
- Clear any opcode cache

### Session Issues
- Check `session.save_path` permissions
- Verify cookie settings in `config/app.php`
- Ensure no output before `Session::start()`

## License

This refactoring maintains the original license of the Twitter Clone project.
