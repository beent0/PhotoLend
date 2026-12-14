// Toasts: short confirmations after an action ("Categoria apagada."). They close on their own
// after a few seconds, wait while the mouse or keyboard focus is on them, and have a close button.
// Errors are not toasts: they stay on the page until the user deals with them (flash-messages).
const DURACAO = 6000;

export default {
    lista: [],
    proximo: 1,
    temporizadores: {},

    mostrar(texto, tipo = 'sucesso') {
        const id = this.proximo++;
        this.lista.push({ id, texto, tipo });
        this.retomar(id);
    },

    pausar(id) {
        clearTimeout(this.temporizadores[id]);
    },

    retomar(id) {
        clearTimeout(this.temporizadores[id]);
        this.temporizadores[id] = setTimeout(() => this.fechar(id), DURACAO);
    },

    fechar(id) {
        clearTimeout(this.temporizadores[id]);
        delete this.temporizadores[id];
        this.lista = this.lista.filter((toast) => toast.id !== id);
    },
};
