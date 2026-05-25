import './bootstrap';

document.addEventListener('livewire:init', () => {
    const isMobile = () => window.matchMedia('(max-width: 1023px)').matches;

    Livewire.on('scroll-to-edit-form', () => {
        if (!isMobile()) return;

        // Wait for Livewire DOM patch, then scroll
        requestAnimationFrame(() => {
            window.scrollTo({
                top: 100,
                behavior: 'smooth',
            });
        });
    });
});
