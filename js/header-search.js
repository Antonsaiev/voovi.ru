(function ($) {
    var form = $('#header-search');
    var field = $('#searchs');
    var modeButton = $('#header-search-mode');
    var clearButton = $('#schetsubmit');
    var results = $('#serchog');
    var searchingInvoices = false;
    var timer;
    var request;

    function closeResults() {
        clearTimeout(timer);
        if (request) {
            request.abort();
            request = null;
        }
        results.empty().prop('hidden', true).removeClass('contaidivserch');
    }

    function showResults(html) {
        results.html(html).prop('hidden', false).addClass('contaidivserch');
    }

    function search() {
        closeResults();
        var term = $.trim(field.val());
        clearButton.prop('hidden', term === '');
        if (!term || (searchingInvoices && term.length < 3)) {
            return;
        }

        timer = setTimeout(function () {
            request = $.ajax({
                url: '/headserch.php',
                data: searchingInvoices ? {mode: 'invoice', q: term} : {naim: '', inn: term},
                dataType: 'html'
            }).done(showResults).fail(function (xhr, status) {
                if (status !== 'abort') {
                    showResults('<div class="header-search-message">Не удалось загрузить результаты</div>');
                }
            });
        }, searchingInvoices ? 300 : 180);
    }

    modeButton.on('click', function () {
        searchingInvoices = !searchingInvoices;
        modeButton.attr('aria-pressed', String(searchingInvoices));
        $('#header-search-mode-label').text(searchingInvoices ? 'Счета' : 'Организации');
        field.attr('placeholder', searchingInvoices ? 'Введите номер счёта' : 'Введите Название или ИНН')
            .attr('aria-label', searchingInvoices ? 'Номер счёта' : 'Название или ИНН')
            .focus();
        search();
    });

    field.on('input', search);
    results.on('click', '.header-organization-service-toggle', function () {
        var toggle = $(this);
        var expanded = toggle.attr('aria-expanded') === 'true';
        toggle.attr('aria-expanded', String(!expanded));
        toggle.siblings('.header-organization-services').prop('hidden', expanded);
    });
    clearButton.on('click', function () {
        field.val('').focus();
        search();
    });
    form.on('keydown', function (event) {
        if (event.which === 27) {
            closeResults();
            field.focus();
        }
    });
    form.on('submit', function (event) {
        var term = $.trim(field.val());
        if (!term) {
            event.preventDefault();
            return;
        }
        if (searchingInvoices) {
            event.preventDefault();
            window.location.assign('/toha.php?invoice_number=1&inn=' + encodeURIComponent(term));
        } else {
            field.val(term);
        }
    });
    $(document).on('click', function (event) {
        if (!$(event.target).closest(form).length) {
            closeResults();
        }
    });
})(jQuery);
