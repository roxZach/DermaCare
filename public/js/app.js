/* DermaCare AI front-end (jQuery + vanilla).
 * 1. UI shell: theme, navbar, progress bar, reveal animations, counters, ripple, toasts, back-to-top
 * 2. FAQ chatbot
 * 3. Clinical helpers: body map, slot select (reception), repeating rows, invoice totals, confirm
 * 4. Booking: date strip + slot grid wizard, doctor availability widget
 * 5. Smart Doctor Finder
 */
$(function () {
    const esc = s => $('<div>').text(s == null ? '' : String(s)).html();
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const fmtTime = hm => { const [h, m] = hm.split(':').map(Number); return `${((h + 11) % 12) + 1}:${String(m).padStart(2, '0')} ${h < 12 ? 'AM' : 'PM'}`; };
    const fmtDate = ymd => { const [y, m, d] = ymd.split('-').map(Number); return new Date(y, m - 1, d).toLocaleDateString(undefined, { weekday: 'short', day: 'numeric', month: 'short' }); };

    /* =====================================================================
       1. UI shell
       ===================================================================== */

    // Theme (light / dark), remembered per browser
    function setThemeIcon() {
        const dark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
        $('[data-theme-toggle] i').attr('class', dark ? 'bi bi-sun' : 'bi bi-moon-stars');
    }
    $('[data-theme-toggle]').on('click', function () {
        const next = document.documentElement.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-bs-theme', next);
        try { localStorage.setItem('dc-theme', next); } catch (e) { /* private mode */ }
        setThemeIcon();
    });
    setThemeIcon();

    // Navbar shadow + back-to-top button on scroll
    const $nav = $('#dc-nav'), $top = $('#to-top');
    const onScroll = () => { const y = window.scrollY; $nav.toggleClass('scrolled', y > 8); $top.toggleClass('show', y > 600); };
    $(window).on('scroll', onScroll); onScroll();
    $top.on('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));

    // Thin progress bar while the next page loads
    const bar = document.getElementById('dc-progress');
    const startProgress = () => { if (!bar) return; bar.style.opacity = 1; bar.style.width = '35%'; setTimeout(() => bar.style.width = '75%', 400); };
    $(document).on('click', 'a[href]', function (e) {
        const href = this.getAttribute('href');
        if (e.ctrlKey || e.metaKey || e.shiftKey || this.target === '_blank' || this.hasAttribute('download')) return;
        if (!href || href.startsWith('#') || href.startsWith('javascript') || this.dataset.bsToggle) return;
        if (this.host && this.host !== location.host) return;
        startProgress();
    });
    $(document).on('submit', 'form', function (e) {
        const form = this;   // checked after all handlers ran, so a cancelled confirm() shows no bar
        setTimeout(() => { if (!e.isDefaultPrevented() && form.target !== '_blank') startProgress(); }, 0);
    });
    window.addEventListener('pageshow', () => { if (bar) { bar.style.width = '0'; bar.style.opacity = 0; } });

    // Reveal-on-scroll. Cards in <main> animate automatically, staggered per row.
    function initReveal(root) {
        const $items = $(root).find('main .card, [data-reveal]').addBack('[data-reveal]')
            .not('.no-reveal, .no-reveal .card, .dropdown-menu .card, .modal .card, #chat-panel, .is-visible');
        $items.each(function () {
            const $el = $(this);
            if (!$el.hasClass('reveal')) $el.addClass('reveal');
            const sibs = $el.parent().parent().children().length > 1 ? $el.parent().index() : $el.index();
            if (!this.style.getPropertyValue('--d')) this.style.setProperty('--d', Math.min(Math.max(sibs, 0) * 0.07, 0.42) + 's');
        });
        if (reduceMotion || !('IntersectionObserver' in window)) { $items.addClass('is-visible'); return; }
        if (root !== document) {
            // Content injected after load (finder results) is already on screen: animate it in right away
            requestAnimationFrame(() => requestAnimationFrame(() => $items.addClass('is-visible')));
            return;
        }
        const io = new IntersectionObserver(entries => entries.forEach(en => {
            if (en.isIntersecting) { en.target.classList.add('is-visible'); io.unobserve(en.target); }
        }), { threshold: 0.08, rootMargin: '0px 0px -30px 0px' });
        $items.each(function () { io.observe(this); });
    }
    initReveal(document);
    window.DC_reveal = initReveal;

    // Animated number counters: <span data-count="1200" data-decimals="0" data-suffix="+">
    function runCounter(el) {
        const end = parseFloat(el.dataset.count) || 0, dec = +(el.dataset.decimals || 0), suf = el.dataset.suffix || '';
        if (reduceMotion) { el.textContent = end.toFixed(dec) + suf; return; }
        const t0 = performance.now(), dur = 1600;
        const tick = now => {
            const p = Math.min(1, (now - t0) / dur), eased = 1 - Math.pow(1 - p, 4);
            el.textContent = (end * eased).toLocaleString(undefined, { minimumFractionDigits: dec, maximumFractionDigits: dec }) + suf;
            if (p < 1) requestAnimationFrame(tick);
        };
        requestAnimationFrame(tick);
    }
    if ('IntersectionObserver' in window) {
        const cio = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { runCounter(e.target); cio.unobserve(e.target); } }), { threshold: 0.5 });
        $('[data-count]').each(function () { cio.observe(this); });
    } else { $('[data-count]').each(function () { runCounter(this); }); }

    // Material-style ripple on buttons
    $(document).on('pointerdown', '.btn, .chip, .slot-btn', function (e) {
        if (reduceMotion) return;
        const r = this.getBoundingClientRect(), size = Math.max(r.width, r.height);
        const $r = $('<span class="ripple"></span>').css({ width: size, height: size, left: e.clientX - r.left - size / 2, top: e.clientY - r.top - size / 2 });
        if (getComputedStyle(this).position === 'static') this.style.position = 'relative';
        $(this).css('overflow', 'hidden').append($r);
        setTimeout(() => $r.remove(), 650);
    });

    // Toasts (flash messages)
    function hideToast($t) { $t.addClass('hide'); setTimeout(() => $t.remove(), 450); }
    $('.dc-toast').each(function (i) {
        const $t = $(this), life = $t.hasClass('info') ? 12000 : 6000;
        $t.css('animation-delay', (i * 0.12) + 's').find('.bar').css('animation-duration', life + 'ms');
        setTimeout(() => hideToast($t), life);
    });
    $(document).on('click', '[data-toast-close]', function () { hideToast($(this).closest('.dc-toast')); });
    window.DC_toast = function (msg, type = 'info') {
        const icon = { success: 'bi-check2-circle', error: 'bi-exclamation-triangle', info: 'bi-info-circle' }[type];
        const $t = $(`<div class="dc-toast ${type}"><span class="ic"><i class="bi ${icon}"></i></span><div class="body">${esc(msg)}</div>
            <button type="button" class="btn-close small" data-toast-close></button><span class="bar"></span></div>`).appendTo('.dc-toasts');
        setTimeout(() => hideToast($t), 6000);
    };

    // Live countdown: <div data-countdown="2026-12-03T10:20:00">
    $('[data-countdown]').each(function () {
        const el = this, target = new Date(el.dataset.countdown).getTime();
        const upd = () => {
            let s = Math.max(0, Math.floor((target - Date.now()) / 1000));
            const d = Math.floor(s / 86400); s %= 86400; const h = Math.floor(s / 3600); s %= 3600; const m = Math.floor(s / 60);
            el.innerHTML = `<div><b>${d}</b><small>days</small></div><div><b>${h}</b><small>hrs</small></div><div><b>${m}</b><small>min</small></div>`;
        };
        upd(); setInterval(upd, 30000);
    });

    // Animated probability bars: <div class="prob-bar"><div data-w="73"></div></div>
    $('.prob-bar > div[data-w]').each(function () { const el = this; setTimeout(() => el.style.width = el.dataset.w + '%', 250); });

    /* =====================================================================
       2. FAQ chatbot
       ===================================================================== */
    const $chat = $('#chatbot'), $panel = $('#chat-panel'), $body = $('#chat-body');
    $('#chat-toggle, #chat-close').on('click', () => {
        $panel.toggleClass('d-none'); $chat.toggleClass('open', !$panel.hasClass('d-none'));
        $('#chat-toggle i').attr('class', $panel.hasClass('d-none') ? 'bi bi-chat-dots-fill' : 'bi bi-x-lg');
        if (!$panel.hasClass('d-none')) $('#chat-input').trigger('focus');
    });
    const scrollChat = () => $body.scrollTop($body[0].scrollHeight);
    function addMsg(text, who) { $body.append(`<div class="chat-msg ${who}">${esc(text)}</div>`); scrollChat(); }
    function ask(q) {
        if (!q.trim()) return;
        addMsg(q, 'user');
        $('#chat-suggest').addClass('d-none');
        const $typing = $('<div class="chat-msg bot typing"><span></span><span></span><span></span></div>').appendTo($body); scrollChat();
        $.post(window.DC_CHAT.ask, { question: q }).done(r => {
            setTimeout(() => {
                $typing.remove();
                addMsg(r.answer, 'bot');
                let meta = `<div class="chat-meta">`;
                if (r.finder_url) meta += `<a class="finder-link" href="${esc(r.finder_url)}"><i class="bi bi-stars"></i> Find the right doctor &amp; time</a><br>`;
                if (r.matched_question) meta += `Matched: "${esc(r.matched_question)}" · confidence ${Math.round(r.confidence * 100)}% · `;
                if (r.suggest_booking && !r.finder_url) meta += `<a href="${esc(r.booking_url)}">Book an appointment</a> · `;
                meta += `Helpful? <button class="btn btn-link chat-rate" data-id="${r.id}" data-v="1"><i class="bi bi-hand-thumbs-up"></i></button>`
                    + `<button class="btn btn-link chat-rate" data-id="${r.id}" data-v="-1"><i class="bi bi-hand-thumbs-down"></i></button></div>`;
                $body.append(meta); scrollChat();
            }, 350);
        }).fail(() => { $typing.remove(); addMsg('Sorry, something went wrong. Please try again.', 'bot'); });
    }
    $('#chat-form').on('submit', e => { e.preventDefault(); const q = $('#chat-input').val(); $('#chat-input').val(''); ask(q); });
    $(document).on('click', '.chat-chip', function () { ask($(this).text()); });
    $(document).on('click', '.chat-rate', function () {
        const $b = $(this);
        $.post(`${window.DC_CHAT.rate}/${$b.data('id')}/rate`, { rating: $b.data('v') })
            .done(() => $b.parent().find('.chat-rate').remove().end().append('<span>Thanks for the feedback!</span>'));
    });

    /* =====================================================================
       3. Clinical helpers (unchanged behaviour)
       ===================================================================== */

    // Body map: click to place a lesion
    function guessRegion(view, x, y) {
        if (y < 14) return view === 'front' ? 'Face / head' : 'Scalp / back of head';
        if (y < 18) return 'Neck';
        if (x < 29 || x > 71) return (x < 50 ? 'Right' : 'Left') + ' arm';
        if (y < 36) return view === 'front' ? 'Chest' : 'Upper back';
        if (y < 52) return view === 'front' ? 'Abdomen' : 'Lower back';
        if (y < 60) return view === 'front' ? 'Groin / hip' : 'Buttocks';
        return (x < 50 ? 'Right' : 'Left') + ' leg';
    }
    $('.bodymap-clickable .bm-svg').on('click', function (e) {
        const svg = this, pt = svg.createSVGPoint();
        pt.x = e.clientX; pt.y = e.clientY;
        const p = pt.matrixTransform(svg.getScreenCTM().inverse());
        const x = Math.max(0, Math.min(100, p.x / 2)), y = Math.max(0, Math.min(100, p.y / 4.4));
        const view = $(svg).data('view');
        $('.bm-new').addClass('d-none');
        $(svg).find('.bm-new').attr({ cx: p.x, cy: p.y }).removeClass('d-none');
        const region = guessRegion(view, x, y);
        $('#bm-x').val(x.toFixed(2)); $('#bm-y').val(y.toFixed(2)); $('#bm-view').val(view);
        if (!$('#bm-region').data('touched')) $('#bm-region').val(region);
        $('#bm-picked').text(`Selected: ${view}, ${region}`);
    });
    $('#bm-region').on('input', function () { $(this).data('touched', true); });

    // Appointment slots as a <select> (reception forms)
    function loadSlots() {
        const $f = $('[data-slots-url]');
        if (!$f.length) return;
        const doctor = $('#doctor_id').val(), date = $('#date').val(), $t = $('#time');
        if (!doctor || !date) { $t.html('<option value="">Choose a doctor and a date first</option>'); return; }
        const url = $f.data('slots-url').replace('__ID__', doctor);
        $t.html('<option>Loading...</option>');
        $.get(url, { date }).done(r => {
            const keep = $t.data('current');
            $t.empty();
            if (keep && !r.slots.includes(keep)) r.slots.unshift(keep);
            if (!r.slots.length) $t.append('<option value="">No free slots on this day</option>');
            r.slots.forEach(s => $t.append(`<option ${s === keep ? 'selected' : ''}>${s}</option>`));
        });
    }
    $('#doctor_id, #date').on('change', loadSlots);
    loadSlots();

    // Old availability checker (kept for compatibility)
    $('#avail-date').on('change', function () {
        const $out = $('#avail-out').html('Loading...');
        $.get($(this).data('url'), { date: this.value }).done(r => {
            $out.html(r.slots.length ? r.slots.map(s => `<span class="badge text-bg-light border me-1 mb-1">${s}</span>`).join('')
                : '<span class="text-muted">No free slots on this day.</span>');
        });
    });

    // Repeating form rows (prescription items, invoice items, schedules)
    $(document).on('click', '[data-add-row]', function () {
        const $tpl = $($(this).data('add-row')), $target = $($(this).data('target'));
        const i = Date.now();
        $target.append($tpl.html().replace(/__I__/g, i));
        recalcInvoice();
    });
    $(document).on('click', '.remove-row', function () { $(this).closest('.form-row-item').remove(); recalcInvoice(); });

    // Invoice: pick a service to fill description and price, then recalculate totals
    $(document).on('change', '.svc-pick', function () {
        const $o = $(this).find(':selected'), $r = $(this).closest('.form-row-item');
        if ($o.val()) { $r.find('.inv-desc').val($o.data('name')); $r.find('.inv-price').val($o.data('price')); }
        recalcInvoice();
    });
    $(document).on('input', '.inv-qty, .inv-price, #discount', recalcInvoice);
    function recalcInvoice() {
        if (!$('#inv-subtotal').length) return;
        let sub = 0;
        $('.form-row-item').each(function () { sub += (+$(this).find('.inv-qty').val() || 0) * (+$(this).find('.inv-price').val() || 0); });
        const disc = Math.min(+$('#discount').val() || 0, sub);
        $('#inv-subtotal').text(sub.toFixed(2)); $('#inv-total').text((sub - disc).toFixed(2));
    }
    recalcInvoice();

    // Override form: show the "other diagnosis" field only when needed
    $('input[name=decision]').on('change', function () { $('#override-fields').toggleClass('d-none', this.value !== 'override'); });
    $('#final_class').on('change', function () { $('#final-other').toggleClass('d-none', this.value !== 'other'); });

    // Confirm dangerous actions
    $(document).on('submit', 'form[data-confirm]', function (e) { if (!confirm($(this).data('confirm'))) e.preventDefault(); });

    /* =====================================================================
       4. Booking: date strip + slot grid
       ===================================================================== */

    function renderDateStrip($el, days, name, selected) {
        if (!days.length) { $el.html('<div class="text-muted small">No schedule available.</div>'); return; }
        $el.html(days.map(d => {
            const off = d.count === 0, few = d.count > 0 && d.count <= 3;
            const lbl = off ? (d.works ? 'Full' : 'Off') : `${d.count} free`;
            return `<label class="date-pill ${off ? 'off' : ''}">
                <input type="radio" name="${name}" value="${d.date}" ${off ? 'disabled' : ''} ${d.date === selected ? 'checked' : ''}>
                <span class="inner"><span class="d">${esc(d.day)}</span><span class="n d-block">${esc(d.num)}</span><span class="c ${few ? 'few' : ''}">${lbl}</span></span>
            </label>`;
        }).join(''));
        const $c = $el.find('input:checked').closest('.date-pill');
        if ($c.length) $el.scrollLeft($c[0].offsetLeft - 20);
    }

    function groupSlots(slots) {
        const g = { Morning: [], Afternoon: [], Evening: [] };
        slots.forEach(s => { const h = +s.split(':')[0]; (h < 12 ? g.Morning : h < 17 ? g.Afternoon : g.Evening).push(s); });
        return g;
    }
    const groupIcon = { Morning: 'bi-sunrise', Afternoon: 'bi-sun', Evening: 'bi-moon-stars' };

    function slotSkeleton() {
        return '<div class="slot-grid mt-2">' + Array.from({ length: 8 }, () => '<div class="skeleton" style="height:40px"></div>').join('') + '</div>';
    }

    // Booking wizard on patient booking / reschedule page
    const $bk = $('#booking-form');
    if ($bk.length) {
        const calUrl = id => $bk.data('calendar-url').replace('__ID__', id);
        const slotUrl = id => $bk.data('slots-tpl').replace('__ID__', id);
        const keepDate = $bk.data('keep-date') || '', keepTime = $bk.data('keep-time') || '';
        let want = { date: $bk.data('date') || '', time: $bk.data('time') || '' };
        const $strip = $('#date-strip'), $slots = $('#slot-area'), $date = $('#bk-date'), $other = $('#bk-other-date'), $submit = $('#bk-submit');

        function doctorId() { return $bk.find('input[name=doctor_id]:checked').val(); }
        function step(n, done) { $(`.book-step[data-step=${n}]`).toggleClass('done', !!done); }
        function updateSummary() {
            const $d = $bk.find('input[name=doctor_id]:checked'), date = $date.val(), time = $bk.find('input[name=time]:checked').val();
            const set = (id, v, empty) => $(id).text(v || empty).toggleClass('empty', !v);
            set('#sum-doctor', $d.data('name'), 'Choose a dermatologist');
            set('#sum-date', date ? fmtDate(date) : '', 'Pick a day');
            set('#sum-time', time ? fmtTime(time) : '', 'Pick a time');
            $('#sum-fee').text($d.length ? $d.data('fee') : '—');
            step(1, $d.length); step(2, !!date); step(3, !!time);
            $submit.prop('disabled', !($d.length && date && time));
        }

        function loadDay(date) {
            const id = doctorId();
            $date.val(date || ''); updateSummary();
            if (!id || !date) { $slots.html('<div class="empty-state small"><i class="bi bi-calendar2-week"></i>Pick a day to see free times.</div>'); return; }
            $slots.html(slotSkeleton());
            $.get(slotUrl(id), { date }).done(r => {
                let slots = r.slots.slice();
                if (keepTime && date === keepDate && +id === +$bk.data('keep-doctor') && !slots.includes(keepTime)) slots.unshift(keepTime);
                slots.sort();
                if (!slots.length) {
                    $slots.html('<div class="empty-state small"><i class="bi bi-calendar-x"></i>No free times on this day. Try another day.</div>');
                    updateSummary(); return;
                }
                const g = groupSlots(slots);
                let i = 0;
                $slots.html(Object.keys(g).filter(k => g[k].length).map(k => `
                    <div class="slot-group-title"><i class="bi ${groupIcon[k]}"></i>${k} <span class="fw-normal">· ${g[k].length}</span></div>
                    <div class="slot-grid">${g[k].map(s => `<label class="slot-radio"><input type="radio" name="time" value="${s}" required ${s === want.time ? 'checked' : ''}>
                        <span style="animation-delay:${Math.min(i++ * 0.025, 0.5)}s">${fmtTime(s)}</span></label>`).join('')}</div>`).join(''));
                want.time = '';
                updateSummary();
            }).fail(() => $slots.html('<div class="text-danger small">Could not load times. Please try again.</div>'));
        }

        function loadDoctor(id, thenDate) {
            $strip.html('<div class="d-flex gap-2">' + Array.from({ length: 7 }, () => '<div class="skeleton" style="width:74px;height:78px;border-radius:16px"></div>').join('') + '</div>');
            $slots.html('<div class="empty-state small"><i class="bi bi-calendar2-week"></i>Loading availability…</div>');
            $.get(calUrl(id)).done(r => {
                const wanted = thenDate || want.date;
                const inStrip = r.days.find(d => d.date === wanted);
                let pick = '';
                if (wanted && inStrip && (inStrip.count > 0 || wanted === keepDate)) pick = wanted;
                else if (!wanted || inStrip) pick = (r.days.find(d => d.count > 0) || {}).date || '';
                renderDateStrip($strip, r.days, 'bk_day', pick);
                if (wanted && !inStrip) { $other.val(wanted); pick = wanted; }
                else $other.val('');
                want.date = '';
                $('#bk-next').html(r.next ? `<i class="bi bi-lightning-charge-fill text-warning"></i> Earliest: <strong>${esc(fmtDate(r.next.date))} · ${fmtTime(r.next.time)}</strong>` : '<span class="text-danger">Fully booked for the next two weeks</span>');
                loadDay(pick);
            });
        }

        $bk.on('change', 'input[name=doctor_id]', function () {
            loadDoctor(this.value);
            if (window.innerWidth < 992) document.getElementById('step-date').scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
        $strip.on('change', 'input[name=bk_day]', function () { $other.val(''); loadDay(this.value); });
        $other.on('change', function () { $strip.find('input').prop('checked', false); loadDay(this.value); });
        $bk.on('change', 'input[name=time]', updateSummary);

        // Select a doctor/date/time programmatically (from the recommendation panel)
        window.DC_pick = function (doctor, date, time) {
            const $r = $bk.find(`input[name=doctor_id][value=${+doctor}]`);
            if (!$r.length) return;
            want = { date: date || '', time: time || '' };
            $r.prop('checked', true);
            loadDoctor(doctor, date);
            document.getElementById(time ? 'step-time' : 'step-date').scrollIntoView({ behavior: 'smooth', block: 'center' });
        };

        if (doctorId()) loadDoctor(doctorId()); else updateSummary();
    }

    // Availability widget on the public doctor profile
    $('[data-availability]').each(function () {
        const $w = $(this), $strip = $w.find('.date-strip'), $out = $w.find('.avail-slots'), book = $w.data('book-url');
        const name = 'av_' + Math.random().toString(36).slice(2, 7);
        function day(date) {
            $out.html(slotSkeleton());
            $.get($w.data('slots-url'), { date }).done(r => {
                if (!r.slots.length) { $out.html('<div class="empty-state small"><i class="bi bi-calendar-x"></i>No free times on this day.</div>'); return; }
                const g = groupSlots(r.slots); let i = 0;
                $out.html(Object.keys(g).filter(k => g[k].length).map(k => `<div class="slot-group-title"><i class="bi ${groupIcon[k]}"></i>${k}</div>
                    <div class="slot-grid">${g[k].map(s => book
                        ? `<a class="slot-btn justify-content-center" style="animation:dc-pop .4s ${Math.min(i++ * 0.025, .5)}s both" href="${esc(book)}&date=${date}&time=${s}">${fmtTime(s)}</a>`
                        : `<span class="slot-btn justify-content-center">${fmtTime(s)}</span>`).join('')}</div>`).join(''));
            });
        }
        $.get($w.data('calendar-url')).done(r => {
            const first = (r.days.find(d => d.count > 0) || {}).date;
            renderDateStrip($strip, r.days, name, first);
            if (first) day(first); else $out.html('<div class="empty-state small"><i class="bi bi-calendar-x"></i>Fully booked for the next two weeks.</div>');
        });
        $strip.on('change', 'input', function () { day(this.value); });
    });

    /* =====================================================================
       5. Smart Doctor Finder
       ===================================================================== */

    function matchRing(pct) {
        const c = 2 * Math.PI * 27;
        return `<div class="match-ring" title="How well this doctor fits your problem">
            <svg width="64" height="64"><circle class="track" cx="32" cy="32" r="27" fill="none" stroke-width="6"/>
            <circle class="val" cx="32" cy="32" r="27" fill="none" stroke-width="6" stroke-dasharray="${c}" stroke-dashoffset="${c}" data-off="${c * (1 - pct / 100)}"/></svg>
            <span class="pct">${pct}%</span></div>`;
    }

    function urgencyBox(u) {
        const icon = { emergency: 'bi-telephone-outbound-fill', urgent: 'bi-exclamation-triangle-fill', routine: 'bi-check2-circle' }[u.level];
        return `<div class="urgency ${u.level}"><span class="ic"><i class="bi ${icon}"></i></span>
            <div><div class="fw-bold text-body-emphasis">${esc(u.title)}</div><div class="small">${esc(u.message)}</div></div></div>`;
    }

    function finderSkeleton(compact) {
        const card = `<div class="card mb-3"><div class="card-body d-flex gap-3"><div class="skeleton" style="width:64px;height:64px;border-radius:50%"></div>
            <div class="flex-grow-1"><div class="skeleton mb-2" style="height:16px;width:45%"></div><div class="skeleton mb-3" style="height:12px;width:30%"></div>
            <div class="d-flex gap-2">${'<div class="skeleton" style="height:34px;width:110px"></div>'.repeat(compact ? 2 : 3)}</div></div></div></div>`;
        return (compact ? '' : '<div class="skeleton mb-3" style="height:70px;border-radius:16px"></div>') + card.repeat(compact ? 2 : 3);
    }

    function bookHref(url, problem) { return url + (url.includes('?') ? '&' : '?') + 'reason=' + encodeURIComponent(problem.slice(0, 200)); }

    function renderFull(r, $out) {
        const loggedOut = !window.DC_FINDER || !window.DC_FINDER.patient;
        let html = '<div class="row g-4"><div class="col-lg-4"><div class="d-flex flex-column gap-3" data-reveal>';
        html += urgencyBox(r.urgency);
        html += `<div class="card"><div class="card-body"><div class="eyebrow mb-2"><i class="bi bi-cpu"></i> What we understood</div>`;
        if (r.understood) {
            html += r.conditions.map(c => `<div class="cond-pill mb-2"><span class="icon-tile" style="width:38px;height:38px;font-size:1rem;border-radius:11px"><i class="bi ${esc(c.icon)}"></i></span>
                <div class="flex-grow-1"><div class="fw-semibold small text-body-emphasis">${esc(c.label)}</div><div class="bar mt-1"><span data-w="${c.confidence}"></span></div></div>
                <span class="small fw-bold">${c.confidence}%</span></div>`).join('');
            html += `<div class="small mt-3"><i class="bi bi-lightbulb text-warning"></i> ${esc(r.conditions[0].advice)}</div>`;
        } else {
            html += '<p class="small mb-0">We could not match your description to a specific problem area, so we suggest a general dermatologist who can assess anything. Adding detail (where, how long, what it looks like) helps.</p>';
        }
        html += '</div></div>';
        if (r.service) html += `<div class="card"><div class="card-body d-flex gap-3 align-items-center"><span class="icon-tile indigo"><i class="bi bi-clipboard2-pulse"></i></span>
            <div><div class="small text-muted">Suggested visit</div><div class="fw-bold text-body-emphasis">${esc(r.service.name)}</div><div class="small">From ${esc(r.service.price)}</div></div></div></div>`;
        html += '<div class="small text-muted"><i class="bi bi-shield-check"></i> This is guidance, not a diagnosis. A dermatologist will examine you.</div></div></div>';

        html += '<div class="col-lg-8"><h5 class="mb-3">Recommended dermatologists</h5>';
        if (!r.doctors.length) html += '<div class="card"><div class="empty-state"><i class="bi bi-person-x"></i>No dermatologists are available right now.</div></div>';
        r.doctors.forEach((d, i) => {
            const slots = d.next_slots.length
                ? d.next_slots.map(s => `<a class="slot-btn" href="${esc(bookHref(s.book_url, r.query))}"><i class="bi bi-clock"></i>${esc(s.label)}</a>`).join('')
                : '<span class="small text-muted">No free times in the next 2 weeks.</span>';
            html += `<div class="card rec-card ${i === 0 ? 'best' : ''} mb-4" data-reveal style="--d:${0.1 + i * 0.1}s">
                ${i === 0 ? '<span class="ribbon"><i class="bi bi-award"></i> Best match</span>' : ''}
                <div class="card-body">
                    <div class="d-flex gap-3 align-items-start flex-wrap flex-sm-nowrap">
                        <span class="dc-avatar lg v${(d.id % 4) + 1}">${esc(d.initials)}</span>
                        <div class="flex-grow-1 min-w-0">
                            <h5 class="mb-0">${esc(d.name)}</h5>
                            <div class="text-muted small mb-2">${esc(d.specialty)} · ${esc(d.qualifications || '')}</div>
                            <div class="d-flex flex-wrap gap-2 small mb-2">
                                ${d.rating ? `<span class="rating"><i class="bi bi-star-fill"></i> ${d.rating}</span><span class="text-muted">(${d.reviews} review${d.reviews === 1 ? "" : "s"})</span>` : '<span class="text-muted">New on DermaCare</span>'}
                                <span class="text-muted">·</span><span>${d.experience} yrs exp.</span><span class="text-muted">·</span><span>Fee <strong>${esc(d.fee)}</strong></span>
                            </div>
                            <div class="d-flex flex-column gap-1">${d.reasons.map(x => `<span class="reason"><i class="bi bi-check-circle-fill"></i>${esc(x)}</span>`).join('')}</div>
                        </div>
                        ${matchRing(d.match)}
                    </div>
                    <hr class="my-3">
                    <div class="small fw-semibold mb-2 text-body-emphasis"><i class="bi bi-lightning-charge-fill text-warning"></i> Earliest free times ${loggedOut ? '<span class="text-muted fw-normal">(log in to book)</span>' : ''}</div>
                    <div class="d-flex flex-wrap gap-2">${slots}</div>
                    <div class="d-flex flex-wrap gap-2 mt-3">
                        <a class="btn btn-primary btn-sm" href="${esc(bookHref(d.book_url, r.query))}"><i class="bi bi-calendar-plus"></i> Choose another time</a>
                        <a class="btn btn-outline-secondary btn-sm" href="${esc(d.profile_url)}">View profile</a>
                    </div>
                </div></div>`;
        });
        html += '</div></div>';
        $out.html(html);
        animateFinder($out);
    }

    function renderCompact(r, $out) {
        let html = urgencyBox(r.urgency);
        if (r.understood) html += `<div class="d-flex flex-wrap gap-2 my-3">${r.conditions.map(c => `<span class="chip chip-soft"><i class="bi ${esc(c.icon)}"></i>${esc(c.label)} · ${c.confidence}%</span>`).join('')}</div>`;
        else html += '<div class="my-3 small text-muted">No specific problem area recognised, showing general recommendations.</div>';
        html += r.doctors.map((d, i) => `<div class="d-flex flex-wrap gap-3 align-items-center py-3 ${i ? 'border-top' : ''}" data-reveal style="--d:${i * 0.08}s">
                <span class="dc-avatar v${(d.id % 4) + 1}">${esc(d.initials)}</span>
                <div class="flex-grow-1" style="min-width:170px"><div class="fw-bold text-body-emphasis">${esc(d.name)} ${i === 0 ? '<span class="badge text-bg-primary ms-1">Best match</span>' : ''}</div>
                    <div class="small text-muted">${esc(d.specialty)} · ${d.match}% match</div></div>
                <div class="d-flex flex-wrap gap-2">
                    ${d.next_slots.slice(0, 3).map(s => `<button type="button" class="slot-btn" data-pick="${d.id}" data-date="${s.date}" data-time="${s.time}"><i class="bi bi-clock"></i>${esc(s.label)}</button>`).join('')}
                    <button type="button" class="btn btn-soft btn-sm" data-pick="${d.id}">Select</button>
                </div></div>`).join('');
        $out.html(html);
        $('#booking-form .pick-card').removeClass('recommended');
        if (r.doctors[0]) $(`#booking-form input[name=doctor_id][value=${+r.doctors[0].id}]`).closest('.pick-card').addClass('recommended');
        animateFinder($out);
    }

    function animateFinder($out) {
        initReveal($out[0]);
        setTimeout(() => {
            $out.find('.match-ring .val').each(function () { this.style.strokeDashoffset = this.dataset.off; });
            $out.find('.cond-pill .bar > span').each(function () { this.style.width = this.dataset.w + '%'; });
        }, 120);
    }

    $('[data-finder]').each(function () {
        const $f = $(this), compact = $f.data('finder') === 'compact';
        const $in = $f.find('.finder-text'), $out = $($f.data('output')), $btn = $f.find('[type=submit]');
        function run() {
            const problem = $in.val().trim();
            if (problem.length < 3) { $in.trigger('focus').addClass('is-invalid'); return; }
            $in.removeClass('is-invalid');
            $btn.prop('disabled', true).find('i').attr('class', 'bi bi-arrow-repeat spin');
            $out.removeClass('d-none').html(finderSkeleton(compact));
            if (!compact) $out[0].scrollIntoView({ behavior: 'smooth', block: 'start' });
            $.post($f.data('url'), { problem }).done(r => {
                setTimeout(() => (compact ? renderCompact : renderFull)(r, $out), 450);   // short pause so the skeleton is visible
                if (compact && !$('#reason').val()) $('#reason').val(problem.slice(0, 250));
                if (!compact && history.replaceState) history.replaceState(null, '', '?q=' + encodeURIComponent(problem));
            }).fail(x => {
                $out.html(`<div class="alert alert-danger">${x.status === 429 ? 'Too many searches, please wait a minute.' : 'Something went wrong. Please try again.'}</div>`);
            }).always(() => setTimeout(() => $btn.prop('disabled', false).find('i').attr('class', 'bi bi-stars'), 450));
        }
        $f.on('submit', e => { e.preventDefault(); run(); });
        $f.on('click', '[data-example]', function () { $in.val($(this).data('example')).trigger('focus'); run(); });
        $in.on('keydown', e => { if (e.key === 'Enter' && (e.ctrlKey || e.metaKey)) { e.preventDefault(); run(); } });
        if ($in.val().trim() && $f.data('autorun') !== undefined) run();
    });
    $(document).on('click', '[data-pick]', function () { window.DC_pick && window.DC_pick($(this).data('pick'), $(this).data('date'), $(this).data('time')); });
});
