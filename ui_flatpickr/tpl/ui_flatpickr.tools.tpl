<!-- BEGIN: MAIN -->
<!--
    Шаблон тестовой страницы. 
	Ничего не сохраняет, а просто показывает работает или нет ui_flatpickr.
	Стили — Bootstrap 5.3 (в теме уже должен быть подключён).
    {PHP.L.ui_flatpickr_*} — языковые строки из lang/ui_flatpickr.*.lang.php.
    {TEST_DATE_*} — переменные, которые присваивает ui_flatpickr.tools.php.
-->
<div class="card">
    <div class="card-body">
        <h4 class="card-title">{PHP.L.ui_flatpickr_title}</h4>

        <div class="mb-3">
            <label class="form-label">{PHP.L.ui_flatpickr_test_short}</label>
            <div>{TEST_DATE_SHORT}</div>
        </div>

        <div class="mb-3">
            <label class="form-label">{PHP.L.ui_flatpickr_test_long}</label>
            <div>{TEST_DATE_LONG}</div>
        </div>

        <div class="mb-3">
            <label class="form-label">{PHP.L.ui_flatpickr_test_empty}</label>
            <div>{TEST_DATE_EMPTY}</div>
        </div>
    </div>
</div>
<!-- END: MAIN -->