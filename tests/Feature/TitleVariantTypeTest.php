<?php

namespace Tests\Feature;

use App\Bdfi\Reports\VariantErrors;
use App\Enums\TitleVariantType;
use App\Enums\UserRole;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Type de variante des textes : enum en lecture (tolérant), écriture stricte, valeurs à corriger signalées */
class TitleVariantTypeTest extends TestCase
{
    use RefreshDatabase;

    private function title(string $name, array $extra = []): Title
    {
        return Title::create($extra + [
            'name' => $name, 'type' => 'novel', 'variant_type' => 'premier',
            'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
        ]);
    }

    public function test_variant_type_is_read_as_enum_and_written_from_enum_or_value(): void
    {
        $title = $this->title('Silo');
        $this->assertSame(TitleVariantType::PREMIER, $title->fresh()->variant_type);

        $title->variant_type = TitleVariantType::TRAD;
        $title->save();
        $this->assertSame('traduction', $title->fresh()->getRawOriginal('variant_type'));
        $this->assertTrue(TitleVariantType::VIRTUEL->isParent());
        $this->assertTrue(TitleVariantType::EXTRAIT->isPart());
        $this->assertFalse(TitleVariantType::TRAD->isParent());
    }

    public function test_writing_an_unknown_value_is_refused(): void
    {
        $this->expectException(\ValueError::class);
        $this->title('Silo')->variant_type = '???';
    }

    public function test_out_of_enum_value_reads_as_null_and_is_reported_with_its_raw_value(): void
    {
        $title = $this->title('Silo');
        DB::table('titles')->where('id', $title->id)->update(['variant_type' => '???']);
        $inconnu = $this->title('Wool', ['variant_type' => TitleVariantType::INCONNU]);

        $this->assertNull($title->fresh()->variant_type);
        $this->assertSame('???', $title->fresh()->getRawOriginal('variant_type'));

        $errors = VariantErrors::detect()['errors'];
        $this->assertContains('Type de variante inconnu', $errors[$title->id]);
        $this->assertContains('Type « inconnu » à préciser', $errors[$inconnu->id]);

        $this->actingAs(User::factory()->role(UserRole::MEMBER)->create());
        $this->get('/admin/rapports/erreurs-variantes')
            ->assertOk()
            ->assertSee('Type de variante inconnu (« ??? »)')
            ->assertSee('Type « inconnu » à préciser');
        $this->get('/admin/formulaires/gerer-variantes?titre=' . $title->id)
            ->assertOk()
            ->assertSee('⚠ ???');
    }
}
