<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;
use App\Enums\PublicationSupport;
use App\Enums\PublicationFormat;
use App\Models\Publication;
use \Cviebrock\EloquentSluggable\Services\SlugService;

class PublicationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $json = Storage::get('publications.json');
        $jsonContent = mb_convert_encoding($json, 'UTF-8', 'UTF-8');
        $data = json_decode($jsonContent);

        if (json_last_error() !== JSON_ERROR_NONE) {
           throw new \Exception('Erreur JSON : ' . json_last_error_msg());
        }


        foreach ($data as $obj) {
            DB::table('publications')->insert([
                'status'           => $obj->status ?: "",
                'name'             => $obj->name ?: "",
                'slug'             => SlugService::createSlug(Publication::class, 'slug', $obj->name),
                'cycle'            => $obj->cycle ?: "",
                'cyclenum'         => $obj->indice ?: "",
                'isbn'             => $obj->isbn ?: "",
                'type'             => $obj->type_contenu ?: "",
                'support'          => $obj->support ?: PublicationSupport::PAPIER,
                'format'           => $obj->format ?: PublicationFormat::INCONNU,

                'first_edition_id' => $obj->reedition_de ?: NULL,
                'is_verified'      => $obj->is_verified ?: "0",
                'verified_by'      => $obj->verified_by ?: "",
                'dl'               => $obj->dl ? StrDLAItoBDFI($obj->dl, $obj->approximate_parution) : "",
                'ai'               => $obj->ai ? StrDLAItoBDFI($obj->ai, $obj->approximate_parution) : "",
                'is_genre'         => $obj->hg,
                'genre_stat'       => $obj->genrestat,
                'target_audience'  => $obj->cible,
                'target_age'       => $obj->age,
                'dimensions'       => $obj->dim ?: "",
                'thickness'        => $obj->epaisseur ?: "",
                'printer'          => $obj->printer ?: "",
                'pages_dpi'        => $obj->dpi ?: (($obj->pto || $obj->dpu) ? '' : ($obj->pages ?: '')),  // dernière page imprimée, ou nombre approximatif sans pages relevées
                'pages_dpu'        => $obj->dpu ?: '',  // dernière page charge utile
                'pagination'       => $obj->pto ?: '',  // pagination totale
                'printed_price'    => $obj->codeprix ?: "",

                'cover'                  => $obj->cover ?: "",
                'illustrators'           => $obj->illustrators ?: "",
                'approximate_parution'   => $obj->approximate_parution ?: "",
                'approximate_price'      => $obj->prix ?: "",


                'is_hardcover'       => $obj->relie,
                'has_dustjacket'     => $obj->jaquette,
                'has_coverflaps'     => 0,

                'publisher_id'     => $obj->id_ed,
                'publisher_name'   => $obj->name_ed,

                'cover_front'      => $obj->cover_front ?: '',
                'cover_back'       => $obj->cover_back ?: '',
                'cover_spine'      => $obj->cover_spine ?: '',
                'withband_front'   => $obj->withband_front ?: '',
                'withband_back'    => "",
                'withband_spine'   => "",
                'dustjacket_front'   => $obj->dustjacket_front ?: '',
                'dustjacket_back'    => "",
                'dustjacket_spine'   => "",

                'information'      => $obj->description ?: null,
                'private'          => $obj->private ?: null,

                'created_at'   => today(),
                'updated_at'   => today(),
                'deleted_at'   => NULL,

                'created_by'   => 1,
                'updated_by'   => 1,
                'deleted_by'   => NULL
            ]);
        }

        Publication::factory()
            ->count(20)
            ->create();
    }
}
