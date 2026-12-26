// Shows only the members that contain every word typed.
const find = document.getElementById('find'), items = [...document.querySelectorAll('.found li')], removed = document.querySelector('details');
document.getElementById('search').hidden = false;
const filter = () => {
  const words = find.value.toLowerCase().split(/\s+/).filter(Boolean);
  items.forEach(li => li.hidden = !words.every(w => li.textContent.toLowerCase().includes(w)));
  if (removed) removed.open = words.length > 0 && !!removed.querySelector('li:not([hidden])');
  document.getElementById('none').hidden = items.some(li => !li.hidden);
};
find.addEventListener('input', filter);
if (find.value) filter();
