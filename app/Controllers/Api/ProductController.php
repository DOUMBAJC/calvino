<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Core\Request;
use App\Models\Product;
use App\Services\NotificationService;
use App\Services\AuditService;
use App\Core\Auth;

class ProductController extends Controller
{
    /**
     * Service de notification
     *
     * @var NotificationService
     */
    protected $notificationService;
    
    /**
     * Instance Auth
     *
     * @var Auth
     */
    protected $auth;
    
    /**
     * Seuil de stock bas
     *
     * @var int
     */
    protected $lowStockThreshold = 10;
    
    /**
     * Règles de validation pour la création d'un produit
     *
     * @var array
     */
    protected $createRules = [
        'name' => 'required',
        'price' => 'required|numeric',
        'reference' => 'required',
        'category_id' => 'required|integer',
        'manufacturer_id' => 'required|integer',
        'expiry_date' => 'required|date',
        'description' => '',
        'barcode' => '',
        'discount_price' => 'numeric',
        'stock' => 'integer',
        'quantity' => 'integer',
        'stock_alert' => 'integer',
        'storage_location' => '',
        'dosage' => '',
        'requires_prescription' => 'boolean',
        'is_eco_friendly' => 'boolean',
        'usage_instructions' => '',
        'image' => '',
        'is_active' => 'boolean'
    ];
    
    /**
     * Règles de validation pour la mise à jour d'un produit
     *
     * @var array
     */
    protected $updateRules = [
        'name' => 'required',
        'price' => 'numeric',
        'reference' => '',
        'category_id' => 'integer',
        'manufacturer_id' => 'integer',
        'expiry_date' => 'date',
        'description' => '',
        'barcode' => '',
        'discount_price' => 'numeric',
        'stock' => 'integer',
        'quantity' => 'integer',
        'stock_alert' => 'integer',
        'storage_location' => '',
        'dosage' => '',
        'requires_prescription' => 'boolean',
        'is_eco_friendly' => 'boolean',
        'usage_instructions' => '',
        'image' => '',
        'is_active' => 'boolean'
    ];
    
    /**
     * Messages d'erreur de validation personnalisés
     *
     * @var array
     */
    protected $validationMessages = [
        'name.required' => 'validation.required',
        'price.required' => 'validation.required',
        'price.numeric' => 'validation.numeric',
        'reference.required' => 'validation.required',
        'category_id.required' => 'validation.required',
        'manufacturer_id.required' => 'validation.required',
        'expiry_date.required' => 'validation.required',
        'expiry_date.date' => 'validation.date'
    ];
    
    /**
     * Constructeur
     */
    public function __construct()
    {
        parent::__construct();
        $this->notificationService = new NotificationService();
        $this->auth = new Auth();
    }
    
    /**
     * Liste tous les produits
     *
     * @return array
     */
    public function index(): array
    {
        try {
            $products = Product::all();
            
            // Charger les relations pour chaque produit
            foreach ($products as &$product) {
                $product = $this->formatProductWithRelations($product);
            }
            
            return $this->successResponse($products);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur de connexion à la base de données', $e->getMessage());
        }
    }

    public function sortByCategory(Request $request, int $id): array
    {
        try {
            $products = Product::where('category_id', $id)->get();
            return $this->successResponse($products);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur de connexion à la base de données', $e->getMessage());
        }
    }
    
    /**
     * Affiche un produit spécifique
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function show(Request $request, int $id): array
    {
        $product = Product::find($id);
        
        if (!$product) {
            return $this->notFoundResponse();
        }
        
        $productData = $this->formatProductWithRelations($product);
        
        return $this->successResponse($productData);
    }
    
    /**
     * Valide les données de la requête
     * 
     * @param Request $request La requête à valider
     * @param array $rules Les règles de validation à appliquer
     * @return array Résultat de la validation
     */
    private function validateRequest(Request $request, array $rules): array
    {
        try {
            // Utiliser une validation manuelle plus simple pour éviter les problèmes de performance
            $errors = [];
            $allData = $request->all();
            
            // Valider les champs obligatoires et les types de base
            foreach ($rules as $field => $ruleSet) {
                if (is_string($ruleSet)) {
                    $ruleSet = explode('|', $ruleSet);
                }
                
                $value = $allData[$field] ?? null;
                
                foreach ($ruleSet as $rule) {
                    // Règle "required"
                    if ($rule === 'required' && (is_null($value) || (is_string($value) && trim($value) === '') || (is_array($value) && count($value) === 0))) {
                        $errors[$field][] = isset($this->validationMessages["$field.required"]) 
                            ? trans($this->validationMessages["$field.required"], ['attribute' => $field])
                            : "Le champ $field est obligatoire.";
                        break; // Pas besoin de valider d'autres règles si required échoue
                    }
                    
                    // Si la valeur est vide et pas required, on passe à la suite
                    if (is_null($value) || (is_string($value) && trim($value) === '') || (is_array($value) && count($value) === 0)) {
                        continue;
                    }
                    
                    // Règle "numeric"
                    if ($rule === 'numeric' && $value !== null && !is_numeric($value)) {
                        $errors[$field][] = isset($this->validationMessages["$field.numeric"]) 
                            ? trans($this->validationMessages["$field.numeric"], ['attribute' => $field])
                            : "Le champ $field doit être un nombre.";
                    }
                    
                    // Règle "integer"
                    if ($rule === 'integer' && $value !== null && (!is_numeric($value) || (int)$value != $value)) {
                        $errors[$field][] = isset($this->validationMessages["$field.integer"]) 
                            ? trans($this->validationMessages["$field.integer"], ['attribute' => $field])
                            : "Le champ $field doit être un entier.";
                    }
                    
                    // Règle "date"
                    if ($rule === 'date' && $value !== null) {
                        $date = \DateTime::createFromFormat('Y-m-d', $value);
                        if (!$date || $date->format('Y-m-d') !== $value) {
                            $errors[$field][] = isset($this->validationMessages["$field.date"]) 
                                ? trans($this->validationMessages["$field.date"], ['attribute' => $field])
                                : "Le champ $field doit être une date valide (YYYY-MM-DD).";
                        }
                    }
                    
                    // Règle "boolean"
                    if ($rule === 'boolean' && $value !== null) {
                        $acceptable = [true, false, 0, 1, '0', '1', 'true', 'false'];
                        if (!in_array($value, $acceptable, true)) {
                            $errors[$field][] = isset($this->validationMessages["$field.boolean"]) 
                                ? trans($this->validationMessages["$field.boolean"], ['attribute' => $field])
                                : "Le champ $field doit être un booléen.";
                        }
                    }
                }
            }
            
            // Retourner le résultat de la validation
            if (!empty($errors)) {
                return [
                    'success' => false,
                    'message' => trans('api.validation_failed'),
                    'errors' => $errors,
                    'status' => 422
                ];
            }
            
            // On retourne les données validées dans le résultat
            return [
                'success' => true,
                'validatedData' => $allData
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => "Erreur lors de la validation des données: " . $e->getMessage(),
                'status' => 500
            ];
        }
    }
    
    /**
     * Crée un nouveau produit
     *
     * @return array
     */
    public function store(Request $request): array
    {
        try {
            // Validation des données
            $validation = $this->validateRequest($request, $this->createRules);
            
            if (!$validation['success']) {
                return $validation;
            }
            
            // Utiliser les données validées
            $validatedData = $validation['validatedData'] ?? $request->all();
            $product = Product::create($validatedData);

            // Vérifier si le stock est bas
            $this->checkLowStock($product);
            
            // Formater la réponse avec les relations
            $productData = $this->formatProductWithRelations($product);

            // Journaliser l'opération de création
            AuditService::logProductOperation(
                $this->auth->user()->id,
                'create',
                $product->id,
                $product->name,
                null,
                $validatedData
            );
            
            return $this->successResponse($productData, trans('api.product.created'), 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la création du produit', $e->getMessage());
        }
    }
    
    /**
     * Met à jour un produit existant
     *
     * @param mixed $id
     * @return array
     */
    public function update(Request $request, int $id): array
    {
        try {
            if (!$this->isValidId($id)) {
                return $this->invalidIdResponse();
            }
            
            $product = Product::find($id);
            
            if (!$product) {
                return $this->notFoundResponse();
            }
            
            // Validation des données
            $validation = $this->validateRequest($request, $this->updateRules);
            
            if (!$validation['success']) {
                return $validation;
            }
            
            // Sauvegarder le stock actuel pour vérification ultérieure
            $oldStock = $product->stock;
            
            // Sauvegarder les anciennes valeurs pour l'audit
            $oldValues = $product->jsonSerialize();

            // Vérifier que product est bien une instance de Product
            if (!($product instanceof Product)) {
                throw new \Exception(message: "Erreur: l'objet récupéré n'est pas une instance de Product", code: 500);
            }
            
            // Mise à jour des données du produit
            $validatedData = $validation['validatedData'] ?? $request->all();
            $product->fill($validatedData);
            $product->save();
            
            // Vérifier si le stock a changé et est bas
            if ($oldStock != $product->stock) {
                $this->checkLowStock($product);
            }
            
            // Formater la réponse avec les relations
            $productData = $this->formatProductWithRelations($product);
            
            // Journaliser l'opération de mise à jour
            AuditService::logProductOperation(
                $this->auth->user()->id,
                'update',
                $product->id,
                $product->name,
                $oldValues,
                $product->jsonSerialize()
            );
            
            return $this->successResponse($productData, trans('api.product.updated'));
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la mise à jour du produit', $e->getMessage());
        }
    }
    
    /**
     * Supprime un produit
     *
     * @param int $id
     * @return array
     */
    public function destroy(Request $request, int $id): array
    {
        try {
            $product = Product::find($id);
            
            if (!$product) {
                return $this->notFoundResponse();
            }
            
            // Sauvegarder les données du produit avant suppression pour l'audit
            $productData = $product->jsonSerialize();
            $productName = $product->name;
            $productId = $product->id;
            
            $product->delete();
            
            // Journaliser l'opération de suppression
            AuditService::logProductOperation(
                $this->auth->user()->id,
                'delete',
                $productId,
                $productName,
                $productData,
                null
            );
            
            return $this->successResponse(null, trans('api.product.deleted'));
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la suppression du produit', $e->getMessage());
        }
    }
    
    /**
     * Vérifie si le stock d'un produit est bas et envoie une notification si nécessaire
     *
     * @param mixed $product
     * @return void
     */
    private function checkLowStock($product): void
    {
        // Si c'est un Builder, récupérer le modèle d'abord
        if (!($product instanceof Product) && method_exists($product, 'first')) {
            $product = $product->first();
        }
        
        // Vérifier que c'est bien un objet Product valide
        if (!($product instanceof Product) || !$product) {
            return;
        }
        
        if ($product->stock <= $this->lowStockThreshold) {
            $this->notificationService->notifyLowStock(
                $product->id,
                $product->name,
                $product->stock
            );
        }
    }
    
    /**
     * Formate un produit avec ses relations
     *
     * @param Product|array $product Le produit à formater
     * @return array
     */
    private function formatProductWithRelations($product): Product | array
    {
        // Si c'est déjà un tableau, on suppose qu'il s'agit des données du produit
        if (is_array($product)) {
            $productData = $product;
        } else {
            // Sinon, on récupère les données depuis l'objet Product
            $productData = $product->jsonSerialize();
            $category = $product->category();
            $productData['category'] = $category ? $category : null;
            $manufacturer = $product->manufacturer();
            $productData['manufacturer'] = $manufacturer ? $manufacturer : null;
        }
        
        return $productData;
    }
    
    /**
     * Vérifie si l'ID est valide
     *
     * @param mixed $id
     * @return bool
     */
    private function isValidId($id): bool
    {
        return is_int($id) || (is_string($id) && is_numeric($id));
    }
    
    /**
     * Réponse pour un ID invalide
     *
     * @return array
     */
    private function invalidIdResponse(): array
    {
        return [
            'success' => false,
            'message' => 'ID de produit invalide',
            'error' => 'L\'ID fourni n\'est pas un nombre valide',
            'status' => 400
        ];
    }
    
    /**
     * Réponse pour un produit non trouvé
     *
     * @return array
     */
    private function notFoundResponse(): array
    {
        return [
            'success' => false,
            'message' => trans('api.product.not_found'),
            'status' => 404
        ];
    }
    
    /**
     * Réponse de succès
     *
     * @param mixed $data Les données à renvoyer
     * @param string|null $message Un message optionnel
     * @param int $status Le code de statut HTTP
     * @return array
     */
    private function successResponse($data, ?string $message = null, int $status = 200): array
    {
        $response = [
            'success' => true,
            'status' => $status
        ];
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        if ($message !== null) {
            $response['message'] = $message;
        }
        
        return $response;
    }
    
    /**
     * Réponse d'erreur
     *
     * @param string $message Le message d'erreur
     * @param string|null $error Les détails techniques de l'erreur
     * @param int $status Le code de statut HTTP
     * @return array
     */
    private function errorResponse(string $message, ?string $error = null, int $status = 500): array
    {
        $response = [
            'success' => false,
            'message' => $message,
            'status' => $status
        ];
        
        if ($error !== null) {
            $response['error'] = $error;
        }
        
        return $response;
    }
}