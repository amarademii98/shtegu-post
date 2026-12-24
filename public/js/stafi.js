import { $, api, esc, onSubmit, openDialog, status, table, toast } from './app.js';

const form = $('#form');
let rows = [];
let editing = null;

async function load() {
  rows = await api('GET', 'users');
  table($('#rows'), [
    { label: 'Emri', value: (u) => esc(u.name) },
    { label: 'Roli', value: (u) => esc(u.role_label) },
    { label: 'Email', value: (u) => esc(u.email) },
    { label: 'Telefoni', value: (u) => esc(u.phone) },
    { label: 'Llogaria', value: (u) => status(u.is_active ? 'active' : 'inactive') },
    { label: 'Veprimi', right: true, value: (u) => `<button class="small secondary" data-id="${u.id}">Ndrysho</button>` },
  ], rows);
}

function open(user = null) {
  editing = user;
  openDialog($('#dialog'));
  $('#dialog-title').textContent = user ? `Ndrysho ${user.name}` : 'Shto person';
  $('#password-hint').textContent = user ? 'Lëre bosh për të mos e ndryshuar.' : 'Së paku 8 shkronja.';
  form.password.required = !user;
  form.is_active.checked = user ? user.is_active : true;
  if (user) ['name', 'role', 'email', 'phone'].forEach((name) => { form.elements[name].value = user[name] ?? ''; });
}

$('#new').addEventListener('click', () => open());
$('#rows').addEventListener('click', (event) => {
  if (event.target.dataset.id) open(rows.find((u) => u.id === Number(event.target.dataset.id)));
});
onSubmit(form, async (data) => {
  await (editing ? api('PUT', `users/${editing.id}`, data) : api('POST', 'users', data));
  $('#dialog').close();
  toast('Personi u ruajt.');
  await load();
});
load();
