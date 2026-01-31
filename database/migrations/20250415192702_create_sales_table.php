<?php

/**
 * Migration pour la table sales
 */
class CreateSalesTable extends \App\Core\Migration
{
    /**
     * Exécute la migration
     *
     * @return void
     */
    public function up(): void
    {
        $this->create('sales', function (\App\Core\Schema $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique()->comment('Numéro de facture');
            $table->integer('customer_id')->nullable()->comment('ID du client');
            $table->integer('user_id')->comment('ID de l\'utilisateur');
            $table->dateTime('sale_date')->default('CURRENT_TIMESTAMP')->comment('Date de la vente');
            $table->decimal('total_amount', 10, 2)->default(0.00)->comment('Montant total');
            $table->decimal('discount', 5, 2)->default(0.00)->comment('Remise');
            $table->enum('payment_method', ['cash', 'card', 'transfer', 'check'])->default('cash')->comment('Mode de paiement');
            $table->enum('payment_status', ['pending', 'partial', 'paid', 'cancelled'])->default('pending')->comment('Statut du paiement');
            $table->text('note')->nullable()->comment('Note');
            $table->timestamps();
            
            // Clés étrangères
            $table->foreign('customer_id', 'customers', 'id', 'SET NULL', 'CASCADE');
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
        $this->drop('sales');
    }
} 