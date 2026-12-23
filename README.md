# ui_flatpickr-cotonti

<img width="1302" height="813" alt="2026-12-23 23 27 10 (5)" src="https://github.com/user-attachments/assets/b142be44-50ef-428d-8b9d-932a6ac83538" />
<img width="1297" height="805" alt="2026-12-23 23 27 10 (4)" src="https://github.com/user-attachments/assets/2c867f34-c8b9-4ee1-9eab-682ccc84b785" />
<img width="1287" height="807" alt="2026-12-23 23 27 10 (3)" src="https://github.com/user-attachments/assets/1fbff5a6-78e1-4053-8250-b0cd87b34cde" />
<img width="1290" height="809" alt="2026-12-23 23 27 10 (2)" src="https://github.com/user-attachments/assets/4158abe0-ad6f-4e21-9d35-5363490ffc90" />
<img width="1294" height="813" alt="2026-12-23 23 27 10 (6)" src="https://github.com/user-attachments/assets/dd1e2dc8-4ca5-4d30-bb63-f96d00465578" />



# ui_flatpickr — Flatpickr date/time picker for Cotonti CMF

The plugin replaces Cotonti's standard date/time picker (`cot_selectbox_date()` — three `<select>` elements: year, month, day, plus hour/minute in `long` mode) with the modern [Flatpickr](https://flatpickr.js.org/) calendar.

Fully self-contained: **no CDN**, all assets live inside the plugin. No jQuery required (pure Vanilla JS). Ships with Russian and Ukrainian localization out of the box.

- Repository: https://github.com/webitproff/ui_flatpickr-cotonti
- Author: webitproff
- License: BSD

---

## Table of Contents

- [Features](#features)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration](#configuration)
- [Plugin Structure](#plugin-structure)
- [How It Works](#how-it-works)
- [Localization](#localization)
- [Using in Your Own Extensions](#using-in-your-own-extensions)
- [Test Page](#test-page)
- [Updating](#updating)
- [Uninstalling](#uninstalling)
- [Known Limitations](#known-limitations)
- [Debugging](#debugging)
- [Changelog](#changelog)
- [License](#license)
- [Links](#links)

---

## Features

- Replaces `cot_selectbox_date()` without touching the core — via the standard extension point `cot_selectbox_date_custom()`.
- Full backward compatibility with `cot_import_date()`: the plugin renders the same hidden fields `name[year|month|day|hour|minute]` that the engine expects.
- Respects the user's timezone (`$usr['timezone']) — identical to the original, no drift on re-save.
- Two modes: `short` (date only) and `long` (date + time), controlled via `enable_time`.
- Auto-loads only on pages that actually have date fields (page/user edit forms, search, plugin settings page), or on every page (`global_mode`), or via a custom rule list (`extra_pages`).
- Flatpickr localization — `en` (built-in), `ru`, `uk` from `lib/l10n/`.
- Dark/light Flatpickr themes (`theme`).
- Calendar icon inside the input (pure CSS, no external images).
- Restores entered values after a validation error (`cot_import_buffered()`).
- `disableMobile: true` — on mobile, **our** calendar opens, not the native iOS/Android picker.
- All variables in the global hook are prefixed with `$uifp_` — no conflicts with `$cfg`, `$m`, `$e`, `$theme`, `$lang` from `common.php`.

---

## Requirements

- Cotonti CMF `1.0+` (works on the `0.9.24` branch and above).
- PHP `8.1+` (uses `str_contains`, `??`; tested on `8.5`).
- MySQL `5.7+` / MariaDB `10.3+` (for storing plugin config in the standard `cot_config` table).
- A modern browser (Vanilla JS, no polyfills).

---

## Installation

1. Copy the `ui_flatpickr` folder into `plugins/`:

   ```
   plugins/ui_flatpickr/
   ```

2. Go to the admin panel: **Extensions → Plugins**.
3. Find `UI Flatpickr date/time picker`, install and activate it.
4. Go to **Extensions → Plugins → UI Flatpickr date/time picker → Configuration** and configure it (see "Configuration").

The plugin starts working immediately after activation — no template or core edits required.

To verify: open any edit page, e.g. `page.php?m=edit`, and look at the date field — instead of three `<select>` elements you should see a single `<input type="text">` with a calendar icon.

---

## Configuration

Available in the admin panel: `admin.php?m=config&n=edit&o=plug&p=ui_flatpickr`.

| Key | Type | Default | Description |
|---|---|---|---|
| `enable_time` | radio | `1` | Whether to show the time picker (`hour`/`minute`). If `0`, the plugin behaves as "date only" even in `long` mode. |
| `global_mode` | radio | `0` | Load resources and intercept `cot_selectbox_date()` on **every** site page. By default — only where the engine itself calls `cot_selectbox_date()`. |
| `theme` | select | `light` | Flatpickr theme: `light` (`lib/flatpickr.min.css`) or `dark` (`lib/themes/dark.css`, if the file exists). |
| `extra_pages` | textarea | *(empty)* | Additional extensions/pages where the plugin should load. Format — one rule per line, see below. |

### `extra_pages` format

One line per rule. Empty lines and lines starting with `#` are ignored.

| Rule | Meaning |
|---|---|
| `market` | All pages of the `market` extension (any `m`) |
| `projects:edit,add` | `projects` extension, actions `edit` or `add` |
| `folio:*` | `folio` extension, any action |
| `*:edit` | Any extension, but only action `edit` |
| `*` | Any page (equivalent to `global_mode=1`) |

Example:

```
# custom extensions
market
projects:edit,add
folio:*

# any extension, but edit only
*:edit
```

The plugin loads on a page if **at least one** of the following holds: `global_mode=1`, the built-in list (`page.edit`/`page.add`, `users.edit`/`users.profile`, `search`, `m=other&p=ui_flatpickr`), or one of the `extra_pages` rules matches.

After changing `extra_pages` — clear the Cotonti cache (`datas/cache/`).

### Built-in page list

When `global_mode=0` and `extra_pages` is empty, the plugin loads only on:

- `e=page&m=edit`, `e=page&m=add` — page editing/creation;
- `e=users&m=edit`, `e=users&m=profile` — profile editing;
- `e=search` — search;
- `m=other&p=ui_flatpickr` — the plugin's test page.

On all other pages — resources are not loaded, and `cot_selectbox_date()` falls back to its original behavior. This reduces overhead on pages that have no date fields.

---

## Plugin Structure

```
plugins/ui_flatpickr/
├── ui_flatpickr.setup.php            # plugin metadata + config fields
├── ui_flatpickr.global.php           # global hook: decides where to load and enqueues resources
├── ui_flatpickr.tools.php            # test page controller (admin panel)
├── inc/
│   └── ui_flatpickr.resources.php    # cot_selectbox_date_custom() implementation
├── js/
│   └── ui_flatpickr.js               # Flatpickr initializer + hidden field sync
├── css/
│   └── ui_flatpickr.css              # minimal overrides on top of Flatpickr theme + icon
├── lib/
│   ├── flatpickr.min.js              # library (no CDN)
│   ├── flatpickr.min.css
│   ├── themes/
│   │   └── dark.css                  # optional
│   └── l10n/
│       ├── ru.js
│       └── uk.js
├── lang/
│   ├── ui_flatpickr.en.lang.php
│   ├── ui_flatpickr.ru.lang.php
│   └── ui_flatpickr.uk.lang.php
└── tpl/
    └── ui_flatpickr.tools.tpl        # test page template (admin panel)
```

### File Purpose

**`ui_flatpickr.setup.php`** — plugin metadata (Code, Name, Category, Description, Version, Date, Author, Auth_guests, Lock_guests, Auth_members, Lock_members) and the `BEGIN_COT_EXT_CONFIG` section describing the config fields. Cotonti reads this file during install/activation.

**`ui_flatpickr.global.php`** — hooked via `global` from `system/common.php`. Decides whether to load plugin resources on the current page and enqueues them via `Resources`. Uses only `$uifp_`-prefixed variables to avoid clobbering global `$cfg`, `$m`, `$e`, `$theme`, `$lang`.

**`inc/ui_flatpickr.resources.php`** — defines `cot_selectbox_date_custom()`. Once this function exists, the engine (`system/forms.php`) uses it instead of its own `cot_selectbox_date()` implementation.

**`js/ui_flatpickr.js`** — Vanilla JS initializer. Finds all `.ui-flatpickr-wrap`, reads `data-*`, calls `flatpickr()`, syncs the selected value into the hidden fields.

**`css/ui_flatpickr.css`** — minimal styles: wrapper width, calendar icon as input background (inline SVG, no external images), focus outline.

**`lib/`** — the Flatpickr library and localizations. No CDN.

**`ui_flatpickr.tools.php`** — test page controller for the admin panel (`admin.php?m=other&p=ui_flatpickr`).

**`tpl/ui_flatpickr.tools.tpl`** — test page template.

---

## How It Works

### 1. The Extension Point

In `system/forms.php`, `cot_selectbox_date()` checks:

```php
if (function_exists('cot_selectbox_date_custom')) {
    return cot_selectbox_date_custom($utime, $mode, $name,
        $max_year, $min_year, $usertimezone, $custom_rc);
}
```

The plugin defines this function in `inc/ui_flatpickr.resources.php`. As soon as it is defined — the engine calls it instead of its own implementation. No core edits.

### 2. What `cot_selectbox_date_custom()` Renders

Instead of three `<select>` elements (year/month/day), the plugin outputs:

```html
<div class="ui-flatpickr-wrap"
     data-mode="datetime|date"
     data-name="rpagedate"
     data-min-year="2000"
     data-max-year="2030"
     data-lang="ru">
    <input type="text" class="form-control ui-flatpickr-input" value="2026-12-23 14:30">
    <input type="hidden" name="rpagedate[year]"  value="2026">
    <input type="hidden" name="rpagedate[month]" value="12">
    <input type="hidden" name="rpagedate[day]"   value="23">
    <input type="hidden" name="rpagedate[hour]"   value="14">
    <input type="hidden" name="rpagedate[minute]" value="30">
</div>
```

The hidden fields are exactly what `cot_import_date()` reads (via `cot_import($name, 'P', 'ARR')`), so saving to the DB works unchanged.

In `short` mode (or when `enable_time=0`) the hidden `hour` and `minute` fields are not rendered, and the visible input gets the `Y-m-d` format.

### 3. Initialization

In `js/ui_flatpickr.js`:

- finds all `.ui-flatpickr-wrap`;
- reads `data-mode`, `data-name`, `data-lang`, `data-min-year`, `data-max-year`;
- calls `flatpickr(input, { dateFormat, enableTime, locale, minDate, maxDate, ... })`;
- on `onChange`, writes the selected date into the hidden fields `name[year|month|day|hour|minute]`;
- when the hidden fields are modified programmatically (e.g., by a "set current date" button), updates the Flatpickr value too (`fp.setDate`).

### 4. Script Load Order

`ui_flatpickr.global.php` enqueues resources via `Resources` with priorities:

| Priority | What |
|---|---|
| `60` | `lib/flatpickr.min.css` (or `themes/dark.css`) |
| `61` | `css/ui_flatpickr.css` |
| `70` | `lib/flatpickr.min.js` |
| `71` | `lib/l10n/<lang>.js` (unless the language is `en`) |
| `80` | `js/ui_flatpickr.js` |

A lower number means an earlier slot. The order is guaranteed: library → localization → initializer.

> **Do not** use `Cot::$out['footer'] .= ...` — Cotonti has no such key, nothing renders it. Use `Resources::linkFileFooter()`.

### 5. Timezone Handling

`cot_selectbox_date_custom()` respects `$usr['timezone']` exactly like the original:

```php
$utime = ($usertimezone && $utime > 0)
    ? ($utime + $usr['timezone'] * 3600)
    : $utime;
```

When saving, `cot_import_date()` applies the inverse operation (`- $usr['timezone'] * 3600`). Without this there would be an N-hour drift on every re-save.

### 6. Validation Error Recovery

When a form fails validation and is re-rendered, `cot_selectbox_date_custom()` receives `$utime=0` (no new value saved) and reads `cot_import_buffered($name, null)` — the array of previously entered values. This preserves the form contents, exactly like the original.

---

## Localization

- **Cotonti** — files in `lang/`: `ui_flatpickr.{en,ru,uk}.lang.php`. Strings `{PHP.L.ui_flatpickr_*}`.
- **Flatpickr** — files in `lib/l10n/`: `ru.js`, `uk.js`. Loaded automatically based on `Cot::$usr['lang']`.

Adding a new Flatpickr language:

1. Drop the locale file into `lib/l10n/<code>.js` (e.g., `lib/l10n/de.js` from the Flatpickr distribution).
2. Make sure `data-lang` in the wrapper gets the same value — it's `Cot::$usr['lang']`.

That's it. No manual locale registration is needed: `lib/l10n/xx.js` itself ends with `fp.l10ns.xx = LocaleObject`.

### How Localization Is Wired

`ui_flatpickr.global.php`:

```php
$uifp_lang = !empty(Cot::$usr['lang']) ? Cot::$usr['lang'] : 'en';
if ($uifp_lang !== 'en') {
    $uifp_l10n_local = $uifp_lib_dir . '/l10n/' . $uifp_lang . '.js';
    if (file_exists($uifp_l10n_local)) {
        Resources::linkFileFooter($uifp_l10n_local, 'js', 71);
    }
}
```

The `lib/l10n/ru.js` file ends with:

```js
fp.l10ns.ru = Russian;
```

where `fp` is `window.flatpickr` (the library is already loaded at priority 70). So `flatpickr.l10ns.ru` is already populated by the time `flatpickr()` is called from `js/ui_flatpickr.js` (priority 80).

In `js/ui_flatpickr.js`, inside `config`:

```js
locale: lang,
```

flatpickr looks up `'ru'` in `flatpickr.l10ns` and finds it.

> **Important:** never write `flatpickr.l10ns[lang] = window[lang].default`. In l10n files, `default` is the entire `fp.l10ns` object (self-reference, see `exports.default = ru` in `ru.js`). That assignment overwrites `flatpickr.l10ns.ru` with the whole `flatpickr.l10ns` and breaks the locale — flatpickr falls back to English.

---

## Using in Your Own Extensions

If the plugin is active, any code calling `cot_selectbox_date()` gets the Flatpickr widget automatically:

```php
$t->assign('MYDATE', cot_selectbox_date($item['item_date'], 'short', 'itemdate'));
```

To load the plugin on pages of your extension (e.g., `market`), just add a `market` line to `extra_pages` — the plugin will enqueue resources itself, and Flatpickr will appear on every date field of that extension.

If you have a custom date field (not rendered via `cot_selectbox_date()`), initialize Flatpickr manually — the wrapper `.ui-flatpickr-wrap` must contain the same set of hidden fields as described above.

Example of manual markup:

```html
<div class="ui-flatpickr-wrap"
     data-mode="date"
     data-name="mydate"
     data-min-year="2000"
     data-max-year="2030"
     data-lang="ru">
    <input type="text" class="form-control ui-flatpickr-input" value="">
    <input type="hidden" name="mydate[year]"  value="">
    <input type="hidden" name="mydate[month]" value="">
    <input type="hidden" name="mydate[day]"   value="">
</div>
```

After inserting this markup into a template, `js/ui_flatpickr.js` will find `.ui-flatpickr-wrap` and initialize Flatpickr automatically.

---

## Test Page

In the admin panel: `admin.php?m=other&p=ui_flatpickr`.

It renders three date fields — `short`, `long`, and an empty one — so you can verify the plugin works without touching production sections.

Access is restricted to plugin administrators (`cot_auth('plug', 'ui_flatpickr')`).

---

## Updating

1. Download the new version from the repository.
2. Replace the contents of `plugins/ui_flatpickr/`, **except** the configuration file (config lives in the database; if you have manual edits, preserve them).
3. Clear the Cotonti cache: delete `datas/cache/*` (or `admin.php?m=cache` → "Clear").

---

## Uninstalling

1. Deactivate the plugin in the admin panel (**Extensions → Plugins → UI Flatpickr → Deactivate**).
2. Delete the `plugins/ui_flatpickr/` folder.
3. The plugin entry in `cot_plugins`/`cot_config` is removed automatically on uninstall via the admin panel.

After deactivation, `cot_selectbox_date()` reverts to its original form (three `<select>` elements), because `cot_selectbox_date_custom()` is no longer defined.

---

## Known Limitations

- **Flatpickr does not support every language.** If there is no file in `lib/l10n/` for `Cot::$usr['lang']`, the widget falls back to English — this will not break the form, only the labels will be in English.
- **Native mobile datepicker is disabled.** The plugin sets `disableMobile: true` so that on iOS/Android the Flatpickr widget opens, not the native picker. If you want the native picker, look for `disableMobile: true` in `config` inside `js/ui_flatpickr.js` and remove it.
- **`enable_time` only works in `long` mode.** In `short` mode, hour/minute fields are not rendered, even when `enable_time=1`.
- **`theme=dark`** uses `lib/themes/dark.css`. If the file is missing, it falls back to `lib/flatpickr.min.css`. Drop `dark.css` into `lib/themes/` if you need the dark theme.
- **The plugin does not intercept `cot_selectbox_date()` in the admin panel** unless `global_mode=1` — by default only `page`, `users`, `search`, `m=other`. To cover the admin panel — use `extra_pages` or `global_mode=1`.
- **On pages that don't call `cot_selectbox_date()`**, plugin resources are not loaded (when `global_mode=0`). That is expected — no date fields, no widget needed.

---

## Debugging

### Calendar Does Not Appear

1. Press `Ctrl+U` on the page with the date field.
2. Search for `flatpickr.min.js` — it should be present in `<head>` or `<footer>`.
3. Search for `ui_flatpickr.js` — the initializer should be there too.
4. Search for `ui-flatpickr-wrap` — the wrapper must be in the HTML.

If any of these is missing, the plugin did not enqueue resources: check the config (`global_mode`, `extra_pages`) or make sure `cot_selectbox_date()` is actually called on that page.

### Calendar Is English Even Though `Cot::$usr['lang']` = `ru`

1. Open `https://<site>/plugins/ui_flatpickr/lib/l10n/ru.js` in a browser — the file should load (not 404).
2. In the page source, check the `<script>` order: `flatpickr.min.js` must come **above** `ru.js`, and `ui_flatpickr.js` **below**.
3. If the order is wrong — the issue is in `Resources::linkFileFooter()`. Priorities in `ui_flatpickr.global.php` must be `70` (library) < `71` (l10n) < `80` (initializer).

### Widget Does Not Open on Mobile

Make sure `js/ui_flatpickr.js` contains `disableMobile: true,` inside `var config = { ... }`. Without it, Flatpickr on mobile turns `<input type="text">` into `<input type="date">` and opens the native picker instead of its own.

### `Undefined array key "footer"` Error

Old code using `Cot::$out['footer'] .= ...` is still present somewhere. Cotonti has no such key — use `Resources::linkFileFooter()`.

### Warning About `$cfg` After the `global` Hook

An unprefixed `$cfg` variable is present in `ui_flatpickr.global.php`. The file is included into `common.php`'s scope, where `$cfg` is the global variable referenced by `Cot::$cfg`. Overwriting `$cfg` breaks everything that runs after the hook. All variables in `global.php` must be prefixed with `$uifp_`.

---

## Changelog

### 1.0.0 (2026-12-23)

- Initial public release.
- Intercepts `cot_selectbox_date()` via `cot_selectbox_date_custom()`.
- Local assets (no CDN): Flatpickr 4.6.13, `ru` and `uk` locales.
- Config: `enable_time`, `global_mode`, `theme`, `extra_pages`.
- Calendar icon inside the date input (inline SVG, pure CSS).
- Restores values after validation errors (`cot_import_buffered()`).
- `disableMobile: true` for mobile.
- Admin test page (`admin.php?m=other&p=ui_flatpickr`).

---

## License

BSD — see `LICENSE.txt` in the repository. The bundled [Flatpickr](https://github.com/flatpickr/flatpickr) library is licensed under MIT.

---

## Links

- Repository: https://github.com/webitproff/ui_flatpickr-cotonti
- Flatpickr: https://flatpickr.js.org/
- Cotonti CMF: https://github.com/Cotonti/Cotonti
- Author: https://github.com/webitproff



## Russian

Плагин заменяет стандартный выбор даты/времени Cotonti (`cot_selectbox_date()` — три селекта: год, месяц, день, плюс hour/minute в режиме `long`) на современный календарь [Flatpickr](https://flatpickr.js.org/).

Полностью автономный: **никаких CDN**, все ассеты лежат внутри плагина. Работает без jQuery (чистый Vanilla JS). Поддерживает русскую и украинскую локализацию из коробки.

- Репозиторий: https://github.com/webitproff/ui_flatpickr-cotonti
- Автор: webitproff
- Лицензия: BSD

___  
> 
> 
> ### [Hosting that just works](https://beget.com/p1479352/hosting/virtual)  
>   
> **Dependable hosting for all your websites. Simple, hassle-free, and built to keep things running smoothly.**  
> Get priority support with my projects when you sign up using my referral link.  
>   
>  <a href="https://beget.com/p1479352/hosting/virtual" rel="nofollow"><img width="57" height="57" alt="apple-touch-icon-57x57-precomposed" src="https://github.com/user-attachments/assets/24feef57-0fb1-4707-86e2-355c79af6e30" /></a>   
>   
>   
> ### [Хостинг, который просто работает](https://beget.com/p1479352/hosting/virtual)  
> **Готов для гарантированной работы любых ваших сайтов без танцев с бубном!**   
>   Зарегистрируйтесь по моей ссылке и получите приоритетную поддержку при работе с моими разработками, и не только с ними.
>   
___ 

## Содержание

- [Возможности](#возможности)
- [Требования](#требования)
- [Установка](#установка)
- [Конфигурация](#конфигурация)
- [Структура плагина](#структура-плагина)
- [Как это работает](#как-это-работает)
- [Локализация](#локализация)
- [Использование в своих расширениях](#использование-в-своих-расширениях)
- [Тестовая страница](#тестовая-страница)
- [Обновление](#обновление)
- [Удаление](#удаление)
- [Известные ограничения](#известные-ограничения)
- [Отладка](#отладка)
- [Лог изменений](#лог-изменений)
- [Лицензия](#лицензия)
- [Ссылки](#ссылки)

---

## Возможности

- Замена `cot_selectbox_date()` без правок ядра — через штатную точку расширения `cot_selectbox_date_custom()`.
- Полная обратная совместимость с `cot_import_date()`: плагин рендерит те же скрытые поля `name[year|month|day|hour|minute]`, что ждёт движок.
- Учёт часового пояса пользователя (`$usr['timezone']`) — идентично оригиналу, без сдвигов при перезаписи.
- Режимы `short` (только дата) и `long` (дата + время), настраивается через `enable_time`.
- Автоматическое подключение только на страницах, где реально есть поля даты (редактирование страниц/пользователей, поиск, страница настроек плагина), либо на всех страницах (`global_mode`), либо по собственному списку правил (`extra_pages`).
- Локализация Flatpickr — `en` (встроенная), `ru`, `uk` из `lib/l10n/`.
- Тёмная/светлая тема Flatpickr (`theme`).
- Иконка календаря в поле ввода (чистый CSS, без внешних картинок).
- Восстановление введённых значений после ошибки валидации (`cot_import_buffered()`).
- `disableMobile: true` — на мобильных открывается **наш** календарь, а не системный пикер iOS/Android.
- Уникальные имена переменных с префиксом `$uifp_` в глобальном хуке — исключены конфликты с `$cfg`, `$m`, `$e`, `$theme`, `$lang` из `common.php`.

---

## Требования

- Cotonti CMF `1.0+` (актуально для веток `0.9.24` и выше).
- PHP `8.1+` (используются `str_contains`, `??`; проверено на `8.5`).
- MySQL `5.7+` / MariaDB `10.3+` (для хранения конфига плагина — штатная таблица `cot_config`).
- Современный браузер (Vanilla JS, без полифилов).

---

## Установка

1. Скопировать папку `ui_flatpickr` в `plugins/`:

   ```
   plugins/ui_flatpickr/
   ```

2. Зайти в админку: **Расширения → Плагины**.
3. Найти `UI Flatpickr date/time picker`, установить и активировать.
4. Зайти в **Расширения → Плагины → UI Flatpickr date/time picker → Конфигурация** и настроить под себя (см. раздел «Конфигурация»).

Плагин начинает работать сразу после активации — правки шаблонов и ядра не требуются.

Проверить, что всё поднялось: открыть любую страницу редактирования, например `page.php?m=edit`, и посмотреть на поле даты — вместо трёх селектов должен быть один `<input type="text">` с иконкой календаря.

---

## Конфигурация

Доступна в админке: `admin.php?m=config&n=edit&o=plug&p=ui_flatpickr`.

| Ключ | Тип | По умолчанию | Описание |
|---|---|---|---|
| `enable_time` | radio | `1` | Показывать ли выбор времени (`hour`/`minute`). Если `0` — плагин работает как «только дата», даже в режиме `long`. |
| `global_mode` | radio | `0` | Грузить ли ресурсы и перехватывать `cot_selectbox_date()` на **всех** страницах сайта. По умолчанию — только там, где движок сам вызывает `cot_selectbox_date()`. |
| `theme` | select | `light` | Тема оформления Flatpickr: `light` (`lib/flatpickr.min.css`) или `dark` (`lib/themes/dark.css`, если файл присутствует). |
| `extra_pages` | textarea | *(пусто)* | Дополнительные расширения/страницы, где нужно подключать плагин. Формат — по строке на правило, см. ниже. |

### Формат `extra_pages`

Одна строка — одно правило. Пустые строки и строки, начинающиеся с `#`, игнорируются.

| Правило | Что означает |
|---|---|
| `market` | Все страницы расширения `market` (любое `m`) |
| `projects:edit,add` | Расширение `projects`, действия `edit` или `add` |
| `folio:*` | Расширение `folio`, любое действие |
| `*:edit` | Любое расширение, но только действие `edit` |
| `*` | Любая страница (эквивалент `global_mode=1`) |

Пример:

```
# свои расширения
market
projects:edit,add
folio:*

# любое расширение, но только edit
*:edit
```

Плагин подключится на странице, если выполнено **хотя бы одно** из условий: `global_mode=1`, встроенный список (`page.edit`/`page.add`, `users.edit`/`users.profile`, `search`, `m=other&p=ui_flatpickr`), либо совпало одно из правил `extra_pages`.

После изменения `extra_pages` — сбросить кеш Cotonti (`datas/cache/`).

### Встроенный список страниц

Если `global_mode=0` и `extra_pages` пуст, плагин подключается только на:

- `e=page&m=edit`, `e=page&m=add` — редактирование/создание страницы;
- `e=users&m=edit`, `e=users&m=profile` — редактирование профиля;
- `e=search` — поиск;
- `m=other&p=ui_flatpickr` — тестовая страница плагина.

На всех остальных — ресурсы не подключаются, `cot_selectbox_date()` работает в стандартном виде. Это снижает нагрузку на страницы, где полей даты нет.

---

## Структура плагина

```
plugins/ui_flatpickr/
├── ui_flatpickr.setup.php            # метаданные плагина + поля конфигурации
├── ui_flatpickr.global.php           # хук global: определяет, где подключать, и вешает ресурсы
├── ui_flatpickr.tools.php            # контроллер тестовой страницы в админке
├── inc/
│   └── ui_flatpickr.resources.php    # реализация cot_selectbox_date_custom()
├── js/
│   └── ui_flatpickr.js               # инициализатор Flatpickr + синхронизация скрытых полей
├── css/
│   └── ui_flatpickr.css              # минимальные правки поверх темы Flatpickr + иконка
├── lib/
│   ├── flatpickr.min.js              # библиотека (без CDN)
│   ├── flatpickr.min.css
│   ├── themes/
│   │   └── dark.css                  # опционально
│   └── l10n/
│       ├── ru.js
│       └── uk.js
├── lang/
│   ├── ui_flatpickr.en.lang.php
│   ├── ui_flatpickr.ru.lang.php
│   └── ui_flatpickr.uk.lang.php
└── tpl/
    └── ui_flatpickr.tools.tpl        # тестовая страница в админке
```

### Назначение файлов

**`ui_flatpickr.setup.php`** — метаданные плагина (Code, Name, Category, Description, Version, Date, Author, Auth_guests, Lock_guests, Auth_members, Lock_members) и секция `BEGIN_COT_EXT_CONFIG` с описанием полей конфигурации. Cotonti читает этот файл при установке/активации плагина.

**`ui_flatpickr.global.php`** — подключается через хук `global` из `system/common.php`. Определяет, нужно ли на текущей странице подключать ресурсы плагина, и вешает их через `Resources`. Использует только переменные с префиксом `$uifp_`, чтобы не затирать глобальные `$cfg`, `$m`, `$e`, `$theme`, `$lang`.

**`inc/ui_flatpickr.resources.php`** — определяет `cot_selectbox_date_custom()`. Как только эта функция определена, движок (`system/forms.php`) идёт в неё вместо своей реализации `cot_selectbox_date()`.

**`js/ui_flatpickr.js`** — Vanilla JS-инициализатор. Находит все `.ui-flatpickr-wrap`, читает `data-*`, вызывает `flatpickr()`, синхронизирует выбранное значение со скрытыми полями.

**`css/ui_flatpickr.css`** — минимальные стили: ширина обёртки, иконка календаря фоном инпута (inline SVG, без внешних картинок), подсветка фокуса.

**`lib/`** — библиотека Flatpickr и локали. Никаких CDN.

**`ui_flatpickr.tools.php`** — контроллер тестовой страницы для админки (`admin.php?m=other&p=ui_flatpickr`).

**`tpl/ui_flatpickr.tools.tpl`** — шаблон тестовой страницы.

---

## Как это работает

### 1. Точка расширения

В `system/forms.php` функция `cot_selectbox_date()` проверяет:

```php
if (function_exists('cot_selectbox_date_custom')) {
    return cot_selectbox_date_custom($utime, $mode, $name,
        $max_year, $min_year, $usertimezone, $custom_rc);
}
```

Плагин в `inc/ui_flatpickr.resources.php` определяет эту функцию. Как только она определена — движок идёт в неё вместо своей реализации. Никаких правок ядра.

### 2. Что рендерит `cot_selectbox_date_custom()`

Вместо трёх `<select>` (год/месяц/день) плагин выводит:

```html
<div class="ui-flatpickr-wrap"
     data-mode="datetime|date"
     data-name="rpagedate"
     data-min-year="2000"
     data-max-year="2030"
     data-lang="ru">
    <input type="text" class="form-control ui-flatpickr-input" value="2026-12-23 14:30">
    <input type="hidden" name="rpagedate[year]"  value="2026">
    <input type="hidden" name="rpagedate[month]" value="12">
    <input type="hidden" name="rpagedate[day]"   value="23">
    <input type="hidden" name="rpagedate[hour]"   value="14">
    <input type="hidden" name="rpagedate[minute]" value="30">
</div>
```

Скрытые поля — это ровно то, что читает `cot_import_date()` (через `cot_import($name, 'P', 'ARR')`), поэтому сохранение в БД работает без изменений.

В режиме `short` (или при `enable_time=0`) скрытые `hour` и `minute` не рендерятся, а видимый input получает формат `Y-m-d`.

### 3. Инициализация

В `js/ui_flatpickr.js`:

- находит все `.ui-flatpickr-wrap`;
- читает `data-mode`, `data-name`, `data-lang`, `data-min-year`, `data-max-year`;
- вызывает `flatpickr(input, { dateFormat, enableTime, locale, minDate, maxDate, ... })`;
- при `onChange` пишет выбранную дату в скрытые поля `name[year|month|day|hour|minute]`;
- при программном изменении скрытых полей (например, кнопкой «проставить текущую дату») обновляет значение и в Flatpickr (`fp.setDate`).

### 4. Порядок подключения скриптов

`ui_flatpickr.global.php` вешает ресурсы через `Resources` с приоритетами:

| Приоритет | Что |
|---|---|
| `60` | `lib/flatpickr.min.css` (или `themes/dark.css`) |
| `61` | `css/ui_flatpickr.css` |
| `70` | `lib/flatpickr.min.js` |
| `71` | `lib/l10n/<lang>.js` (если язык не `en`) |
| `80` | `js/ui_flatpickr.js` |

Меньшее число = раньше в очереди. Порядок гарантирован: библиотека → локализация → инициализатор.

> **Нельзя** использовать `Cot::$out['footer'] .= ...` — в Cotonti нет такого ключа, никто его не рендерит. Используется `Resources::linkFileFooter()`.

### 5. Учёт часового пояса

`cot_selectbox_date_custom()` учитывает `$usr['timezone']` точно так же, как оригинал:

```php
$utime = ($usertimezone && $utime > 0)
    ? ($utime + $usr['timezone'] * 3600)
    : $utime;
```

При сохранении `cot_import_date()` делает обратную операцию (`- $usr['timezone'] * 3600`). Без этого был бы сдвиг на N часов при каждой перезаписи.

### 6. Восстановление после ошибки валидации

Когда форма падает с ошибкой и перерисовывается, `cot_selectbox_date_custom()` получает `$utime=0` (новое значение не записано) и читает `cot_import_buffered($name, null)` — массив ранее введённых значений. Это позволяет не сбрасывать форму, как в оригинале.

---

## Локализация

- **Cotonti** — файлы в `lang/`: `ui_flatpickr.{en,ru,uk}.lang.php`. Строки `{PHP.L.ui_flatpickr_*}`.
- **Flatpickr** — файлы в `lib/l10n/`: `ru.js`, `uk.js`. Подключаются автоматически по `Cot::$usr['lang']`.

Добавить новый язык Flatpickr:

1. Положить файл локали в `lib/l10n/<code>.js` (например, `lib/l10n/de.js` из состава Flatpickr).
2. Убедиться, что `data-lang` в обёртке получает то же значение — это `Cot::$usr['lang']`.

Всё. Отдельная регистрация локали не нужна: `lib/l10n/xx.js` в конце сам делает `fp.l10ns.xx = LocaleObject`.

### Как устроено подключение локали

`ui_flatpickr.global.php`:

```php
$uifp_lang = !empty(Cot::$usr['lang']) ? Cot::$usr['lang'] : 'en';
if ($uifp_lang !== 'en') {
    $uifp_l10n_local = $uifp_lib_dir . '/l10n/' . $uifp_lang . '.js';
    if (file_exists($uifp_l10n_local)) {
        Resources::linkFileFooter($uifp_l10n_local, 'js', 71);
    }
}
```

Файл `lib/l10n/ru.js` в конце делает:

```js
fp.l10ns.ru = Russian;
```

где `fp` — это `window.flatpickr` (библиотека уже загружена с приоритетом 70). То есть `flatpickr.l10ns.ru` уже заполнен к моменту вызова `flatpickr()` в `js/ui_flatpickr.js` (приоритет 80).

В `js/ui_flatpickr.js` в `config`:

```js
locale: lang,
```

flatpickr по строке `'ru'` находит локаль в `flatpickr.l10ns`.

> **Важно:** нельзя делать `flatpickr.l10ns[lang] = window[lang].default`. В l10n-файлах `default` — это `fp.l10ns` целиком (self-reference, см. `exports.default = ru` в `ru.js`). Такая запись перезаписывает `flatpickr.l10ns.ru` на весь `flatpickr.l10ns` и ломает локаль — flatpickr откатывается на английский.

---

## Использование в своих расширениях

Если плагин активен, любой код, использующий `cot_selectbox_date()`, автоматически получает Flatpickr-виджет:

```php
$t->assign('MYDATE', cot_selectbox_date($item['item_date'], 'short', 'itemdate'));
```

Если нужно подключить плагин на страницах своего расширения (например, `market`), достаточно добавить в `extra_pages` строку `market` — плагин сам подгрузит ресурсы, и Flatpickr появится на всех полях даты этого расширения.

Если используется своё поле даты (не через `cot_selectbox_date()`), Flatpickr инициализируется вручную — обёртка `.ui-flatpickr-wrap` должна содержать тот же набор скрытых полей, что описано выше.

Пример ручной разметки:

```html
<div class="ui-flatpickr-wrap"
     data-mode="date"
     data-name="mydate"
     data-min-year="2000"
     data-max-year="2030"
     data-lang="ru">
    <input type="text" class="form-control ui-flatpickr-input" value="">
    <input type="hidden" name="mydate[year]"  value="">
    <input type="hidden" name="mydate[month]" value="">
    <input type="hidden" name="mydate[day]"   value="">
</div>
```

После вставки этой разметки в шаблон `js/ui_flatpickr.js` сам найдёт `.ui-flatpickr-wrap` и инициализирует Flatpickr.

---

## Тестовая страница

В админке: `admin.php?m=other&p=ui_flatpickr`.

Показывает три поля даты — `short`, `long` и пустое — можно проверить, что плагин работает, не трогая рабочие разделы.

Доступ — только администраторам плагина (`cot_auth('plug', 'ui_flatpickr')`).

---

## Обновление

1. Скачать новую версию из репозитория.
2. Заменить содержимое `plugins/ui_flatpickr/`, **кроме** файла конфигурации (конфиг хранится в БД; если делались ручные правки — сохранить их).
3. Сбросить кеш Cotonti: удалить `datas/cache/*` (или `admin.php?m=cache` → «Очистить»).

---

## Удаление

1. Деактивировать плагин в админке (**Расширения → Плагины → UI Flatpickr → Деактивировать**).
2. Удалить папку `plugins/ui_flatpickr/`.
3. Запись плагина из `cot_plugins`/`cot_config` удаляется автоматически при деинсталляции через админку.

После деактивации `cot_selectbox_date()` возвращается к стандартному виду (три селекта), поскольку `cot_selectbox_date_custom()` больше не определена.

---

## Известные ограничения

- **Flatpickr поддерживает не все языки.** Если для `Cot::$usr['lang']` нет файла в `lib/l10n/`, виджет откатится на английский — это не сломает форму, просто подписи будут на английском.
- **Native mobile datepicker отключён.** Плагин ставит `disableMobile: true`, чтобы на iOS/Android открывался именно Flatpickr, а не системный пикер. Если нужен системный — в `js/ui_flatpickr.js` найти в `config` строку `disableMobile: true` и удалить её.
- **`enable_time` работает только для режима `long`.** В `short`-режиме hour/minute не рендерятся, даже если `enable_time=1`.
- **`theme=dark`** берёт `lib/themes/dark.css`. Если файла нет — откатится на `lib/flatpickr.min.css`. Положить `dark.css` в `lib/themes/`, если нужна тёмная тема.
- **Плагин не перехватывает `cot_selectbox_date()` в админке**, если выключен `global_mode=1` — по умолчанию только `page`, `users`, `search`, `m=other`. Если нужно в админке — использовать `extra_pages` или `global_mode=1`.
- **На страницах, где не вызывается `cot_selectbox_date()`**, ресурсы плагина не подключаются (при `global_mode=0`). Это нормально — виджет не нужен, если нет полей даты.

---

## Отладка

### Календарь не появляется

1. Открыть `Ctrl+U` на странице, где поле даты.
2. Поиск по `flatpickr.min.js` — скрипт должен присутствовать в `<head>` или `<footer>`.
3. Поиск по `ui_flatpickr.js` — инициализатор тоже должен быть.
4. Поиск по `ui-flatpickr-wrap` — обёртка должна быть в HTML.

Если чего-то из этого нет — плагин не подключил ресурсы: проверить конфиг (`global_mode`, `extra_pages`) или убедиться, что `cot_selectbox_date()` вообще вызывается на этой странице.

### Календарь на английском, хотя `Cot::$usr['lang']` = `ru`

1. Открыть в браузере `https://<сайт>/plugins/ui_flatpickr/lib/l10n/ru.js` — файл должен открываться (не 404).
2. В исходнике страницы проверить порядок `<script>`: `flatpickr.min.js` должен идти **выше** `ru.js`, а `ui_flatpickr.js` — **ниже**.
3. Если порядок нарушен — проблема в `Resources::linkFileFooter()`. Приоритеты в `ui_flatpickr.global.php` должны быть `70` (библиотека) < `71` (l10n) < `80` (инициализатор).

### Виджет не открывается на мобильном

Убедиться, что в `js/ui_flatpickr.js` в `var config = { ... }` есть строка `disableMobile: true,`. Без неё Flatpickr на мобильных превращает `<input type="text">` в `<input type="date">` и открывает системный пикер вместо своего.

### Ошибка `Undefined array key "footer"`

Значит, где-то остался старый код `Cot::$out['footer'] .= ...`. В Cotonti такого ключа нет — используется `Resources::linkFileFooter()`.

### Warning про `$cfg` после хука `global`

Значит, в `ui_flatpickr.global.php` есть переменная `$cfg` (без префикса `$uifp_`). Файл подключается через `include` в области видимости `common.php`, где `$cfg` — глобальная переменная, на которую ссылается `Cot::$cfg`. Перезапись `$cfg` ломает всё, что идёт после хука. Все переменные в `global.php` должны иметь префикс `$uifp_`.

---

## Лог изменений

### 1.0.0 (2026-12-23)

- Первый публичный релиз.
- Перехват `cot_selectbox_date()` через `cot_selectbox_date_custom()`.
- Локальные ассеты (без CDN): Flatpickr 4.6.13, локали `ru`, `uk`.
- Конфиг: `enable_time`, `global_mode`, `theme`, `extra_pages`.
- Иконка календаря в поле даты (inline SVG, чистый CSS).
- Восстановление значений после ошибки валидации (`cot_import_buffered()`).
- `disableMobile: true` для мобильных.
- Тестовая страница в админке (`admin.php?m=other&p=ui_flatpickr`).

---

## Лицензия

BSD — см. файл `LICENSE.txt` в репозитории. Используемая библиотека [Flatpickr](https://github.com/flatpickr/flatpickr) распространяется под MIT.

---

## Ссылки

- Репозиторий: https://github.com/webitproff/ui_flatpickr-cotonti
- Flatpickr: https://flatpickr.js.org/
- Cotonti CMF: https://github.com/Cotonti/Cotonti
- Автор: https://github.com/webitproff
