/* Mini Manager: «Find now» on the page of reference links. The work is done in short turns, so that no time limit of the hosting stops it. */
document.addEventListener('DOMContentLoaded', function () {
  var go = document.getElementById('miniRlGo'), bar = document.getElementById('miniRlBar'), say = document.getElementById('miniRlSay'), c = window.MINI_RL;
  if (!go || !c) return;
  function stop(text) { go.disabled = false; bar.hidden = true; say.textContent = text; }
  function step(first) {
    var f = new FormData();
    f.append('act', 'step'); f.append('csrfToken', c.csrf); f.append('first', first ? '1' : '0');
    fetch(location.pathname, { method: 'POST', body: f, credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (r) {
      if (r.state === 'more') {
        bar.value = r.all ? Math.round(100 * r.done / r.all) : 0;
        say.textContent = c.say['p.go'] + ' ' + c.say['p.n'].replace('{a}', r.done).replace('{b}', r.all);
        step(false);
      } else if (r.state === 'done' || r.state === 'wait') { // wait: Crossref does not answer; the page says why
        say.textContent = r.state === 'done' ? c.say['p.done'] : '';
        location.replace(location.pathname);
      } else stop(r.state === 'busy' ? c.say['p.busy'] : r.say);
    }).catch(function () { stop(c.say['p.net']); });
  }
  go.addEventListener('click', function () { go.disabled = true; bar.hidden = false; bar.value = 0; say.textContent = c.say['p.go']; step(true); });
});
