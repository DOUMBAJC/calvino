<?php

namespace App\Models;

use App\Core\Model;
use App\Enums\CategoryIcon;

/**
 * Modèle Category
 * Représente une catégorie de produits pharmaceutiques
 */
class Category extends Model
{
    /**
     * Table associée au modèle
     *
     * @var string
     */
    protected string $table = 'categories';
    
    /**
     * Clé primaire
     *
     * @var string
     */
    protected string $primaryKey = 'id';
    
    /**
     * Champs remplissables
     *
     * @var array
     */
    protected array $fillable = [
        'name',
        'icon',
        'description',
        'is_active'
    ];
    
    /**
     * Relations
     */
    
    /**
     * Récupère tous les produits de cette catégorie
     *
     * @return array
     */
    public function products()
    {
        return $this->hasMany(Product::class);
    }
    
    /**
     * Retourne toutes les icônes disponibles pour le frontend
     *
     * @return array
     */
    public static function getAvailableIcons(): array
    {
        return CategoryIcon::all();
    }
    
    /**
     * Retourne toutes les icônes avec leurs libellés pour le frontend
     *
     * @return array
     */
    public static function getIconOptions(): array
    {
        return CategoryIcon::options();
    }
    
    /**
     * Vérifie si l'icône est valide avant de sauvegarder
     *
     * @return bool
     */
    public function save(): bool
    {
        if (isset($this->attributes['icon']) && !CategoryIcon::isValid($this->attributes['icon'])) {
            throw new \InvalidArgumentException('Icône de catégorie invalide');
        }
        
        return parent::save();
    }
} 