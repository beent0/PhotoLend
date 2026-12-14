// Live search and filters (catalogue): results update as the user types or picks a filter,
// without reloading the page. Without JavaScript the form still works with its submit button.
export default () => ({
    valores: {},
    erros: {},
    aCarregar: false,
    temporizador: null,
    pedido: null,

    init() {
        this.lerValores();
    },

    lerValores() {
        const valores = {};
        for (const [nome, valor] of new FormData(this.$root)) {
            valores[nome] = valor;
        }
        this.valores = valores;
    },

    // Só um dos extremos do período preenchido: ainda não se filtra por período
    get periodoIncompleto() {
        return Boolean(this.valores.inicio) !== Boolean(this.valores.fim);
    },

    alterado(evento) {
        this.lerValores();
        clearTimeout(this.temporizador);
        // Espera que o utilizador pare de escrever; os menus e as datas aplicam logo
        const espera = evento.target.type === 'search' ? 300 : 0;
        this.temporizador = setTimeout(() => this.atualizar(), espera);
    },

    limpar(nome) {
        const campo = this.$root.elements[nome];
        campo.value = '';
        this.lerValores();
        this.atualizar();
        campo.focus();
    },

    limparTudo() {
        for (const campo of this.$root.elements) {
            // Hidden fields (equipment chosen for a reservation) are not filters
            if (campo.name && campo.type !== 'hidden') {
                campo.value = '';
            }
        }
        this.lerValores();
        this.atualizar();
    },

    async atualizar() {
        clearTimeout(this.temporizador);

        // FormData, not this.valores: a name can repeat (equipamentos[])
        const parametros = new URLSearchParams();
        for (const [nome, valor] of new FormData(this.$root)) {
            if (valor !== '' && ! (this.periodoIncompleto && (nome === 'inicio' || nome === 'fim'))) {
                parametros.append(nome, valor);
            }
        }
        const url = this.$root.action + (parametros.size ? '?' + parametros : '');

        // Só conta a resposta ao último pedido
        this.pedido?.abort();
        this.pedido = new AbortController();
        this.aCarregar = true;

        try {
            const resposta = await fetch(url, {
                // Ajax: a validation error comes back as 422 JSON instead of a redirect
                headers: { 'X-Requested-With': 'XMLHttpRequest', Accept: 'application/json, text/html' },
                signal: this.pedido.signal,
            });

            if (resposta.status === 422) {
                this.erros = (await resposta.json()).errors ?? {};
                return;
            }
            if (! resposta.ok) {
                window.location.assign(url);
                return;
            }

            const novos = new DOMParser().parseFromString(await resposta.text(), 'text/html').getElementById('resultados');
            document.getElementById('resultados').replaceWith(novos);
            this.erros = {};
            history.replaceState(null, '', url);
        } catch (erro) {
            if (erro.name !== 'AbortError') {
                window.location.assign(url);
            }
        } finally {
            this.aCarregar = false;
        }
    },
});
