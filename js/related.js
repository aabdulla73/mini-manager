/* Mini Manager: «Prepare now» on the page of related articles. The work is done in short turns, so that no time limit of the hosting stops it. */
document.addEventListener('DOMContentLoaded', function () {
  var go = document.getElementById('miniRelGo'), bar = document.getElementById('miniRelBar'), say = document.getElementById('miniRelSay'), c = window.MINI_REL;
  if (!go || !c) return;
  function stop(text) { go.disabled = false; bar.hidden = true; say.textContent = text; }
  var busy = 0;
  function step(first) {
    var f = new FormData();
    f.append('act', 'step'); f.append('csrfToken', c.csrf); f.append('first', first ? '1' : '0');
    fetch(location.pathname + location.search, { method: 'POST', body: f, credentials: 'same-origin', headers: { Accept: 'application/json' } }).then(function (r) { return r.json(); }).then(function (r) {
      if (r.state === 'busy' && ++busy < 10) return void setTimeout(step, 3000, first); // the site itself is at it: after it
      if (r.state === 'more') {
        busy = 0;
        var part = r.all ? r.done / r.all : 0;
        bar.value = Math.round(r.step === 'read' ? part * 50 : 50 + part * 50);
        say.textContent = c.say['p.' + r.step] + ' ' + bar.value + '%';
        step(false);
      } else if (r.state === 'done' || r.state === 'same') {
        bar.value = 100; say.textContent = c.say['p.done'];
        location.replace(location.pathname + location.search);
      } else stop(r.state === 'busy' ? c.say['p.busy'] : r.say);
    }).catch(function () { stop(c.say['p.net']); });
  }
  go.addEventListener('click', function () { busy = 0; go.disabled = true; bar.hidden = false; bar.value = 0; say.textContent = c.say['p.read']; step(true); });
});
