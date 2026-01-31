<?php

namespace App\Controllers\Api;

use App\Core\Controller;
use App\Models\Sale;
use App\Models\Product;
use App\Models\Customer;
use App\Models\User;
use App\Models\Category;
use App\Models\Notification;
use App\Models\Manufacturer;

class DashboardController extends Controller
{
    /**
     * Statistiques générales pour le tableau de bord
     *
     * @return array
     */
    public function stats(): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Nombre total de produits
            $total_products = $db->executeQuery("SELECT COUNT(*) as count FROM products")[0]['count'] ?? 0;
            
            // Nombre total de clients
            $total_customers = $db->executeQuery("SELECT COUNT(*) as count FROM customers")[0]['count'] ?? 0;
            
            // Nombre total d'utilisateurs
            $total_users = $db->executeQuery("SELECT COUNT(*) as count FROM users")[0]['count'] ?? 0;
            
            // Chiffre d'affaires total (toutes les ventes)
            $total_revenue = $db->executeQuery("SELECT SUM(total_amount) as sum FROM sales")[0]['sum'] ?? 0;
            
            // Nombre total de ventes
            $total_sales = $db->executeQuery("SELECT COUNT(*) as count FROM sales")[0]['count'] ?? 0;
            
            // Ventes du jour
            $today = date('Y-m-d');
            $today_sales = $db->executeQuery("SELECT COUNT(*) as count FROM sales WHERE DATE(sale_date) = ?", [$today])[0]['count'] ?? 0;
            
            // Chiffre d'affaires du jour
            $today_revenue = $db->executeQuery("SELECT SUM(total_amount) as sum FROM sales WHERE DATE(sale_date) = ?", [$today])[0]['sum'] ?? 0;
            
            // Produits à faible stock (moins de 10 unités)
            $low_stock_count = $db->executeQuery("SELECT COUNT(*) as count FROM products WHERE stock < 10")[0]['count'] ?? 0;
            
            // Clients du jour
            $today_customers = $db->executeQuery("
                SELECT COUNT(DISTINCT customer_id) as count 
                FROM sales 
                WHERE DATE(sale_date) = ?", 
                [$today]
            )[0]['count'] ?? 0;
            
            // Produits expirés
            $expired_products = $db->executeQuery("
                SELECT COUNT(*) as count 
                FROM products 
                WHERE expiry_date < CURRENT_DATE()", 
                []
            )[0]['count'] ?? 0;
            
            // Statistiques comparées avec hier
            $yesterday = date('Y-m-d', strtotime('-1 day'));
            $yesterday_revenue = $db->executeQuery("SELECT SUM(total_amount) as sum FROM sales WHERE DATE(sale_date) = ?", [$yesterday])[0]['sum'] ?? 0;
            $yesterday_customers = $db->executeQuery("SELECT COUNT(DISTINCT customer_id) as count FROM sales WHERE DATE(sale_date) = ?", [$yesterday])[0]['count'] ?? 0;
            
            // Calculer les pourcentages d'évolution
            $revenue_growth = ($yesterday_revenue > 0) ? (($today_revenue - $yesterday_revenue) / $yesterday_revenue) * 100 : 0;
            $customers_growth = ($yesterday_customers > 0) ? (($today_customers - $yesterday_customers) / $yesterday_customers) * 100 : 0;
            
            return [
                'success' => true,
                'data' => [
                    'total_products' => (int)$total_products,
                    'total_customers' => (int)$total_customers,
                    'total_users' => (int)$total_users,
                    'total_revenue' => (float)$total_revenue,
                    'total_sales' => (int)$total_sales,
                    'today_sales' => (int)$today_sales,
                    'today_revenue' => (float)$today_revenue,
                    'today_customers' => (int)$today_customers,
                    'low_stock_count' => (int)$low_stock_count,
                    'expired_products' => (int)$expired_products,
                    'revenue_growth' => round($revenue_growth, 2),
                    'customers_growth' => round($customers_growth, 2),
                ]
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des statistiques',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Données pour le graphique des ventes avec période configurable
     *
     * @param string $period Période ('day', 'week', 'month', 'year')
     * @return array
     */
    public function salesChartByPeriod(string $period = 'day'): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Définir la période et le format en fonction du paramètre
            switch ($period) {
                case 'day':
                    // Données des dernières 24 heures par heure
                    $start_date = date('Y-m-d H:i:s', strtotime('-23 hours'));
                    $end_date = date('Y-m-d H:i:s');
                    $group_by = "DATE_FORMAT(sale_date, '%H:00')";
                    $date_format = "DATE_FORMAT(sale_date, '%H:00')";
                    $label_format = "H";
                    break;
                    
                case 'week':
                    // Données des 7 derniers jours
                    $start_date = date('Y-m-d', strtotime('-6 days'));
                    $end_date = date('Y-m-d');
                    $group_by = "DATE(sale_date)";
                    $date_format = "DATE(sale_date)";
                    $label_format = "d/m";
                    break;
                    
                case 'month':
                    // Données des 30 derniers jours par jour
                    $start_date = date('Y-m-d', strtotime('-29 days'));
                    $end_date = date('Y-m-d');
                    $group_by = "DATE(sale_date)";
                    $date_format = "DATE(sale_date)";
                    $label_format = "d/m";
                    break;
                    
                case 'year':
                    // Données de l'année en cours par mois
                    $start_date = date('Y-01-01');
                    $end_date = date('Y-12-31');
                    $group_by = "MONTH(sale_date)";
                    $date_format = "DATE_FORMAT(sale_date, '%Y-%m-01')";
                    $label_format = "M";
                    break;
                    
                default:
                    // Par défaut: 7 derniers jours
                    $start_date = date('Y-m-d', strtotime('-6 days'));
                    $end_date = date('Y-m-d');
                    $group_by = "DATE(sale_date)";
                    $date_format = "DATE(sale_date)";
                    $label_format = "d/m";
                    break;
            }
            
            // Récupérer les données selon la période
            $sales_query = "
                SELECT {$date_format} as date_label, 
                       SUM(total_amount) as total_amount,
                       COUNT(*) as count
                FROM sales 
                WHERE sale_date BETWEEN ? AND ?
                GROUP BY {$group_by}
                ORDER BY date_label ASC
            ";
            
            $sales_data = $db->executeQuery($sales_query, [$start_date, $end_date]);
            
            // Préparer les tableaux pour les données du graphique
            $dates = [];
            $amounts = [];
            $counts = [];
            
            // Remplir les tableaux avec les données récupérées
            if ($period === 'day') {
                // Pour les heures, initialiser toutes les heures
                for ($i = 0; $i < 24; $i++) {
                    $hour = sprintf('%02d:00', $i);
                    $dates[$hour] = $hour;
                    $amounts[$hour] = 0;
                    $counts[$hour] = 0;
                }
            } elseif ($period === 'week' || $period === 'month') {
                // Pour les jours, initialiser tous les jours de la période
                $current = strtotime($start_date);
                $end = strtotime($end_date);
                while ($current <= $end) {
                    $date_key = date('Y-m-d', $current);
                    $label = date($label_format, $current);
                    $dates[$date_key] = $label;
                    $amounts[$date_key] = 0;
                    $counts[$date_key] = 0;
                    $current = strtotime('+1 day', $current);
                }
            } elseif ($period === 'year') {
                // Pour les mois, initialiser tous les mois de l'année
                for ($i = 1; $i <= 12; $i++) {
                    $date_key = date('Y') . '-' . sprintf('%02d', $i) . '-01';
                    $label = date($label_format, strtotime($date_key));
                    $dates[$date_key] = $label;
                    $amounts[$date_key] = 0;
                    $counts[$date_key] = 0;
                }
            }
            
            // Remplir avec les données réelles
            foreach ($sales_data as $sale) {
                $date_key = $sale->date_label;
                
                if (isset($amounts[$date_key])) {
                    $amounts[$date_key] = $sale->total_amount;
                    $counts[$date_key] = $sale->count;
                }
            }
            
            // Convertir en tableaux pour la réponse JSON
            $labels = array_values($dates);
            $data_amounts = array_values($amounts);
            $data_counts = array_values($counts);
            
            return [
                'success' => true,
                'data' => [
                    'labels' => $labels,
                    'amounts' => $data_amounts,
                    'counts' => $data_counts,
                    'period' => $period
                ]
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des données de vente',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Données pour le graphique des ventes journalières (méthode de compatibilité)
     *
     * @return array
     */
    public function salesChart(): array
    {
        // Utilisé pour la compatibilité avec le code existant
        return $this->salesChartByPeriod('week');
    }
    
    /**
     * Données pour le graphique des ventes mensuelles
     *
     * @return array
     */
    public function monthlySalesChart(): array
    {
        try {
            $db = app()->resolve('db.manager');
            $year = date('Y');
            
            $monthly_data = [];
            $months = [];
            
            // Préparer un tableau pour les 12 mois
            for ($i = 1; $i <= 12; $i++) {
                $month_name = date('M', mktime(0, 0, 0, $i, 1));
                $months[$i] = [
                    'month' => $month_name,
                    'month_num' => $i,
                    'amount' => 0
                ];
            }
            
            // Récupérer les ventes pour chaque mois de l'année en cours
            $sales = $db->executeQuery("
                SELECT MONTH(sale_date) as month, SUM(total_amount) as total
                FROM sales 
                WHERE YEAR(sale_date) = ?
                GROUP BY MONTH(sale_date)
            ", [$year]);
            
            foreach ($sales as $sale) {
                if (isset($months[$sale->month])) {
                    $months[$sale->month]['amount'] = $sale->total;
                }
            }
            
            // Réorganiser pour l'API
            foreach ($months as $month_data) {
                $monthly_data[] = $month_data;
            }
            
            return [
                'success' => true,
                'data' => $monthly_data
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des ventes mensuelles',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Données pour le graphique des produits
     *
     * @return array
     */
    public function productsChart(): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Top 10 des produits les plus vendus
            $top_products = $db->executeQuery("
                SELECT p.id, p.name, SUM(sp.quantity) as total_sold
                FROM products p
                JOIN sale_details sp ON p.id = sp.product_id
                GROUP BY p.id, p.name
                ORDER BY total_sold DESC
                LIMIT 10
            ");
            
            // Formater les données pour le graphique
            $chart_data = [
                'labels' => [],
                'data' => []
            ];
            
            foreach ($top_products as $product) {
                $chart_data['labels'][] = $product->name;
                $chart_data['data'][] = (int) $product->total_sold;
            }
            
            return [
                'success' => true,
                'data' => $chart_data
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des données des produits',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Liste des produits à faible stock
     *
     * @return array
     */
    public function lowStock(): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Produits avec un stock inférieur à 10 unités
            $low_stock_products = $db->executeQuery("
                SELECT * FROM products 
                WHERE stock < 10
                ORDER BY stock ASC
            ");
            
            return [
                'success' => true,
                'data' => $low_stock_products
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des produits à faible stock',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Liste des produits expirés
     *
     * @return array
     */
    public function expiredProducts(): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Produits expirés (date d'expiration dépassée)
            $expired_products = $db->executeQuery("
                SELECT * FROM products 
                WHERE expiry_date < CURRENT_DATE()
                ORDER BY expiry_date ASC
            ");
            
            return [
                'success' => true,
                'data' => $expired_products
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des produits expirés',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Clients qui ont effectué un achat aujourd'hui
     *
     * @return array
     */
    public function todaysCustomers(): array
    {
        try {
            $db = app()->resolve('db.manager');
            $today = date('Y-m-d');
            
            // Clients qui ont acheté aujourd'hui
            $today_customers = $db->executeQuery("
                SELECT DISTINCT c.* 
                FROM customers c
                JOIN sales s ON c.id = s.customer_id
                WHERE DATE(s.sale_date) = ?
                ORDER BY c.name ASC
            ", [$today]);
            
            return [
                'success' => true,
                'data' => $today_customers
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des clients du jour',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Catégories populaires (basées sur les ventes)
     *
     * @return array
     */
    public function popularCategories(): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Récupérer les catégories les plus vendues
            $categories = $db->executeQuery("
                SELECT c.id, c.name, COUNT(sp.id) as sales_count
                FROM categories c
                JOIN products p ON p.category_id = c.id
                JOIN sale_details sp ON sp.product_id = p.id
                GROUP BY c.id, c.name
                ORDER BY sales_count DESC
            ");
            
            $total_sales = 0;
            foreach ($categories as $category) {
                $total_sales += $category->sales_count;
            }
            
            // Calculer les pourcentages
            $category_data = [];
            foreach ($categories as $category) {
                $percentage = ($total_sales > 0) ? round(($category->sales_count / $total_sales) * 100) : 0;
                $category_data[] = [
                    'name' => $category->name,
                    'percentage' => $percentage,
                    'count' => $category->sales_count
                ];
            }
            
            return [
                'success' => true,
                'data' => $category_data
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des catégories populaires',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Récupère les ventes récentes pour le tableau de bord
     *
     * @return array
     */
    public function recentSales(): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Récupérer les 5 dernières ventes
            $sales = $db->executeQuery("
                SELECT s.id, s.reference, s.sale_date, s.total_amount, s.status,
                       c.name as customer_name, c.id as customer_id
                FROM sales s
                JOIN customers c ON s.customer_id = c.id
                ORDER BY s.sale_date DESC
                LIMIT 5
            ");
            
            $formatted_sales = [];
            foreach ($sales as $sale) {
                $formatted_sales[] = [
                    'id' => $sale->id,
                    'reference' => $sale->reference,
                    'date' => date('d/m/Y', strtotime($sale->sale_date)),
                    'customer' => [
                        'id' => $sale->customer_id,
                        'name' => $sale->customer_name
                    ],
                    'amount' => $sale->total_amount,
                    'status' => $sale->status
                ];
            }
            
            return [
                'success' => true,
                'data' => $formatted_sales
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des ventes récentes',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Récupère les notifications pour le tableau de bord
     *
     * @return array
     */
    public function notifications(): array
    {
        try {
            $db = app()->resolve('db.manager');
            $notifications = [];
            
            // 1. Produits à stock critique
            $critical_stock_products = $db->executeQuery("
                SELECT id, name, stock
                FROM products
                WHERE stock <= 5 AND stock > 0
                ORDER BY stock ASC
                LIMIT 5
            ");
            
            foreach ($critical_stock_products as $product) {
                $notifications[] = [
                    'type' => 'stock_critical',
                    'icon' => 'exclamation-circle',
                    'color' => 'danger',
                    'message' => "Le {$product->name} est presque épuisé",
                    'details' => "Stock restant: {$product->stock} unités",
                    'time' => 'Il y a 30 minutes',
                    'product_id' => $product->id
                ];
            }
            
            // 2. Produits expirés ou proche de l'expiration (30 jours)
            $expiry_date = date('Y-m-d', strtotime('+30 days'));
            $expiring_products = $db->executeQuery("
                SELECT id, name, expiry_date
                FROM products
                WHERE expiry_date <= ? AND expiry_date >= CURRENT_DATE()
                ORDER BY expiry_date ASC
                LIMIT 5
            ", [$expiry_date]);
            
            $expiring_count = count($expiring_products);
            if ($expiring_count > 0) {
                $notifications[] = [
                    'type' => 'expiration',
                    'icon' => 'clock',
                    'color' => 'warning',
                    'message' => "{$expiring_count} produits expirent dans les 30 prochains jours",
                    'details' => "Vérifiez la liste des produits à expiration proche",
                    'time' => 'Il y a 5 heures',
                    'count' => $expiring_count
                ];
            }
    
            
            // 4. Mise à jour du système
            $notifications[] = [
                'type' => 'update',
                'icon' => 'info-circle',
                'color' => 'info',
                'message' => "PharmaSys v2.3 est disponible",
                'details' => "Nouvelles fonctionnalités disponibles",
                'time' => 'Il y a 1 jour'
            ];
            
            return [
                'success' => true,
                'data' => $notifications
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des notifications',
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Récupère les produits les plus vendus
     *
     * @return array
     */
    public function topSellingProducts(): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Récupérer les produits les plus vendus avec leur catégorie
            $top_products = $db->executeQuery("
                SELECT p.id, p.name, p.price, c.name as category, 
                       SUM(sp.quantity) as total_sales
                FROM products p
                JOIN categories c ON p.category_id = c.id
                JOIN sale_details sp ON p.id = sp.product_id
                GROUP BY p.id, p.name, p.price, c.name
                ORDER BY total_sales DESC
                LIMIT 10
            ");
            
            $formatted_products = [];
            foreach ($top_products as $product) {
                $formatted_products[] = [
                    'id' => $product->id,
                    'name' => $product->name,
                    'category' => $product->category,
                    'price' => $product->price,
                    'sales' => (int) $product->total_sales
                ];
            }
            
            return [
                'success' => true,
                'data' => $formatted_products
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des produits les plus vendus',
                'error' => $e->getMessage()
            ];
        }
    }
    
    
    /**
     * Top des fournisseurs par livraisons
     *
     * @return array
     */
    public function topManufacturers(): array
    {
        try {
            $db = app()->resolve('db.manager');
            
            // Récupérer les fabricants avec le plus de livraisons
            $manufacturers = $db->executeQuery("
                SELECT m.id, m.name, COUNT(p.id) as deliveries_count, SUM(p.total_amount) as total_amount
                FROM manufacturers m
                JOIN products p ON m.id = p.manufacturer_id
                GROUP BY m.id, m.name
                ORDER BY deliveries_count DESC
                LIMIT 5
            ");
            
            $formatted_manufacturers = [];
            foreach ($manufacturers as $manufacturer) {
                $formatted_manufacturers[] = [
                    'id' => $manufacturer->id,
                    'name' => $manufacturer->name,
                    'deliveries_count' => $manufacturer->deliveries_count,
                    'total_amount' => $manufacturer->total_amount
                ];
            }
            
            return [
                'success' => true,
                'data' => $formatted_manufacturers
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Erreur lors de la récupération des meilleurs fournisseurs',
                'error' => $e->getMessage()
            ];
        }
    }
} 