import * as bootstrap from 'bootstrap';
import Swal from 'sweetalert2';
import Chart from 'chart.js/auto';
import { flashToasts, confirmDeletes, initTooltips } from './flash';

window.bootstrap = bootstrap;
window.hmifSwal = Swal;
window.hmifChart = Chart;

// ---------- Sidebar (mobile) ----------
const sidebar = document.querySelector('.admin-sidebar');
const backdrop = document.querySelector('.sidebar-backdrop');
document.querySelectorAll('[data-sidebar-toggle]').forEach((btn) =>
    btn.addEventListener('click', () => {
        sidebar?.classList.toggle('show');
        backdrop?.classList.toggle('show');
    })
);
backdrop?.addEventListener('click', () => {
    sidebar?.classList.remove('show');
    backdrop.classList.remove('show');
});

// ---------- Page enter animation ----------
const main = document.querySelector('.admin-content');
if (main && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    main.classList.add('page-enter');
}

// ---------- Charts ----------
document.querySelectorAll('[data-chart]').forEach((el) => {
    try {
        new Chart(el, JSON.parse(el.dataset.chart));
    } catch (err) {
        console.error('Chart config invalid:', err);
    }
});

// ---------- Submit-on-change filters ----------
document.querySelectorAll('[data-auto-submit]').forEach((el) => {
    el.addEventListener('change', () => el.form?.submit());
});

// ---------- SweetAlert helpers ----------
window.hmifAlert = (icon, title, text) => Swal.fire({ icon, title, text });

// ---------- Form validation bootstrap feedback ----------
document.querySelectorAll('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (e) => {
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        form.classList.add('was-validated');
    });
});

// ---------- Number input cleanup ----------
document.querySelectorAll('input[inputmode="numeric"]').forEach((input) => {
    input.addEventListener('input', () => {
        input.value = input.value.replace(/[^\d]/g, '');
    });
});

// ---------- Delete + flash + tooltips ----------
flashToasts();
confirmDeletes();
initTooltips();

// ---------- File drop label ----------
document.querySelectorAll('.file-drop input[type=file]').forEach((input) => {
    input.addEventListener('change', () => {
        const label = input.closest('.file-drop')?.querySelector('.file-name');
        if (label && input.files[0]) label.textContent = input.files[0].name;
    });
});
