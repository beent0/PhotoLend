import Alpine from 'alpinejs';
import { confirmacao, pedirConfirmacaoNosFormularios } from './confirmacao';
import limitarFimAoInicio from './limitar-datas';
import toasts from './toasts';

window.Alpine = Alpine;

Alpine.store('confirmacao', confirmacao);
Alpine.store('toasts', toasts);

pedirConfirmacaoNosFormularios(Alpine);
limitarFimAoInicio();

Alpine.start();
