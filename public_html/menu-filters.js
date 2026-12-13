/*100% independent code written by me*/
(() => {
  const filters = document.querySelector('.menu-filters');
  const list = document.getElementById('meal-list');
  if (!filters || !list) return;
  const buttons = filters.querySelectorAll('button[data-filter]');
  const cards = list.querySelectorAll('[data-category]');
  const count = filters.querySelector('.filter-count');
  function choose(selected) {
    const category = selected.dataset.filter;
    let visible = 0;
    for (const card of cards) {
      card.hidden = category !== 'All' && card.dataset.category !== category;
      if (!card.hidden) visible++;
    }
    for (const button of buttons) {
      button.setAttribute('aria-pressed', String(button === selected));
    }
    count.textContent = visible + (visible === 1 ? ' item' : ' items');
  }
  for (const button of buttons) button.addEventListener('click', () => choose(button));
  choose(buttons[0]);
  filters.hidden = false;
})();
