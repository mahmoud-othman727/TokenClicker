// Client side: shows the game and talks to api.php.
// The server stays the source of truth; the browser only predicts between syncs.
const $ = (id) => document.getElementById(id);
const fmt = (n) => new Intl.NumberFormat('en', { notation: 'compact', maximumFractionDigits: 2 }).format(Math.floor(n));

let state = null;      // last known game state
let pending = 0;       // clicks not yet sent to the server
const rows = {};       // upgrade id -> { btn, name, cost }

function gain(n) {
  state.tokens += n;
  state.run_generated += n;
}

async function send(action, extra = {}) {
  const sent = pending;
  pending = 0;
  const body = new URLSearchParams({ action, clicks: sent, ...extra });
  try {
    const res = await fetch('api.php', { method: 'POST', body });
    const data = await res.json();
    if (data.tokens === undefined) { showMsg(data.error || 'Something went wrong.'); return; }
    state = data;
    gain(pending * state.click); // clicks made while the request was in flight
    showMsg(data.error);
    render();
  } catch (err) {
    pending += sent;
    showMsg('Connection lost. Retrying...');
  }
}

function showMsg(text) {
  $('msg').textContent = text || '';
  $('msg').hidden = !text;
}

function buildUpgrades() {
  const box = $('upgrades');
  let category = null;
  state.upgrades.forEach((u) => {
    if (u.category !== category) {
      category = u.category;
      const h = document.createElement('h3');
      h.textContent = category;
      box.append(h);
    }
    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'upgrade';
    const name = document.createElement('strong');
    const desc = document.createElement('span');
    desc.textContent = u.description;
    const cost = document.createElement('em');
    btn.append(name, desc, cost);
    btn.addEventListener('click', () => send('buy', { upgrade_id: u.id }));
    box.append(btn);
    rows[u.id] = { btn, name, cost };
  });
}

// Redraw everything that comes from the server
function render() {
  if (!Object.keys(rows).length) buildUpgrades();
  state.upgrades.forEach((u) => {
    rows[u.id].btn.dataset.cost = u.cost;
    rows[u.id].name.textContent = `${u.name} (level ${u.level})`;
    rows[u.id].cost.textContent = `Cost: ${fmt(u.cost)}`;
  });
  $('click').textContent = fmt(state.click);
  $('cps').textContent = fmt(state.cps);
  $('rebirths').textContent = state.rebirths;
  $('mult').textContent = 'x' + state.mult.toFixed(1);
  $('rebirth-cost').textContent = fmt(state.rebirth_cost);
  $('rebirth-next').textContent = 'x' + state.rebirth_next.toFixed(1);
  refreshLive();
}

// Cheap updates that run every tick
function refreshLive() {
  $('tokens').textContent = fmt(state.tokens);
  $('run-generated').textContent = fmt(state.run_generated);
  Object.values(rows).forEach((r) => { r.btn.disabled = state.tokens < Number(r.btn.dataset.cost); });
  $('rebirth-btn').disabled = state.run_generated < state.rebirth_cost;
}

$('token').addEventListener('click', () => {
  if (!state) return;
  pending++;
  gain(state.click);
  refreshLive();
});

$('rebirth-btn').addEventListener('click', () => {
  if (confirm('Rebirth? You keep your bonus but lose tokens and upgrade levels.')) send('rebirth');
});

setInterval(() => { if (state) { gain(state.cps / 10); refreshLive(); } }, 100);
setInterval(() => send('sync'), 5000);
send('sync');
