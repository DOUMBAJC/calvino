<?php

namespace App\Console\Commands;

use App\Console\AnimatedCommand;

/**
 * Commande d'aide affichant toutes les commandes disponibles
 */
class HelpCommand extends AnimatedCommand
{
    /**
     * {@inheritdoc}
     */
    public function getName(): string
    {
        return 'help';
    }
    
    /**
     * {@inheritdoc}
     */
    public function getDescription(): string
    {
        return 'Affiche ce message d\'aide';
    }
    
    /**
     * {@inheritdoc}
     */
    public function handle(): void
    {
        // Animation de démarrage
        $this->animation->clearScreen();
        $this->loading("Chargement de l'aide...", 1, "dots");
        
        echo "\n";
        // Premier cadre - Logo CALVINO PRO avec animation
        echo "╭────────────────── 𝗣𝗛𝗔𝗥𝗠𝗔𝗖𝗜𝗘 𝗠𝗔𝗡𝗔𝗚𝗘𝗥 ────────────────────╮\n";
        
        // Animation du logo ligne par ligne
        $logoLines = [
            "│                                                         │",
            "│   ⚕️  Console d'administration de base de données        │",
            "│                                                         │",
            "│   🔷 ░█▀▀█ ░█▀▀█ ░█─── ░█──░█ ▀█▀ ░█▄─░█ ░█▀▀▀█         │",
            "│   🔷 ░█─── ░█▄▄█ ░█─── ░█▄▄▄█ ░█─ ░█░█░█ ░█──░█         │",
            "│   🔷 ░█▄▄█ ░█─── ░█▄▄█ ──░█── ▄█▄ ░█──▀█ ░█▄▄▄█         │",
            "│                    𝙋𝙍𝙊                                  │",
            "│                                                         │"
        ];
        
        foreach ($logoLines as $line) {
            echo $line . "\n";
            usleep(100000); // Animation progressive
        }
        
        echo "╰─────────────────────────────────────────────────────────╯\n\n";
        
        // Récupérer toutes les commandes pour le tableau
        $commandsHandler = new \App\Console\CommandsHandler($this->app);
        $commands = $commandsHandler->getCommands();
        
        // Créer un tableau de données pour les commandes
        $commandsData = [];
        foreach ($commands as $name => $command) {
            $commandsData[] = [
                $name,
                $command['description']
            ];
        }
        
        // Animation de chargement avant l'affichage des commandes
        $this->loading("Préparation de la liste des commandes...", 1, "blocks");
        
        // Deuxième cadre - Liste des commandes
        echo "╭──────────────────────────── 𝗖𝗢𝗠𝗠𝗔𝗡𝗗𝗘𝗦 ─────────────────────────────╮\n";
        echo "│                                                                    │\n";
        echo "│   \033[1;36m📊 GESTION BASE DE DONNÉES\033[0m                                       │\n";
        echo "│    \033[1;33m01\033[0m • \033[1;32mdb:create\033[0m       Crée la base de données                    │\n";
        echo "│    \033[1;33m02\033[0m • \033[1;32mmigrate\033[0m         Exécute les migrations                     │\n";
        echo "│    \033[1;33m03\033[0m • \033[1;32mdb:refresh\033[0m      Réinitialise toutes les tables             │\n";
        echo "│    \033[1;33m04\033[0m • \033[1;32mdb:tables\033[0m       Liste toutes les tables                    │\n";
        echo "│    \033[1;33m05\033[0m • \033[1;32mdb:seed\033[0m         Remplit la base de données avec des données│\n";
        echo "│                                                                    │\n";
        echo "│   \033[1;36m🔧 MANIPULATION DE TABLES\033[0m                                        │\n";
        echo "│    \033[1;33m06\033[0m • \033[1;32mdb:drop-table\033[0m   Supprime une table spécifique              │\n";
        echo "│    \033[1;33m07\033[0m • \033[1;32mdb:structure\033[0m    Affiche la structure d'une table           │\n";
        echo "│         \033[0;90mUsage: db:structure [nom_table]\033[0m                            │\n";
        echo "│    \033[1;33m08\033[0m • \033[1;32mdb:check\033[0m        Vérifie l'intégrité de la BD               │\n";
        echo "│                                                                    │\n";
        echo "│   \033[1;36m🔧 GESTION DES COLONNES\033[0m                                          │\n";
        echo "│    \033[1;33m09\033[0m • \033[1;32mdb:add-column\033[0m   Ajoute une colonne à une table             │\n";
        echo "│         \033[0;90mUsage: db:add-column [table] [nom] [type] [options]\033[0m        │\n";
        echo "│    \033[1;33m10\033[0m • \033[1;32mdb:modify-column\033[0m Modifie une colonne existante             │\n";
        echo "│         \033[0;90mUsage: db:modify-column [table] [nom] [type] [options]\033[0m     │\n";
        echo "│    \033[1;33m11\033[0m • \033[1;32mdb:drop-column\033[0m  Supprime une colonne d'une table           │\n";
        echo "│         \033[0;90mUsage: db:drop-column [table] [nom_colonne]\033[0m                │\n";
        echo "│                                                                    │\n";
        echo "│   \033[1;36m💾 IMPORT/EXPORT & REQUÊTES\033[0m                                      │\n";
        echo "│    \033[1;33m12\033[0m • \033[1;32mdb:export\033[0m       Exporte en fichier SQL                     │\n";
        echo "│         \033[0;90mUsage: db:export [table] [chemin] [data]\033[0m                   │\n";
        echo "│    \033[1;33m13\033[0m • \033[1;32mdb:import\033[0m       Importe un fichier SQL                     │\n";
        echo "│         \033[0;90mUsage: db:import [chemin_fichier]\033[0m                          │\n";
        echo "│    \033[1;33m14\033[0m • \033[1;32mdb:query\033[0m        Exécute une requête SQL                    │\n";
        echo "│         \033[0;90mUsage: db:query [requête_sql]\033[0m                              │\n";
        echo "│                                                                    │\n";
        echo "│   \033[1;36m🛠️ DÉVELOPPEMENT\033[0m                                                  │\n";
        echo "│    \033[1;33m15\033[0m • \033[1;32mmake:migration\033[0m  Crée un fichier de migration               │\n";
        echo "│         \033[0;90mUsage: make:migration [nom_modele]\033[0m                         │\n";
        echo "│    \033[1;33m16\033[0m • \033[1;32mmake:model\033[0m      Crée un modèle                             │\n";
        echo "│         \033[0;90mUsage: make:model [nom_modele]\033[0m                             │\n";
        echo "│    \033[1;33m17\033[0m • \033[1;32mhelp\033[0m            Affiche ce message d'aide                  │\n";
        echo "│                                                                    │\n";
        echo "╰────────────────────────────────────────────────────────────────────╯\n\n";
        
        // Message final
        $this->success("Utilisez ces commandes pour gérer votre application!");
    }
} 