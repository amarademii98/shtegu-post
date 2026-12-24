import { $, api, money, status } from './app.js';

const role = document.body.dataset.role;
const data = await api('GET', 'dashboard');
const figure = (label, value, tone = '') => `<div${tone === 'main' ? ' class="main"' : ''}><dt>${label}</dt><dd class="num ${tone}">${value}</dd></div>`;
let html = '';

if (data.profit) {
  html += `<h2>Këtë muaj</h2><br><dl class="figures">
    ${figure('Fitimi', money(data.profit.profit), 'main')}
    ${figure('Të hyra gjithsej', money(data.profit.total_income))}
    ${figure('Dalje', money(data.profit.total_expenses))}
    ${figure('Para te korrierët', money(data.cash_with_couriers))}</dl>`;
}

if (data.balance) {
  html += `<h2>Bilanci im</h2><br><dl class="figures">
    ${figure('Gati për pagesë', money(data.balance.net_amount), 'main')}
    ${figure('Para të arkëtuara', money(data.balance.cod_total))}
    ${figure('Kosto e transportit', money(data.balance.delivery_total))}
    ${figure('Kosto e kthimeve', money(data.balance.return_total))}</dl>`;
}

$('#figures').innerHTML = html;
html = '';

if (data.pending) {
  // Secili rol sheh vetëm punët që mund t'i kryejë
  const tasks = [
    ['settlements', 'Barazime për të paguar', '/barazimet', ['admin', 'financier']],
    ['refusals_courier', 'Refuzime ende te korrierët', '/refuzimet', ['admin', 'manager']],
    ['refusals_depot', 'Refuzime në depo pa vendim', '/refuzimet', ['admin', 'manager']],
    ['returns', 'Kërkesa për kthim', '/kthimet', ['admin', 'manager']],
    ['tickets', 'Kërkesa pa përgjigje', '/support', ['admin', 'manager', 'support']],
  ].filter(([, , , roles]) => roles.includes(role));

  if (tasks.length) {
    html += `<section class="panel"><header><h2>Për t'u kryer</h2></header><table><tbody>
      ${tasks.map(([key, label, url]) => `<tr><td>${label}</td><td class="right"><strong>${data.pending[key]}</strong></td>
        <td class="right"><a href="${url}">Hape</a></td></tr>`).join('')}
    </tbody></table></section>`;
  }
}

html += `<section class="panel"><header><h2>Porositë sipas gjendjes</h2></header><table><tbody>
  ${data.statuses.map((s) => `<tr><td>${status(s.status)}</td><td class="right">${s.total}</td>
    <td class="right"><a href="/porosite?status=${s.status}" aria-label="Shiko: ${s.label}">Shiko</a></td></tr>`).join('')}
</tbody></table></section>`;

$('#panel').innerHTML = html;

if ($('#overview')) {
  const { startOverview } = await import('./ballina.js');
  startOverview();
}
