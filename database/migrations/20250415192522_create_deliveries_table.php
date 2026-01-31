<?php

/**
 * Migration pour la table deliveries
 */
class CreateDeliveriesTable extends \App\Core\Migration
{
    /**
     * Exécute la migration
     *
     * @return void
     */
    public function up(): void
    {
        $this->create('deliveries', function (\App\Core\Schema $table) {
            $table->id();
            $table->integer('product_id')->comment('ID du produit');
            $table->integer('manufacturer_id')->comment('ID du fournisseur');
            $table->integer('user_id')->comment('ID de l\'utilisateur qui réceptionne');
            $table->integer('quantity')->comment('Quantité livrée');
            $table->decimal('unit_price', 10, 2)->comment('Prix unitaire d\'achat');
            $table->string('invoice_number', 100)->nullable()->comment('Numéro de facture');
            $table->string('batch_number', 100)->nullable()->comment('Numéro de lot');
            $table->date('delivery_date')->comment('Date de livraison');
            $table->text('notes')->nullable()->comment('Notes ou observations');
            $table->enum('status', ['pending', 'received', 'rejected'])->default('pending')->comment('Statut de la livraison');
            $table->timestamps();
            
            // Clés étrangères
            $table->foreign('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
            $table->foreign('manufacturer_id', 'manufacturers', 'id', 'CASCADE', 'CASCADE');
            $table->foreign('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        });
    }

    /**
     * Annule la migration
     *
     * @return void
     */
    public function down(): void
    {
        $this->drop('deliveries');
    }
} 