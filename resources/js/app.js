import { initMotion } from './motion';


// Alpine ships with Livewire — register global stores/components on init.
document.addEventListener('alpine:init', () => {
    window.Alpine.store('toasts', {
        items: [],
        push({ message, type = 'success' }) {
            const id = Date.now() + Math.random();
            this.items.push({ id, message, type });
            setTimeout(() => this.remove(id), 4500);
        },
        remove(id) { this.items = this.items.filter(t => t.id !== id); },
    });
});

document.addEventListener('livewire:init', () => {
    window.Livewire.on('toast', (payload) => {
        const data = Array.isArray(payload) ? payload[0] : payload;
        window.Alpine.store('toasts').push(data);
    });
});

// Scroll reveals & micro-animations (see motion.js). Modules run after the DOM is parsed.
initMotion();
