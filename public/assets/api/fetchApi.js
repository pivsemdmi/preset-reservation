export function fetchApi(path, token, options) {
    return fetch(path, {
        ...options,
        headers: { Authorization: `Bearer ${token}` },
    });
}
