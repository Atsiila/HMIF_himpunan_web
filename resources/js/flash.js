import Swal from 'sweetalert2';

export function flashToasts() {
    document.querySelectorAll('[data-flash]').forEach((el) => {
        const { flash, type } = el.dataset;
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: type || 'success',
            title: flash,
            showConfirmButton: false,
            timer: 3500,
            timerProgressBar: true,
        });
    });
}

export function confirmDeletes() {
    document.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-delete-url]');
        if (!btn) return;
        e.preventDefault();
        const url = btn.dataset.deleteUrl;
        const name = btn.dataset.deleteName || 'data ini';
        Swal.fire({
            title: 'Hapus ' + name + '?',
            text: 'Tindakan ini tidak dapat dibatalkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#64748b',
            confirmButtonText: 'Ya, hapus',
            cancelButtonText: 'Batal',
        }).then((res) => {
            if (!res.isConfirmed) return;
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = url;
            form.innerHTML =
                '<input type="hidden" name="_token" value="' + document.querySelector('meta[name="csrf-token"]').content + '">' +
                '<input type="hidden" name="_method" value="DELETE">';
            document.body.appendChild(form);
            form.submit();
        });
    });
}

export function initTooltips() {
    const bs = window.bootstrap;
    if (!bs) return;
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((el) => new bs.Tooltip(el));
}
