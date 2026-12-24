import { $, api, date, esc } from './app.js';

const result = $('#track-result');

async function track(code) {
  try {
    const data = await api('GET', `track/${encodeURIComponent(code.trim())}`);
    result.innerHTML = `<div class="panel"><header><h2>${esc(data.code)}</h2><span>Drejt: ${esc(data.city)}</span></header>
      <div class="panel-body"><ol class="timeline">${data.events.map((e) => `<li><strong>${esc(e.label)}</strong><br>
        <span class="muted">${date(e.date, true)}</span></li>`).join('')}</ol></div></div>`;
  } catch (error) {
    result.innerHTML = `<p class="note">${esc(error.message)}</p>`;
  }
}

$('#track-form').addEventListener('submit', (event) => { event.preventDefault(); track($('#kodi').value); });
if ($('#kodi').value) track($('#kodi').value);
