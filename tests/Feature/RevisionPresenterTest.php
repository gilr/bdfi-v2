<?php

namespace Tests\Feature;

use App\Models\Publication;
use App\Models\User;
use App\Support\RevisionPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Mise en phrases de l'historique des modifications (config/revisions.php) */
class RevisionPresenterTest extends TestCase
{
    use RefreshDatabase;

    private function publication(): Publication
    {
        return Publication::create([
            'status' => 'paru', 'name' => 'Recueil', 'type' => 'roman', 'support' => 'papier', 'format' => 'inconnu',
            'approximate_parution' => '2020-05-00', 'is_genre' => 'oui', 'genre_stat' => 'sf', 'target_audience' => 'inconnu',
            'isbn' => '?', 'is_verified' => false,
        ]);
    }

    public function test_history_of_a_record_is_turned_into_sentences(): void
    {
        config([
            'revisions.phrases.creation' => 'Ajout {du_type} {nom}',
            'revisions.phrases.modification' => '{Type} {nom} : {champ} {ancien} -> {nouveau}',
            'revisions.phrases.suppression' => 'Suppression {du_type} {nom}',
            'revisions.phrases.restauration' => 'Restauration {du_type} {nom}',
        ]);

        $publication = $this->publication();
        $publication->update(['is_verified' => true]);
        $publication->update(['information' => '<p>Un <b>long</b> texte</p>']);
        $publication->delete();
        $publication->restore();

        $texts = RevisionPresenter::forModel($publication)->pluck('texte')->reverse()->values()->all();

        $this->assertSame([
            'Ajout de la publication Recueil',
            'Publication Recueil : vérification non -> oui',
            'Modification de la publication Recueil : informations, ajout de « Un long texte »',
            'Suppression de la publication Recueil',
            'Restauration de la publication Recueil',
        ], $texts);
    }

    public function test_excluded_types_and_fields_are_filtered_out(): void
    {
        $publication = $this->publication();
        $publication->update(['slug' => 'autre-slug', 'name' => 'Nouveau nom']);
        User::factory()->create()->update(['name' => 'Autre']);

        $entries = RevisionPresenter::recent(50);

        $this->assertFalse($entries->contains(fn ($e) => $e->modelClass === User::class));
        $this->assertFalse($entries->contains(fn ($e) => $e->champ === 'slug'));
        $this->assertTrue($entries->contains(fn ($e) => $e->champ === 'nom' && $e->nouveau === 'Nouveau nom'));
    }

    public function test_private_fields_are_hidden_from_recent_changes_unless_asked(): void
    {
        $publication = $this->publication();
        $publication->update(['private' => 'Note de travail']);

        $this->assertFalse(RevisionPresenter::recent(50)->contains(fn ($e) => $e->nouveau === 'Note de travail'));
        $this->assertTrue(RevisionPresenter::recent(50, withPrivate: true)->contains(fn ($e) => $e->nouveau === 'Note de travail'));
    }

    public function test_site_page_shows_private_changes_to_guests_and_above_only(): void
    {
        $this->publication()->update(['private' => 'Note de travail']);

        $this->get('/site')->assertOk()->assertDontSee('Note de travail');

        $this->actingAs(User::factory()->role(\App\Enums\UserRole::PROPONENT)->create());
        $this->get('/site')->assertOk()->assertDontSee('Note de travail');

        $this->actingAs(User::factory()->role(\App\Enums\UserRole::GUEST)->create());
        $this->get('/site')->assertOk()->assertSee('Note de travail');
    }

    public function test_html_sentence_links_the_record_and_escapes_values(): void
    {
        $publication = $this->publication();
        $publication->update(['name' => '<script>x</script>']);

        $entry = RevisionPresenter::forModel($publication)->firstWhere('action', 'modification');

        $this->assertStringContainsString("href='/publications/{$publication->fresh()->slug}'", (string) $entry->html);
        $this->assertStringNotContainsString('<script>', (string) $entry->html);
    }

    public function test_deleted_record_has_no_link(): void
    {
        $publication = $this->publication();
        $publication->delete();

        $entries = RevisionPresenter::forModel($publication);

        $this->assertTrue($entries->every(fn ($e) => $e->url === null));
        $this->assertStringNotContainsString('href=', (string) $entries->first()->html);
    }

    // Fiche sans colonne "name" (mode strict : pas d'exception) : occurrence d'évènement nommée par l'évènement + l'année
    public function test_event_occurrence_is_named_after_its_event(): void
    {
        $event = \App\Models\Event::create(['name' => 'Festival de Gérardmer', 'type' => 'film-festival', 'is_full_scope' => false]);
        $occurrence = \App\Models\EventOccurrence::create(['event_id' => $event->id, 'start_date' => '2027-01-27', 'end_date' => '2027-01-31']);

        $entry = RevisionPresenter::forModel($occurrence)->firstWhere('action', 'creation');

        $this->assertSame("Ajout de l'occurrence d'événement Festival de Gérardmer 2027", $entry->texte);
        $this->assertSame("/evenements/{$event->fresh()->slug}", $entry->url);
    }
}
