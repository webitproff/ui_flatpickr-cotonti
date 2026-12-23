<?php
/*
 * Реализация cot_selectbox_date_custom().
 * Подключается из ui_flatpickr.global.php через:
 *     require_once cot_incfile('ui_flatpickr', 'plug', 'resources');
 * cot_incfile с type='plug' и part='resources' резолвит путь:
 *     plugins/ui_flatpickr/inc/ui_flatpickr.resources.php
 * (см. system/functions.php, cot_incfile).
 *
 * ЗАЧЕМ: system/forms.php:274-276 в cot_selectbox_date():
 *     if (function_exists('cot_selectbox_date_custom')) {
 *         return cot_selectbox_date_custom($utime, $mode, $name,
 *             $max_year, $min_year, $usertimezone, $custom_rc);
 *     }
 * Как только функция определена — движок идёт в неё вместо своей
 * реализации. Это штатная точка расширения Cotonti.
 *
 * ФОРМАТ ОБРАТНОЙ СОВМЕСТИМОСТИ:
 * Движок читает данные формы через cot_import_date($name, ...),
 * который делает cot_import($name, $source, 'ARR') — т.е. ждёт
 * POST-массив с ключами year, month, day, hour, minute.
 * Значит, мы ОБЯЗАНЫ отрендерить скрытые поля с такими именами:
 *     {$name}[year], {$name}[month], {$name}[day],
 *     {$name}[hour], {$name}[minute]
 * Иначе cot_import_date вернёт null и дата в БД не запишется.
 */

if (!defined('COT_CODE')) { die('Wrong URL'); }

if (!function_exists('cot_selectbox_date_custom')) {

    /**
     * Замена cot_selectbox_date().
     *
     * @param int    $utime         Unix timestamp из БД или 0 (новая запись)
     * @param string $mode          'long' (дата+время) или 'short' (только дата)
     * @param string $name          Базовое имя поля (rpagedate, rpagebegin, ...)
     * @param int    $max_year      Макс. год (для Flatpickr minDate/maxDate)
     * @param int    $min_year      Мин. год
     * @param bool   $usertimezone  Учитывать ли $usr['timezone']
     * @param string $custom_rc     Имя кастомного $R-ресурса. Плагин
     *                              его игнорирует: наш HTML не собирается
     *                              через cot_rc(), потому что cot_rc()
     *                              использует $R-шаблоны, а нам нужен
     *                              другой HTML (input+hidden, а не
     *                              select-ы). В 7-м параметре extrafields
     *                              передаёт field_html — что именно там
     *                              лежит (имя ресурса или готовая
     *                              строка), по твоим файлам подтвердить
     *                              не могу; безопаснее игнорировать,
     *                              чтобы не сломать вывод.
     * @return string HTML
     */
    function cot_selectbox_date_custom(
        $utime,
        $mode = 'long',
        $name = '',
        $max_year = 2030,
        $min_year = 2000,
        $usertimezone = true,
        $custom_rc = ''
    ) {
        global $usr;

        $cfg = Cot::$cfg['plugin']['ui_flatpickr'];

        /* Показывать ли время. В 'short' режиме hour/minute не рендерим. */
        $showTime = !empty($cfg['enable_time']) && $mode !== 'short';

        /*
         * Учёт часового пояса — ТОЧНО как в оригинале
         * (system/forms.php:288):
         *     $utime = ($usertimezone && $utime > 0)
         *            ? ($utime + $usr['timezone'] * 3600)
         *            : $utime;
         * Обратная операция в cot_import_date:
         *     $timestamp -= Cot::$usr['timezone'] * 3600;
         * Иначе будет сдвиг на N часов при каждой перезаписи.
         */
        $utime = ($usertimezone && $utime > 0)
            ? ($utime + $usr['timezone'] * 3600)
            : $utime;

        /* Пять компонентов даты/времени */
        $s_year = $s_month = $s_day = $s_hour = $s_minute = '';

        if ($utime > 0) {
            /* Как в оригинале: разбор через date('Y-m-d-H-i', $utime) */
            list($s_year, $s_month, $s_day, $s_hour, $s_minute) =
                explode('-', @date('Y-m-d-H-i', $utime));
        } else {
            /*
             * Ветка utime=0 — новая запись или пустая дата.
             * В оригинале (forms.php:296-306) движок читает
             * cot_import_buffered($name, null) — массив ранее
             * введённых значений после ошибки валидации,
             * чтобы не сбрасывать форму.
             */
            $buffered = cot_import_buffered($name, null);
            if (is_array($buffered)) {
                $s_year   = $buffered['year']   ?? '';
                $s_month  = $buffered['month']  ?? '';
                $s_day    = $buffered['day']    ?? '';
                $s_hour   = ($buffered['hour'] ?? 0) > 0 ? $buffered['hour'] : '01';
                $s_minute = $buffered['minute'] ?? '00';
            }
        }

        /*
         * Экранирование для value="" в hidden-полях.
         * Источник $s_* может быть из cot_import_buffered() —
         * фильтрует ли она HTML, по твоим файлам не подтверждено.
         * Экранируем всегда.
         */
        $eYear   = htmlspecialchars((string)$s_year,   ENT_QUOTES, 'UTF-8');
        $eMonth  = htmlspecialchars((string)$s_month,  ENT_QUOTES, 'UTF-8');
        $eDay    = htmlspecialchars((string)$s_day,    ENT_QUOTES, 'UTF-8');
        $eHour   = htmlspecialchars((string)$s_hour,   ENT_QUOTES, 'UTF-8');
        $eMinute = htmlspecialchars((string)$s_minute, ENT_QUOTES, 'UTF-8');

        /*
         * Строка для видимого input. Формат 'Y-m-d' или 'Y-m-d H:i'.
         * Совпадает с Flatpickr dateFormat в JS.
         */
        $display = '';
        if ($s_year && $s_month && $s_day) {
            $display = sprintf('%04d-%02d-%02d', (int)$s_year, (int)$s_month, (int)$s_day);
            if ($showTime) {
                $display .= sprintf(
                    ' %02d:%02d',
                    $s_hour   !== '' ? (int)$s_hour   : 0,
                    $s_minute !== '' ? (int)$s_minute : 0
                );
            }
        }

        /*
         * Уникальный id для input. База — имя без скобок
         * (как в forms.php:291, $rc_name). Хэш — чтобы id были
         * уникальны при двух полях с одинаковым именем в разных
         * формах на одной странице.
         */
        $rc_name = preg_match('#^(\w+)\[(.*?)\]$#', $name, $mt) ? $mt[1] : $name;
        $uid = 'ui_fp_' . preg_replace('/[^a-z0-9]/i', '_', $rc_name)
             . '_' . substr(md5($name . microtime()), 0, 8);
        $escName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        /*
         * Обёртка .ui-flatpickr-wrap — JS цепляется за неё.
         * data-* атрибуты:
         *   mode     — 'date' или 'datetime' (передаётся в enableTime)
         *   name     — базовое имя для поиска скрытых полей в JS
         *   min-year / max-year — minDate/maxDate Flatpickr
         */
		$h  = '<div class="ui-flatpickr-wrap"'
			. ' data-mode="' . ($showTime ? 'datetime' : 'date') . '"'
			. ' data-name="' . $escName . '"'
			. ' data-min-year="' . (int)$min_year . '"'
			. ' data-max-year="' . (int)$max_year . '"'
			. ' data-lang="' . htmlspecialchars(Cot::$usr['lang'], ENT_QUOTES, 'UTF-8') . '">';

        /* Видимый input, на который инициализируется Flatpickr */
        $h .= '<input type="text" class="form-control ui-flatpickr-input"'
            . ' id="' . $uid . '"'
            . ' value="' . htmlspecialchars($display, ENT_QUOTES, 'UTF-8') . '"'
            . ' autocomplete="off">';

        /*
         * Скрытые поля — их читает cot_import_date() (ARR).
         * Имена ТОЧНО совпадают с тем, что ждёт движок:
         *     name[year], name[month], name[day], name[hour], name[minute]
         */
        $h .= '<input type="hidden" name="' . $escName . '[year]"  value="' . $eYear  . '">';
        $h .= '<input type="hidden" name="' . $escName . '[month]" value="' . $eMonth . '">';
        $h .= '<input type="hidden" name="' . $escName . '[day]"   value="' . $eDay   . '">';

        if ($showTime) {
            $h .= '<input type="hidden" name="' . $escName . '[hour]"   value="' . $eHour   . '">';
            $h .= '<input type="hidden" name="' . $escName . '[minute]" value="' . $eMinute . '">';
        }

        $h .= '</div>';

        return $h;
    }
}