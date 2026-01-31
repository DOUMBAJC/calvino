<?php

/**
 * Migration pour la table transactions
 */
class CreateTransactionsTable extends \App\Core\Migration
{
    /**
     * Exécute la migration
     *
     * @return void
     */
    public function up(): void
    {
        $this->create('transactions', function (\App\Core\Schema $table) {
            $table->id();
            $table->integer('sale_id')->comment('ID de la vente associée');
            $table->decimal('amount', 10, 2)->comment('Montant de la transaction');
            $table->enum('type', ['payment', 'refund', 'adjustment'])->default('payment')->comment('Type de transaction');
            $table->enum('payment_method', ['cash', 'card', 'transfer', 'check'])->default('cash')->comment('Mode de paiement');
            $table->enum('status', ['completed', 'pending', 'failed', 'cancelled'])->default('completed')->comment('Statut de la transaction');
            $table->string('reference', 100)->nullable()->comment('Référence de la transaction (ex: numéro de chèque)');
            $table->integer('created_by')->comment('ID de l\'utilisateur ayant créé la transaction');
            $table->text('note')->nullable()->comment('Note sur la transaction');
            $table->timestamps();
            
            // Clés étrangères
            $table->foreign('sale_id', 'sales', 'id', 'CASCADE', 'CASCADE');
            $table->foreign('created_by', 'users', 'id', 'CASCADE', 'CASCADE');
            
            // Index
            $table->index('sale_id');
            $table->index('status');
            $table->index('type');
        });
    }

    /**
     * Annule la migration
     *
     * @return void
     */
    public function down(): void
    {
        $this->drop('transactions');
    }
} 