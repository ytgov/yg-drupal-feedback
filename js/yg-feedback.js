/**
 * @file
 * The "Feedback as a service" link: adds the page's address (url_referrer),
 * and in the "popup" and "modal" modes opens the form in a popup window,
 * dimming this page until it closes, or in a modal dialog. In the "new_tab"
 * and "same_tab" modes the browser follows the link as usual.
 *
 * Without JavaScript, or when a popup is blocked, the popup and modal modes
 * open the form in a new tab.
 */
((Drupal, once) => {
  let dialog = null;
  let watcher = null;

  /**
   * This page's address without its query string or fragment, encoded as in
   * the Feedback as a service instructions (https%3A//example.yukon.ca/).
   */
  function referrer() {
    const page = window.location.origin + window.location.pathname;
    return encodeURIComponent(page).replace(/%2F/gi, '/');
  }

  /**
   * The dialog for mode "popup" or "modal", created once and reused.
   */
  function getDialog(mode) {
    if (dialog && dialog.dataset.mode === mode) {
      return dialog;
    }
    if (dialog) {
      dialog.remove();
    }
    dialog = document.createElement('dialog');
    dialog.dataset.mode = mode;
    dialog.className = `yg-feedback-dialog yg-feedback-dialog--${mode}`;
    if (mode === 'modal') {
      dialog.setAttribute('aria-label', Drupal.t('Feedback form'));
      dialog.innerHTML = `
        <div class="yg-feedback-dialog__header">
          <span class="yg-feedback-dialog__title"></span>
          <button type="button" class="yg-feedback-dialog__close" data-yg-feedback-action="close">
            <span aria-hidden="true">&times;</span><span class="visually-hidden"></span>
          </button>
        </div>
        <iframe class="yg-feedback-dialog__frame"></iframe>`;
      dialog.querySelector('.yg-feedback-dialog__title').textContent = Drupal.t('Feedback');
      dialog.querySelector('.yg-feedback-dialog__close .visually-hidden').textContent = Drupal.t('Close');
      dialog.querySelector('iframe').title = Drupal.t('Feedback form');
    }
    else {
      dialog.setAttribute('aria-labelledby', 'yg-feedback-dialog-message');
      dialog.innerHTML = `
        <p class="yg-feedback-dialog__message" id="yg-feedback-dialog-message"></p>
        <p class="yg-feedback-dialog__hint"></p>
        <div class="yg-feedback-dialog__actions">
          <button type="button" class="yg-feedback-dialog__button yg-feedback-dialog__button--primary" data-yg-feedback-action="focus"></button>
          <button type="button" class="yg-feedback-dialog__button" data-yg-feedback-action="close"></button>
        </div>`;
      dialog.querySelector('.yg-feedback-dialog__message').textContent = Drupal.t('The feedback form is open in another window.');
      dialog.querySelector('.yg-feedback-dialog__hint').textContent = Drupal.t('This page comes back when you close it.');
      dialog.querySelector('[data-yg-feedback-action="focus"]').textContent = Drupal.t('Go to the feedback form');
      dialog.querySelector('[data-yg-feedback-action="close"]').textContent = Drupal.t('Close');
    }

    dialog.addEventListener('click', (event) => {
      const action = event.target.closest('[data-yg-feedback-action]');
      // A click on the backdrop lands on the dialog itself.
      if (event.target === dialog || action?.dataset.ygFeedbackAction === 'close') {
        dialog.close();
      }
      else if (action?.dataset.ygFeedbackAction === 'focus' && dialog.popup && !dialog.popup.closed) {
        dialog.popup.focus();
      }
    });
    dialog.addEventListener('close', () => {
      clearInterval(watcher);
      dialog.popup = null;
      const frame = dialog.querySelector('iframe');
      if (frame) {
        frame.src = 'about:blank';
      }
      dialog.opener?.focus();
    });
    document.body.append(dialog);
    return dialog;
  }

  /**
   * Opens the form in a popup window and dims the page while it's open.
   *
   * Returns false when the popup was blocked, so the link opens a new tab.
   */
  function openPopup(link) {
    const width = Math.min(760, window.screen.availWidth - 40);
    const height = Math.min(900, window.screen.availHeight - 80);
    const left = Math.max(0, (window.screenX || 0) + (window.outerWidth - width) / 2);
    const top = Math.max(0, (window.screenY || 0) + (window.outerHeight - height) / 2);
    const popup = window.open(link.href, 'ygFeedback', `popup=yes,width=${width},height=${height},left=${left},top=${top}`);
    if (!popup) {
      return false;
    }
    popup.focus();
    const d = getDialog('popup');
    d.popup = popup;
    d.opener = link;
    if (!d.open) {
      d.showModal();
    }
    clearInterval(watcher);
    watcher = setInterval(() => {
      if (popup.closed) {
        d.close();
      }
    }, 500);
    return true;
  }

  /**
   * Opens the form in a modal dialog over the page.
   */
  function openModal(link) {
    const d = getDialog('modal');
    d.opener = link;
    d.querySelector('iframe').src = link.href;
    d.showModal();
    return true;
  }

  Drupal.behaviors.ygFeedback = {
    attach(context) {
      once('yg-feedback', 'a[data-yg-feedback]', context).forEach((link) => {
        if (link.dataset.ygFeedbackReferrer === 'true' && !/[?&]url_referrer=/.test(link.href)) {
          link.href = link.href.replace(/([?&]onlineService=[^&#]*)/, `$1&url_referrer=${referrer()}`);
        }
        const mode = link.dataset.ygFeedback;
        if (mode !== 'popup' && mode !== 'modal') {
          return;
        }
        link.addEventListener('click', (event) => {
          // Let the browser handle new-tab clicks (middle, Ctrl, Cmd, Shift).
          if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
          }
          if (typeof HTMLDialogElement !== 'function') {
            return;
          }
          const opened = mode === 'modal' ? openModal(link) : openPopup(link);
          if (opened) {
            event.preventDefault();
          }
        });
      });
    },
  };
})(Drupal, once);
