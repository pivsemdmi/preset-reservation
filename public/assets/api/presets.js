export function fetchPresets(query) {
    const parameters = new URLSearchParams({
        page: query.page,
        per_page: query.per_page,
        sort: query.sort,
        direction: query.direction,
    });

    if (query.status) {
        parameters.set('status', query.status);
    }

    return fetch(`/api/presets?${parameters}`);
}

export function fetchPreset(id) {
    return fetch(`/api/presets/${id}`);
}

export function reservePreset(id) {
    return fetch(`/api/presets/${id}/reserve`, { method: 'POST' });
}
