(() => {
  const modal = document.getElementById('atai-deactivate');
  const link = modal && document.querySelector(`tr[data-plugin="${modal.dataset.plugin}"] .deactivate a`);
  if (!link) {
    return;
  }

  const form = modal.querySelector('form');
  const title = form.querySelector('#atai-deactivate-title');
  const closeButton = form.querySelector('[data-atai-close]');
  const submitButton = form.querySelector('[type="submit"]');
  const prompt = form.querySelector('[data-atai-prompt]');
  const label = form.querySelector('[data-atai-comment-label]');
  const defaultLabel = label.firstElementChild.textContent;

  let sending = false;

  const close = () => {
    if (sending) {
      return;
    }
    modal.hidden = true;
    link.focus();
  };

  const deactivate = () => {
    window.location.href = `${link.href}&atai_lifecycle_uuid=${form.elements.uuid.value}`;
  };

  // core's signed URL stays authoritative: navigate after 2s whether or not the report finished
  const send = (data) => {
    sending = true;
    form.querySelectorAll('button').forEach((button) => { button.disabled = true; });
    const timeout = new Promise((resolve) => { setTimeout(resolve, 2000); });
    const request = fetch(modal.dataset.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' });
    Promise.race([request, timeout]).catch(() => {}).then(deactivate);
  };

  link.addEventListener('click', (event) => {
    event.preventDefault();
    modal.hidden = false;
    title.focus();
  });

  form.addEventListener('change', () => {
    const reason = form.elements.reason.value;
    form.querySelectorAll('[data-atai-help]').forEach((panel) => { panel.hidden = panel.dataset.ataiHelp !== reason; });
    label.firstElementChild.textContent = reason === 'broken' ? label.dataset.broken : defaultLabel;
    prompt.textContent = '';
  });

  form.addEventListener('submit', (event) => {
    event.preventDefault();
    if (!form.elements.reason.value) {
      prompt.textContent = prompt.dataset.message;
      submitButton.focus();
      return;
    }
    send(new FormData(form));
  });

  form.querySelector('[data-atai-skip]').addEventListener('click', () => {
    if (!modal.dataset.consent) {
      deactivate();
      return;
    }
    const data = new FormData(form);
    data.delete('reason');
    data.delete('comment');
    send(data);
  });

  closeButton.addEventListener('click', close);
  modal.addEventListener('click', (event) => {
    if (event.target === modal) {
      close();
    }
  });

  modal.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
      close();
    } else if (event.key === 'Tab' && event.shiftKey && [title, closeButton].includes(document.activeElement)) {
      event.preventDefault();
      submitButton.focus();
    } else if (event.key === 'Tab' && !event.shiftKey && document.activeElement === submitButton) {
      event.preventDefault();
      closeButton.focus();
    }
  });
})();
