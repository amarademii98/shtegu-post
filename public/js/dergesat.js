import { $, api, date, esc, money, onSubmit, openDialog, options, run, table, toast } from './app.js';

options($('#reason'), Object.entries((await api('GET', 'lookups')).reasons), 'Zgjidh arsyen');
let refusing = null;

async function load() {
  const { orders, cash, today, refusals } = await api('GET', 'deliveries');
  $('#summary').innerHTML = `
    <div class="main"><dt>Për dorëzim</dt><dd>${orders.length} pako</dd></div>
    <div><dt>Shitja sot</dt><dd class="num">${money(today.sales)}</dd></div>
    <div><dt>Fitimi im sot</dt><dd class="num">${money(today.earnings)}</dd></div>
    <div><dt>Para për arkë</dt><dd class="num">${money(cash)}</dd></div>`;

  $('#refusals').hidden = !refusals.length;
  table($('#refusal-rows'), [
    { label: 'Pakoja', value: (r) => `<strong>${esc(r.order.code)}</strong>, ${esc(r.order.package_size.code)}` },
    { label: 'Marrësi', value: (r) => `${esc(r.order.recipient_name)}, ${esc(r.order.recipient_city)}` },
    { label: 'Arsyeja', value: (r) => esc(r.reason_label) },
    { label: 'Refuzuar më', value: (r) => date(r.created_at, true) },
  ], refusals);

  $('#stops').innerHTML = orders.map((o) => `<article class="label">
    <div class="label-top"><span>${esc(o.recipient_city)}</span><span>${esc(o.package_size.code)}</span></div>
    <address><div class="to">${esc(o.recipient_name)}</div>${esc(o.recipient_address)}
      ${o.note ? `<br><span class="muted">${esc(o.note)}</span>` : ''}</address>
    <div><span class="muted">${esc(o.code)}, ${esc(o.client.business_name)}</span><div class="to num">Arkëto ${money(o.cod_amount)}</div></div>
    <div class="actions">
      <a class="button secondary" href="tel:${esc(o.recipient_phone.replace(/[^+\d]/g, ''))}" aria-label="Thirr ${esc(o.recipient_name)}">Thirr</a>
      <a class="button secondary" target="_blank" rel="noopener" href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(`${o.recipient_address}, ${o.recipient_city}`)}">Harta</a>
    </div>
    <div class="actions"><button data-deliver="${o.id}">U dorëzua</button><button class="danger" data-refuse="${o.id}">U refuzua</button></div>
  </article>`).join('') || '<p class="muted">Nuk ke pako për dorëzim. Depoisti i cakton këtu kur t\'i ngarkojë te ti.</p>';
}

$('#stops').addEventListener('click', (event) => {
  const { deliver, refuse } = event.target.dataset;
  if (deliver) {
    run(event.target, async () => {
      if (!confirm('I more paratë dhe e dorëzove pakon?')) return;
      const order = await api('POST', `deliveries/${deliver}/deliver`);
      toast(`${order.code} u dorëzua.`);
      await load();
    });
  }
  if (refuse) { refusing = refuse; openDialog($('#refuse-dialog')); }
});

onSubmit($('#refuse-form'), async (data) => {
  await api('POST', `deliveries/${refusing}/refuse`, data);
  $('#refuse-dialog').close();
  toast('Refuzimi u shënua. Dorëzoja pakon menaxherit të refuzimeve.');
  await load();
});
load();
