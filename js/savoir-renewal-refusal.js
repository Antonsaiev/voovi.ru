(function () {
    'use strict';

    var periods = document.getElementById('savoir-client-periods');
    if (!periods || typeof HTMLElement.prototype.showPopover !== 'function') return;

    var activeBadge;
    var activePopover;
    var hideTimer;

    function hideReason() {
        window.clearTimeout(hideTimer);
        if (!activePopover) return;
        activePopover.hidePopover();
        activeBadge = activePopover = null;
    }

    function showReason(badge) {
        if (activeBadge === badge) {
            window.clearTimeout(hideTimer);
            return;
        }
        hideReason();
        var popover = document.getElementById(badge.getAttribute('aria-describedby'));
        var bounds = badge.getBoundingClientRect();
        var viewport = document.documentElement;
        var padding = 12;
        var gap = 6;
        var spaceBelow = viewport.clientHeight - bounds.bottom;
        var above = spaceBelow < 160 && bounds.top > spaceBelow;
        var maxWidth = Math.min(320, viewport.clientWidth - 2 * padding);
        popover.style.left = Math.max(padding, Math.min(bounds.left, viewport.clientWidth - maxWidth - padding)) + 'px';
        popover.style.top = above ? 'auto' : (bounds.bottom + gap) + 'px';
        popover.style.bottom = above ? (viewport.clientHeight - bounds.top + gap) + 'px' : 'auto';
        popover.style.maxHeight = Math.max(0, Math.min(viewport.clientHeight * 0.45,
            (above ? bounds.top : spaceBelow) - padding - gap)) + 'px';

        popover.showPopover();
        activeBadge = badge;
        activePopover = popover;
    }

    periods.addEventListener('pointerover', function (event) {
        if (event.pointerType !== 'mouse') return;
        var badge = event.target.closest('.savoir-period-refused');
        if (badge) {
            showReason(badge);
        } else if (activePopover && activePopover.contains(event.target)) {
            window.clearTimeout(hideTimer);
        }
    });

    periods.addEventListener('pointerout', function (event) {
        if (event.pointerType !== 'mouse' || !activePopover) return;
        var withinReason = function (node) {
            return activeBadge.contains(node) || activePopover.contains(node);
        };
        if (withinReason(event.target) && !withinReason(event.relatedTarget)) {
            hideTimer = window.setTimeout(hideReason, 150);
        }
    });

    periods.addEventListener('focusin', function (event) {
        if (event.target.matches('.savoir-period-refused:focus-visible')) showReason(event.target);
    });

    periods.addEventListener('focusout', function (event) {
        if (event.target === activeBadge && !activeBadge.matches(':hover') && !activePopover.matches(':hover')) hideReason();
    });

    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape') hideReason();
    });

    window.addEventListener('scroll', function (event) {
        if (activePopover && event.target !== activePopover) hideReason();
    }, true);
    window.addEventListener('resize', hideReason);
}());
