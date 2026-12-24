const compose = document.querySelector('.p05 [data-bs2-compose]');
const summary = document.querySelector('[data-p05-reach]');
if (compose && summary) {
  const audience = compose.elements.namedItem('to');
  const editor = compose.elements.namedItem('body');
  const hint = document.getElementById('body-hint');
  let request;

  async function updateReach() {
    request?.abort();
    request = null;
    const [person, scope] = audience.value.split('-');
    const id = scope === 'school' ? '' : compose.elements.namedItem(scope)?.value;
    if (person !== 'families' || (scope !== 'school' && !id)) {
      summary.textContent = person === 'families' ? 'Choose a ' + scope + ' to see how many families you can reach.' : (summary.dataset[person] ?? '');
      return;
    }

    const summaryUrl = new URL(compose.getAttribute('action'), location.href);
    summaryUrl.hash = '';
    summaryUrl.search = new URLSearchParams({ reach: '1', scope, ...(id ? { id } : {}) });
    const controller = new AbortController();
    request = controller;
    summary.textContent = 'Counting families…';
    try {
      const response = await fetch(summaryUrl, { credentials: 'same-origin', signal: controller.signal });
      if (!response.ok) throw new Error('Recipient counts unavailable');
      const counts = await response.json();
      if (request !== controller) return;
      const withPhone = counts.with_phone;
      summary.textContent = withPhone + (withPhone === 1 ? ' family has' : ' families have') + ' a phone number. '
        + counts.without_phone + (counts.without_phone === 1 ? ' does not.' : ' do not.');
    } catch (error) {
      if (error.name !== 'AbortError' && request === controller) summary.textContent = 'Recipient counts are unavailable. Review the message to try again.';
    }
  }

  function updateCount() {
    if (!hint || !audience.value.startsWith('families-')) return;
    const length = [...editor.value.trim()].length;
    hint.textContent = length + (length === 1 ? ' character. ' : ' characters. ') + '160 fit in one text message.';
  }

  compose.addEventListener('change', (event) => {
    if (['to', 'grade', 'class'].includes(event.target.name)) updateReach();
    updateCount();
  });
  editor.addEventListener('input', updateCount);
  updateReach();
  updateCount();
}
