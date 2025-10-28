# ✨ Zabbix PHP Agentless Monitor

[![Language](https://img.shields.io/badge/language-PHP-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Zabbix Version](https://img.shields.io/badge/Zabbix-7.2+-darkblue.svg)](https://www.zabbix.com/)

Monitor your Linux servers with Zabbix without installing an agent! This lightweight solution uses a single PHP script and the Zabbix HTTP agent, making it ideal for shared hosting, restricted environments, or any situation where simplicity is key.

---

<p align="center">
  <strong><a href="#-english-version">English</a></strong> | <strong><a href="#-polska-wersja">Polski</a></strong>
</p>

---

## 🇬🇧 English Version

### Overview

This project provides a simple and effective way to monitor basic server metrics using a PHP script that exposes data via a web server. Zabbix then collects this data using its built-in HTTP agent, eliminating the need for the Zabbix agent on the monitored host.

### How It Works

The monitoring process is straightforward:

1.  **Zabbix Server** sends an HTTP GET request to the PHP script on your web server.
2.  The **`zabbix_monitor.php` script** gathers system information (from `/proc` and PHP functions).
3.  The script returns the collected data as a **JSON object**.
4.  Zabbix parses the JSON and stores the metrics.

```
+---------------+   1. HTTP GET Request    +--------------------+   2. Reads System Info   +------------------+
| Zabbix Server | ---------------------> | zabbix_monitor.php | ---------------------> | Linux (/proc/*)  |
+---------------+ <--------------------- |   (on Web Server)  | <--------------------- +------------------+
                  3. Returns JSON Data   +--------------------+
```

### Features

The script collects the following metrics:

| Category | Metric | Description |
|---|---|---|
| **System** | Hostname | Server hostname |
| | OS | Operating system type and release |
| | Uptime | System uptime in seconds |
| | PHP Version | The version of PHP running the script |
| **CPU** | Load Average (1m) | CPU load average over the last minute |
| | Load Average (5m) | CPU load average over the last 5 minutes |
| | Load Average (15m)| CPU load average over the last 15 minutes |
| **Memory** | Total | Total physical memory |
| | Free | Unused memory |
| | Available | Memory available for new applications |
| **Disk** | Total Space | Total disk space for the specified path |
| | Free Space | Free disk space for the specified path |
| | Used Space | Used disk space for the specified path |
| | Usage (%) | Disk usage percentage |

### Requirements

*   Zabbix Server (template is for version 7.2, but should work with older versions supporting HTTP agent).
*   A web server with PHP (e.g., Apache, Nginx).
*   The monitored host must be a **Linux-based system** to allow access to `/proc/uptime` and `/proc/meminfo`.

### Setup Guide

#### 1. Deploy the PHP Script

a. Copy `zabbix_monitor.php` to a web-accessible directory on the server you want to monitor.

b. **Set a secure token** inside the script (line 7):
```php
$secretToken = 'YOUR_STRONG_SECRET_TOKEN_HERE';
```
Use a long, random string.

c. Test the script. It defaults to checking the disk partition where the script is located to avoid `openbasedir` issues.
```bash
# Test with default disk path (.)
curl "http://your-server.com/zabbix_monitor.php?token=YOUR_TOKEN"

# Test monitoring the root filesystem (/)
curl "http://your-server.com/zabbix_monitor.php?token=YOUR_TOKEN&disk_path=/"
```

#### 2. Import the Zabbix Template

a. In the Zabbix UI, go to `Data collection` → `Templates`.
b. Click `Import` and select the `template_php_agentless.yaml` file.
c. Keep the default import options and click `Import`.

#### 3. Configure the Host in Zabbix

a. Create a new host or edit an existing one.
b. **Remove the default Zabbix Agent interface.** This method doesn't use it.
c. In the `Templates` tab, link the **PHP Agentless Monitoring** template.
d. In the `Macros` tab, configure the following:

| Macro | Value | Description |
|---|---|---|
| `{$MONITOR_URL_PATH}` | `/zabbix_monitor.php` | The path to your script. |
| `{$MONITOR_TOKEN}` | `YOUR_SECRET_TOKEN` | The token you set in the script. |
| `{$MONITOR_DISK_PATH}`| `.` | (Optional) The disk path to monitor. Defaults to `.` (script's directory). Use `/` for the root filesystem. |

e. **IMPORTANT:** Go to the host's `Items` list, find the `Get Server Metrics via PHP` master item, and update its **URL** to include the `disk_path` parameter:
   ```
   http://{HOST.CONN}{$MONITOR_URL_PATH}?token={$MONITOR_TOKEN}&disk_path={$MONITOR_DISK_PATH}
   ```

f. Ensure the host's address (DNS name or IP) is correctly set, as Zabbix uses it for the `{HOST.CONN}` macro.

### 🛡️ Security Best Practices

*   **Use a Strong Token:** Generate a long, random string.
*   **Use HTTPS:** Configure your Zabbix item to use `https://` to encrypt the data in transit.
*   **Restrict IP Access:** In your web server (Apache/Nginx), create a rule to only allow access to the script from your Zabbix server's IP address.
*   **Rename the Script:** Change `zabbix_monitor.php` to a random name to make it harder to find.

---

## 🇵🇱 Polska Wersja

### Przegląd

Ten projekt dostarcza prosty i efektywny sposób na monitorowanie podstawowych metryk serwera przy użyciu skryptu PHP, który udostępnia dane przez serwer WWW. Zabbix zbiera te dane za pomocą wbudowanego agenta HTTP, co eliminuje potrzebę instalacji agenta Zabbix na monitorowanym hoście.

### Jak to działa?

Proces monitorowania jest prosty:

1.  **Serwer Zabbix** wysyła żądanie HTTP GET do skryptu PHP na Twoim serwerze WWW.
2.  **Skrypt `zabbix_monitor.php`** zbiera informacje o systemie (z `/proc` i funkcji PHP).
3.  Skrypt zwraca zebrane dane jako **obiekt JSON**.
4.  Zabbix przetwarza dane JSON i zapisuje metryki.

```
+---------------+ 1. Żądanie HTTP GET    +--------------------+   2. Odczyt info o systemie   +------------------+
| Serwer Zabbix | ---------------------> | zabbix_monitor.php | ---------------------------> | Linux (/proc/*)  |
+---------------+ <--------------------- |  (na serwerze WWW) | <--------------------------- +------------------+
                  3. Zwrot danych JSON   +--------------------+
```

### Funkcjonalności

Skrypt zbiera następujące metryki:

| Kategoria | Metryka | Opis |
|---|---|---|
| **System** | Nazwa hosta | Nazwa hosta serwera |
| | System operacyjny | Typ i wydanie systemu operacyjnego |
| | Czas działania | Czas działania systemu w sekundach |
| | Wersja PHP | Wersja PHP, na której działa skrypt |
| **CPU** | Średnie obciążenie (1m) | Średnie obciążenie procesora w ciągu ostatniej minuty |
| | Średnie obciążenie (5m) | Średnie obciążenie procesora w ciągu ostatnich 5 minut |
| | Średnie obciążenie (15m)| Średnie obciążenie procesora w ciągu ostatnich 15 minut |
| **Pamięć** | Całkowita | Całkowita pamięć fizyczna |
| | Wolna | Nieużywana pamięć |
| | Dostępna | Pamięć dostępna dla nowych aplikacji |
| **Dysk** | Całkowita przestrzeń | Całkowita przestrzeń dyskowa dla podanej ścieżki |
| | Wolna przestrzeń | Wolna przestrzeń dyskowa dla podanej ścieżki |
| | Używana przestrzeń | Używana przestrzeń dyskowa dla podanej ścieżki |
| | Wykorzystanie (%) | Procentowe wykorzystanie dysku |

### Wymagania

*   Serwer Zabbix (szablon dla wersji 7.2, ale powinien działać ze starszymi wersjami wspierającymi agenta HTTP).
*   Serwer WWW z obsługą PHP (np. Apache, Nginx).
*   Monitorowany host musi być systemem **bazującym na Linuksie**, aby umożliwić dostęp do `/proc/uptime` i `/proc/meminfo`.

### Instrukcja Konfiguracji

#### 1. Wdróż skrypt PHP

a. Skopiuj plik `zabbix_monitor.php` do katalogu dostępnego przez serwer WWW na maszynie, którą chcesz monitorować.

b. **Ustaw bezpieczny token** wewnątrz skryptu (linia 7):
```php
$secretToken = 'TWOJ_SILNY_TOKEN_TUTAJ';
```
Użyj długiego, losowego ciągu znaków.

c. Przetestuj skrypt. Domyślnie sprawdza on partycję dysku, na której się znajduje, aby uniknąć problemów z `openbasedir`.
```bash
# Test z domyślną ścieżką dysku (.)
curl "http://twoj-serwer.com/zabbix_monitor.php?token=TWOJ_TOKEN"

# Test z monitorowaniem głównego systemu plików (/)
curl "http://twoj-serwer.com/zabbix_monitor.php?token=TWOJ_TOKEN&disk_path=/"
```

#### 2. Zaimportuj szablon Zabbix

a. W interfejsie Zabbix przejdź do `Data collection` → `Templates`.
b. Kliknij `Import` i wybierz plik `template_php_agentless.yaml`.
c. Zachowaj domyślne opcje importu i kliknij `Import`.

#### 3. Skonfiguruj hosta w Zabbix

a. Utwórz nowego hosta lub edytuj istniejącego.
b. **Usuń domyślny interfejs agenta Zabbix.** Ta metoda go nie używa.
c. W zakładce `Templates` podłącz szablon **PHP Agentless Monitoring**.
d. W zakładce `Macros` skonfiguruj następujące makra:

| Macro | Wartość | Opis |
|---|---|---|
| `{$MONITOR_URL_PATH}` | `/zabbix_monitor.php` | Ścieżka do Twojego skryptu. |
| `{$MONITOR_TOKEN}` | `TWOJ_TOKEN` | Token ustawiony w skrypcie. |
| `{$MONITOR_DISK_PATH}`| `.` | (Opcjonalne) Ścieżka dysku do monitorowania. Domyślnie `.` (katalog skryptu). Użyj `/` dla głównego systemu plików. |

e. **WAŻNE:** Przejdź do listy `Items` hosta, znajdź główny element `Get Server Metrics via PHP` i zaktualizuj jego **URL**, aby zawierał parametr `disk_path`:
   ```
   http://{HOST.CONN}{$MONITOR_URL_PATH}?token={$MONITOR_TOKEN}&disk_path={$MONITOR_DISK_PATH}
   ```

f. Upewnij się, że adres hosta (nazwa DNS lub IP) jest poprawnie ustawiony, ponieważ Zabbix używa go dla makra `{HOST.CONN}`.

### 🛡️ Dobre Praktyki Bezpieczeństwa

*   **Używaj silnego tokenu:** Wygeneruj długi, losowy ciąg znaków.
*   **Używaj HTTPS:** Skonfiguruj element w Zabbix, aby używał `https://` w celu szyfrowania danych w transporcie.
*   **Ogranicz dostęp po IP:** W konfiguracji serwera WWW (Apache/Nginx) utwórz regułę zezwalającą na dostęp do skryptu tylko z adresu IP Twojego serwera Zabbix.
*   **Zmień nazwę skryptu:** Zmień `zabbix_monitor.php` na losową nazwę, aby utrudnić jego znalezienie.
