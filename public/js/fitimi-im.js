import { $, api, date, esc, isoDate, money, onSubmit, table } from './app.js';

async function load({ from, to }) {
  const data = await api('GET', `my-earnings?${new URLSearchParams({ from, to })}`);
  $('#today').innerHTML = `
    <div class="main"><dt>Shitja sot</dt><dd class="num">${money(data.today.sales)}</dd></div>
    <div><dt>Fitimi im sot</dt><dd class="num">${money(data.today.earnings)}</dd></div>
    <div><dt>Dorëzuar sot</dt><dd class="num">${data.today.delivered}</dd></div>
    <div><dt>Pa paguar ende</dt><dd class="num">${money(data.unpaid)}</dd></div>`;

  const total = { day: null, refused: data.days.reduce((sum, d) => sum + d.refused, 0), ...data.period };
  table($('#days'), [
    { label: 'Dita', value: (d) => (d.day ? date(`${d.day}T00:00`) : '<strong>Gjithsej</strong>') },
    { label: 'Dorëzuar', right: true, value: (d) => d.delivered },
    { label: 'Refuzuar', right: true, value: (d) => d.refused },
    { label: 'Shitja', right: true, value: (d) => money(d.sales) },
    { label: 'Fitimi im', right: true, value: (d) => `<strong>${money(d.earnings)}</strong>` },
  ], data.days.length ? [...data.days, total] : [], 'Nuk ke dorëzime në këtë periudhë.');

  table($('#fees'), [
    { label: 'Madhësia', value: (s) => `${esc(s.code)}, ${esc(s.name.toLowerCase())} (deri ${Number(s.max_weight)} kg)` },
    { label: 'Për pako', right: true, value: (s) => money(s.courier_fee) },
  ], data.fees);
  table($('#payouts'), [
    { label: 'Data', value: (p) => date(p.created_at) },
    { label: 'Pako', right: true, value: (p) => p.orders_count },
    { label: 'Shuma', right: true, value: (p) => money(p.amount) },
  ], data.payouts, 'Ende nuk ke marrë pagesë.');
}

const form = $('#period');
const now = new Date();
form.from.value = isoDate(new Date(now.getFullYear(), now.getMonth(), 1));
form.to.value = isoDate(now);
onSubmit(form, load);
form.requestSubmit();
