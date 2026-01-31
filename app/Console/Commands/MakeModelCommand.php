<?php

namespace App\Console\Commands;

use App\Console\AnimatedCommand;

/**
 * Commande pour créer un nouveau modèle
 */
class MakeModelCommand extends AnimatedCommand
{
    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'make:model';
    }
    
    /**
     * {@inheritdoc}
     */
    public function getDescription(): string
    {
        return 'Crée un nouveau modèle';
    }
    
    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        try {
            // Afficher un titre
            $this->title("CRÉATION DE MODÈLE");
            
            // Vérifier les arguments
            if (empty($this->args[0])) {
                $this->error("Nom du modèle requis.");
                echo "Usage: php calvino make:model [nom_modele]\n";
                exit(1);
            }
            
            $modelName = $this->args[0];
            
            // Animation de préparation
            $this->loading("Préparation de l'environnement...", 1, "simple");
            
            // Créer le modèle
            $this->createModel($modelName);
            
        } catch (\Exception $e) {
            $this->error("Erreur: " . $e->getMessage());
            exit(1);
        }
    }
    
    /**
     * Crée un fichier de modèle
     *
     * @param string $modelName
     * @return bool
     */
    protected function createModel(string $modelName): bool
    {
        // S'assurer que le nom commence par une majuscule
        $modelName = ucfirst($modelName);
        
        // Animation de vérification
        $this->loading("Vérification du nom du modèle...", 1, "dots");
        
        // Définir le chemin du fichier
        $modelsPath = BASE_PATH . '/app/Models';
        $filePath = $modelsPath . '/' . $modelName . '.php';
        
        // Vérifier si le répertoire existe
        if (!is_dir($modelsPath)) {
            $this->loading("Création du répertoire des modèles...", 1);
            mkdir($modelsPath, 0777, true);
        }
        
        // Vérifier si le fichier existe déjà
        if (file_exists($filePath)) {
            $this->error("Le modèle '{$modelName}' existe déjà.");
            return false;
        }
        
        // Créer le contenu du fichier
        $tableName = $this->pluralize(strtolower($modelName));
        
        $this->loading("Génération du template du modèle...", 1, "blocks");
        $modelContent = $this->getModelTemplate($modelName, $tableName);
        
        // Animation d'écriture
        $this->wait("Écriture du fichier modèle...", 1);
        
        // Écrire dans le fichier
        if (file_put_contents($filePath, $modelContent) !== false) {
            $this->success("Modèle '{$modelName}' créé avec succès");
            echo "Fichier créé: " . $filePath . "\n\n";
            
            // Demander si l'utilisateur veut également créer une migration
            if ($this->confirm("Voulez-vous créer une migration pour ce modèle?")) {
                $this->loading("Initialisation du gestionnaire de base de données...", 1);
                $dbManager = $this->initDatabaseServices();
                
                $this->wait("Création de la migration pour '{$modelName}'...", 2);
                $result = $dbManager->createMigrationFile($modelName);
                
                if ($result) {
                    $this->success("Fichier de migration créé avec succès");
                    if (is_string($result)) {
                        echo "Fichier créé: " . $result . "\n";
                    }
                } else {
                    $this->error("Erreur lors de la création du fichier de migration.");
                }
            }
            
            return true;
        }
        
        $this->error("Erreur lors de la création du fichier modèle.");
        return false;
    }
    
    /**
     * Retourne le template pour un modèle
     *
     * @param string $modelName
     * @param string $tableName
     * @return string
     */
    protected function getModelTemplate(string $modelName, string $tableName): string
    {
        return <<<PHP
<?php

namespace App\Models;

use App\Core\Model;

/**
 * Modèle {$modelName}
 */
class {$modelName} extends Model
{
    /**
     * Table associée au modèle
     *
     * @var string
     */
    protected string \$table = '{$tableName}';
    
    /**
     * Clé primaire
     *
     * @var string
     */
    protected string \$primaryKey = 'id';
    
    /**
     * Champs remplissables
     *
     * @var array
     */
    protected array \$fillable = [
        // Définissez ici les champs remplissables
    ];
    
    /**
     * Relations
     */
    
    // Définissez ici vos méthodes de relation
}
PHP;
    }
    
    /**
     * Convertit un mot au pluriel (simple)
     *
     * @param string $singular
     * @return string
     */
    protected function pluralize(string $singular): string
    {
        $lastChar = substr($singular, -1);
        
        if ($lastChar === 'y') {
            return substr($singular, 0, -1) . 'ies';
        } elseif ($lastChar === 's' || $lastChar === 'x' || $lastChar === 'z' || 
                  substr($singular, -2) === 'ch' || substr($singular, -2) === 'sh') {
            return $singular . 'es';
        } else {
            return $singular . 's';
        }
    }
} 