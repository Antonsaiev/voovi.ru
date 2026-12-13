(function ($) {
    function copyWithSelection(number) {
        var input = document.createElement('textarea');
        var previousFocus = document.activeElement;
        input.value = number;
        input.readOnly = true;
        input.style.cssText = 'position:fixed;top:0;left:0;opacity:0';
        document.body.appendChild(input);

        try {
            input.select();
            return document.execCommand('copy');
        } catch (error) {
            return false;
        } finally {
            document.body.removeChild(input);
            previousFocus.focus();
        }
    }

    var copySelector = '[data-copy-invoice-number], [data-copy-contact-value]';
    $(document).off('click.invoiceNumberCopy', copySelector)
        .on('click.invoiceNumberCopy', copySelector, function () {
        var button = $(this);
        var contact = button.is('[data-copy-contact-value]');
        var value = button.attr(contact ? 'data-copy-contact-value' : 'data-copy-invoice-number');
        var title = contact ? button.attr('aria-label') : 'Копировать номер счёта';
        var status = $(contact ? '#contact-copy-status' : '#invoice-number-copy-status');

        function showResult(copied) {
            button.toggleClass('is-copied', copied)
                .attr('data-copy-feedback', copied ? 'Скопировано' : 'Не удалось скопировать')
                .removeAttr('title');
            status.text(contact ? (copied ? 'Скопировано' : 'Не удалось скопировать') :
                (copied ? 'Номер скопирован: ' + value : 'Не удалось скопировать номер: ' + value));
            clearTimeout(button.data('copyResetTimer'));
            button.data('copyResetTimer', setTimeout(function () {
                button.removeClass('is-copied')
                    .removeAttr('data-copy-feedback')
                    .attr('title', title);
            }, 1500));
        }

        status.empty();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(value).then(function () {
                showResult(true);
            }, function () {
                showResult(copyWithSelection(value));
            });
        } else {
            showResult(copyWithSelection(value));
        }
    });
})(jQuery);
