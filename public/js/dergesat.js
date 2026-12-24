import { $, api, esc, money, onSubmit, openDialog, options, run, toast } from './app.js';

options($('#reason'), Object.entries((await api('GET', 'lookups')).reasons), 'Zgjidh arsyen');
let refusing = null;

async function load() {
  const { orders, cash, delivered_today: today } = await api('GET', 'deliveries');
  $('#summary').innerHTML = `<div><dt>Pako për dorëzim</dt><dd>${orders.length}</dd></div>
    <div><dt>Dorëzuar sot</dt><dd>${today}</dd></div><div><dt>Para për arkë</dt><dd class="num">${money(cash)}</dd></div>`;

  $('#stops').innerHTML = orders.map((o) => `<article class="label">
    <div class="label-top"><span>${esc(o.recipient_city)}</span><span>${esc(o.package_size.code)}</span></div>
    <address><div class="to">${esc(o.recipient_name)}</div>${esc(o.recipient_address)}<br>
      <a href="tel:${esc(o.recipient_phone.replace(/[^+\d]/g, ''))}">${esc(o.recipient_phone)}</a>
      ${o.note ? `<br><span class="muted">${esc(o.note)}</span>` : ''}</address>
    <div><span class="muted">${esc(o.code)}, ${esc(o.client.business_name)}</span><div class="to num">Arkëto ${money(o.cod_amount)}</div></div>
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
  toast('Refuzimi u shënua. Ktheje pakon në depo.');
  await load();
});
load();
