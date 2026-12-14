<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

/**
 * Base for the Web controllers. The business rules live in the models and throw
 * ValidationException with a Portuguese message; forms show it next to the field,
 * and one-click actions on a list show it as a flash message.
 */
abstract class WebController extends Controller
{
    /**
     * Run a one-click action and go back with its success message, or with the rule that refused it.
     */
    protected function executar(callable $acao, string $sucesso): RedirectResponse
    {
        try {
            $acao();
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('success', $sucesso);
    }
}
