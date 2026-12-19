# Homemate

A real-estate listing website I made in my freshman year with PHP, HTML and CSS.

I'm keeping it here to remember what kind of projects we were able to build as freshmen. The idea and the design are still the same. When I opened it again in 2026, I fixed the parts that didn't work and added accounts and an admin page.

**[See the original freshman version](https://github.com/azizbekbakyev27-code/Homemate/tree/eb69f16)**

## Then and now

| | Freshman year | After reopening it |
|---|---|---|
| **Home page** | Design with photos and videos | Same design, with layout fixes for phones |
| **Browse** | A table with example rows | Real listings with search and a type filter |
| **Add** | Showed the form's values back, saved nothing | Saves listings with photos and a video |
| **Help Center** | Only the form design | Saves messages for the admin |
| **Accounts and admin** | None | Sign-up, editing your own listings, admin page |

The original version accepts any uploaded file without checking it, so please don't put that one online.

## Run it

You need [XAMPP](https://www.apachefriends.org/) with PHP 8.1 or newer.

1. Put the project in `C:\xampp\htdocs\homemate`.
2. Start Apache in the XAMPP Control Panel.
3. Open http://localhost/homemate/.

The SQLite database is created automatically. To use the admin page (`admin.php`), first set a password in a terminal inside the project folder:

```
C:\xampp\php\php.exe set-admin-password.php
```

## Status

This is a finished student project, and I don't plan to develop it further.
