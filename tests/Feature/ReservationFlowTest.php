<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\Rental;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservationFlowTest extends TestCase
{
    use RefreshDatabase;

    private function cliente(): User
    {
        return User::factory()->create(['papel' => 'Cliente']);
    }

    private function equipamento(int $stock = 5): Equipment
    {
        $resp = User::factory()->create(['papel' => 'Responsável']);
        return Equipment::factory()->create([
            'stock' => $stock, 'disponivel' => true, 'users_id_user' => $resp->id,
        ]);
    }

    private function dados(Equipment $eq, int $qtd = 1): array
    {
        return [
            'equipments_id_equipment' => $eq->id,
            'quantidade' => $qtd,
            'dataInicio' => now()->addDay()->toDateString(),
            'dataFim' => now()->addDays(3)->toDateString(),
        ];
    }

    public function test_full_flow(): void
    {
        $user = $this->cliente();
        $eq1 = $this->equipamento(2);
        $eq2 = $this->equipamento(5);

        $this->actingAs($user)->get("/equipamentos/{$eq1->id}")->assertSee("/equipamentos/{$eq1->id}/reservar");
        $this->actingAs($user)->get("/equipamentos/{$eq1->id}/reservar")->assertOk()->assertSee('Confirmar Reserva');

        // first rental creates the reservation; the period is now full but the total stock doesn't change
        $this->actingAs($user)->post('/alugueres', $this->dados($eq1, 2))->assertRedirect('/reservas/ativa');
        $this->assertSame(1, Reservation::count());
        $this->assertSame(2, $eq1->fresh()->stock);
        $this->assertSame(0, $eq1->fresh()->stockDisponivelEntre(now()->addDay(), now()->addDays(3)));
        $this->assertTrue((bool) $eq1->fresh()->disponivel);

        // over-stock rejected
        $this->actingAs($user)->post('/alugueres', $this->dados($eq2, 9))->assertSessionHas('msg');
        $this->assertSame(1, Rental::count());

        // second rental goes into the same reservation
        $this->actingAs($user)->post('/alugueres', $this->dados($eq2, 2));
        $this->assertSame(1, Reservation::count());
        $this->assertSame(2, Rental::count());

        $this->actingAs($user)->get('/reservas/ativa')->assertOk()
            ->assertSee($eq1->nome)->assertSee($eq2->nome)->assertSee('Cancelar reserva completa');

        // cancel one rental frees the period
        $r1 = Rental::where('equipments_id_equipment', $eq1->id)->first();
        $this->actingAs($user)->from('/reservas/ativa')->delete("/alugueres/{$r1->id}")->assertRedirect('/reservas/ativa');
        $this->assertSame(2, $eq1->fresh()->stock);
        $this->assertSame(2, $eq1->fresh()->stockDisponivelEntre(now()->addDay(), now()->addDays(3)));

        // another client cannot touch it
        $other = $this->cliente();
        $res = Reservation::first();
        $this->actingAs($other)->delete("/reservas/{$res->id}")->assertForbidden();

        // cancel whole reservation
        $this->actingAs($user)->delete("/reservas/{$res->id}")->assertRedirect('/equipamentos');
        $this->assertSame(0, Reservation::count());
        $this->assertSame(0, Rental::count());
        $this->assertSame(5, $eq2->fresh()->stock);
        $this->actingAs($user)->get('/reservas/ativa')->assertSee('Não tens nenhuma reserva ativa');
    }

    public function test_cancelling_last_rental_removes_reservation(): void
    {
        $user = $this->cliente();
        $eq = $this->equipamento();
        $this->actingAs($user)->post('/alugueres', $this->dados($eq));
        $this->actingAs($user)->delete('/alugueres/' . Rental::first()->id);
        $this->assertSame(0, Reservation::count());
    }

    public function test_picked_up_rental_cannot_be_cancelled(): void
    {
        $user = $this->cliente();
        $eq = $this->equipamento();
        $this->actingAs($user)->post('/alugueres', $this->dados($eq));
        $rental = Rental::first();
        $rental->equipmentReturn->forceFill(['estado' => 'Ativo'])->save();
        $this->actingAs($user)->delete("/alugueres/{$rental->id}");
        $this->assertSame(1, Rental::count());
    }

    public function test_non_clients_cannot_reserve(): void
    {
        $eq = $this->equipamento();
        $admin = User::factory()->create(['papel' => 'Administrador']);
        $this->actingAs($admin)->get("/equipamentos/{$eq->id}/reservar")->assertForbidden();
        $this->actingAs($admin)->post('/alugueres', $this->dados($eq))->assertForbidden();
    }

    public function test_client_dashboard_lists_previous_reservations(): void
    {
        $user = $this->cliente();
        $eq = $this->equipamento();
        $old = Reservation::factory()->create(['users_id_user' => $user->id, 'concluded' => true, 'data_reserva' => now()->subMonth()]);
        Rental::factory()->create(['reservations_id_reservation' => $old->id, 'equipments_id_equipment' => $eq->id]);
        $this->actingAs($user)->post('/alugueres', $this->dados($eq));
        $active = Reservation::activeFor($user);

        $this->actingAs($user)->get('/dashboard')->assertOk()
            ->assertSee('Reservas anteriores')
            ->assertSee("/reservas/{$old->id}")
            ->assertSee('Gerir reserva')
            ->assertDontSee("/reservas/{$active->id}\"", false);

        $this->actingAs($user)->get("/reservas/{$old->id}")->assertOk()->assertSee('Concluída')->assertSee($eq->nome);
        $this->actingAs($this->cliente())->get("/reservas/{$old->id}")->assertForbidden();
    }

    public function test_responsavel_changes_rental_state(): void
    {
        $user = $this->cliente();
        $eq = $this->equipamento(3);
        $owner = $eq->user;
        $this->actingAs($user)->post('/alugueres', $this->dados($eq, 2));
        $rental = Rental::first();
        // only reserved, not picked up: nothing is occupied yet
        $this->assertSame(3, $eq->fresh()->stock);
        $this->assertSame(3, $eq->fresh()->stockDisponivelAgora());

        $this->actingAs($owner)->get('/dashboard')->assertOk()
            ->assertSee('Alugueres dos teus equipamentos')->assertSee($user->name);

        // other responsável cannot change it
        $outro = User::factory()->create(['papel' => 'Responsável']);
        $this->actingAs($outro)->patch("/alugueres/{$rental->id}/estado", ['estado' => 'Ativo'])->assertForbidden();
        $this->actingAs($owner)->patch("/alugueres/{$rental->id}/estado", ['estado' => 'Inventado'])->assertSessionHasErrors('estado');

        $this->actingAs($owner)->patch("/alugueres/{$rental->id}/estado", ['estado' => 'Ativo'])->assertRedirect('/dashboard');
        $this->assertSame('Ativo', $rental->fresh()->estado());
        $this->assertFalse($rental->fresh()->isCancelable());
        $this->assertSame(1, $eq->fresh()->stockDisponivelAgora());

        // returned → units free again, reservation concluded, no longer active
        $this->actingAs($owner)->patch("/alugueres/{$rental->id}/estado", ['estado' => 'Devolvido']);
        $this->assertSame(3, $eq->fresh()->stockDisponivelAgora());
        $this->assertTrue((bool) Reservation::first()->concluded);
        $this->assertNull(Reservation::activeFor($user));

        // undo the return → units occupied again, reservation reopened
        $this->actingAs($owner)->patch("/alugueres/{$rental->id}/estado", ['estado' => 'Atrasado']);
        $this->assertSame(1, $eq->fresh()->stockDisponivelAgora());
        $this->assertFalse((bool) Reservation::first()->concluded);
    }
}
