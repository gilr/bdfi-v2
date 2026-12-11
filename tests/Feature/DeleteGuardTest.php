<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Resources\AuthorResource\Pages\EditAuthor;
use App\Filament\Support\DeleteGuard;
use App\Models\Author;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

/** Suppressions Filament d'une fiche encore liée (clé étrangère ON DELETE RESTRICT) : message, pas d'exception */
class DeleteGuardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->role(UserRole::SYSADMIN)->create());
    }

    /** Lauréat lié à l'auteur en second auteur */
    private function linkToAward(Author $author): void
    {
        $awardId = DB::table('awards')->insertGetId(['name' => 'Prix test', 'year_start' => '2000', 'given_for' => '', 'information' => '']);
        $categoryId = DB::table('award_categories')->insertGetId(['name' => 'Roman', 'award_id' => $awardId, 'type' => 'roman', 'genre' => 'sf']);
        DB::table('award_winners')->insert(['year' => 2000, 'award_category_id' => $categoryId, 'position' => 1, 'author2_id' => $author->id]);
    }

    public function test_force_delete_of_a_linked_author_is_refused_with_a_message(): void
    {
        $author = Author::create(['name' => 'Diatchenko', 'first_name' => 'Serguei']);
        $this->linkToAward($author);
        $author->delete();

        Livewire::test(EditAuthor::class, ['record' => $author->getRouteKey()])
            ->callAction(ForceDeleteAction::class)
            ->assertNotified('Suppression impossible')
            ->assertNoRedirect();

        $this->assertNotNull(Author::withTrashed()->find($author->id));
    }

    public function test_unlinked_author_is_still_force_deleted(): void
    {
        $author = Author::create(['name' => 'Libre']);
        $author->delete();

        Livewire::test(EditAuthor::class, ['record' => $author->getRouteKey()])
            ->callAction(ForceDeleteAction::class)
            ->assertRedirect();

        $this->assertNull(Author::withTrashed()->find($author->id));
    }

    public function test_soft_delete_is_unchanged(): void
    {
        $author = Author::create(['name' => 'Corbeille']);
        $this->linkToAward($author);

        Livewire::test(EditAuthor::class, ['record' => $author->getRouteKey()])
            ->callAction(DeleteAction::class)
            ->assertRedirect();

        $this->assertTrue(Author::withTrashed()->find($author->id)->trashed());
    }

    public function test_message_names_the_link_from_the_mysql_error(): void
    {
        $author = Author::create(['name' => 'Diatchenko', 'first_name' => 'Serguei']);
        $this->linkToAward($author);

        $e = new QueryException('mysql', 'delete from `authors` where `id` = ?', [$author->id], new \PDOException(
            'SQLSTATE[23000]: Integrity constraint violation: 1451 Cannot delete or update a parent row: a foreign key constraint fails '
            . '(`bdfi`.`award_winners`, CONSTRAINT `award_winners_author2_id_foreign` FOREIGN KEY (`author2_id`) REFERENCES `authors` (`id`) ON DELETE RESTRICT)'));

        $this->assertSame(
            "« Serguei Diatchenko » est encore utilisé par 1 lauréat(s) (award_winners.author2_id) : modifiez ou supprimez d'abord ce lien.",
            DeleteGuard::describe($e, $author)
        );
    }
}
