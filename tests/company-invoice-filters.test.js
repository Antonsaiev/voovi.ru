'use strict';
const assert = require('node:assert/strict');
const vm = require('node:vm');
const fs = require('node:fs');
const nodes = new Map();
const doc = {};
const renewalsTab = {id: 'companyInvoiceRenewalsTab', value: '2'};
const workTab = {id: 'companyInvoiceWorkTab', value: '1'};
const modeTabsSelector = '#companyInvoiceModes [role="tab"]';
const filterSelector = '#getOrg, #datestart, #datefinish';
function node(key) {
  if (!nodes.has(key)) nodes.set(key, {value:'', content:'', data:{}, events:{}, attributes:{}, properties:{}, length:1});
  return nodes.get(key);
}
function $(key) {
  const n = node(key);
  return {length:n.length,
    val(value) { if (value === undefined) return key.value || n.value; n.value=value; return this; },
    filter(selector) {
      assert.equal(key, modeTabsSelector);
      assert.equal(selector, '[aria-selected="true"]');
      return $(renewalsTab);
    },
    attr(name, value) {
      if (typeof name === 'string' && value === undefined) return n.attributes[name];
      Object.assign(n.attributes, typeof name === 'string' ? {[name]:value} : name);
      return this;
    },
    data(name, value) { if (value === undefined) return n.data[name]; n.data[name]=value; return this; },
    empty() { n.content=''; return this; },
    text(value) { n.content=value; return this; },
    html(value) { n.content=value; return this; },
    find(selector) { return $(selector); },
    hide() { return this; },
    prop(name, value) {
      if (value === undefined) return n.properties[name];
      n.properties[name]=value;
      return this;
    },
    css() { return this; },
    trigger(name) { n.events[name]?.(); return this; },
    off(name) { delete n.events[name]; return this; },
    on(name, callback) { n.events[name]=callback; return this; }
  };
}
const requests = [], prefilters = [];
$.ajaxPrefilter = callback => prefilters.push(callback);
$.ajax = options => {
  const xhr = {aborted:false, abort() { this.aborted=true; }};
  for (const prefilter of prefilters) prefilter(options, {}, xhr);
  requests.push({options,xhr});
  return xhr;
};
node('#datestart').value='2026-12-20';
node('#datefinish').value='2027-02-10';
node('#getOrg').value='12';
node('#companyInvoiceNewOnly').properties.checked=false;
const root = {};
vm.runInNewContext(fs.readFileSync(__dirname+'/../js/company-invoice-filters.js','utf8'), {window:root,document:doc,Date});
root.VooviCompanyInvoiceFilters($,'3');
assert.equal(requests[0].options.data.datas,'2026-12-20');
assert.equal(requests[0].options.data.dataf,'2027-02-10');
assert.equal(requests[0].options.data.ogrn,'12');
assert.equal(requests[0].options.data.tip,'2');
assert.equal(requests[0].options.data.queue,'1');
assert.equal(node('#companyInvoiceWorkOptions').properties.hidden,true);
node('#tablosn').content='old detail';
let delivered=0;
const detail=$.ajax({url:'tablschetosn.php',success() { delivered++; }});
node('#getOrg').value='10';
node(filterSelector).events['change.companyInvoices']();
assert.equal(node('#tablosn').content,'');
assert.equal(detail.aborted,true);
requests[1].options.success('stale detail');
assert.equal(delivered,0);
requests[0].options.success('stale summary');
assert.notEqual(node('#tablschetog').content,'stale summary');
requests[2].options.success('current queue');
assert.equal(node('#tablschetog').content,'');
assert.equal(node('#tablosn').content,'current queue');
const selectMode = node(modeTabsSelector).events['click.companyInvoiceModes'];
node('#tablosn').content='renewals detail';
selectMode.call(workTab);
assert.equal(requests.at(-1).options.data.tip,'all');
assert.equal(requests.at(-1).options.data.queue,'0');
assert.equal(requests.at(-1).options.data.ogrn,'10');
assert.equal(requests.at(-1).options.data.datas,'2026-12-20');
assert.equal(node('#tablosn').content,'');
assert.equal(node('#companyInvoiceModePanel').attributes['aria-labelledby'],workTab.id);
assert.equal(node(workTab).attributes['aria-selected'],'true');
assert.equal(node('#companyInvoiceWorkOptions').properties.hidden,false);
const afterModeChange = requests.length;
selectMode.call(workTab);
assert.equal(requests.length,afterModeChange);
node('#companyInvoiceNewOnly').properties.checked=true;
node('#tablschetog .company-invoice-category[aria-pressed="true"]').attributes.id='tipallschet';
let reopened=0;
node('#tipallschet').events.click=()=>{ reopened++; };
node('#companyInvoiceNewOnly').events['change.companyInvoices']();
assert.equal(requests.at(-1).options.data.tip,'1');
assert.equal(requests.at(-1).options.data.queue,'0');
requests.at(-1).options.success('primary invoice cards');
assert.equal(node('#tablschetog').content,'primary invoice cards');
assert.equal(reopened,1);
selectMode.call(renewalsTab);
assert.equal(requests.at(-1).options.data.tip,'2');
assert.equal(requests.at(-1).options.data.queue,'1');
const beforeReturn=requests.length;
node('#tablosn').content='source before renewal';
node(doc).events['visibilitychange.companyInvoices']?.();
assert.equal(requests.length,beforeReturn);
assert.equal(node('#tablosn').content,'source before renewal');
const onStorage=node(root).events['storage.companyInvoices'];
onStorage({originalEvent:{key:'voovi:invoice-renewal-saved:4',newValue:'saved'}});
onStorage({originalEvent:{key:'voovi:invoice-renewal-saved:3',newValue:null}});
assert.equal(requests.length,beforeReturn);
onStorage({originalEvent:{key:'voovi:invoice-renewal-saved:3',newValue:'saved'}});
assert.equal(requests.length,beforeReturn+1);
assert.equal(node('#tablosn').content,'');
// A later category request cancels the previous category, too.
const first=$.ajax({url:'tablschetosn.php',success() { delivered++; }});
$.ajax({url:'tablschetosn.php',success() { delivered++; }});
assert.equal(first.aborted,true);
// Reinitializing the fragment cannot resurrect the old summary generation.
root.VooviCompanyInvoiceFilters($,'3');
requests[2].options.success('old fragment');
assert.notEqual(node('#tablschetog').content,'old fragment');
// Invalid ranges clear details and do not issue a request.
const before=requests.length;
node('#datestart').value='2027-03-01';
node('#tablosn').content='stale';
node(filterSelector).events['change.companyInvoices']();
assert.equal(requests.length,before);
assert.equal(node('#tablosn').content,'');
assert.match(node('#tablschetog').content,/корректный период/);
console.log('Company filters: dates, stale responses, tab switches and saved renewals — OK');
