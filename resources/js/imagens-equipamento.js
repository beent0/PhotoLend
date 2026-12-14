// Photos of an equipment in the admin form: add PNG/JPEG files, put them in order (the first is
// the cover) and remove them. The order goes to the server as ordem[] ("e:<id>" for a saved
// photo, "n:<index>" for a new file in imagens[]); see App\Services\ImagensEquipamento.
// Without JavaScript the file input works on its own and the new photos go after the saved ones.
const TIPOS = ['image/png', 'image/jpeg'];

export default ({ guardadas = [], maximo = 10, tamanhoMaximo = 2 * 1024 * 1024 } = {}) => ({
    // { chave, url, nome, ficheiro? }: ficheiro only for new photos
    itens: guardadas.map((imagem) => ({ chave: `e:${imagem.id}`, url: imagem.url, nome: imagem.nome })),
    avisos: [],
    arrastado: null,
    proximo: 1,

    get ordem() {
        let novas = 0;
        return this.itens.map((item) => (item.ficheiro ? `n:${novas++}` : item.chave));
    },

    escolher(evento) {
        this.avisos = [];

        for (const ficheiro of evento.target.files) {
            if (! TIPOS.includes(ficheiro.type)) {
                this.avisos.push(`«${ficheiro.name}» não é PNG nem JPEG.`);
            } else if (ficheiro.size > tamanhoMaximo) {
                this.avisos.push(`«${ficheiro.name}» tem mais de 2 MB.`);
            } else if (this.itens.length >= maximo) {
                this.avisos.push(`No máximo ${maximo} imagens: «${ficheiro.name}» ficou de fora.`);
            } else {
                this.itens.push({ chave: `novo-${this.proximo++}`, url: URL.createObjectURL(ficheiro), nome: ficheiro.name, ficheiro });
            }
        }

        this.sincronizar();
    },

    mover(de, para) {
        if (para < 0 || para >= this.itens.length || de === para) {
            return;
        }
        const [item] = this.itens.splice(de, 1);
        this.itens.splice(para, 0, item);
        this.sincronizar();
    },

    remover(indice) {
        const [item] = this.itens.splice(indice, 1);
        if (item.ficheiro) {
            URL.revokeObjectURL(item.url);
        }
        this.sincronizar();
    },

    largar(indice) {
        if (this.arrastado !== null) {
            this.mover(this.arrastado, indice);
        }
        this.arrastado = null;
    },

    // The file input sends the new photos in the same order as ordem[] counts them
    sincronizar() {
        const ficheiros = new DataTransfer();
        for (const item of this.itens) {
            if (item.ficheiro) {
                ficheiros.items.add(item.ficheiro);
            }
        }
        this.$refs.ficheiros.files = ficheiros.files;
    },
});
