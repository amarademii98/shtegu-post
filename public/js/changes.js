import { esc } from './app.js';

const FIELDS = {
  status: 'Gjendja', package_size_id: 'Madhësia', delivery_cost: 'Kosto e transportit', return_cost: 'Kosto e kthimit',
  courier_id: 'Korrieri', settlement_id: 'Barazimi', return_request_id: 'Kërkesa e kthimit', cash_handover_id: 'Dorëzimi në arkë',
  delivered_at: 'Dorëzuar më', returned_at: 'Kthyer më', recipient_name: 'Marrësi', recipient_phone: 'Telefoni',
  recipient_city: 'Qyteti', recipient_address: 'Adresa', price_template_id: 'Shablloni', delivery_price: 'Çmimi i transportit',
  return_price: 'Çmimi i kthimit', amount: 'Shuma', category: 'Kategoria', is_active: 'Aktiv', role: 'Roli', name: 'Emri',
  decision: 'Vendimi', processed_by: 'Procesuar nga', processed_at: 'Procesuar më', code: 'Kodi', note: 'Shënimi',
  description: 'Përshkrimi', date: 'Data', type: 'Lloji', payment_method: 'Pagesa', email: 'Email', phone: 'Telefoni',
  business_name: 'Biznesi', city: 'Qyteti', address: 'Adresa', client_id: 'Klienti', zone_id: 'Zona', user_id: 'Përdoruesi',
  cod_amount: 'Arkëtimi', net_amount: 'Për pagesë', id: 'Nr.', decision_note: 'Shënimi i vendimit', staff_note: 'Shënimi i stafit',
  client_note: 'Shënimi i klientit', courier_note: 'Shënimi', deleted_at: 'Fshirë më', order_id: 'Porosia', reason: 'Arsyeja',
  requested_by: 'Kërkuar nga', received_by: 'Pranuar nga', orders_count: 'Numri i pakove', delivered_count: 'Të dorëzuara',
  returned_count: 'Të kthyera', cod_total: 'Arkëtuar gjithsej', delivery_total: 'Transporti gjithsej', return_total: 'Kthimet gjithsej',
  courier_fee: 'Fitimi i korrierit', courier_payout_id: 'Pagesa e korrierit', received_at: 'Pranuar më', paid_by: 'Paguar nga',
  subject: 'Tema', is_default: 'Standard', max_weight: 'Pesha maksimale',
};

/** Paraqet vlerat para dhe pas një ndryshimi të ruajtur në historik. */
export function changes(audit) {
  const before = audit.old_values ?? {};
  const after = audit.new_values ?? {};
  const keys = [...new Set([...Object.keys(before), ...Object.keys(after)])];
  const show = (value) => (value === null || value === undefined || value === '' ? 'bosh' : esc(value));

  return `<ul class="diff">${keys.map((key) => {
    const label = esc(FIELDS[key] ?? key);
    if (audit.action === 'created') return `<li>${label}: ${show(after[key])}</li>`;
    if (audit.action === 'deleted') return `<li>${label}: <del>${show(before[key])}</del></li>`;
    return `<li>${label}: <del>${show(before[key])}</del> <ins>${show(after[key])}</ins></li>`;
  }).join('')}</ul>`;
}
