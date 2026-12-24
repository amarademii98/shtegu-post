/* Raportet e ballinës: përqindja e dorëzimit, arsyet e refuzimit dhe harta e Kosovës. */
import { $, api, esc, isoDate, table, toast } from './app.js';
import { KOSOVA } from './kosova.js';

const percent = (value) => (value === null ? 'Ende pa' : `${String(value).replace('.', ',')}%`);

function drawRate(data) {
  const finished = data.delivered + data.refused;
  if (!finished) {
    $('#rate').innerHTML = '<p class="muted">Ende nuk ka pako të përfunduara në këtë periudhë.</p>';
    return;
  }
  const refusedRate = Math.round((100 - data.delivery_rate) * 10) / 10;
  $('#rate').innerHTML = `<p class="big-number">${percent(data.delivery_rate)}</p>
    <p>e pakove të përfunduara u dorëzuan.</p>
    <div class="split-bar" aria-hidden="true"><span style="flex:${data.delivered};background:var(--brand)"></span><span style="flex:${data.refused};background:var(--orange)"></span></div>
    <ul class="keys"><li style="--key:var(--brand)">Dorëzuar: <strong>${data.delivered}</strong> (${percent(data.delivery_rate)})</li>
      <li style="--key:var(--orange)">Refuzuar: <strong>${data.refused}</strong> (${percent(refusedRate)})</li></ul>
    <p class="muted">Edhe ${data.in_progress} pako janë ende rrugës.</p>`;
}

function drawReasons(reasons) {
  const max = Math.max(1, ...reasons.map((r) => r.total));
  $('#reasons').innerHTML = reasons.map((r) => `<div class="bar-row"><span>${esc(r.label)}</span><strong>${r.total}</strong>
    <div class="bar"><span style="width:${(r.total / max) * 100}%"></span></div></div>`).join('')
    || '<p class="muted">Asnjë refuzim në këtë periudhë.</p>';
}

/** Kthen gjatësinë dhe gjerësinë gjeografike në pika të vizatimit. */
const WIDTH = 640;
const SCALE = WIDTH / 1.86;
const TILT = 1 / Math.cos((42.55 * Math.PI) / 180);
const point = (lon, lat) => [(lon - 19.97) * SCALE, (43.31 - lat) * SCALE * TILT];
const HEIGHT = Math.round((43.31 - 41.80) * SCALE * TILT);

function drawMap(cities) {
  const max = Math.max(1, ...cities.map((c) => c.total));
  const dots = cities.map((c) => {
    const [x, y] = point(c.lon, c.lat);
    return { ...c, x, y, homeX: x, homeY: y, r: 9 + 25 * Math.sqrt(c.total / max) };
  });

  // Rrathët që mbivendosen shtyhen pak anash, që çdo numër të lexohet
  for (let step = 0; step < 200; step++) {
    dots.forEach((a, i) => dots.slice(i + 1).forEach((b) => {
      const dx = b.x - a.x || 0.1;
      const dy = b.y - a.y || 0.1;
      const distance = Math.hypot(dx, dy);
      const overlap = a.r + b.r + 2 - distance;
      if (overlap <= 0) return;
      const share = a.r / (a.r + b.r);
      const push = overlap / distance / 2;
      a.x -= dx * push * (1 - share); a.y -= dy * push * (1 - share);
      b.x += dx * push * share; b.y += dy * push * share;
    }));
    dots.forEach((d) => { d.x += (d.homeX - d.x) * 0.02; d.y += (d.homeY - d.y) * 0.02; });
  }

  const border = KOSOVA.map(([lon, lat]) => point(lon, lat).map((n) => n.toFixed(1)).join(' ')).join('L');
  const circles = dots.map((d, i) => `<g data-i="${i}">
    <circle cx="${d.x.toFixed(1)}" cy="${d.y.toFixed(1)}" r="${d.r.toFixed(1)}" fill="${i === 0 ? '#ec1d27' : '#54459a'}" stroke="#fff" stroke-width="2"/>
    ${d.r >= 13 ? `<text class="count" x="${d.x.toFixed(1)}" y="${(d.y + 5).toFixed(1)}" text-anchor="middle">${d.total}</text>` : ''}
  </g>`).join('');

  // Emri vendoset poshtë, sipër, djathtas ose majtas: aty ku nuk mbulon asgjë
  const taken = dots.map((d) => [d.x - d.r, d.y - d.r, d.x + d.r, d.y + d.r]);
  const names = dots.map((d) => {
    const w = d.name.length * 7.2;
    const spots = [
      [d.x, d.y + d.r + 13, 'middle', d.x - w / 2], [d.x, d.y - d.r - 4, 'middle', d.x - w / 2],
      [d.x + d.r + 4, d.y + 5, 'start', d.x + d.r + 4], [d.x - d.r - 4, d.y + 5, 'end', d.x - d.r - 4 - w],
    ];
    const free = spots.find(([, y, , left]) => left > 0 && left + w < WIDTH
      && !taken.some((b) => left < b[2] && left + w > b[0] && y - 11 < b[3] && y + 2 > b[1]));
    if (!free) return ''; // emri mbetet te tabela dhe kur kalon mausi
    const [x, y, anchor, left] = free;
    taken.push([left, y - 11, left + w, y + 2]);
    return `<text class="city" x="${x.toFixed(1)}" y="${y.toFixed(1)}" text-anchor="${anchor}">${esc(d.name)}</text>`;
  }).join('');

  const map = $('#map');
  map.innerHTML = `<svg viewBox="0 0 ${WIDTH} ${HEIGHT}" role="img" aria-label="Harta e Kosovës me numrin e pakove për qytet. Vlerat janë në tabelën pranë.">
    <path d="M${border}Z" fill="#ebe8f6" stroke="#9d93cb" stroke-width="1.5"/>${circles}${names}</svg>`;

  map.onpointermove = (event) => {
    map.querySelector('.chart-tip')?.remove();
    const dot = dots[event.target.closest('g')?.dataset.i];
    if (!dot) return;
    const tip = document.createElement('div');
    tip.className = 'chart-tip';
    tip.textContent = `${dot.name}: ${dot.total} pako`;
    tip.style.left = `${Math.min(85, Math.max(15, (dot.x / WIDTH) * 100))}%`;
    tip.style.top = `${Math.max(0, ((dot.y - dot.r) / HEIGHT) * 100 - 9)}%`;
    map.append(tip);
  };
  map.onpointerleave = () => map.querySelector('.chart-tip')?.remove();
}

function drawCities({ list, other }) {
  const total = list.reduce((sum, c) => sum + c.total, 0) + other;
  const share = (n) => `${String(Math.round((n / total) * 1000) / 10).replace('.', ',')}%`;
  $('#top-city').innerHTML = list.length ? `Prin <strong>${esc(list[0].name)}</strong> me ${list[0].total} pako (${share(list[0].total)})` : '';
  drawMap(list);
  const rows = [...list, ...(other ? [{ name: 'Jashtë Kosovës ose i panjohur', total: other }] : [])];
  table($('#cities'), [
    { label: 'Qyteti', value: (c) => esc(c.name) },
    { label: 'Pako', right: true, value: (c) => `<strong>${c.total}</strong>` },
    { label: 'Pjesa', right: true, value: (c) => share(c.total) },
  ], rows, 'Asnjë porosi në këtë periudhë.');
}

async function load() {
  const to = new Date();
  const from = new Date();
  from.setDate(from.getDate() - Number($('#range').value) + 1);
  const data = await api('GET', `overview?${new URLSearchParams({ from: isoDate(from), to: isoDate(to) })}`);

  $('#overview').hidden = false;
  drawRate(data);
  drawReasons(data.reasons);
  drawCities(data.cities);
  $('#clients-panel').hidden = !data.clients;
  if (data.clients) {
    table($('#clients'), [
      { label: 'Klienti', value: (c) => esc(c.name) },
      { label: 'Porosi', right: true, value: (c) => c.total },
      { label: 'Dorëzuar', right: true, value: (c) => c.delivered },
      { label: 'Refuzuar', right: true, value: (c) => c.refused },
      { label: 'Dorëzimi', right: true, value: (c) => (c.rate === null ? 'Ende pa' : `<span class="meter"><span><span style="width:${c.rate}%"></span></span><b>${percent(c.rate)}</b></span>`) },
    ], data.clients, 'Asnjë porosi në këtë periudhë.');
  }
}

export function startOverview() {
  $('#range').addEventListener('change', () => load().catch((error) => toast(error.message, true)));
  load().catch((error) => toast(error.message, true));
}
