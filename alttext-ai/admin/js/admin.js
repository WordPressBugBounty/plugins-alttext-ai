(function () {
  'use strict';
  const { __ } = wp.i18n;
  function isPostDirty() {
    try {
      // Check for Gutenberg
      if (window.wp && wp.data && wp.blocks) {
        return wp.data.select('core/editor').isEditedPostDirty();
      }
      
      // Check for Classic Editor (TinyMCE)
      if (window.tinymce && tinymce.editors) {
        for (let editorId in tinymce.editors) {
          const editor = tinymce.editors[editorId];
          if (editor && editor.isDirty && editor.isDirty()) {
            return true;
          }
        }
      }
      
      // Check for any forms with unsaved changes
      const forms = document.querySelectorAll('form');
      for (let form of forms) {
        if (form.classList.contains('dirty') || form.dataset.dirty === 'true') {
          return true;
        }
      }
    } catch (error) {
      console.error("Error checking if post is dirty:", error);
      return true;
    }

    // Assume clean if no editor detected
    return false;
  }

  function editHistoryAJAX(attachmentId, altText = '') {
    if (!attachmentId) {
      const error = new Error(__('Attachment ID is missing', 'alttext-ai'));
      console.error("editHistoryAJAX error:", error);
      return Promise.reject(error);
    }

    return new Promise((resolve, reject) => {
      jQuery.ajax({
        type: 'post',
        dataType: 'json',
        data: {
          action: 'atai_edit_history',
          security: wp_atai.security_edit_history,
          attachment_id: attachmentId,
          alt_text: altText
        },
        url: wp_atai.ajax_url,
        success: function (response) {
          resolve(response);
        },
        error: function (response) {
          const error = new Error('AJAX request failed');
          console.error("editHistoryAJAX failed:", error);
          reject(error);
        }
      });
    });
  }

  function singleGenerateAJAX(attachmentId, keywords = []) {
    if (!attachmentId) {
      const error = new Error(__('Attachment ID is missing', 'alttext-ai'));
      console.error("singleGenerateAJAX error:", error);
      return Promise.reject(error);
    }

    return new Promise((resolve, reject) => {
      jQuery.ajax({
        type: 'post',
        dataType: 'json',
        data: {
          action: 'atai_single_generate',
          security: wp_atai.security_single_generate,
          attachment_id: attachmentId,
          keywords: keywords
        },
        url: wp_atai.ajax_url,
        success: function (response) {
          resolve(response);
        },
        error: function (response) {
          const error = new Error('AJAX request failed');
          console.error("singleGenerateAJAX failed:", error);
          reject(error);
        }
      });
    });
  }

  function enrichPostContentAJAX(postId, overwrite = false, processExternal = false, keywords = []) {
    if (!postId) {
      const error = new Error(__('Post ID is missing', 'alttext-ai'));
      console.error("enrichPostContentAJAX error:", error);
      return Promise.reject(error);
    }

    return new Promise((resolve, reject) => {
      jQuery.ajax({
        type: 'post',
        dataType: 'json',
        data: {
          action: 'atai_enrich_post_content',
          security: wp_atai.security_enrich_post_content,
          post_id: postId,
          overwrite: overwrite,
          process_external: processExternal,
          keywords: keywords
        },
        url: wp_atai.ajax_url,
        success: function (response) {
          resolve(response);
        },
        error: function (response) {
          const error = new Error('AJAX request failed');
          console.error("enrichPostContentAJAX failed:", error);
          reject(error);
        }
      });
    });
  }

  function extractKeywords(content) {
    return content.split(',').map(function (item) {
      return item.trim();
    }).filter(function (item) {
      return item.length > 0;
    }).slice(0, 6);
  }

  function showEditHistoryMessage(el, message, iconPath) {
    el.innerHTML = '<svg class="atai-mt-0.5 atai-h-4 atai-w-4 atai-shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" clip-rule="evenodd" d="' + iconPath + '"/></svg>';
    el.append(message);
  }

  jQuery('[data-edit-history-trigger]').on('click', async function () {
    const triggerEl = this;
    if (triggerEl.getAttribute('aria-disabled') === 'true') {
      return;
    }

    const attachmentId = triggerEl.dataset.attachmentId;
    const inputEl = document.getElementById('edit-history-input-' + attachmentId);
    const errorEl = document.getElementById('edit-history-error-' + attachmentId);
    const successEl = document.getElementById('edit-history-success-' + attachmentId);
    const altText = inputEl.value.replace(/\n/g, '');

    // aria-disabled rather than disabled, so focus stays on Update
    triggerEl.setAttribute('aria-disabled', 'true');
    successEl.textContent = '';

    let response = null;
    try {
      response = await editHistoryAJAX(attachmentId, altText);
    } catch (error) {
      response = null;
    } finally {
      triggerEl.removeAttribute('aria-disabled');
    }

    if (!response || response.status !== 'success') {
      inputEl.setAttribute('aria-invalid', 'true');
      showEditHistoryMessage(errorEl, (response && response.message) || __("Couldn't save this alt text. Your text is kept; press Update to try again.", 'alttext-ai'), 'M18 10a8 8 0 1 1-16 0 8 8 0 0 1 16 0Zm-8-5a.75.75 0 0 1 .75.75v4.5a.75.75 0 0 1-1.5 0v-4.5A.75.75 0 0 1 10 5Zm0 10a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z');
      return;
    }

    inputEl.removeAttribute('aria-invalid');
    errorEl.textContent = '';
    showEditHistoryMessage(successEl, __('Updated', 'alttext-ai'), 'M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4.25-5.85Z');
    setTimeout(() => {
      successEl.textContent = '';
    }, 4000);
  });


  jQuery('[data-post-bulk-generate]').on('click', async function (event) {
    if (this.getAttribute('href') !== '#atai-bulk-generate') {
      return;
    }

    event.preventDefault();

    if (isPostDirty()) {
      // Ask for consent
      const consent = confirm(__('[AltText.ai] Make sure to save any changes before proceeding -- any unsaved changes will be lost. Are you sure you want to continue?', 'alttext-ai'));

      // If user doesn't consent, return
      if (!consent) {
        return;
      }
    }

    const postId = document.getElementById('post_ID')?.value;
    const buttonLabel = this.querySelector('span');
    const updateNotice = this.nextElementSibling;
    const buttonLabelText = buttonLabel.innerText;
    const overwrite = document.querySelector('[data-post-bulk-generate-overwrite]')?.checked || false;
    const processExternal = document.querySelector('[data-post-bulk-generate-process-external]')?.checked || false;
    const keywordsCheckbox = document.querySelector('[data-post-bulk-generate-keywords-checkbox]');
    const keywordsTextField = document.querySelector('[data-post-bulk-generate-keywords]');
    const keywords = keywordsCheckbox?.checked ? extractKeywords(keywordsTextField?.value) : [];

    if (!postId) {
      updateNotice.innerText = __('This is not a valid post.', 'alttext-ai');
      updateNotice.classList.add('atai-update-notice--error');
      return;
    }

    try {
      this.classList.add('disabled');
      buttonLabel.innerText = __('Processing...', 'alttext-ai');
      
      // Generate alt text for all images in the post
      const response = await enrichPostContentAJAX(postId, overwrite, processExternal, keywords);

      if (response.success) {
        window.location.reload();
      } else {
        throw new Error(__('Unable to generate alt text. Check error logs for details.', 'alttext-ai'));
      }
    } catch (error) {
      updateNotice.innerText = error.message || __('An error occurred.', 'alttext-ai');
      updateNotice.classList.add('atai-update-notice--error');
    } finally {
      this.classList.remove('disabled');
      buttonLabel.innerText = buttonLabelText;
    }
  });  

  document.addEventListener('DOMContentLoaded', () => {
    // If not using Gutenberg, return
    if (!wp?.blocks) {
      return;
    }

    // Fetch the transient message via AJAX
    jQuery.ajax({
      url: wp_atai.ajax_url,
      type: 'GET',
      data: {
        action: 'atai_check_enrich_post_content_transient',
        security: wp_atai.security_enrich_post_content_transient,
      },
      success: function (response) {
        if (!response?.success) {
          return;
        }

        wp.data.dispatch('core/notices').createNotice(
          'success',
          response.data.message,
          { isDismissible: true }
        );
      }
    });
  });

  /**
   * Empty API key input when clicked "Clear API Key" button
   */
  jQuery('[name="handle_api_key"]').on('click', function () {
    if (this.hasAttribute('data-atai-clear-key')) {
      jQuery('[name="atai_api_key"]').val('');
    }
  });

  const post = (action, security, data = {}) => fetch(wp_atai.ajax_url, { method: 'POST', credentials: 'same-origin', body: new URLSearchParams({ action, security, ...data }) }).then((response) => response.json());

  const preferenceSave = { inFlight: null, dirty: false, failed: false };

  function preferenceSnapshot(root) {
    const prefs = {};
    root.querySelectorAll('[data-atai-pref]').forEach((input) => {
      prefs[input.name] = input.checked ? 'yes' : 'no';
    });
    return prefs;
  }

  async function sendPreferences(root) {
    while (preferenceSave.dirty) {
      preferenceSave.dirty = false;
      const prefs = Object.fromEntries(Object.entries(preferenceSnapshot(root)).map(([name, value]) => [`prefs[${name}]`, value]));
      try {
        const json = await post('atai_save_preferences', wp_atai.security_save_preferences, prefs);
        preferenceSave.failed = !json.success;
        root.querySelector('[data-atai-usage-status]')?.toggleAttribute('hidden', !json.data?.usage_retry_required);
      } catch (error) {
        preferenceSave.failed = true;
      }
      if (preferenceSave.failed) {
        preferenceSave.dirty = false;
      }
    }
    root.querySelector('[data-atai-pref-status]')?.toggleAttribute('hidden', !preferenceSave.failed);
    preferenceSave.inFlight = null;
    return !preferenceSave.failed;
  }

  // one request in flight; a change during it re-sends the latest visible state when it lands
  function savePreferences(root) {
    preferenceSave.dirty = true;
    preferenceSave.inFlight = preferenceSave.inFlight || sendPreferences(root);
    return preferenceSave.inFlight;
  }

  document.querySelectorAll('[data-atai-prefs]').forEach((root) => {
    root.addEventListener('change', (event) => {
      if (event.target.matches('[data-atai-pref]')) {
        savePreferences(root).then((saved) => saved && root.hasAttribute('data-atai-reload') && window.location.reload());
      }
    });
    root.querySelector('[data-atai-pref-retry]')?.addEventListener('click', () => savePreferences(root));
    root.addEventListener('submit', async (event) => {
      if (!preferenceSave.inFlight && !preferenceSave.failed) {
        return;
      }
      event.preventDefault();
      const saved = await (preferenceSave.inFlight || savePreferences(root));
      if (saved) {
        root.requestSubmit(event.submitter);
      } else {
        root.querySelector('[data-atai-pref-retry]')?.focus();
      }
    });
  });

  document.querySelectorAll('[data-atai-usage-retry]').forEach((button) => {
    button.addEventListener('click', async () => {
      if (button.disabled) {
        return;
      }
      const status = button.closest('[data-atai-usage-status]');
      const choice = button.closest('form')?.querySelector('[name="atai_usage_data"]');
      button.disabled = true;
      status.setAttribute('aria-busy', 'true');
      try {
        await preferenceSave.inFlight;
        if (!choice?.checked) {
          status.hidden = true;
          return;
        }
        const json = await post('atai_save_preferences', wp_atai.security_save_preferences, { retry_usage_sharing: '1' });
        status.hidden = !choice.checked || json.data?.usage_retry_required === false;
        if (!json.success) {
          status.querySelector('[data-atai-usage-message]').textContent = json.data?.message || __("Couldn't restart sharing. Please try again.", 'alttext-ai');
        }
      } catch (error) {
        status.hidden = !choice?.checked;
        status.querySelector('[data-atai-usage-message]').textContent = __("Couldn't restart sharing. Please try again.", 'alttext-ai');
      } finally {
        button.disabled = false;
        status.removeAttribute('aria-busy');
      }
    });
  });

  document.querySelectorAll('[data-atai-key-toggle]').forEach((toggle) => {
    toggle.addEventListener('click', () => {
      const panel = document.getElementById(toggle.getAttribute('aria-controls'));
      const open = toggle.getAttribute('aria-expanded') !== 'true';
      toggle.setAttribute('aria-expanded', String(open));
      panel.hidden = !open;
      if (open) {
        panel.querySelector('input')?.focus();
      }
    });
  });

  document.querySelectorAll('details[data-atai-remember]').forEach((details) => {
    const key = details.getAttribute('data-atai-remember');
    try {
      details.open = window.localStorage.getItem(key) === 'open';
    } catch (error) {} // storage can be blocked; the section just starts closed
    details.addEventListener('toggle', () => {
      try {
        window.localStorage.setItem(key, details.open ? 'open' : 'closed');
      } catch (error) {} // storage can be blocked; remembering is a convenience
    });
  });

  document.querySelector('[data-atai-focus]')?.focus();

  async function runSiteChecks(slot, status, options = {}) {
    const owner = document.activeElement;
    const previous = slot.innerHTML;
    slot.setAttribute('aria-busy', 'true');
    slot.querySelectorAll('[data-atai-checks-rerun]').forEach((button) => {
      button.textContent = __('Checking', 'alttext-ai');
    });
    if (!previous.trim()) {
      slot.innerHTML = `<p class="atai-m-0 atai-text-sm atai-text-gray-600">${__('Checking your site…', 'alttext-ai')}</p>`;
    }
    let html = previous;
    try {
      const json = await post('atai_site_checks', wp_atai.security_site_checks, { rerun: options.rerun ? '1' : '', expanded: options.expanded ? '1' : '', settings: slot.hasAttribute('data-atai-expanded') ? '1' : '' });
      html = json.success ? json.data.html : previous;
      if (json.success && json.data.checks.find((check) => check.id === 'images')?.status !== 'problem') {
        document.querySelectorAll('[data-atai-image-warning]').forEach((warning) => warning.remove());
      }
    } catch (error) {} // a failed check keeps the last results on screen
    if (!html.trim()) {
      html = `<p class="atai-m-0 atai-text-sm atai-text-gray-600">${__('We couldn’t check your site.', 'alttext-ai')} <button type="button" class="atai-button white atai-px-2.5 atai-py-1 atai-text-xs" data-atai-checks-rerun>${__('Check again', 'alttext-ai')}</button></p>`;
    }
    slot.innerHTML = html;
    slot.removeAttribute('aria-busy');
    status.textContent = slot.querySelector('[data-atai-announce]')?.dataset.ataiAnnounce || '';
    // the clicked button was replaced; focus follows only if the user left it there
    if (options.rerun && (document.activeElement === owner || document.activeElement === document.body)) {
      slot.querySelector('[data-atai-checks-rerun]')?.focus();
    }
  }

  const runSlot = document.querySelector('[data-atai-run-slot]');
  if (runSlot) {
    const runAnnounce = document.querySelector('[data-atai-run-announce]');
    const runState = { seq: 0, applied: 0, polling: false, parked: false, driving: false, batching: false, rebatch: false, timer: null, reason: null, decile: null };
    const runCard = () => runSlot.querySelector('[data-atai-run]');
    const runTarget = (key) => key && runCard()?.querySelector(`[data-atai-run-key="${key}"], [data-atai-run-do="${key}"]`);

    async function runRequest(action, extra = {}, control = null) {
      if (action === 'batch' && runState.batching) {
        runState.rebatch = true;
        control?.removeAttribute('aria-disabled');
        return null;
      }
      const seq = ++runState.seq;
      let json = null;
      runState.batching = runState.batching || action === 'batch';
      try {
        const run = runSlot.querySelector('[data-atai-run]')?.dataset.run || '';
        json = await post('atai_run', runSlot.dataset.nonce, { do: action, run, ...extra });
      } catch (error) {
        json = null;
      } finally {
        control?.removeAttribute('aria-disabled');
        if (action === 'batch') {
          runState.batching = false;
        }
      }
      const refused = action === 'batch' && runState.rebatch;
      if (action === 'batch') {
        runState.rebatch = false;
      }
      if (seq < runState.applied) {
        // a batch refused while this one was in flight would otherwise leave no chain running
        if (refused) {
          scheduleRun(runCard()?.dataset.status || 'running');
        }
        return null;
      }
      runState.applied = seq;
      if (json?.success) {
        applyRun(json.data, action);
      } else {
        runAnnounce.textContent = json?.data || __("Couldn't reach your site. We'll try again.", 'alttext-ai');
        scheduleRun('running', 0, true);
      }
      return json;
    }

    function applyRun(data, action) {
      if (!['running', 'paused'].includes(data.status)) {
        runState.driving = false;
        window.location.assign(runSlot.dataset.results);
        return;
      }
      const active = document.activeElement;
      const key = runSlot.contains(active) ? active.dataset.ataiRunKey || active.dataset.ataiRunDo : null;
      if (data.html !== runState.html) {
        runState.html = data.html;
        runSlot.innerHTML = data.html;
        noticeRun(key);
      }
      runState.driving = (runState.run === runCard().dataset.run && runState.driving) || runCard().dataset.drive === '1';
      runState.run = runCard().dataset.run;
      const stuck = action === 'batch' && data.position === runState.position;
      runState.position = data.position;
      scheduleRun(data.status, stuck ? Math.max(5, data.wait || 0) : data.wait || 0);
    }

    // announce each 10% and each pause reason once; move focus to the fix when a reason appears
    function noticeRun(key) {
      const card = runCard();
      const reason = card.dataset.reason;
      const decile = Math.floor((card.dataset.position * 10) / Math.max(1, card.dataset.approved));
      const changed = reason !== runState.reason;
      if (changed || decile !== runState.decile) {
        runAnnounce.textContent = card.querySelector('#atai-run-heading').textContent;
      }
      const swap = { pause: 'resume', resume: 'pause' };
      ((changed && runTarget(card.dataset.focus)) || runTarget(key) || runTarget(swap[key]) || (key && card.querySelector('#atai-run-heading')))?.focus();
      runState.reason = reason;
      runState.decile = decile;
    }

    function scheduleRun(status, wait = 0, confirm = false) {
      clearTimeout(runState.timer);
      if (runState.driving && status === 'running' && !confirm) {
        // always through the timer, so a click response landing mid-batch can't start a second chain
        runState.timer = setTimeout(() => runRequest('batch'), wait * 1000);
        return;
      }
      runState.timer = setTimeout(pollRun, status === 'running' ? 5000 : 30000);
    }

    async function pollRun() {
      runState.parked = document.hidden;
      if (!runState.parked && !runState.polling) {
        runState.polling = true;
        await runRequest('status');
        runState.polling = false;
      }
    }

    document.addEventListener('visibilitychange', () => {
      if (!document.hidden && runState.parked) {
        pollRun();
      }
    });

    runSlot.addEventListener('click', (event) => {
      const button = event.target.closest('[data-atai-run-do]');
      if (!button || button.getAttribute('aria-disabled') === 'true') {
        return;
      }
      const action = button.dataset.ataiRunDo;
      if (action === 'cancel' && !window.confirm(wp.i18n.sprintf(__('Cancel the run %s started? Images already written keep their alt text.', 'alttext-ai'), button.dataset.ataiRunOwner))) {
        return;
      }
      runState.driving = !['pause', 'cancel'].includes(action) && (runState.driving || button.hasAttribute('data-atai-run-drive'));
      button.setAttribute('aria-disabled', 'true');
      runRequest(action, {}, button);
    });

    window.addEventListener('focus', () => {
      if (runState.reason === 'key_limit') {
        runRequest('status', { fresh: '1' });
      }
    });

    runState.driving = runCard()?.dataset.drive === '1';
    runState.run = runCard()?.dataset.run;
    runState.position = Number(runCard()?.dataset.position);
    if (runCard()) {
      noticeRun(null);
      scheduleRun(runCard().dataset.status);
    }
  }

  const checkout = document.querySelector('[data-atai-checkout]');
  if (checkout) {
    const until = Date.now() + checkout.dataset.until * 1000;
    let inflight = null;
    const checkGrant = () => inflight || (inflight = post('atai_checkout', wp_atai.security_checkout, { handoff: checkout.dataset.handoff, run: checkout.dataset.run, purchase: checkout.dataset.purchase || '' })
      .catch(() => null)
      .then((json) => {
        inflight = null;
        if (json?.data?.status === 'granted') {
          window.location.reload();
        }
        return json?.data?.status;
      }));
    const tick = async () => {
      if ((await checkGrant()) === 'granted') {
        return;
      }
      if (Date.now() < until) {
        setTimeout(tick, checkout.dataset.every * 1000);
        return;
      }
      checkout.querySelector('[data-atai-checkout-waiting]').hidden = true;
      checkout.querySelector('[data-atai-checkout-late]').hidden = false;
      checkout.querySelector('[data-atai-checkout-refresh]').focus();
    };
    checkout.querySelector('[data-atai-checkout-refresh]').addEventListener('click', checkGrant);
    setTimeout(tick, checkout.dataset.every * 1000);
  }
  const checkoutDone = document.querySelector('[data-atai-checkout-done]');
  if (checkoutDone?.dataset.focus) {
    document.querySelector(checkoutDone.dataset.focus)?.focus();
  }

  document.querySelectorAll('[data-atai-site-checks]').forEach((slot) => {
    const status = document.createElement('p');
    status.className = 'screen-reader-text';
    status.setAttribute('role', 'status');
    slot.after(status);
    slot.addEventListener('click', async (event) => {
      const upload = event.target.closest('[data-atai-upload-instead]');
      if (slot.hasAttribute('aria-busy') || !(upload || event.target.closest('[data-atai-checks-rerun]'))) {
        return;
      }
      const reachable = slot.querySelector('[data-atai-public]');
      if (upload && reachable) {
        reachable.checked = false;
      }
      const uploading = Boolean(reachable && !reachable.checked);
      if (uploading) {
        slot.setAttribute('aria-busy', 'true');
        await post('atai_update_public_setting', wp_atai.security_update_public_setting, { atai_public: 'no' }).catch(() => null);
      }
      runSiteChecks(slot, status, { rerun: true, expanded: uploading || slot.hasAttribute('data-atai-expanded') });
    });
    runSiteChecks(slot, status, { expanded: slot.hasAttribute('data-atai-expanded') });
  });

  document.querySelectorAll('[data-atai-filter-url]').forEach((box) => {
    box.addEventListener('change', () => {
      window.location.href = box.dataset.ataiFilterUrl;
    });
  });

  document.querySelectorAll('[data-atai-sample]').forEach((field) => {
    field.addEventListener('input', () => {
      document.getElementById(field.dataset.ataiSample).hidden = field.value === field.defaultValue;
    });
  });

  function getQueryParam(name) {
    name = name.replace(/[[]/, '\\[').replace(/[\]]/, '\\]');
    let regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
    let paramSearch = regex.exec(window.location.search);

    return paramSearch === null ? '' : decodeURIComponent(paramSearch[1].replace(/\+/g, ' '));
  }

  function addGenerateButtonToModal(replacementId, generateButtonId, attachmentId) {
    let replacementNode = document.getElementById(replacementId);

    if (!replacementNode) {
      return false;
    }

    // Remove existing button, if any
    let oldGenerateButton = document.getElementById(generateButtonId + '-' + attachmentId);

    if (oldGenerateButton) {
      oldGenerateButton.remove();
    }

    if (!window.location.href.includes('upload.php')) {
      return false;
    }

    let generateButton = createGenerateButton(generateButtonId, attachmentId, 'modal');
    let parentNode = replacementNode.parentNode;
    if (parentNode) {
      parentNode.replaceChild(generateButton, replacementNode);
    }

    return true;
  }

  function createGenerateButton(generateButtonId, attachmentId, context) {
    const generateUrl = new URL(window.location.href);
    generateUrl.searchParams.set('atai_action', 'generate');
    generateUrl.searchParams.set('_wpnonce', wp_atai.security_url_generate);

    // Button wrapper
    const buttonId = generateButtonId + '-' + attachmentId;
    const button = document.createElement('div');
    button.setAttribute('id', buttonId);

    button.classList.add('description');
    button.classList.add('atai-generate-button');

    // Clickable anchor inside the wrapper for initiating the action
    const anchor = document.createElement('a');
    anchor.setAttribute('id', buttonId + '-anchor');
    anchor.setAttribute('href', generateUrl);
    anchor.className = 'button-secondary button-large atai-generate-button__anchor';

    // Create checkbox wrapper
    const keywordsCheckboxWrapper = document.createElement('div');
    keywordsCheckboxWrapper.setAttribute('id', buttonId + '-checkbox-wrapper');
    keywordsCheckboxWrapper.classList.add('atai-generate-button__keywords-checkbox-wrapper');

    // Create checkbox
    const keywordsCheckbox = document.createElement('input');
    keywordsCheckbox.setAttribute('type', 'checkbox');
    keywordsCheckbox.setAttribute('id', buttonId + '-keywords-checkbox');
    keywordsCheckbox.setAttribute('name', 'atai-generate-button-keywords-checkbox');
    keywordsCheckbox.className = 'atai-generate-button__keywords-checkbox'

    // Create label for checkbox
    const keywordsCheckboxLabel = document.createElement('label');
    keywordsCheckboxLabel.htmlFor = 'atai-generate-button-keywords-checkbox';
    keywordsCheckboxLabel.innerText = 'Add SEO keywords';

    // Create text field wrapper
    const keywordsTextFieldWrapper = document.createElement('div');
    keywordsTextFieldWrapper.setAttribute('id', buttonId + '-textfield-wrapper');
    keywordsTextFieldWrapper.className = 'atai-generate-button__keywords-textfield-wrapper';
    keywordsTextFieldWrapper.style.display = 'none';

    // Create text field
    const keywordsTextField = document.createElement('input');
    keywordsTextField.setAttribute('type', 'text');
    keywordsTextField.setAttribute('id', buttonId + '-textfield');
    keywordsTextField.className = 'atai-generate-button__keywords-textfield';
    keywordsTextField.setAttribute('name', 'atai-generate-button-keywords');
    keywordsTextField.size = 40;

    // Append checkbox and label to its wrapper
    keywordsCheckboxWrapper.appendChild(keywordsCheckbox);
    keywordsCheckboxWrapper.appendChild(keywordsCheckboxLabel);

    // Append text field to its wrapper
    keywordsTextFieldWrapper.appendChild(keywordsTextField);

    // Event listener to show/hide text field on checkbox change
    keywordsCheckbox.addEventListener('change', function () {
      if (this.checked) {
        keywordsTextFieldWrapper.style.display = 'block';
        keywordsTextField.setSelectionRange(0, 0);
        keywordsTextField.focus();
      } else {
        keywordsTextFieldWrapper.style.display = 'none';
      }
    });

    // Check if the attachment is eligible for generation
    const isAttachmentEligible = (attachmentId) => {
      jQuery.ajax({
        type: 'post',
        dataType: 'json',
        data: {
          'action': 'atai_check_image_eligibility',
          'security': wp_atai.security_check_attachment_eligibility,
          'attachment_id': attachmentId,
        },
        url: wp_atai.ajax_url,
        success: function (response) {
          if (response.status !== 'success') {
            const tempAnchor = document.querySelector(`#${buttonId}-anchor`);
            const tempCheckbox = document.querySelector(`#${buttonId}-keywords-checkbox`);

            if (tempAnchor) {
              tempAnchor.classList.add('disabled');
            } else {
              anchor.classList.add('disabled');
            }

            if (tempCheckbox) {
              tempCheckbox.classList.add('disabled');
            } else {
              keywordsCheckbox.classList.add('disabled');
            }
          }
        }
      });
    };

    // If attachment is eligible, we enable the button
    if (wp_atai.can_user_upload_files) {
      isAttachmentEligible(attachmentId);
    }
    else {
      anchor.classList.add('disabled');
      keywordsCheckbox.disabled = true;
    }

    anchor.title = __('AltText.ai: Update alt text for this single image', 'alttext-ai');
    anchor.onclick = function () {
      this.classList.add('disabled');
      let span = this.querySelector('span');

      if (span) {
        // Create animated dots for processing state
        span.innerHTML = __('Processing', 'alttext-ai') + '<span class="atai-processing-dots"></span>';
        
        // Add processing state class for better visibility
        this.classList.add('atai-processing');
      }
    };

    // Button icon
    const img = document.createElement('img');
    img.src = wp_atai.icon_button_generate;
    img.alt = __('Update Alt Text with AltText.ai', 'alttext-ai');
    anchor.appendChild(img);

    // Button label/text
    const span = document.createElement('span');
    span.innerText = __('Update Alt Text', 'alttext-ai');
    anchor.appendChild(span);

    // Append anchor to the button
    button.appendChild(anchor);

    // Append checkbox and text field wrappers to the button
    button.appendChild(keywordsCheckboxWrapper);
    button.appendChild(keywordsTextFieldWrapper);

    // Notice element below the button,
    // to display "Updated" message when action is successful
    const updateNotice = document.createElement('span');
    updateNotice.classList.add('atai-update-notice');
    button.appendChild(updateNotice);

    // Event listener to initiate generation
    anchor.addEventListener('click', async function (event) {
      event.preventDefault();

      // If API key is not set, redirect to settings page
      if (!wp_atai.has_api_key) {
        window.location.href = wp_atai.settings_page_url + '&api_key_missing=1';
      }

      let titleEl = null;
      let captionEl = null;
      let descriptionEl = null;
      let altTextEl = null;

      if (context == 'single') {
        titleEl = document.getElementById('title');
        captionEl = document.getElementById('attachment_caption');
        descriptionEl = document.getElementById('attachment_content');
        altTextEl = document.getElementById('attachment_alt');
      } else if (context == 'image-details') {
        // This panel carries data-setting on the field itself, and its title/caption edit the
        // markup in the post body rather than the attachment, so only alt is safe to write back
        const panel = button.closest('.image-details') || document;
        altTextEl = panel.querySelector('[data-setting="alt"]');
      } else {
        titleEl = document.querySelector('[data-setting="title"] input');
        captionEl = document.querySelector('[data-setting="caption"] textarea');
        descriptionEl = document.querySelector('[data-setting="description"] textarea');
        altTextEl = document.querySelector('[data-setting="alt"] textarea');
      }

      const keywords = keywordsCheckbox.checked ? extractKeywords(keywordsTextField.value) : [];

      // Hide notice
      if (updateNotice) {
        updateNotice.innerText = '';
        updateNotice.classList.remove('atai-update-notice--success', 'atai-update-notice--error');
      }

      // Generate alt text
      const response = await singleGenerateAJAX(attachmentId, keywords);

      // Update alt text in DOM
      if (response.status === 'success') {
        if (altTextEl) {
          altTextEl.value = response.alt_text;

          if (context == 'image-details') {
            // Backbone only reads this panel's fields on change; without it the alt never reaches the post
            altTextEl.dispatchEvent(new Event('change', { bubbles: true }));
          }
        }

        if (titleEl && wp_atai.should_update_title === 'yes') {
          titleEl.value = response.alt_text;

          if (context == 'single') {
            // Add class to label to hide it; initially it behaves as placeholder
            titleEl.previousElementSibling.classList.add('screen-reader-text');
          }
        }

        if (captionEl && wp_atai.should_update_caption === 'yes') {
          captionEl.value = response.alt_text;
        }

        if (descriptionEl && wp_atai.should_update_description === 'yes') {
          descriptionEl.value = response.alt_text;
        }

        updateNotice.innerText = __('Updated', 'alttext-ai');
        updateNotice.classList.add('atai-update-notice--success');

        setTimeout(() => {
          updateNotice.classList.remove('atai-update-notice--success');
        }, 3000);
      } else {
        let errorMessage = __('Unable to generate alt text. Check error logs for details.', 'alttext-ai');

        if (response?.message) {
          errorMessage = response.message;
        }

        updateNotice.innerText = errorMessage;
        updateNotice.classList.add('atai-update-notice--error');
      }

      // Reset button
      anchor.classList.remove('disabled', 'atai-processing');
      anchor.querySelector('span').innerHTML = __('Update Alt Text', 'alttext-ai');
    });

    return button;
  }

  // Utility function to DRY up button injection logic
  function injectGenerateButton(container, attachmentId, context) {
    try {
      // First check if a button already exists to prevent duplicates
      // Use a more specific selector that includes the ID to be absolutely sure
      const existingButton = container.querySelector('#atai-generate-button-' + attachmentId + ', .atai-generate-button');
      if (existingButton) {
        return true; // Button already exists, no need to inject another
      }

      let injected = false;
      let button;

      // 1. Try p#alt-text-description
      const altDescP = container.querySelector('p#alt-text-description');
      if (altDescP && altDescP.parentNode) {
        button = createGenerateButton('atai-generate-button', attachmentId, context);
        altDescP.parentNode.replaceChild(button, altDescP);
        injected = true;
      }

      // 2. Try after alt text input/textarea
      if (!injected) {
        const altInput = container.querySelector('[data-setting="alt"] input, [data-setting="alt"] textarea, input[data-setting="alt"], textarea[data-setting="alt"]');
        if (altInput && altInput.parentNode) {
          button = createGenerateButton('atai-generate-button', attachmentId, context);
          altInput.parentNode.insertBefore(button, altInput.nextSibling);
          injected = true;
        }
      }

      // 3. Try appending to .attachment-details or .media-attachment-details
      if (!injected) {
        const detailsContainer = container.querySelector('.attachment-details, .media-attachment-details');
        if (detailsContainer) {
          button = createGenerateButton('atai-generate-button', attachmentId, context);
          detailsContainer.appendChild(button);
          injected = true;
        }
      }

      // 4. As a last resort, append to the root
      if (!injected) {
        button = createGenerateButton('atai-generate-button', attachmentId, context);
        container.appendChild(button);
        injected = true;
      }

      return injected;
    } catch (error) {
      console.error('[AltText.ai] Error injecting button:', error);
      return false;
    }
  }

  function insertGenerationButton(hostWrapper, generationButton) {
    // If the wrapping class already has a BUTTON element, replace it with ours.
    // Otherwise insert at end.
    if (!hostWrapper.hasChildNodes()) {
      hostWrapper.appendChild(generationButton);
      return;
    }

    for (const childNode of hostWrapper.childNodes) {
      if (childNode.nodeName == 'BUTTON') {
        hostWrapper.replaceChild(generationButton, childNode);
        return;
      }
    }

    // If we get here, there was no textarea elelment, so just append to the end again.
    hostWrapper.appendChild(generationButton);
  }

  /**
   * Manage Generation for Single Image
   */
  document.addEventListener('DOMContentLoaded', async () => {
    const isAttachmentPage = window.location.href.includes('post.php') && jQuery('body').hasClass('post-type-attachment');
    const isEditPost = window.location.href.includes('post-new.php') || (window.location.href.includes('post.php') && !jQuery('body').hasClass('post-type-attachment'));
    const isAttachmentModal = window.location.href.includes('upload.php');
    let attachmentId = null;
    let generateButtonId = 'atai-generate-button';

    if (isAttachmentPage) {
      // Editing media library image from the list view
      attachmentId = getQueryParam('post');

      // Bail early if no post ID.
      if (!attachmentId) {
        return false;
      }

      attachmentId = parseInt(attachmentId, 10);

      // Bail early if post ID is not a number.
      if (!attachmentId) {
        return;
      }

      let hostWrapper = document.getElementsByClassName('attachment-alt-text')[0];

      if (hostWrapper) {
        let generateButton = createGenerateButton(generateButtonId, attachmentId, 'single');
        setTimeout(() => {
          insertGenerationButton(hostWrapper, generateButton);
        }, 200);
      }
    } else if (isAttachmentModal || isEditPost) {
      // Media library grid view modal window
      attachmentId = getQueryParam('item');

      // Initial click to open the media library grid view attachment modal:
      jQuery(document).on('click', 'ul.attachments li.attachment', function () {
        let element = jQuery(this);

        // Bail early if no data-id attribute.
        if (!element.attr('data-id')) {
          return;
        }

        attachmentId = parseInt(element.attr('data-id'), 10);

        // Bail early if post ID is not a number.
        if (!attachmentId) {
          return;
        }

        addGenerateButtonToModal('alt-text-description', generateButtonId, attachmentId);
      });

      // Click on the next/previous image arrows from the media library modal window:
      document.addEventListener('click', function (event) {
        attachmentModalChangeHandler(event, 'button-click', generateButtonId);
      });

      // Keyboard navigation for the media library modal window:
      document.addEventListener('keydown', function (event) {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
          attachmentModalChangeHandler(event, 'keyboard', generateButtonId);
        }
      });

      // Bail early if no post ID.
      if (!attachmentId) {
        return false;
      }
    } else {
      return false;
    }
  });

  /**
   * Make bulk action parent option disabled
   */
  document.addEventListener('DOMContentLoaded', () => {
    jQuery('.tablenav .bulkactions select option[value="alttext_options"]').attr('disabled', 'disabled');
  });

  /**
   * Handle button injection on modal navigation
   *
   * @param {Event} event - The DOM event triggered by user interaction, such as a click or keydown.
   * @param {string} eventType - A string specifying the type of event that initiated the modal navigation.
   * @param {string} generateButtonId - A string containing the button ID that will be injected into the modal.
   */
  function attachmentModalChangeHandler(event, eventType, generateButtonId) {
    // Bail early if not clicking on the modal navigation.
    if (eventType === 'button-click' && !event.target.matches('.media-modal .right, .media-modal .left')) {
      return;
    }

    // Get attachment ID from URL.
    const urlParams = new URLSearchParams(window.location.search);
    const attachmentId = urlParams.get('item');

    // Bail early if post ID is not a number.
    if (!attachmentId) {
      return;
    }

    addGenerateButtonToModal('alt-text-description', generateButtonId, attachmentId);
  }

  /**
   * Native override to play nice with other plugins that may also be modifying this modal.
   * Adds the generate button to the media modal when the attachment details are rendered.
   *
   */
  const attachGenerateButtonToModal = () => {
    if (wp?.media?.view?.Attachment?.Details?.prototype?.render) {
      const origRender = wp.media.view.Attachment.Details.prototype.render;
      wp.media.view.Attachment.Details.prototype.render = function () {
        const result = origRender.apply(this, arguments);
        const container = this.$el ? this.$el[0] : null;
        if (container) {
          // Clean up any existing observer to prevent memory leaks
          if (this._ataiObserver) {
            this._ataiObserver.disconnect();
            delete this._ataiObserver;
          }
          
          // Use a more efficient observer with a debounce mechanism
          let debounceTimer = null;
          const tryInject = () => {
            // Clear any pending injection to avoid multiple rapid calls
            if (debounceTimer) {
              clearTimeout(debounceTimer);
            }
            
            // Debounce the injection to avoid excessive processing
            debounceTimer = setTimeout(() => {
              // Check if button already exists before doing any work
              if (!container.querySelector('.atai-generate-button')) {
                injectGenerateButton(container, this.model.get("id"), "modal");
              }
              
              // Disconnect observer after successful injection to prevent further processing
              if (this._ataiObserver) {
                this._ataiObserver.disconnect();
                delete this._ataiObserver;
              }
            }, 50); // Small delay to batch DOM changes
          };
          
          // Create a new observer with limited scope
          this._ataiObserver = new MutationObserver(tryInject);
          
          // Only observe specific changes to reduce overhead
          this._ataiObserver.observe(container, { 
            childList: true,  // Watch for child additions/removals
            subtree: true,    // Watch the entire subtree
            attributes: false, // Don't watch attributes (reduces overhead)
            characterData: false // Don't watch text content (reduces overhead)
          });
          
          // Try immediate injection but with a slight delay to let other scripts finish
          setTimeout(() => {
            if (!container.querySelector('.atai-generate-button')) {
              injectGenerateButton(container, this.model.get("id"), "modal");
            }
          }, 10);
        }
        return result;
      };
    }
  };

  attachGenerateButtonToModal();
   
  document.addEventListener("DOMContentLoaded", () => {
    const form = document.querySelector("form#alttextai-csv-import");
    if (form) {
      const input = form.querySelector('input[type="file"]');
      const languageSelector = document.getElementById('atai-csv-language-selector');
      const languageSelect = document.getElementById('atai-csv-language');

      if (input) {
        input.addEventListener("change", async (event) => {
          const files = event.target.files;
          form.dataset.fileLoaded = files?.length > 0 ? "true" : "false";

          // If no file selected or no language selector, skip preview
          if (!files?.length || !languageSelector || !languageSelect) {
            if (languageSelector) {
              languageSelector.classList.add('atai-hidden');
            }
            return;
          }

          const file = files[0];

          // Validate file type
          if (!file.name.toLowerCase().endsWith('.csv')) {
            languageSelector.classList.add('atai-hidden');
            return;
          }

          // Validate wp_atai is available
          if (typeof wp_atai === 'undefined' || !wp_atai.ajax_url || !wp_atai.security_preview_csv) {
            console.error('AltText.ai: Required configuration not loaded');
            languageSelector.classList.add('atai-hidden');
            return;
          }

          // Show loading state
          languageSelect.disabled = true;
          languageSelect.innerHTML = '<option value="">' + __('Detecting languages...', 'alttext-ai') + '</option>';
          languageSelector.classList.remove('atai-hidden');

          // Create form data for preview
          const formData = new FormData();
          formData.append('action', 'atai_preview_csv');
          formData.append('security', wp_atai.security_preview_csv);
          formData.append('csv', file);

          try {
            const response = await fetch(wp_atai.ajax_url, {
              method: 'POST',
              body: formData
            });

            if (!response.ok) {
              throw new Error(`HTTP error: ${response.status}`);
            }

            const data = await response.json();

            if (data.status === 'success') {
              populateLanguageSelector(data.languages, data.preferred_lang);
            } else {
              // No languages detected or error - hide selector
              if (!data.languages || Object.keys(data.languages).length === 0) {
                languageSelector.classList.add('atai-hidden');
              }
            }
          } catch (error) {
            console.error('AltText.ai: Error previewing CSV:', error);
            languageSelector.classList.add('atai-hidden');
          } finally {
            if (!languageSelector.classList.contains('atai-hidden')) {
              languageSelect.disabled = false;
            }
          }
        });
      }

      /**
       * Populate the language selector dropdown with detected languages.
       *
       * @param {Object} languages - Object mapping language codes to display names
       * @param {string} preferredLang - Previously selected language to pre-select
       */
      function populateLanguageSelector(languages, preferredLang) {
        if (!languageSelect) return;

        // Clear existing options and add default
        languageSelect.innerHTML = '<option value="">' + __('Default (alt_text column)', 'alttext-ai') + '</option>';

        // Check if any languages detected
        if (!languages || Object.keys(languages).length === 0) {
          languageSelector.classList.add('atai-hidden');
          return;
        }

        // Add language options
        for (const [code, name] of Object.entries(languages)) {
          const option = document.createElement('option');
          option.value = code;
          option.textContent = `${name} (alt_text_${code})`;

          // Pre-select if matches user preference
          if (code === preferredLang) {
            option.selected = true;
          }

          languageSelect.appendChild(option);
        }

        // Show selector
        languageSelector.classList.remove('atai-hidden');
      }
    }
  });

  function extendMediaTemplate() {
    const previousAttachmentDetails = wp.media.view.Attachment.Details;
    wp.media.view.Attachment.Details = previousAttachmentDetails.extend({
      ATAICheckboxToggle: function (event) {
        const target = event.currentTarget;
        const keywordsTextFieldWrapper = target.parentNode.nextElementSibling;
        const keywordsTextField = keywordsTextFieldWrapper.querySelector('.atai-generate-button__keywords-textfield');

        if (target.checked) {
          keywordsTextFieldWrapper.style.display = 'block';
          keywordsTextField.setSelectionRange(0, 0);
          keywordsTextField.focus();
        } else {
          keywordsTextFieldWrapper.style.display = 'none';
        }
      },
      ATAIAnchorClick: async function (event) {
        event.preventDefault();
        const attachmentId = this.model.id;
        const anchor = event.currentTarget;
        const attachmentDetails = anchor.closest('.attachment-details');
        const generateButton = anchor.closest('.atai-generate-button');
        const keywordsCheckbox = generateButton.querySelector('.atai-generate-button__keywords-checkbox');
        const keywordsTextField = generateButton.querySelector('.atai-generate-button__keywords-textfield');
        const updateNotice = generateButton.querySelector('.atai-update-notice');

        // Loading state
        anchor.classList.add('disabled');
        const anchorLabel = anchor.querySelector('span');

        if (anchorLabel) {
          // Create animated dots for processing state
          anchorLabel.innerHTML = __('Processing', 'alttext-ai') + '<span class="atai-processing-dots"></span>';
          
          // Add processing state class for better visibility
          anchor.classList.add('atai-processing');
        }

        // If API key is not set, redirect to settings page
        if (!wp_atai.has_api_key) {
          window.location.href = wp_atai.settings_page_url + '&api_key_missing=1';
        }

        const titleEl = attachmentDetails.querySelector('[data-setting="title"] input');
        const captionEl = attachmentDetails.querySelector('[data-setting="caption"] textarea');
        const descriptionEl = attachmentDetails.querySelector('[data-setting="description"] textarea');
        const altTextEl = attachmentDetails.querySelector('[data-setting="alt"] textarea');
        const keywords = keywordsCheckbox.checked ? extractKeywords(keywordsTextField.value) : [];

        // Hide notice
        if (updateNotice) {
          updateNotice.innerText = '';
          updateNotice.classList.remove('atai-update-notice--success', 'atai-update-notice--error');
        }

        // Generate alt text
        const response = await singleGenerateAJAX(attachmentId, keywords);

        // Update alt text in DOM
        if (response.status === 'success') {
          altTextEl.value = response.alt_text;
          altTextEl.dispatchEvent(new Event('change', { bubbles: true }));

          if (wp_atai.should_update_title === 'yes') {
            titleEl.value = response.alt_text;
            titleEl.dispatchEvent(new Event('change', { bubbles: true }));
          }

          if (wp_atai.should_update_caption === 'yes') {
            captionEl.value = response.alt_text;
            captionEl.dispatchEvent(new Event('change', { bubbles: true }));
          }

          if (wp_atai.should_update_description === 'yes') {
            descriptionEl.value = response.alt_text;
            descriptionEl.dispatchEvent(new Event('change', { bubbles: true }));
          }

          updateNotice.innerText = __('Updated', 'alttext-ai');
          updateNotice.classList.add('atai-update-notice--success');

          setTimeout(() => {
            updateNotice.classList.remove('atai-update-notice--success');
          }, 3000);
        } else {
          let errorMessage = __('Unable to generate alt text. Check error logs for details.', 'alttext-ai');

          if (response?.message) {
            errorMessage = response.message;
          }

          updateNotice.innerText = errorMessage;
          updateNotice.classList.add('atai-update-notice--error');
        }

        // Reset button
        anchor.classList.remove('disabled', 'atai-processing');
        anchorLabel.innerHTML = __('Update Alt Text', 'alttext-ai');
      },
      events: {
        ...previousAttachmentDetails.prototype.events,
        'change .atai-generate-button__keywords-checkbox': 'ATAICheckboxToggle',
        'click .atai-generate-button__anchor': 'ATAIAnchorClick'
      },
      template: function (view) {
        // tmpl-attachment-details
        const html = previousAttachmentDetails.prototype.template.apply(this, arguments);
        const dom = document.createElement('div');
        dom.innerHTML = html;

        // Use the robust injection function
        injectGenerateButton(dom, view.model.id, 'modal');
        return dom.innerHTML;
      }
    });
  }

  /**
   * Add the generate button to the "Image details" panel.
   *
   * WordPress opens this separate view for an image already placed in a post body. It is not
   * wp.media.view.Attachment.Details, so extendMediaTemplate above never reaches it.
   */
  function extendImageDetailsTemplate() {
    const previousImageDetails = wp.media.view.ImageDetails;

    wp.media.view.ImageDetails = previousImageDetails.extend({
      postRender: function () {
        previousImageDetails.prototype.postRender.apply(this, arguments);

        // the panel's model is a PostImage wrapping the attachment, so the id sits one level down
        const attachmentId = this.model.attachment ? this.model.attachment.get('id') : this.model.get('attachment_id');
        const container = this.$el ? this.$el[0] : null;

        // an image embedded by bare URL has no attachment to generate against
        if (!attachmentId || !container) {
          return;
        }

        injectGenerateButton(container, attachmentId, 'image-details');
      }
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    if (!wp?.media?.view?.Attachment?.Details) {
      return;
    }

    // Use a small delay to ensure WordPress media is fully initialized
    setTimeout(() => {
      extendMediaTemplate();

      if (wp?.media?.view?.ImageDetails) {
        extendImageDetailsTemplate();
      }
    }, 500);
  });
})();

(function () {
  'use strict';
  const { __, _n, sprintf } = wp.i18n;

  function refusedLine(url) {
    const line = document.createElement('p');
    line.className = 'atai-refused-notice';
    const icon = document.createElement('span');
    icon.className = 'atai-refused-notice__icon';
    icon.innerHTML = '<svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" focusable="false"><path fill-rule="evenodd" clip-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495ZM10 5a.75.75 0 0 1 .75.75v3.5a.75.75 0 0 1-1.5 0v-3.5A.75.75 0 0 1 10 5Zm0 9a1 1 0 1 0 0-2 1 1 0 0 0 0 2Z"/></svg>';
    line.append(icon);
    const message = document.createElement('span');
    message.textContent = __('No alt text generated: out of credits.', 'alttext-ai');
    line.append(message);
    if (url) {
      message.append(' ');
      const link = document.createElement('a');
      link.href = url;
      link.target = '_blank';
      link.rel = 'noopener noreferrer';
      link.textContent = __('Add credits', 'alttext-ai');
      message.append(link);
    }
    return line;
  }

  function flagDetails(view) {
    const refused = view.model?.get('atai_refused');
    const setting = view.el.querySelector('[data-setting="alt"]');
    const field = setting?.querySelector('textarea');
    if (!refused || !field) {
      return;
    }

    const line = refusedLine(refused.credits_url);
    line.id = `atai-refused-${view.model.id}`;
    setting.after(line);
    field.setAttribute('aria-describedby', `${line.id} ${field.getAttribute('aria-describedby') || ''}`.trim());
  }

  function showUploadRefusals(count, url) {
    document.querySelectorAll('.uploader-inline-content').forEach((panel) => {
      let line = panel.querySelector('.atai-refused-notice');
      if (!line) {
        line = refusedLine(url);
        line.classList.add('atai-refused-notice--upload');
        const message = line.children[1];
        const content = Array.from(message.childNodes);
        message.setAttribute('role', 'status');
        message.replaceChildren();
        const count = document.createElement('span');
        count.className = 'atai-refused-notice__count';
        line.append(count);
        panel.append(line);
        setTimeout(() => { message.replaceChildren(...content); }, 100);
      }
      line.lastChild.textContent = `· ${sprintf(_n('%s file uploaded', '%s files uploaded', count, 'alttext-ai'), count.toLocaleString())}`;
    });
  }

  document.addEventListener('DOMContentLoaded', () => {
    const Details = wp?.media?.view?.Attachment?.Details;
    if (Details) {
      const render = Details.prototype.render;
      Details.prototype.render = function () {
        const result = render.apply(this, arguments);
        flagDetails(this);
        return result;
      };
    }

    const refusedIds = new Set();
    const completionEvents = 'change:uploading sync error';
    wp?.Uploader?.queue?.on('add', (attachment) => {
      const onComplete = () => {
        if (attachment.get('uploading')) {
          return;
        }
        attachment.off(completionEvents, onComplete);
        const refusal = attachment.get('atai_refused');
        if (attachment.id && refusal && !refusedIds.has(attachment.id)) {
          refusedIds.add(attachment.id);
          showUploadRefusals(refusedIds.size, refusal.credits_url);
        }
      };
      // the queue can reset before all completed models have refetched
      attachment.on(completionEvents, onComplete);
    });
  });

  document.addEventListener('click', (event) => {
    const anchor = event.target.closest?.('.atai-generate-button__anchor');
    if (anchor?.closest('.attachment-details')?.querySelector('.atai-refused-notice')) {
      event.preventDefault();
      event.stopImmediatePropagation();
    }
  }, true);

  jQuery(document).on('click', '.atai-credit-notice .notice-dismiss', () => {
    jQuery.post(wp_atai.ajax_url, { action: 'atai_dismiss_credit_notice', security: wp_atai.security_insufficient_credits_notice });
  });

  document.querySelector('[data-atai-results-focus]')?.focus();
})();
