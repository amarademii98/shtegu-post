import { $, api, esc, onSubmit, options, pager, run, table, toast } from './app.js';

options($('#courier'), (await api('GET', 'couriers')).map((c) => [c.id, c.name]), 'Zgjidh postierin');

const base = [
  { label: 'Kodi', value: (o) => `<a href="/porosite/${o.id}">${esc(o.code)}</a>` },
  { label: 'Klienti', value: (o) => esc(o.client.business_name) },
  { label: 'Qyteti', value: (o) => esc(o.recipient_city) },
  { label: 'Madhësia', value: (o) => esc(o.package_size.code) },
];

async function loadWaiting(page = 1) {
  const result = await api('GET', `orders?status=registered&page=${page}`);
  table($('#waiting'), [...base, { label: 'Veprimi', right: true, value: (o) => `<button class="small secondary" data-receive="${esc(o.code)}">Prano</button>` }],
    result.data, 'Të gjitha pakot e regjistruara janë pranuar.');
  pager($('#waiting'), result, loadWaiting);
}

async function loadStored(page = 1) {
  const result = await api('GET', `orders?status=in_warehouse&page=${page}`);
  table($('#stored'), [{ label: 'Zgjidh', value: (o) => `<input type="checkbox" value="${o.id}" aria-label="Zgjidh ${esc(o.code)}">` }, ...base],
    result.data, 'Depoja është bosh. Prano një pako për ta ngarkuar te postieri.');
  pager($('#stored'), result, loadStored);
}

const refresh = () => Promise.all([loadWaiting(), loadStored()]);

async function receive(code) {
  const order = await api('POST', 'warehouse/receive', { code });
  toast(`${order.code} u pranua në depo.`);
  await refresh();
}

onSubmit($('#receive-form'), async ({ code }) => {
  await receive(code.trim().toUpperCase());
  $('#receive-form').reset();
  $('#code').focus(); // gati për skanimin tjetër
});
$('#waiting').addEventListener('click', (event) => {
  const { receive: code } = event.target.dataset;
  if (code) run(event.target, () => receive(code));
});
onSubmit($('#dispatch-form'), async ({ courier_id }) => {
  const order_ids = [...document.querySelectorAll('#stored input:checked')].map((box) => Number(box.value));
  if (!order_ids.length) throw new Error('Zgjidh së paku një pako nga tabela.');
  toast((await api('POST', 'warehouse/dispatch', { courier_id, order_ids })).message);
  await refresh();
});
refresh();
