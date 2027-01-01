# Installation

## HTTPS

The app works over HTTPS only: it refuses a request over plain `http://`, and on Apache and LiteSpeed it
sends a browser that opens such an address on to HTTPS. Set up a certificate for the address
of the app before you install it; most hosting panels offer a free one.

## PHP version

The app needs PHP 8.4.29, 8.5.14 or 8.6.1, a later release of the same line, or a later line. On an earlier release the
app does not work, and the error log of the hosting names the version to install. Choose the PHP version in the hosting
panel. If the panel shows only the first two numbers, such as 8.5, ask the host which release that is.

**Check it.** Open the address of the app followed by `/api/v1/health`, such as
`https://buurtpreventie.example.org/api/v1/health`. You must see `{"status":"ok"}`.

## How the hosting runs PHP

PHP must run as PHP-FPM or on LiteSpeed. Only then does the app send its answer first and do the slow work after it,
such as sending a mail. On other hosting people wait for that work, and the time an answer takes can show a stranger
whether an email address belongs to a member.

**Check it.** Make a file `sapi.php` in the folder `public/` with this line:

```php
<?php echo PHP_SAPI;
```

Open the address of the app followed by `/sapi.php`. You must see `fpm-fcgi` or `litespeed`. Remove the file afterwards.
With any other answer, such as `cgi-fcgi` or `apache2handler`, choose PHP-FPM in the hosting panel or ask the host for it.

## Production mode

An installation runs in production mode, `APP_ENV=prod`. A release has this set in its file `.env`. When you install the
app from a copy of the repository instead, add this line to `.env.local`:

```text
APP_ENV=prod
```

Never put another value there on a server. The other modes are for developers: they show the inside of the app in an error
page and answer over plain `http://`.

**Check it.** Open an address of the app that does not exist, such as `https://buurtpreventie.example.org/nothing-here`.
You must see a short error page, without a list of files and lines of code.

## Document root

The document root is the folder the web server shows to visitors. Only the folder `public/` of the app belongs
there. The other folders hold the code and the logs, and the file `.env.local` holds the passwords and keys.

Choose the first option your hosting allows:

1. **A subdomain with `public/` as its document root.** Create a subdomain, such as `buurtpreventie.example.org`,
   and set its document root to the folder `public/` inside the app folder. Most hosting panels ask for the document
   root when you create a subdomain, or let you change it later. This works on every web server.
2. **The app folder inside the web folder.** Use this only when the hosting does not let you choose the document
   root. The file `.htaccess` in the app folder then sends every request into `public/`, so nothing else is shown and
   the app answers at the address of its folder, such as `https://example.org/buurtpreventie/`. This works on Apache
   and LiteSpeed only: nginx ignores `.htaccess`, so on nginx ask the host to set the document root.

**Next to other software.** When the app sits in a folder of a domain that runs other software as well, such as
`https://example.org/buurtpreventie` next to a WordPress site, the browser sends the app's login cookies to that
software too, and a script that slips into it can act as a member who is logged in to the app. Keep the other
software up to date, or give the app a subdomain of its own: there it shares nothing with the rest of the domain.

**In the same hosting account.** Other software in the same hosting account, such as the association's website, can
read every file of the app, the passwords in `.env.local` included: the hosting runs both as the same user. A leak in that
software then reaches the app too, also on a subdomain of its own. The app cannot prevent this; only the hosting can.
Choose the first option your hosting allows:

1. **A hosting account of its own for the app.** Some hosting panels give each site its own user, which is enough as
   well. The other software then cannot read the files of the app.
2. **`open_basedir` for each site.** Set it in the hosting panel, so the PHP of the other site opens no files outside
   its own folder. Ask the host to also turn off the PHP functions that run commands, such as `exec`, because those
   get around `open_basedir`.
3. **Keep the other software up to date.** This is the least protection: a leak that nobody has fixed yet still
   reaches the app.

**Check it.** Open the address of the app folder followed by `/composer.json`, such as
`https://buurtpreventie.example.org/composer.json` or `https://example.org/buurtpreventie/composer.json`. You must
see an error page (403 or 404), never the content of the file. If you see the file, anyone can read the passwords in
`.env.local`: take the app offline and give it a subdomain with `public/` as its document root.

## Web server

On Apache and LiteSpeed the app brings its own rules, in files named `.htaccess`. nginx ignores those files: ask the
host to add the rules under [nginx](../operations.md#nginx). They protect the app against scripts from outside, make it
load faster and let a phone get a new version at once. Without them the app still opens, so nothing tells you that they
are missing.

**Check it**, on every web server. Run these two commands with the address of your app:

```sh
curl -s --compressed -o /dev/null -D - https://buurtpreventie.example.org/app/
curl -s --compressed -o /dev/null -D - https://buurtpreventie.example.org/app/app.css
```

Both answers must have the lines `content-security-policy`, `cache-control: no-cache` and `content-encoding`, in
capitals or not. What to do when a line is missing:

- **On Apache or LiteSpeed:** ask the host to turn on `mod_headers` and `mod_deflate`.
- **On nginx:** ask the host to add the rules.
- **Only in the second answer:** the host has nginx in front of Apache, and nginx sends the files itself. Ask the host to
  leave the files under `/app/` to Apache, or to add the rules to nginx.
- **The host changes nothing:** choose hosting with Apache or LiteSpeed. Without `content-security-policy` the app lacks
  a part of its protection.
