(function () {
  'use strict';
  var section = document.getElementById('kartklientProductsCollapse');
  var productTabList = document.getElementById('kartklientProductTabs');
  var konturPanel = document.getElementById('kartklient-panel-kontur');
  var container = document.getElementById('kontur-client-packages');
  var dialog = document.getElementById('kontur-package-dialog');
  if (!section || !productTabList || !konturPanel || !container || !dialog) return;
  var status = container.querySelector('[role="status"]');
  var tabs = Array.from(container.querySelectorAll('[role="tab"]'));
  var panels = tabs.map(function (tab) { return document.getElementById(tab.getAttribute('aria-controls')); });
  var tables = panels.map(function (panel) { return panel.querySelector('table'); });
  var skeletons = tables.map(function (table) { return table.querySelector('[data-package-loading]'); });
  var lists = tables.map(function (table) { return table.querySelector('[data-package-rows]'); });
  var retry = container.querySelector('[data-package-retry]');
  var actionSelect = dialog.querySelector('#kontur-dialog-action');
  var serviceField = dialog.querySelector('#kontur-dialog-service-field');
  var serviceTrigger = dialog.querySelector('#kontur-dialog-service');
  var serviceValue = dialog.querySelector('#kontur-dialog-service-value');
  var servicePopup = dialog.querySelector('#kontur-dialog-service-popup');
  var serviceSearch = dialog.querySelector('#kontur-dialog-service-search');
  var russianLayout = JSON.parse(serviceSearch.dataset.russianLayout);
  var serviceList = dialog.querySelector('#kontur-dialog-service-list');
  var serviceEmpty = dialog.querySelector('#kontur-dialog-service-empty');
  var labels = {renew: 'Продлить', early_renew: 'Продлить досрочно', rebuy: 'Докупить', change: 'Сменить тариф'};
  var busy = false, loaded = false, selectedPackage = null, opener = null;
  var selectedService = null;

  function serviceUrl(service, item, action) {
    var params = new URLSearchParams({
      id: container.dataset.client,
      parent: service.product.id,
      tip: service.directionId,
      ogrn: container.dataset.ogrn,
      inn: container.dataset.inn,
      kpp: container.dataset.kpp,
      kontur_action: action,
      kontur_package: item.package_id
    });
    return '/newschet.php?' + params.toString();
  }

  function resetSelect(select, placeholder) {
    var option = new Option(placeholder, '', true, true);
    option.disabled = true;
    select.replaceChildren(option);
  }

  function openInvoice() {
    if (selectedPackage && selectedService && actionSelect.value) {
      window.location.assign(serviceUrl(selectedService, selectedPackage, actionSelect.value));
    }
  }

  function renderServiceName(element, product) {
    var icon;
    if (product.icon === '/img/product_icons_20x20.png') {
      icon = document.createElement('span');
      icon.className = 'kontur-service-icon is-sprite';
      icon.setAttribute('aria-hidden', 'true');
    } else {
      icon = document.createElement('img');
      icon.className = 'kontur-service-icon';
      icon.src = product.icon;
      icon.alt = '';
    }
    element.replaceChildren(icon, document.createTextNode(product.name));
  }

  function setServiceListOpen(open) {
    servicePopup.hidden = !open;
    serviceTrigger.setAttribute('aria-expanded', String(open));
  }

  function filterServices() {
    var query = serviceSearch.value.trim().toLocaleLowerCase('ru');
    var russianQuery = /[a-z]/.test(query)
      ? Array.from(query, function (key) { return russianLayout[key] || key; }).join('').toLocaleLowerCase('ru')
      : query;
    var hasMatches = false;
    Array.from(serviceList.children).forEach(function (option) {
      var name = option.textContent.toLocaleLowerCase('ru');
      option.hidden = !name.includes(query) && !name.includes(russianQuery);
      if (!option.hidden) hasMatches = true;
    });
    serviceEmpty.hidden = hasMatches;
    serviceList.scrollTop = 0;
  }

  function chooseService(service) {
    if (selectedService) selectedService.option.setAttribute('aria-selected', 'false');
    selectedService = service;
    service.option.setAttribute('aria-selected', 'true');
    renderServiceName(serviceValue, service.product);
  }

  function populateServices(directions) {
    setServiceListOpen(false);
    selectedService = null;
    serviceValue.textContent = 'Выберите услугу';
    serviceList.replaceChildren();

    directions.forEach(function (direction) {
      direction.products.forEach(function (product) {
        var option = document.createElement('button');
        option.type = 'button';
        option.className = 'kontur-service-option';
        option.tabIndex = -1;
        option.setAttribute('role', 'option');
        option.setAttribute('aria-selected', 'false');
        renderServiceName(option, product);
        var service = {product: product, directionId: direction.id, option: option};
        option.addEventListener('click', function () {
          chooseService(service);
          serviceTrigger.focus();
          setServiceListOpen(false);
          openInvoice();
        });
        serviceList.appendChild(option);
      });
    });
  }

  function openServiceList() {
    serviceSearch.value = '';
    filterServices();
    setServiceListOpen(true);
    serviceSearch.focus();
  }

  serviceSearch.addEventListener('input', filterServices);
  serviceTrigger.addEventListener('click', function () {
    if (servicePopup.hidden) openServiceList();
    else setServiceListOpen(false);
  });
  serviceField.addEventListener('focusout', function (event) {
    if (!serviceField.contains(event.relatedTarget)) setServiceListOpen(false);
  });
  serviceField.addEventListener('keydown', function (event) {
    if (event.isComposing) return;
    if (servicePopup.hidden) {
      if (event.key !== 'ArrowDown' && event.key !== 'ArrowUp') return;
      event.preventDefault();
      openServiceList();
      return;
    }
    if (event.key === 'Escape') {
      event.preventDefault();
      serviceTrigger.focus();
      setServiceListOpen(false);
      return;
    }
    var options = Array.from(serviceList.querySelectorAll('button:not([hidden])'));
    var first = options[0];
    var last = options[options.length - 1];
    if (event.target === serviceSearch) {
      if (event.key === 'ArrowDown' && first) first.focus();
      else if (event.key === 'ArrowUp' && last) last.focus();
      else if (event.key === 'Enter' && options.length === 1) first.click();
      else return;
      event.preventDefault();
      return;
    }
    if (!serviceList.contains(event.target)) return;
    var index = options.indexOf(event.target);
    var option;
    if (event.key === 'ArrowDown') option = options[index + 1];
    else if (event.key === 'ArrowUp') option = options[index - 1] || serviceSearch;
    else if (event.key === 'Home') option = first;
    else if (event.key === 'End') option = last;
    else return;
    event.preventDefault();
    if (option) option.focus();
  });

  function openDialog(button, item, actions, directions) {
    selectedPackage = item;
    opener = button;
    dialog.querySelector('#kontur-dialog-product').textContent = item.product_name;
    var description = [item.tariff_name || item.tariff_id];
    if (item.end_at) description.push('до ' + item.end_at.split('-').reverse().join('.'));
    dialog.querySelector('#kontur-dialog-tariff').textContent = description.filter(Boolean).join(' · ');
    resetSelect(actionSelect, 'Выберите действие');
    actions.forEach(function (action) { actionSelect.add(new Option(labels[action], action)); });
    if (actions.length === 1) actionSelect.value = actions[0];

    populateServices(directions);
    dialog.showModal();
    (actions.length === 1 ? serviceTrigger : actionSelect).focus();
  }

  dialog.querySelector('.kontur-dialog-close').addEventListener('click', function () { dialog.close(); });
  dialog.addEventListener('close', function () {
    if (opener) opener.focus();
    opener = null;
    selectedPackage = null;
  });
  actionSelect.addEventListener('change', openInvoice);

  function bindTabs(buttons, tabPanels, onActivate) {
    function activate(index) {
      buttons.forEach(function (tab, position) {
        var active = position === index;
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
        tabPanels[position].hidden = !active;
      });
      if (onActivate) onActivate();
    }

    buttons.forEach(function (tab, index) {
      tab.addEventListener('click', function () { activate(index); });
      tab.addEventListener('keydown', function (event) {
        var target;
        if (event.key === 'Home') target = 0;
        else if (event.key === 'End') target = buttons.length - 1;
        else if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
          var offset = event.key === 'ArrowLeft' ? -1 : 1;
          target = (index + offset + buttons.length) % buttons.length;
        } else return;
        event.preventDefault();
        activate(target);
        buttons[target].focus();
      });
    });
  }

  bindTabs(tabs, panels);
  var savoirTabs = Array.from(section.querySelectorAll('#savoir-client-periods [role="tab"]'));
  var savoirPanels = savoirTabs.map(function (tab) { return document.getElementById(tab.getAttribute('aria-controls')); });
  bindTabs(savoirTabs, savoirPanels);
  var productTabs = Array.from(productTabList.querySelectorAll('[role="tab"]'));
  var productPanels = productTabs.map(function (tab) { return document.getElementById(tab.getAttribute('aria-controls')); });
  bindTabs(productTabs, productPanels, function () {
    if (!konturPanel.hidden && section.getAttribute('aria-expanded') === 'true') load();
  });

  async function load() {
    if (loaded || busy) return;
    busy = true;
    retry.hidden = true;
    status.textContent = 'Загружаем пакеты Контура…';
    status.hidden = false;
    tables.forEach(function (table, index) {
      table.setAttribute('aria-busy', 'true');
      skeletons[index].hidden = false;
      table.hidden = false;
    });
    try {
      var response = await fetch('/kontur_client_packages.php?id=' + encodeURIComponent(container.dataset.client), {
        credentials: 'same-origin', cache: 'no-store'
      });
      var data = await response.json();
      if (!response.ok) throw new Error(data.error || 'Пакеты не загрузились.');
      var expiredRows = [];
      (data.packages || []).forEach(function (item) {
        var hasEndDate = /^\d{4}-\d{2}-\d{2}$/.test(item.end_at) && item.end_at !== '0000-00-00';
        var current = item.activity === 'Current' || item.activity === 'Future';
        var expired = item.activity === 'Expired' || item.activity === 'Inactive';
        if (!current && !expired) expired = !hasEndDate || item.end_at < container.dataset.today;
        var row = lists[expired ? 1 : 0].insertRow();
        if (expired) expiredRows.push({row: row, endDate: hasEndDate ? item.end_at : ''});
        row.insertCell().textContent = item.product_name;
        row.insertCell().textContent = item.tariff_name || item.tariff_id || '—';
        var date = row.insertCell();
        date.className = 'kontur-package-date';
        date.textContent = hasEndDate ? item.end_at.split('-').reverse().join('.') : '—';
        var actions = (item.actions || []).filter(function (action) { return Object.hasOwn(labels, action); });
        if (!actions.includes('renew') && !actions.includes('early_renew')) {
          row.classList.add('kontur-package-muted');
        }
        var actionsCell = row.insertCell();
        actionsCell.className = 'kontur-package-actions';
        if (item.renewed) {
          var renewedIcon = document.createElement('span');
          renewedIcon.className = 'kontur-package-renewed';
          renewedIcon.title = 'Уже продлён. Следующий период оплачен';
          renewedIcon.setAttribute('role', 'img');
          renewedIcon.setAttribute('aria-label', renewedIcon.title);
          renewedIcon.tabIndex = 0;
          var check = document.createElement('span');
          check.className = 'glyphicon glyphicon-ok';
          check.setAttribute('aria-hidden', 'true');
          renewedIcon.appendChild(check);
          actionsCell.appendChild(renewedIcon);
        }
        var directions = data.services || [];
        if (actions.length && directions.length) {
          var button = document.createElement('button');
          button.type = 'button';
          button.className = 'company-invoice-actions-trigger';
          button.setAttribute('aria-haspopup', 'dialog');
          button.setAttribute('aria-controls', dialog.id);
          button.setAttribute('aria-label', 'Действия с пакетом Контура');
          button.title = 'Действия с пакетом Контура';
          var icon = document.createElement('span');
          icon.className = 'company-invoice-actions-icon';
          icon.setAttribute('aria-hidden', 'true');
          button.appendChild(icon);
          button.addEventListener('click', function () { openDialog(button, item, actions, directions); });
          actionsCell.appendChild(button);
        }
      });
      expiredRows.sort(function (a, b) { return b.endDate.localeCompare(a.endDate); });
      expiredRows.forEach(function (entry) { lists[1].appendChild(entry.row); });
      panels.forEach(function (panel, index) {
        var hasPackages = lists[index].rows.length > 0;
        panel.querySelector('.kontur-package-empty').hidden = hasPackages;
      });
      status.textContent = '';
      status.hidden = true;
      loaded = true;
    } catch (error) {
      lists.forEach(function (list) { list.replaceChildren(); });
      status.textContent = error.message || 'Пакеты не загрузились.';
      retry.hidden = false;
    } finally {
      tables.forEach(function (table, index) {
        skeletons[index].hidden = true;
        table.hidden = !loaded || lists[index].rows.length === 0;
        table.removeAttribute('aria-busy');
      });
      busy = false;
    }
  }

  retry.addEventListener('click', load);
  $(section).on('show.bs.collapse', function (event) {
    if (event.target === section && !konturPanel.hidden) load();
  });
  if (section.getAttribute('aria-expanded') === 'true' && !konturPanel.hidden) load();
}());
