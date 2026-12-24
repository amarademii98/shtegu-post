import { $, api, esc, onSubmit, openDialog, options, status, table, toast } from './app.js';

const form = $('#form');
let rows = [];
let editing = null;
options(form.price_template_id, (await api('GET', 'price-templates')).map((t) => [t.id, t.name]), 'Zgjidh');

async function load() {
  rows = await api('GET', 'clients');
  table($('#rows'), [
    { label: 'Biznesi', value: (c) => `<strong>${esc(c.business_name)}</strong><br><span class="muted">${esc(c.city)}</span>` },
    { label: 'Kontakti', value: (c) => `${esc(c.user.name)}<br><span class="muted">${esc(c.user.phone)}</span>` },
    { label: 'Shablloni i kostove', value: (c) => esc(c.price_template.name) },
    { label: 'Porosi', right: true, value: (c) => c.orders_count },
    { label: 'Llogaria', value: (c) => status(c.user.is_active ? 'active' : 'inactive') },
    { label: 'Veprimi', right: true, value: (c) => `<button class="small secondary" data-id="${c.id}">Ndrysho</button>` },
  ], rows, 'Ende nuk ka klientë. Shto të parin.');
}

function open(client = null) {
  editing = client;
  openDialog($('#dialog'));
  $('#dialog-title').textContent = client ? `Ndrysho ${client.business_name}` : 'Shto klient';
  $('#password-hint').textContent = client ? 'Lëre bosh për të mos e ndryshuar.' : 'Së paku 8 shkronja.';
  form.password.required = !client;
  form.is_active.checked = client ? client.user.is_active : true;
  if (!client) return;
  ['business_name', 'price_template_id', 'city', 'address'].forEach((name) => { form.elements[name].value = client[name] ?? ''; });
  ['name', 'phone', 'email'].forEach((name) => { form.elements[name].value = client.user[name] ?? ''; });
}

$('#new').addEventListener('click', () => open());
$('#rows').addEventListener('click', (event) => {
  if (event.target.dataset.id) open(rows.find((c) => c.id === Number(event.target.dataset.id)));
});
onSubmit(form, async (data) => {
  await (editing ? api('PUT', `clients/${editing.id}`, data) : api('POST', 'clients', data));
  $('#dialog').close();
  toast('Klienti u ruajt.');
  await load();
});
load();
