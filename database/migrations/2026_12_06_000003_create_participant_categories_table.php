<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CreateParticipantCategoriesTable extends Migration
{
    public function up()
    {
        Schema::create('participant_categories', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name', 80);
            $table->string('slug', 80)->unique();
            $table->string('description', 255)->nullable();
            $table->boolean('consumes_capacity_default')->default(true);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });

        $now = now();
        $defaults = [
            [
                'slug' => 'asistente',
                'name' => 'Asistente',
                'description' => 'Participante general / compra web',
                'consumes_capacity_default' => true,
                'is_active' => true,
                'is_system' => true,
                'position' => 0,
            ],
            [
                'slug' => 'speaker',
                'name' => 'Expositor / Speaker',
                'description' => 'Ponente o conferencista del evento',
                'consumes_capacity_default' => true,
                'is_active' => true,
                'is_system' => false,
                'position' => 10,
            ],
            [
                'slug' => 'docente-moderador',
                'name' => 'Docente / Moderador',
                'description' => 'Instructor de taller, panelista o coordinador de mesa',
                'consumes_capacity_default' => true,
                'is_active' => true,
                'is_system' => false,
                'position' => 20,
            ],
            [
                'slug' => 'comite',
                'name' => 'Comité Científico / Organizador',
                'description' => 'Directorio, revisores y comité del evento',
                'consumes_capacity_default' => true,
                'is_active' => true,
                'is_system' => false,
                'position' => 30,
            ],
            [
                'slug' => 'auspiciador',
                'name' => 'Auspiciador / Industria',
                'description' => 'Representantes de laboratorios, sponsors y stands',
                'consumes_capacity_default' => true,
                'is_active' => true,
                'is_system' => false,
                'position' => 40,
            ],
            [
                'slug' => 'becado-cortesia',
                'name' => 'Becado / Cortesía',
                'description' => 'Cupo becado por sociedad médica, laboratorio o institución',
                'consumes_capacity_default' => true,
                'is_active' => true,
                'is_system' => false,
                'position' => 50,
            ],
            [
                'slug' => 'invitado-vip',
                'name' => 'Invitado VIP / Autoridad',
                'description' => 'Autoridades médicas, decanos e invitados especiales',
                'consumes_capacity_default' => true,
                'is_active' => true,
                'is_system' => false,
                'position' => 60,
            ],
            [
                'slug' => 'staff',
                'name' => 'Staff / Organización',
                'description' => 'Equipo de producción, acreditación y soporte técnico',
                'consumes_capacity_default' => false,
                'is_active' => true,
                'is_system' => false,
                'position' => 70,
            ],
            [
                'slug' => 'prensa',
                'name' => 'Prensa / Medios',
                'description' => 'Periodistas, difusión y cobertura',
                'consumes_capacity_default' => false,
                'is_active' => true,
                'is_system' => false,
                'position' => 80,
            ],
            [
                'slug' => 'otro',
                'name' => 'Otro',
                'description' => 'Otras categorías excepcionales',
                'consumes_capacity_default' => true,
                'is_active' => true,
                'is_system' => false,
                'position' => 90,
            ],
        ];

        foreach ($defaults as $row) {
            DB::table('participant_categories')->updateOrInsert(
                ['slug' => $row['slug']],
                array_merge($row, [
                    'created_at' => $now,
                    'updated_at' => $now,
                    'deleted_at' => null,
                ])
            );
        }
    }

    public function down()
    {
        Schema::dropIfExists('participant_categories');
    }
}
