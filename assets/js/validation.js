/**
 * SportRent - Client-Side Validation & Interactive UI Helpers
 */
document.addEventListener('DOMContentLoaded', () => {
  /* -----------------------------------------------------------------------
   * 1. Mobile Navigation Toggle (Public Bar & App Sidebar Drawer)
   * ----------------------------------------------------------------------- */
  const navToggle = document.querySelector('.nav-toggle');
  const navLinks = document.querySelector('.nav-links');
  if (navToggle && navLinks) {
    navToggle.addEventListener('click', () => {
      const open = navLinks.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
  const appSidebar = document.querySelector('.app-sidebar');
  const sidebarBackdrop = document.querySelector('.sidebar-backdrop');
  if (sidebarToggle && appSidebar) {
    const closeSidebar = () => {
      appSidebar.classList.remove('open');
      if (sidebarBackdrop) sidebarBackdrop.classList.remove('open');
    };
    sidebarToggle.addEventListener('click', () => {
      const isOpen = appSidebar.classList.toggle('open');
      if (sidebarBackdrop) sidebarBackdrop.classList.toggle('open', isOpen);
    });
    if (sidebarBackdrop) {
      sidebarBackdrop.addEventListener('click', closeSidebar);
    }
  }

  /* Topbar 3-Dot Account Dropdown Menu (Profile & Log out) */
  const topbarDropdowns = document.querySelectorAll('[data-topbar-dropdown]');
  if (topbarDropdowns.length > 0) {
    const closeAllDropdowns = () => {
      topbarDropdowns.forEach((dd) => {
        dd.classList.remove('open');
        const btn = dd.querySelector('[data-dropdown-toggle]');
        if (btn) btn.setAttribute('aria-expanded', 'false');
      });
    };

    topbarDropdowns.forEach((dd) => {
      const btn = dd.querySelector('[data-dropdown-toggle]');
      if (!btn) return;
      btn.addEventListener('click', (e) => {
        e.stopPropagation();
        const willOpen = !dd.classList.contains('open');
        closeAllDropdowns();
        if (willOpen) {
          dd.classList.add('open');
          btn.setAttribute('aria-expanded', 'true');
        }
      });
    });

    document.addEventListener('click', (e) => {
      if (!e.target.closest('[data-topbar-dropdown]')) {
        closeAllDropdowns();
      }
    });

    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape') closeAllDropdowns();
    });
  }

  /* -----------------------------------------------------------------------
   * 2. Dismissible Flash Alerts
   * ----------------------------------------------------------------------- */
  document.querySelectorAll('.alert-close').forEach((btn) => {
    btn.addEventListener('click', () => {
      const alert = btn.closest('.alert');
      if (alert) alert.remove();
    });
  });

  /* -----------------------------------------------------------------------
   * 3. Confirmation Prompts
   * ----------------------------------------------------------------------- */
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('click', (e) => {
      const msg = el.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(msg)) {
        e.preventDefault();
      }
    });
  });

  /* -----------------------------------------------------------------------
   * 4. Generic Inline Form Validation (forms with [data-validate])
   * ----------------------------------------------------------------------- */
  const setFieldError = (field, message) => {
    field.classList.add('is-invalid');
    let errEl = field.parentElement.querySelector('.field-error');
    if (!errEl) {
      errEl = document.createElement('span');
      errEl.className = 'field-error';
      field.parentElement.appendChild(errEl);
    }
    errEl.textContent = message;
  };

  const clearFieldError = (field) => {
    field.classList.remove('is-invalid');
    const errEl = field.parentElement.querySelector('.field-error');
    if (errEl) {
      errEl.textContent = '';
    }
  };

  const validateField = (field) => {
    if (field.disabled || field.type === 'hidden') return true;

    const val = (field.value || '').trim();
    const label = field.getAttribute('data-label') || field.name || 'This field';

    if (field.hasAttribute('required') && val === '') {
      setFieldError(field, `${label} is required.`);
      return false;
    }

    if (val !== '') {
      if (field.type === 'email') {
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(val)) {
          setFieldError(field, 'Please enter a valid email address.');
          return false;
        }
      }

      if (field.hasAttribute('minlength')) {
        const minLen = parseInt(field.getAttribute('minlength'), 10);
        if (val.length < minLen) {
          setFieldError(field, `${label} must be at least ${minLen} characters.`);
          return false;
        }
      }

      if (field.type === 'number') {
        const num = parseFloat(val);
        if (Number.isNaN(num)) {
          setFieldError(field, `${label} must be a valid number.`);
          return false;
        }
        if (field.min !== '' && num < parseFloat(field.min)) {
          setFieldError(field, `${label} must be at least ${field.min}.`);
          return false;
        }
        if (field.max !== '' && num > parseFloat(field.max)) {
          setFieldError(field, `${label} cannot exceed ${field.max}.`);
          return false;
        }
      }

      if (field.hasAttribute('data-phone')) {
        const phoneRegex = /^[0-9+\-\s()]{8,20}$/;
        if (!phoneRegex.test(val)) {
          setFieldError(field, 'Please enter a valid phone number (8-20 digits).');
          return false;
        }
      }

      if (field.hasAttribute('data-match')) {
        const target = document.querySelector(field.getAttribute('data-match'));
        if (target && field.value !== target.value) {
          setFieldError(field, 'Passwords do not match.');
          return false;
        }
      }

      if (field.hasAttribute('data-date-after')) {
        const startInput = document.querySelector(field.getAttribute('data-date-after'));
        if (startInput && startInput.value && val < startInput.value) {
          setFieldError(field, 'Return date must be on or after the pickup date.');
          return false;
        }
      }

      if (field.hasAttribute('data-time-after')) {
        const openInput = document.querySelector(field.getAttribute('data-time-after'));
        if (openInput && openInput.value && val <= openInput.value) {
          setFieldError(field, 'Closing time must be later than opening time.');
          return false;
        }
      }
    }

    clearFieldError(field);
    return true;
  };

  document.querySelectorAll('form[data-validate]').forEach((form) => {
    const fields = form.querySelectorAll('input, select, textarea');

    fields.forEach((field) => {
      field.addEventListener('blur', () => validateField(field));
      field.addEventListener('input', () => {
        if (field.classList.contains('is-invalid')) {
          validateField(field);
        }
      });
    });

    form.addEventListener('submit', (e) => {
      let valid = true;
      let firstInvalid = null;

      fields.forEach((field) => {
        if (!validateField(field)) {
          valid = false;
          if (!firstInvalid) firstInvalid = field;
        }
      });

      // Special check: Admin reject action requires non-empty adminRemark
      const submitter = e.submitter;
      if (submitter && submitter.getAttribute('data-require-remark') === 'true') {
        const remarkField = form.querySelector('textarea[name="adminRemark"]');
        if (remarkField && remarkField.value.trim() === '') {
          setFieldError(remarkField, 'Admin remark is required when rejecting a request.');
          valid = false;
          if (!firstInvalid) firstInvalid = remarkField;
        }
      }

      if (!valid) {
        e.preventDefault();
        if (firstInvalid) firstInvalid.focus();
      }
    });
  });

  /* -----------------------------------------------------------------------
   * 5. Equipment Loan Live Duration Summary (student/rent_equipment.php)
   * ----------------------------------------------------------------------- */
  const rentalForm = document.querySelector('[data-rental-calculator]');
  if (rentalForm) {
    const qtyInput = rentalForm.querySelector('#loanQuantity');
    const startInput = rentalForm.querySelector('#startDate');
    const endInput = rentalForm.querySelector('#endDate');
    const summaryEl = document.querySelector('#rentalSummary');
    const daysEl = document.querySelector('#estimatedDays');

    const updateSummary = () => {
      const qty = Math.max(1, parseInt(qtyInput.value || '1', 10) || 1);
      let days = 1;

      if (startInput.value && endInput.value) {
        const s = new Date(startInput.value + 'T00:00:00');
        const e = new Date(endInput.value + 'T00:00:00');
        const diffDays = Math.round((e - s) / (1000 * 60 * 60 * 24)) + 1;
        days = diffDays >= 1 ? diffDays : 0;
      }

      if (startInput.value) {
        endInput.min = startInput.value;
      }

      if (days <= 0) {
        if (summaryEl) summaryEl.textContent = 'Invalid dates';
        if (daysEl) daysEl.textContent = 'Return date must be on or after pickup date';
        return;
      }

      if (summaryEl) summaryEl.textContent = 'Free';
      if (daysEl) daysEl.textContent = `${days} day${days > 1 ? 's' : ''} • ${qty} unit${qty > 1 ? 's' : ''} (Free for campus students)`;
    };

    [qtyInput, startInput, endInput].forEach((el) => {
      if (el) {
        el.addEventListener('input', updateSummary);
        el.addEventListener('change', updateSummary);
      }
    });
    updateSummary();
  }

  /* -----------------------------------------------------------------------
   * 6. Interactive Court Time-Slot Picker (reserve_court.php)
   * ----------------------------------------------------------------------- */
  const slotPicker = document.querySelector('[data-slot-picker]');
  if (slotPicker) {
    const startHidden = document.querySelector('#selectedStartTime');
    const endHidden = document.querySelector('#selectedEndTime');
    const summaryLabel = document.querySelector('#selectedSlotLabel');

    slotPicker.querySelectorAll('.slot-btn.slot-available, .slot-btn.slot-selected').forEach((btn) => {
      btn.addEventListener('click', () => {
        slotPicker.querySelectorAll('.slot-btn.slot-selected').forEach((activeBtn) => {
          activeBtn.classList.remove('slot-selected');
          activeBtn.classList.add('slot-available');
        });
        btn.classList.remove('slot-available');
        btn.classList.add('slot-selected');

        if (startHidden) startHidden.value = btn.getAttribute('data-start') || '';
        if (endHidden) endHidden.value = btn.getAttribute('data-end') || '';
        if (summaryLabel) summaryLabel.textContent = btn.getAttribute('data-label') || '';
      });
    });
  }

  /* -----------------------------------------------------------------------
   * 7. Modal Controls (Admin Users / Return Condition)
   * ----------------------------------------------------------------------- */
  document.querySelectorAll('[data-modal-open]').forEach((trigger) => {
    trigger.addEventListener('click', () => {
      const id = trigger.getAttribute('data-modal-open');
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('open');
    });
  });

  document.querySelectorAll('[data-modal-close]').forEach((closer) => {
    closer.addEventListener('click', () => {
      const modal = closer.closest('.modal-backdrop');
      if (modal) modal.classList.remove('open');
    });
  });

  document.querySelectorAll('.modal-backdrop').forEach((backdrop) => {
    backdrop.addEventListener('click', (e) => {
      if (e.target === backdrop) backdrop.classList.remove('open');
    });
  });

  /* -----------------------------------------------------------------------
   * 8. Logout Warning Notification Modal
   * ----------------------------------------------------------------------- */
  const logoutLinks = document.querySelectorAll('[data-logout-confirm], a[href$="logout.php"]');
  if (logoutLinks.length > 0) {
    let pendingLogoutUrl = '';
    const logoutModal = document.createElement('div');
    logoutModal.id = 'logoutWarningModal';
    logoutModal.className = 'modal-backdrop';
    logoutModal.setAttribute('role', 'alertdialog');
    logoutModal.setAttribute('aria-modal', 'true');
    logoutModal.setAttribute('aria-labelledby', 'logoutModalTitle');
    logoutModal.innerHTML = `
      <div class="modal-box logout-modal-box">
        <div class="modal-body text-center">
          <div class="logout-warning-icon" aria-hidden="true">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
              <line x1="12" y1="9" x2="12" y2="13"></line>
              <line x1="12" y1="17" x2="12.01" y2="17"></line>
            </svg>
          </div>
          <h3 id="logoutModalTitle" class="logout-modal-title">Log out of SportRent?</h3>
          <p class="logout-modal-text">
            Warning: You are about to end your current session. Any unsaved form changes will be lost and you will need to sign in again.
          </p>
          <div class="btn-group" style="justify-content: center; margin-top: 1.35rem;">
            <button type="button" class="btn btn-outline" id="logoutCancelBtn">Cancel</button>
            <a href="#" class="btn btn-danger" id="logoutConfirmBtn">Yes, Log Out</a>
          </div>
        </div>
      </div>
    `;
    document.body.appendChild(logoutModal);

    const cancelBtn = logoutModal.querySelector('#logoutCancelBtn');
    const confirmBtn = logoutModal.querySelector('#logoutConfirmBtn');

    const closeLogoutModal = () => {
      logoutModal.classList.remove('open');
      pendingLogoutUrl = '';
    };

    logoutLinks.forEach((link) => {
      link.addEventListener('click', (e) => {
        e.preventDefault();
        const dd = link.closest('[data-topbar-dropdown]');
        if (dd) dd.classList.remove('open');
        pendingLogoutUrl = link.getAttribute('href') || 'logout.php';
        confirmBtn.setAttribute('href', pendingLogoutUrl);
        logoutModal.classList.add('open');
        cancelBtn.focus();
      });
    });

    cancelBtn.addEventListener('click', closeLogoutModal);
    logoutModal.addEventListener('click', (e) => {
      if (e.target === logoutModal) closeLogoutModal();
    });
    document.addEventListener('keydown', (e) => {
      if (e.key === 'Escape' && logoutModal.classList.contains('open')) {
        closeLogoutModal();
      }
    });
  }
});
