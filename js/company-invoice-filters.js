/* One filter state for the summary and its detail list. */
(function (root) {
    root.VooviCompanyInvoiceFilters = function ($, userId) {
        var request = null, generation = 0;
        var stopRenewalLoading;
        var $pane = $('#companyRemotePane').length ? $('#companyRemotePane') : $(document);
        var $modeTabs = $('#companyInvoiceModes [role="tab"]');
        var mode = $modeTabs.filter('[aria-selected="true"]').val();
        if (!root.vooviCompanyDetailGuardInstalled) {
            root.vooviCompanyDetailGuardInstalled = true;
            $.ajaxPrefilter(function (options, _, xhr) {
                if (!/(^|\/)tablschetosn\.php(?:\?|$)/.test(options.url || '')) return;
                var $target = $('#companyRemotePane').length ? $('#companyRemotePane') : $(document);
                var version = $target.data('companyInvoiceGeneration');
                var previous = $target.data('companyInvoiceDetailRequest');
                if (previous) previous.abort();
                $target.data('companyInvoiceDetailRequest', xhr);
                var success = options.success;
                function hideDetailSpinner() {
                    if (xhr !== $target.data('companyInvoiceDetailRequest')) return;
                    if (root.vooviHideSpinner) root.vooviHideSpinner();
                    else $('#modal-shadowkube, #kube').hide();
                }
                options.success = function () {
                    try {
                        if (version === $target.data('companyInvoiceGeneration') && typeof success === 'function') success.apply(this, arguments);
                    } finally {
                        hideDetailSpinner();
                    }
                };
                var complete = options.complete;
                options.complete = function () {
                    hideDetailSpinner();
                    if (typeof complete === 'function') complete.apply(this, arguments);
                };
            });
        }
        function watchRenewalList($details, filters, current) {
            var more = $details.find('[data-renewal-next]')[0];
            if (!more) return;

            var table = $details.find('#myTable1')[0];
            var status = more.querySelector('[role="status"]');
            var retry = more.querySelector('button');
            var cursor = more.dataset.renewalNext;
            var page = 1;
            var observer;
            var pending;
            var stopped = false;

            function isCurrent() {
                return !stopped && more.isConnected && current === $pane.data('companyInvoiceGeneration');
            }

            function stop() {
                stopped = true;
                if (observer) observer.disconnect();
                if (pending) pending.abort();
            }

            function load() {
                if (!isCurrent() || pending) return;
                if (observer) observer.unobserve(more);
                retry.hidden = true;
                status.textContent = 'Загрузка продлений…';
                pending = $.ajax({
                    url: 'tablschetog.php',
                    cache: false,
                    dataType: 'json',
                    timeout: 15000,
                    data: $.extend({}, filters, {page: page + 1, after: cursor}),
                    success: function (batch) {
                        if (!isCurrent()) return;
                        var $table = $(table);
                        $table.children('tbody').append(batch.rows);
                        if (root.savoirCompactSchetTables) root.savoirCompactSchetTables($details[0]);
                        $table.trigger('renewalRowsAdded').trigger('update');
                        page++;
                        cursor = batch.next;
                        if (cursor === null) more.remove();
                    },
                    error: function (_, reason) {
                        if (!isCurrent() || reason === 'abort') return;
                        status.textContent = 'Не удалось загрузить продолжение списка.';
                        retry.hidden = false;
                    },
                    complete: function (_, reason) {
                        pending = null;
                        if (!isCurrent() || reason !== 'success') return;
                        status.textContent = '';
                        if (observer) observer.observe(more);
                        else retry.hidden = false;
                    }
                });
            }

            retry.addEventListener('click', load);
            if (root.IntersectionObserver) {
                observer = new root.IntersectionObserver(function (entries) {
                    if (!isCurrent()) stop();
                    else if (entries.some(function (entry) { return entry.isIntersecting; })) load();
                }, {rootMargin: '400px 0px'});
                observer.observe(more);
            } else {
                retry.hidden = false;
            }
            return stop;
        }

        function reload(keepCategory) {
            var current = generation = root.vooviCompanyInvoiceGeneration = (root.vooviCompanyInvoiceGeneration || 0) + 1;
            if (request) request.abort();
            if (stopRenewalLoading) {
                stopRenewalLoading();
                stopRenewalLoading = null;
            }
            // Also invalidate a detail request that started under the previous filters.
            $pane.data('companyInvoiceGeneration', current);
            if ($pane.data('companyInvoiceDetailRequest')) $pane.data('companyInvoiceDetailRequest').abort();
            var $summary = $('#tablschetog');
            var $details = $('#tablosn');
            var renewals = mode === '2';
            var category = keepCategory === true &&
                ($('#tablschetog .company-invoice-category[aria-pressed="true"]').attr('id') || 'tipallschet');
            var onlyNew = $('#companyInvoiceNewOnly').prop('checked');
            $('#companyInvoiceWorkOptions').prop('hidden', renewals);
            $details.empty();
            var start = $('#datestart').val(), finish = $('#datefinish').val();
            if (!start || !finish || start > finish) {
                $summary.text('Укажите корректный период: начало не позже окончания.');
                $('#modal-shadowkube, #kube').hide();
                return;
            }
            $summary.text('Загрузка…');
            var filters = {users: userId, ogrn: $('#getOrg').val(), tip: renewals ? '2' : (onlyNew ? '1' : 'all'),
                queue: renewals ? '1' : '0', datas: start, dataf: finish};
            request = $.ajax({url: 'tablschetog.php', cache: false,
                data: filters,
                success: function (html) {
                    if (current !== generation || current !== $pane.data('companyInvoiceGeneration')) return;
                    if (renewals) {
                        $summary.empty();
                        $details.html(html);
                        stopRenewalLoading = watchRenewalList($details, filters, current);
                        return;
                    }
                    $summary.html(html);
                    if (category) {
                        var $category = $('#' + category);
                        ($category.length ? $category : $('#tipallschet')).trigger('click');
                    }
                },
                error: function (_, status) { if (status !== 'abort' && current === $pane.data('companyInvoiceGeneration')) $summary.text('Не удалось загрузить счета. Измените фильтр для повтора.'); },
                complete: function () { if (current === generation) $('#modal-shadowkube, #kube').hide(); }
            });
        }
        function selectMode(tab) {
            if (mode === tab.value) return;
            mode = tab.value;
            $modeTabs.attr({'aria-selected': 'false', tabindex: '-1'});
            $(tab).attr({'aria-selected': 'true', tabindex: '0'});
            $('#companyInvoiceModePanel').attr('aria-labelledby', tab.id);
            reload();
        }
        $modeTabs.off('.companyInvoiceModes')
            .on('click.companyInvoiceModes', function () { selectMode(this); })
            .on('keydown.companyInvoiceModes', function (event) {
                var index = $modeTabs.index(this);
                var last = $modeTabs.length - 1;
                var targetIndex = {ArrowLeft: (index + last) % $modeTabs.length,
                    ArrowRight: (index + 1) % $modeTabs.length, Home: 0, End: last}[event.key];
                if (typeof targetIndex !== 'number') return;
                event.preventDefault();
                var tab = $modeTabs.get(targetIndex);
                tab.focus();
                selectMode(tab);
            });
        $('#getOrg, #datestart, #datefinish').off('change.companyInvoices').on('change.companyInvoices', reload);
        $('#companyInvoiceNewOnly').off('change.companyInvoices').on('change.companyInvoices', function () { reload(true); });
        $('#currentMonth').off('click.companyInvoices').on('click.companyInvoices', function () {
            var now = new Date(), year = now.getFullYear(), month = now.getMonth();
            function day(value) { return value < 10 ? '0' + value : String(value); }
            $('#datestart').val(year + '-' + day(month + 1) + '-01');
            $('#datefinish').val(year + '-' + day(month + 1) + '-' + day(new Date(year, month + 1, 0).getDate()));
            reload();
        });
        $(document).off('ajaxSuccess.companyInvoices').on('ajaxSuccess.companyInvoices', function (_, xhr, options) {
            if (/(^|\/)otkazschet\.php(?:\?|$)/.test(options.url || '') && $('#getOrg').length) reload();
        });
        var renewalStorageKey = 'voovi:invoice-renewal-saved:' + userId;
        $(document).off('voovi:invoice-renewal-linked.companyInvoices').on('voovi:invoice-renewal-linked.companyInvoices', function () {
            try { root.localStorage.setItem(renewalStorageKey, Date.now() + ':' + Math.random()); } catch (_) {}
            if ($('#getOrg').length) reload();
        });
        $(root).off('storage.companyInvoices').on('storage.companyInvoices', function (event) {
            var change = event.originalEvent;
            if (change && change.key === renewalStorageKey && change.newValue && $('#getOrg').length) reload();
        });
        reload();
    };
}(window));
