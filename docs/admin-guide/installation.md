# Installation

## Document root

The document root is the folder the web server shows to visitors. Only the folder `public/` of the app belongs
there. The other folders hold the code, the logs and, in `shared/`, the passwords and keys.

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

**Check it.** Open the address of the app folder followed by `/composer.json`, such as
`https://buurtpreventie.example.org/composer.json` or `https://example.org/buurtpreventie/composer.json`. You must
see an error page (403 or 404), never the content of the file. If you see the file, anyone can read the passwords in
`shared/`: take the app offline and choose option 1.
