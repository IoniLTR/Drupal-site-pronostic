<?php

use Drupal\Core\Field\BaseFieldDefinition;

/**
 * Implements hook_update_N().
 * Ajoute tous les champs manquants à l'entité prono_rencontre.
 */
function prono_pronostic_update_10002(): string {
    $definition_update_manager = \Drupal::entityDefinitionUpdateManager();
    $entity_type_manager = \Drupal::entityTypeManager();
    
    // Récupérer les définitions de champs depuis l'entité
    $field_definitions = \Drupal\prono_pronostic\Entity\Pronostic::baseFieldDefinitions(
        $entity_type_manager->getDefinition('prono_pronostic')
    );
    
    // Liste des champs à installer
    $fields_to_install = [
        'rencontre',
        'score_domicile', 
        'score_adverse',
        'utilisateur'
    ];
    
    foreach ($fields_to_install as $field_name) {
        if (isset($field_definitions[$field_name])) {
            $definition_update_manager->installFieldStorageDefinition(
                $field_name,
                'prono_pronostic',
                'prono_pronostic',
                $field_definitions[$field_name]
            );
        }
    }
    
    return "Tous les champs de l'entité prono_pronostic ont été ajoutés.";
}