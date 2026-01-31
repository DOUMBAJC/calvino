<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Manufacturer;
use App\Core\Request; 

class ManufacturerController extends Controller
{
    /**
     * Règles de validation pour la création d'un fabricant
     *
     * @var array
     */
    protected $createRules = [
        'name' => 'required',
        'contact_name' => '',
        'email' => 'email',
        'phone' => 'required',
        'address' => 'required',
        'is_active' => 'boolean',
        'website' => 'url'
    ];
    
    /**
     * Règles de validation pour la mise à jour d'un fabricant
     *
     * @var array
     */
    protected $updateRules = [
        'name' => '',
        'contact_name' => '',
        'email' => 'email',
        'phone' => '',
        'address' => '',
        'is_active' => 'boolean',
        'website' => 'url'
    ];
    
    /**
     * Messages d'erreur de validation personnalisés
     *
     * @var array
     */
    protected $validationMessages = [
        'name.required' => 'validation.required',
        'phone.required' => 'validation.required',
        'address.required' => 'validation.required',
        'email.email' => 'validation.email',
        'is_active.boolean' => 'validation.boolean',
        'website.url' => 'validation.url'
    ];
    
    /**
     * Liste tous les fabricants
     *
     * @return array
     */
    public function index(): array
    {
        try {
            $manufacturers = Manufacturer::all();
            
            return $this->successResponse($manufacturers);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur de connexion à la base de données', $e->getMessage());
        }
    }
    
    /**
     * Affiche un fabricant spécifique
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function show(Request $request, int $id): array
    {
        try {
        $manufacturer = Manufacturer::find($id);
        
        if (!$manufacturer) {
                return $this->notFoundResponse();
        }
        
        // Vérifier que manufacturer est bien une instance de Manufacturer
        if (!($manufacturer instanceof Manufacturer)) {
                return $this->errorResponse("Erreur: l'objet récupéré n'est pas une instance de Manufacturer", null, 500);
        }
        
            return $this->successResponse($manufacturer);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la récupération du fabricant', $e->getMessage());
        }
    }
    
    /**
     * Crée un nouveau fabricant
     *
     * @param Request $request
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
            
            // Vérifier que les données validées ne sont pas vides
            if (empty($validatedData)) {
                return $this->errorResponse('Aucune donnée valide n\'a été fournie', null, 422);
            }
        
            // Créer le fabricant
            $manufacturer = Manufacturer::create($validatedData);
            
            return $this->successResponse($manufacturer, trans('api.manufacturer.created'), 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la création du fabricant', $e->getMessage());
        }
    }
    
    /**
     * Met à jour un fabricant existant
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function update(Request $request, int $id): array
    {
        try {
            $manufacturer = Manufacturer::find($id);
            
            if (!$manufacturer) {
                return $this->notFoundResponse();
            }
            
            // Vérifier que manufacturer est bien une instance de Manufacturer
            if (!($manufacturer instanceof Manufacturer)) {
                return $this->errorResponse("Erreur: l'objet récupéré n'est pas une instance de Manufacturer", null, 500);
            }
            
            // Validation des données
            $validation = $this->validateRequest($request, $this->updateRules);
            
            if (!$validation['success']) {
                return $validation;
            }
            
            // Utiliser les données validées
            $validatedData = $validation['validatedData'] ?? $request->all();
            
            // Vérifier que les données validées ne sont pas vides
            if (empty($validatedData)) {
                return $this->errorResponse('Aucune donnée valide n\'a été fournie', null, 422);
            }
            
            // Mise à jour des données du fabricant
            $manufacturer->fill($validatedData);
            $manufacturer->save();
            
            return $this->successResponse($manufacturer, trans('api.manufacturer.updated'));
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la mise à jour du fabricant', $e->getMessage());
        }
    }
    
    /**
     * Supprime un fabricant
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function destroy(Request $request, int $id): array
    {
        try {
        $manufacturer = Manufacturer::find($id);
        
        if (!$manufacturer) {
                return $this->notFoundResponse();
        }
        
        // Vérifier que manufacturer est bien une instance de Manufacturer
        if (!($manufacturer instanceof Manufacturer)) {
                return $this->errorResponse("Erreur: l'objet récupéré n'est pas une instance de Manufacturer", null, 500);
        }
        
        $manufacturer->delete();
        
            return $this->successResponse(null, trans('api.manufacturer.deleted'));
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la suppression du fabricant', $e->getMessage());
        }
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
                    
                    // Règle "email"
                    if ($rule === 'email' && $value !== null && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                        $errors[$field][] = isset($this->validationMessages["$field.email"]) 
                            ? trans($this->validationMessages["$field.email"], ['attribute' => $field])
                            : "Le champ $field doit être une adresse email valide.";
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
                    
                    // Règle "url"
                    if ($rule === 'url' && $value !== null && !filter_var($value, FILTER_VALIDATE_URL)) {
                        $errors[$field][] = isset($this->validationMessages["$field.url"]) 
                            ? trans($this->validationMessages["$field.url"], ['attribute' => $field])
                            : "Le champ $field doit être une URL valide.";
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
     * Réponse pour un fabricant non trouvé
     *
     * @return array
     */
    private function notFoundResponse(): array
    {
        return [
            'success' => false,
            'message' => trans('api.manufacturer.not_found'),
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