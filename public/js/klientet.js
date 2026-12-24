import { $, api, esc, onSubmit, openDialog, options, status, table, toast } from './app.js';

const form = $('#form');
let rows = [];
let editing = null;
const templates = await api('GET', 'price-templates');
options(form.price_template_id, templates.map((t) => [t.id, t.name]), 'Zgjidh');

async function load() {
  rows = await api('GET', 'clients');
  table($('#rows'), [
    { label: 'Biznesi', value: (c) => `<strong>${esc(c.business_name)}</strong><br><span class="muted">${esc(c.city)}</span>` },
    { label: 'Kontakti', value: (c) => `${esc(c.user.name)}<br><span class="muted">${esc(c.user.phone)}</span>` },
    { label: 'Shablloni i kostove', value: (c) => `<select data-client="${c.id}" aria-label="Shablloni i ${esc(c.business_name)}">${templates.map((t) => `<option value="${t.id}" ${t.id === c.price_template_id ? 'selected' : ''}>${esc(t.name)}</option>`).join('')}</select>` },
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
// Shablloni ndryshohet drejtpërdrejt nga tabela
$('#rows').addEventListener('change', async (event) => {
  const { client } = event.target.dataset;
  if (!client) return;
  try {
    toast((await api('PUT', `price-templates/${event.target.value}/clients`, { client_ids: [Number(client)] })).message);
  } catch (error) { toast(error.message, true); }
  await load();
});
onSubmit(form, async (data) => {
  await (editing ? api('PUT', `clients/${editing.id}`, data) : api('POST', 'clients', data));
  $('#dialog').close();
  toast('Klienti u ruajt.');
  await load();
});
load();
