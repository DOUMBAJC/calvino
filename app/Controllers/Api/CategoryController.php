<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Category;
use App\Enums\CategoryIcon;
use App\Core\Request;

class CategoryController extends Controller
{
    /**
     * Liste toutes les catégories
     *
     * @return array
     */
    public function index(): array
    {
        try {
            $categories = Category::all();
            $result = [];
            
            // Enrichir les catégories avec le nombre de produits et de ventes
            foreach ($categories as $category) {
                $categoryData = $category->jsonSerialize();
                
                // Ajouter les compteurs
                $products = $category->products() ?? [];
                $categoryData['productCount'] = count($products);
                
                $total_sales = 0;
                foreach ($products as $product) {
                    $sales_details = $product->salesDetails() ?? [];
                    foreach ($sales_details as $sale_detail) {
                        $total_sales += $sale_detail->quantity;
                    }
                }
                $categoryData['salesCount'] = $total_sales;
                
                $result[] = $categoryData;
            }
            
            return [
                'success' => true,
                'data' => $result,
                'status' => 200
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur de connexion à la base de données',
                'error' => $e->getMessage(),
                'status' => 500
            ];
        }
    }
    
    /**
     * Affiche une catégorie spécifique
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function show(Request $request, int $id): array
    {
        $category = Category::find($id);
        
        if (!$category) {
            return [
                'success' => false,
                'message' => trans('api.category.not_found'),
                'status' => 404
            ];
        }
        
        // Récupérer les données de base de la catégorie
        $categoryData = $category->jsonSerialize();
        
        // Ajouter les compteurs
        $products = $category->products() ?? [];
        $categoryData['products_count'] = count($products);
        
        $total_sales = 0;
        foreach ($products as $product) {
            $sales_details = $product->salesDetails() ?? [];
            foreach ($sales_details as $sale_detail) {
                $total_sales += $sale_detail->quantity;
            }
        }
        $categoryData['sales_count'] = $total_sales;
        
        return [
            'success' => true,
            'data' => $categoryData,
            'status' => 200
        ];
    }
    
    /**
     * Crée une nouvelle catégorie
     *
     * @return array
     */
    public function store(): array
    {
        try {
            // Validation des données
            $name = request('name');
            $description = request('description');
            $icon = request('icon');
            
            if (!$name) {
                return [
                    'success' => false,
                    'message' => trans('api.validation_failed'),
                    'errors' => [
                        'name' => trans('validation.required', ['attribute' => 'name'])
                    ],
                    'status' => 422
                ];
            }
            
            // Validation de l'icône
            if ($icon && !CategoryIcon::isValid($icon)) {
                return [
                    'success' => false,
                    'message' => trans('api.validation_failed'),
                    'errors' => [
                        'icon' => trans('validation.invalid', ['attribute' => 'icon'])
                    ],
                    'status' => 422
                ];
            }
            
            // Création de la catégorie
            $category = new Category();
            $category->name = $name;
            $category->description = $description ?? null;
            $category->icon = $icon ?? CategoryIcon::PILLS; // Valeur par défaut
            $category->save();
            
            // Récupérer les données de base de la catégorie
            $categoryData = $category->jsonSerialize();
            
            // Pour une nouvelle catégorie, les compteurs sont à zéro
            $categoryData['products_count'] = 0;
            $categoryData['sales_count'] = 0;
            
            return [
                'success' => true,
                'message' => trans('api.category.created'),
                'data' => $categoryData,
                'status' => 201
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la création de la catégorie',
                'error' => $e->getMessage(),
                'status' => 500
            ];
        }
    }
    
    /**
     * Met à jour une catégorie existante
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function update(Request $request, int $id): array
    {
        try {
            $category = Category::find($id);
            
            if (!$category) {
                return [
                    'success' => false,
                    'message' => trans('api.category.not_found'),
                    'status' => 404
                ];
            }
            
            // Validation de l'icône
            $icon = request('icon');
            if ($icon && !CategoryIcon::isValid($icon)) {
                return [
                    'success' => false,
                    'message' => trans('api.validation_failed'),
                    'errors' => [
                        'icon' => trans('validation.invalid', ['attribute' => 'icon'])
                    ],
                    'status' => 422
                ];
            }
            
            // Mise à jour de la catégorie
            if (request('name')) {
                $category->name = request('name');
            }
            
            if (request('description') !== null) {
                $category->description = request('description');
            }
            
            if ($icon) {
                $category->icon = $icon;
            }

            if (request('is_active') !== null) {
                $category->is_active = request('is_active');
            }
            
            $category->save();
            
            // Récupérer les données de base de la catégorie
            $categoryData = $category->jsonSerialize();
            
            // Ajouter les compteurs
            $products = $category->products() ?? [];
            $categoryData['products_count'] = count($products);
            
            $total_sales = 0;
            foreach ($products as $product) {
                $sales_details = $product->salesDetails() ?? [];
                foreach ($sales_details as $sale_detail) {
                    $total_sales += $sale_detail->quantity;
                }
            }
            $categoryData['sales_count'] = $total_sales;
            
            return [
                'success' => true,
                'message' => trans('api.category.updated'),
                'data' => $categoryData,
                'status' => 200
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la mise à jour de la catégorie',
                'error' => $e->getMessage(),
                'status' => 500
            ];
        }
    }
    
    /**
     * Supprime une catégorie
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function destroy(Request $request, int $id): array
    {
        try {
            $category = Category::find($id);
            
            if (!$category) {
                return [
                    'success' => false,
                    'message' => trans('api.category.not_found'),
                    'status' => 404
                ];
            }
            
            $category->delete();
            
            return [
                'success' => true,
                'message' => trans('api.category.deleted'),
                'status' => 200
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la suppression de la catégorie',
                'error' => $e->getMessage(),
                'status' => 500
            ];
        }
    }
    
    /**
     * Retourne la liste des icônes disponibles pour les catégories
     *
     * @return array
     */
    public function icons(): array
    {
        return [
            'success' => true,
            'data' => [
                'icons' => CategoryIcon::all(),
                'options' => CategoryIcon::options()
            ],
            'status' => 200
        ];
    }
} 