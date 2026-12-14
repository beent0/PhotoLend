// Our own confirmation dialog, instead of the browser's confirm() (components/confirmacao.blade.php).
// A form asks for it with data-confirmar="Question?" and, optionally, data-confirmar-botao (the
// label of the confirm button) and data-confirmar-estilo="perigo" (red button).
// Without JavaScript the form is sent without asking.
export const confirmacao = {
    aberta: false,
    mensagem: '',
    botao: 'Confirmar',
    perigo: false,
    aoConfirmar: null,
    anterior: null,

    pedir({ mensagem, botao, perigo }, aoConfirmar) {
        this.mensagem = mensagem;
        this.botao = botao || 'Confirmar';
        this.perigo = Boolean(perigo);
        this.aoConfirmar = aoConfirmar;
        // Focus goes back to the button that opened the dialog when it closes
        this.anterior = document.activeElement;
        this.aberta = true;
    },

    confirmar() {
        const acao = this.aoConfirmar;
        this.fechar();
        acao?.();
    },

    cancelar() {
        this.fechar();
        this.anterior?.focus();
    },

    fechar() {
        this.aberta = false;
        this.aoConfirmar = null;
    },
};

export function pedirConfirmacaoNosFormularios(Alpine) {
    document.addEventListener('submit', (evento) => {
        const formulario = evento.target;
        if (! formulario.dataset.confirmar) {
            return;
        }

        evento.preventDefault();
        Alpine.store('confirmacao').pedir(
            {
                mensagem: formulario.dataset.confirmar,
                botao: formulario.dataset.confirmarBotao,
                perigo: formulario.dataset.confirmarEstilo === 'perigo',
            },
            // submit() does not fire the submit event again
            () => formulario.submit(),
        );
    });
}
