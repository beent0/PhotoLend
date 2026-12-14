<?php

namespace App\View;

use App\Models\Emprestimo;
use App\Models\Manutencao;

/**
 * Portuguese labels and badge colours for the state values stored in the database.
 * The values themselves (e.g. 'disponivel') are defined by the business layer (report, section 6).
 */
class Estado
{
    /**
     * @var array<string, array<string, array{0: string, 1: string}>>
     */
    private const ESTADOS = [
        'equipamento' => [
            'disponivel' => ['Disponível', 'green'],
            'emprestado' => ['Emprestado', 'blue'],
            'manutencao' => ['Em manutenção', 'amber'],
            'inativo' => ['Inativo', 'gray'],
        ],
        'reserva' => [
            'pendente' => ['Pendente', 'amber'],
            'aprovada' => ['Aprovada', 'green'],
            'recusada' => ['Recusada', 'red'],
            'cancelada' => ['Cancelada', 'gray'],
        ],
        'devolucao' => [
            'bom' => ['Bom', 'green'],
            'danificado' => ['Danificado', 'red'],
            'incompleto' => ['Incompleto', 'amber'],
        ],
        'emprestimo' => [
            'em_curso' => ['Em curso', 'blue'],
            'em_atraso' => ['Em atraso', 'red'],
            'devolvido' => ['Devolvido', 'green'],
            'devolvido_atraso' => ['Devolvido com atraso', 'amber'],
        ],
        'manutencao' => [
            'agendada' => ['Agendada', 'blue'],
            'em_curso' => ['Em curso', 'amber'],
            'terminada' => ['Terminada', 'gray'],
        ],
        'papel' => [
            'utilizador' => ['Utilizador', 'gray'],
            'gestor' => ['Gestor', 'blue'],
            'administrador' => ['Administrador', 'indigo'],
        ],
    ];

    public static function label(string $tipo, ?string $valor): string
    {
        return self::ESTADOS[$tipo][$valor][0] ?? (string) $valor;
    }

    public static function cor(string $tipo, ?string $valor): string
    {
        return self::ESTADOS[$tipo][$valor][1] ?? 'gray';
    }

    /**
     * Situation of a loan, from the same dates the business layer uses (RN07: overdue
     * when the reservation's end_date has passed and there is no return).
     */
    public static function doEmprestimo(Emprestimo $emprestimo): string
    {
        $fim = $emprestimo->reserva->end_date;

        if ($emprestimo->devolucao) {
            return $emprestimo->devolucao->returned_at->gt($fim) ? 'devolvido_atraso' : 'devolvido';
        }

        return $fim->lt(now()) ? 'em_atraso' : 'em_curso';
    }

    /**
     * Situation of a maintenance; the same checks as Manutencao::finish() and canBeDeleted().
     */
    public static function daManutencao(Manutencao $manutencao): string
    {
        if ($manutencao->end_date !== null && $manutencao->end_date->lte(now())) {
            return 'terminada';
        }

        return $manutencao->start_date->gt(now()) ? 'agendada' : 'em_curso';
    }

    /**
     * Value => label, for <select> options.
     *
     * @return array<string, string>
     */
    public static function opcoes(string $tipo): array
    {
        return array_map(fn (array $estado) => $estado[0], self::ESTADOS[$tipo]);
    }
}
