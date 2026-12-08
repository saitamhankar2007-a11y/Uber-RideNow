/**
 * RideNow — Shared Frontend Helpers (Toasts & Fetch Wrapper)
 */
(function () {
    function showToast(message, type = 'info') {
        const container = document.getElementById('rnToastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `rn-toast ${type === 'success' ? 'is-success' : type === 'error' ? 'is-error' : ''}`;
        toast.textContent = message;
        container.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transition = 'opacity 0.2s ease';
            setTimeout(() => toast.remove(), 220);
        }, 3400);
    }

    async function apiRequest(url, options = {}) {
        const headers = Object.assign(
            {
                'Accept': 'application/json',
            },
            options.headers || {}
        );

        if (options.body && typeof options.body === 'object' && !(options.body instanceof FormData)) {
            headers['Content-Type'] = 'application/json';
            if (window.RIDENOW_CSRF && !options.body.csrf_token) {
                options.body.csrf_token = window.RIDENOW_CSRF;
            }
            options.body = JSON.stringify(options.body);
        }

        if (window.RIDENOW_CSRF) {
            headers['X-CSRF-TOKEN'] = window.RIDENOW_CSRF;
        }

        const res = await fetch(url, Object.assign({}, options, { headers }));
        const data = await res.json().catch(() => ({
            success: false,
            message: 'Unexpected server response.'
        }));

        if (!res.ok || data.success === false) {
            const err = new Error(data.message || 'Request failed.');
            err.status = res.status;
            err.data = data;
            throw err;
        }

        return data;
    }

    window.RideNow = {
        showToast,
        apiRequest,
        formatINR(amount) {
            return '₹' + Number(amount || 0).toFixed(2).replace(/\.00$/, '');
        }
    };
})();
