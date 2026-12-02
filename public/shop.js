const rupiah = amount => new Intl.NumberFormat('id-ID', {style:'currency', currency:'IDR', maximumFractionDigits:0}).format(amount);
try {
    const state = JSON.parse(sessionStorage.getItem('biuble-live-state') || 'null');
    sessionStorage.removeItem('biuble-live-state');
    if (state?.url === location.href) {
        document.querySelectorAll('details').forEach((d,i) => { if (state.open[i] !== undefined) d.open = state.open[i]; });
        requestAnimationFrame(() => window.scrollTo(0, state.scroll));
    }
} catch { /* Navigation remains usable without session storage. */ }
const whatsappOpen = document.querySelector('[data-whatsapp-open]');
if (whatsappOpen) {
    const dialog = document.getElementById(whatsappOpen.getAttribute('aria-controls'));
    whatsappOpen.hidden = false;
    whatsappOpen.addEventListener('click', () => dialog.showModal());
}
for (const form of document.querySelectorAll('.fee-form')) {
    function updateFee() {
        const base = Number(form.querySelector('[name=amount]')?.value || form.dataset.base || 0);
        const method = form.querySelector('[name=method]').value;
        let fee = 0;
        if (form.dataset.fees) {
            fee = Number(JSON.parse(form.dataset.fees)[method] || 0);
        } else if (form.dataset.channelFees) {
            const row = JSON.parse(form.dataset.channelFees)[method];
            if (row?.enabled) fee = row.topup_type === 'percent' ? Math.round(base * Math.round(Number(row.topup_value) * 100) / 10000) : Math.round(Number(row.topup_value));
        }
        form.querySelector('[data-fee]').textContent = rupiah(fee);
        form.querySelector('[data-total]').textContent = rupiah(base + fee);
        form.querySelector('[name=expected_total]').value = base + fee;
        const proof = form.querySelector('[name=proof]');
        if (proof) proof.required = method === 'manual';
        for (const field of form.querySelectorAll('.manual-only')) field.hidden = method !== 'manual';
    }
    form.addEventListener('input', updateFee);
    form.addEventListener('change', updateFee);
    updateFee();
}
const paymentLogoFiles = {
    "QRIS": "qris.webp",
    "VIRTUAL_ACCOUNT_BCA": "virtual_account_bca.svg",
    "VIRTUAL_ACCOUNT_BANK_MANDIRI": "virtual_account_bank_mandiri.svg",
    "VIRTUAL_ACCOUNT_BNI": "virtual_account_bni.svg",
    "EMONEY_DANA": "emoney_dana.webp",
    "VIRTUAL_ACCOUNT_BRI": "virtual_account_bri.svg",
    "VIRTUAL_ACCOUNT_BANK_PERMATA": "virtual_account_bank_permata.svg",
    "VIRTUAL_ACCOUNT_BANK_CIMB": "virtual_account_bank_cimb.svg",
    "VIRTUAL_ACCOUNT_BANK_DANAMON": "virtual_account_bank_danamon.svg",
    "VIRTUAL_ACCOUNT_BANK_SYARIAH_MANDIRI": "virtual_account_bank_syariah_mandiri.svg",
    "VIRTUAL_ACCOUNT_DOKU": "virtual_account_doku.svg",
    "VIRTUAL_ACCOUNT_MAYBANK": "virtual_account_maybank.svg",
    "VIRTUAL_ACCOUNT_BTN": "virtual_account_btn.svg",
    "EMONEY_SHOPEEPAY": "emoney_shopeepay.svg",
    "EMONEY_OVO": "emoney_ovo.svg",
    "EMONEY_LINKAJA": "emoney_linkaja.svg",
    "EMONEY_DOKU": "emoney_doku.webp",
    "ONLINE_TO_OFFLINE_ALFA": "online_to_offline_alfa.webp",
    "CREDIT_CARD": "credit_card.svg",
    "ONLINE_TO_OFFLINE_INDOMARET": "online_to_offline_indomaret.avif",
    "VIRTUAL_ACCOUNT_BNC": "virtual_account_bnc.webp"
};
const paymentAssetBase = new URL('payments/', document.currentScript.src);
const biublePaymentLogo = new URL('design/assets/biuble-logo-transparent.png', document.currentScript.src);
for (const select of document.querySelectorAll('.fee-form select[name=method]')) {
    const form = select.closest('form');
    const originalLabel = select.closest('label');
    if (originalLabel) {
        const field = document.createElement('div'); field.className = originalLabel.className;
        originalLabel.replaceWith(field); field.append(...originalLabel.childNodes);
    }
    const picker = document.createElement('div'); picker.className = 'payment-picker';
    const trigger = document.createElement('button'); trigger.type = 'button'; trigger.className = 'payment-picker-trigger';
    trigger.setAttribute('aria-expanded','false'); trigger.setAttribute('aria-haspopup','listbox');
    const menu = document.createElement('div'); menu.className = 'payment-picker-menu'; menu.hidden = true;
    const search = document.createElement('input'); search.type = 'search'; search.placeholder = 'Cari bank, dompet digital, atau gerai…'; search.setAttribute('aria-label','Cari metode pembayaran');
    const list = document.createElement('div'); list.setAttribute('role','listbox'); list.setAttribute('aria-label','Metode pembayaran');
    list.id = `payment-options-${document.querySelectorAll('.payment-picker').length}`; trigger.setAttribute('aria-controls',list.id);
    const empty = document.createElement('p'); empty.textContent = 'Metode tidak ditemukan.'; empty.hidden = true;
    const entries = [...select.options].map(option => {
        const button = document.createElement('button'); button.type = 'button'; button.className = 'payment-picker-option'; button.setAttribute('role','option');
        const icon = document.createElement('span'); icon.className = 'payment-method-icon'; icon.setAttribute('aria-hidden','true');
        const image = document.createElement('img'); image.alt = ''; image.decoding = 'async';
        image.src = option.value === 'wallet' ? biublePaymentLogo.href : new URL(paymentLogoFiles[option.value] || 'manual.svg', paymentAssetBase).href;
        image.addEventListener('error', () => { image.hidden = true; icon.textContent = option.value === 'wallet' ? 'Biuble' : 'Bayar'; }, {once:true});
        icon.append(image);
        const copy = document.createElement('span'); const name = document.createElement('strong'); name.textContent = option.textContent.replace(' via DOKU','');
        const detail = document.createElement('small'); copy.append(name,detail); button.append(icon,copy); list.append(button);
        button.addEventListener('click', () => { select.value = option.value; select.dispatchEvent(new Event('change',{bubbles:true})); close(); trigger.focus(); });
        return {option,button,detail,name,icon};
    });
    function close() { menu.hidden = true; trigger.setAttribute('aria-expanded','false'); }
    function refresh() {
        const base = Number(form.querySelector('[name=amount]')?.value || form.dataset.base || 0);
        const fees = JSON.parse(form.dataset.fees || 'null'); const rules = JSON.parse(form.dataset.channelFees || '{}');
        for (const item of entries) {
            const rule = rules[item.option.value];
            const fee = fees ? Number(fees[item.option.value] || 0) : rule?.enabled ? (rule.topup_type === 'percent' ? Math.round(base * Math.round(Number(rule.topup_value)*100)/10000) : Math.round(Number(rule.topup_value))) : 0;
            item.detail.textContent = fee ? `Biaya admin ${rupiah(fee)} · Total ${rupiah(base+fee)}` : 'Tanpa biaya admin';
            item.button.setAttribute('aria-selected',String(item.option.selected));
            item.button.disabled = item.option.disabled;
            item.button.hidden = !item.name.textContent.toLowerCase().includes(search.value.toLowerCase());
        }
        const selected = entries.find(item=>item.option.selected);
        trigger.replaceChildren(); if (selected) { trigger.append(selected.icon.cloneNode(true)); trigger.setAttribute('aria-label',`Metode pembayaran: ${selected.name.textContent}. ${selected.detail.textContent}`); const text = document.createElement('span'); const title = document.createElement('strong'); title.textContent=selected.name.textContent; const sub=document.createElement('small'); sub.textContent=selected.detail.textContent; text.append(title,sub); trigger.append(text); }
        const arrow=document.createElement('span'); arrow.textContent='⌄'; arrow.setAttribute('aria-hidden','true'); trigger.append(arrow);
        empty.hidden = entries.some(item=>!item.button.hidden);
    }
    trigger.addEventListener('click',()=>{menu.hidden=!menu.hidden; trigger.setAttribute('aria-expanded',String(!menu.hidden)); if(!menu.hidden){ search.value='';refresh();search.focus(); }});
    picker.addEventListener('keydown',event=>{
        if(event.key==='Escape'){close();trigger.focus();}
        if(['ArrowDown','ArrowUp','Home','End'].includes(event.key)&&!menu.hidden){
            event.preventDefault();const options=entries.filter(e=>!e.button.hidden&&!e.button.disabled).map(e=>e.button);const index=options.indexOf(document.activeElement);
            options[event.key==='Home'?0:event.key==='End'?options.length-1:event.key==='ArrowDown'?(index+1)%options.length:(index<=0?options.length:index)-1]?.focus();
        }
    });
    search.addEventListener('input',refresh); form.addEventListener('input',refresh); form.addEventListener('change',refresh);
    document.addEventListener('click',event=>{if(!event.composedPath().includes(picker))close();});
    menu.append(search,list,empty);picker.append(trigger,menu);select.after(picker);select.hidden=true;refresh();
}
document.querySelector('[data-channel-search]')?.addEventListener('input',event=>{
    document.querySelectorAll('[data-channel-name]').forEach(card=>{card.hidden=!card.dataset.channelName.toLowerCase().includes(event.target.value.toLowerCase());});
});
for (const form of document.querySelectorAll('.withdraw-form')) {
    function updateWithdrawal() {
        const amount = ['topup','cancellation','refund'].reduce((sum,key) => sum + Number(form.elements[key].value || 0), 0);
        const fee = Number(form.elements.refund.value || 0) > 0 ? Number(form.dataset.fee) : 0;
        form.querySelector('[data-fee]').textContent = rupiah(fee);
        form.querySelector('[data-net]').textContent = rupiah(Math.max(0, amount-fee));
        form.querySelector('[name=expected_fee]').value = fee;
    }
    form.addEventListener('input', updateWithdrawal);
    updateWithdrawal();
}
const confirmation = document.querySelector('[data-confirm-dialog]');
if (confirmation) {
    let pending = null;
    let confirmedForm = null;

    document.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || !form.matches('form[data-confirm]') || form === confirmedForm) return;
        event.preventDefault();
        if (confirmation.open || pending) return;
        const submitter = event.submitter;
        confirmation.querySelector('#confirm-title').textContent = submitter?.dataset.confirmTitle || form.dataset.confirmTitle || 'Konfirmasi tindakan';
        confirmation.querySelector('#confirm-copy').textContent = submitter?.dataset.confirm || form.dataset.confirm;
        confirmation.querySelector('[data-confirm-accept]').textContent = submitter?.dataset.confirmLabel || form.dataset.confirmLabel || 'Lanjutkan';
        pending = {form, submitter};
        confirmation.returnValue = 'cancel';
        confirmation.showModal();
    });

    confirmation.addEventListener('close', () => {
        if (!pending) return;
        const {form, submitter} = pending;
        pending = null;
        if (confirmation.returnValue !== 'accept') return;
        confirmedForm = form;
        try {
            form.requestSubmit(submitter ?? undefined);
        } finally {
            confirmedForm = null;
        }
    });
}

const stockSelectors = [...document.querySelectorAll('[data-stock-select]')];
for (const selector of stockSelectors) {
    const search = selector.querySelector('[data-stock-search]');
    const options = [...selector.querySelectorAll('[data-stock-option]')];
    search.hidden = !options.length;
    search.addEventListener('input', () => {
        const terms = search.value.trim().toLocaleLowerCase('id').split(/\s+/);
        for (const option of options) {
            const label = option.textContent.toLocaleLowerCase('id');
            option.hidden = !terms.every(term => label.includes(term));
        }
        selector.querySelector('[data-stock-empty]').hidden = options.some(option => !option.hidden);
    });
    selector.addEventListener('toggle', () => {
        if (!selector.open) return;
        for (const other of stockSelectors) if (other !== selector) other.open = false;
        if (!search.hidden && !selector.classList.contains('stock-select-inline')) search.focus();
    });
    selector.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !selector.open) return;
        event.preventDefault();
        selector.open = false;
        selector.querySelector('summary').focus();
    });
}
if (stockSelectors.length) {
    document.addEventListener('click', event => {
        for (const selector of stockSelectors) {
            if (!selector.classList.contains('stock-select-inline') && !selector.contains(event.target)) selector.open = false;
        }
    });
}

const stockAccessDialog = document.querySelector('[data-stock-access-dialog]');
if (stockAccessDialog) {
    const title = stockAccessDialog.querySelector('#stock-access-title');
    const status = stockAccessDialog.querySelector('[data-stock-access-status]');
    const content = stockAccessDialog.querySelector('[data-stock-access-content]');
    let activeRequest;

    stockAccessDialog.querySelector('[data-stock-access-close]').addEventListener('click', () => stockAccessDialog.close());
    stockAccessDialog.addEventListener('close', () => {
        activeRequest?.abort();
        content.textContent = '';
        content.hidden = true;
    });
    for (const button of document.querySelectorAll('[data-stock-access]')) {
        button.addEventListener('click', async () => {
            const request = new AbortController();
            activeRequest = request;
            title.textContent = button.dataset.accountLabel;
            content.textContent = '';
            content.hidden = true;
            status.hidden = false;
            status.textContent = 'Memuat detail akses…';
            stockAccessDialog.showModal();
            try {
                const response = await fetch(button.dataset.stockAccess, {
                    headers: {Accept: 'application/json'}, cache: 'no-store', signal: request.signal,
                });
                if (!response.ok) throw new Error('Detail akses tidak tersedia');
                const {access, profiles = []} = await response.json();
                if (!stockAccessDialog.open || activeRequest !== request) return;
                content.textContent = (access ?? '') + (profiles.length ? '\n\n' + profiles.map(profile => profile.label + (profile.pin ? ' | PIN: ' + profile.pin : '')).join('\n') : '');
                content.hidden = !access;
                status.hidden = Boolean(access);
                status.textContent = access ? '' : 'Belum ada detail akses untuk akun ini.';
            } catch {
                if (stockAccessDialog.open && !request.signal.aborted && activeRequest === request) {
                    status.textContent = 'Detail akses belum bisa dimuat. Tutup dialog lalu coba lagi.';
                }
            }
        });
    }
}



const updateSurface = document.querySelector('[data-updates-url]');
if (updateSurface) {
    let editing = false;
    let checkingUpdates = false;
    updateSurface.addEventListener('input', () => { editing = true; });
    updateSurface.addEventListener('change', () => { editing = true; });
    async function checkUpdates() {
        if (document.hidden || checkingUpdates) return;
        checkingUpdates = true;
        try {
            if (!document.body.dataset.accountReadonly && updateSurface.dataset.paymentSync) {
                await fetch(updateSurface.dataset.paymentSync, {method:'POST', headers:{Accept:'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}, cache:'no-store'});
            }
            const response = await fetch(updateSurface.dataset.updatesUrl, { headers: {Accept:'application/json'} });
            if (!response.ok) return;
            const data = await response.json();
            if (data.badges) updateBadges(data.badges);
            if (data.version !== updateSurface.dataset.updatesVersion) {
                if (editing) {
                    document.querySelector('#updates-notice').hidden = false;
                } else {
                    sessionStorage.setItem('biuble-live-state', JSON.stringify({url:location.href, scroll:window.scrollY, open:[...document.querySelectorAll('details')].map(d=>d.open)}));
                    window.location.reload();
                }
            }
        } catch {
            // The persisted transaction remains available after connectivity returns.
        } finally { checkingUpdates = false; }
    }
    setInterval(checkUpdates, 8000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) checkUpdates(); });
    checkUpdates();
}

for (const button of document.querySelectorAll('[data-quantity-step]')) {
    button.addEventListener('click', () => {
        const input = button.closest('.quantity-control').querySelector('input');
        input.value = Math.min(Number(input.max), Math.max(Number(input.min), Number(input.value || 1) + Number(button.dataset.quantityStep)));
        input.dispatchEvent(new Event('input', { bubbles: true }));
    });
}

// Animate only the disclosure height and the glyph, keeping the button stationary.
for (const card of document.querySelectorAll('.variant-disclosure')) {
    const summary = card.querySelector('summary');
    const panel = card.querySelector('.variant-expand');
    let expanded = card.open;
    let animation = null;
    card.classList.add('is-enhanced');
    summary.setAttribute('aria-expanded', String(expanded));
    panel.inert = !expanded;
    summary.addEventListener('click', event => {
        event.preventDefault();
        const from = card.getBoundingClientRect().height;
        animation?.cancel();
        expanded = !expanded;
        card.classList.toggle('is-expanded', expanded);
        summary.setAttribute('aria-expanded', String(expanded));
        panel.inert = !expanded;
        card.open = true;
        const style = getComputedStyle(card);
        const border = parseFloat(style.borderTopWidth) + parseFloat(style.borderBottomWidth);
        const to = expanded ? card.scrollHeight + border : summary.getBoundingClientRect().height
            + parseFloat(style.paddingTop) + parseFloat(style.paddingBottom) + border;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            card.open = expanded;
            card.classList.remove('is-animating');
            return;
        }
        card.classList.add('is-animating');
        const active = card.animate([{height:from+'px'}, {height:to+'px'}], {
            duration:220, easing:'cubic-bezier(.2,.7,.2,1)',
        });
        animation = active;
        active.onfinish = () => {
            if (animation !== active) return;
            card.open = expanded;
            card.classList.remove('is-animating');
            animation = null;
        };
    });
}

// Match the thread endpoints to actual card centres, including expanded forms.
for (const list of document.querySelectorAll('.variant-list')) {
    const cards = [...list.querySelectorAll('.variant-card')];
    if (cards.length < 2) continue;
    let frame = null;
    const update = () => {
        frame = null;
        const base = list.getBoundingClientRect().top;
        const first = cards[0].getBoundingClientRect();
        const last = cards.at(-1).getBoundingClientRect();
        const top = first.top + first.height/2 - base;
        const height = last.top + last.height/2 - base - top;
        list.style.setProperty('--thread-top', top+'px');
        list.style.setProperty('--thread-height', height+'px');
        list.classList.add('has-thread');
    };
    const observer = new ResizeObserver(() => {
        if (frame === null) frame = requestAnimationFrame(update);
    });
    cards.forEach(card => observer.observe(card));
    update();
}

const staffMenuToggle = document.querySelector('.staff-menu-toggle');
if (staffMenuToggle) {
    const menu = document.querySelector('#staff-menus');
    const phone = matchMedia('(max-width: 640px)');
    const setMenu = collapsed => {
        menu.dataset.collapsed = String(collapsed);
        staffMenuToggle.setAttribute('aria-expanded', String(!collapsed));
    };
    setMenu(phone.matches);
    staffMenuToggle.classList.add('is-ready');
    staffMenuToggle.addEventListener('click', () => setMenu(menu.dataset.collapsed !== 'true'));
    phone.addEventListener('change', event => setMenu(event.matches));
}

if (document.body.dataset.accountReadonly === 'true') {
    for (const form of document.querySelectorAll('main form')) {
        if ((form.getAttribute('method') || 'get').toLowerCase() === 'get' || form.hasAttribute('data-allow-readonly')) continue;
        for (const control of form.querySelectorAll('button,input:not([type=hidden]),select,textarea')) control.disabled = true;
        form.classList.add('readonly-form');
        form.addEventListener('submit', event => event.preventDefault());
    }
}

for (const container of document.querySelectorAll('[data-announcement-option]')) {
    const checkbox = container.querySelector('[data-announcement-toggle]');
    const fields = container.querySelector('[data-announcement-fields]');
    const update = () => {
        fields.hidden = !checkbox.checked;
        for (const control of fields.querySelectorAll('input,textarea,select')) control.disabled = !checkbox.checked;
        fields.querySelector('[name=announcement_title]').required = checkbox.checked;
        fields.querySelector('[name=announcement_body]').required = checkbox.checked;
    };
    checkbox.addEventListener('change', update);
    update();
}
for (const container of document.querySelectorAll('[data-duration-form],[data-announcement-fields]')) {
    const select = container.querySelector('[data-until-select]');
    const update = () => {
        for (const field of container.querySelectorAll('[data-until]')) {
            if (field.closest('[data-duration-form],[data-announcement-fields]') !== container) continue;
            field.hidden = field.dataset.until !== select.value;
            for (const input of field.querySelectorAll('input')) {
                input.disabled = field.hidden || Boolean(container.closest('[data-announcement-option]')?.querySelector('[data-announcement-toggle]:not(:checked)'));
                input.required = !input.disabled;
            }
        }
    };
    select.addEventListener('change', update);
    container.closest('[data-announcement-option]')?.querySelector('[data-announcement-toggle]').addEventListener('change', update);
    update();
}
for (const form of document.querySelectorAll('[data-stock-input][data-stock-mode=profiles]')) {
    const count = form.querySelector('[data-slot-count]');
    const rows = form.querySelector('[data-profile-inputs]');
    const update = () => {
        const length = Math.min(100, Math.max(1, Number(count.value) || 1));
        while (rows.children.length > length) rows.lastElementChild.remove();
        while (rows.children.length < length) {
            const index = rows.children.length;
            const fieldset = document.createElement('fieldset');
            fieldset.className = 'profile-input-row';
            const legend = document.createElement('legend');
            legend.textContent = `Profil ${index + 1}`;
            fieldset.append(legend);
            for (const [key, text] of [['label', 'Nama profil'], ['pin', 'PIN profil (opsional)']]) {
                const label = document.createElement('label');
                label.className = 'field';
                label.textContent = text;
                const input = document.createElement('input');
                input.name = `profiles[${index}][${key}]`;
                input.maxLength = key === 'pin' ? 30 : 100;
                input.required = key === 'label';
                input.autocomplete = 'off';
                if (key === 'label') input.value = `Profil ${index + 1}`;
                label.append(input);
                fieldset.append(label);
            }
            rows.append(fieldset);
        }
    };
    count.addEventListener('input', update);
    update();
}
for (const form of document.querySelectorAll('[data-promotion-form]')) {
    const product = form.querySelector('[data-promotion-product]');
    const variant = form.querySelector('[data-promotion-variant]');
    const update = () => {
        for (const option of variant.options) {
            option.hidden = Boolean(option.dataset.productId && option.dataset.productId !== product.value);
            option.disabled = option.hidden;
        }
        if (variant.selectedOptions[0]?.disabled) variant.value = '';
    };
    product.addEventListener('change', update);
    update();
}
function updateBadges(counts) {
    for (const badge of document.querySelectorAll('[data-badge]')) {
        const count = counts[badge.dataset.badge] || 0;
        badge.hidden = count === 0;
        badge.closest('.staff-menu,.support-links a,.dock a,.information-open')?.classList.toggle('has-notifications', count > 0);
        badge.textContent = count > 99 ? '99+' : String(count);
    }
}
const badgeSurface = document.querySelector('[data-badges-url]');
if (badgeSurface?.dataset.badgesUrl) {
    setInterval(async () => {
        if (document.hidden || updateSurface) return;
        try {
            const response = await fetch(badgeSurface.dataset.badgesUrl, {headers:{Accept:'application/json'}, cache:'no-store'});
            if (response.ok) updateBadges((await response.json()).badges);
        } catch { /* Counts refresh on the next successful poll. */ }
    }, 15000);
}
const informationDialog = document.querySelector('[data-information-dialog]');
if (informationDialog) {
    document.querySelector('[data-information-open]')?.addEventListener('click', () => informationDialog.showModal());
    informationDialog.querySelector('[data-information-close]').addEventListener('click', () => informationDialog.close());
    const signature = informationDialog.dataset.signature;
    try {
        if (signature && !location.pathname.startsWith('/pusat-informasi') && sessionStorage.getItem('biuble-information') !== signature) {
            informationDialog.showModal();
            sessionStorage.setItem('biuble-information', signature);
        }
    } catch { /* The header button remains available if session storage is disabled. */ }
}
for (const form of document.querySelectorAll('[data-information-read],[data-information-read-all]')) {
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const button = form.querySelector('button');
        button.disabled = true;
        try {
            const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}, cache:'no-store'});
            if (!response.ok) throw new Error();
            button.textContent = 'Sudah dibaca';
            const card = form.closest('[data-information-card]');
            if (card) {
                card.classList.replace('tone-blue', 'tone-slate');
                card.querySelector('[data-announcement-read-label]').textContent = 'Sudah dibaca';
            }
            const counts = await fetch(badgeSurface.dataset.badgesUrl, {headers:{Accept:'application/json'}, cache:'no-store'});
            if (counts.ok) updateBadges((await counts.json()).badges);
            if (form.hasAttribute('data-information-read-all')) informationDialog?.close();
        } catch {
            button.disabled = false;
            button.textContent = 'Coba tandai dibaca lagi';
        }
    });
}
const countdowns = [...document.querySelectorAll('[data-countdown]')];
if (countdowns.length) {
    const tick = () => {
        for (const timer of countdowns) {
            const seconds = Math.max(0, Math.floor((Date.parse(timer.dataset.countdown) - Date.now()) / 1000));
            if (!seconds) {
                timer.textContent = timer.hasAttribute('data-payment-countdown') ? 'Batas pembayaran berakhir' : 'Promo berakhir';
                timer.closest('[data-promo-expires]')?.setAttribute('hidden', '');
                continue;
            }
            const days = Math.floor(seconds / 86400);
            const h = String(Math.floor(seconds % 86400 / 3600)).padStart(2,'0');
            const m = String(Math.floor(seconds % 3600 / 60)).padStart(2,'0');
            const s = String(seconds % 60).padStart(2,'0');
            const clock = timer.querySelector('[data-countdown-clock]');
            const digits = clock?.querySelectorAll('[data-digit]');
            if (digits?.length === 6) {
                const next = h + m + s;
                digits.forEach((digit, index) => {
                    const previous = digit.dataset.digit;
                    if (previous === next[index]) return;
                    digit.classList.remove('is-flipping');
                    digit.querySelector('.flip-front span').textContent = previous;
                    for (const half of digit.querySelectorAll('.flip-top span,.flip-bottom span,.flip-back span')) half.textContent = next[index];
                    digit.dataset.digit = next[index];
                    if (!document.hidden) {
                        digit.classList.add('is-flipping');
                        setTimeout(() => digit.classList.remove('is-flipping'), 480);
                    }
                });
                const dayLabel = timer.querySelector('[data-countdown-days]');
                dayLabel.hidden = !days;
                dayLabel.textContent = `· ${days} hari`;
            } else if (clock) clock.textContent = `${days ? days + ' hari ' : ''}${h}:${m}:${s}`;
            else timer.textContent = `Sisa waktu ${h}:${m}:${s}`;
            timer.setAttribute('aria-label', `Sisa waktu ${timer.hasAttribute('data-payment-countdown') ? 'pembayaran' : 'promo'} ${days} hari ${Number(h)} jam ${Number(m)} menit ${Number(s)} detik`);
        }
        document.querySelectorAll('.promo-section').forEach(section => {
            section.hidden = !section.querySelector('[data-promo-expires]:not([hidden])');
        });
    };
    tick();
    setInterval(tick,1000);
}
