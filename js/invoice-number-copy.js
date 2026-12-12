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

    $(document).off('click.invoiceNumberCopy', '[data-copy-invoice-number]')
        .on('click.invoiceNumberCopy', '[data-copy-invoice-number]', function () {
        var button = $(this);
        var number = button.attr('data-copy-invoice-number');
        var status = $('#invoice-number-copy-status');

        function showResult(copied) {
            button.toggleClass('is-copied', copied)
                .attr('data-copy-feedback', copied ? 'Скопировано' : 'Не удалось скопировать')
                .removeAttr('title');
            status.text(copied ? 'Номер скопирован: ' + number : 'Не удалось скопировать номер: ' + number);
            clearTimeout(button.data('copyResetTimer'));
            button.data('copyResetTimer', setTimeout(function () {
                button.removeClass('is-copied')
                    .removeAttr('data-copy-feedback')
                    .attr('title', 'Копировать номер счёта');
            }, 1500));
        }

        status.empty();
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(number).then(function () {
                showResult(true);
            }, function () {
                showResult(copyWithSelection(number));
            });
        } else {
            showResult(copyWithSelection(number));
        }
    });
})(jQuery);
