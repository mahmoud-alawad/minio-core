<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fields', function (Blueprint $table) {
            $table->id();

            $table->foreignId('field_group_id')
                ->constrained('field_groups')
                ->cascadeOnDelete();

            // Machine key, e.g. "hero_title" (stored in custom_fields.name).
            $table->string('name');

            $table->string('label');
            $table->string('type');
            $table->string('placeholder')->nullable();
            $table->string('description')->nullable();

            // For "select"/"toggle" options: one per line, "value|Label"
            // (or just "value" when value and label match).
            $table->text('options')->nullable();

            $table->boolean('required')->default(false);
            $table->boolean('translatable')->default(false);
            $table->unsignedTinyInteger('width')->nullable();

            $table->timestamps();

            $table->unique(['field_group_id', 'name']);
        });

        $this->seedDefaultPageFieldGroups();
    }

    /**
     * Recreates the old code-defined "page_default" / "page_contact" field
     * groups (the app/FieldGroups/*.php classes, now removed) as rows in the
     * DB-driven builder.
     *
     * Repeater/gallery/multi-checkbox fields ("highlights", "gallery",
     * "tags") are not carried over: those field types aren't supported by
     * the new builder yet.
     */
    private function seedDefaultPageFieldGroups(): void
    {
        $defaultGroupId = DB::table('field_groups')->insertGetId([
            'model' => \Minio\Models\Page::class,
            'key' => 'page_default',
            'title' => 'Campi della pagina',
            'description' => 'Campi aggiuntivi disponibili su ogni pagina.',
            'location_type' => 'all',
            'location_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('fields')->insert([
            [
                'field_group_id' => $defaultGroupId,
                'name' => 'hero_title',
                'label' => 'Titolo hero',
                'type' => 'text',
                'placeholder' => 'Un titolo accattivante',
                'description' => null,
                'options' => null,
                'required' => false,
                'translatable' => true,
                'width' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'field_group_id' => $defaultGroupId,
                'name' => 'hero_subtitle',
                'label' => 'Sottotitolo hero',
                'type' => 'textarea',
                'placeholder' => 'Testo di supporto...',
                'description' => null,
                'options' => null,
                'required' => false,
                'translatable' => true,
                'width' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'field_group_id' => $defaultGroupId,
                'name' => 'hero_image',
                'label' => 'Immagine hero',
                'type' => 'image',
                'placeholder' => null,
                'description' => null,
                'options' => null,
                'required' => false,
                'translatable' => true,
                'width' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'field_group_id' => $defaultGroupId,
                'name' => 'show_hero',
                'label' => 'Mostra la sezione hero',
                'type' => 'toggle',
                'placeholder' => null,
                'description' => 'Mostra la sezione hero nella pagina.',
                'options' => null,
                'required' => false,
                'translatable' => false,
                'width' => 25,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'field_group_id' => $defaultGroupId,
                'name' => 'theme',
                'label' => 'Tema',
                'type' => 'select',
                'placeholder' => null,
                'description' => null,
                'options' => "light|Chiaro\ndark|Scuro\nbrand|Brand",
                'required' => false,
                'translatable' => false,
                'width' => 75,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'field_group_id' => $defaultGroupId,
                'name' => 'body',
                'label' => 'Contenuto',
                'type' => 'rich_text',
                'placeholder' => null,
                'description' => null,
                'options' => null,
                'required' => false,
                'translatable' => true,
                'width' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // On a fresh DB the legacy pages.field_group column no longer exists,
        // so there is nothing to migrate; the group is simply recreated as a
        // record-scoped placeholder.
        $existingContactPageId = Schema::hasColumn('pages', 'field_group')
            ? DB::table('pages')->where('field_group', 'page_contact')->value('id')
            : null;

        $contactGroupId = DB::table('field_groups')->insertGetId([
            'model' => \Minio\Models\Page::class,
            'key' => 'page_contact',
            'title' => 'Campi contatti',
            'description' => 'Campi disponibili sulla pagina contatti.',
            'location_type' => 'record',
            'location_id' => $existingContactPageId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('fields')->insert([
            [
                'field_group_id' => $contactGroupId,
                'name' => 'contact_email',
                'label' => 'Email contatti',
                'type' => 'email',
                'placeholder' => 'info@example.com',
                'description' => null,
                'options' => null,
                'required' => false,
                'translatable' => true,
                'width' => 50,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'field_group_id' => $contactGroupId,
                'name' => 'contact_phone',
                'label' => 'Telefono contatti',
                'type' => 'text',
                'placeholder' => '+39 555 123 4567',
                'description' => null,
                'options' => null,
                'required' => false,
                'translatable' => true,
                'width' => 50,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'field_group_id' => $contactGroupId,
                'name' => 'map_embed',
                'label' => 'Mappa (embed)',
                'type' => 'textarea',
                'placeholder' => 'Incolla il codice embed della mappa...',
                'description' => null,
                'options' => null,
                'required' => false,
                'translatable' => false,
                'width' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'field_group_id' => $contactGroupId,
                'name' => 'show_contact_form',
                'label' => 'Mostra il form di contatto',
                'type' => 'toggle',
                'placeholder' => null,
                'description' => 'Mostra il form di contatto nella pagina.',
                'options' => null,
                'required' => false,
                'translatable' => false,
                'width' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('fields');
    }
};