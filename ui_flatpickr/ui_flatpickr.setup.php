<?php
/* ====================
[BEGIN_COT_EXT]
Code=ui_flatpickr
Name=UI Flatpickr date/time picker
Category=interface
Description=Replaces cot_selectbox_date() with Flatpickr calendar
Version=1.0.0
Date=2026-12-23
Author=webitproff
Copyright=webitproff
Notes=
Auth_guests=R
Lock_guests=W2345A
Auth_members=R
Lock_members=W
[END_COT_EXT]

[BEGIN_COT_EXT_CONFIG]
enable_time=01:radio::1:Enable time picker
global_mode=02:radio::0:Load on every page (not only edit forms)
theme=03:select:light,dark:light:Flatpickr theme
extra_pages=04:textarea:::Extra extensions/pages to load on (one per line: ext | ext:action | ext:a1,a2 | *:action)
[END_COT_EXT_CONFIG]

/*
 * Метаданные плагина для системы расширений Cotonti.
 * Формат BEGIN_COT_EXT...END_COT_EXT — стандартный,
 * Файл: plugins/ui_flatpickr/ui_flatpickr.setup.php
 *
 * Code=ui_flatpickr        — код плагина (папка plugins/ui_flatpickr/)
 * Name                     — отображаемое имя в админке
 * Category=interface       — категория расширения
 * Description              — описание
 * Version / Date / Author  — версия, дата, автор
 * Auth_guests=R            — гости могут читать
 * Lock_guests=W2345A       — блокировка записи в админке для гостей
 * Auth_members=R           — пользователи могут читать
 * Lock_members=W           — блокировка записи в админке
 *
 * Конфиг:
 *   enable_time — показывать ли hour/minute (иначе только дата)
 *   global_mode — грузить ли ресурсы на всех страницах,
 *                 а не только на page/users/search/tools
 *   theme       — light или dark CSS Flatpickr
 */

if (!defined('COT_CODE')) { die('Wrong URL'); }