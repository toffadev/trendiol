import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// Lecture automatique du cookie XSRF-TOKEN (standard Laravel)
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;