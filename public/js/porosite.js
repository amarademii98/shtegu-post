import { $, api, date, esc, money, onSubmit, openDialog, options, pager, status, table, toast } from './app.js';

const isClient = document.body.dataset.role === 'client';
const filters = $('#filters');
const lookups = await api('GET', 'lookups');
const clients = isClient ? [] : await api('GET', 'clients');

options(filters.status, Object.entries(lookups.statuses), 'Të gjitha');
filters.status.value = new URLSearchParams(location.search).get('status') || '';
if (!isClient) options(filters.client_id, clients.map((c) => [c.id, c.business_name]), 'Të gjithë');

async function load(page = 1) {
  const query = new URLSearchParams({ ...Object.fromEntries(new FormData(filters)), page });
  const result = await api('GET', `orders?${query}`);
  const columns = [
    { label: 'Kodi', value: (o) => `<a href="/porosite/${o.id}">${esc(o.code)}</a>` },
    ...(isClient ? [] : [{ label: 'Klienti', value: (o) => esc(o.client.business_name) }]),
    { label: 'Marrësi', value: (o) => `${esc(o.recipient_name)}, ${esc(o.recipient_city)}` },
    { label: 'Madhësia', value: (o) => esc(o.package_size.code) },
    { label: 'Gjendja', value: (o) => status(o.status) },
    { label: 'Data', value: (o) => date(o.created_at) },
    { label: 'Arkëtimi', right: true, value: (o) => money(o.cod_amount) },
    { label: 'Transporti', right: true, value: (o) => money(o.delivery_cost) },
  ];
  table($('#orders'), columns, result.data, 'Asnjë porosi nuk përputhet me kërkimin.');
  pager($('#orders'), result, load);
}

filters.addEventListener('submit', (event) => { event.preventDefault(); load().catch((e) => toast(e.message, true)); });
load();

/* ---------- Porosia e re ---------- */
const form = $('#order-form');
if (form) {
  const sizes = lookups.sizes.map((s) => [s.id, `${s.code}, ${s.name.toLowerCase()} (deri ${Number(s.max_weight)} kg)`]);
  options(form.package_size_id, sizes, 'Zgjidh');
  options(form.zone_id, lookups.zones.map((z) => [z.id, z.name]), 'Zgjidh');
  if (!isClient) options(form.client_id, clients.filter((c) => c.user.is_active).map((c) => [c.id, c.business_name]), 'Zgjidh');

  const updateQuote = async () => {
    const { zone_id: zone, package_size_id: size, cod_amount: cod } = form;
    const client = isClient ? '' : form.client_id.value;
    if (!zone.value || !size.value || (!isClient && !client)) return;
    try {
      const query = new URLSearchParams({ zone_id: zone.value, package_size_id: size.value, client_id: client });
      const quote = await api('GET', `quote?${query}`);
      const net = Number(cod.value || 0) - Number(quote.delivery_cost);
      $('#quote').textContent = `Transporti kushton ${money(quote.delivery_cost)}. `
        + `Pas dorëzimit, klientit i mbeten ${money(net)}. Nëse pakoja refuzohet, kthimi kushton ${money(quote.return_cost)}.`;
    } catch (error) { $('#quote').textContent = error.message; }
  };
  form.addEventListener('change', updateQuote);

  $('#new-order').addEventListener('click', () => {
    openDialog($('#order-dialog'));
    $('#quote').textContent = 'Zgjidh zonën dhe madhësinë për të parë koston.';
  });
  onSubmit(form, async (data) => {
    const order = await api('POST', 'orders', data);
    $('#order-dialog').close();
    toast(`Porosia ${order.code} u regjistrua.`);
    load();
  });
}
