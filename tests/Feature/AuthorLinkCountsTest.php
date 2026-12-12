<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Author;
use App\Models\Country;
use App\Models\RelationshipType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Nombres de liens d'un auteur (accesseurs xxxCount) et bloc "Relations" de la fiche */
class AuthorLinkCountsTest extends TestCase
{
    use RefreshDatabase;

    private Country $country;
    private RelationshipType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::ADMIN)->create());
        $this->country = Country::create(['name' => 'France', 'nationality' => 'française', 'code' => 'FR', 'internal_order' => 1]);
        $this->type = RelationshipType::create(['name' => 'Parent', 'relationship' => 'parent de', 'reverse_relationship' => 'enfant de']);
    }

    private function author(string $name): Author
    {
        return Author::create(['name' => $name, 'first_name' => 'Jean', 'country_id' => $this->country->id,
            'is_visible' => true, 'is_pseudonym' => false, 'gender' => 'H', 'quality' => 'vide']);
    }

    private function relate(Author $from, Author $to): void
    {
        $from->relations()->attach($to->id, ['relationship_type_id' => $this->type->id]);
    }

    public function test_counts_query_the_database_when_unknown(): void
    {
        $a = $this->author('Alpha');
        $this->relate($a, $this->author('Beta'));
        $this->relate($this->author('Gamma'), $a);

        $a = Author::find($a->id);
        $this->assertSame(1, $a->relationsCount);
        $this->assertSame(1, $a->inverserelationsCount);
        $this->assertSame(0, $a->referencesCount);
        $this->assertSame(0, $a->signaturesCount);
        $this->assertSame(0, $a->websitesCount);
    }

    public function test_counts_reuse_with_count_and_loaded_relations_without_query(): void
    {
        $a = $this->author('Alpha');
        $this->relate($a, $this->author('Beta'));
        $this->relate($a, $this->author('Delta'));

        $withCount = Author::withCount('relations')->find($a->id);
        $loaded = Author::with('inverserelations')->find($a->id);

        DB::enableQueryLog();
        $this->assertSame(2, $withCount->relationsCount);
        $this->assertSame(0, $loaded->inverserelationsCount);
        $this->assertSame([], DB::getQueryLog());
    }

    public function test_relations_block_shows_one_direction_only(): void
    {
        $child = $this->author('Enfant');
        $this->relate($this->author('Parent'), $child);   // relation inverse seulement

        $this->get('/auteurs/' . $child->slug)->assertOk()
            ->assertSee('Relations :')
            ->assertSee('Jean Parent');
    }

    public function test_relations_block_separates_both_directions_with_a_comma(): void
    {
        $a = $this->author('Milieu');
        $this->relate($a, $this->author('Bas'));
        $this->relate($this->author('Haut'), $a);

        $html = $this->get('/auteurs/' . $a->slug)->assertOk()->getContent();
        $block = preg_replace('/\s+/', ' ', strip_tags(substr($html, strpos($html, 'Relations :'), 600)));

        $this->assertMatchesRegularExpression('/Jean Bas \(enfant de\) , Jean Haut \(parent de\)/', $block);
    }

    public function test_no_relations_block_without_relations(): void
    {
        $this->get('/auteurs/' . $this->author('Seul')->slug)->assertOk()->assertDontSee('Relations :');
    }
}
