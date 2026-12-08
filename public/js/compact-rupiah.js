const compactNumber = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 });
const wholeNumber = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 });

export function formatCompactRupiah(amount) {
    if (typeof amount !== 'number' || !Number.isFinite(amount)) {
        throw new TypeError('Rupiah amount must be a finite number.');
    }

    const absoluteAmount = Math.abs(amount);
    if (amount === 0) return 'Rp0';
    if (absoluteAmount >= 999_950_000) {
        return `Rp${compactNumber.format(amount / 1_000_000_000)}m`;
    }
    if (absoluteAmount >= 999_950) {
        return `Rp${compactNumber.format(amount / 1_000_000)}jt`;
    }
    if (absoluteAmount >= 1_000) {
        return `Rp${compactNumber.format(amount / 1_000)}k`;
    }

    return `Rp${wholeNumber.format(amount)}`;
}

if (typeof window !== 'undefined') {
    window.formatCompactRupiah = formatCompactRupiah;
}
