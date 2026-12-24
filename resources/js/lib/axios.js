
import axios from 'axios';

const api = axios.create({
    baseURL: '/api',

    // Mengirim cookie session pada request API.
    withCredentials: true,

    // Mengirim header X-XSRF-TOKEN dari cookie browser.
    withXSRFToken: true,

    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

export default api;
