<?php

namespace App\Enums;

/**
 * User roles, stored as strings in users.role (RNF04).
 */
enum Role: string
{
    case Utilizador = 'utilizador';
    case Gestor = 'gestor';
    case Administrador = 'administrador';
}
