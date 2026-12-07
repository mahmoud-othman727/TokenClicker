// tries to predict the real values until synced with server

let state = null; // last known game state
let pending = 0; // clicks to be sent to server on next update
let shopBuilt = false; // is shop empty
const rows = {}; // upgrade id -> { btn, name, cost } (stores upgrade information)

function gain(n) { // simulate adding the tokens on screen
  state.tokens += n;
  state.run_generated += n;
}

async function send(action, extra = {}) { // communicates with server directly (runs independently)
  const sent = pending; // clicks to be sent 
  pending = 0; // reset for the next send 
  const body = new URLSearchParams({ action, clicks: sent, ...extra });
  try {
    const res = await fetch('api.php', { method: 'POST', body }); // send information to api.php to sync game 
    const data = await res.json(); // information returned (from build_state() in game_logic.php and errors if there are any) 

    state = data;
    gain(pending * state.click); // add clicks made while the request was running
    showMsg(data.error); // if api.php returned any errors, show them 
    render(); // redraws the file
  } catch (err) {
    pending += sent;
    showMsg('Connection lost. Retrying...'); // "Retrying" since it automatically retries every 5 seconds 
  }
}

function showMsg(text) {
  document.getElementById('msg').textContent = text;
  document.getElementById('msg').hidden = !text; // if text is null, hide it, otherwise unhide it
}

function buildUpgrades() {
  const box = document.getElementById('upgrades');
  let category = null;
  state.upgrades.forEach((u) => {
    if (u.category !== category) { // when the category changes from null to Clicking to Generator
      category = u.category;
      const h = document.createElement('h3');
      h.textContent = category;
      box.append(h);
    }
    const btn = document.createElement('button'); // create a button for the upgrade
    btn.type = 'button';
    btn.className = 'upgrade';
    const name = document.createElement('strong');
    const desc = document.createElement('span');
    desc.textContent = u.description;
    const cost = document.createElement('em');
    btn.append(name, desc, cost); // add the upgrade information on the button
    btn.addEventListener('click', () => send('buy', { upgrade_id: u.id })); // when clicked, upgrade
    box.append(btn);
    rows[u.id] = { btn, name, cost }; // update the upgrade information in the rows array
  });
}

// Redraw everything that comes from the server
function render() {
  if (!shopBuilt) {
    buildUpgrades();
    shopBuilt=true;
  }
  state.upgrades.forEach((u) => {
    rows[u.id].btn.dataset.cost = u.cost; // update cost within button to use later (to check if it should be disabled)
    rows[u.id].name.textContent = `${u.name} (level ${u.level})`; // ` instead of ' to display $variables
    rows[u.id].cost.textContent = `Cost: ${u.cost}`;
  }); 
  document.getElementById('click').textContent = state.click;
  document.getElementById('cps').textContent = state.cps;
  document.getElementById('rebirths').textContent = state.rebirths;
  document.getElementById('mult').textContent = 'x' + state.mult.toFixed(1);
  document.getElementById('rebirth-cost').textContent = state.rebirth_cost;
  document.getElementById('rebirth-next').textContent = 'x' + state.rebirth_next.toFixed(1);
  refreshLive();
}

// quick cheap updates
function refreshLive() {
  document.getElementById('tokens').textContent = state.tokens.toFixed(1);
  document.getElementById('run-generated').textContent = state.run_generated;
  let rowKeys=Object.values(rows);
  rowKeys.forEach((r) => { 
    r.btn.disabled = (state.tokens < Number(r.btn.dataset.cost)); // Number() translates the int to string
  }); // for each button, set it disabled only if current user tokens are less than the cost 
  document.getElementById('rebirth-btn').disabled = (state.run_generated < state.rebirth_cost); // same thing for rebirth button
}

document.getElementById('token').addEventListener('click', () => {
  if (!state) return;
  pending++;
  gain(state.click);
  refreshLive();
}); // when token is clicked, update offline and run cheap updates till sync happens

document.getElementById('rebirth-btn').addEventListener('click', () => {
  if (confirm('Rebirth? You keep your bonus but lose tokens and upgrade levels.')) send('rebirth');
}); 

setInterval(() => { if (state) { gain(state.cps / 10); refreshLive(); } }, 100); // refreshLive() every 100ms, updating generator token count
setInterval(() => send('sync'), 5000); // sync every 5 seconds
send('sync'); // initial sync with server