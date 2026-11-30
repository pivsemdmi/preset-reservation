export function formatPrice(kopecks) {
    const price = BigInt(kopecks);

    return `${price / 100n},${(price % 100n)
        .toString()
        .padStart(2, '0')} ₽`;
}
