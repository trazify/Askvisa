document.addEventListener('DOMContentLoaded', () => {
  let currentStep = 1;
  const isHongKong = !!document.querySelector('input[name="is_hong_kong"]');
  const totalSteps = isHongKong ? 6 : 5;
  const form = document.getElementById('manualVisaForm');
  const errBox = document.getElementById('formErrors');

  // ── Passport file preview / label update ─────────────────────────────────
  const passportInput = document.getElementById('passport_image');
  passportInput?.addEventListener('change', function () {
    const fileLabel = document.getElementById('passportUploadText');
    const previewDiv = document.getElementById('passportPreview');
    const wrap = document.getElementById('passportUploadWrap');
    
    if (this.files && this.files[0]) {
      const file = this.files[0];
      if (fileLabel) {
        fileLabel.innerHTML = `<strong>Selected:</strong> ${file.name}<br><small style="opacity:.6;">${(file.size / 1024 / 1024).toFixed(2)} MB</small>`;
      }
      
      // If it's an image, show preview
      if (file.type.startsWith('image/') && previewDiv) {
        const reader = new FileReader();
        reader.onload = function (e) {
          previewDiv.innerHTML = `<img src="${e.target.result}" style="max-width:100%; max-height:180px; border-radius:6px; border:1px solid #e5e7eb; box-shadow:0 4px 6px -1px rgba(0,0,0,0.1);" />`;
          previewDiv.style.display = 'block';
        };
        reader.readAsDataURL(file);
      } else if (previewDiv) {
        // For PDF or other files
        previewDiv.innerHTML = `<div style="display:inline-flex; align-items:center; gap:8px; padding:10px 16px; background:#f3f4f6; border-radius:6px; border:1px solid #e5e7eb; font-size:.86rem; color:var(--text-main);">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="width:20px;height:20px;color:#ef4444;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
          PDF Document Selected
        </div>`;
        previewDiv.style.display = 'block';
      }
      
      // Remove any error state on change
      wrap?.classList.remove('input-error');
      wrap?.querySelectorAll('.error-msg').forEach(el => el.remove());
    } else {
      if (fileLabel) {
        fileLabel.innerHTML = `Click to upload or drag &amp; drop<br><small style="opacity:.6;">JPG, PNG or PDF — max 5 MB</small>`;
      }
      if (previewDiv) {
        previewDiv.innerHTML = '';
        previewDiv.style.display = 'none';
      }
    }
  });

  // ── Step navigation ──────────────────────────────────────────────────────
  function navigateStep(direction) {
    if (direction === 1 && !validateCurrentStep()) return;
    currentStep = Math.min(totalSteps, Math.max(1, currentStep + direction));

    for (let s = 1; s <= totalSteps; s++) {
      const stepView = document.getElementById('formStep' + s);
      const indicator = document.getElementById('stepIndicator' + s);
      if (!stepView || !indicator) continue;
      const circle = indicator.querySelector('.step-circle');

      if (s === currentStep) {
        stepView.classList.add('active');
        indicator.classList.add('active');
        indicator.classList.remove('completed');
        if (circle) circle.textContent = s;
      } else {
        stepView.classList.remove('active');
        if (s < currentStep) {
          indicator.classList.add('completed');
          indicator.classList.remove('active');
          if (circle) circle.textContent = '✓';
        } else {
          indicator.classList.remove('completed', 'active');
          if (circle) circle.textContent = s;
        }
      }
    }

    const btnPrev = document.getElementById('btnPrev');
    const btnNext = document.getElementById('btnNext');
    const btnPay  = document.getElementById('btnPay');

    if (btnPrev) btnPrev.style.display = (currentStep === 1) ? 'none' : 'inline-flex';

    if (currentStep === totalSteps) {
      if (btnNext) btnNext.style.display = 'none';
      if (btnPay)  btnPay.style.display  = 'inline-flex';
      populateReview();
    } else {
      if (btnNext) btnNext.style.display = 'inline-flex';
      if (btnPay)  btnPay.style.display  = 'none';
    }

    document.querySelector('.stepper')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  }

  document.getElementById('btnPrev')?.addEventListener('click', () => navigateStep(-1));
  document.getElementById('btnNext')?.addEventListener('click', () => navigateStep(1));

  // ── Duration auto-calc ───────────────────────────────────────────────────
  const arrivalInput   = document.getElementById('arrival_date');
  const departureInput = document.getElementById('departure_date');
  const durationInput  = document.getElementById('duration_of_stay');

  function calcDuration() {
    if (!arrivalInput?.value || !departureInput?.value) return;
    const a = new Date(arrivalInput.value);
    const d = new Date(departureInput.value);
    a.setHours(0,0,0,0); d.setHours(0,0,0,0);
    durationInput.value = d > a ? Math.ceil((d - a) / 86400000) : '';
  }
  arrivalInput?.addEventListener('change', calcDuration);
  departureInput?.addEventListener('change', calcDuration);

  // ── Visa refusal toggle ─────────────────────────────────────────────────
  document.getElementById('prev_visa_refusal')?.addEventListener('change', function () {
    const wrap = document.getElementById('refusalDetailsWrap');
    if (wrap) wrap.style.display = this.value === 'Yes' ? 'block' : 'none';
  });

  // ── Hong Kong PAR conditional toggles ───────────────────────────────────
  function hkToggle(triggerId, wrapId, showVal) {
    document.getElementById(triggerId)?.addEventListener('change', function () {
      const wrap = document.getElementById(wrapId);
      if (wrap) wrap.style.display = this.value === showVal ? '' : 'none';
    });
  }
  hkToggle('hk_alias_on_passport',     'hkAliasSurnameWrap',    'Yes');
  hkToggle('hk_prev_name_used',        'hkPrevNameWrap',        'Yes');
  hkToggle('hk_visited_hk_3years',     'hkPrevVisitWrap',       'Yes');
  hkToggle('hk_visited_foreign_3years','hkForeignTravelWrap',   'Yes');
  hkToggle('hk_local_contact',         'hkLocalContactWrap',    'Yes');
  hkToggle('hk_bg_arrested',           'hkConvictedWrap',       'Yes');

  // ── Step validation ──────────────────────────────────────────────────────
  function validateCurrentStep() {
    clearErrors();
    let valid = true;
    const stepContainer = document.getElementById('formStep' + currentStep);
    if (!stepContainer) return true;

    stepContainer.querySelectorAll('[required]').forEach(input => {
      if (!input.value.trim()) {
        markError(input, 'This field is required.');
        valid = false;
      } else if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(input.value)) {
        markError(input, 'Please enter a valid email.');
        valid = false;
      }
    });

    // Step 2: travel date checks
    if (currentStep === 2 && arrivalInput && departureInput) {
      const a = new Date(arrivalInput.value); a.setHours(0,0,0,0);
      const d = new Date(departureInput.value); d.setHours(0,0,0,0);
      const today = new Date(); today.setHours(0,0,0,0);
      if (arrivalInput.value && a < today) { markError(arrivalInput,'Arrival cannot be in the past.'); valid=false; }
      if (arrivalInput.value && departureInput.value && d <= a) { markError(departureInput,'Departure must be after arrival.'); valid=false; }
    }

    // Step 3: passport expiry after issue + HK passport upload check
    if (currentStep === 3) {
      const issueEl  = document.getElementById('passport_issue');
      const expiryEl = document.getElementById('passport_expiry');
      if (issueEl?.value && expiryEl?.value && new Date(expiryEl.value) <= new Date(issueEl.value)) {
        markError(expiryEl, 'Expiry must be after the issue date.'); valid = false;
      }

      if (isHongKong) {
        const fileInput = document.getElementById('passport_image');
        if (fileInput && fileInput.files.length === 0) {
          const wrap = document.getElementById('passportUploadWrap');
          if (wrap) {
            wrap.classList.add('input-error');
            // Remove existing error if any
            wrap.querySelectorAll('.error-msg').forEach(el => el.remove());
            const err = document.createElement('span');
            err.className = 'error-msg';
            err.textContent = 'Passport image scan is mandatory for Hong Kong PAR.';
            wrap.appendChild(err);
          }
          valid = false;
        }
      }
    }

    return valid;
  }

  function markError(input, msg) {
    input.classList.add('input-error');
    const err = document.createElement('span');
    err.className = 'error-msg';
    err.textContent = msg;
    input.parentNode.appendChild(err);
  }

  function clearErrors() {
    document.querySelectorAll('.input-error').forEach(el => el.classList.remove('input-error'));
    document.querySelectorAll('.error-msg').forEach(el => el.remove());
    if (errBox) { errBox.style.display = 'none'; errBox.innerHTML = ''; }
  }

  // ── Review summary ───────────────────────────────────────────────────────
  function populateReview() {
    const g = id => document.getElementById(id)?.value?.trim() || '';
    const visaSelect  = document.getElementById('visa_type_id');
    const selectedOpt = visaSelect?.options[visaSelect.selectedIndex];
    const price    = selectedOpt?.dataset.price || '';
    const currency = selectedOpt?.dataset.currency || '';
    const visaText = selectedOpt?.textContent?.trim() || '—';
    const purposeEl = document.getElementById('purpose_of_visit');

    const fname = g('first_name');
    const lname = g('last_name');
    const fullName = [fname, lname].filter(Boolean).join(' ') || '—';

    set('rv_name', fullName);
    set('rv_dob', g('dob') || '—');
    set('rv_nationality', g('nationality') || '—');
    set('rv_passport', g('passport_number') || '—');
    set('rv_expiry', g('passport_expiry') || '—');
    set('rv_email', g('email') || '—');
    set('rv_phone', g('phone') || '—');
    set('rv_visa', visaText);
    set('rv_purpose', purposeEl?.options[purposeEl.selectedIndex]?.textContent?.trim() || '—');
    set('rv_travel', [g('arrival_date'), g('departure_date')].filter(Boolean).join(' → ') || '—');
    const hotel = [g('hotel_name'), g('hotel_city')].filter(Boolean).join(', ');
    set('rv_hotel', hotel || '—');
    set('rv_amount', price ? `${currency} ${parseFloat(price).toLocaleString('en-IN', {minimumFractionDigits:2})}` : '—');
  }

  function set(id, val) {
    const el = document.getElementById(id);
    if (el) el.textContent = val;
  }

  // ── Razorpay pay & submit ────────────────────────────────────────────────
  document.getElementById('btnPay')?.addEventListener('click', async function () {
    if (!validateCurrentStep()) return;
    const btn = this;
    setLoading(btn, 'Initiating payment…');

    try {
      const fd = new FormData();
      fd.append('action', 'create_razorpay');
      fd.append('visa_type_id', document.getElementById('visa_type_id')?.value || '');
      fd.append('email', document.getElementById('email')?.value || '');

      const res  = await fetch(location.href, { method:'POST', body:fd });
      const data = await res.json();

      if (!data.success) { showError(data.message || 'Could not initiate payment.'); resetBtn(btn); return; }

      // Localhost test bypass
      if (location.hostname === 'localhost' || location.hostname === '127.0.0.1') {
        const fakePaymentId = 'pay_mock_' + Math.random().toString(36).substring(2, 9);
        setLoading(btn, 'Saving application (Bypassing Razorpay)…');

        const submitData = new FormData(form);
        submitData.set('action', 'verify_and_save');
        submitData.append('razorpay_payment_id', fakePaymentId);
        submitData.append('razorpay_order_id',   data.razorpay_order_id);
        submitData.append('bypass_payment', '1');
        submitData.append('visa_type_id', document.getElementById('visa_type_id')?.value || '');
        
        // Combine first+last into full_name for legacy field_map
        const fn = document.getElementById('first_name')?.value?.trim() || '';
        const ln = document.getElementById('last_name')?.value?.trim() || '';
        submitData.append('full_name', [fn, ln].filter(Boolean).join(' '));

        const saveRes  = await fetch(location.href, { method:'POST', body:submitData });
        const saveData = await saveRes.json();

        if (saveData.success) {
          if (isHongKong) {
            const fileInput = document.getElementById('passport_image');
            if (fileInput && fileInput.files.length > 0) {
              setLoading(btn, 'Uploading passport scan…');
              const fileFd = new FormData();
              fileFd.append('action', 'upload_passport');
              fileFd.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
              fileFd.append('order_id', saveData.order_id);
              fileFd.append('applicant_id', saveData.applicant_id);
              fileFd.append('passport_image', fileInput.files[0]);

              try {
                const uploadRes = await fetch(location.href, { method: 'POST', body: fileFd });
                const uploadData = await uploadRes.json();
                if (!uploadData.success) {
                  showError('Application saved, but passport upload failed: ' + (uploadData.message || 'Please upload it later.'));
                  resetBtn(btn);
                  return;
                }
              } catch (uploadErr) {
                console.error(uploadErr);
                showError('Application saved, but passport upload encountered a network error.');
                resetBtn(btn);
                return;
              }
            }
          }
          window.location.href = 'order-detail.php?id=' + saveData.order_id + '&manual_success=1';
          return;
        } else {
          showError('Mock payment saving failed: ' + (saveData.message || 'Check server logs.'));
          resetBtn(btn);
          return;
        }
      }

      const rzp = new Razorpay({
        key:         data.key,
        amount:      Math.round(data.amount * 100),
        currency:    data.currency,
        name:        'AskVisa B2B',
        description: `Visa — ${data.country_name}`,
        order_id:    data.razorpay_order_id,
        prefill:     { email: data.customer_email || '' },
        theme:       { color: '#dc2626' },

        handler: async function (response) {
          setLoading(btn, 'Saving application…');

          const submitData = new FormData(form);
          submitData.set('action', 'verify_and_save');
          submitData.append('razorpay_payment_id', response.razorpay_payment_id);
          submitData.append('razorpay_order_id',   response.razorpay_order_id);
          submitData.append('razorpay_signature',  response.razorpay_signature);
          // Combine first+last into full_name for legacy field_map
          const fn = document.getElementById('first_name')?.value?.trim() || '';
          const ln = document.getElementById('last_name')?.value?.trim() || '';
          submitData.append('full_name', [fn, ln].filter(Boolean).join(' '));

          const saveRes  = await fetch(location.href, { method:'POST', body:submitData });
          const saveData = await saveRes.json();

          if (saveData.success) {
            if (isHongKong) {
              const fileInput = document.getElementById('passport_image');
              if (fileInput && fileInput.files.length > 0) {
                setLoading(btn, 'Uploading passport scan…');
                const fileFd = new FormData();
                fileFd.append('action', 'upload_passport');
                fileFd.append('csrf_token', document.querySelector('input[name="csrf_token"]').value);
                fileFd.append('order_id', saveData.order_id);
                fileFd.append('applicant_id', saveData.applicant_id);
                fileFd.append('passport_image', fileInput.files[0]);

                try {
                  const uploadRes = await fetch(location.href, { method: 'POST', body: fileFd });
                  const uploadData = await uploadRes.json();
                  if (!uploadData.success) {
                    showError('Application saved, but passport upload failed: ' + (uploadData.message || 'Please upload it later.'));
                    resetBtn(btn);
                    return;
                  }
                } catch (uploadErr) {
                  console.error(uploadErr);
                  showError('Application saved, but passport upload encountered a network error.');
                  resetBtn(btn);
                  return;
                }
              }
            }
            window.location.href = 'order-detail.php?id=' + saveData.order_id + '&manual_success=1';
          } else {
            showError('Payment received but saving failed: ' + (saveData.message || 'Contact support.'));
            resetBtn(btn);
          }
        },

        modal: { ondismiss: () => resetBtn(btn) }
      });

      rzp.on('payment.failed', r => { showError('Payment failed: ' + (r.error.description || 'Unknown error')); resetBtn(btn); });
      rzp.open();

    } catch (err) {
      console.error(err);
      showError('An unexpected error occurred.');
      resetBtn(btn);
    }
  });

  function setLoading(btn, msg) {
    btn.disabled = true;
    btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width:15px;height:15px;animation:spin 1s linear infinite;margin-right:6px;flex-shrink:0;"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg> ${msg}`;
  }

  function resetBtn(btn) {
    btn.disabled = false;
    btn.innerHTML = `<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="width:15px;height:15px;margin-right:6px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg> Pay &amp; Submit Application`;
  }

  function showError(msg) {
    if (!errBox) return;
    errBox.innerHTML = msg;
    errBox.style.display = 'block';
    errBox.scrollIntoView({ behavior:'smooth', block:'center' });
  }
});
