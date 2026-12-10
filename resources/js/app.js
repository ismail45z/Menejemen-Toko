import Alpine from 'alpinejs';

window.Alpine = Alpine;
Alpine.start();

// Global keyboard shortcuts sesuai desain Figma: Ctrl+K fokus pencarian, F1 buka Kasir POS
document.addEventListener('keydown', (e) => {
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        const search = document.getElementById('global-search-input');
        if (search) {
            search.focus();
            search.select();
        }
    }
    if (e.key === 'F1') {
        const posLink = document.getElementById('shortcut-pos-link');
        if (posLink) {
            e.preventDefault();
            window.location.href = posLink.href;
        }
    }
});
