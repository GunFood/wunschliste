# 🌸 Hochzeits-Wunschliste – Installationsanleitung

## Voraussetzungen
- Apache mit mod_rewrite und mod_headers
- PHP 8.0+ mit den Extensions: pdo_mysql, fileinfo
- MySQL 5.7+ oder MariaDB

---

## Schritt-für-Schritt Installation

### 1. Dateien hochladen
Lade alle Dateien in dein Web-Root hoch (z. B. `/var/www/html/wunschliste/`):
```
.htaccess
config.php
index.php
login.php
logout.php
admin.php
reserve.php
schema.sql
```

### 2. Datenbank anlegen
```sql
CREATE DATABASE wedding_wishlist CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'wl_user'@'localhost' IDENTIFIED BY 'sicheres_passwort';
GRANT ALL PRIVILEGES ON wedding_wishlist.* TO 'wl_user'@'localhost';
FLUSH PRIVILEGES;
```

Dann das Schema importieren:
```bash
mysql -u wl_user -p wedding_wishlist < schema.sql
```

### 3. config.php anpassen
Öffne `config.php` und trage ein:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'wedding_wishlist');
define('DB_USER', 'wl_user');
define('DB_PASS', 'sicheres_passwort');
define('SESSION_SECRET', 'langer-zufaelliger-string-hier');
```

### 4. Upload-Ordner anlegen & Rechte setzen
```bash
mkdir uploads
chmod 755 uploads
# Besitzer auf Apache-User setzen, z. B.:
chown www-data:www-data uploads
```

### 5. Apache konfigurieren
Stelle sicher dass `AllowOverride All` für das Verzeichnis aktiv ist:
```apache
<Directory /var/www/html/wunschliste>
    AllowOverride All
</Directory>
```

Danach: `sudo systemctl reload apache2`

---

## Erster Login

- URL: `https://deine-domain.de/wunschliste/login.php`
- Benutzername: `admin`
- **Passwort: `hochzeit2025`** ← SOFORT ÄNDERN unter Einstellungen!

---

## Funktionsübersicht

### Für euch (Admin)
- **Einträge**: Wünsche und Textblöcke anlegen, bearbeiten, löschen
- **Textblöcke**: Rich-Text-Formatierung (Fett, Kursiv, Überschriften, Listen etc.) als Kategorietrennungen
- **Reihenfolge**: per Drag & Drop sortieren
- **Headerbild**: euer Foto oben auf der Seite
- **Reservierungen** aufheben (falls jemand es sich anders überlegt)
- **Passwort** sicher ändern

### Für eure Gäste
- Liste ohne Login einsehen
- "Das schenke ich 🎁" – Wunsch reservieren mit optionaler Namenseingabe
- Reservierte Wünsche werden als vergeben angezeigt

---

## Sicherheitshinweise
- HTTPS ist dringend empfohlen (Let's Encrypt / Certbot)
- Passwort nach erstem Login sofort ändern
- `config.php` ist durch `.htaccess` vor direktem Abruf geschützt
- PHP-Dateien im `uploads/`-Ordner werden geblockt
- CSRF-Schutz auf allen Formularen aktiv
- Datenbankzugriff via PDO mit Prepared Statements

---

## Dateistruktur
```
wunschliste/
├── .htaccess          # Apache-Sicherheit
├── config.php         # Datenbank & Konfiguration
├── index.php          # Gäste-Ansicht
├── login.php          # Admin-Login
├── logout.php         # Logout
├── admin.php          # Admin-Panel
├── reserve.php        # Reservierungs-Handler
├── schema.sql         # Datenbank-Schema
├── README.md          # Diese Datei
└── uploads/           # Bilder (selbst anlegen!)
```
