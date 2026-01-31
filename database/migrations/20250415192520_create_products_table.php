<?php

/**
 * Migration pour la table products
 */
class CreateProductsTable extends \App\Core\Migration
{
    /**
     * Exécute la migration
     *
     * @return void
     */
    public function up(): void
    {
        $this->create('products', function (\App\Core\Schema $table) {
            $table->id();
            $table->integer('category_id')->comment('ID de la catégorie');
            $table->integer('manufacturer_id')->comment('ID du fabricant/fournisseur');
            $table->string('name', 255)->comment('Nom du produit');
            $table->string('reference', 100)->comment('Référence du produit');
            $table->string('barcode', 100)->nullable()->comment('Code-barres du produit');
            $table->text('description')->nullable()->comment('Description du produit');
            $table->decimal('price', 10, 2)->default(0.00)->comment('Prix de vente');
            $table->decimal('discount_price', 10, 2)->nullable()->comment('Prix promotionnel');
            $table->integer('stock')->default(0)->comment('Quantité en stock');
            $table->integer('stock_alert')->nullable()->comment('Seuil d\'alerte de stock');
            $table->string('storage_location', 255)->nullable()->comment('Emplacement de stockage');
            $table->string('dosage', 100)->nullable()->comment('Dosage du produit');
            $table->boolean('requires_prescription')->default(0)->comment('Nécessite une ordonnance');
            $table->boolean('is_eco_friendly')->default(0)->comment('Produit éco-responsable');
            $table->text('usage_instructions')->nullable()->comment('Conseils d\'utilisation');
            $table->date('expiry_date')->comment('Date d\'expiration');
            $table->string('image', 255)->nullable()->comment('Chemin de l\'image');
            $table->boolean('is_active')->default(1)->comment('Statut actif ou inactif');
            $table->timestamps();
            
            // Clés étrangères
            $table->foreign('category_id', 'categories', 'id', 'CASCADE', 'CASCADE');
            $table->foreign('manufacturer_id', 'manufacturers', 'id', 'CASCADE', 'CASCADE');
        });
    }

    /**
     * Annule la migration
     *
     * @return void
     */
    public function down(): void
    {
        $this->drop('products');
    }
} 