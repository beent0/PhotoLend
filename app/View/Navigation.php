<?php

namespace App\View;

use App\Enums\Role;
use App\Models\User;

/**
 * The web menu, filtered by role (#25, RNF04). One list feeds both the desktop
 * bar and the mobile menu in layouts/navigation.blade.php.
 *
 * It must match the role middleware in routes/web.php: NavigationTest opens
 * every link as each role and expects 200, so a link the user cannot open fails.
 */
class Navigation
{
    /**
     * Sections in display order. The first one (label null) goes straight in the
     * bar; the others become a dropdown named after the section.
     *
     * @return list<array{label: ?string, items: list<array{label: string, route: string, active: string}>}>
     */
    public static function for(User $user): array
    {
        // Only the utilizador reserves and borrows equipment, so only they have their own
        // reservations and loan history. Gestor and administrador manage everyone's in Gestão,
        // and their Painel is the management one (the dashboard route sends them there).
        if ($user->hasRole(Role::Utilizador)) {
            return [[
                'label' => null,
                'items' => [
                    self::item('Painel', 'dashboard'),
                    self::item('Catálogo', 'catalogo.index', 'catalogo.*'),
                    self::item('Minhas reservas', 'reservas.index', 'reservas.*'),
                    self::item('Histórico', 'historico.index', 'historico.*'),
                ],
            ]];
        }

        $sections = [[
            'label' => null,
            'items' => [
                self::item('Painel', 'gestao.painel'),
                self::item('Catálogo', 'catalogo.index', 'catalogo.*'),
            ],
        ]];

        if ($user->hasRole(Role::Gestor, Role::Administrador)) {
            $sections[] = [
                'label' => 'Gestão',
                'items' => [
                    self::item('Reservas', 'gestao.reservas.index', 'gestao.reservas.*'),
                    self::item('Levantamentos e devoluções', 'gestao.emprestimos.index', 'gestao.emprestimos.*'),
                    self::item('Manutenções', 'gestao.manutencoes.index', 'gestao.manutencoes.*'),
                ],
            ];
        }

        if ($user->isAdmin()) {
            $sections[] = [
                'label' => 'Administração',
                'items' => [
                    self::item('Categorias', 'admin.categorias.index', 'admin.categorias.*'),
                    self::item('Equipamentos', 'admin.equipamentos.index', 'admin.equipamentos.*'),
                    self::item('Utilizadores', 'admin.utilizadores.index', 'admin.utilizadores.*'),
                ],
            ];
        }

        return $sections;
    }

    /**
     * @param  string|null  $active  route name pattern that highlights the link; defaults to the route itself
     * @return array{label: string, route: string, active: string}
     */
    private static function item(string $label, string $route, ?string $active = null): array
    {
        return ['label' => $label, 'route' => $route, 'active' => $active ?? $route];
    }
}
