<?php

namespace Tests\Feature\Web;

use App\Models\Categoria;
use App\Models\Equipamento;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Photos of an equipment (#38): the admin adds, orders and removes them; the first is the
 * cover the utilizador sees in the catalogue.
 */
class EquipamentoImagensTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->admin = User::factory()->administrador()->create();
    }

    // A real 1×1 JPEG: the local GD has no JPEG support, so fake()->image() cannot make one
    private function jpeg(string $nome): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($nome, base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='));
    }

    /**
     * @return array<string, mixed>
     */
    private function dados(array $extra = []): array
    {
        return [
            'category_id' => Categoria::factory()->create()->category_id,
            'brand' => 'Sony',
            'model' => 'A7 IV',
            'serial_number' => 'SN-SONY-'.fake()->unique()->numberBetween(1000, 9999),
            'state' => 'disponivel',
            ...$extra,
        ];
    }

    public function test_new_equipment_keeps_the_photos_in_the_chosen_order(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('frente.png'), $this->jpeg('lado.jpg')],
            // The second file is the cover
            'com_ordem' => '1',
            'ordem' => ['n:1', 'n:0'],
        ]))->assertRedirect(route('catalogo.index'))->assertSessionHasNoErrors();

        $imagens = Equipamento::sole()->imagens;

        $this->assertCount(2, $imagens);
        $this->assertStringEndsWith('.jpg', $imagens[0]->path);
        $this->assertStringEndsWith('.png', $imagens[1]->path);
        Storage::disk('public')->assertExists($imagens->pluck('path')->all());
    }

    public function test_without_an_order_new_photos_go_after_the_saved_ones(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('a.png')],
        ]));
        $equipamento = Equipamento::sole();
        $primeira = $equipamento->imagens->sole();

        $this->actingAs($this->admin)->put(route('admin.equipamentos.update', $equipamento), [
            ...$this->dados(['serial_number' => $equipamento->serial_number, 'category_id' => $equipamento->category_id]),
            'imagens' => [UploadedFile::fake()->image('b.png')],
        ])->assertSessionHasNoErrors();

        $imagens = $equipamento->fresh()->imagens;
        $this->assertCount(2, $imagens);
        $this->assertTrue($imagens[0]->is($primeira));
    }

    public function test_admin_reorders_and_removes_saved_photos(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png'), UploadedFile::fake()->image('c.png')],
        ]));
        $equipamento = Equipamento::sole();
        [$a, $b, $c] = $equipamento->imagens->all();

        // c becomes the cover, a stays, b is removed
        $this->actingAs($this->admin)->put(route('admin.equipamentos.update', $equipamento), [
            ...$this->dados(['serial_number' => $equipamento->serial_number, 'category_id' => $equipamento->category_id]),
            'com_ordem' => '1',
            'ordem' => ["e:{$c->image_id}", "e:{$a->image_id}"],
        ])->assertSessionHasNoErrors();

        $this->assertSame([$c->image_id, $a->image_id], $equipamento->fresh()->imagens->pluck('image_id')->all());
        Storage::disk('public')->assertMissing($b->path);
        Storage::disk('public')->assertExists([$a->path, $c->path]);
    }

    public function test_only_png_or_jpeg_up_to_2_mb(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('animacao.gif'), UploadedFile::fake()->image('grande.png')->size(3000)],
        ]))->assertSessionHasErrors([
            'imagens.0' => 'A 1.ª imagem tem de ser PNG ou JPEG.',
            'imagens.1' => 'A 2.ª imagem tem mais de 2 MB.',
        ]);

        $this->assertSame(0, Equipamento::count());
    }

    public function test_at_most_ten_photos(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => array_map(fn ($i) => UploadedFile::fake()->image("$i.png"), range(1, 11)),
        ]))->assertSessionHasErrors(['imagens' => 'No máximo 10 imagens por equipamento.']);
    }

    public function test_an_order_cannot_take_photos_from_another_equipment(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('outro.png')],
        ]));
        $alheia = Equipamento::sole()->imagens->sole();

        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('meu.png')],
            'com_ordem' => '1',
            'ordem' => ["e:{$alheia->image_id}", 'n:0'],
        ]))->assertSessionHasNoErrors();

        $novo = Equipamento::latest('equipment_id')->first();
        $this->assertCount(1, $novo->imagens);
        $this->assertTrue($alheia->fresh()->equipamento->isNot($novo));
    }

    public function test_admin_removes_every_photo(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('a.png'), UploadedFile::fake()->image('b.png')],
        ]));
        $equipamento = Equipamento::sole();

        // The JavaScript form sends com_ordem and no ordem[] at all
        $this->actingAs($this->admin)->put(route('admin.equipamentos.update', $equipamento), [
            ...$this->dados(['serial_number' => $equipamento->serial_number, 'category_id' => $equipamento->category_id]),
            'com_ordem' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertCount(0, $equipamento->fresh()->imagens);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_deleting_the_equipment_deletes_its_photos(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('a.png')],
        ]));
        $equipamento = Equipamento::sole();
        $caminho = $equipamento->imagens->sole()->path;

        $this->actingAs($this->admin)->delete(route('admin.equipamentos.destroy', $equipamento));

        Storage::disk('public')->assertMissing($caminho);
        $this->assertDatabaseCount('equipamento_imagens', 0);
    }

    public function test_the_cover_shows_in_the_catalogue_and_all_photos_on_the_equipment_page(): void
    {
        $this->actingAs($this->admin)->post(route('admin.equipamentos.store'), $this->dados([
            'imagens' => [UploadedFile::fake()->image('capa.png'), UploadedFile::fake()->image('segunda.png')],
        ]));
        $equipamento = Equipamento::sole();
        [$capa, $segunda] = $equipamento->imagens->all();
        $semFotos = Equipamento::factory()->create();

        $utilizador = User::factory()->create();

        $this->actingAs($utilizador)->get(route('catalogo.index'))
            ->assertOk()
            ->assertSee($capa->url())
            // More than one photo: arrows bottom centre to go through them
            ->assertSee($segunda->url())
            ->assertSee('Imagem seguinte de Sony A7 IV')
            // Equipment without photos gets the placeholder
            ->assertSee($semFotos->model)
            ->assertSee('aria-label="Sem imagem"', false);

        $this->actingAs($utilizador)->get(route('catalogo.show', $equipamento))
            ->assertOk()
            ->assertSee($capa->url())
            ->assertSee($segunda->url())
            ->assertSee('imagem 2 de 2');

        $this->actingAs($this->admin)->get(route('admin.equipamentos.edit', $equipamento))
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('Adicionar imagens');
    }
}
