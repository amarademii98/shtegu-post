/* Funksionet e përbashkëta që i përdorin të gjitha ekranet. */

/** Thirrja e API-së me Fetch. Dërgon dhe merr JSON; te gabimet hedh një Error. */
export async function api(method, path, body) {
  const response = await fetch(`/api/${path}`, {
    method,
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
    },
    body: body ? JSON.stringify(body) : undefined,
  });

  if (response.status === 204) return null; // DELETE nuk kthen përmbajtje
  const data = await response.json().catch(() => ({}));

  if (response.status === 401 || response.status === 419) {
    location.href = '/login'; // sesioni ka skaduar
  }
  if (!response.ok) {
    const error = new Error(data.message || 'Serveri nuk u përgjigj. Provo përsëri.');
    error.fields = data.errors || {};
    throw error;
  }
  return data;
}

export const $ = (selector, root = document) => root.querySelector(selector);

/** Kthen tekstin e përdoruesit në HTML të sigurt (mbrojtje nga XSS). */
export function esc(value) {
  const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };
  return String(value ?? '').replace(/[&<>"']/g, (char) => map[char]);
}

export function money(value) {
  const [whole, cents] = Math.abs(Number(value || 0)).toFixed(2).split('.');
  const sign = Number(value) < 0 ? '−' : '';
  return `${sign}${whole.replace(/\B(?=(\d{3})+(?!\d))/g, '.')},${cents} €`;
}

const two = (n) => String(n).padStart(2, '0');

export function date(value, withTime = false) {
  if (!value) return '';
  const d = new Date(value);
  const day = `${two(d.getDate())}.${two(d.getMonth() + 1)}.${d.getFullYear()}`;
  return withTime ? `${day} ${two(d.getHours())}:${two(d.getMinutes())}` : day;
}

/** Data lokale në formatin që kërkon <input type="date">. */
export function isoDate(d = new Date()) {
  return `${d.getFullYear()}-${two(d.getMonth() + 1)}-${two(d.getDate())}`;
}

const STATUS = {
  registered: ['', 'E regjistruar'], in_warehouse: ['go', 'Në depo'], out_for_delivery: ['go', 'Në dërgesë'],
  delivered: ['ok', 'E dorëzuar'], refused: ['stop', 'E refuzuar'], return_ready: ['warn', 'Gati për kthim'],
  returned: ['', 'E kthyer te klienti'], cancelled: ['', 'E anuluar'],
  pending: ['warn', 'Në pritje'], paid: ['ok', 'E paguar'], completed: ['ok', 'E kryer'], rejected: ['stop', 'E refuzuar'],
  redelivery: ['go', 'Ridërgohet'], return: ['', 'Kthehet te klienti'],
  open: ['warn', 'Pret përgjigje'], answered: ['ok', 'Me përgjigje'], closed: ['', 'E mbyllur'],
  active: ['ok', 'Aktive'], inactive: ['stop', 'E çaktivizuar'],
};

export function status(value) {
  const [tone, label] = STATUS[value] || ['', value];
  return `<span class="status ${tone}">${esc(label)}</span>`;
}

export function toast(message, failed = false) {
  $('.toast')?.remove();
  const box = document.createElement('p');
  box.className = failed ? 'toast fail' : 'toast';
  box.setAttribute('role', failed ? 'alert' : 'status');
  box.textContent = message;
  // Mbi një dialog të hapur, mesazhi duhet të jetë brenda tij që të shihet
  (document.querySelector('dialog[open]') || document.body).append(box);
  setTimeout(() => box.remove(), 5000);
}

/**
 * Ndërton një tabelë. Kolona: { label, value: (rreshti) => html, right?: true }
 * Kujdes: value kthen HTML, prandaj teksti duhet të kalojë nga esc().
 */
export function table(container, columns, rows, empty = 'Nuk ka asgjë për të shfaqur.') {
  if (!rows.length) {
    container.innerHTML = `<p class="empty">${esc(empty)}</p>`;
    return;
  }
  const cell = (html) => (html === '' ? '' : `<div>${html}</div>`);
  const side = (column) => (column.right ? ' class="right"' : '');
  const head = columns.map((c) => `<th scope="col"${side(c)}>${esc(c.label)}</th>`).join('');
  const body = rows.map((row) => `<tr>${columns.map((c) => `<td data-label="${esc(c.label)}"${side(c)}>${cell(c.value(row))}</td>`).join('')}</tr>`).join('');
  container.innerHTML = `<div class="table-wrap"><table class="stack"><thead><tr>${head}</tr></thead><tbody>${body}</tbody></table></div>`;
}

/** Butonat para/pas për listat me faqe. */
export function pager(container, page, load) {
  if (page.last_page <= 1) return;
  const nav = document.createElement('nav');
  nav.className = 'pager';
  nav.setAttribute('aria-label', 'Faqet');
  nav.innerHTML = `
    <button class="secondary small" ${page.current_page === 1 ? 'disabled' : ''}>Para</button>
    <span>Faqja ${page.current_page} nga ${page.last_page}</span>
    <button class="secondary small" ${page.current_page === page.last_page ? 'disabled' : ''}>Pas</button>`;
  const [previous, next] = nav.querySelectorAll('button');
  previous.addEventListener('click', () => load(page.current_page - 1));
  next.addEventListener('click', () => load(page.current_page + 1));
  container.append(nav);
}

export function options(select, items, placeholder) {
  const first = placeholder === undefined ? '' : `<option value="">${esc(placeholder)}</option>`;
  select.innerHTML = first + items.map(([value, label]) => `<option value="${esc(value)}">${esc(label)}</option>`).join('');
}

/** Lidh formularin me API-në: lexon fushat, tregon gabimet dhe bllokon klikimin e dyfishtë. */
export function onSubmit(form, action) {
  form.noValidate = false;
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    const button = form.querySelector('[type="submit"]');
    clearErrors(form);
    if (button) button.disabled = true;
    try {
      await action(readForm(form));
    } catch (error) {
      showErrors(form, error);
    } finally {
      if (button) button.disabled = false;
    }
  });
}

function readForm(form) {
  const data = Object.fromEntries(new FormData(form));
  form.querySelectorAll('input[type="checkbox"]').forEach((box) => { data[box.name] = box.checked; });
  return data;
}

function clearErrors(form) {
  form.querySelectorAll('.error').forEach((element) => element.remove());
  form.querySelectorAll('[aria-invalid]').forEach((element) => element.removeAttribute('aria-invalid'));
}

function showErrors(form, error) {
  let shown = false;
  Object.entries(error.fields || {}).forEach(([name, messages]) => {
    const input = form.elements[name];
    if (!input || input.type === 'hidden') return;
    const text = document.createElement('p');
    text.className = 'error';
    text.id = `${input.id}-error`;
    text.textContent = messages[0];
    input.setAttribute('aria-invalid', 'true');
    input.setAttribute('aria-describedby', text.id);
    input.after(text);
    if (!shown) input.focus();
    shown = true;
  });
  if (!shown) toast(error.message, true);
}

/** Ekzekuton një veprim nga një buton dhe tregon rezultatin. */
export async function run(button, action) {
  button.disabled = true;
  try {
    await action();
  } catch (error) {
    toast(error.message, true);
  } finally {
    button.disabled = false;
  }
}

export function openDialog(dialog) {
  const form = dialog.querySelector('form');
  if (form) { form.reset(); clearErrors(form); }
  dialog.showModal();
}

/* Butonat "Mbyll" dhe menyja në telefon */
document.addEventListener('click', (event) => {
  if (event.target.matches('[data-close]')) event.target.closest('dialog').close();
});
const toggle = $('.menu-toggle');
toggle?.addEventListener('click', () => {
  const open = $('.sidebar').classList.toggle('open');
  toggle.setAttribute('aria-expanded', open);
});
