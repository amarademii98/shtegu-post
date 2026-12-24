import { $, api, date, esc, options, pager, table } from './app.js';
import { changes } from './changes.js';

const ENTITIES = {
  Order: 'Porosi', Settlement: 'Barazim financiar', ReturnRequest: 'Kërkesë kthimi', Refusal: 'Refuzim', CashHandover: 'Dorëzim në arkë',
  Transaction: 'Hyrje/dalje', PriceTemplate: 'Shabllon', PriceTemplateItem: 'Çmim i shabllonit', Client: 'Klient', User: 'Përdorues',
  CourierPayout: 'Pagesë korrieri', Ticket: 'Kërkesë për ndihmë', Zone: 'Zonë', PackageSize: 'Madhësi',
};
const ACTIONS = { created: 'U krijua', updated: 'U ndryshua', deleted: 'U fshi' };
options($('#entity'), Object.entries(ENTITIES), 'Të gjitha');

async function load(page = 1) {
  const result = await api('GET', `audits?${new URLSearchParams({ entity: $('#entity').value, page })}`);
  table($('#rows'), [
    { label: 'Kur', value: (a) => date(a.created_at, true) },
    { label: 'Kush', value: (a) => esc(a.user?.name ?? 'Sistemi') },
    { label: 'Çka', value: (a) => `${esc(ENTITIES[a.entity] ?? a.entity)} nr. ${a.entity_id}<br><span class="muted">${ACTIONS[a.action]}</span>` },
    { label: 'Vlerat para dhe pas', value: (a) => (a.action === 'updated' ? changes(a) : `<details><summary>Shiko vlerat</summary>${changes(a)}</details>`) },
  ], result.data, 'Nuk ka ndryshime të ruajtura.');
  pager($('#rows'), result, load);
}
$('#entity').addEventListener('change', () => load());
load();
