<?php

/**
 * Migration pour la table sale_details
 */
class CreateSaleDetailsTable extends \App\Core\Migration
{
    /**
     * Exécute la migration
     *
     * @return void
     */
    public function up(): void
    {
        $this->create('sale_details', function (\App\Core\Schema $table) {
            $table->id();
            $table->integer('sale_id')->comment('ID de la vente');
            $table->integer('product_id')->comment('ID du produit');
            $table->integer('quantity')->default(1)->comment('Quantité');
            $table->decimal('unit_price', 10, 2)->default(0.00)->comment('Prix unitaire');
            $table->decimal('discount', 5, 2)->default(0.00)->comment('Remise');
            $table->decimal('total_price', 10, 2)->default(0.00)->comment('Prix total');
            $table->enum('payment_status', ['pending', 'partial', 'paid', 'cancelled'])->default('pending');
            $table->timestamps();
            
            // Clés étrangères
            $table->foreign('sale_id', 'sales', 'id', 'CASCADE', 'CASCADE');
            $table->foreign('product_id', 'products', 'id', 'CASCADE', 'CASCADE');
        });
    }

    /**
     * Annule la migration
     *
     * @return void
     */
    public function down(): void
    {
        $this->drop('sale_details');
    }
} 