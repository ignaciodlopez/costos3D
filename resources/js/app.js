import './bootstrap';

/*
 * Comportamientos compartidos de la interfaz. Livewire ya trae Alpine, así que
 * acá solo se registra lo propio: el diálogo de confirmación y tres cuidados de
 * accesibilidad (foco al cambiar de pantalla, foco en el primer error y aviso
 * antes de perder cambios).
 */

document.addEventListener('alpine:init', () => {
    // Avisos: los de éxito se cierran solos; los errores quedan hasta que se cierran.
    window.Alpine.data('notifications', (initial = []) => ({
        items: [],
        counter: 0,

        init() {
            initial.forEach((item) => this.add(item.message, item.type));
        },

        add(message, type = 'success') {
            const id = ++this.counter;
            this.items.push({ id, message, type });
            if (type !== 'error') {
                setTimeout(() => this.remove(id), 7000);
            }
        },

        remove(id) {
            this.items = this.items.filter((item) => item.id !== id);
        },
    }));

    // Un único diálogo <dialog> nativo para todas las confirmaciones.
    // El navegador atrapa el foco, cierra con Esc y devuelve el foco a quien lo abrió.
    window.Alpine.store('confirm', {
        title: '',
        message: '',
        confirmLabel: 'Confirmar',
        cancelLabel: 'Cancelar',
        tone: 'danger',
        run: null,

        ask({ title, message, confirmLabel = 'Confirmar', cancelLabel = 'Cancelar', tone = 'danger', run }) {
            Object.assign(this, { title, message, confirmLabel, cancelLabel, tone, run });
            document.getElementById('confirm-dialog')?.showModal();
        },

        accept() {
            const action = this.run;
            this.close();
            action?.();
        },

        close() {
            this.run = null;
            document.getElementById('confirm-dialog')?.close();
        },
    });
});

// Al cambiar de pantalla, el foco pasa al título: el lector de pantalla lo anuncia
// y el siguiente Tab empieza dentro del contenido nuevo.
// Tema: al navegar, Livewire reemplaza los atributos de <html> y el script del <head> no se repite;
// se vuelve a aplicar la preferencia guardada (oscuro por defecto).
const applyTheme = () => {
    let theme = 'dark';
    try { theme = localStorage.getItem('theme') === 'light' ? 'light' : 'dark'; } catch (e) {}
    document.documentElement.dataset.theme = theme;
};

let firstLoad = true;
document.addEventListener('livewire:navigated', () => {
    applyTheme();
    if (firstLoad) {
        firstLoad = false;
        return;
    }
    document.querySelector('main h1')?.focus({ preventScroll: true });
});

// Cambios sin guardar: el formulario lo marca con data-unsaved="true".
let leaveConfirmed = false;
document.addEventListener('livewire:navigate', (event) => {
    if (leaveConfirmed) {
        leaveConfirmed = false;
        return;
    }
    if (!document.querySelector('[data-unsaved="true"]')) {
        return;
    }

    event.preventDefault();
    const url = event.detail.url.toString();

    window.Alpine.store('confirm').ask({
        title: '¿Salir sin guardar?',
        message: 'Hay cambios sin guardar en esta pantalla. Si salís ahora, se pierden.',
        confirmLabel: 'Salir sin guardar',
        cancelLabel: 'Seguir editando',
        run: () => {
            leaveConfirmed = true;
            window.Livewire.navigate(url);
        },
    });
});

// Si "Guardar" falla por validación, el foco va al primer campo con error.
document.addEventListener('livewire:init', () => {
    window.Livewire.hook('commit', ({ commit, succeed }) => {
        if (!commit.calls.some((call) => call.method === 'save')) {
            return;
        }
        succeed(() => {
            requestAnimationFrame(() => document.querySelector('main [aria-invalid="true"]')?.focus());
        });
    });
});
