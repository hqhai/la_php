# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

This is a PHP Twitter clone built with vanilla PHP, MySQL (PDO), Bootstrap 4, and jQuery. It features a tweet/retweet/quote system, nested comments, likes, follow relationships, hashtags, mentions, notifications, and user search.

## Development Setup

1. **Database**: MySQL on `localhost:3307`, database name `twitter`
2. **Web Server**: Configure document root to the `twitter-clone` directory
3. **Base URL**: Defined in `core/init.php` as `http://localhost/twitter/` - update if different
4. **Dependencies**: Run `composer install` (PHPMailer is the only dependency)

## Database Connection

Database credentials are in `core/classes/connection.php`:
- Server: `localhost:3307`
- Database: `twitter`
- Username: `root`
- Password: `""` (empty)

## Architecture

### Core Initialization (`core/init.php`)
All pages must include this file. It:
- Starts the session
- Includes core class files (connection, User, Follow, Tweet)
- Defines `BASE_URL` constant
- Uses static methods throughout (no instantiation)

### Class Hierarchy
```
Connect (base class)
  └── User
      └── Tweet
      └── Follow
```

All classes use static methods and inherit from `Connect`, which provides the PDO connection via `self::connect()`.

### Key Classes

**User** (`core/classes/User.php`)
- Authentication: `login()`, `register()`, `logout()`, `checkLogIn()`
- CRUD: `create()`, `update()`, `delete()`, `getData()`
- Validation helpers: `checkEmail()`, `checkUserName()`, `checkInput()`
- Search: `search()`, `getIdByUsername()`, `getUserByUsername()`
- Notifications: `CountNotification()`, `notification()`, `updateNotifications()`

**Tweet** (`core/classes/Tweet.php`)
- Retrieval: `tweets()` (home feed), `tweetsUser()` (profile), `likedTweets()`, `mediaTweets()`
- Type checking: `isTweet()`, `isRetweet()`, `userLikeIt()`, `userRetweeetedIt()`
- Counting: `countLikes()`, `countComments()`, `countRetweets()`, `countTweets()`
- Comments: `comments()`, `replies()`, `addComment()`
- Hashtags/mentions: `addTrend()`, `getMention()`, `getTweetLinks()`
- Time formatting: `getTimeAgo()`

**Follow** (`core/classes/Follow.php`)
- Counting: `countFollowers()`, `countFollowing()`
- Status: `isUserFollow()`, `FollowsYou()`
- Lists: `usersFollowing()`, `usersFollowers()`, `whoToFollow()`

### Validation System (`core/classes/validation/`)
Custom validation framework using a rule-based approach:
```php
$v = new Validator;
$v->rules('fieldname', $value, ['required', 'email', 'max:20']);
```
Available rules: `required`, `string`, `email`, `max:20`, `max:100`, `max:14` (MaxTweet), `min:5`, `numeric`, `image`, `required_image`

### File Structure

- **Root**: Entry pages (`index.php`, `home.php`, `profile.php`, `account.php`, `notification.php`)
- **handle/**: Form handlers that process POST requests and redirect
- **includes/**: Reusable PHP includes (login form, signup form, tweets display)
- **core/classes/**: Business logic classes
- **core/ajax/**: AJAX endpoints for likes, follows, comments, retweets, search
- **assets/**: Static CSS/JS/images
- **partials/**: Common page elements (footer)

### Tweet Display Logic

The tweet rendering system in `includes/tweets.php` handles complex tweet types:
- **Normal tweets**: Direct from `tweets` table
- **Retweets**: From `retweets` table with `retweet_msg = NULL`
- **Quote tweets**: Retweets with a comment (`retweet_msg` not NULL)
- **Quote of quote**: Nested quotes (retweet_id points to another retweet)

The template determines tweet type via `isTweet()` and `isRetweet()`, then fetches appropriate data.

### AJAX Endpoints

All AJAX endpoints in `core/ajax/` return simple values (counts) or HTML:
- `like.php`: Toggle like/unlike, returns like count
- `follow.php`: Toggle follow/unfollow, returns follower count
- `retweet.php`: Handle retweet/unretweet
- `comment.php`: Add and retrieve comments
- `search.php`: User and hashtag search autocomplete
- `users.php`: Additional user search
- `getHashtag.php`: Hashtag autocomplete

### Session Management
- `$_SESSION['user_id']`: Current authenticated user ID
- `$_SESSION['errors_tweet']`: Validation errors for tweet form
- `$_SESSION['welcome']`: Triggers welcome modal for new users

### Password Hashing
Uses MD5 (legacy) - not secure for production. Consider updating to `password_hash()`/`password_verify()`.

### Image Uploads
- User avatars: `assets/images/users/`
- Tweet images: `assets/images/tweets/`
- Handled by `core/classes/image.php`

### Timezone
Hardcoded to `Africa/Cairo` in multiple places. To change: search for `Africa/Cairo` across the codebase.

### Email Configuration
Located in `config/mail.php` - uses PHPMailer with Gmail SMTP.

## Common Development Tasks

**Adding a new form handler:**
1. Create file in `handle/`
2. Include `core/init.php`
3. Check `User::checkLogIn()` for auth
4. Process and redirect back

**Adding a new AJAX action:**
1. Create endpoint in `core/ajax/`
2. Include `../init.php`
3. Return data via `echo`
4. Create corresponding JS in `assets/js/` using `$.post()`

**Modifying tweet display:**
1. Edit `includes/tweets.php` (presentation)
2. Modify query methods in `Tweet` class if needed
3. Add CSS inline in tweets.php or in `assets/css/home_style.css`
