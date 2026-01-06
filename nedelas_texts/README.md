# Weekly Message App (PHP + MySQL) — lazyu.com / lazdu@lazdu.com

Šī ir vienkārša, eleganta web lapa īsa (A4 formāta sajūtas) ziņojuma ierakstīšanai un saglabāšanai,
plus admin panelis (CRUD) un CRON skripts atgādinājumiem/brīdinājumiem.

## Funkcionalitāte
- **Front lapa**: Autors + Datums (automātiski) + Nedēļa (2 cipari) + A4 stila ziņojuma lauks, saglabā MySQL.
- **Admin**: autori (CRUD), ziņojumi (CRUD), statistika, iestatījumi (nedēļas atgādinājumu diena/stunda, brīdinājumi).
- **E-pasti**:
  - Katram autoram jābūt **1 ziņojumam katru nedēļu**.
  - Ja par **tekošo nedēļu** nav ierakstīts, **brīdinājumi sākas tikai nākamajā nedēļā** (t.i., brīdinām tikai par nedēļām, kas jau ir pagājušas).
  - Ja ir vairākas neuzrakstītas nedēļas, **katrai nedēļai tiek sūtīts atsevišķs brīdinājums katru dienu**, līdz ziņojums ir ierakstīts.
  - E-pastā ir **links uz lapu**, kas automātiski atver konkrēto nedēļu.

## Hostinger SMTP (vajadzīgs sūtīšanai)
Hostinger dokumentācijā par SMTP ir norādīts:
- SMTP host: `smtp.hostinger.com`
- Ports: **465 (SSL)** vai **587 (TLS/STARTTLS)**.
Sk. Hostinger atbalsta rakstus: “Set Up Hostinger Email…” un konfigurācijas detaļas. 

## Uzstādīšana (Hostinger shared hosting)
1) **Izveido MySQL datubāzi** Hostinger hPanel.
2) Importē `mysql/schema.sql`.
3) Nokopē `php/config.sample.php` uz `php/config.php` un aizpildi DB + SMTP + BASE_URL.
4) Upload visu projektu uz `public_html/` (lai `index.php` ir saknē).
5) Pārbaudi:
   - `https://tavs-domens.lv/` (front)
   - `https://tavs-domens.lv/admin/login.php` (admin)

## Cron (OBLIGĀTI, lai strādā e-pasti)
Ieteikums: palaist 1x dienā (piem., 09:05).
- Komanda: `php -q /home/USERNAME/domains/tavs-domens.lv/public_html/php/cron/dispatch.php`
Ceļš Hostingerā atšķiras — paņem precīzo path no hPanel.

Skripts pats:
- nosūta **nedēļas atgādinājumu** tajā dienā un stundā, ko iestati Admin → Settings
- nosūta **dienas brīdinājumus** par pagājušajām neuzrakstītajām nedēļām

## Admin pieslēgums
- Default:
  - user: `admin`
  - password: `ChangeMe123!`
Maini `ADMIN_PASSWORD_HASH` failā `php/config.php`.

## Drošība
- Admin ir ar session login.
- Ir CSRF token front un admin formām.
- Links no e-pasta izmanto tokenu ar derīguma termiņu.



## Mēneša SQL backup uz e-pastu
- Admin → Settings vari ieslēgt **mēneša** SQL rezerves kopijas nosūtīšanu uz `lazdu@lazdu.com` (vai citu adresi).
- Backup tiek sūtīts no cron skripta `php/cron/dispatch.php`.
