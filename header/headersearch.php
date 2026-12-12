<form id="header-search" class="header-search" action="/admin_dela.php" method="get" role="search" aria-label="Общий поиск">
    <button class="header-search-mode" id="header-search-mode" type="button" aria-pressed="false" aria-label="Режим поиска счетов" title="Переключить между организациями и счетами">
        <span id="header-search-mode-label">Организации</span>
        <span class="glyphicon glyphicon-transfer" aria-hidden="true"></span>
    </button>
    <input class="serchtext" id="searchs" type="search" name="inn" placeholder="Введите Название или ИНН" aria-label="Название или ИНН" aria-controls="serchog" autocomplete="off" required>
    <input type="hidden" name="naim" value="">
    <input type="hidden" name="kpp" value="">
    <input type="hidden" name="ogrn" value="">
    <input type="hidden" name="email" value="">
    <button class="btn btn-danger btn-xs" id="schetsubmit" type="button" aria-label="Очистить поиск" hidden><span class="glyphicon glyphicon-remove" aria-hidden="true"></span></button>
    <button class="btn btn-primary btn-xs" type="submit" name="serchsubmit" aria-label="Выполнить поиск"><span class="glyphicon glyphicon-search" aria-hidden="true"></span></button>
    <div id="serchog" aria-live="polite" hidden></div>
</form>
<script src="/js/header-search.js?v=invoice-number-results"></script>
