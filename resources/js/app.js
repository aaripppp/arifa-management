window.formatRupiah = (value) => {
    const stringValue = String(value ?? '').trim();
    const unsignedValue = stringValue.replace(/^[+-]/, '');
    const [wholePart, fractionPart = ''] = unsignedValue.split(/[.,]/, 2);
    const digits = wholePart.replace(/\D/g, '') || '0';
    const fraction = fractionPart.replace(/\D/g, '').slice(0, 2);
    const formattedWhole = new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 0,
    }).format(BigInt(digits));

    return fraction && !/^0+$/.test(fraction)
        ? `${formattedWhole},${fraction}`
        : formattedWhole;
};

document.addEventListener('alpine:init', () => {
    Alpine.data('adminShell', () => ({
        sidebarCollapsed: false,
        mobileSidebarOpen: false,
    }));

    Alpine.data('toastManager', () => ({
        open: false,
        type: 'success',
        title: '',
        message: '',
        timeout: null,

        showToast(detail) {
            this.type = detail.type ?? 'success';
            this.title = detail.title ?? '';
            this.message = detail.message ?? '';
            this.open = true;

            clearTimeout(this.timeout);
            this.timeout = setTimeout(() => {
                this.open = false;
            }, detail.duration ?? 4000);
        },
    }));

    Alpine.data('confirmationDialog', () => ({
        open: false,
        title: 'Konfirmasi tindakan',
        message: 'Apakah Anda yakin ingin melanjutkan?',
        pendingForm: null,
        pendingAction: null,
        cancelAction: null,

        show(detail) {
            this.title = detail.title ?? 'Konfirmasi tindakan';
            this.message = detail.message ?? 'Apakah Anda yakin ingin melanjutkan?';
            this.pendingForm = detail.form ?? null;
            this.pendingAction = detail.action ?? null;
            this.cancelAction = detail.cancelAction ?? null;
            this.open = true;
        },

        close() {
            const action = this.cancelAction;

            this.open = false;
            this.pendingForm = null;
            this.pendingAction = null;
            this.cancelAction = null;

            if (action) {
                action();
            }
        },

        confirm() {
            const form = this.pendingForm;
            const action = this.pendingAction;

            this.open = false;
            this.pendingForm = null;
            this.pendingAction = null;
            this.cancelAction = null;

            if (action) {
                action();
            } else if (form) {
                form.submit();
            }
        },
    }));

    Alpine.data('modal', () => ({
        open: false,
        show() {
            this.open = true;
        },
        close() {
            this.open = false;
        },
    }));

    Alpine.data('moneyInput', (initialValue = 0, model = null, allowNegative = false) => ({
        rawValue: (() => {
            const value = String(initialValue ?? '0').trim();
            const negative = allowNegative && value.startsWith('-');
            const unsignedValue = value.replace(/^[+-]/, '');
            const [wholePart, fractionPart = ''] = unsignedValue.split(/[.,]/, 2);
            const whole = wholePart.replace(/\D/g, '') || '0';
            const fraction = fractionPart.replace(/\D/g, '').slice(0, 2);
            const normalized = fraction && !/^0+$/.test(fraction)
                ? `${whole}.${fraction}`
                : whole;

            return negative && normalized !== '0' ? `-${normalized}` : normalized;
        })(),
        displayValue: '',

        init() {
            this.displayValue = this.format(this.rawValue);

            if (model && this.$wire) {
                this.$watch(() => this.$wire[model], (value) => {
                    const normalizedValue = String(value ?? '0');

                    if (normalizedValue !== this.rawValue) {
                        this.rawValue = normalizedValue;
                        this.displayValue = this.format(normalizedValue);
                    }
                });
            }
        },

        format(value) {
            const stringValue = String(value ?? '0');
            const negative = allowNegative && stringValue.startsWith('-');
            const formatted = window.formatRupiah(stringValue);

            return negative ? `-${formatted}` : formatted;
        },

        update(value) {
            const stringValue = String(value);
            const negative = allowNegative && stringValue.trim().startsWith('-');
            const digits = stringValue.replace(/\D/g, '') || '0';

            this.rawValue = negative && digits !== '0' ? `-${digits}` : digits;
            this.displayValue = this.format(this.rawValue);
            this.$refs.raw.value = this.rawValue;
            this.$refs.raw.dispatchEvent(new Event('input', { bubbles: true }));
        },
    }));
});
