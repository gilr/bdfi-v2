<?php

namespace Tests\Feature;

use App\Enums\DateFormat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Format d'affichage des dates choisi dans les préférences (enum DateFormat) */
class DateFormatPreferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_dates_follow_the_user_format_or_the_default_one(): void
    {
        $this->assertSame('6 sept. 1987', StrDateformat('1987-09-06'), 'visiteur : format par défaut');

        $user = User::factory()->create(['format_date' => 'fru']);
        $this->assertSame(DateFormat::UNIFORME, $user->fresh()->format_date);

        $this->actingAs($user->fresh());
        $this->assertSame('06/09/1987', StrDateformat('1987-09-06'));
    }

    public function test_examples_shown_in_preferences_are_the_real_output(): void
    {
        $dates = ['1987-09-06', '2012-08-00', '2022-T1-00', '1570-circa', '-200-circa'];
        foreach (DateFormat::cases() as $format) {
            $this->assertSame($format->examples(), array_map(fn ($d) => $format->format($d), $dates), $format->value);
        }
    }

    public function test_preference_is_stored_and_an_unknown_value_falls_back_to_default(): void
    {
        $user = User::factory()->create(['format_date' => 'clair']);
        $this->actingAs($user);

        $this->post('/user/preferences', ['fad' => 'db']);
        $this->assertSame(DateFormat::INTERNE, $user->fresh()->format_date);

        $this->post('/user/preferences', ['fad' => 'n_importe_quoi']);
        $this->assertSame(DateFormat::default(), $user->fresh()->format_date);
    }

    public function test_preferences_page_lists_formats_and_checks_the_current_one(): void
    {
        $this->actingAs(User::factory()->create(['format_date' => 'fr']));

        $this->get('/user/preferences')
            ->assertOk()
            ->assertSee('Abrégé uniforme')
            ->assertSee('JJ/MM/AAAA')
            ->assertSee('value="fr" class="bg-blue-200" checked', false)
            ->assertDontSee('value="abr" class="bg-blue-200" checked', false);
    }
}
