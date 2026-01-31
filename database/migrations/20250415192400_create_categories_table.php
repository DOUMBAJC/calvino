<?php

/**
 * Migration pour la table categories
 */
class CreateCategoriesTable extends \App\Core\Migration
{
    /**
     * Exécute la migration
     *
     * @return void
     */
    public function up(): void
    {
        // Inclure l'énumération CategoryIcon
        require_once __DIR__ . '/../../app/Enums/CategoryIcon.php';
        
        // Obtenir toutes les icônes disponibles
        $icons = \App\Enums\CategoryIcon::all();
        
        $this->create('categories', function (\App\Core\Schema $table) use ($icons) {
            $table->id();
            $table->string('name', 255)->comment('Nom de la catégorie');
            $table->enum('icon', $icons)->comment('Icone de la catégorie');
            $table->text('description')->nullable()->comment('Description de la catégorie');
            $table->boolean('is_active')->default(1)->comment('Statut actif ou inactif');
            $table->timestamps();
        });
    }

    /**
     * Annule la migration
     *
     * @return void
     */
    public function down(): void
    {
        $this->drop('categories');
    }
} 