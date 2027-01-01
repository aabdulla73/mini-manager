/* Mini Manager: the example on the settings of the keyword cloud follows the chosen look, order and number at once. */
document.addEventListener('change', function (e) {
  var f = e.target.form, ex = document.querySelector('.miniKwA__ex .miniKw');
  if (!f || f.id !== 'miniKwForm' || !ex) return;
  var look = f.elements.look.value, top = look === 'bars' || f.elements.order.value === 'top', ul = ex.querySelector('ul'), li = [].slice.call(ul.children);
  function n(x) { return +x.querySelector('small').textContent; }
  function w(x) { return x.querySelector('bdi').textContent; }
  ex.className = 'miniKw is-' + look + (f.elements.count.checked ? '' : ' no-n');
  li.sort(function (a, b) { return (top ? n(b) - n(a) : 0) || w(a).localeCompare(w(b), document.documentElement.lang || undefined); }).forEach(function (x) { ul.append(x); });
});
