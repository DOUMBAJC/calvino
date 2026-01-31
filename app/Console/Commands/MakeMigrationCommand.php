<?php

namespace App\Console\Commands;

use App\Console\AnimatedCommand;

/**
 * Commande pour créer un fichier de migration
 */
class MakeMigrationCommand extends AnimatedCommand
{
    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'make:migration';
    }
    
    /**
     * {@inheritdoc}
     */
    public function getDescription(): string
    {
        return 'Crée un fichier de migration';
    }
    
    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        try {
            // Afficher un titre
            $this->title("CRÉATION DE FICHIER DE MIGRATION");
            
            // Vérifier les arguments
            if (empty($this->args[0])) {
                $this->error("Nom du modèle requis.");
                echo "Usage: php calvino make:migration [nom_modele]\n";
                exit(1);
            }
            
            $modelName = $this->args[0];
            
            // Animation de préparation
            $this->loading("Préparation de l'environnement...", 1, "simple");
            
            // Initialiser les services de base de données
            $dbManager = $this->initDatabaseServices();
            
            // Animation de génération
            $this->wait("Génération du fichier de migration pour '$modelName'...", 2);
            
            // Créer le fichier de migration
            $result = $dbManager->createMigrationFile($modelName);
            
            if ($result) {
                // Message de succès
                $this->success("Fichier de migration créé avec succès");
                
                // Afficher le chemin du fichier
                $path = $result;
                if (is_string($result)) {
                    $path = $result;
                } else if (is_bool($result)) {
                    $path = "database/migrations/XXX_{$modelName}.php";
                }
                
                echo "\nFichier créé: " . $path . "\n";
            } else {
                $this->error("Erreur lors de la création du fichier de migration.");
                exit(1);
            }
        } catch (\Exception $e) {
            $this->error("Erreur: " . $e->getMessage());
            exit(1);
        }
    }
} 