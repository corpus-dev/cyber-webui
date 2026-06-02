# План міграції з ADSS на CDSS

## Огляд

Поточний проект — форк [itarmybox-webui](https://github.com/it-army-ua-scripts/itarmybox-webui), що взаємодіє з [ADSS](https://github.com/it-army-ua-scripts/ADSS) через systemd-сервіси, Unix-сокет root-helper, спільні файли стану та cron. Ціль — переключити взаємодію на [CDSS](https://github.com/corpus-dev/CDSS), змінивши шляхи, назви сервісів, файли конфігурації, брендування та логіку оновлення.

---

## Етап 1: Аналіз та інвентаризація

### 1.1 Мапа посилань на ADSS/IT-Army в коді

Знайти та занотувати всі згадки:

| Категорія | Файли | Приклади |
|-----------|-------|----------|
| GitHub URLs | `update.sh`, `lib/version.php` | `github.com/it-army-ua-scripts/itarmybox-webui` |
| Шляхи сокетів | `lib/root_helper_client.php` | `/run/itarmybox-root-helper.sock` |
| Шляхи стану | `root_helper/*.php`, `lib/*.php` | `/tmp/itarmybox-*`, `var/` |
| Таймери systemd | `systemd/*.timer`, `root_helper/distress_autotune.php` | `itarmybox-distress-autotune.*` |
| Константи | `root_helper/distress_autotune.php`, `root_helper/system.php` | `DISTRESS_AUTOTUNE_TIMER_NAME`, `SYSTEM_HEALTH_LOG_FILE` |
| Імена змінних середовища | `root_helper/system.php`, `update.sh` | `ITARMYBOX_UPDATE_BRANCH`, `ITARMYBOX_SKIP_ROOT_HELPER_REFRESH` |
| Назви сервісів | `systemd/*`, `root_helper/dispatch.php` | `itarmybox-root-helper@.service` |
| Брендування UI | `index.html`, `settings.php`, `i18n.php`, `footer.php` | "IT Army", "ITUA", `itarmybox-theme` |
| Боти та посилання | `user_id.php`, `index.html` | `@itarmy_stats_bot`, `itarmy.com.ua/leaderboard` |
| Шляхи інсталяції | `update.sh`, `nginx.conf` | `/var/www/html/itarmybox-webui` |
| Service-файли прикладів | `services_example/` | `distress.service`, `mhddos.service` |
| Команди CLI | ADSS | `adss` |

---

## Етап 2: Перейменування та брендування

### 2.1 Визначити нову назву проекту

Пропозиція: **cyberbox-webui** (можна змінити).

Узгодити префікси:
- Socket: `/run/cyberbox-root-helper.sock`
- Таймери: `cyberbox-distress-autotune.*`
- Змінні середовища: `CYBERBOX_UPDATE_BRANCH`, `CYBERBOX_SKIP_ROOT_HELPER_REFRESH`
- Тимчасові файли: `/tmp/cyberbox-*`
- Тема в localStorage: `cyberbox-theme`
- Шлях: `/var/www/html/cyberbox-webui`
- Ключі localStorage: `cyberbox-theme`, `cyberbox-traffic-desired`
- Логи: `/tmp/cyberbox-*-debug.log`

### 2.2 Оновити всі згадки GitHub

Замінити:
- `https://github.com/it-army-ua-scripts/itarmybox-webui` → `https://github.com/your-org/cyberbox-webui`
- `https://raw.githubusercontent.com/it-army-ua-scripts/itarmybox-webui/` → відповідний CDSS URL

**Файли**: `update.sh`, `lib/version.php`

### 2.3 Оновити шлях репозиторію в update.sh

```
REPO_DIR="/var/www/html/cyberbox-webui"
GITHUB_REPO="https://github.com/your-org/cyberbox-webui.git"
BRANCH_STATE_FILE="/tmp/cyberbox-webui-update-branch.txt"
```

### 2.4 Оновити nginx.conf

```nginx
root /var/www/html/cyberbox-webui;
```

### 2.5 UI-брендування

- **index.html**: змінити `<title>ITUA</title>` → `<title>Cyber Box</title>`, оновити копірайт "Cyber Corps", оновити назви ботів
- **i18n.php**: оновити тексти, що згадують "IT Army"
- **footer.php**: змінити "IT Army of Ukraine" → "Cyber Corps"
- **user_id.php**: змінити посилання на бот `@itarmy_stats_bot` → `@corps_statistics_bot`, змінити URL лідерборду
- **theme.js**: змінити `itarmybox-theme` → `cyberbox-theme`
- **index.html**: оновити `ItArmyTheme` → `CyberBoxTheme`, `ItArmyBox` → `CyberBox`

---

## Етап 3: Адаптація комунікації root-helper

### 3.1 Сокет

- `lib/root_helper_client.php`: `ROOT_HELPER_SOCKET = '/run/cyberbox-root-helper.sock'`
- `systemd/itarmybox-root-helper.socket` → перейменувати та оновити шлях

### 3.2 Константи в root_helper/*.php

- `root_helper/distress_autotune.php`: всі `itarmybox-*` таймери, state-файли, lock-файли
- `root_helper/system.php`: `SYSTEM_HEALTH_LOG_FILE`, reboot-лог
- `root_helper/webui.php`: константи за замовчуванням

### 3.3 State-файли

- `DISTRESS_AUTOTUNE_STATE_FILE`, `DISTRESS_BPS_STATE_FILE`, `DISTRESS_CONFIG_STATE_FILE` — оновити шляхи з `itarmybox` на `cyberbox`
- `DISTRESS_AUTOTUNE_LOCK_FILE` — `/tmp/cyberbox-distress-autotune.lock`

### 3.4 Дебаг-логи

- `START_DEBUG_LOG_FILE`, `START_DEBUG_STATE_LOG_FILE`, `START_DEBUG_TMP_LOG_FILE` в `lib/start_helpers.php`
- `DISTRESS_AUTOTUNE_DEBUG_LOG_FILE` в `root_helper/distress_autotune.php`
- `SYSTEM_HEALTH_LOG_FILE` в `root_helper/system.php`

### 3.5 Файл reboot-логу

- `root_helper/system.php`: `/tmp/cyberbox-reboot.log`

---

## Етап 4: Адаптація роботи з сервісами (CDSS vs ADSS)

### 4.1 Визначити відмінності CDSS у роботі з сервісами

| Аспект | ADSS (поточний) | CDSS (цільовий) |
|--------|-----------------|-----------------|
| Робоча директорія | `/opt/itarmy` | `/opt/cybercorps` |
| Конфігурація | Параметри в ExecStart service-файлу | `/opt/cybercorps/services/EnvironmentFile` |
| Service-файли | `/etc/systemd/system/mhddos.service` etc. | `/etc/systemd/system/mhddos.service` (генерує CDSS) |
| Команда CLI | `adss` | `cdss` |
| User-ID | IT Army ID | Corpus ID |
| Бот для ID | `@itarmy_stats_bot` | `@corps_statistics_bot` |
| Підтримка інструментів | mhddos, distress, db1000n, x100 | mhddos, distress, x100 |
| Docker для x100 | Так | Так |
| Автостарт | systemd add-wants | systemd add-wants |

### 4.2 Оновити service-файли

`services_example/`:
- `distress.service` — оновити шляхи до бінарника, робочу директорію, EnvironmentFile
- `mhddos.service` — оновити шляхи до бінарника, робочу директорію, EnvironmentFile
- `x100-config.txt` — оновити ключі конфігурації (якщо змінились)

### 4.3 Оновити логіку читання/запису конфігурації

- `lib/tool_x100_helpers.php`: `getX100ConfigValues()` / `setX100ConfigValues()` — адаптувати під `EnvironmentFile` CDSS (секційний ini-подібний формат)
- `lib/tool_distress_helpers.php`: адаптувати читання параметрів з `EnvironmentFile`
- `lib/tool_mhddos_helpers.php`: адаптувати читання параметрів з `EnvironmentFile`
- `lib/tool_helpers.php`, `lib/tool_service_helpers.php`: перевірити шляхи до сервісів

### 4.4 Оновити імена module

У `config/config.php`:
```php
'daemonNames' => ['mhddos', 'distress', 'x100'],
```
Наразі сумісність є, але перевірити, чи не змінилися назви сервісів у CDSS. Якщо CDSS використовує ті самі назви (`mhddos.service`, `distress.service`, `x100.service`) — змін не потрібно.

---

## Етап 5: Оновлення systemd-одиниць

### 5.1 Перейменувати файли в `systemd/`

| Стара назва | Нова назва |
|-------------|------------|
| `itarmybox-root-helper.socket` | `cyberbox-root-helper.socket` |
| `itarmybox-root-helper@.service` | `cyberbox-root-helper@.service` |
| `itarmybox-distress-autotune.service` | `cyberbox-distress-autotune.service` |
| `itarmybox-distress-autotune.timer` | `cyberbox-distress-autotune.timer` |
| `itarmybox-distress-autotune-safety.service` | `cyberbox-distress-autotune-safety.service` |
| `itarmybox-distress-autotune-safety.timer` | `cyberbox-distress-autotune-safety.timer` |
| `itarmybox-distress-bps-collector.service` | `cyberbox-distress-bps-collector.service` |
| `itarmybox-distress-bps-collector.timer` | `cyberbox-distress-bps-collector.timer` |
| `itarmybox-system-health.service` | `cyberbox-system-health.service` |
| `itarmybox-system-health.timer` | `cyberbox-system-health.timer` |
| `itarmybox-wifi-txpower.service` | `cyberbox-wifi-txpower.service` |
| `distress.service.d/` | залишити як є, або перейменувати |

### 5.2 Оновити шляхи всередині service-файлів

Всі service-файли, що посилаються на `/var/www/html/itarmybox-webui` → `/var/www/html/cyberbox-webui`

### 5.3 Оновити install-root-helper.sh

- Шляхи встановлення
- Імена socket/service unit
- Префікси змінних

---

## Етап 6: Оновлення механізму оновлення (update.sh)

### 6.1 Всі змінні середовища

| Стара | Нова |
|-------|------|
| `ITARMYBOX_UPDATE_BRANCH` | `CYBERBOX_UPDATE_BRANCH` |
| `ITARMYBOX_SKIP_ROOT_HELPER_REFRESH` | `CYBERBOX_SKIP_ROOT_HELPER_REFRESH` |

### 6.2 Оновити перевірку версії

В `root_helper/system.php` та `lib/version.php`:
- `ITARMYBOX_UPDATE_BRANCH=` → `CYBERBOX_UPDATE_BRANCH=`
- `ITARMYBOX_SKIP_ROOT_HELPER_REFRESH=` → `CYBERBOX_SKIP_ROOT_HELPER_REFRESH=`

---

## Етап 7: Оновлення UI-текстів та констант

### 7.1 i18n.php

- Усі згадки "IT Army" замінити на "Cyber Corps" (або "CDSS")
- Якщо є специфічні для ADSS тексти — оновити відповідно до функціоналу CDSS
- Оновити тексти допомоги з урахуванням нових шляхів

### 7.2 index.html

- Оновити JSON-об'єкт `home-translations`
- Оновити `window.ItArmyTheme` → `window.CyberBoxTheme`
- Оновити назву бота в модальному вікні user-id
- Оновити копірайт у footer
- Оновити `home-config` URL-ендпоінти (якщо змінились)

### 7.3 status.js / home_*.js

- `window.ItArmyBox` → `window.CyberBox`
- Оновити текстові константи (якщо є)

### 7.4 theme.js

- `itarmybox-theme` → `cyberbox-theme`

---

## Етап 8: Оновлення констант у PHP

### 8.1 lib/version.php

```php
const WEBUI_GITHUB_REPO = 'https://github.com/your-org/cyberbox-webui';
```

### 8.2 root_helper/webui.php

Оновити константи, що згадують `itarmybox`:
- `ROOT_HELPER_WEBUI_DEFAULT_TRAFFIC_PERCENT` — залишити (цифра)
- `ROOT_HELPER_WEBUI_DEFAULT_TIMEZONE` — залишити
- `ROOT_HELPER_WEBUI_DEFAULT_WIFI_SSID` — залишити "Artline"
- `ROOT_HELPER_WEBUI_DEFAULT_WIFI_DBM` — залишити

Але в коді є згадка `source => 'itarmybox'`:
- `root_helper/webui.php:195`: `['source' => 'itarmybox']` — оновити на `['source' => 'cyberbox']`
- `root_helper/distress_autotune.php:252`: `['source' => 'itarmybox']` — оновити на `['source' => 'cyberbox']`

### 8.3 root_helper/system.php

- `/tmp/itarmybox-reboot.log` → `/tmp/cyberbox-reboot.log`

---

## Етап 9: Взаємодія з EnvironmentFile CDSS

### 9.1 Формат EnvironmentFile

CDSS використовує `/opt/cybercorps/services/EnvironmentFile` з секціями:

```ini
[mhddos]
user-id=12345
lang=ua
copies=auto
threads=6500
proxies=
ifaces=
use-my-ip=0
extra-key=
source=
cron-to-run=
cron-to-stop=

[distress]
user-id=12345
use-my-ip=0
use-tor=0
concurrency=2048
interface=
enable-icmp-flood=false
enable-packet-flood=false
disable-udp-flood=false
udp-packet-size=
direct-udp-mixed-flood-packets-per-conn=
proxies-path=
source=
cron-to-run=
cron-to-stop=

[x100]
itArmyUserId=12345
initialDistressScale=256
ignoreBundledFreeVpn=0
cron-to-run=
cron-to-stop=
```

### 9.2 Адаптація читання параметрів

Поточна логіка читає параметри з ExecStart (наприклад `--user-id 12345`). Потрібно додати підтримку читання з `EnvironmentFile`, зберігаючи ExecStart як джерело для `--source cyberbox`.

Альтернатива: переключитися виключно на EnvironmentFile як джерело truth для налаштувань, а в ExecStart залишити тільки базові аргументи.

### 9.3 Додати функції для роботи з EnvironmentFile

Створити `lib/environment_file_helpers.php`:
- `readEnvironmentFile(string $path): array` — парсить секційний файл
- `writeEnvironmentFile(string $path, array $sections): bool` — записує секційний файл
- `getSection(array $config, string $section): array` — читає секцію
- `setSectionValue(array &$config, string $section, string $key, string $value): void`

### 9.4 Інтегрувати нові функції

- `lib/tool_mhddos_helpers.php`: читати params з EnvironmentFile секції `[mhddos]`
- `lib/tool_distress_helpers.php`: читати params з EnvironmentFile секції `[distress]`
- `lib/tool_x100_helpers.php`: читати params з EnvironmentFile секції `[x100]`
- `root_helper/distress_autotune.php`: адаптувати `getDistressConfigConcurrency()` та інші

---

## Етап 10: Оновлення Docker-конфігурації

### 10.1 docker-compose.yml

Оновити назви контейнерів, volume-шляхи.

### 10.2 nginx.conf

Оновити `root /var/www/html/cyberbox-webui`.

---

## Етап 11: Оновлення тестів

### 11.1 tests/*.php

Якщо тести звертаються до констант з `itarmybox` — оновити.

---

## Етап 12: Фінальне тестування

### 12.1 Перевірка оновлення (update.sh)
- Запустити update.sh та перевірити, що git fetch/reset працює з CDSS репозиторієм

### 12.2 Перевірка root-socket
- Після встановлення systemd-одиниць переконатися, що socket працює

### 12.3 Перевірка UI
- Всі сторінки завантажуються без помилок
- Статус сервісів відображається коректно
- User ID зберігається та читається
- Schedule та autostart працюють
- Reset to defaults працює

### 12.4 Перевірка distress autotune
- Таймери запускаються/зупиняються
- Concurrency читається/записується

### 12.5 Перевірка сумісності зворотної
- Якщо система вже має ADSS-сервіси, переконатися, що міграція не зламає існуючі налаштування (або задокументувати необхідність перевстановлення)

---

## Підсумкова карта файлів для змін

| Файл | Тип зміни | Опис |
|------|-----------|------|
| `config/config.php` | Не змінюється | daemonNames сумісні |
| `lib/root_helper_client.php` | Константа | `ROOT_HELPER_SOCKET` |
| `lib/version.php` | Константи | `WEBUI_GITHUB_REPO` |
| `lib/start_helpers.php` | Шляхи логів | Дебаг-логи |
| `lib/tool_mhddos_helpers.php` | Логіка | Читання з EnvironmentFile |
| `lib/tool_distress_helpers.php` | Логіка | Читання з EnvironmentFile |
| `lib/tool_x100_helpers.php` | Логіка | Читання з EnvironmentFile |
| `lib/execstart_helpers.php` | Не змінюється | Перевикористовується |
| `lib/tool_helpers.php` | Імпорт | Підключити environment_file_helpers |
| `lib/footer.php` | Брендування | Текст копірайту |
| `lib/environment_file_helpers.php` | **Новий файл** | Парсинг/запис CDSS EnvironmentFile |
| `root_helper/dispatch.php` | Не змінюється | Логіка абстрактна |
| `root_helper/webui.php` | Константи/джерело | `source => 'cyberbox'` |
| `root_helper/system.php` | Шляхи | `/tmp/cyberbox-reboot.log` |
| `root_helper/distress_autotune.php` | Константи | Таймери, state-файли, lock, source |
| `root_helper/wifi.php` | Не змінюється | Якщо не містить згадок |
| `root_helper/traffic_limit.php` | Не змінюється | Якщо не містить згадок |
| `root_helper/time_sync.php` | Не змінюється | |
| `root_helper/vnstat.php` | Не змінюється | |
| `systemd/itarmybox-root-helper.socket` | Перейменувати | → `cyberbox-root-helper.socket` |
| `systemd/itarmybox-root-helper@.service` | Перейменувати | → `cyberbox-root-helper@.service` |
| `systemd/itarmybox-distress-autotune.service` | Перейменувати | → `cyberbox-distress-autotune.service` |
| `systemd/itarmybox-distress-autotune.timer` | Перейменувати | → `cyberbox-distress-autotune.timer` |
| `systemd/itarmybox-distress-autotune-safety.service` | Перейменувати | → ... |
| `systemd/itarmybox-distress-autotune-safety.timer` | Перейменувати | → ... |
| `systemd/itarmybox-distress-bps-collector.service` | Перейменувати | → ... |
| `systemd/itarmybox-distress-bps-collector.timer` | Перейменувати | → ... |
| `systemd/itarmybox-system-health.service` | Перейменувати | → ... |
| `systemd/itarmybox-system-health.timer` | Перейменувати | → ... |
| `systemd/itarmybox-wifi-txpower.service` | Перейменувати | → ... |
| `systemd/install-root-helper.sh` | Шляхи | Оновити всі шляхи та назви |
| `systemd/distress.service.d/` | Перевірити | Вміст |
| `services_example/distress.service` | Шляхи | Оновити для CDSS |
| `services_example/mhddos.service` | Шляхи | Оновити для CDSS |
| `services_example/x100-config.txt` | Формат | Оновити для CDSS |
| `update.sh` | Повністю | Репо, шляхи, змінні, гілки |
| `nginx.conf` | Шлях | `root /var/www/html/cyberbox-webui` |
| `docker-compose.yml` | Незначна | Назви контейнерів |
| `index.html` | Брендування | Title, боти, копірайт, JS-змінні |
| `settings.php` | Брендування | Footer, стилі |
| `status.php` | JS-змінні | Якщо є |
| `user_id.php` | Брендування | Бот, лідерборд |
| `i18n.php` | Тексти | "IT Army" → "Cyber Corps" |
| `js/theme.js` | Ключ | `itarmybox-theme` → `cyberbox-theme` |
| `js/status.js` | JS-змінні | `ItArmyBox` → `CyberBox` |
| `js/home_init.js` | JS-змінні | `ItArmyBox` → `CyberBox` |
| `js/home_runtime.js` | JS-змінні | |
| `js/home_power.js` | JS-змінні | |
| `js/home_monitor.js` | JS-змінні | |
| `js/home_notice.js` | JS-змінні | |
| `js/home_userid.js` | JS-змінні | |
| `js/app_shared.js` | JS-змінні | |
| `js/form_messages.js` | Не змінюється | |
| `js/distress_measure.js` | JS-змінні | |
| `styles.css` | Не змінюється | |
| `tests/*.php` | Шляхи | Оновити константи |
| `VERSION` | Не змінюється | Скинути версію |
| `PLAN_IMPLEMENTATION.md` | Цей файл | — |

---

## Пріоритет виконання

1. **Етап 2** (брендування та шляхи) — найбільша кількість змін, foundation
2. **Етап 7** (UI-тексти) — видимі користувачу зміни
3. **Етап 5** (systemd-одиниці) — без них не працює root-helper
4. **Етап 3** (root-helper комунікація) — socket, константи
5. **Етап 4** (робота з сервісами) — EnvironmentFile, логіка
6. **Етап 9** (EnvironmentFile helpers) — нова функція
7. **Етап 6** (оновлення) — механізм update
8. **Етап 8** (PHP константи) — фінальні правки
9. **Етап 10-11** (Docker, тести) — допоміжне
10. **Етап 12** (тестування) — валідація
11. **Етап 13** (README migration guide) — документація для користувачів

---

## Етап 13: Інструкція міграції в README.md

Створити детальну інструкцію в `README.md` для користувачів, які хочуть оновитися з `itarmybox-webui` (ADSS) до `cyber-webui` (CDSS).

### 13.1 Структура документації

README має містити наступні розділи (українською та англійською):

```markdown
# Cyber WebUI

Веб-інтерфейс для керування [CDSS](https://github.com/corpus-dev/CDSS) — набором інструментів Cyber Corps.

## Встановлення (чиста інсталяція)

### Вимоги
- Linux (Ubuntu, Debian, Fedora тощо)
- Встановлений CDSS (`curl -sL https://raw.githubusercontent.com/corpus-dev/CDSS/main/install.sh | sudo bash -s`)
- PHP 8.x, nginx, git

### Кроки
1. Клонувати репозиторій:
   ```bash
   git clone https://github.com/YOUR_ORG/cyber-webui.git /var/www/html/cyber-webui
   ```
2. Налаштувати nginx:
   ```bash
   sudo cp nginx.conf /etc/nginx/sites-available/cyber-webui
   sudo ln -s /etc/nginx/sites-available/cyber-webui /etc/nginx/sites-enabled/
   sudo nginx -t && sudo systemctl reload nginx
   ```
3. Встановити systemd-одиниці:
   ```bash
   sudo bash systemd/install-root-helper.sh
   ```
4. Відкрити браузер: `http://<device-ip>`

## Міграція з itarmybox-webui (ADSS) на cyber-webui (CDSS)

### Передумови

Перш ніж почати міграцію, переконайтеся, що:
- У вас встановлений [CDSS](https://github.com/corpus-dev/CDSS) (версія X.X або новіша)
- У вас є резервна копія поточної конфігурації itarmybox-webui
- Ви розумієте, що всі налаштування itarmybox-webui будуть скинуті до значень за замовчуванням

### Спосіб 1: Повне перевстановлення (рекомендований)

**Крок 1. Збережіть важливі дані**

Збережіть ваш User ID з поточного інтерфейсу. Він знадобиться для вводу в новому інтерфейсі.

**Крок 2. Видаліть старий itarmybox-webui**

```bash
# Зупинити сервіси старого webui
sudo systemctl stop itarmybox-root-helper.socket itarmybox-root-helper@*.service
sudo systemctl disable itarmybox-root-helper.socket

# Видалити старі systemd-одиниці
sudo rm -f /etc/systemd/system/itarmybox-root-helper.socket
sudo rm -f /etc/systemd/system/itarmybox-root-helper@.service
sudo rm -f /etc/systemd/system/itarmybox-distress-autotune.service
sudo rm -f /etc/systemd/system/itarmybox-distress-autotune.timer
sudo rm -f /etc/systemd/system/itarmybox-distress-autotune-safety.service
sudo rm -f /etc/systemd/system/itarmybox-distress-autotune-safety.timer
sudo rm -f /etc/systemd/system/itarmybox-distress-bps-collector.service
sudo rm -f /etc/systemd/system/itarmybox-distress-bps-collector.timer
sudo rm -f /etc/systemd/system/itarmybox-system-health.service
sudo rm -f /etc/systemd/system/itarmybox-system-health.timer
sudo rm -f /etc/systemd/system/itarmybox-wifi-txpower.service
sudo systemctl daemon-reload

# Видалити файли стану
sudo rm -rf /var/www/html/itarmybox-webui
sudo rm -f /tmp/itarmybox-*
sudo rm -f /run/itarmybox-*.sock
```

**Крок 3. Встановіть CDSS (якщо ще не встановлено)**

```bash
curl -sL https://raw.githubusercontent.com/corpus-dev/CDSS/main/install.sh | sudo bash -s
```

**Крок 4. Встановіть cyber-webui**

```bash
cd /var/www/html
git clone https://github.com/YOUR_ORG/cyber-webui.git
sudo bash cyber-webui/systemd/install-root-helper.sh
```

**Крок 5. Налаштуйте nginx**

```bash
# Редагуємо конфіг nginx (замінюємо старий шлях)
sudo nano /etc/nginx/sites-enabled/default
# Змініть root /var/www/html/itarmybox-webui → root /var/www/html/cyber-webui
sudo systemctl reload nginx
```

**Крок 6. Відкрийте веб-інтерфейс**

Введіть ваш User ID (Corpus ID) на сторінці налаштувань. Отримати ID можна в боті [@corps_statistics_bot](https://t.me/corps_statistics_bot).

---

### Спосіб 2: Оновлення через git (для досвідчених користувачів)

Цей спосіб підходить, якщо ви хочете зберегти історію змін та поступово адаптувати конфігурацію.

**Крок 1. Додайте новий remote**

```bash
cd /var/www/html/itarmybox-webui
git remote add cyber-webui https://github.com/YOUR_ORG/cyber-webui.git
git fetch cyber-webui
```

**Крок 2. Створіть резервну гілку**

```bash
git branch backup-before-migration
```

**Крок 3. Злийте зміни**

```bash
git checkout -b migration-branch cyber-webui/main
# Або використайте merge, якщо хочете зберегти власні зміни:
# git merge cyber-webui/main --allow-unrelated-histories
```

**Крок 4. Оновіть конфігурацію вручну**

```bash
# Оновити шляхи в nginx.conf, update.sh, systemd-файлах
# Переконайтеся, що всі шляхи /var/www/html/itarmybox-webui замінені
# Переконайтеся, що всі посилання на github.com/it-army-ua-scripts замінені
```

**Крок 5. Перевстановіть systemd-одиниці**

```bash
sudo bash systemd/install-root-helper.sh
sudo systemctl daemon-reload
sudo systemctl restart cyberbox-root-helper.socket
```

**Крок 6. Оновіть nginx**

```bash
sudo cp nginx.conf /etc/nginx/sites-available/cyber-webui
sudo ln -sf /etc/nginx/sites-available/cyber-webui /etc/nginx/sites-enabled/
sudo systemctl reload nginx
```

---

### Вирішення проблем

| Проблема | Рішення |
|----------|---------|
| Сокет не відповідає | Перевірте `sudo systemctl status cyberbox-root-helper.socket`. Якщо неактивний — запустіть `sudo systemctl restart cyberbox-root-helper.socket` |
| Сторінки не завантажуються в браузері | Перевірте шлях `root` у конфігурації nginx. Виконайте `sudo nginx -t` |
| "Root helper not available" в інтерфейсі | Переконайтеся, що файл сокета існує: `ls -la /run/cyberbox-root-helper.sock`. Якщо ні — перевстановіть systemd-одиниці |
| Параметри модулів не зберігаються | Перевірте, чи існує `/opt/cybercorps/services/EnvironmentFile`. Якщо ні — запустіть `cdss --auto-install` |
| Не вдається знайти старий User ID | User ID з itarmybox-webui та cyber-webui — це різні ID. Отримайте новий Corpus ID у боті [@corps_statistics_bot](https://t.me/corps_statistics_bot) |

---

### Відмінності від itarmybox-webui

| Параметр | itarmybox-webui (старий) | cyber-webui (новий) |
|----------|--------------------------|---------------------|
| Backend | ADSS | CDSS |
| Репозиторій | github.com/it-army-ua-scripts | github.com/YOUR_ORG/cyber-webui |
| Робоча директорія | `/var/www/html/itarmybox-webui` | `/var/www/html/cyber-webui` |
| Socket | `/run/itarmybox-root-helper.sock` | `/run/cyberbox-root-helper.sock` |
| Конфігурація сервісів | Параметри в ExecStart | `/opt/cybercorps/services/EnvironmentFile` |
| User ID | IT Army ID (бот @itarmy_stats_bot) | Corpus ID (бот @corps_statistics_bot) |
| CLI | `adss` | `cdss` |
| Брендування | IT Army of Ukraine | Cyber Corps |
```

### 13.2 Створення скрипта для автоматизованої міграції

Створити `scripts/migrate_from_itarmybox.sh`:

```bash
#!/bin/bash
# Скрипт для автоматизованої міграції з itarmybox-webui на cyber-webui
set -euo pipefail

echo "=== Міграція з itarmybox-webui на cyber-webui ==="
echo ""

# Перевірка, чи встановлено itarmybox-webui
if [ ! -d "/var/www/html/itarmybox-webui" ]; then
    echo "❌ itarmybox-webui не знайдено в /var/www/html/itarmybox-webui"
    exit 1
fi

# 1. Зупинити старі сервіси
echo "[1/6] Зупинка старих сервісів..."
sudo systemctl stop itarmybox-root-helper.socket 2>/dev/null || true
sudo systemctl stop itarmybox-root-helper@*.service 2>/dev/null || true
sudo systemctl disable itarmybox-root-helper.socket 2>/dev/null || true

# 2. Видалити старі systemd-одиниці
echo "[2/6] Видалення старих systemd-одиниць..."
for unit in \
    itarmybox-root-helper.socket \
    itarmybox-root-helper@.service \
    itarmybox-distress-autotune.service \
    itarmybox-distress-autotune.timer \
    itarmybox-distress-autotune-safety.service \
    itarmybox-distress-autotune-safety.timer \
    itarmybox-distress-bps-collector.service \
    itarmybox-distress-bps-collector.timer \
    itarmybox-system-health.service \
    itarmybox-system-health.timer \
    itarmybox-wifi-txpower.service; do
    sudo rm -f "/etc/systemd/system/$unit" 2>/dev/null || true
done
sudo systemctl daemon-reload

# 3. Зберегти старі налаштування (опціонально)
echo "[3/6] Резервне копіювання..."
BACKUP_DIR="/tmp/itarmybox-backup-$(date +%Y%m%d_%H%M%S)"
mkdir -p "$BACKUP_DIR"
if [ -f "/var/www/html/itarmybox-webui/VERSION" ]; then
    cp "/var/www/html/itarmybox-webui/VERSION" "$BACKUP_DIR/"
fi

# 4. Клонувати cyber-webui
echo "[4/6] Встановлення cyber-webui..."
if [ -d "/var/www/html/cyber-webui" ]; then
    echo "⚠️  /var/www/html/cyber-webui вже існує. Оновлюємо..."
    cd /var/www/html/cyber-webui
    git pull
else
    cd /var/www/html
    git clone https://github.com/YOUR_ORG/cyber-webui.git
fi

# 5. Встановити нові systemd-одиниці
echo "[5/6] Встановлення нових systemd-одиниць..."
sudo bash /var/www/html/cyber-webui/systemd/install-root-helper.sh

# 6. Оновити nginx
echo "[6/6] Оновлення nginx..."
sudo cp /var/www/html/cyber-webui/nginx.conf /etc/nginx/sites-available/cyber-webui
if [ -f "/etc/nginx/sites-enabled/default" ]; then
    sudo rm -f /etc/nginx/sites-enabled/default
fi
if [ ! -f "/etc/nginx/sites-enabled/cyber-webui" ]; then
    sudo ln -s /etc/nginx/sites-available/cyber-webui /etc/nginx/sites-enabled/
fi
sudo nginx -t && sudo systemctl reload nginx

echo ""
echo "✅ Міграцію завершено!"
echo "📁 Резервна копія: $BACKUP_DIR"
echo "🌐 Відкрийте браузер: http://$(hostname -I | awk '{print $1}')"
echo ""
echo "⚠️  Важливо: отримайте новий Corpus ID у боті @corps_statistics_bot"
echo "   та введіть його на сторінці налаштувань."
```

### 13.3 Перелік того, що зміниться для користувача після міграції

Додати в README окремий блок:

```markdown
## Що зміниться після міграції

### Зміни, які потребують уваги
- **User ID**: старий ID від IT Army бота не працюватиме. Потрібно отримати новий Corpus ID у [@corps_statistics_bot](https://t.me/corps_statistics_bot)
- **Параметри модулів**: всі раніше збережені параметри mhddos/distress/x100 буде скинуто до значень CDSS за замовчуванням
- **Розклад та автостарт**: налаштування розкладу та автостарту потрібно буде налаштувати заново
- **Ліміт трафіку**: буде скинуто до значення CDSS за замовчуванням

### Зміни, які відбудуться автоматично
- ✅ Оновлення теми в браузері (скинеться до системної)
- ✅ Оновлення шляхів у nginx та systemd
- ✅ Оновлення механізму оновлення (нові GitHub URLs)

### Що не зміниться
- ✖️ Встановлені DDOS-інструменти (mhddos, distress, x100) залишаться
- ✖️ Налаштування системи (Wi-Fi, timezone, NTP) залишаться
- ✖️ Файрвол та Fail2ban (якщо були налаштовані через CDSS/ADSS) залишаться
```

### 13.4 FAQ для README

```markdown
## FAQ (Часті питання)

### Чи можна повернутися до itarmybox-webui після міграції?
Так. Для цього видаліть cyber-webui та встановіть itarmybox-webui заново. Врахуйте, що
всі налаштування, зроблені в cyber-webui, будуть втрачені.

### Чи сумісний cyber-webui з ADSS?
Ні. cyber-webui працює виключно з CDSS. Якщо у вас встановлено ADSS, використовуйте
itarmybox-webui або мігруйте на CDSS.

### Чи потрібно перевстановлювати CDSS?
Якщо CDSS вже встановлено — ні. Якщо ні — встановіть його перед cyber-webui.

### Чи зберігаються логи після міграції?
Логи old itarmybox-webui залишаться в `/var/log/` та `/tmp/`, але cyber-webui
використовує нові шляхи. Старі логи можна видалити вручну після підтвердження,
що міграція пройшла успішно.
```

### 13.5 Інтеграція в README

Додати до початку `README.md` навігаційне меню:

```markdown
# Cyber WebUI

> **Потрібно мігрувати з itarmybox-webui (IT Army)?** → [Інструкція міграції](#Міграція-з-itarmybox-webui-adss-на-cyber-webui-cdss)
```

Після завершення всіх етапів реалізації весь вміст Етапу 13 (окрім структури плану) має бути перенесено в `README.md`.
