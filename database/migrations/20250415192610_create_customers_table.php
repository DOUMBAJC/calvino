<?php

/**
 * Migration pour la table customers
 */
class CreateCustomersTable extends \App\Core\Migration
{
    /**
     * Exécute la migration
     *
     * @return void
     */
    public function up(): void
    {
        $this->create('customers', function (\App\Core\Schema $table) {
            $table->id();
            $table->string('name', 255)->comment('Nom du client');
            $table->string('email', 255)->nullable()->comment('Adresse email');
            $table->string('phone', 20)->nullable()->comment('Numéro de téléphone');
            $table->text('address')->nullable()->comment('Adresse physique');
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
        $this->drop('customers');
    }
} 