const studentProfile = document.querySelector('[data-student-profile]');
if (studentProfile) {
  const phone = studentProfile.querySelector('#student-phone');
  const savedPhone = studentProfile.querySelector('[data-profile-original]')?.textContent ?? '';
  const details = studentProfile.querySelector('#student-profile-details');
  const save = studentProfile.querySelector('[data-profile-save]');
  const message = studentProfile.querySelector('[data-profile-change]');
  const confirmLeave = studentProfile.querySelector('#student-profile-leave');
  const dirty = () => !!phone && phone.value.trim() !== savedPhone;
  let allowLeave = false;
  let follow;

  function updateSaveState() {
    if (!save || !message) return;
    save.disabled = !dirty();
    message.querySelector('strong').textContent = dirty() ? '1 unsaved change' : 'No unsaved changes';
    message.querySelector('small').hidden = !dirty();
  }

  function askBeforeLeaving(event, continuation) {
    if (!dirty() || allowLeave || typeof confirmLeave?.showModal !== 'function') return;
    event.preventDefault();
    follow = continuation;
    confirmLeave.returnValue = 'keep';
    if (!confirmLeave.open) confirmLeave.showModal();
  }

  phone?.addEventListener('input', updateSaveState);
  confirmLeave?.addEventListener('close', () => {
    if (confirmLeave.returnValue === 'leave' && follow) {
      allowLeave = true;
      follow();
    }
    follow = null;
  });

  document.addEventListener('click', (event) => {
    const link = event.target.closest('a[href]');
    if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.altKey || event.shiftKey
        || link.hasAttribute('download') || (link.target && link.target !== '_self') || link.hash === '#main') return;
    if (link.pathname === location.pathname && link.search === location.search && link.hash) return;
    askBeforeLeaving(event, () => location.assign(link.href));
  });

  document.addEventListener('submit', (event) => {
    if (event.target.method === 'dialog') return;
    if (event.target === details) {
      allowLeave = true;
      return;
    }
    askBeforeLeaving(event, () => event.target.requestSubmit(event.submitter || undefined));
  });

  window.addEventListener('beforeunload', (event) => {
    if (dirty() && !allowLeave) {
      event.preventDefault();
      event.returnValue = '';
    }
  });

  studentProfile.addEventListener('click', (event) => {
    if (!event.target.closest('[data-profile-retry] a')) return;
    const pending = studentProfile.querySelector('[data-profile-pending]');
    const loading = studentProfile.querySelector('[data-profile-loading]');
    pending.replaceChildren(loading.content.cloneNode(true));
    pending.hidden = false;
    studentProfile.querySelector('[data-profile-content]').setAttribute('aria-busy', 'true');
  });

  updateSaveState();
}