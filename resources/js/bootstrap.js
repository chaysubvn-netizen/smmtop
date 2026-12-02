import axios from "axios";

window.axios = axios;
window.axios.defaults.headers.common["X-Requested-With"] = "XMLHttpRequest";
window.axios.defaults.withCredentials = true;
window.axios.defaults.withXSRFToken = true;

const currentCsrfToken = () => document
    .querySelector('meta[name="csrf-token"]')
    ?.getAttribute("content");

window.axios.interceptors.request.use((config) => {
    const csrfToken = currentCsrfToken();
    if (csrfToken) config.headers.set("X-CSRF-TOKEN", csrfToken);
    return config;
});

window.axios.interceptors.response.use(
    (response) => response,
    async (error) => {
        const originalRequest = error.config;

        if (error.response?.status === 419 && originalRequest && !originalRequest._csrfRetried) {
            originalRequest._csrfRetried = true;

            try {
                const { data } = await window.axios.get("/csrf-token", {
                    headers: { Accept: "application/json" },
                });
                const meta = document.querySelector('meta[name="csrf-token"]');
                if (meta && data?.token) {
                    meta.setAttribute("content", data.token);
                    originalRequest.headers.set("X-CSRF-TOKEN", data.token);
                    return window.axios(originalRequest);
                }
            } catch {
                // Return the original 419 when the session cannot be refreshed.
            }
        }

        return Promise.reject(error);
    },
);