<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
use App\Services\NotificationService;
use App\Core\Auth;
use App\Core\Request;
use App\Services\AuditService;
use App\Models\SaleDetail;
use App\Core\Model;

class SaleController extends Controller
{
    /**
     * Règles de validation pour la création d'une vente
     *
     * @var array
     */
    protected $createRules = [
        'customer_email' => 'required|integer',
        'products' => 'required|array',
        'total_amount' => 'numeric',
        'payment_method' => '',
        'payment_status' => ''
    ];
    
    /**
     * Messages d'erreur de validation personnalisés
     *
     * @var array
     */
    protected $validationMessages = [
        'customer_email.required' => 'validation.required',
        'customer_phone.required' => 'validation.required',
        'products.required' => 'validation.required',
        'products.array' => 'validation.array',
        'total_amount.numeric' => 'validation.numeric'
    ];
    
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
     * Constructeur
     */
    public function __construct()
    {
        parent::__construct();
        $this->notificationService = new NotificationService();
        $this->auth = new Auth();
    }

    /**
     * Liste toutes les ventes
     *
     * @param Request $request
     * @return array
     */
    public function index(Request $request): array
    {
        try {
            // Paramètres de pagination et de tri
            $page = (int) $request->input('page', 1);
            $limit = (int) $request->input('limit', 10);
            $sortBy = $request->input('sort_by', 'created_at');
            $sortOrder = $request->input('sort_order', 'desc');
            
            // Validation des paramètres
            $validSortFields = ['id', 'customer_id', 'total_amount', 'payment_status', 'created_at'];
            if (!in_array($sortBy, $validSortFields)) {
                $sortBy = 'created_at';
            }
            
            $validSortOrders = ['asc', 'desc'];
            if (!in_array(strtolower($sortOrder), $validSortOrders)) {
                $sortOrder = 'desc';
            }
            
            // Calculer l'offset
            $offset = ($page - 1) * $limit;
            
            // Récupérer les ventes avec pagination et tri 
            // Utiliser le gestionnaire de base de données mais avec une approche plus ORM
            $db = app()->resolve('db.manager');
            $order = $sortOrder === 'asc' ? 'ASC' : 'DESC';
            $salesData = $db->executeQuery(
                "SELECT * FROM sales ORDER BY {$sortBy} {$order} LIMIT ? OFFSET ?", 
                [$limit, $offset]
            );
            
            // Compter le nombre total de ventes
            $totalResult = $db->executeQuery("SELECT COUNT(*) as total FROM sales");
            $totalSales = $totalResult[0]->total ?? 0;
            
            // Convertir les résultats en instances de Sale
            $sales = [];
            foreach ($salesData as $saleData) {
                $sale = new Sale();
                $sale->fill((array) $saleData);
                $saleArray = $sale->jsonSerialize();
                $customer = $sale->customer();
                $saleArray['customer'] = $customer ?? null;
                $user = $sale->user();
                $saleArray['seller'] = $user ?? null;
                $sales[] = $saleArray;
            }
            
            // Journaliser l'opération de consultation
            $currentUser = $this->auth->user();
            AuditService::logAction(
                $currentUser->id,
                'list',
                'sales',
                "Consultation de la liste des ventes",
                null,
                ['page' => $page, 'limit' => $limit, 'sort_by' => $sortBy, 'sort_order' => $sortOrder]
            );
            
            return $this->successResponse([
                'sales' => $sales,
                'pagination' => [
                    'total' => $totalSales,
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total_pages' => ceil($totalSales / $limit)
                ]
            ]);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur de connexion à la base de données', $e->getMessage());
        }
    }

    /**
     * Affiche une vente spécifique
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function show(Request $request, int $id): array
    {
        try {
            $sale = Sale::find($id);
            
            if (!$sale) {
                return $this->notFoundResponse();
            }
            
            $saleData = $sale->jsonSerialize();
            $saleData['customer'] = $sale->customer() ?? null;
            $saleData['saller'] = $sale->user() ?? null;
            $saleData['products'] = $this->getSaleProducts($sale->id);
            
            // Journaliser l'opération de consultation
            $currentUser = $this->auth->user();
            AuditService::logAction(
                $currentUser->id,
                'view',
                'sales',
                "Consultation de la vente #{$id}",
                null,
                ['sale_id' => $id]
            );
            
            return $this->successResponse($saleData);
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la récupération de la vente', $e->getMessage());
        }
    }

    /**
     * Récupère les produits associés à une vente
     *
     * @param int $sale_id
     * @return array
     */
    private function getSaleProducts(int $sale_id): array
    {
        // Récupérer les détails de vente pour cette vente
        $saleDetails = SaleDetail::where('sale_id', $sale_id)->get();
        $products = [];
        
        if ($saleDetails && is_array($saleDetails) && !empty($saleDetails)) {
            foreach ($saleDetails as $detail) {
                $product = Product::find($detail->product_id);
                if ($product) {
                    // Vérifier que les propriétés existent
                    $quantity = isset($detail->quantity) ? $detail->quantity : 0;
                    $unitPrice = isset($detail->unit_price) ? $detail->unit_price : 0;
                    $totalPrice = isset($detail->total_price) ? $detail->total_price : 0;
                    
                    // Si total_price est vide mais que nous avons quantity et unit_price, calculer le total
                    if (empty($totalPrice) && !empty($quantity) && !empty($unitPrice)) {
                        $totalPrice = $quantity * $unitPrice;
                    }
                    
                    $product->pivot = (object)[
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $totalPrice
                    ];
                    $products[] = $product;
                }
            }
        }

        return $products;
    }
    
    /**
     * Valide les changements d'une transaction
     *
     * @return void
     */
    private function commitTransaction(): void
    {
        $dbManager = app()->resolve('db.manager');
        $pdo = $this->getDbConnection($dbManager);
        $pdo->commit();
    }
    
    /**
     * Annule les changements d'une transaction
     *
     * @return void
     */
    private function rollbackTransaction(): void
    {
        $dbManager = app()->resolve('db.manager');
        $pdo = $this->getDbConnection($dbManager);
        $pdo->rollBack();
    }
    
    /**
     * Démarre une transaction
     *
     * @return void
     */
    private function beginTransaction(): void
    {
        $dbManager = app()->resolve('db.manager');
        $pdo = $this->getDbConnection($dbManager);
        $pdo->beginTransaction();
    }
    
    /**
     * Récupère la connexion PDO depuis le gestionnaire de base de données
     *
     * @param mixed $dbManager
     * @return \PDO
     */
    private function getDbConnection($dbManager): \PDO
    {
        // Exécuter une requête simple pour obtenir un PDOStatement
        $result = $dbManager->executeQuery("SELECT 1");
        
        // Utiliser la réflection pour extraire la connexion PDO
        $reflection = new \ReflectionObject($dbManager);
        $connectionProperty = $reflection->getProperty('connection');
        $connectionProperty->setAccessible(true);
        
        return $connectionProperty->getValue($dbManager);
    }

    /**
     * Crée une nouvelle vente
     *
     * @param Request $request
     * @return array
     */
    public function store(Request $request): array
    {
        try {
            
            try {
                // Démarrer une transaction
                $this->beginTransaction();
                
                // Récupérer les données du client
                $customerName = $request->input('customer_name');
                $customerEmail = $request->input('customer_email');
                $customerPhone = $request->input('customer_phone');
                $customerAddress = $request->input('customer_address');
                
                // Rechercher ou créer le client
                $customer = null;
                
                $customer = Customer::where('email', $customerEmail)->first();
                
                // Si le client n'existe pas, le créer
                if (!$customer && !empty($customerName)) {
                    $customer = new Customer();
                    $customer->name = $customerName;
                    $customer->email = $customerEmail ?? '';
                    $customer->phone = $customerPhone ?? '';
                    $customer->address = $customerAddress ?? '';
                    
                    if (!$customer->save()) {
                        throw new \Exception("Erreur lors de la création du client");
                    }
                } elseif (!$customer) {
                    throw new \Exception("Les informations du client sont insuffisantes");
                }
                
                // Récupérer l'utilisateur connecté (vendeur)
                $currentUser = $this->auth->user();
                
                // Créer une nouvelle vente
                $sale = new Sale();
                $sale->invoice_number = Sale::generateInvoiceNumber();
                $sale->customer_id = $customer->id;
                $sale->user_id = $currentUser->id;
                $sale->sale_date = date('Y-m-d H:i:s');
                $sale->payment_method = $request->input('payment_method') ?? 'cash';
                $sale->payment_status = $sale->payment_method == 'cash' ? 'paid' : $request->input('payment_status') ?? 'pending';
                $sale->note = $request->input('note') ?? '';
                $sale->discount = $request->input('discount') ?? 0;
                
                // Calculer le montant total
                $totalAmount = 0;
                $productsData = $request->input('products');
                
                if (!is_array($productsData) || empty($productsData)) {
                    throw new \Exception("Aucun produit n'a été fourni pour cette vente");
                }
                
                // Vérifier si les produits existent et ont suffisamment de stock
                $productsToUpdate = [];
                $saleDetails = [];
                
                foreach ($productsData as $productData) {
                    if (!isset($productData['product_id']) || !isset($productData['quantity']) || !isset($productData['unit_price'])) {
                        throw new \Exception("Les données du produit sont incomplètes");
                    }
                    
                    $productId = $productData['product_id'];
                    $quantity = $productData['quantity'];
                    $unitPrice = $productData['unit_price'];
                    
                    if (!is_numeric($quantity) || $quantity <= 0) {
                        throw new \Exception("La quantité du produit doit être un nombre positif");
                    }
                    
                    if (!is_numeric($unitPrice) || $unitPrice <= 0) {
                        throw new \Exception("Le prix unitaire du produit doit être un nombre positif");
                    }
                    
                    $product = Product::find($productId);
                    if (!$product) {
                        throw new \Exception("Produit ID {$productId} non trouvé");
                    }
                    
                    if ($product->stock < $quantity) {
                        throw new \Exception("Stock insuffisant pour le produit {$product->name} (disponible: {$product->stock}, demandé: {$quantity})");
                    }
                    
                    $discount = $productData['discount'] ?? 0;
                    $totalPrice = $quantity * $unitPrice;
                    
                    if ($discount > 0) {
                        $totalPrice -= ($totalPrice * $discount / 100);
                    }
                    
                    $totalAmount += $totalPrice;
                    
                    // Préparer les données pour la mise à jour du stock
                    $productsToUpdate[] = [
                        'product' => $product,
                        'quantity' => $quantity
                    ];
                    
                    // Préparer les détails de vente
                    $saleDetails[] = [
                        'product_id' => $productId,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'discount' => $discount,
                        'total_price' => $totalPrice
                    ];
                }
                
                // Appliquer la remise globale si elle existe
                if (isset($sale->discount) && $sale->discount > 0) {
                    $totalAmount -= ($totalAmount * $sale->discount / 100);
                }
                
                // Si le montant total est fourni dans la requête, l'utiliser
                $requestTotalAmount = $request->input('total_amount');
                if ($requestTotalAmount !== null && is_numeric($requestTotalAmount)) {
                    $totalAmount = $requestTotalAmount;
                }
                
                $sale->total_amount = $totalAmount;

                if (!$sale->save()) {
                    throw new \Exception("Erreur lors de l'enregistrement de la vente");
                }

                // Enregistrer les détails de vente
                foreach ($saleDetails as $detail) {
                    $saleDetail = new SaleDetail();
                    $saleDetail->sale_id = $sale->id;
                    $saleDetail->product_id = $detail['product_id'];
                    $saleDetail->quantity = $detail['quantity'];
                    $saleDetail->unit_price = $detail['unit_price'];
                    $saleDetail->discount = $detail['discount'];
                    $saleDetail->total_price = $detail['total_price'];
                    
                    if (!$saleDetail->save()) {
                        throw new \Exception("Erreur lors de l'enregistrement des détails de vente");
                    }
                }
                
                // Mettre à jour le stock des produits
                foreach ($productsToUpdate as $item) {
                    $product = $item['product'];
                    $product->stock -= $item['quantity'];
                    
                    if (!$product->save()) {
                        throw new \Exception("Erreur lors de la mise à jour du stock du produit {$product->name}");
                    }
                    
                    // Vérifier si le stock est bas
                    $this->checkLowStock($product);
                }
                
                // Si le paiement est marqué comme effectué, créer une transaction
                if ($sale->payment_status === 'paid') {
                    $sale->addPayment(
                        $totalAmount,
                        $sale->payment_method,
                        $currentUser->id,
                        null,
                        "Paiement initial pour la vente #{$sale->invoice_number}"
                    );
                }
                
                $this->commitTransaction();
                
                // Journaliser l'opération
                AuditService::logAction(
                    $currentUser->id,
                    'create',
                    'sales',
                    "Création d'une nouvelle vente #{$sale->id}",
                    null,
                    ['sale_id' => $sale->id, 'total_amount' => $totalAmount]
                );
                
                // Récupérer les données complètes de la vente pour la réponse
                $saleData = $sale->jsonSerialize();
                $saleData['customer'] = $customer;
                $saleData['products'] = $this->getSaleProducts($sale->id);
                
                return $this->successResponse($saleData, 'Vente créée avec succès', 201);
                
            } catch (\Exception $e) {
                $this->rollbackTransaction();
                throw $e;
            }
            
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la création de la vente', $e->getMessage());
        }
    }

    /**
     * Vérifie si le stock d'un produit est bas et envoie une notification si nécessaire
     *
     * @param Product $product
     * @return void
     */
    private function checkLowStock(Product $product): void
    {
        $lowStockThreshold = 10; // Seuil de stock bas

        if ($product->stock <= $lowStockThreshold) {
            $this->notificationService->notifyLowStock(
                $product->id,
                $product->name,
                $product->stock
            );
        }
    }


    /**
     * Réponse pour une vente non trouvée
     *
     * @return array
     */
    private function notFoundResponse(): array
    {
        return [
            'success' => false,
            'message' => trans('api.sale.not_found'),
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
    
    /**
     * Génère une facture pour une vente
     *
     * @param Request $request
     * @param int $id
     * @return array|string
     */
    public function generateInvoice(Request $request, int $id)
    {
        try {
            $sale = Sale::find($id);
            
            if (!$sale) {
                return $this->notFoundResponse();
            }
            
            $customer = Customer::find($sale->customer_id);
            $products = $this->getSaleProducts($sale->id);
            
            // Récupérer l'utilisateur connecté
            $currentUser = $this->auth->user();
            
            // Journaliser l'opération
            AuditService::logAction(
                $currentUser->id,
                'generate_invoice',
                'sales',
                "Génération de la facture pour la vente #{$sale->id}",
                null,
                ['sale_id' => $sale->id]
            );
            
            $date = date('d/m/Y', strtotime($sale->sale_date));
            
            // Commencer à capturer la sortie
            ob_start();
            
            // Le code HTML de la facture
            include __DIR__ . '/../../../app/Views/invoices/template.php';
            
            $html = ob_get_clean();
            
            // Forcer le téléchargement du fichier
            header('Content-Type: text/html');
            header('Content-Disposition: attachment; filename="facture_' . $sale->invoice_number . '.html"');
            echo $html;
            exit;
            
        } catch (\Exception $e) {
            return $this->errorResponse('Erreur lors de la génération de la facture', $e->getMessage());
        }
    }

    /**
     * Récupère l'historique des transactions d'une vente
     *
     * @param Request $request
     * @param int $id
     * @return array
     */
    public function getTransactions(Request $request, int $id): array
    {
        try {
            // Récupérer la vente
            $sale = Sale::find($id);
            if (!$sale) {
                return $this->notFoundResponse();
            }
            
            // Récupérer l'utilisateur connecté
            $currentUser = $this->auth->user();
            
            // Récupérer les transactions
            $transactions = $sale->transactions();
            
            // Enrichir les données des transactions
            $enrichedTransactions = [];
            foreach ($transactions as $transaction) {
                $transactionData = $transaction->jsonSerialize();
                
                // Ajouter des informations sur l'utilisateur qui a effectué la transaction
                $user = $transaction->user();
                $transactionData['user'] = $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email
                ] : null;
                
                $enrichedTransactions[] = $transactionData;
            }
            
            // Journaliser l'opération
            AuditService::logAction(
                $currentUser->id,
                'view_transactions',
                'sales',
                "Consultation des transactions de la vente #{$sale->id}",
                null,
                ['sale_id' => $sale->id]
            );
            
            return $this->successResponse([
                'sale_id' => $sale->id,
                'invoice_number' => $sale->invoice_number,
                'total_amount' => $sale->total_amount,
                'paid_amount' => $sale->getPaidAmount(),
                'remaining_balance' => $sale->getRemainingBalance(),
                'payment_status' => $sale->payment_status,
                'transactions' => $enrichedTransactions
            ]);
            
        } catch (\Exception $e) {
            return $this->errorResponse("Erreur lors de la récupération des transactions", $e->getMessage());
        }
    }
}
