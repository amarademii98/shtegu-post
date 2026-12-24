import { $, api, date, esc, onSubmit, openDialog, pager, run, status, table, toast } from './app.js';

const me = Number(document.body.dataset.user);
let current = null;

async function load(page = 1) {
  const result = await api('GET', `tickets?page=${page}`);
  table($('#rows'), [
    { label: 'Tema', value: (t) => esc(t.subject) },
    { label: 'Klienti', value: (t) => esc(t.client.business_name) },
    { label: 'Porosia', value: (t) => (t.order ? `<a href="/porosite/${t.order.id}">${esc(t.order.code)}</a>` : '') },
    { label: 'Gjendja', value: (t) => status(t.status) },
    { label: 'Ndryshimi i fundit', value: (t) => date(t.updated_at, true) },
    { label: 'Biseda', right: true, value: (t) => `<button class="small secondary" data-id="${t.id}">Hape</button>` },
  ], result.data, 'Nuk ka kërkesa për ndihmë.');
  pager($('#rows'), result, load);
}

async function show(id) {
  current = await api('GET', `tickets/${id}`);
  $('#ticket-title').textContent = current.subject;
  $('#ticket-order').innerHTML = current.order ? `Porosia <a href="/porosite/${current.order.id}">${esc(current.order.code)}</a>` : '';
  $('#messages').innerHTML = current.messages.map((m) => `<div class="message ${m.user_id === me ? 'mine' : ''}"><small>${esc(m.user.name)}, ${date(m.created_at, true)}</small>${esc(m.body)}</div>`).join('');
  $('#reply-form').hidden = current.status === 'closed';
}

$('#rows').addEventListener('click', async (event) => {
  if (!event.target.dataset.id) return;
  await show(event.target.dataset.id);
  openDialog($('#ticket-dialog'));
});
onSubmit($('#reply-form'), async (data) => {
  await api('POST', `tickets/${current.id}/messages`, data);
  $('#reply-form').reset();
  await Promise.all([show(current.id), load()]);
});
$('#close-ticket')?.addEventListener('click', (event) => run(event.target, async () => {
  await api('POST', `tickets/${current.id}/close`);
  $('#ticket-dialog').close();
  toast('Kërkesa u mbyll.');
  await load();
}));

if ($('#new')) {
  $('#new').addEventListener('click', () => openDialog($('#new-dialog')));
  onSubmit($('#new-form'), async (data) => {
    await api('POST', 'tickets', data);
    $('#new-dialog').close();
    toast('Kërkesa u dërgua te support-i.');
    await load();
  });
}
load();
