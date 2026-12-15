(function () {
    document.addEventListener('submit', function (e) {
        const form = e.target;
        if (form && form.dataset && form.dataset.confirm) {
            if (!window.confirm(form.dataset.confirm)) {
                e.preventDefault();
            }
        }
    });

    document.addEventListener('click', function (e) {
        const target = e.target;
        if (!target || typeof target.closest !== 'function') return;

        const dismissBtn = target.closest('[data-dismiss-parent]');
        if (dismissBtn && dismissBtn.parentElement) {
            dismissBtn.parentElement.remove();
            return;
        }

        const hideBtn = target.closest('[data-hide-parent]');
        if (hideBtn && hideBtn.parentElement) {
            hideBtn.parentElement.style.display = 'none';
            return;
        }

        const printBtn = target.closest('[data-print-btn]');
        if (printBtn) {
            window.print();
            return;
        }

        const scrollTrigger = target.closest('[data-scroll-target]');
        if (scrollTrigger) {
            const el = document.getElementById(scrollTrigger.dataset.scrollTarget);
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }

        const stepBtn = target.closest('[data-step-dir]');
        if (stepBtn && stepBtn.parentNode) {
            const input = stepBtn.parentNode.querySelector('input[type="number"]');
            if (input) {
                const val = parseInt(input.value || '0', 10);
                const min = input.min !== '' ? parseInt(input.min, 10) : -Infinity;
                const max = input.max !== '' ? parseInt(input.max, 10) : Infinity;
                if (stepBtn.dataset.stepDir === 'down' && val > min) {
                    input.stepDown();
                } else if (stepBtn.dataset.stepDir === 'up' && val < max) {
                    input.stepUp();
                }
            }
        }
    });

    document.addEventListener('error', function (e) {
        const img = e.target;
        if (img && img.tagName === 'IMG' && img.dataset && img.dataset.fallbackSrc && !img.dataset.fallbackApplied) {
            img.dataset.fallbackApplied = '1';
            img.src = img.dataset.fallbackSrc;
        }
    }, true);
})();
