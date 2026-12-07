import axios from 'axios';

const api = axios.create({
    baseURL: '/api',
    withCredentials: true,
    headers: {
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
    },
});

api.interceptors.request.use((config) => {
    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    if (csrfMeta && !config.headers['X-CSRF-TOKEN']) {
        config.headers['X-CSRF-TOKEN'] = csrfMeta.getAttribute('content');
    }

    return config;
});

export default api;
