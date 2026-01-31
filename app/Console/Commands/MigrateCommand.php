<?php

namespace App\Console\Commands;

use App\Console\AnimatedCommand;
use App\Providers\MigrationServiceProvider;

/**
 * Commande pour exécuter les migrations
 */
class MigrateCommand extends AnimatedCommand
{
    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'migrate';
    }
    
    /**
     * {@inheritdoc}
     */
    public function getDescription(): string
    {
        return 'Exécute les migrations';
    }
    
    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        try {
            // Afficher le titre
            $this->title("MIGRATIONS DE BASE DE DONNÉES");
            
            // Animation de préparation
            $this->loading("Initialisation du processus de migration...", 2, "simple");
            
            // S'assurer que le service de base de données est enregistré
            $dbProvider = new \App\Providers\DatabaseServiceProvider($this->app);
            $dbProvider->register();
            
            // Animation de connexion à la base de données
            $this->loading("Connexion à la base de données...", 2, "dots");
            
            // Si le service migrate n'existe pas, on l'initialise
            if (!$this->app->has('migrate')) {
                $migrateProvider = new MigrationServiceProvider($this->app);
                $migrateProvider->register();
            }
            
            // Animation sans affichage des détails de migrations
            $this->wait("Préparation des migrations...", 2);
            
            // Récupérer le service de migration
            $migrate = $this->app->make('migrate');
            
            // Compte à rebours avant de commencer
            $this->countdown(3, "Exécution des migrations dans");
            
            // Exécuter les migrations
            $migrate->run();
            
            // Message de succès
            $this->success("Migrations exécutées avec succès");
        } catch (\Exception $e) {
            // Message d'erreur
            $this->error("Erreur lors des migrations: " . $e->getMessage());
            exit(1);
        }
    }
} 