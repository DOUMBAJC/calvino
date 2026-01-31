<?php

namespace App\Console;

/**
 * Bibliothèque d'animations console
 */
class ConsoleAnimation 
{
    // Définition des couleurs ANSI
    const GREEN = "\033[32m";
    const BLUE = "\033[34m";
    const YELLOW = "\033[33m";
    const RED = "\033[31m";
    const CYAN = "\033[36m";
    const MAGENTA = "\033[35m";
    const WHITE = "\033[37m";
    const BLACK = "\033[30m";
    const RESET = "\033[0m";
    const BOLD = "\033[1m";
    const BG_GREEN = "\033[42m";
    const BG_BLUE = "\033[44m";

    // Caractères pour les animations
    private $spinnerChars = ['⣾', '⣽', '⣻', '⢿', '⡿', '⣟', '⣯', '⣷'];
    private $simpleSpinnerChars = ['◜', '◝', '◞', '◟'];
    private $dotChars = ['.  ', '.. ', '...', ' ..', '  .', '   '];
    private $blockChars = ['▁', '▂', '▃', '▄', '▅', '▆', '▇', '█', '▇', '▆', '▅', '▄', '▃', '▂'];

    /**
     * Affiche une animation de chargement avec un spinner 
     */
    public function spinner($message, $duration = 3, $type = 'default') {
        echo self::BOLD . $message . self::RESET;
        
        $chars = $this->spinnerChars;
        if ($type === 'simple') {
            $chars = $this->simpleSpinnerChars;
        } elseif ($type === 'dots') {
            $chars = $this->dotChars;
        } elseif ($type === 'blocks') {
            $chars = $this->blockChars;
        }
        
        $colors = [self::CYAN, self::BLUE, self::MAGENTA, self::GREEN];
        $end = microtime(true) + $duration;
        
        while (microtime(true) < $end) {
            foreach ($chars as $i => $char) {
                $color = $colors[$i % count($colors)];
                echo "\r$message " . $color . $char . self::RESET;
                usleep(100000); // 100ms pause
            }
        }
        
        echo "\r$message " . self::GREEN . "Terminé ✓" . self::RESET . "\n";
    }

    /**
     * Affiche une barre de progression
     */
    public function progressBar($current, $total, $taskName, $style = 'default') {
        $percent = round(($current / $total) * 100);
        $bar = '';
        $bar_length = 30;
        $completed = floor(($current / $total) * $bar_length);
        
        if ($style === 'default') {
            for ($i = 0; $i < $bar_length; $i++) {
                if ($i < $completed) {
                    $bar .= self::GREEN . '█' . self::RESET;
                } else {
                    $bar .= self::BLUE . '░' . self::RESET;
                }
            }
        } elseif ($style === 'blocks') {
            for ($i = 0; $i < $bar_length; $i++) {
                if ($i < $completed) {
                    $bar .= self::BG_GREEN . ' ' . self::RESET;
                } else {
                    $bar .= self::BG_BLUE . ' ' . self::RESET;
                }
            }
        } elseif ($style === 'ascii') {
            for ($i = 0; $i < $bar_length; $i++) {
                if ($i < $completed) {
                    $bar .= self::GREEN . '=' . self::RESET;
                } else {
                    $bar .= self::BLUE . '-' . self::RESET;
                }
            }
        }
        
        echo "\r[" . $bar . "] " . self::YELLOW . "$percent%" . self::RESET . " - $taskName";
        
        if ($current == $total) {
            echo " " . self::GREEN . "✓" . self::RESET . "\n";
        }
    }
    
    /**
     * Affiche un titre avec un cadre
     */
    public function title($title, $color = null) {
        $textColor = $color ?? self::CYAN;
        $length = mb_strlen($title) + 8;
        $padding = str_repeat(' ', 4);
        
        echo self::BOLD . "\n╭" . str_repeat("─", $length) . "╮\n";
        echo "│" . str_repeat(" ", $length) . "│\n";
        echo "│" . $padding . $textColor . $title . self::RESET . self::BOLD . $padding . "│\n";
        echo "│" . str_repeat(" ", $length) . "│\n";
        echo "╰" . str_repeat("─", $length) . "╯" . self::RESET . "\n\n";
    }
    
    /**
     * Affiche un message de succès élaboré
     */
    public function success($message, $symbol = '🎉') {
        echo "\n" . self::BOLD . self::GREEN;
        
        $lines = [];
        $messageLength = mb_strlen($message) + 8;
        $symbolLength = mb_strlen($symbol);
        $lines[] = "╭" . str_repeat("─", $messageLength) . "╮";
        $lines[] = "│" . str_repeat(" ", $messageLength) . "│";
        $lines[] = "│    " . $message . "    │";
        $lines[] = "│" . str_repeat(" ", $messageLength) . "│";
        
        // Calculer l'espacement à gauche et à droite pour centrer le symbole
        $leftSpacing = floor(($messageLength - $symbolLength) / 2);
        $rightSpacing = $messageLength - $leftSpacing - $symbolLength;
        
        $lines[] = "│" . str_repeat(" ", $leftSpacing) . $symbol . str_repeat(" ", $rightSpacing) . "│";
        $lines[] = "╰" . str_repeat("─", $messageLength) . "╯";
        
        foreach ($lines as $line) {
            echo "$line\n";
            usleep(100000);
        }
        
        echo self::RESET . "\n";
    }
    
    /**
     * Affiche un message d'erreur
     */
    public function error($message) {
        echo "\n" . self::BOLD . self::RED;
        echo "⚠ ERREUR: $message" . self::RESET . "\n\n";
    }
    
    /**
     * Affiche un tableau de données stylisé
     */
    public function table($headers, $data) {
        // Déterminer la largeur des colonnes
        $columnWidths = [];
        foreach ($headers as $i => $header) {
            $columnWidths[$i] = mb_strlen($header);
            foreach ($data as $row) {
                $columnWidths[$i] = max($columnWidths[$i], mb_strlen($row[$i]));
            }
            $columnWidths[$i] += 2; // Padding
        }
        
        // Construire la ligne de séparation
        $separator = '+';
        foreach ($columnWidths as $width) {
            $separator .= str_repeat('-', $width + 2) . '+';
        }
        
        // Afficher l'en-tête
        echo $separator . "\n";
        echo "| ";
        foreach ($headers as $i => $header) {
            echo self::BOLD . str_pad($header, $columnWidths[$i]) . self::RESET . " | ";
        }
        echo "\n" . $separator . "\n";
        
        // Afficher les données
        foreach ($data as $row) {
            echo "| ";
            foreach ($row as $i => $cell) {
                echo str_pad($cell, $columnWidths[$i]) . " | ";
            }
            echo "\n";
        }
        
        echo $separator . "\n";
    }
    
    /**
     * Animation d'attente avec symboles aléatoires
     */
    public function waitRandom($message, $duration = 3) {
        $symbols = ['◆', '■', '●', '▲', '▼', '★', '✦', '♦', '♠', '♣', '♥'];
        $colors = [self::RED, self::GREEN, self::BLUE, self::YELLOW, self::MAGENTA, self::CYAN];
        $end = microtime(true) + $duration;
        
        echo $message . " ";
        
        while (microtime(true) < $end) {
            $color = $colors[array_rand($colors)];
            $symbol = $symbols[array_rand($symbols)];
            echo $color . $symbol . self::RESET;
            usleep(200000);
            echo "\b";
        }
        
        echo self::GREEN . "✓" . self::RESET . "\n";
    }
    
    /**
     * Affiche un compte à rebours
     */
    public function countdown($seconds, $message = "Démarrage dans") {
        echo "$message ";
        
        for ($i = $seconds; $i > 0; $i--) {
            echo self::BOLD . self::YELLOW . $i . self::RESET;
            sleep(1);
            echo "\b";
        }
        
        echo self::GREEN . "GO!" . self::RESET . "\n";
    }
    
    /**
     * Efface l'écran du terminal
     */
    public function clearScreen() {
        echo "\033[2J\033[;H";
    }
} 