# Gallery Voting WordPress Plugin

Ein professionelles WordPress Gallery Plugin mit Like/Love Voting System, Views und Download-Tracking speziell für Paint-by-Numbers Bilder.

![Version](https://img.shields.io/badge/version-1.0.0-blue.svg)
![WordPress](https://img.shields.io/badge/wordpress-5.0+-green.svg)
![License](https://img.shields.io/badge/license-GPL--2.0-red.svg)

## ✨ Features

### Frontend Features
- **📸 Responsive Gallery Grid**: Flexibles Grid-Layout mit konfigurierbaren Spalten (2-6 Spalten)
- **🎨 Masonry Layout**: Unterstützt verschiedene Bildformate (1:1, 9:16, 16:9, etc.)
- **👍 Like & Love System**: Benutzer können Bilder liken oder lieben (einmalig pro Bild)
- **👁️ View Tracking**: Automatisches Tracking von Bildaufrufen
- **⬇️ Download Tracking**: Misst wie oft Bilder heruntergeladen werden
- **🔒 Manipulationssicher**: Cookie + IP-Hash basiertes Tracking verhindert Mehrfachstimmen
- **🔍 Lightbox**: Bilder in voller Größe betrachten mit Download-Option
- **🎯 Filter**: Sortierung nach "Am meisten geliked", "geloved", "viewed", "downloaded"
- **🎨 Paint-by-Numbers Design**: Farbpaletten-Overlay für authentischen Look

### Backend Features
- **🖼️ Mediathek Integration**: Bilder direkt aus WordPress Mediathek auswählen
- **📝 Custom Post Type**: Eigene Galerien als separater Post Type
- **⚙️ Einfache Konfiguration**: Minimales Backend-Interface
- **🔄 Drag & Drop**: Bilder per Drag & Drop sortieren
- **📋 Shortcode Generator**: Automatische Shortcode-Generierung
- **📊 Statistiken**: Votes, Views und Downloads werden in Datenbank gespeichert

## 📦 Installation

### Methode 1: Upload via WordPress Admin
1. Laden Sie das Plugin als ZIP-Datei herunter
2. Gehen Sie zu `Plugins > Installieren > Plugin hochladen`
3. Wählen Sie die ZIP-Datei aus
4. Klicken Sie auf "Jetzt installieren"
5. Aktivieren Sie das Plugin

### Methode 2: Manueller Upload via FTP
1. Laden Sie das Plugin herunter und entpacken Sie es
2. Laden Sie den Ordner `gallery-voting-wordpress` nach `/wp-content/plugins/` hoch
3. Gehen Sie zu `Plugins` im WordPress Admin
4. Aktivieren Sie "Gallery Voting WordPress"

### Nach der Aktivierung
Das Plugin erstellt automatisch:
- Zwei neue Datenbanktabellen für Votes und Statistiken
- Einen neuen Custom Post Type "Galerien"
- Alle benötigten Permalinks

## 🚀 Verwendung

### 1. Galerie erstellen

1. Gehen Sie zu **Galerien > Neue hinzufügen**
2. Geben Sie einen Titel für die Galerie ein
3. Klicken Sie auf **"Bilder hinzufügen"**
4. Wählen Sie Bilder aus der Mediathek oder laden Sie neue hoch
5. Sortieren Sie die Bilder per Drag & Drop (optional)
6. Konfigurieren Sie das Layout:
   - **Layout**: Masonry (Responsive) oder Grid (Gleichmäßig)
   - **Spalten**: 2-6 Spalten
7. Klicken Sie auf **"Veröffentlichen"**

### 2. Galerie einbinden

Nach dem Veröffentlichen finden Sie den Shortcode in der rechten Sidebar:

#### Standard Shortcode
```
[gallery_voting id="123"]
```

#### Mit Filter
```
[gallery_voting id="123" filter="most_liked"]
```

#### Mit Custom Layout
```
[gallery_voting id="123" layout="masonry" columns="4"]
```

### 3. Shortcode Parameter

| Parameter | Werte | Beschreibung |
|-----------|-------|--------------|
| `id` | Zahl (erforderlich) | Die ID der Galerie |
| `filter` | `most_liked`, `most_loved`, `most_viewed`, `most_downloaded` | Sortierung nach Beliebtheit |
| `layout` | `masonry`, `grid` | Layout-Typ (überschreibt Galerie-Einstellung) |
| `columns` | `2`, `3`, `4`, `5`, `6` | Anzahl der Spalten (überschreibt Galerie-Einstellung) |

### 4. Beispiele

**Galerie mit 3 Spalten:**
```
[gallery_voting id="123" columns="3"]
```

**Am meisten gelikte Bilder zuerst:**
```
[gallery_voting id="123" filter="most_liked"]
```

**Kombination:**
```
[gallery_voting id="123" filter="most_loved" layout="grid" columns="4"]
```

## 🎨 Frontend Funktionen

### Interaktive Buttons

Jedes Bild in der Galerie hat folgende Buttons:

1. **👍 Like Button** (Orange)
   - Einmaliges Voting pro Bild
   - Zeigt aktuelle Anzahl der Likes
   - Cookie + IP-basierte Validierung

2. **❤️ Love Button** (Pink)
   - Einmaliges Voting pro Bild
   - Zeigt aktuelle Anzahl der Loves
   - Unabhängig vom Like Button

3. **👁️ View Button**
   - Öffnet Bild in Lightbox
   - Trackt jeden View
   - Zeigt Bild in voller Größe

4. **⬇️ Download Button**
   - Lädt Bild herunter
   - Trackt jeden Download
   - Verfügbar im Grid und in Lightbox

### Lightbox

Die Lightbox bietet:
- Vollbild-Ansicht der Bilder
- Download-Button
- Schließen mit ESC-Taste oder X-Button
- Click außerhalb zum Schließen
- Automatisches View-Tracking

## 🔧 Technische Details

### Datenbank-Tabellen

**wp_gvw_votes** - Speichert Likes und Loves
```sql
- id (bigint)
- image_id (bigint)
- gallery_id (bigint)
- vote_type (varchar) - 'like' oder 'love'
- user_hash (varchar) - SHA-256 Hash
- ip_address (varchar)
- voted_at (datetime)
```

**wp_gvw_stats** - Speichert Views und Downloads
```sql
- id (bigint)
- image_id (bigint)
- gallery_id (bigint)
- stat_type (varchar) - 'view' oder 'download'
- user_hash (varchar) - SHA-256 Hash
- ip_address (varchar)
- created_at (datetime)
```

### Anti-Manipulation

Das Plugin verwendet mehrere Mechanismen gegen Manipulation:

1. **User Hash**: SHA-256 Hash aus User-ID (bei angemeldeten Usern) oder IP + User Agent
2. **Cookies**: Lokales Tracking verhindert mehrfache Votes im Browser
3. **Nonce Verification**: WordPress Nonces für alle AJAX-Requests
4. **Database Constraints**: UNIQUE Key auf image_id + vote_type + user_hash

### AJAX Endpoints

- `gvw_vote` - Verarbeitet Like/Love Votes
- `gvw_track_view` - Trackt Bildaufrufe
- `gvw_track_download` - Trackt Downloads
- `gvw_get_stats` - Holt Statistiken für ein Bild

## 🎯 Responsive Design

Das Plugin ist vollständig responsive:

- **Desktop (>1200px)**: Bis zu 6 Spalten
- **Tablet (768px - 1200px)**: 2-4 Spalten
- **Mobile (<768px)**: 2 Spalten
- **Small Mobile (<480px)**: 1 Spalte

## 🔌 Entwickler-Informationen

### Hooks & Filters

```php
// Beispiel: Custom CSS hinzufügen
add_action('wp_enqueue_scripts', function() {
    if (is_singular('gvw_gallery')) {
        wp_enqueue_style('my-custom-gallery-css', 'path/to/css');
    }
}, 20);
```

### Datenbankzugriff

```php
// Statistiken für ein Bild abrufen
$stats = GVW_Database::get_image_stats($image_id);
// Returns: array('likes' => 10, 'loves' => 5, 'views' => 100, 'downloads' => 20)

// Vote Count abrufen
$like_count = GVW_Database::get_vote_count($image_id, 'like');

// Sortierte Bilder abrufen
$sorted = GVW_Database::get_sorted_images($gallery_id, 'most_liked', 10);
```

## 📝 Changelog

### Version 1.0.0
- Initial Release
- Gallery Custom Post Type
- Like/Love Voting System
- View & Download Tracking
- Masonry & Grid Layout
- Lightbox Funktionalität
- Shortcode System
- Anti-Manipulation Features
- Responsive Design

## 🛠️ Systemanforderungen

- WordPress 5.0 oder höher
- PHP 7.2 oder höher
- MySQL 5.6 oder höher
- Modernes Browser (Chrome, Firefox, Safari, Edge)

## 📄 Lizenz

Dieses Plugin ist unter der GPL v2 (oder später) lizenziert.

```
This program is free software; you can redistribute it and/or modify
it under the terms of the GNU General Public License as published by
the Free Software Foundation; either version 2 of the License, or
(at your option) any later version.
```

## 👨‍💻 Autor

**RaySumeragi**
- GitHub: [@RaySumeragi](https://github.com/RaySumeragi)

## 🐛 Bug Reports & Feature Requests

Bitte erstellen Sie ein Issue auf GitHub für:
- Bug Reports
- Feature Requests
- Verbesserungsvorschläge

## 💡 Support

Bei Fragen oder Problemen:
1. Überprüfen Sie die FAQ im Wiki
2. Suchen Sie in den Issues nach ähnlichen Problemen
3. Erstellen Sie ein neues Issue mit detaillierter Beschreibung

## 🙏 Danksagungen

- WordPress Community
- Masonry.js für das Grid-Layout
- Alle Contributor und Tester

---

**Hinweis**: Dies ist ein spezialisiertes Plugin für Paint-by-Numbers Galerien mit Voting-System. Für allgemeine WordPress Galerien gibt es möglicherweise besser geeignete Alternativen.
