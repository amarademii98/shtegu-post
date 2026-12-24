import { $, api, date, esc, money, run, table, toast } from './app.js';

async function load() {
  const data = await api('GET', 'cash');
  $('#total').textContent = money(data.total_with_couriers);
  table($('#couriers'), [
    { label: 'Korrieri', value: (c) => esc(c.name) },
    { label: 'Telefoni', value: (c) => esc(c.phone) },
    { label: 'Porosi', right: true, value: (c) => c.orders_count },
    { label: 'Shuma', right: true, value: (c) => money(c.amount) },
    { label: 'Veprimi', right: true, value: (c) => `<button class="small" data-id="${c.id}" data-text="${esc(money(c.amount))} nga ${esc(c.name)}" ${c.orders_count ? '' : 'disabled'}>Prano paratë</button>` },
  ], data.couriers);
  table($('#handovers'), [
    { label: 'Data', value: (h) => date(h.created_at, true) },
    { label: 'Korrieri', value: (h) => esc(h.courier.name) },
    { label: 'Pranoi', value: (h) => esc(h.receiver.name) },
    { label: 'Porosi', right: true, value: (h) => h.orders_count },
    { label: 'Shuma', right: true, value: (h) => money(h.amount) },
  ], data.handovers, 'Ende nuk ka dorëzime.');
}

$('#couriers').addEventListener('click', (event) => {
  const { id, text } = event.target.dataset;
  if (!id) return;
  run(event.target, async () => {
    if (!confirm(`I numërove dhe i pranove ${text}?`)) return;
    await api('POST', 'cash', { courier_id: Number(id) });
    toast('Paratë u pranuan në arkë.');
    await load();
  });
});
load();
