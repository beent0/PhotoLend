// An end date (<input type="datetime-local" data-depois-de="<id of the start input>">) cannot be
// chosen before its start: its min follows the start, one minute later (periods are [start, end)).
// A min set by the server (e.g. "not in the past") is kept when it is later. The server still validates.
const UM_MINUTO = 60 * 1000;

function paraInput(data) {
    const doisDigitos = (n) => String(n).padStart(2, '0');

    return `${data.getFullYear()}-${doisDigitos(data.getMonth() + 1)}-${doisDigitos(data.getDate())}`
        + `T${doisDigitos(data.getHours())}:${doisDigitos(data.getMinutes())}`;
}

export default function limitarFimAoInicio() {
    for (const fim of document.querySelectorAll('input[data-depois-de]')) {
        const inicio = document.getElementById(fim.dataset.depoisDe);
        if (! inicio) {
            continue;
        }

        const minimoDoServidor = fim.min;
        const atualizar = () => {
            const depoisDoInicio = inicio.value ? paraInput(new Date(new Date(inicio.value).getTime() + UM_MINUTO)) : '';
            // Same format, so the later date is the larger string
            fim.min = [minimoDoServidor, depoisDoInicio].sort().at(-1);
        };

        inicio.addEventListener('input', atualizar);
        atualizar();
    }
}
