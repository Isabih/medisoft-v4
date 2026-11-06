import axios from 'axios';

function resolveApiBaseUrl() {
  if (import.meta.env.VITE_HIV_API_URL) {
    return import.meta.env.VITE_HIV_API_URL;
  }

  const { origin, pathname } = window.location;
  for (const marker of ['/hivcare', '/medisoft-hiv', '/medisoft/hivcare']) {
    const idx = pathname.indexOf(marker);
    if (idx !== -1) {
      const root = pathname.slice(0, idx + marker.length).replace(/\/$/, '') + '/';
      return `${origin}${root}api/index.php`;
    }
  }

  return `${origin}/hie/medisoft/hivcare/api/index.php`;
}

const axiosClient = axios.create({
  baseURL: resolveApiBaseUrl(),
  withCredentials: true,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json'
  }
});

axiosClient.interceptors.response.use(
  (response) => response.data,
  (error) => {
    if (error.response?.status === 401) {
      return Promise.reject(error.response);
    }
    const message = error.response?.data?.error || error.message || 'Request failed';
    return Promise.reject(new Error(message));
  }
);

export const apiRoute = (route, params = {}) => ({ params: { route, ...params } });
export default axiosClient;
