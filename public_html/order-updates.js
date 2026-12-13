/* 98% of this is independently coded, AI just worked on the  7th and 8th lines. */
const updates = document.querySelector('#order-updates');
const alreadyReady = new Set([...document.querySelectorAll('[data-stage="Ready"]')].map(card => card.dataset.order));
async function checkReadyOrders() {
  if (document.hidden) return;
  try {
    const response = await fetch('?p=orders&updates=1', {headers: {Accept: 'application/json'}});
    if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
    const ready = (await response.json()).filter(order => !alreadyReady.has(String(order.id)));
    if (!ready.length) return;
    const link = document.createElement('a');
    link.href = '?p=orders';
    link.textContent = 'View order and pickup or delivery options';
    updates.append(document.createTextNode('Order ' + ready.map(order => '#' + order.id).join(', ') + ' is ready. '), link, document.createElement('br'));
    ready.forEach(order => alreadyReady.add(String(order.id)));
    updates.scrollIntoView({block: 'nearest'});
  } catch { /* Retry on the next poll. */ }
}
setInterval(checkReadyOrders, 15000);
document.addEventListener('visibilitychange', checkReadyOrders);
