<?php

namespace Tests\Feature\Web;

use App\Models\Categoria;
use App\Models\Devolucao;
use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Web pages of every logged-in user: home (#26), catalogue (#27, #28), reservations (#29, #30),
 * history (#31), dashboard (#32) and Portuguese validation messages (#40).
 */
class UserPagesTest extends TestCase
{
    use RefreshDatabase;

    private function reserva(User $user, array $equipamentos, string $state, $start, $end): Reserva
    {
        $reserva = Reserva::factory()->create([
            'user_id' => $user->user_id,
            'state' => $state,
            'start_date' => $start,
            'end_date' => $end,
        ]);
        $reserva->equipamentos()->attach(collect($equipamentos)->map->getKey()->all());

        return $reserva;
    }

    // #26

    public function test_home_page_invites_guests_to_log_in_or_register(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('PhotoLend')
            ->assertSee(route('login'))
            ->assertSee(route('register'))
            ->assertDontSee('Laravel');
    }

    public function test_home_page_sends_logged_in_users_to_their_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertOk()
            ->assertSee('Ir para o painel')
            ->assertSee(route('dashboard'));
    }

    public function test_home_page_shows_categories_without_counting_inactive_equipment(): void
    {
        $luz = Categoria::factory()->create(['category_name' => 'Iluminação']);
        Equipamento::factory()->create(['category_id' => $luz->category_id, 'state' => 'disponivel']);
        Equipamento::factory()->create(['category_id' => $luz->category_id, 'state' => 'emprestado']);
        Equipamento::factory()->create(['category_id' => $luz->category_id, 'state' => 'inativo']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Iluminação')
            ->assertSee('2 equipamentos')
            ->assertSee(route('catalogo.index', ['categoria' => $luz->category_id]));
    }

    public function test_home_page_shows_the_photo_of_an_available_equipment(): void
    {
        $categoria = Categoria::factory()->create();
        // Not available: never the big photo, even with a photo (it is created first, so it would be picked first)
        $emprestado = Equipamento::factory()->create(['category_id' => $categoria->category_id, 'model' => 'Emprestado', 'state' => 'emprestado']);
        $emprestado->imagens()->create(['path' => 'equipamentos/E.jpg', 'position' => 0]);
        $livre = Equipamento::factory()->create(['category_id' => $categoria->category_id, 'model' => 'Livre', 'state' => 'disponivel']);
        $livre->imagens()->create(['path' => 'equipamentos/L.jpg', 'position' => 0]);

        $this->get('/')
            ->assertOk()
            // The big photo comes first; the borrowed one only appears later, in its category
            ->assertSeeInOrder(['equipamentos/L.jpg', 'Livre', '· disponível', 'equipamentos/E.jpg']);
    }

    // #27

    public function test_catalogue_searches_by_brand_model_serial_and_category(): void
    {
        $camaras = Categoria::factory()->create(['category_name' => 'Câmaras']);
        $audio = Categoria::factory()->create(['category_name' => 'Áudio']);
        Equipamento::factory()->create(['category_id' => $camaras->category_id, 'brand' => 'Canon', 'model' => 'EOS R6']);
        Equipamento::factory()->create(['category_id' => $audio->category_id, 'brand' => 'Rode', 'model' => 'VideoMic']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('catalogo.index', ['search' => 'canon']))
            ->assertOk()->assertSee('EOS R6')->assertDontSee('VideoMic');

        $this->actingAs($user)->get(route('catalogo.index', ['search' => 'Áudio']))
            ->assertSee('VideoMic')->assertDontSee('EOS R6');

        $this->actingAs($user)->get(route('catalogo.index', ['categoria' => $camaras->category_id]))
            ->assertSee('EOS R6')->assertDontSee('VideoMic');
    }

    public function test_live_search_gets_only_the_results(): void
    {
        Equipamento::factory()->create(['brand' => 'Canon', 'model' => 'EOS R6']);
        Equipamento::factory()->create(['brand' => 'Rode', 'model' => 'VideoMic']);

        $this->actingAs(User::factory()->create())
            ->get(route('catalogo.index', ['search' => 'canon']), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json, text/html'])
            ->assertOk()
            ->assertSee('id="resultados"', false)
            ->assertSee('EOS R6')
            ->assertDontSee('VideoMic')
            // Sem o layout nem o formulário
            ->assertDontSee('role="search"', false)
            ->assertDontSee('<html', false);
    }

    public function test_live_search_gets_the_period_error_as_json(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('catalogo.index', [
                'inicio' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'fim' => now()->addDays(2)->format('Y-m-d\TH:i'),
            ]), ['X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'application/json, text/html'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['fim' => 'A data de fim tem de ser posterior à data de início.']);
    }

    public function test_catalogue_hides_inactive_equipment_from_utilizadores_only(): void
    {
        Equipamento::factory()->create(['model' => 'Antiga-01', 'state' => 'inativo']);

        $this->actingAs(User::factory()->create())->get(route('catalogo.index'))
            ->assertOk()->assertDontSee('Antiga-01');

        $this->actingAs(User::factory()->gestor()->create())->get(route('catalogo.index'))
            ->assertOk()->assertSee('Antiga-01');
    }

    public function test_catalogue_shows_the_state_in_portuguese(): void
    {
        Equipamento::factory()->create(['state' => 'manutencao']);

        $this->actingAs(User::factory()->create())->get(route('catalogo.index'))
            ->assertSee('Em manutenção');
    }

    // #28

    public function test_catalogue_period_filter_keeps_only_available_equipment(): void
    {
        $livre = Equipamento::factory()->create(['model' => 'Livre-01']);
        $reservado = Equipamento::factory()->create(['model' => 'Reservado-01']);
        $emManutencao = Equipamento::factory()->create(['model' => 'Manutencao-01']);
        $this->reserva(User::factory()->create(), [$reservado], 'aprovada', now()->addDays(2), now()->addDays(4));
        Manutencao::factory()->create(['equipment_id' => $emManutencao->equipment_id, 'start_date' => now()->addDay(), 'end_date' => null]);

        $this->actingAs(User::factory()->create())
            ->get(route('catalogo.index', [
                'inicio' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'fim' => now()->addDays(5)->format('Y-m-d\TH:i'),
            ]))
            ->assertOk()
            ->assertSee('Livre-01')
            ->assertDontSee('Reservado-01')
            ->assertDontSee('Manutencao-01')
            ->assertSee('1 equipamento disponível');
    }

    public function test_period_needs_an_end_after_the_start(): void
    {
        $this->actingAs(User::factory()->create())
            ->from(route('catalogo.index'))
            ->get(route('catalogo.index', [
                'inicio' => now()->addDays(3)->format('Y-m-d\TH:i'),
                'fim' => now()->addDays(2)->format('Y-m-d\TH:i'),
            ]))
            ->assertRedirect(route('catalogo.index'))
            ->assertSessionHasErrors(['fim' => 'A data de fim tem de ser posterior à data de início.']);
    }

    public function test_equipment_page_explains_why_it_is_not_available(): void
    {
        // The form sends whole minutes, so the dates here are whole minutes too
        $agora = now()->startOfMinute();
        $equipamento = Equipamento::factory()->create();
        $this->reserva(User::factory()->create(), [$equipamento], 'aprovada', $agora->copy()->addDays(2), $agora->copy()->addDays(4));
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('catalogo.show', [$equipamento, 'inicio' => $agora->copy()->addDays(3)->format('Y-m-d\TH:i'), 'fim' => $agora->copy()->addDays(5)->format('Y-m-d\TH:i')]))
            ->assertOk()
            ->assertSee('Indisponível')
            ->assertSee('Já tem uma reserva aprovada');

        $this->actingAs($user)
            ->get(route('catalogo.show', [$equipamento, 'inicio' => $agora->copy()->addDays(4)->format('Y-m-d\TH:i'), 'fim' => $agora->copy()->addDays(6)->format('Y-m-d\TH:i')]))
            ->assertOk()
            ->assertSee('Disponível de')
            ->assertSee('Reservar neste período');
    }

    public function test_inactive_equipment_page_is_not_found_for_utilizadores(): void
    {
        $equipamento = Equipamento::factory()->create(['state' => 'inativo']);

        $this->actingAs(User::factory()->create())->get(route('catalogo.show', $equipamento))->assertNotFound();
        $this->actingAs(User::factory()->administrador()->create())->get(route('catalogo.show', $equipamento))->assertOk();
    }

    // #29

    public function test_create_page_shows_only_the_equipment_chosen_in_the_catalogue(): void
    {
        $escolhido = Equipamento::factory()->create(['model' => 'Escolhido-01']);
        Equipamento::factory()->create(['model' => 'Outro-01']);
        $inativo = Equipamento::factory()->create(['model' => 'Inativo-01', 'state' => 'inativo']);

        $this->actingAs(User::factory()->create())
            ->get(route('reservas.create', ['equipamentos' => [$escolhido->equipment_id, $inativo->equipment_id], 'inicio' => '2030-01-10T10:00', 'fim' => '2030-01-12T10:00']))
            ->assertOk()
            ->assertSee('value="2030-01-10T10:00"', false)
            ->assertSee('value="2030-01-12T10:00"', false)
            ->assertSee('Escolhido-01')
            ->assertSee('<input type="hidden" name="equipamentos[]" value="'.$escolhido->equipment_id.'">', false)
            ->assertDontSee('Outro-01')
            ->assertDontSee('Inativo-01')
            // "Adicionar equipamento" opens the catalogue with the selection and the period
            ->assertSee(e(route('catalogo.index', ['inicio' => '2030-01-10T10:00', 'fim' => '2030-01-12T10:00', 'equipamentos' => [$escolhido->equipment_id]])), false)
            ->assertSee('Adicionar equipamento');
    }

    public function test_reservation_dates_cannot_be_picked_in_the_past_or_before_the_start(): void
    {
        $this->travelTo(now()->setTime(9, 15));

        $this->actingAs(User::factory()->create())->get(route('reservas.create'))
            ->assertOk()
            ->assertSee('min="'.now()->format('Y-m-d\TH:i').'"', false)
            ->assertSee('data-depois-de="start_date"', false);
    }

    public function test_create_page_without_equipment_points_to_the_catalogue(): void
    {
        Equipamento::factory()->create(['model' => 'Qualquer-01']);

        $this->actingAs(User::factory()->create())->get(route('reservas.create'))
            ->assertOk()
            ->assertSee('Ainda não escolheu equipamento.')
            ->assertDontSee('Qualquer-01')
            ->assertDontSee('name="equipamentos[]"', false);
    }

    public function test_catalogue_adds_to_the_reservation_being_made(): void
    {
        $escolhido = Equipamento::factory()->create(['model' => 'Escolhido-01']);
        $outro = Equipamento::factory()->create(['model' => 'Outro-01']);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('catalogo.index', ['equipamentos' => [$escolhido->equipment_id]]))
            ->assertOk()
            ->assertSee('A juntar equipamento a uma nova reserva')
            ->assertSee('Na reserva')
            ->assertSee('Adicionar')
            ->assertSee(e(route('reservas.create', ['equipamentos' => [$escolhido->equipment_id, $outro->equipment_id]])), false)
            // The live search keeps the selection
            ->assertSee('<input type="hidden" name="equipamentos[]" value="'.$escolhido->equipment_id.'">', false);

        // From the equipment page too
        $this->actingAs($user)->get(route('catalogo.show', [$outro, 'equipamentos' => [$escolhido->equipment_id], 'inicio' => '2030-01-10T10:00', 'fim' => '2030-01-12T10:00']))
            ->assertOk()
            ->assertSee('Adicionar à reserva')
            ->assertSee(e(route('reservas.create', ['equipamentos' => [$escolhido->equipment_id, $outro->equipment_id], 'inicio' => '2030-01-10T10:00', 'fim' => '2030-01-12T10:00'])), false);

        // Without a selection the catalogue says "Reservar"
        $this->actingAs($user)->get(route('catalogo.index'))
            ->assertDontSee('A juntar equipamento a uma nova reserva')
            ->assertDontSee('Na reserva');
    }

    public function test_failed_reservation_keeps_the_chosen_equipment(): void
    {
        $user = User::factory()->create();
        $equipamento = Equipamento::factory()->create(['model' => 'Escolhido-01']);

        $this->actingAs($user)->from(route('reservas.create'))->post(route('reservas.store'), [
            'equipamentos' => [$equipamento->equipment_id],
            'start_date' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'end_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('reservas.create'));

        $this->actingAs($user)->get(route('reservas.create'))
            ->assertSee('Escolhido-01')
            ->assertSee('A data de fim tem de ser posterior');
    }

    public function test_user_creates_a_pending_reservation(): void
    {
        $user = User::factory()->create();
        $equipamento = Equipamento::factory()->create();

        $this->actingAs($user)->post(route('reservas.store'), [
            'equipamentos' => [$equipamento->equipment_id],
            'start_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'end_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'observations' => 'Curta-metragem',
        ])->assertRedirect(route('reservas.index'))->assertSessionHas('success');

        $reserva = $user->reservas()->sole();
        $this->assertSame('pendente', $reserva->state);
        $this->assertSame([$equipamento->equipment_id], $reserva->equipamentos->modelKeys());
    }

    public function test_reservation_rules_come_back_as_form_errors(): void
    {
        $user = User::factory()->create();
        $ocupado = Equipamento::factory()->create();
        $this->reserva(User::factory()->create(), [$ocupado], 'aprovada', now()->addDays(1), now()->addDays(3));

        // equipamento indisponível (RN01)
        $this->actingAs($user)->from(route('reservas.create'))->post(route('reservas.store'), [
            'equipamentos' => [$ocupado->equipment_id],
            'start_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
            'end_date' => now()->addDays(4)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('reservas.create'))->assertSessionHasErrors('equipamentos');

        // início no passado
        $this->actingAs($user)->post(route('reservas.store'), [
            'equipamentos' => [Equipamento::factory()->create()->equipment_id],
            'start_date' => now()->subDay()->format('Y-m-d\TH:i'),
            'end_date' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['start_date' => 'A data de início não pode ser no passado.']);

        // sem equipamento (#40: mensagem em português)
        $this->actingAs($user)->post(route('reservas.store'), [
            'start_date' => now()->addDay()->format('Y-m-d\TH:i'),
            'end_date' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors(['equipamentos' => 'Selecione pelo menos um equipamento.']);

        $this->assertSame(0, $user->reservas()->count());
    }

    // #30

    public function test_my_reservations_lists_only_mine(): void
    {
        $eu = User::factory()->create();
        $outro = User::factory()->create();
        $minha = $this->reserva($eu, [Equipamento::factory()->create(['model' => 'Minha-01'])], 'pendente', now()->addDay(), now()->addDays(2));
        $this->reserva($outro, [Equipamento::factory()->create(['model' => 'Outra-01'])], 'pendente', now()->addDay(), now()->addDays(2));

        $this->actingAs($eu)->get(route('reservas.index'))
            ->assertOk()
            ->assertSee('Minha-01')
            ->assertDontSee('Outra-01')
            ->assertSee(route('reservas.destroy', $minha));
    }

    public function test_new_reservation_buttons_go_to_the_catalogue(): void
    {
        $user = User::factory()->create();

        foreach (['dashboard', 'reservas.index'] as $pagina) {
            $this->actingAs($user)->get(route($pagina))
                ->assertOk()
                ->assertSee('<a href="'.route('catalogo.index').'"', false)
                ->assertDontSee('href="'.route('reservas.create').'"', false);
        }
    }

    public function test_cancel_asks_in_our_own_dialog(): void
    {
        $user = User::factory()->create();
        $reserva = $this->reserva($user, [Equipamento::factory()->create()], 'pendente', now()->addDay(), now()->addDays(2));

        $this->actingAs($user)->get(route('reservas.index'))
            ->assertOk()
            ->assertSee('data-confirmar="Cancelar a reserva #'.$reserva->reservation_id.'?"', false)
            ->assertSee('data-confirmar-botao="Cancelar reserva"', false)
            // The dialog is in the layout; the browser confirm() is not used
            ->assertSee('id="confirmacao-mensagem"', false)
            ->assertDontSee('confirm(', false);
    }

    public function test_user_cancels_own_reservation(): void
    {
        $user = User::factory()->create();
        $reserva = $this->reserva($user, [Equipamento::factory()->create()], 'aprovada', now()->addDay(), now()->addDays(2));

        $this->actingAs($user)->from(route('reservas.index'))
            ->delete(route('reservas.destroy', $reserva))
            ->assertRedirect(route('reservas.index'))
            ->assertSessionHas('success', 'Reserva cancelada.');

        $this->assertSame('cancelada', $reserva->fresh()->state);
    }

    public function test_user_cannot_cancel_someone_elses_reservation(): void
    {
        $reserva = $this->reserva(User::factory()->create(), [Equipamento::factory()->create()], 'pendente', now()->addDay(), now()->addDays(2));

        $this->actingAs(User::factory()->create())
            ->delete(route('reservas.destroy', $reserva))
            ->assertForbidden();

        $this->assertSame('pendente', $reserva->fresh()->state);
    }

    public function test_picked_up_reservation_cannot_be_cancelled(): void
    {
        $user = User::factory()->create();
        $reserva = $this->reserva($user, [Equipamento::factory()->create()], 'aprovada', now()->subDay(), now()->addDay());
        Emprestimo::factory()->create(['reservation_id' => $reserva->reservation_id]);

        $this->actingAs($user)->delete(route('reservas.destroy', $reserva))
            ->assertSessionHas('error', 'Não é possível cancelar uma reserva já levantada.');

        $this->assertSame('aprovada', $reserva->fresh()->state);
    }

    // #31

    public function test_history_shows_my_loans_with_their_situation(): void
    {
        $user = User::factory()->create();
        $atrasada = $this->reserva($user, [Equipamento::factory()->create(['model' => 'Atrasada-01'])], 'aprovada', now()->subDays(5), now()->subDay());
        Emprestimo::factory()->create(['reservation_id' => $atrasada->reservation_id, 'picked_up_at' => now()->subDays(5)]);
        $devolvida = $this->reserva($user, [Equipamento::factory()->create(['model' => 'Devolvida-01'])], 'aprovada', now()->subDays(9), now()->subDays(7));
        $emprestimo = Emprestimo::factory()->create(['reservation_id' => $devolvida->reservation_id, 'picked_up_at' => now()->subDays(9)]);
        Devolucao::factory()->create(['loan_id' => $emprestimo->loan_id, 'returned_at' => now()->subDays(8), 'final_state' => 'bom']);
        $alheia = $this->reserva(User::factory()->create(), [Equipamento::factory()->create(['model' => 'Alheia-01'])], 'aprovada', now()->subDay(), now()->addDay());
        Emprestimo::factory()->create(['reservation_id' => $alheia->reservation_id]);

        $this->actingAs($user)->get(route('historico.index'))
            ->assertOk()
            ->assertSee('Atrasada-01')
            ->assertSee('Em atraso')
            ->assertSee('Devolvida-01')
            ->assertSee('Devolvido')
            ->assertDontSee('Alheia-01');
    }

    // #32

    public function test_dashboard_shows_active_reservations_and_overdue_loans(): void
    {
        $user = User::factory()->create();
        $this->reserva($user, [Equipamento::factory()->create(['model' => 'Futura-01'])], 'pendente', now()->addDay(), now()->addDays(2));
        $atrasada = $this->reserva($user, [Equipamento::factory()->create(['model' => 'Atrasada-01'])], 'aprovada', now()->subDays(3), now()->subDay());
        Emprestimo::factory()->create(['reservation_id' => $atrasada->reservation_id]);

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Futura-01')
            ->assertSee('Atrasada-01')
            ->assertSee('Tem um empréstimo em atraso.');
    }

    // #40

    public function test_validation_messages_are_in_portuguese(): void
    {
        $this->post('/register', ['username' => '', 'email' => 'nao-e-email', 'password' => 'curta', 'password_confirmation' => 'outra'])
            ->assertSessionHasErrors([
                'username' => 'O campo nome de utilizador é obrigatório.',
                'email' => 'O campo email tem de ser um endereço de email válido.',
            ]);
    }
}
