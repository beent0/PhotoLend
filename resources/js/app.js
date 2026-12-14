import Alpine from 'alpinejs';
import { confirmacao, pedirConfirmacaoNosFormularios } from './confirmacao';
import filtrosAoVivo from './filtros-ao-vivo';
import imagensEquipamento from './imagens-equipamento';
import limitarFimAoInicio from './limitar-datas';
import novaReserva from './nova-reserva';
import toasts from './toasts';

window.Alpine = Alpine;

Alpine.store('confirmacao', confirmacao);
Alpine.store('toasts', toasts);
Alpine.data('filtrosAoVivo', filtrosAoVivo);
Alpine.data('imagensEquipamento', imagensEquipamento);
Alpine.data('novaReserva', novaReserva);

pedirConfirmacaoNosFormularios(Alpine);
limitarFimAoInicio();

Alpine.start();
