import { $, api, esc, isoDate, money, onSubmit, table } from './app.js';

const MONTHS = ['Janar', 'Shkurt', 'Mars', 'Prill', 'Maj', 'Qershor', 'Korrik', 'Gusht', 'Shtator', 'Tetor', 'Nëntor', 'Dhjetor'];
const monthName = (value) => MONTHS[Number(value.slice(5)) - 1];

/** Grafik me dy shtylla për muaj, i vizatuar si SVG pa librari të jashtme. */
function drawChart(container, months) {
  const width = 900, height = 280, left = 70, bottom = 34, top = 12;
  const max = Math.max(1, ...months.flatMap((m) => [m.total_income, m.total_expenses]));
  // Hap i rrumbullakët për boshtin: 1, 2 ose 5 herë një fuqi të dhjetës
  const rough = max / 4;
  const power = 10 ** Math.floor(Math.log10(rough));
  const step = [1, 2, 5, 10].map((n) => n * power).find((n) => n >= rough);
  const ceiling = Math.ceil(max / step) * step;
  const y = (value) => top + (height - top - bottom) * (1 - value / ceiling);
  const slot = (width - left) / months.length;

  const bar = (x, value, color) => {
    const h = y(0) - y(value);
    const r = Math.min(4, h);
    return h <= 0 ? '' : `<path fill="${color}" d="M${x} ${y(0)}v${-(h - r)}q0 ${-r} ${r} ${-r}h${22 - 2 * r}q${r} 0 ${r} ${r}v${h - r}z"/>`;
  };
  let svg = '';
  for (let value = 0; value <= ceiling + step / 2; value += step) {
    svg += `<line x1="${left}" x2="${width}" y1="${y(value)}" y2="${y(value)}" stroke="#dde3e9"/>
      <text x="${left - 10}" y="${y(value) + 4}" text-anchor="end">${String(Math.round(value)).replace(/\B(?=(\d{3})+(?!\d))/g, '.')} €</text>`;
  }
  months.forEach((m, i) => {
    const middle = left + slot * (i + 0.5);
    svg += bar(middle - 23, m.total_income, '#54459a') + bar(middle + 1, m.total_expenses, '#e8590c');
    svg += `<text x="${middle}" y="${height - 10}" text-anchor="middle">${monthName(m.month)}</text>
      <rect data-i="${i}" x="${left + slot * i}" y="0" width="${slot}" height="${height}" fill="transparent"/>`;
  });
  container.innerHTML = `<svg viewBox="0 0 ${width} ${height}" role="img" aria-label="Hyrjet dhe daljet për gjashtë muaj. Vlerat janë në tabelën më poshtë.">${svg}</svg>`;

  container.onpointermove = (event) => {
    const i = event.target.dataset?.i;
    container.querySelector('.chart-tip')?.remove();
    if (i === undefined) return;
    const m = months[i];
    const tip = document.createElement('div');
    tip.className = 'chart-tip';
    tip.style.left = `${Math.min(85, Math.max(15, ((left + slot * (Number(i) + 0.5)) / width) * 100))}%`;
    tip.style.top = '0';
    tip.innerHTML = `<strong>${monthName(m.month)}</strong><br>Hyrje ${money(m.total_income)}<br>Dalje ${money(m.total_expenses)}<br>Fitimi ${money(m.profit)}`;
    container.append(tip);
  };
  container.onpointerleave = () => container.querySelector('.chart-tip')?.remove();
}

async function load({ from, to }) {
  const data = await api('GET', `reports/profit?${new URLSearchParams({ from, to })}`);
  const s = data.summary;
  $('#summary').innerHTML = [
    ['Nga transporti', s.delivery_income], ['Nga kthimet', s.return_income], ['Hyrje të tjera', s.other_income],
    ['Fitimi i korrierëve', -s.courier_cost], ['Dalje të tjera', -s.expenses], ['Fitimi', s.profit],
  ].map(([label, value], i) => `<div><dt>${label}</dt><dd class="num ${i === 5 ? (value < 0 ? 'bad' : 'good') : ''}">${money(value)}</dd></div>`).join('');

  drawChart($('#chart'), data.monthly);
  table($('#monthly'), [
    { label: 'Muaji', value: (m) => monthName(m.month) },
    { label: 'Transport dhe kthime', right: true, value: (m) => money(m.delivery_income + m.return_income) },
    { label: 'Hyrje të tjera', right: true, value: (m) => money(m.other_income) },
    { label: 'Korrierët', right: true, value: (m) => money(m.courier_cost) },
    { label: 'Dalje të tjera', right: true, value: (m) => money(m.expenses) },
    { label: 'Fitimi', right: true, value: (m) => `<strong>${money(m.profit)}</strong>` },
  ], data.monthly);
  table($('#clients'), [
    { label: 'Klienti', value: (c) => esc(c.business_name) },
    { label: 'Dorëzuar', right: true, value: (c) => c.delivered },
    { label: 'Kthyer', right: true, value: (c) => c.returned },
    { label: 'E hyra', right: true, value: (c) => money(c.income) },
  ], data.clients, 'Asnjë dorëzim në këtë periudhë.');
  table($('#categories'), [
    { label: 'Kategoria', value: (c) => esc(c.category) },
    { label: 'Lloji', value: (c) => (c.type === 'income' ? 'Hyrje' : 'Dalje') },
    { label: 'Shuma', right: true, value: (c) => money(c.total) },
  ], data.categories, 'Asnjë hyrje ose dalje në këtë periudhë.');
}

const form = $('#period');
const now = new Date();
form.from.value = isoDate(new Date(now.getFullYear(), now.getMonth(), 1));
form.to.value = isoDate(now);
onSubmit(form, load);
form.requestSubmit();
