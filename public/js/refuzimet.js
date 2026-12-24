import { $, api, date, esc, money, onSubmit, openDialog, pager, run, table, toast } from './app.js';

const EMPTY = {
  courier: 'Asnjë korrier nuk ka pako të refuzuara pa dorëzuar.',
  depot: 'Të gjitha pakot në depo kanë vendim.',
  return: 'Nuk ka pako në depo për kthim te klienti.',
};
let stage = null;
let rows = [];
let current = null;

const ACTIONS = {
  courier: { label: 'Veprimi', right: true, value: (r) => `<button class="small" data-receive="${r.id}">Prano nga korrieri</button>` },
  depot: { label: 'Vendimi', right: true, value: (r) => `<button class="small" data-decide="${r.id}">Vendos</button>` },
  return: { label: 'Kërkesa', right: true, value: (r) => (r.order.return_request_id ? `<a href="/kthimet">Kërkesa #${r.order.return_request_id}</a>` : 'Pret kërkesën e klientit') },
};

async function load(next = stage, page = 1) {
  const result = await api('GET', `refusals?${new URLSearchParams({ stage: next ?? 'courier', page })}`);
  if (!next) {
    // Hapet faza e parë që ka punë
    next = Object.keys(result.counts).find((key) => result.counts[key] > 0) ?? 'courier';
    if (next !== 'courier') return load(next);
  }
  stage = next;
  rows = result.page.data;
  document.querySelectorAll('#stages button').forEach((button) => {
    button.setAttribute('aria-pressed', button.dataset.stage === stage);
    $('strong', button).textContent = result.counts[button.dataset.stage];
  });
  $('#receive-box').hidden = stage !== 'courier';

  table($('#refusals'), [
    { label: 'Pakoja', value: (r) => `<a href="/porosite/${r.order_id}">${esc(r.order.code)}</a>, ${esc(r.order.package_size.code)}` },
    { label: 'Klienti', value: (r) => esc(r.order.client.business_name) },
    { label: 'Marrësi', value: (r) => `${esc(r.order.recipient_name)}, ${esc(r.order.recipient_city)}` },
    { label: 'Arsyeja', value: (r) => esc(r.reason_label) },
    { label: 'Korrieri', value: (r) => esc(r.courier.name) },
    { label: 'Refuzuar më', value: (r) => date(r.created_at) },
    { label: 'Kosto e kthimit', right: true, value: (r) => money(r.order.return_cost) },
    ACTIONS[stage],
  ], rows, EMPTY[stage]);
  pager($('#refusals'), result.page, (number) => load(stage, number));
}

$('#stages').addEventListener('click', (event) => {
  const button = event.target.closest('button');
  if (button) load(button.dataset.stage);
});

$('#refusals').addEventListener('click', (event) => {
  const { receive, decide } = event.target.dataset;
  if (receive) {
    run(event.target, async () => {
      toast((await api('POST', 'refusals/receive', { refusal_ids: [Number(receive)] })).message);
      await load();
    });
  }
  if (decide) {
    current = rows.find((r) => r.id === Number(decide));
    openDialog($('#decide-dialog'));
    $('#decide-size').href = `/porosite/${current.order_id}`;
    $('#decide-order').textContent = `${current.order.code}, ${current.order.recipient_name}, tel. ${current.order.recipient_phone}. Arsyeja: ${current.reason_label}.`;
  }
});

onSubmit($('#receive-form'), async ({ code }) => {
  toast((await api('POST', 'refusals/receive', { code: code.trim().toUpperCase() })).message);
  $('#receive-form').reset();
  await load();
  $('#code').focus();
});
onSubmit($('#decide-form'), async (data) => {
  await api('PUT', `refusals/${current.id}`, data);
  $('#decide-dialog').close();
  toast('Vendimi u ruajt.');
  await load();
});
load();
