// New reservation (#29): "Adicionar equipamento" and "Remover" leave the page, so they take
// what is in the form now. The equipment and the dates go in the URL (the catalogue uses the
// dates to show only what is free); the observations wait in sessionStorage, not in the URL.
const CHAVE = 'photolend.nova-reserva.observacoes';

export default () => ({
    init() {
        const guardadas = sessionStorage.getItem(CHAVE);
        sessionStorage.removeItem(CHAVE);

        // After a form error the server already filled them in (old())
        const campo = this.$root.elements.observations;
        if (guardadas && campo && campo.value === '') {
            campo.value = guardadas;
        }
    },

    irPara(destino, semEquipamento = null) {
        const dados = new FormData(this.$root);
        const parametros = new URLSearchParams();

        for (const id of dados.getAll('equipamentos[]')) {
            if (id !== String(semEquipamento)) {
                parametros.append('equipamentos[]', id);
            }
        }
        for (const [campo, nome] of [['start_date', 'inicio'], ['end_date', 'fim']]) {
            if (dados.get(campo)) {
                parametros.set(nome, dados.get(campo));
            }
        }

        const observacoes = (dados.get('observations') ?? '').trim();
        if (observacoes) {
            sessionStorage.setItem(CHAVE, observacoes);
        }

        window.location.assign(destino + (parametros.size ? '?' + parametros : ''));
    },
});
