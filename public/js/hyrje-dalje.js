import { $, api, date, esc, isoDate, money, onSubmit, openDialog, options, pager, run, table, toast } from './app.js';

const { categories } = await api('GET', 'lookups');
const form = $('#form');
let rows = [];
let editing = null;

const fillCategories = () => options(form.category, categories[form.type.value].map((c) => [c, c]));
form.type.addEventListener('change', fillCategories);

async function load(page = 1) {
  const result = await api('GET', `transactions?${new URLSearchParams({ type: $('#filter').value, page })}`);
  rows = result.data;
  table($('#rows'), [
    { label: 'Data', value: (t) => date(t.date) },
    { label: 'Lloji', value: (t) => (t.type === 'income' ? 'Hyrje' : 'Dalje') },
    { label: 'Kategoria', value: (t) => esc(t.category) },
    { label: 'Përshkrimi', value: (t) => esc(t.description) },
    { label: 'Regjistroi', value: (t) => esc(t.user.name) },
    { label: 'Shuma', right: true, value: (t) => money(t.type === 'income' ? t.amount : -t.amount) },
    { label: 'Veprimet', right: true, value: (t) => `<button class="small secondary" data-edit="${t.id}">Ndrysho</button> <button class="small danger" data-delete="${t.id}">Fshi</button>` },
  ], rows, 'Ende nuk ka hyrje ose dalje. Shto të parën.');
  pager($('#rows'), result, load);
}

function open(row = null) {
  editing = row;
  openDialog($('#dialog'));
  $('#dialog-title').textContent = row ? 'Ndrysho rreshtin' : 'Shto hyrje ose dalje';
  if (row) form.type.value = row.type;
  fillCategories();
  form.date.value = row ? row.date : isoDate();
  if (row) ['category', 'amount', 'description'].forEach((name) => { form.elements[name].value = row[name] ?? ''; });
}

$('#new').addEventListener('click', () => open());
$('#filter').addEventListener('change', () => load());
$('#rows').addEventListener('click', (event) => {
  const { edit, delete: remove } = event.target.dataset;
  if (edit) open(rows.find((r) => r.id === Number(edit)));
  if (remove) {
    run(event.target, async () => {
      if (!confirm('Ta fshij këtë rresht? Kopja mbetet në historik.')) return;
      await api('DELETE', `transactions/${remove}`);
      toast('Rreshti u fshi.');
      await load();
    });
  }
});
onSubmit(form, async (data) => {
  await (editing ? api('PUT', `transactions/${editing.id}`, data) : api('POST', 'transactions', data));
  $('#dialog').close();
  toast('U ruajt.');
  await load();
});
load();
