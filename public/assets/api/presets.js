import { fetchApi } from './fetchApi.js';

export function fetchPresets(query, token) {
    const parameters = new URLSearchParams({
        page: query.page,
        per_page: query.per_page,
        sort: query.sort,
        direction: query.direction,
    });

    if (query.status) {
        parameters.set('status', query.status);
    }

    return fetchApi(`/api/presets?${parameters}`, token);
}

export function fetchPreset(id, token) {
    return fetchApi(`/api/presets/${id}`, token);
}

export function reservePreset(id, token) {
    return fetchApi(`/api/presets/${id}/reserve`, token, { method: 'POST' });
}
