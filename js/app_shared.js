window.CyberBox = window.CyberBox || {};

window.CyberBox.readJsonScript = function readJsonScript(id, fallback) {
    const el = document.getElementById(id);
    if (!el) {
        return fallback;
    }
    try {
        return JSON.parse(el.textContent || "");
    } catch (e) {
        return fallback;
    }
};

window.CyberBox.getCookie = function getCookie(name) {
    const parts = document.cookie.split("; ").find((row) => row.startsWith(name + "="));
    return parts ? decodeURIComponent(parts.split("=")[1]) : null;
};

window.CyberBox.getStorage = function getStorage(key) {
    try {
        return window.localStorage.getItem(key);
    } catch (e) {
        return null;
    }
};

window.CyberBox.setStorage = function setStorage(key, value) {
    try {
        window.localStorage.setItem(key, value);
    } catch (e) {
    }
};

window.CyberBox.removeStorage = function removeStorage(key) {
    try {
        window.localStorage.removeItem(key);
    } catch (e) {
    }
};

window.CyberBox.fetchJson = async function fetchJson(url, options) {
    const response = await fetch(url, options || { cache: "no-store" });
    return response.json();
};

window.CyberBox.setBooleanClass = function setBooleanClass(el, className, enabled) {
    if (!el) {
        return;
    }
    el.classList.toggle(className, Boolean(enabled));
};
