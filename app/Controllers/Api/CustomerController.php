<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Customer;
use App\Core\Request;

class CustomerController extends Controller
{
    /**
     * Règles de validation pour la création d'un client
     *
     * @var array
     */
    protected $createRules = [
        'name' => 'required',
        'email' => 'email',
        'phone' => '',
        'address' => ''
    ];
    
    /**
     * Règles de validation pour la mise à jour d'un client
     *
     * @var array
     */
    protected $updateRules = [
        'name' => '',
        'email' => 'email',
        'phone' => '',
        'address' => ''
    ];
    
    /**
     * Messages d'erreur de validation personnalisés
     *
     * @var array
     */
    protected $validationMessages = [
        'name.required' => 'validation.required',
        'email.email' => 'validation.email'
    ];

    /**
     * Helper method to get the customer's last visit date
     *
     * @param Customer $customer
     * @return string|null
     */
    private function getLastVisitDate(Customer $customer): ?string
    {
        $lastVisit = null;
        $sales = $customer->sales();
        
        if (!empty($sales)) {
            // Trier les ventes par date en ordre décroissant
            usort($sales, function($a, $b) {
                return strtotime($b->sale_date ?? '0') - strtotime($a->sale_date ?? '0');
            });
            
            // Prendre la date de la première vente (la plus récente après le tri)
            if (isset($sales[0]) && isset($sales[0]->sale_date)) {
                $lastVisit = $sales[0]->sale_date;
            }
        }
        
        return $lastVisit;
    }
    
    /**
     * Liste tous les clients
     *
     * @return array
     */
    public function index(): array
    {
        try {
            $customers = Customer::all();
            $customersData = [];
            
            // Traiter chaque client et ajouter la dernière visite
            foreach ($customers as $customer) {
                $customerData = $customer->jsonSerialize();
                
                // Vérifier que $customer est bien une instance de Customer
                if ($customer instanceof Customer) {
                    $customerData['last_visit'] = $this->getLastVisitDate($customer);
                } else {
                    $customerData['last_visit'] = null;
                }
                
                $customersData[] = $customerData;
            }
            
            return $this->successResponse($customersData);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur de connexion à la base de données', $e->getMessage());
        }
    }
    
    /**
     * Affiche un client spécifique
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function show(Request $request, int $id): array
    {
        $customer = Customer::find($id);
        
        if (!$customer) {
            return $this->notFoundResponse();
        }
        
        $customerData = $customer->jsonSerialize();
        
        // Vérifier que $customer est bien une instance de Customer
        if ($customer instanceof Customer) {
            $customerData['last_visit'] = $this->getLastVisitDate($customer);
        } else {
            $customerData['last_visit'] = null;
        }
        
        return $this->successResponse($customerData);
    }
    
    /**
     * Crée un nouveau client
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
        
            // Création du client
            $customer = Customer::create($validatedData);
        
            $customerData = $customer->jsonSerialize();
            $customerData['last_visit'] = $this->getLastVisitDate($customer) ?? null;
        
            return $this->successResponse($customerData, trans('api.customer.created'), 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la création du client', $e->getMessage());
        }
    }
    
    /**
     * Met à jour un client existant
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function update(Request $request, int $id): array
    {
        try {
            $customer = Customer::find($id);
        
            if (!$customer) {
                return $this->notFoundResponse();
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
        
            // Mise à jour du client
            $customer->fill($validatedData);
            $customer->save();
        
            $customerData = $customer->jsonSerialize();
            $customerData['last_visit'] = $customer instanceof Customer ? $this->getLastVisitDate($customer) : null;
        
            return $this->successResponse($customerData, trans('api.customer.updated'));
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la mise à jour du client', $e->getMessage());
        }
    }
    
    /**
     * Supprime un client
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function destroy(Request $request, int $id): array
    {
        try {
        $customer = Customer::find($id);
        
        if (!$customer) {
                return $this->notFoundResponse();
            }
            
            $customer->delete();
            
            return $this->successResponse(null, trans('api.customer.deleted'));
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la suppression du client', $e->getMessage());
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
     * Réponse pour un client non trouvé
     *
     * @return array
     */
    private function notFoundResponse(): array
    {
        return [
            'success' => false,
            'message' => trans('api.customer.not_found'),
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