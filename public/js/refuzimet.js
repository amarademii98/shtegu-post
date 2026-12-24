import { $, api, date, esc, money, onSubmit, openDialog, pager, status, table, toast } from './app.js';

let rows = [];
let current = null;

async function load(page = 1) {
  const result = await api('GET', `refusals?${new URLSearchParams({ decision: $('#decision').value, page })}`);
  rows = result.data;
  table($('#refusals'), [
    { label: 'Porosia', value: (r) => `<a href="/porosite/${r.order_id}">${esc(r.order.code)}</a>` },
    { label: 'Klienti', value: (r) => esc(r.order.client.business_name) },
    { label: 'Marrësi', value: (r) => `${esc(r.order.recipient_name)}, ${esc(r.order.recipient_city)}` },
    { label: 'Arsyeja', value: (r) => esc(r.reason_label) },
    { label: 'Postieri', value: (r) => esc(r.courier.name) },
    { label: 'Data', value: (r) => date(r.created_at) },
    { label: 'Kosto e kthimit', right: true, value: (r) => money(r.order.return_cost) },
    { label: 'Vendimi', right: true, value: (r) => (r.decision === 'pending' ? `<button class="small" data-id="${r.id}">Vendos</button>` : status(r.decision)) },
  ], rows, 'Nuk ka refuzime me këtë vendim.');
  pager($('#refusals'), result, load);
}

$('#decision').addEventListener('change', () => load());
$('#refusals').addEventListener('click', (event) => {
  current = rows.find((r) => r.id === Number(event.target.dataset.id));
  if (!current) return;
  openDialog($('#decide-dialog'));
  $('#decide-size').href = `/porosite/${current.order_id}`;
  $('#decide-order').textContent = `${current.order.code}, ${current.order.recipient_name}, tel. ${current.order.recipient_phone}. Arsyeja: ${current.reason_label}.`;
});
onSubmit($('#decide-form'), async (data) => {
  await api('PUT', `refusals/${current.id}`, data);
  $('#decide-dialog').close();
  toast('Vendimi u ruajt.');
  await load();
});
load();
