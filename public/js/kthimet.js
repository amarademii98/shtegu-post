import { $, api, date, esc, money, onSubmit, openDialog, options, pager, status, table, toast } from './app.js';

const isClient = document.body.dataset.role === 'client';
const form = $('#request-form');
let current = null;

if (!isClient) options(form.client_id, (await api('GET', 'clients')).map((c) => [c.id, c.business_name]), 'Zgjidh');

async function preview() {
  if (!isClient && !form.client_id.value) return;
  const query = isClient ? '' : `?client_id=${form.client_id.value}`;
  const data = await api('GET', `return-requests/preview${query}`);
  $('#preview').textContent = data.orders_count
    ? `${data.orders_count} pako gati për kthim. Kosto e kthimit ${money(data.return_total)} zbritet nga barazimi i ardhshëm financiar.`
    : 'Nuk ka pako të refuzuara gati për kthim.';
}

async function load(page = 1) {
  const result = await api('GET', `return-requests?page=${page}`);
  table($('#requests'), [
    { label: 'Nr.', value: (r) => `#${r.id}` },
    { label: 'Klienti', value: (r) => esc(r.client.business_name) },
    { label: 'Data', value: (r) => date(r.created_at) },
    { label: 'Pako', right: true, value: (r) => r.orders_count },
    { label: 'Kosto', right: true, value: (r) => money(r.return_total) },
    { label: 'Gjendja', value: (r) => status(r.status) },
    { label: 'Detajet', right: true, value: (r) => `<button class="small secondary" data-id="${r.id}">Hape</button>` },
  ], result.data, 'Ende nuk ka kërkesa për kthim.');
  pager($('#requests'), result, load);
}

$('#requests').addEventListener('click', async (event) => {
  if (!event.target.dataset.id) return;
  current = await api('GET', `return-requests/${event.target.dataset.id}`);
  openDialog($('#detail-dialog'));
  $('#detail-title').textContent = `Kthimi #${current.id}, ${current.client.business_name}`;
  table($('#detail'), [
    { label: 'Porosia', value: (o) => esc(o.code) },
    { label: 'Përmbajtja', value: (o) => esc(o.description) },
    { label: 'Madhësia', value: (o) => esc(o.package_size.code) },
    { label: 'Kosto', right: true, value: (o) => money(o.return_cost) },
  ], current.orders, current.staff_note ? `Kërkesa u refuzua: ${current.staff_note}` : 'Pa pako.');
  $('#process-form').hidden = isClient || current.status !== 'pending';
  $('#method-field').hidden = true;
  options($('#p-status'), [['completed', 'Pakot iu dorëzuan klientit'], ['rejected', 'Refuzo kërkesën']]);
});

form.addEventListener('change', (event) => { if (event.target.name === 'client_id') preview(); });
onSubmit(form, async (data) => {
  await api('POST', 'return-requests', data);
  toast('Kërkesa u dërgua te menaxheri i refuzimeve.');
  form.reset();
  await Promise.all([load(), preview()]);
});
onSubmit($('#process-form'), async (data) => {
  await api('PUT', `return-requests/${current.id}`, data);
  $('#detail-dialog').close();
  toast('Vendimi u ruajt.');
  await load();
});
load();
preview();
