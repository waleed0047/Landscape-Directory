# Ocala Landscape Directory (native PHP, flat-file JSON)

Requirements: PHP 7.4+ (8.x fine), Apache with mod_rewrite and `AllowOverride All` (the included .htaccess does routing and protects data/).
No database, no Composer, no build step.

## Install
1. Upload everything to your hosting (root or a sub-folder - both work).
2. Make `data/` and `uploads/` writable by PHP (usually chmod 755/775).
3. Open `/admin/` IMMEDIATELY and create the admin account (first visitor creates it).
4. Admin -> General Settings: set Website URL, email, phone.
5. Admin -> Map Settings -> "Find missing coordinates": looks addresses up on OpenStreetMap, you review and apply.
6. Visit `/data/businesses.json` in a browser: it must show 403. If not, your server ignores .htaccess (see nginx below).

## nginx
    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ ^/(data|core|templates)/ { deny all; }
    location ^~ /uploads/ { location ~ \.php$ { deny all; } }
    location ~ \.php$ { include fastcgi_params; fastcgi_pass <php-fpm>; fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name; }

## Data rules
Business records carry a verification status (verified / partial / unverified) and a "sources" note. Coordinates are never guessed; they are empty until geocoded and reviewed.

## SEO notes
- Set the Website URL in Admin -> General Settings before launch (canonicals, sitemap, schema use it).
- Service pages: /services/<slug>/ (intro + FAQs editable in Admin -> Categories). Pages with no businesses are noindex.
- Business profiles with too little real data are automatically noindex and left out of sitemap.xml until completed.
- Blog categories: /blog/category/<slug>/. Old ?cat= URLs 301-redirect.
- On the live site, enable the HTTPS / www redirect lines at the bottom of .htaccess.
- Uploads create WebP copies automatically when PHP has the GD extension.
- style.min.css / app.min.js are used only when newer than the source files; re-minify or delete them after editing the sources.
