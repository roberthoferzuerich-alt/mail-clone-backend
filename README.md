# Mail Clone Backend - Laravel REST API

![Laravel](https://img.shields.io/badge/Laravel-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-777BB4?style=for-the-badge&logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-4479A1?style=for-the-badge&logo=mysql&logoColor=white)
![Laragon](https://img.shields.io/badge/Laragon-007ACC?style=for-the-badge&logo=laragon&logoColor=white)

**mail-clone-backend** ist ein leistungsstarkes PHP REST API Backend auf Basis von Laravel 11. Es bildet die serverseitige Schnittstelle für das **Mail Clone** Ökosystem. Das Backend ermöglicht die Verwaltung mehrerer E-Mail-Konten, die automatische IMAP-Synchronisation mit externen Mailservern, den dynamischen SMTP-Mailversand inklusive Dateianhängen sowie eine effiziente Benutzerverwaltung mit Laravel Sanctum.

---

## 📑 Inhaltsverzeichnis

- [Features](#-features)
- [Architektur & Tech Stack](#-architektur--tech-stack)
- [API-Endpunkte](#-api-endpunkte)
- [Voraussetzungen](#-voraussetzungen)
- [Installation & Einrichtung](#-installation--einrichtung)
- [Konfiguration & Umgebung (.env)](#-konfiguration--umgebung-env)
- [IMAP & SMTP Funktionalität](#-imap--smtp-funktionalität)
- [Deployment & Skripte](#-deployment--skripte)
- [Lizenz](#-lizenz)

---

## ✨ Features

- 🔑 **API-Token Authentifizierung**: Sicheres Login/Logout-System basierend auf Laravel Sanctum.
- 📬 **Echtzeit IMAP-Synchronisation**: Anbindung externer E-Mail-Provider (z. B. Gmail, Outlook, eigene Mailserver) via IMAP-Protokoll (webklex/laravel-imap).
- 📤 **Dynamischer SMTP-Mailversand**: Flexible Neukonfiguration des Laravel-Mail-Managers zur Laufzeit für jedes individuelle Mail-Konto inklusive Unterstützung für Dateianhänge.
- 🗂 **Multi-Account Verwaltung**: Benutzer können beliebig viele E-Mail-Konten (IMAP/SMTP Zugangsdaten) speichern und verwalten.
- 📥 **Ordner- & E-Mail-Verwaltung**:
  - Filterung nach Ordnern (*inbox*, *sent*, *drafts*, *trash*, *spam*, *archive*).
  - Verschieben von E-Mails zwischen Ordnern.
  - Markieren als gelesen/ungelesen.
  - Server-seitige Volltextsuche über Betreff, Absender und Inhalt.
- 📎 **Anhang-Management**: Sicheres Speichern und Verwalten von E-Mail-Dateianhängen auf dem Server.

---

## 🛠 Architektur & Tech Stack

- **Framework**: [Laravel 11.x](https://laravel.com/)
- **Sprache**: PHP 8.2+
- **Datenbank**: MySQL / MariaDB (via Laragon / Docker)
- **Authentifizierung**: Laravel Sanctum
- **IMAP Integration**: webklex/laravel-imap
- **Mail-Manager**: Laravel Mail (Illuminate\Support\Facades\Mail)
- **Webserver-Umgebung**: Nginx / Apache (Laragon / Raspberry Pi)

---

## 🔌 API-Endpunkte

### 🔑 Authentifizierung
| Methode | Endpunkt | Beschreibung |
| :--- | :--- | :--- |
| POST | /api/login | Benutzeranmeldung & Erstellung des Bearer-Tokens |
| POST | /api/logout | Abmeldung & Token-Widerruf (geschützt) |
| GET | /api/user | Aktuelles Benutzerprofil abrufen (geschützt) |

### ✉️ E-Mail-Konten (/api/mail-accounts)
| Methode | Endpunkt | Beschreibung |
| :--- | :--- | :--- |
| GET | /api/mail-accounts | Alle Mail-Konten des Benutzers abrufen |
| POST | /api/mail-accounts | Neues IMAP/SMTP Mail-Konto anlegen |
| PUT | /api/mail-accounts/{id} | Mail-Kontokonfiguration aktualisieren |

### 📧 E-Mail-Operationen (/api/emails)
| Methode | Endpunkt | Beschreibung |
| :--- | :--- | :--- |
| GET | /api/emails | E-Mails abrufen (Filter: ccount_id, older, search) |
| POST | /api/emails | Neue E-Mail verfassen & via SMTP versenden |
| DELETE | /api/emails/{id} | E-Mail löschen |
| PATCH | /api/emails/{id}/move | E-Mail in anderen Ordner verschieben |
| PATCH | /api/emails/{id}/read | E-Mail als gelesen markieren |
| GET | /api/emails/unread-count | Anzahl ungelesener Mails pro Ordner |

### 🔄 IMAP-Synchronisation
| Methode | Endpunkt | Beschreibung |
| :--- | :--- | :--- |
| GET | /api/imap/sync?account_id={id} | Neue E-Mails vom IMAP-Server abrufen & importieren |

---

## 📋 Voraussetzungen

- **PHP**: >= 8.2 (mit geschalteten Erweiterungen: pdo_mysql, openssl, mbstring, imap, curl)
- **Composer**: Dependency Manager für PHP
- **Datenbank**: MySQL oder MariaDB (z. B. via [Laragon](https://laragon.org/))
- **Webserver**: Nginx oder Apache

---

## 🚀 Installation & Einrichtung

1. **Repository / Verzeichnis öffnen**:
   `ash
   cd C:\laragon\www\mail-clone-backend
   `

2. **Composer-Abhängigkeiten installieren**:
   `ash
   composer install
   `

3. **Umgebungsdatei konfigurieren**:
   `ash
   cp .env.example .env
   php artisan key:generate
   `

4. **Datenbank-Migrationen ausführen**:
   `ash
   php artisan migrate
   `

5. **Storage-Verknüpfung erstellen** (für E-Mail-Anhänge):
   `ash
   php artisan storage:link
   `

6. **Entwicklungsserver starten**:
   `ash
   php artisan serve
   `
   *Alternativ kann das Projekt direkt über Laragon unter http://mail-clone-backend.test aufgerufen werden.*

---

## ⚙️ Konfiguration & Umgebung (.env)

Stellen Sie sicher, dass Ihre .env-Datei korrekt für Ihre MySQL-Datenbank eingerichtet ist:

`env
APP_NAME=Laravel
APP_ENV=local
APP_KEY=base64:...
APP_DEBUG=true
APP_URL=https://rhz.internet-box.ch:8444

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=mail_clone
DB_USERNAME=root
DB_PASSWORD=
`

---

## 🛠 Deployment & Utility-Skripte

Das Repository enthält mehrere Automatisierungsskripte für Updates und Setup:

- setup_pi.sh: Bash-Skript für automatisiertes Setup auf einem Raspberry Pi.
- update_api.py: Python-Skript zur Aktualisierung von API-Routen.
- update_api_accounts.py: Skript zur Aktualisierung der Mail-Konto-Schnittstelle.
- update_api_imap.py: Skript zur Optimierung des IMAP-Syncs.
- update_smtp.py: Skript zur Dynamisierung des SMTP-Mailversands.

---

## 📄 Lizenz

Dieses Projekt ist unter der MIT-Lizenz veröffentlicht.
