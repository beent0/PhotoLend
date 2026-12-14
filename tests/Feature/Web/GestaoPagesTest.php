<?php

namespace Tests\Feature\Web;

use App\Models\Emprestimo;
use App\Models\Equipamento;
use App\Models\Manutencao;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Gestor pages: reservations (#33), pickups and returns (#34), maintenance (#35) and dashboard (#36).
 * The administrador reaches them too (NavigationTest); the utilizador gets 403.
 */
class GestaoPagesTest extends TestCase
{
    use RefreshDatabase;

    private User $gestor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->gestor = User::factory()->gestor()->create();
    }

    private function reserva(string $state, $start, $end, ?Equipamento $equipamento = null, ?User $user = null): Reserva
    {
        $reserva = Reserva::factory()->create([
            'user_id' => ($user ?? User::factory()->create())->user_id,
            'state' => $state,
            'start_date' => $start,
            'end_date' => $end,
        ]);
        $reserva->equipamentos()->attach(($equipamento ?? Equipamento::factory()->create())->equipment_id);

        return $reserva;
    }

    public function test_utilizador_cannot_use_the_gestao_actions(): void
    {
        $user = User::factory()->create();
        $reserva = $this->reserva('pendente', now()->addDay(), now()->addDays(2));

        $this->actingAs($user)->post(route('gestao.reservas.approve', $reserva))->assertForbidden();
        $this->actingAs($user)->post(route('gestao.emprestimos.store'), ['reservation_id' => $reserva->reservation_id])->assertForbidden();
        $this->actingAs($user)->get(route('gestao.manutencoes.create'))->assertForbidden();

        $this->assertSame('pendente', $reserva->fresh()->state);
    }

    // #33

    public function test_reservations_page_starts_on_the_pending_ones(): void
    {
        $this->reserva('pendente', now()->addDay(), now()->addDays(2), Equipamento::factory()->create(['model' => 'Pendente-01']));
        $this->reserva('recusada', now()->addDay(), now()->addDays(2), Equipamento::factory()->create(['model' => 'Recusada-01']));

        $this->actingAs($this->gestor)->get(route('gestao.reservas.index'))
            ->assertOk()->assertSee('Pendente-01')->assertDontSee('Recusada-01');

        $this->actingAs($this->gestor)->get(route('gestao.reservas.index', ['estado' => 'todas']))
            ->assertSee('Pendente-01')->assertSee('Recusada-01');
    }

    public function test_reservations_can_be_searched_by_user(): void
    {
        $this->reserva('pendente', now()->addDay(), now()->addDays(2), Equipamento::factory()->create(['model' => 'Da-Ana']), User::factory()->create(['username' => 'ana_silva']));
        $this->reserva('pendente', now()->addDay(), now()->addDays(2), Equipamento::factory()->create(['model' => 'Do-Rui']), User::factory()->create(['username' => 'rui_costa']));

        $this->actingAs($this->gestor)->get(route('gestao.reservas.index', ['search' => 'ana']))
            ->assertSee('Da-Ana')->assertDontSee('Do-Rui');
    }

    public function test_gestor_approves_and_refuses(): void
    {
        $aprovar = $this->reserva('pendente', now()->addDay(), now()->addDays(2));
        $recusar = $this->reserva('pendente', now()->addDay(), now()->addDays(2));

        $this->actingAs($this->gestor)->post(route('gestao.reservas.approve', $aprovar))
            ->assertSessionHas('success', "Reserva #{$aprovar->reservation_id} aprovada.");
        $this->actingAs($this->gestor)->post(route('gestao.reservas.refuse', $recusar))
            ->assertSessionHas('success');

        $this->assertSame('aprovada', $aprovar->fresh()->state);
        $this->assertSame('recusada', $recusar->fresh()->state);
    }

    public function test_approve_shows_the_rule_when_the_equipment_is_taken(): void
    {
        $equipamento = Equipamento::factory()->create();
        $this->reserva('aprovada', now()->addDay(), now()->addDays(3), $equipamento);
        $pedido = $this->reserva('pendente', now()->addDays(2), now()->addDays(4), $equipamento);

        $this->actingAs($this->gestor)->post(route('gestao.reservas.approve', $pedido))
            ->assertSessionHas('error');

        $this->assertSame('pendente', $pedido->fresh()->state);
    }

    // #34

    public function test_pickup_creates_the_loan(): void
    {
        $reserva = $this->reserva('aprovada', now(), now()->addDays(2));

        $this->actingAs($this->gestor)->get(route('gestao.emprestimos.index'))
            ->assertOk()->assertSee('Registar levantamento');

        $this->actingAs($this->gestor)->post(route('gestao.emprestimos.store'), ['reservation_id' => $reserva->reservation_id])
            ->assertSessionHas('success');

        $emprestimo = $reserva->emprestimo()->sole();
        $this->assertSame($this->gestor->user_id, $emprestimo->manager_id);
        $this->assertSame('emprestado', $reserva->equipamentos()->sole()->state);
    }

    public function test_pickup_of_a_pending_reservation_is_refused(): void
    {
        $reserva = $this->reserva('pendente', now(), now()->addDays(2));

        $this->actingAs($this->gestor)->post(route('gestao.emprestimos.store'), ['reservation_id' => $reserva->reservation_id])
            ->assertSessionHas('error', 'Só é possível levantar reservas aprovadas.');

        $this->assertNull($reserva->emprestimo()->first());
    }

    public function test_return_frees_the_equipment_or_sends_it_to_maintenance(): void
    {
        $bom = Emprestimo::factory()->create(['reservation_id' => $this->reserva('aprovada', now()->subDay(), now()->addDay())->reservation_id]);
        $partido = Emprestimo::factory()->create(['reservation_id' => $this->reserva('aprovada', now()->subDay(), now()->addDay())->reservation_id]);

        $this->actingAs($this->gestor)->post(route('gestao.emprestimos.devolver', $bom), ['final_state' => 'bom'])
            ->assertSessionHas('success', 'Devolução registada. O equipamento está disponível.');
        $this->actingAs($this->gestor)->post(route('gestao.emprestimos.devolver', $partido), ['final_state' => 'danificado', 'observations' => 'Lente riscada'])
            ->assertSessionHas('success', 'Devolução registada. O equipamento foi para manutenção.');

        $this->assertSame('disponivel', $bom->reserva->equipamentos()->sole()->state);
        $this->assertSame('manutencao', $partido->reserva->equipamentos()->sole()->state);
        $this->assertSame('Lente riscada', $partido->devolucao()->sole()->observations);
    }

    public function test_return_needs_a_valid_final_state_in_its_own_error_bag(): void
    {
        $emprestimo = Emprestimo::factory()->create();

        $this->actingAs($this->gestor)->post(route('gestao.emprestimos.devolver', $emprestimo), ['final_state' => 'perdido'])
            ->assertSessionHasErrorsIn('devolucao'.$emprestimo->loan_id, 'final_state');

        $this->assertNull($emprestimo->devolucao()->first());
    }

    public function test_loan_list_marks_overdue_loans(): void
    {
        Emprestimo::factory()->create(['reservation_id' => $this->reserva('aprovada', now()->subDays(3), now()->subDay())->reservation_id]);

        $this->actingAs($this->gestor)->get(route('gestao.emprestimos.index'))
            ->assertOk()->assertSee('Em atraso')->assertSee('de atraso');
    }

    // #35

    public function test_gestor_schedules_edits_and_deletes_a_future_maintenance(): void
    {
        $equipamento = Equipamento::factory()->create();
        $inicio = now()->addDays(5)->startOfMinute();

        $this->actingAs($this->gestor)->post(route('gestao.manutencoes.store'), [
            'equipment_id' => $equipamento->equipment_id,
            'motive' => 'Limpeza do sensor',
            'start_date' => $inicio->format('Y-m-d\TH:i'),
            'end_date' => $inicio->copy()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect()->assertSessionHas('success', 'Manutenção registada.');

        $manutencao = $equipamento->manutencoes()->sole();
        $this->assertSame('disponivel', $equipamento->fresh()->state);

        $this->actingAs($this->gestor)->get(route('gestao.manutencoes.edit', $manutencao))->assertOk();
        $this->actingAs($this->gestor)->patch(route('gestao.manutencoes.update', $manutencao), [
            'motive' => 'Limpeza e calibração',
            'end_date' => $manutencao->end_date->format('Y-m-d\TH:i'),
        ])->assertSessionHas('success', 'Manutenção atualizada.');
        $this->assertSame('Limpeza e calibração', $manutencao->fresh()->motive);

        $this->actingAs($this->gestor)->delete(route('gestao.manutencoes.destroy', $manutencao))
            ->assertSessionHas('success', 'Manutenção apagada.');
        $this->assertNull(Manutencao::find($manutencao->maintenance_id));
    }

    public function test_maintenance_over_an_approved_reservation_is_refused(): void
    {
        $equipamento = Equipamento::factory()->create();
        $this->reserva('aprovada', now()->addDays(2), now()->addDays(4), $equipamento);

        $this->actingAs($this->gestor)->from(route('gestao.manutencoes.create'))->post(route('gestao.manutencoes.store'), [
            'equipment_id' => $equipamento->equipment_id,
            'motive' => 'Revisão',
            'start_date' => now()->addDays(3)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('gestao.manutencoes.create'))
            ->assertSessionHasErrors(['start_date' => 'O equipamento tem reservas aprovadas nesse período.']);

        $this->assertSame(0, $equipamento->manutencoes()->count());
    }

    public function test_maintenance_end_cannot_be_picked_before_the_start(): void
    {
        $this->travelTo(now()->setTime(9, 0));
        $manutencao = Manutencao::factory()->create(['start_date' => now()->addDays(5)->setTime(14, 30), 'end_date' => null]);

        $this->actingAs($this->gestor)->get(route('gestao.manutencoes.edit', $manutencao))
            ->assertOk()
            ->assertSee('min="'.now()->addDays(5)->setTime(14, 31)->format('Y-m-d\TH:i').'"', false);

        // On create the end follows the start in the browser (resources/js/limitar-datas.js)
        $this->actingAs($this->gestor)->get(route('gestao.manutencoes.create'))
            ->assertSee('data-depois-de="start_date"', false);
    }

    public function test_maintenance_starting_now_and_finishing_it(): void
    {
        $equipamento = Equipamento::factory()->create();

        $this->actingAs($this->gestor)->post(route('gestao.manutencoes.store'), [
            'equipment_id' => $equipamento->equipment_id,
            'motive' => 'Reparação',
            'start_date' => now()->subMinute()->format('Y-m-d\TH:i'),
        ]);
        $this->assertSame('manutencao', $equipamento->fresh()->state);

        $manutencao = $equipamento->manutencoes()->sole();
        $this->actingAs($this->gestor)->get(route('gestao.manutencoes.index'))->assertSee('Sem data de fim');

        // Já começou: não se apaga, termina-se
        $this->actingAs($this->gestor)->delete(route('gestao.manutencoes.destroy', $manutencao))->assertSessionHas('error');
        $this->actingAs($this->gestor)->post(route('gestao.manutencoes.finish', $manutencao))->assertSessionHas('success', 'Manutenção terminada.');

        $this->assertSame('disponivel', $equipamento->fresh()->state);
        $this->actingAs($this->gestor)->get(route('gestao.manutencoes.edit', $manutencao))->assertRedirect(route('gestao.manutencoes.index'));
    }

    // #36

    public function test_dashboard_shows_states_overdue_loans_and_reservations_per_user(): void
    {
        Equipamento::factory()->count(2)->create(['state' => 'disponivel']);
        Equipamento::factory()->create(['state' => 'inativo']);
        $atrasado = User::factory()->create(['username' => 'atrasado_01']);
        Emprestimo::factory()->create(['reservation_id' => $this->reserva('aprovada', now()->subDays(3), now()->subDay(), null, $atrasado)->reservation_id]);
        $this->reserva('pendente', now()->addDay(), now()->addDays(2));

        $this->actingAs($this->gestor)->get(route('gestao.painel'))
            ->assertOk()
            ->assertSee('Equipamento por estado')
            ->assertSee('Inativo')
            ->assertSee('atrasado_01')
            ->assertSee('Empréstimos em atraso')
            ->assertViewHas('pendentes', 1)
            ->assertViewHas('emAtraso', fn ($emAtraso) => $emAtraso->count() === 1)
            ->assertViewHas('porEstado', fn ($porEstado) => $porEstado['disponivel'] === 4 && $porEstado['inativo'] === 1 && $porEstado['emprestado'] === 0);
    }

    public function test_catalogue_has_no_reserve_buttons_for_gestor(): void
    {
        $equipamento = Equipamento::factory()->create();

        // The gestor browses the catalogue and checks availability, but does not reserve
        $this->actingAs($this->gestor)->get(route('catalogo.index', ['equipamentos' => [$equipamento->equipment_id]]))
            ->assertOk()
            ->assertSee($equipamento->model)
            ->assertDontSee(route('reservas.create'))
            ->assertDontSee('A juntar equipamento');

        $this->actingAs($this->gestor)->get(route('catalogo.show', [$equipamento, 'inicio' => now()->addDays(3)->format('Y-m-d\\T10:00'), 'fim' => now()->addDays(4)->format('Y-m-d\\T10:00')]))
            ->assertOk()
            ->assertSee('Disponível')
            ->assertDontSee('Reservar neste período');
    }
}
