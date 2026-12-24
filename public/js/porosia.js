import { $, api, date, esc, money, onSubmit, openDialog, options, run, status, table } from './app.js';
import { changes } from './changes.js';

const id = $('#order').dataset.id;
const order = await api('GET', `orders/${id}`);
const reload = () => location.reload();

$('#status').innerHTML = status(order.status);
$('#events').innerHTML = order.events.map((e) => `<li><strong>${esc(e.status_label)}</strong>
  <br>${esc(e.note)}<br><span class="muted">${date(e.created_at, true)}${e.user ? `, ${esc(e.user.name)}` : ''}</span></li>`).join('');

const settled = order.settlement ? status(order.settlement.status) : 'Pa barazuar';
table($('#money'), [{ label: 'Përshkrimi', value: (r) => r[0] }, { label: 'Vlera', right: true, value: (r) => r[1] }], [
  ['Përmbajtja', esc(order.description)],
  ['Arkëtohet nga marrësi', money(order.cod_amount)],
  ['Kosto e transportit', money(order.delivery_cost)],
  ['Kosto nëse kthehet', money(order.return_cost)],
  ['Korrieri', order.courier ? esc(order.courier.name) : 'Pa caktuar'],
  ['Barazimi financiar', settled],
  ...(order.note ? [['Shënimi', esc(order.note)]] : []),
]);

if ($('#history')) {
  const history = await api('GET', `audits?entity=Order&entity_id=${id}`);
  table($('#history'), [
    { label: 'Kur dhe kush', value: (a) => `${date(a.created_at, true)}<br><span class="muted">${esc(a.user?.name ?? 'Sistemi')}</span>` },
    { label: 'Ndryshimi', value: changes },
  ], history.data.filter((a) => a.action === 'updated'));
}

/* Butonat shfaqen vetëm kur veprimi lejohet në gjendjen aktuale */
const finished = ['delivered', 'returned', 'cancelled'].includes(order.status);
if ($('#cancel')) $('#cancel').hidden = order.status !== 'registered';
if ($('#edit')) $('#edit').hidden = finished;
if ($('#reprice')) $('#reprice').hidden = Boolean(order.settlement_id) || ['returned', 'cancelled'].includes(order.status);
if ($('#resize')) $('#resize').hidden = Boolean(order.settlement_id || order.return_request_id) || ['returned', 'cancelled'].includes(order.status);

$('#cancel')?.addEventListener('click', (event) => run(event.target, async () => {
  if (!confirm(`Ta anuloj porosinë ${order.code}?`)) return;
  await api('POST', `orders/${id}/cancel`);
  reload();
}));

$('#resize')?.addEventListener('click', async () => {
  const { sizes } = await api('GET', 'lookups');
  openDialog($('#size-dialog'));
  options($('#s-size'), sizes.filter((s) => s.id !== order.package_size_id).map((s) => [s.id, `${s.code}, ${s.name.toLowerCase()}`]));
});
onSubmit($('#size-form'), async (data) => { await api('PUT', `orders/${id}/size`, data); reload(); });

$('#reprice')?.addEventListener('click', () => {
  openDialog($('#price-dialog'));
  $('#p-cod').value = order.cod_amount;
  $('#p-cod').readOnly = order.status === 'delivered'; // paratë janë marrë tashmë
  $('#p-delivery').value = order.delivery_cost;
});
onSubmit($('#price-form'), async (data) => { await api('PUT', `orders/${id}/price`, data); reload(); });

$('#edit')?.addEventListener('click', () => {
  openDialog($('#edit-dialog'));
  ['recipient_name', 'recipient_phone', 'recipient_city', 'recipient_address', 'note'].forEach((name) => {
    $('#edit-form').elements[name].value = order[name] ?? '';
  });
});
onSubmit($('#edit-form'), async (data) => { await api('PUT', `orders/${id}`, data); reload(); });
