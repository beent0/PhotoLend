import Alpine from 'alpinejs';
import { confirmacao, pedirConfirmacaoNosFormularios } from './confirmacao';
import filtrosAoVivo from './filtros-ao-vivo';
import limitarFimAoInicio from './limitar-datas';
import toasts from './toasts';

window.Alpine = Alpine;

Alpine.store('confirmacao', confirmacao);
Alpine.store('toasts', toasts);
Alpine.data('filtrosAoVivo', filtrosAoVivo);

pedirConfirmacaoNosFormularios(Alpine);
limitarFimAoInicio();

Alpine.start();
