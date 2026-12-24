import { $, api, date, esc, money, onSubmit, run, table, toast } from './app.js';

const role = document.body.dataset.role;
const canEdit = ['manager', 'admin'].includes(role);
const canPay = ['financier', 'admin'].includes(role);

async function load() {
  const data = await api('GET', 'courier-fees');

  $('#fees').innerHTML = data.fees.map((s) => `<div class="field">
    <label for="fee-${s.id}">${esc(s.code)}, ${esc(s.name.toLowerCase())} (€)</label>
    <input id="fee-${s.id}" data-id="${s.id}" type="number" min="0" max="100" step="0.01" required value="${esc(s.courier_fee)}" ${canEdit ? '' : 'disabled'}>
    <p class="muted">deri ${Number(s.max_weight)} kg</p></div>`).join('');

  table($('#couriers'), [
    { label: 'Korrieri', value: (c) => `<strong>${esc(c.name)}</strong>` },
    { label: 'Shitja sot', right: true, value: (c) => money(c.today.sales) },
    { label: 'Pako këtë muaj', right: true, value: (c) => c.month.delivered },
    { label: 'Fitimi këtë muaj', right: true, value: (c) => money(c.month.earnings) },
    { label: 'Pa paguar', right: true, value: (c) => `<strong>${money(c.unpaid_amount)}</strong>` },
    ...(canPay ? [{ label: 'Veprimi', right: true, value: (c) => `<button class="small" data-id="${c.id}" data-text="${esc(money(c.unpaid_amount))} te ${esc(c.name)}" ${c.unpaid_count ? '' : 'disabled'}>Paguaj</button>` }] : []),
  ], data.couriers, 'Ende nuk ka korrierë. Shtoji te Stafi.');

  table($('#payouts'), [
    { label: 'Data', value: (p) => date(p.created_at, true) },
    { label: 'Korrieri', value: (p) => esc(p.courier.name) },
    { label: 'Pagoi', value: (p) => esc(p.payer.name) },
    { label: 'Pako', right: true, value: (p) => p.orders_count },
    { label: 'Shuma', right: true, value: (p) => money(p.amount) },
  ], data.payouts, 'Ende nuk ka pagesa.');
}

onSubmit($('#fees-form'), async () => {
  const fees = [...document.querySelectorAll('#fees input')].map((input) => ({ id: Number(input.dataset.id), courier_fee: input.value }));
  toast((await api('PUT', 'courier-fees', { fees })).message);
  await load();
});
$('#couriers').addEventListener('click', (event) => {
  const { id, text } = event.target.dataset;
  if (!id) return;
  run(event.target, async () => {
    if (!confirm(`I pagove ${text}?`)) return;
    await api('POST', 'courier-payouts', { courier_id: Number(id) });
    toast('Pagesa u regjistrua.');
    await load();
  });
});
load();
