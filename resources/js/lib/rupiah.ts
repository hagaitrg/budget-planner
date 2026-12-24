export function formatRupiah(
    amount: number,
    options?: { signed?: boolean },
): string {
    const safeAmount = Math.trunc(Number.isFinite(amount) ? amount : 0);
    const abs = Math.abs(safeAmount);
    const formatted = abs.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    if (safeAmount < 0) {
        return `-Rp${formatted}`;
    }

    if (options?.signed && safeAmount > 0) {
        return `+Rp${formatted}`;
    }

    return `Rp${formatted}`;
}

export function formatBasisPoints(basisPoints: number): string {
    const whole = Math.floor(Math.abs(basisPoints) / 100);
    const fraction = Math.abs(basisPoints) % 100;
    const sign = basisPoints < 0 ? '-' : '';

    if (fraction === 0) {
        return `${sign}${whole}%`;
    }

    const fracStr = fraction.toString().padStart(2, '0').replace(/0+$/, '');

    return `${sign}${whole},${fracStr}%`;
}

export function parseRupiahInput(
    raw: string,
    allowNegative = false,
): number | null {
    const trimmed = raw.trim();

    if (trimmed === '' || trimmed === '-') {
        return null;
    }

    const isNegative = allowNegative && trimmed.startsWith('-');
    const digits = trimmed.replace(/\D/g, '');

    if (digits === '') {
        return null;
    }

    const parsed = Number.parseInt(digits, 10);

    if (!Number.isSafeInteger(parsed)) {
        return null;
    }

    return isNegative ? -parsed : parsed;
}
