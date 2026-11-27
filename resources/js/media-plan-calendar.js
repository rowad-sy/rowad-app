import { Calendar } from '@fullcalendar/core';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import arLocale from '@fullcalendar/core/locales/ar';

const csrfToken = () => document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
const pad = (value) => String(value).padStart(2, '0');
const localDateTime = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;

function feedUrl(url, selectors) {
    return (info, success, failure) => {
        const params = new URLSearchParams({ start: info.startStr, end: info.endStr });
        selectors.forEach(({ selector, key }) => {
            const value = document.querySelector(selector)?.value;
            if (value) params.set(key, value);
        });
        fetch(`${url}?${params}`, { headers: { Accept: 'application/json' } })
            .then((response) => {
                if (!response.ok) throw new Error('تعذر تحميل فعاليات التقويم.');
                return response.json();
            })
            .then(success)
            .catch(failure);
    };
}

function showEventDetails(event) {
    const props = event.extendedProps;
    const start = event.start ? event.start.toLocaleString('ar', { dateStyle: 'medium', timeStyle: 'short' }) : '—';
    const end = event.end ? event.end.toLocaleTimeString('ar', { hour: '2-digit', minute: '2-digit' }) : '';
    const conflict = props.conflict ? '\n⚠ يوجد تداخل زمني في المركز.' : '';
    window.alert(`${event.title}\n${start}${end ? ` — ${end}` : ''}\nالمركز: ${props.center || '—'}\nالمشروع: ${props.project || '—'}\nالحالة: ${props.status || '—'}${conflict}`);
}

function initSharedCalendar(element) {
    const selectors = [
        { selector: '#media-calendar-center', key: 'center_id' },
        { selector: '#media-calendar-project', key: 'project_id' },
        { selector: '#media-calendar-status', key: 'status' },
    ];
    const calendar = new Calendar(element, {
        plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
        locale: arLocale,
        direction: 'rtl',
        initialView: 'dayGridMonth',
        height: 'auto',
        firstDay: 6,
        headerToolbar: { right: 'prev,next today', center: 'title', left: 'dayGridMonth,timeGridWeek,timeGridDay' },
        buttonText: { today: 'اليوم', month: 'شهر', week: 'أسبوع', day: 'يوم' },
        events: feedUrl(element.dataset.feedUrl, selectors),
        eventClick(info) {
            info.jsEvent.preventDefault();
            showEventDetails(info.event);
        },
        eventDidMount(info) {
            const props = info.event.extendedProps;
            info.el.title = `${info.event.title} — ${props.center || ''} — ${props.project || ''}${props.conflict ? ' — يوجد تعارض' : ''}`;
            if (props.conflict) info.el.classList.add('media-event-conflict');
            if (props.status === 'مسودة') info.el.classList.add('media-event-draft');
        },
    });
    calendar.render();
    selectors.forEach(({ selector }) => document.querySelector(selector)?.addEventListener('change', () => calendar.refetchEvents()));
    window.setInterval(() => calendar.refetchEvents(), 30000);
}

function initPlanner(element) {
    const modalElement = document.getElementById('planner-event-modal');
    const form = document.getElementById('planner-event-form');
    const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
    const activeDraft = document.getElementById('planner-active-draft');
    const draftSelect = document.getElementById('planner-draft-select');
    const submitButton = document.getElementById('planner-submit');
    const saveDraftLink = document.getElementById('planner-save-draft');
    const feedback = document.getElementById('planner-feedback');
    const modalError = document.getElementById('planner-modal-error');
    const conflictWarning = document.getElementById('planner-conflict-warning');
    const projectInput = document.getElementById('planner-event-project');
    const centerInput = document.getElementById('planner-event-center');
    let activePlanId = draftSelect.value || null;
    let calendar;
    let conflictRequest = 0;

    function updateDraftState(count = null) {
        submitButton.disabled = !activePlanId;
        if (!activePlanId) {
            activeDraft.classList.add('d-none');
            activeDraft.textContent = '';
            saveDraftLink.classList.add('d-none');
            return;
        }
        const selected = draftSelect.options[draftSelect.selectedIndex];
        const projectName = projectInput.options[projectInput.selectedIndex]?.text || '';
        const knownCount = count ?? selected?.dataset.count ?? '';
        activeDraft.textContent = `مسودة الحزمة #${activePlanId}${projectName ? ` — ${projectName}` : ''}${knownCount !== '' ? ` — ${knownCount} فعالية` : ''}`;
        activeDraft.classList.remove('d-none');
        saveDraftLink.href = `/admin/media-plans/${activePlanId}`;
        saveDraftLink.classList.remove('d-none');
    }

    draftSelect.addEventListener('change', () => {
        activePlanId = draftSelect.value || null;
        const option = draftSelect.options[draftSelect.selectedIndex];
        if (option?.dataset.project) projectInput.value = option.dataset.project;
        updateDraftState();
    });
    updateDraftState();

    const selectors = [
        { selector: '#planner-center-filter', key: 'center_id' },
        { selector: '#planner-project-filter', key: 'project_id' },
    ];
    calendar = new Calendar(element, {
        plugins: [dayGridPlugin, timeGridPlugin, interactionPlugin],
        locale: arLocale,
        direction: 'rtl',
        initialView: window.matchMedia('(max-width: 767px)').matches ? 'timeGridDay' : 'timeGridWeek',
        height: 'auto',
        firstDay: 6,
        selectable: true,
        selectMirror: true,
        selectOverlap: true,
        nowIndicator: true,
        slotMinTime: '07:00:00',
        slotMaxTime: '23:00:00',
        slotDuration: '00:30:00',
        snapDuration: '00:15:00',
        allDaySlot: false,
        editable: true,
        eventStartEditable: true,
        eventDurationEditable: true,
        eventAllow(dropInfo, draggedEvent) {
            return draggedEvent.extendedProps.canMove === true;
        },
        headerToolbar: { right: 'prev,next today', center: 'title', left: 'dayGridMonth,timeGridWeek,timeGridDay' },
        buttonText: { today: 'اليوم', month: 'شهر', week: 'أسبوع', day: 'يوم' },
        events: feedUrl(element.dataset.feedUrl, selectors),
        select(info) {
            const isTimedSelection = !info.allDay;
            const startDate = isTimedSelection ? info.start : new Date(`${info.startStr}T13:00:00`);
            const endDate = isTimedSelection ? info.end : new Date(`${info.startStr}T14:00:00`);
            form.reset();
            modalError.classList.add('d-none');
            conflictWarning.classList.add('d-none');
            document.getElementById('planner-event-date').value = `${startDate.getFullYear()}-${pad(startDate.getMonth() + 1)}-${pad(startDate.getDate())}`;
            document.getElementById('planner-event-start').value = `${pad(startDate.getHours())}:${pad(startDate.getMinutes())}`;
            document.getElementById('planner-event-end').value = `${pad(endDate.getHours())}:${pad(endDate.getMinutes())}`;
            if (activePlanId && draftSelect.selectedOptions[0]?.dataset.project) {
                projectInput.value = draftSelect.selectedOptions[0].dataset.project;
            } else {
                projectInput.value = element.dataset.defaultProject || '';
            }
            modal.show();
            updateConflictWarning();
        },
        eventDrop(info) { moveEvent(info); },
        eventResize(info) { moveEvent(info); },
        eventClick(info) {
            info.jsEvent.preventDefault();
            showEventDetails(info.event);
        },
        eventDidMount(info) {
            const props = info.event.extendedProps;
            info.el.title = `${info.event.title} — ${props.center || ''} — ${props.project || ''}${props.conflict ? ' — يوجد تعارض' : ''}`;
            if (!props.canMove) info.el.classList.add('media-event-locked');
            if (props.conflict) info.el.classList.add('media-event-conflict');
            if (props.status === 'مسودة') info.el.classList.add('media-event-draft');
        },
    });

    async function moveEvent(info) {
        const url = element.dataset.moveUrlTemplate.replace('__EVENT__', info.event.id);
        const start = localDateTime(info.event.start);
        const end = localDateTime(info.event.end || new Date(info.event.start.getTime() + 3600000));
        try {
            const response = await fetch(url, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify({ start, end }),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'تعذر تعديل موعد الفعالية.');
            feedback.innerHTML = '<div class="alert alert-success py-2 small">تم تحديث الموعد.</div>';
            calendar.refetchEvents();
        } catch (error) {
            info.revert();
            feedback.innerHTML = `<div class="alert alert-danger py-2 small">${error.message}</div>`;
        }
    }

    async function updateConflictWarning() {
        const date = document.getElementById('planner-event-date').value;
        const start = document.getElementById('planner-event-start').value;
        const end = document.getElementById('planner-event-end').value;
        const center = centerInput.value;
        const requestId = ++conflictRequest;
        if (!date || !start || !end || !center) {
            conflictWarning.classList.add('d-none');
            return;
        }
        const next = new Date(`${date}T00:00:00`);
        next.setDate(next.getDate() + 1);
        const nextDate = `${next.getFullYear()}-${pad(next.getMonth() + 1)}-${pad(next.getDate())}`;
        const params = new URLSearchParams({ start: date, end: nextDate, center_id: center });
        try {
            const response = await fetch(`${element.dataset.feedUrl}?${params}`, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('conflict query failed');
            const events = await response.json();
            if (requestId !== conflictRequest) return;
            const hasConflict = events.some((event) => {
                if (!event.start || !event.end) return false;
                const eventDate = event.start.slice(0, 10);
                const eventStart = event.start.slice(11, 16);
                const eventEnd = event.end.slice(11, 16);
                return eventDate === date && start < eventEnd && end > eventStart;
            });
            conflictWarning.classList.toggle('d-none', !hasConflict);
        } catch {
            if (requestId === conflictRequest) conflictWarning.classList.add('d-none');
        }
    }

    [centerInput, document.getElementById('planner-event-date'), document.getElementById('planner-event-start'), document.getElementById('planner-event-end')]
        .forEach((input) => input.addEventListener('change', updateConflictWarning));

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        modalError.classList.add('d-none');
        const values = Object.fromEntries(new FormData(form).entries());
        if (activePlanId) values.plan_id = activePlanId;
        try {
            const response = await fetch(element.dataset.storeUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify(values),
            });
            const data = await response.json();
            if (!response.ok) {
                const errors = data.errors ? Object.values(data.errors).flat().join(' ') : data.message;
                throw new Error(errors || 'تعذر حفظ الفعالية.');
            }
            activePlanId = String(data.plan_id);
            let option = [...draftSelect.options].find((item) => item.value === activePlanId);
            if (!option) {
                option = new Option(`مسودة #${activePlanId}`, activePlanId);
                draftSelect.add(option);
            }
            option.dataset.project = values.project_id;
            option.dataset.count = data.events_count;
            draftSelect.value = activePlanId;
            projectInput.value = values.project_id;
            updateDraftState(data.events_count);
            modal.hide();
            calendar.unselect();
            calendar.refetchEvents();
            feedback.innerHTML = `<div class="alert alert-success py-2 small">${data.message}</div>`;
        } catch (error) {
            modalError.textContent = error.message;
            modalError.classList.remove('d-none');
        }
    });

    submitButton.addEventListener('click', async () => {
        if (!activePlanId || !window.confirm('إحالة جميع فعاليات الحزمة الحالية إلى مدير المشاريع؟')) return;
        const url = element.dataset.submitUrlTemplate.replace('__PLAN__', activePlanId);
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
            });
            const data = await response.json();
            if (!response.ok) {
                const errors = data.errors ? Object.values(data.errors).flat().join(' ') : data.message;
                throw new Error(errors || 'تعذرت إحالة الحزمة.');
            }
            feedback.innerHTML = `<div class="alert alert-success py-2 small">${data.message} <a href="/admin/media-plans/${data.plan_id}">فتح الحزمة</a></div>`;
            draftSelect.querySelector(`option[value="${activePlanId}"]`)?.remove();
            activePlanId = null;
            draftSelect.value = '';
            updateDraftState();
            calendar.refetchEvents();
        } catch (error) {
            feedback.innerHTML = `<div class="alert alert-danger py-2 small">${error.message}</div>`;
        }
    });

    selectors.forEach(({ selector }) => document.querySelector(selector)?.addEventListener('change', () => calendar.refetchEvents()));
    calendar.render();
    window.setInterval(() => calendar.refetchEvents(), 30000);
}

function initMediaPlanCalendars() {
    document.querySelectorAll('#media-plan-calendar').forEach(initSharedCalendar);
    document.querySelectorAll('#media-plan-planner-calendar').forEach(initPlanner);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initMediaPlanCalendars, { once: true });
} else {
    initMediaPlanCalendars();
}
