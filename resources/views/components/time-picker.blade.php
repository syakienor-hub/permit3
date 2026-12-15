@props(['name', 'value' => null, 'required' => false])

@php
    $inputValue = old($name, $value);
@endphp

<div class="time-picker" data-time-picker>
    <div class="time-picker-field">
        <input type="text"
               name="{{ $name }}"
               value="{{ $inputValue }}"
               class="form-input time-picker-input @error($name) is-invalid @enderror"
               placeholder="--:--"
               inputmode="numeric"
               maxlength="5"
               pattern="([01][0-9]|2[0-3]):[0-5][0-9]"
               autocomplete="off"
               @if($required) required @endif
               data-time-input>
        <button type="button" class="time-picker-toggle" data-time-toggle aria-label="Pilih jam">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 8v4l3 2m6-2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </button>
    </div>
    <div class="time-picker-panel" data-time-panel hidden>
        <div class="time-picker-columns">
            <div class="time-picker-column" data-time-hours></div>
            <div class="time-picker-column" data-time-minutes></div>
        </div>
    </div>
</div>

@once
<style>
    .time-picker { position: relative; }
    .time-picker-field { position: relative; }
    .time-picker-input { padding-right: 42px; }
    .time-picker-toggle {
        position: absolute; top: 50%; right: 8px; transform: translateY(-50%);
        width: 28px; height: 28px; display: inline-flex; align-items: center; justify-content: center;
        border-radius: 8px; color: #4b5563; background: transparent; cursor: pointer;
    }
    .time-picker-toggle:hover { background: #f3f4f6; color: #111d33; }
    .time-picker-panel {
        position: absolute; z-index: 60; left: 0; margin-top: 6px; width: 220px; max-width: 100%;
        background: #fff; border: 1px solid #e5e7eb; border-radius: 12px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, .18); padding: 10px;
    }
    .time-picker-columns { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    .time-picker-column {
        height: 190px; overflow-y: auto; scroll-snap-type: y proximity;
        scrollbar-width: none; -ms-overflow-style: none;
    }
    .time-picker-column::-webkit-scrollbar { display: none; }
    .time-picker-item {
        display: block; width: 100%; padding: 9px 0; border-radius: 8px; border: 2px solid transparent;
        font-size: 18px; font-weight: 700; color: #111827; text-align: center;
        scroll-snap-align: center; cursor: pointer; line-height: 1.2;
    }
    .time-picker-item:hover { background: #f3f4f6; }
    .time-picker-item.is-selected { background: #2563eb; border-color: #111827; color: #fff; }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const HOURS = Array.from({ length: 24 }, function (_, i) { return String(i).padStart(2, '0'); });
        const MINUTES = Array.from({ length: 60 }, function (_, i) { return String(i).padStart(2, '0'); });

        function closeAll(except) {
            document.querySelectorAll('[data-time-panel]').forEach(function (panel) {
                if (panel !== except) panel.hidden = true;
            });
        }

        document.addEventListener('click', function () { closeAll(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeAll(); });

        document.querySelectorAll('[data-time-picker]').forEach(function (picker) {
            const input = picker.querySelector('[data-time-input]');
            const panel = picker.querySelector('[data-time-panel]');
            const toggle = picker.querySelector('[data-time-toggle]');
            const hoursCol = picker.querySelector('[data-time-hours]');
            const minutesCol = picker.querySelector('[data-time-minutes]');
            if (!input || !panel || !toggle || !hoursCol || !minutesCol) return;

            hoursCol.innerHTML = HOURS.map(function (value) {
                return '<button type="button" class="time-picker-item" data-time-hour="' + value + '">' + value + '</button>';
            }).join('');
            minutesCol.innerHTML = MINUTES.map(function (value) {
                return '<button type="button" class="time-picker-item" data-time-minute="' + value + '">' + value + '</button>';
            }).join('');

            function parts() {
                const match = (input.value || '').trim().match(/^(\d{1,2}):(\d{1,2})$/);
                if (!match) return { hour: '', minute: '' };
                return {
                    hour: match[1].padStart(2, '0'),
                    minute: match[2].padStart(2, '0'),
                };
            }

            function highlight() {
                const value = parts();
                hoursCol.querySelectorAll('.time-picker-item').forEach(function (item) {
                    item.classList.toggle('is-selected', item.dataset.timeHour === value.hour);
                });
                minutesCol.querySelectorAll('.time-picker-item').forEach(function (item) {
                    item.classList.toggle('is-selected', item.dataset.timeMinute === value.minute);
                });
            }

            function scrollToSelected() {
                [hoursCol, minutesCol].forEach(function (column) {
                    const selected = column.querySelector('.is-selected');
                    if (!selected) {
                        column.scrollTop = 0;
                        return;
                    }
                    const itemTop = selected.getBoundingClientRect().top - column.getBoundingClientRect().top + column.scrollTop;
                    column.scrollTop = itemTop - (column.clientHeight / 2) + (selected.offsetHeight / 2);
                });
            }

            function open() {
                closeAll(panel);
                panel.hidden = false;
                highlight();
                requestAnimationFrame(scrollToSelected);
            }

            function setPart(part, value) {
                const current = parts();
                const hour = part === 'hour' ? value : (current.hour || '00');
                const minute = part === 'minute' ? value : (current.minute || '00');
                input.value = hour + ':' + minute;
                input.dispatchEvent(new Event('input', { bubbles: true }));
                highlight();
            }

            hoursCol.addEventListener('click', function (e) {
                const item = e.target.closest('[data-time-hour]');
                if (item) setPart('hour', item.dataset.timeHour);
            });

            minutesCol.addEventListener('click', function (e) {
                const item = e.target.closest('[data-time-minute]');
                if (item) setPart('minute', item.dataset.timeMinute);
            });

            toggle.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                if (panel.hidden) open(); else panel.hidden = true;
            });

            input.addEventListener('click', function (e) {
                e.stopPropagation();
                open();
            });

            panel.addEventListener('click', function (e) { e.stopPropagation(); });

            input.addEventListener('input', function () {
                const digits = input.value.replace(/\D/g, '').slice(0, 4);
                if (digits.length >= 4) {
                    const hour = Math.min(parseInt(digits.slice(0, 2), 10), 23);
                    const minute = Math.min(parseInt(digits.slice(2, 4), 10), 59);
                    input.value = String(hour).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
                } else {
                    input.value = digits.length >= 3
                        ? digits.slice(0, 2) + ':' + digits.slice(2)
                        : digits;
                }
                highlight();
            });

            input.addEventListener('blur', function () {
                let digits = input.value.replace(/\D/g, '');
                if (digits === '') return;
                if (digits.length <= 2) digits = digits.padStart(2, '0') + '00';
                if (digits.length === 3) digits = '0' + digits;
                if (digits.length >= 4) {
                    const hour = Math.min(parseInt(digits.slice(0, 2), 10), 23);
                    const minute = Math.min(parseInt(digits.slice(2, 4), 10), 59);
                    input.value = String(hour).padStart(2, '0') + ':' + String(minute).padStart(2, '0');
                } else {
                    input.value = '';
                }
                highlight();
            });

            highlight();
        });
    });
</script>
@endonce
