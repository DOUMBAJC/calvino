<?php

/**
 * Migration pour la table manufacturers
 */
class CreateManufacturersTable extends \App\Core\Migration
{
    /**
     * Exécute la migration
     *
     * @return void
     */
    public function up(): void
    {
        $this->create('manufacturers', function (\App\Core\Schema $table) {
            $table->id();
            $table->string('name', 255)->comment('Nom du fabricant');
            $table->string('contact_name', 255)->nullable()->comment('Nom de la personne à contacter');
            $table->string('phone', 20)->nullable()->comment('Numéro de téléphone');
            $table->string('email', 255)->nullable()->comment('Adresse email');
            $table->text('address')->nullable()->comment('Adresse physique');
            $table->string('website', 255)->nullable()->comment('Site web');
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
        $this->drop('manufacturers');
    }
} 