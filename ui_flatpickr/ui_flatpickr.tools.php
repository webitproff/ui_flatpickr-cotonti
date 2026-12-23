<?php
/* ====================
[BEGIN_COT_EXT]
Hooks=tools
[END_COT_EXT]
==================== */

/*
 * Тестовая страница в админке: index.php?m=other&p=ui_flatpickr
 * Стандартный паттерн Cotonti для админ-инструментов
 * (см. ui_datetime.tools.php).
 */

defined('COT_CODE') or die('Wrong URL');

/*
 * Проверка прав: доступ только администраторам плагина.
 * cot_auth('plug', ...) — стандартная функция.
 * cot_block() — выброс 403 если условие false.
 */
list(Cot::$usr['auth_read'], Cot::$usr['auth_write'], Cot::$usr['isadmin']) =
    cot_auth('plug', 'ui_flatpickr');
cot_block(Cot::$usr['isadmin']);

/*
 * Подключаем cot_selectbox_date() — её и будем вызывать в демо-форме.
 * Функция при этом автоматически уйдёт в cot_selectbox_date_custom()
 * (наш перехват в inc/resources.php).
 */
require_once cot_incfile('forms');

/*
 * Загружаем шаблон из plugins/ui_flatpickr/tpl/ui_flatpickr.tools.tpl.
 * cot_tplfile($name, 'plug') — стандартный резолвер шаблонов.
 */
$tt = new XTemplate(cot_tplfile('ui_flatpickr.tools', 'plug', true));

/*
 * Три вызова — три режима:
 *   'short' — только дата (без hour/minute)
 *   'long'  — дата+время (полный)
 *   utime=0 — пустая дата (проверка ветки cot_import_buffered + 0)
 */
$tt->assign([
    'TEST_DATE_SHORT' => cot_selectbox_date(Cot::$sys['now'], 'short', 'testdate'),
    'TEST_DATE_LONG'  => cot_selectbox_date(Cot::$sys['now'], 'long',  'testdatetime'),
    'TEST_DATE_EMPTY' => cot_selectbox_date(0, 'long', 'testempty'),
]);

/*
 * Парсим блок MAIN и отдаём в переменную $pluginBody —
 * именно её админ-обёртка Cotonti выводит на странице плагина.
 */
$tt->parse('MAIN');
$pluginBody = $tt->text('MAIN');

