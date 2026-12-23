<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=global
[END_COT_EXT]
==================== */

/*
 * ВАЖНО: этот файл подключается через include из common.php:
 *     foreach (cot_getextplugins('global') as $pl) { include $pl; }
 * Значит, он выполняется В ОБЛАСТИ ВИДИМОСТИ common.php,
 * где $cfg — глобальная переменная, на которую ссылается Cot::$cfg
 * (Cot::init(): self::$cfg =& $cfg).
 *
 * Если здесь написать $cfg = ... — перезапишется глобальный $cfg
 * и Cot::$cfg. После этого $cfg['system_dir'], $cfg['plugins_dir'],
 * $cfg['debug_mode'] исчезнут, и любой код, который их использует
 * после global-хука (например, admin.php:26), упадёт с
 * Undefined array key.
 *
 * Поэтому ВСЕ переменные здесь — с префиксом $uifp_ (ui_flatpickr).
 */
// Файл plugins/ui_flatpickr/ui_flatpickr.global.php
if (!defined('COT_CODE')) { die('Wrong URL'); }

/* Подключаем файл с определением cot_selectbox_date_custom().
   cot_incfile('ui_flatpickr','plug','resources') резолвит в:
       plugins/ui_flatpickr/inc/ui_flatpickr.resources.php
   Внутри resources.php определение функции — в function scope,
   там $cfg локальный, глобальный $cfg не трогается. */
require_once cot_incfile('ui_flatpickr', 'plug', 'resources');

/* Настройки плагина. Уникальное имя $uifp_cfg — НЕ $cfg! */
$uifp_cfg = isset(Cot::$cfg['plugin']['ui_flatpickr'])
    ? Cot::$cfg['plugin']['ui_flatpickr']
    : [];

/* Текущий модуль/действие — стандартные GET-параметры Cotonti.
   Уникальные имена $uifp_m, $uifp_e, чтобы не затирать $m/$e из common.php. */
$uifp_m = cot_import('m', 'G', 'ALP', 24);
$uifp_e = cot_import('e', 'G', 'ALP', 24);


/* На каких страницах подключать плагин.
   global_mode=1 — везде; иначе только там, где реально есть поля даты:
   page.edit/page.add, users.edit/users.profile, поиск, страница настроек. */
$uifp_allowed = !empty($uifp_cfg['global_mode'])
    || ($uifp_e === 'page'  && in_array($uifp_m, ['edit', 'add']))
    || ($uifp_e === 'users' && in_array($uifp_m, ['edit', 'profile']))
    || ($uifp_e === 'search')
    || ($uifp_m === 'other' && cot_import('p', 'G', 'ALP') === 'ui_flatpickr');

/* Дополнительные расширения из конфига (textarea extra_pages).
   Одна строка = одно правило:
       ext             — все действия расширения ext
       ext:action      — ext + конкретное действие
       ext:a1,a2       — ext + список действий
       *:action        — любое расширение + это действие
       *               — любая страница (эквивалент global_mode=1)
   Пустые строки и строки, начинающиеся с #, игнорируются.
   Пример:
       market
       projects:edit,add
       folio:*
       *:edit
*/
/* 
Как пользоваться в админке

в admin.php?m=config&n=edit&o=plug&p=ui_flatpickr → поле Extra extensions/pages — впишите, например:


market
projects:edit,add
folio:*
*:edit

    market — грузить на всех страницах market (любое m)

    projects:edit,add — только e=projects + m=edit или m=add

    folio:* — e=folio, любое m

    *:edit — любое расширение, но только m=edit

 */

if (!$uifp_allowed && !empty($uifp_cfg['extra_pages'])) {
    $uifp_extra = preg_split('#[\r\n]+#', (string)$uifp_cfg['extra_pages']);
    foreach ($uifp_extra as $uifp_rule) {
        $uifp_rule = trim($uifp_rule);
        if ($uifp_rule === '' || $uifp_rule[0] === '#') {
            continue;
        }
        $uifp_parts = explode(':', $uifp_rule, 2);
        $uifp_ext   = trim($uifp_parts[0]);
        $uifp_acts  = isset($uifp_parts[1]) ? trim($uifp_parts[1]) : '';

        /* Совпадение по расширению ('*' — любое) */
        if ($uifp_ext !== '*' && $uifp_ext !== $uifp_e) {
            continue;
        }
        /* Без action или '*' — подходит любое действие */
        if ($uifp_acts === '' || $uifp_acts === '*') {
            $uifp_allowed = true;
            break;
        }
        /* Точное совпадение по $uifp_m */
        $uifp_mList = array_map('trim', explode(',', $uifp_acts));
        if (in_array($uifp_m, $uifp_mList, true)) {
            $uifp_allowed = true;
            break;
        }
    }
}

if (!$uifp_allowed) {
    return;
}

/* =========================================================
 * Пути к локальным файлам Flatpickr.
 *
 * Всё лежит внутри плагина, CDN не используется:
 *   plugins/ui_flatpickr/lib/flatpickr.min.css
 *   plugins/ui_flatpickr/lib/flatpickr.min.js
 *   plugins/ui_flatpickr/lib/l10n/ru.js
 *   plugins/ui_flatpickr/lib/l10n/uk.js
 *
 * Cot::$cfg['plugins_dir'] обычно равен 'plugins' (относительно корня
 * сайта), поэтому пути ниже совпадают с реальным расположением файлов
 * и корректно резолвятся и в file_exists(), и в Resources::*.
 * ========================================================= */
$uifp_lib_dir = Cot::$cfg['plugins_dir'] . '/ui_flatpickr/lib';

/* Тема Flatpickr. Уникальное имя $uifp_theme — НЕ $theme,
   т.к. common.php уже задал $theme = $usr['theme'].

   Если в настройках выбрана тёмная тема, пробуем взять
   lib/themes/dark.css (если файл есть), иначе откатываемся
   на стандартный lib/flatpickr.min.css. */
$uifp_theme = !empty($uifp_cfg['theme']) ? $uifp_cfg['theme'] : 'light';

$uifp_css_lib = $uifp_lib_dir . '/flatpickr.min.css';
if ($uifp_theme === 'dark') {
    $uifp_dark_css = $uifp_lib_dir . '/themes/dark.css';
    if (file_exists($uifp_dark_css)) {
        $uifp_css_lib = $uifp_dark_css;
    }
}

$uifp_js_lib    = $uifp_lib_dir . '/flatpickr.min.js';
$uifp_local_css = Cot::$cfg['plugins_dir'] . '/ui_flatpickr/css/ui_flatpickr.css';
$uifp_local_js  = Cot::$cfg['plugins_dir'] . '/ui_flatpickr/js/ui_flatpickr.js';

/* =========================================================
 * CSS.
 *
 * Раньше CDN-стили инжектились в Cot::$out['head']. Теперь
 * всё локальное — кладём через Resources::addFile, как это
 * сделано в теме для bootstrap.
 *
 * Приоритеты (меньше — раньше в <head>):
 *   60 — библиотека Flatpickr (flatpickr.min.css / dark.css)
 *   61 — наши правки поверх темы (ui_flatpickr.css)
 * ========================================================= */
if (file_exists($uifp_css_lib)) {
    Resources::addFile($uifp_css_lib, 'css', 60);
}
Resources::addFile($uifp_local_css, 'css', 61);

/* =========================================================
 * JS.
 *
 * ВАЖНО: раньше здесь было Cot::$out['footer'] .= '<script ...>'.
 * Ключа Cot::$out['footer'] в Cotonti НЕ СУЩЕСТВУЕТ — его никто
 * не рендерит (см. system/footer.php: используется только
 * Cot::$out['footer_rc'], который собирается через
 * Resources::renderFooter() из очередей Resources).
 * Результат был двойной:
 *   1) PHP 8+ ронял warning Undefined array key "footer";
 *   2) JS-библиотека вообще не попадала на страницу.
 *
 * Правильный способ — Resources::linkFileFooter().
 * Порядок загрузки задаётся приоритетом (меньше — раньше):
 *   70 — flatpickr.min.js       (библиотека)
 *   71 — l10n/<lang>.js         (локализация)
 *   80 — ui_flatpickr.js        (наш инициализатор, ПОСЛЕ библиотеки)
 * ========================================================= */

/* Локальная библиотека Flatpickr — в футер, приоритет 70. */
if (file_exists($uifp_js_lib)) {
    Resources::linkFileFooter($uifp_js_lib, 'js', 70);
}

/* Локализация Flatpickr для не-английского языка.
   $uifp_lang — НЕ $lang (в common.php $lang = $usr['lang']).
   Берём только из локальной папки lib/l10n/; если файла нет —
   просто пропускаем (интерфейс Flatpickr останется английским,
   это не критично). Приоритет 71 — между библиотекой и инициализатором. */
$uifp_lang = !empty(Cot::$usr['lang']) ? Cot::$usr['lang'] : 'en';
if ($uifp_lang !== 'en') {
    $uifp_l10n_local = $uifp_lib_dir . '/l10n/' . $uifp_lang . '.js';
    if (file_exists($uifp_l10n_local)) {
        Resources::linkFileFooter($uifp_l10n_local, 'js', 71);
    }
}

/* Наш JS-инициализатор — через Resources::linkFileFooter
   (как в теме для bootstrap.bundle и select2).
   Приоритет 80 — гарантированно после flatpickr.min.js и l10n. */
Resources::linkFileFooter($uifp_local_js, 'js', 80);