import { $, api, esc, money, onSubmit, openDialog, run, toast } from './app.js';

const { sizes, zones } = await api('GET', 'lookups');
const form = $('#form');
let templates = [];
let editing = null;

const findItem = (template, size, zone) => template?.items.find((i) => i.package_size_id === size.id && i.zone_id === zone.id);

async function load() {
  templates = await api('GET', 'price-templates');
  $('#templates').innerHTML = templates.map((t) => `<section class="panel">
    <header><div><h2>${esc(t.name)}</h2><span class="muted">${esc(t.description)}</span></div>
      <div class="actions"><button class="small" data-assign="${t.id}">Cakto klientë</button><button class="small secondary" data-edit="${t.id}">Ndrysho çmimet</button>
      ${t.is_default || t.clients_count ? '' : `<button class="small danger" data-delete="${t.id}">Fshi</button>`}</div></header>
    <p class="panel-body">${t.clients.length ? `Klientët: ${t.clients.map((c) => esc(c.business_name)).join(', ')}` : 'Asnjë klient nuk e përdor ende.'}</p>
    <div class="table-wrap"><table><thead><tr><th scope="col">Madhësia</th>${zones.map((z) => `<th scope="col" class="right">${esc(z.name)}</th>`).join('')}</tr></thead>
    <tbody>${sizes.map((s) => `<tr><th scope="row">${esc(s.code)}, deri ${Number(s.max_weight)} kg</th>${zones.map((z) => {
      const item = findItem(t, s, z);
      return `<td class="right">${item ? `${money(item.delivery_price)}<br><span class="muted">kthimi ${money(item.return_price)}</span>` : 'Pa çmim'}</td>`;
    }).join('')}</tr>`).join('')}</tbody></table></div></section>`).join('');
}

function open(template = null) {
  editing = template;
  $('#prices').innerHTML = zones.map((z) => `<fieldset style="border:1px solid var(--line);margin:0 0 1rem;padding:.75rem 1rem">
    <legend><strong>${esc(z.name)}</strong></legend>
    <table><thead><tr><th scope="col">Madhësia</th><th scope="col">Transporti (€)</th><th scope="col">Kthimi (€)</th></tr></thead><tbody>
    ${sizes.map((s) => {
      const item = findItem(template, s, z);
      const input = (kind, value, label) => `<input type="number" min="0" step="0.01" required data-kind="${kind}" data-size="${s.id}" data-zone="${z.id}" value="${value ?? ''}" aria-label="${label} ${esc(s.code)}, ${esc(z.name)}">`;
      return `<tr><th scope="row">${esc(s.code)}</th><td>${input('delivery', item?.delivery_price, 'Transporti')}</td><td>${input('return', item?.return_price, 'Kthimi')}</td></tr>`;
    }).join('')}</tbody></table></fieldset>`).join('');
  openDialog($('#dialog'));
  $('#dialog-title').textContent = template ? `Ndrysho ${template.name}` : 'Shto shabllon';
  form.name.value = template?.name ?? '';
  form.elements.description.value = template?.description ?? '';
}

$('#new').addEventListener('click', () => open());
$('#templates').addEventListener('click', (event) => {
  const { edit, delete: remove, assign } = event.target.dataset;
  if (assign) openAssign(templates.find((t) => t.id === Number(assign)));
  if (edit) open(templates.find((t) => t.id === Number(edit)));
  if (remove) {
    run(event.target, async () => {
      if (!confirm('Ta fshij këtë shabllon?')) return;
      await api('DELETE', `price-templates/${remove}`);
      toast('Shablloni u fshi.');
      await load();
    });
  }
});
/* Caktimi i klientëve: tregohet edhe shablloni ku janë tani */
let assigning = null;
function openAssign(template) {
  assigning = template;
  openDialog($('#assign-dialog'));
  $('#assign-title').textContent = `Cakto klientë te ${template.name}`;
  const others = templates.filter((t) => t.id !== template.id).flatMap((t) => t.clients.map((c) => ({ ...c, from: t.name })))
    .sort((a, b) => a.business_name.localeCompare(b.business_name));
  $('#assign-list').innerHTML = others.map((c) => `<label><input type="checkbox" value="${c.id}"> ${esc(c.business_name)} <span class="muted">tani te ${esc(c.from)}</span></label>`).join('')
    || '<p class="muted">Të gjithë klientët janë tashmë në këtë shabllon.</p>';
}
onSubmit($('#assign-form'), async () => {
  const client_ids = [...document.querySelectorAll('#assign-list input:checked')].map((box) => Number(box.value));
  if (!client_ids.length) throw new Error('Zgjidh së paku një klient.');
  const { message } = await api('PUT', `price-templates/${assigning.id}/clients`, { client_ids });
  $('#assign-dialog').close();
  toast(message);
  await load();
});
onSubmit(form, async ({ name, description }) => {
  const price = (kind, s, z) => $(`[data-kind="${kind}"][data-size="${s.id}"][data-zone="${z.id}"]`).value;
  const items = sizes.flatMap((s) => zones.map((z) => ({
    package_size_id: s.id, zone_id: z.id, delivery_price: price('delivery', s, z), return_price: price('return', s, z),
  })));
  const body = { name, description, items };
  await (editing ? api('PUT', `price-templates/${editing.id}`, body) : api('POST', 'price-templates', body));
  $('#dialog').close();
  toast('Shablloni u ruajt.');
  await load();
});
load();
