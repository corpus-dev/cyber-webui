# Cyber Box Web UI

Веб-інтерфейс для керування засобами CDSS (Corps DDOS Servers Script) на Linux-пристрої.

Web UI for managing CDSS (Corps DDOS Servers Script) tools on a Linux device.

---

## Можливості / Features

- **Запуск/зупинка** інструментів: mhddos, distress, x100
- **Autotune** — автоматичне підлаштування concurrency distress під навантаження системи
- **Розклад** — cron-подібний розклад для автоматичного запуску/зупинки
- **Автозапуск** — автоматичний запуск демонів при старті системи
- **Моніторинг** — CPU, RAM, температура, network traffic (vnstat)
- **Wi-Fi** — SSID та TX power
- **Синхронізація часу** — NTP
- **Upload cap** — вимірювання та обмеження пропускної здатності
- **Оновлення** — self-update через git pull
- **Темна/світла тема**
- **Двомовний UI** — українська / english

---

## Налаштування nginx

### Варіант A: Використання конфігу з репозиторію (рекомендовано)

```bash
# Видалити попередній конфіг itarmybox-webui (якщо є)
sudo rm -f /etc/nginx/sites-enabled/itarmybox-webui
sudo rm -f /etc/nginx/sites-available/itarmybox-webui

# Встановити новий конфіг
sudo cp /var/www/html/cyberbox-webui/nginx.conf /etc/nginx/sites-available/cyberbox-webui
sudo ln -sf /etc/nginx/sites-available/cyberbox-webui /etc/nginx/sites-enabled/

# Якщо попередній default конфіг використовував старий шлях — видалити
if grep -q 'itarmybox-webui\|adss' /etc/nginx/sites-enabled/default 2>/dev/null; then
    sudo rm -f /etc/nginx/sites-enabled/default
fi

# Перевірити та перезавантажити
sudo nginx -t && sudo systemctl reload nginx
```

### Варіант B: Ручне редагування існуючого конфігу

Відредагуйте файл `/etc/nginx/sites-enabled/default` (або ваш основний сайт):

```nginx
server {
    listen 80 default_server;
    listen [::]:80 default_server;
    server_name cyberbox.local;

    root /var/www/html/cyberbox-webui;
    index index.php index.html;

    # Каптивні портали (опціонально)
    location = /generate_204 { return 302 /; }
    location = /hotspot-detect.html { return 302 /; }
    location = /connecttest.txt { return 302 /; }

    # Редірект зі старої назви (для сумісності)
    location = /itarmybox-webui { return 301 /; }
    location ^~ /itarmybox-webui/ { return 301 /; }

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_read_timeout 180s;
        fastcgi_send_timeout 180s;
    }
}
```

### Що потрібно змінити при міграції з itarmybox-webui

| Параметр | Старе значення | Нове значення |
|----------|---------------|---------------|
| `root` | `/var/www/html/itarmybox-webui` | `/var/www/html/cyberbox-webui` |
| `server_name` | `itarmybox.local` | `cyberbox.local` |
| редірект | `/itarmybox-webui → /` | `/cyberbox-webui → /` |
| `fastcgi_pass` | `unix:/run/php/php8.3-fpm.sock` (або 8.2) | `unix:/run/php/php8.4-fpm.sock` |

Після змін:
```bash
sudo nginx -t && sudo systemctl reload nginx
```

---

## Встановлення / Installation

### Для нових користувачів / Fresh install

```bash
# Clone the repository
git clone https://github.com/corpus-dev/cyber-webui.git /var/www/html/cyberbox-webui

# Install root helper and systemd units (створює symlinks на /opt/cybercorps/services/*.service)
cd /var/www/html/cyberbox-webui
sudo bash systemd/install-root-helper.sh

# Enable and start services
sudo systemctl enable --now cyberbox-root-helper.socket
sudo systemctl enable --now cyberbox-distress-autotune.timer
sudo systemctl enable --now cyberbox-distress-bps-collector.timer
sudo systemctl enable --now cyberbox-system-health.timer
sudo systemctl enable cyberbox-wifi-txpower.service

# Запустити update.sh — встановить CDSS, створить service-файли, налаштує nginx
sudo bash update.sh
```

### Міграція з itarmybox-webui (ADSS)

Якщо у вас встановлено попередню версію (`itarmybox-webui`), виконайте скрипт одноразової міграції:

```bash
sudo bash /var/www/html/cyberbox-webui/scripts/migrate_from_itarmybox.sh
```

Скрипт виконує:
1. Зупиняє та видаляє старі сервіси `itarmybox-*`, зламані симлінги
2. Резервне копіювання старих даних у `/tmp/`
3. Копіює state-файли та EnvironmentFile, виправляє `source=adss` → `source=cyberbox`
4. Клонує/оновлює cyber-webui
5. Встановлює CDSS (якщо ще не встановлено)
6. Копіює коректні service-файли з `services_example/`, створює `x100.service`
7. Встановлює нові systemd-одиниці, симлінки сервісів, оновлює nginx
8. Запускає `cdss` для генерації ExecStart з параметрами

> ⚠️  Це одноразова міграція. Після її виконання повернення до ADSS неможливе.

> **Примітка:** Ключ `itArmyUserId` у конфігурації x100 — це формат стороннього Docker-образу x100, не CDSS. Залишається без змін.

### Після міграції: меню доступне, але не виконуються дії

Якщо після міграції меню завантажується, але кнопки (Старт/Стоп, повзунок потужності) не працюють — найімовірніше, файли CDSS-сервісів у `/opt/cybercorps/services/` порожні (0 байт). Старий скрипт міграції міг скопіювати порожні шаблони з `/opt/itarmy/services/`.

**Виправлення:**

```bash
# 1. Скопіювати шаблони сервісів
sudo cp /var/www/html/cyberbox-webui/services_example/distress.service /opt/cybercorps/services/distress.service
sudo cp /var/www/html/cyberbox-webui/services_example/mhddos.service /opt/cybercorps/services/mhddos.service
sudo cp /var/www/html/cyberbox-webui/services_example/x100.service /opt/cybercorps/services/x100.service

# 2. Виправити source=adss на source=cyberbox у всіх файлах
sudo sed -i 's/source=adss/source=cyberbox/g' /opt/cybercorps/services/EnvironmentFile
sudo sed -i 's/--source adss/--source cyberbox/g' /opt/cybercorps/services/mhddos.service
sudo sed -i 's/--source adss/--source cyberbox/g' /opt/cybercorps/services/distress.service

# 3. Оновити симлінки та перезавантажити systemd
sudo ln -sf /opt/cybercorps/services/mhddos.service /etc/systemd/system/mhddos.service
sudo ln -sf /opt/cybercorps/services/distress.service /etc/systemd/system/distress.service
sudo ln -sf /opt/cybercorps/services/x100.service /etc/systemd/system/x100.service
sudo systemctl daemon-reload

# 4. Видалити старі зламані симлінки itarmybox
sudo find /etc/systemd/system -xtype l -delete
sudo find /etc/systemd/system -name 'itarmybox-*' -delete
sudo systemctl daemon-reload

# 5. Запустити CDSS для генерації ExecStart з параметрами
sudo /opt/cybercorps/bin/cdss
```

> **Примітка:** Якщо файли сервісів порожні, `systemctl cat mhddos` нічого не покаже, а root helper не зможе прочитати `ExecStart=`. Після виправлення всі дії WebUI стануть працездатними.

---

## Тестування / Testing

```bash
# Запустити всі тести
php tests/distress_bps_collect_harness.php
php tests/distress_settings_harness.php
php tests/start_flow_harness.php
php tests/environment_file_helpers_test.php
php tests/wifi_test.php
php tests/distress_autotune_harness.php
```

Або одним рядком:
```bash
for t in tests/*.php; do php "$t" || exit 1; done
```

---

## Архітектура / Architecture

```
┌─────────────────────────────────────────────────┐
│                   nginx + php-fpm                │
│  index.html, tool.php, status.php, settings.php  │
└──────────────────────┬──────────────────────────┘
                       │
                 Unix Socket
            /run/cyberbox-root-helper.sock
                       │
┌──────────────────────▼──────────────────────────┐
│              root_helper.php                     │
│     (runs as root via systemd socket activation) │
│     dispatches: system, wifi, distress_autotune, │
│     traffic_limit, vnstat, time_sync, webui      │
└──────────────────────┬──────────────────────────┘
                       │
        ┌──────────────┼──────────────┐
        ▼              ▼              ▼
   systemd         /opt/cybercorps/   flat files
   (start/stop     (EnvironmentFile,  (var/state/*.json,
    timers,         x100 config)       var/log/*.log)
    socket units)
```

---

## Технічний стек / Tech Stack

| Компонент | Деталі |
|-----------|--------|
| **Мова** | PHP 8.3+ (strict_types) |
| **Фреймворк** | Відсутній — чистий процедурний PHP |
| **Frontend** | Vanilla JS, один HTML, JSON-вбудовані переклади |
| **Сервер** | nginx + php-fpm (socket) |
| **База даних** | Немає — плоскі файли |
| **IPC** | Unix socket (www-data ↔ root) |
| **Керування демонами** | systemd (service, timer, socket units) |
| **Ліцензія** | GPLv3 |

---

## Файлова структура / File structure

```
├── config/config.php              # Налаштування демонів
├── lib/                           # PHP helpers
│   ├── root_helper_client.php     # Клієнт Unix socket
│   ├── tool_distress_helpers.php  # Парсинг/валідація distress
│   ├── tool_mhddos_helpers.php    # Парсинг/валідація mhddos
│   ├── tool_x100_helpers.php      # Парсинг/валідація x100
│   ├── environment_file_helpers.php # Робота з EnvironmentFile
│   ├── execstart_helpers.php      # Парсинг ExecStart=
│   ├── start_helpers.php          # Запуск демонів
│   ├── schedule_helpers.php       # Розклад
│   └── ...
├── root_helper/                   # Діспетчери root_helper
│   ├── dispatch.php
│   ├── system.php
│   ├── wifi.php
│   ├── distress_autotune.php
│   ├── traffic_limit.php
│   └── ...
├── systemd/                       # systemd unit files
│   ├── cyberbox-root-helper.socket
│   ├── cyberbox-root-helper@.service
│   ├── cyberbox-distress-autotune.{service,timer}
│   ├── cyberbox-distress-bps-collector.{service,timer}
│   ├── cyberbox-system-health.{service,timer}
│   ├── cyberbox-wifi-txpower.service
│   └── install-root-helper.sh
├── services_example/              # Приклади service-файлів
├── tests/                         # Тести
└── var/                           # Runtime data
    ├── state/
    └── log/
```

---

## FAQ / Поширені питання

**Чому `itArmyUserId` досі в коді?**
Це ключ конфігурації Docker-образу x100 — стороннього інструменту, який не є частиною ADSS. CDSS його не змінює.

**Як скинути всі налаштування?**
Сторінка Settings → Reset defaults, або вручну: `sudo rm -rf /var/www/html/cyberbox-webui/var/state/*`

**Як оновитися?**
Сторінка Update, `sudo bash update.sh` або `cd /var/www/html/cyberbox-webui && sudo git pull`.  
`update.sh` автоматично перевіряє наявність CDSS та встановлює його за потреби.

**CDSS не встановлено. Що робити?**
`update.sh` встановлює CDSS автоматично. Якщо він не запускався — виконайте:
```bash
curl -sL https://raw.githubusercontent.com/corpus-dev/CDSS/main/install.sh | sudo bash -s
```

---

## Ліцензія / License

GPLv3
