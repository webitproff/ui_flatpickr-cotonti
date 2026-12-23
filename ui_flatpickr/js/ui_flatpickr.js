/**
 * UI Flatpickr integration for Cotonti CMF.
 *
 * ЗАДАЧА: инициализировать Flatpickr на видимом input и синхронизировать
 * скрытые поля name[year|month|day|hour|minute], которые читает
 * cot_import_date() (system/functions.php:785+).
 *
 * Без jQuery — чистый Vanilla JS. В теме jQuery есть, но это не обязательно
 * для Flatpickr; Flatpickr сам по себе Vanilla.
 */
(function () {
    'use strict';

    function initFlatpickr(wrap) {
        var input = wrap.querySelector('.ui-flatpickr-input');
        if (!input) return;
        if (typeof flatpickr === 'undefined') return;   /* библиотека не загрузилась */

        /*
         * Читаем data-* из обёртки, которую сгенерировал PHP-код
         * (inc/ui_flatpickr.resources.php).
         */
        var enableTime = wrap.dataset.mode === 'datetime';
        var baseName   = wrap.dataset.name;
        var minYear    = parseInt(wrap.dataset.minYear, 10) || 0;
        var maxYear    = parseInt(wrap.dataset.maxYear, 10) || 0;
        var lang       = wrap.dataset.lang || 'en';

        /*
         * Про локаль.
         *
         * Файл lib/l10n/ru.js (он подключается с приоритетом 71, ДО этого
         * скрипта, приоритет 80) в конце сам делает:
         *
         *     fp.l10ns.ru = Russian;
         *
         * где fp = window.flatpickr (библиотека уже загружена, приоритет 70).
         *
         * То есть flatpickr.l10ns.ru УЖЕ ЗАПОЛНЕН. Нам ничего в l10ns
         * записывать НЕ НАДО — передаём строку 'ru' в config.locale, и
         * flatpickr сам найдёт её в flatpickr.l10ns.
         *
         * Раньше здесь был блок, который делал
         *     flatpickr.l10ns[lang] = window[lang].default
         * а window.ru.default — это весь fp.l10ns (self-reference,
         * см. exports.default = ru в ru.js), т.е. он перезаписывал
         * flatpickr.l10ns.ru на весь flatpickr.l10ns и ломал локаль.
         * Этот блок удалён.
         */

        /* Поиск скрытого поля по суффиксу. baseName — то же, что в PHP $name. */
        function getField(k) {
            return wrap.querySelector('input[name="' + baseName + '[' + k + ']"]');
        }
        var F = {
            year:   getField('year'),
            month:  getField('month'),
            day:    getField('day'),
            hour:   getField('hour'),
            minute: getField('minute')
        };

        /*
         * Собираем начальную дату из скрытых полей.
         * Это то, что PHP положил при рендере (значение из БД или
         * сохранённое после ошибки валидации).
         */
        var y = F.year  ? parseInt(F.year.value, 10)  : 0;
        var m = F.month ? parseInt(F.month.value, 10) : 0;
        var d = F.day   ? parseInt(F.day.value, 10)   : 0;
        var initDate = (y > 0 && m > 0 && d > 0) ? new Date(y, m - 1, d) : null;
        if (initDate && F.hour && F.minute) {
            initDate.setHours(
                parseInt(F.hour.value, 10)   || 0,
                parseInt(F.minute.value, 10) || 0
            );
        }

        /*
         * Конфиг Flatpickr.
         * dateFormat 'Y-m-d H:i' совпадает с тем, что мы рендерим в value="".
         * time_24hr — 24-часовой формат (в Cotonti время в 24ч).
         * allowInput — разрешить ручной ввод (для копипаста).
         * locale — язык календаря; flatpickr.l10ns[lang] уже заполнен
         *          самим l10n-файлом (см. комментарий выше).
         * onChange — ГЛАВНОЕ: при выборе даты обновляем скрытые поля.
         */
        var config = {
            dateFormat: enableTime ? 'Y-m-d H:i' : 'Y-m-d',
            enableTime: enableTime,
            time_24hr:  true,
            allowInput: true,
            locale: lang,
            defaultDate: initDate,
            onChange: function (selectedDates) {
                if (!selectedDates.length) {
                    /* Пользователь очистил поле — обнуляем скрытые.
                       cot_import_date вернёт null → в БД 0. */
                    ['year', 'month', 'day', 'hour', 'minute'].forEach(function (k) {
                        if (F[k]) F[k].value = '';
                    });
                    return;
                }
                var dt = selectedDates[0];
                if (F.year)   F.year.value   = dt.getFullYear();
                if (F.month)  F.month.value  = dt.getMonth() + 1;   /* JS месяц 0-11 */
                if (F.day)    F.day.value    = dt.getDate();
                /* Часы/минуты в формате 00-23 / 00-59 с ведущим нулём —
                   как в оригинальном <select> (forms.php). */
                if (F.hour)   F.hour.value   = ('0' + dt.getHours()).slice(-2);
                if (F.minute) F.minute.value = ('0' + dt.getMinutes()).slice(-2);
            }
        };

        /*
         * minDate/maxDate — из параметров $min_year/$max_year, которые
         * движок передаёт в cot_selectbox_date(). В оригинале они шли
         * в range($max_year, $min_year, -1) для селекта года.
         */
        if (minYear > 0 && maxYear > 0) {
            config.minDate = new Date(minYear, 0, 1);
            config.maxDate = new Date(maxYear, 11, 31);
        }

        var fp = flatpickr(input, config);

        /*
         * Обратная синхронизация: если кто-то (другой скрипт) программно
         * меняет скрытые поля — обновляем и Flatpickr. Нужно для сценариев
         * типа «кнопка проставить текущую дату».
         */
        ['year', 'month', 'day', 'hour', 'minute'].forEach(function (k) {
            if (!F[k]) return;
            F[k].addEventListener('change', function () {
                var yy = F.year  ? parseInt(F.year.value, 10)  : 0;
                var mm = F.month ? parseInt(F.month.value, 10) : 0;
                var dd = F.day   ? parseInt(F.day.value, 10)   : 0;
                if (yy > 0 && mm > 0 && dd > 0) {
                    var nd = new Date(yy, mm - 1, dd);
                    if (F.hour && F.minute) {
                        nd.setHours(
                            parseInt(F.hour.value, 10)   || 0,
                            parseInt(F.minute.value, 10) || 0
                        );
                    }
                    fp.setDate(nd, false);
                }
            });
        });
    }

    function boot() {
        document.querySelectorAll('.ui-flatpickr-wrap').forEach(initFlatpickr);
    }

    /*
     * Запуск после загрузки DOM. Flatpickr подключается в футере
     * (Resources::linkFileFooter), поэтому к моменту DOMContentLoaded
     * он уже должен быть. Если нет — boot выполнится, но initFlatpickr
     * выйдет по typeof flatpickr === 'undefined'.
     */
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();