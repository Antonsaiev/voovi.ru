(function () {
  'use strict';
  var section = document.getElementById('kartklientProposals');
  var dialog = document.getElementById('productProposalDialog');
  if (!section || !dialog) return;

  var tabs = Array.from(section.querySelectorAll('[role="tab"]'));
  function selectTab(index) {
    tabs.forEach(function (tab, position) {
      var active = position === index;
      tab.setAttribute('aria-selected', String(active));
      tab.tabIndex = active ? 0 : -1;
      document.getElementById(tab.getAttribute('aria-controls')).hidden = !active;
    });
  }

  tabs.forEach(function (tab, index) {
    tab.addEventListener('click', function () { selectTab(index); });
    tab.addEventListener('keydown', function (event) {
      var next;
      if (event.key === 'Home') next = 0;
      else if (event.key === 'End') next = tabs.length - 1;
      else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') next = 1 - index;
      else return;
      event.preventDefault();
      selectTab(next);
      tabs[next].focus();
    });
  });

  var frame = dialog.querySelector('iframe');
  var title = dialog.querySelector('h4');
  var close = dialog.querySelector('button');
  var opener;
  section.addEventListener('click', function (event) {
    var link = event.target.closest('[data-proposal-dialog]');
    if (!link || typeof dialog.showModal !== 'function' || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    opener = link;
    title.textContent = frame.title = link.dataset.proposalDialog;
    frame.src = link.href;
    dialog.showModal();
  });

  close.addEventListener('click', function () { dialog.close(); });
  frame.addEventListener('load', function () {
    var saved = frame.contentDocument && frame.contentDocument.querySelector('[data-proposal-saved]');
    if (!dialog.open || !saved) return;
    if (location.pathname === saved.pathname && location.search === saved.search) location.reload();
    else location.replace(saved.href);
  });
  dialog.addEventListener('close', function () {
    frame.removeAttribute('src');
    if (opener) opener.focus();
  });
}());
