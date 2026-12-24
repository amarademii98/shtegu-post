import { $, api, date, esc, money, onSubmit, openDialog, options, pager, status, table, toast } from './app.js';

const isClient = document.body.dataset.role === 'client';
const form = $('#request-form');
let current = null;

if (!isClient) options(form.client_id, (await api('GET', 'clients')).map((c) => [c.id, c.business_name]), 'Zgjidh');

/** Llogaritja rresht pas rreshti, që klienti ta kuptojë shumën. */
function calculation(s) {
  return `<table><tbody>
    <tr><td>Para të arkëtuara (${s.delivered_count} porosi)</td><td class="right">${money(s.cod_total)}</td></tr>
    <tr><td>Kosto e transportit</td><td class="right">${money(-s.delivery_total)}</td></tr>
    <tr><td>Kosto e kthimeve (${s.returned_count} pako)</td><td class="right">${money(-s.return_total)}</td></tr>
    <tr><td><strong>Për pagesë te klienti</strong></td><td class="right"><strong>${money(s.net_amount)}</strong></td></tr>
  </tbody></table>`;
}

async function preview() {
  if (!isClient && !form.client_id.value) return;
  const query = isClient ? '' : `?client_id=${form.client_id.value}`;
  const data = await api('GET', `settlements/preview${query}`);
  $('#preview').innerHTML = data.delivered_count + data.returned_count
    ? calculation(data)
    : '<p class="note">Nuk ka porosi gati për barazim. Porosia hyn këtu pasi korrieri t\'i dorëzojë paratë në arkë.</p>';
}

async function load(page = 1) {
  const result = await api('GET', `settlements?page=${page}`);
  table($('#requests'), [
    { label: 'Nr.', value: (s) => `#${s.id}` },
    { label: 'Klienti', value: (s) => esc(s.client.business_name) },
    { label: 'Data', value: (s) => date(s.created_at) },
    { label: 'Arkëtuar', right: true, value: (s) => money(s.cod_total) },
    { label: 'Mbajtur', right: true, value: (s) => money(Number(s.delivery_total) + Number(s.return_total)) },
    { label: 'Për pagesë', right: true, value: (s) => `<strong>${money(s.net_amount)}</strong>` },
    { label: 'Gjendja', value: (s) => status(s.status) },
    { label: 'Detajet', right: true, value: (s) => `<button class="small secondary" data-id="${s.id}">Hape</button>` },
  ], result.data, 'Ende nuk ka barazime.');
  pager($('#requests'), result, load);
}

$('#requests').addEventListener('click', async (event) => {
  if (!event.target.dataset.id) return;
  current = await api('GET', `settlements/${event.target.dataset.id}`);
  openDialog($('#detail-dialog'));
  $('#detail-title').textContent = `Barazimi #${current.id}, ${current.client.business_name}`;
  const orders = document.createElement('div');
  table(orders, [
    { label: 'Porosia', value: (o) => esc(o.code) },
    { label: 'Gjendja', value: (o) => status(o.status) },
    { label: 'Arkëtuar', right: true, value: (o) => (o.status === 'delivered' ? money(o.cod_amount) : money(0)) },
    { label: 'Kosto', right: true, value: (o) => money(o.status === 'delivered' ? o.delivery_cost : o.return_cost) },
  ], current.orders, 'Porositë u liruan pasi kërkesa u refuzua.');
  const notes = [['Shënimi i klientit', current.client_note], ['Shënimi i financierit', current.staff_note]]
    .filter(([, text]) => text).map(([label, text]) => `<p class="note">${label}: ${esc(text)}</p>`).join('');
  $('#detail').innerHTML = calculation(current) + notes;
  $('#detail').append(orders);
  $('#process-form').hidden = isClient || current.status !== 'pending';
  options($('#p-status'), [['paid', 'U pagua'], ['rejected', 'Refuzo kërkesën']]);
  $('#method-field').hidden = false;
});
$('#p-status').addEventListener('change', (event) => { $('#method-field').hidden = event.target.value !== 'paid'; });

form.addEventListener('change', (event) => { if (event.target.name === 'client_id') preview(); });
onSubmit(form, async (data) => {
  await api('POST', 'settlements', data);
  toast('Kërkesa u dërgua te financieri.');
  form.reset();
  await Promise.all([load(), preview()]);
});
onSubmit($('#process-form'), async (data) => {
  await api('PUT', `settlements/${current.id}`, data);
  $('#detail-dialog').close();
  toast('Vendimi u ruajt.');
  await load();
});
load();
preview();
