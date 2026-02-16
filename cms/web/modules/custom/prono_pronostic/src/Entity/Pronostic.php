<?php

declare(strict_types=1);

namespace Drupal\prono_pronostic\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Entity\Form\DeleteMultipleForm;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\prono_pronostic\Form\PronosticForm;
use Drupal\prono_pronostic\PronosticAccessControlHandler;
use Drupal\prono_pronostic\PronosticInterface;
use Drupal\prono_pronostic\PronosticListBuilder;
use Drupal\prono_pronostic\Routing\PronosticHtmlRouteProvider;
use Drupal\views\EntityViewsData;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;

/**
 * Defines the pronostic entity class.
 */
#[ContentEntityType(
  id: 'prono_pronostic',
  label: new TranslatableMarkup('Pronostic'),
  label_collection: new TranslatableMarkup('Pronostics'),
  label_singular: new TranslatableMarkup('pronostic'),
  label_plural: new TranslatableMarkup('pronostics'),
  entity_keys: [
    'id' => 'id',
    'label' => 'id', // Utilise l'ID comme label par défaut car il n'y a pas de titre
    'uuid' => 'uuid',
  ],
  handlers: [
    'list_builder' => PronosticListBuilder::class,
    'views_data' => EntityViewsData::class,
    'access' => PronosticAccessControlHandler::class,
    'form' => [
      'add' => PronosticForm::class,
      'edit' => PronosticForm::class,
      'delete' => ContentEntityDeleteForm::class,
      'delete-multiple-confirm' => DeleteMultipleForm::class,
    ],
    'route_provider' => [
      'html' => PronosticHtmlRouteProvider::class,
    ],
  ],
  links: [
    'collection' => '/admin/content/prono-pronostic',
    'add-form' => '/prono-pronostic/add',
    'canonical' => '/prono-pronostic/{prono_pronostic}',
    'edit-form' => '/prono-pronostic/{prono_pronostic}/edit', // Ajout de /edit pour éviter le conflit
    'delete-form' => '/prono-pronostic/{prono_pronostic}/delete',
    'delete-multiple-form' => '/admin/content/prono-pronostic/delete-multiple',
  ],
  admin_permission: 'administer prono_pronostic',
  base_table: 'prono_pronostic',
  label_count: [
    'singular' => '@count pronostics',
    'plural' => '@count pronostics',
  ],
  field_ui_base_route: 'entity.prono_pronostic.settings',
)]
class Pronostic extends ContentEntityBase implements PronosticInterface {

  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    // 1. D'abord récupérer les définitions standard (ID, UUID, Created, etc.)
    $fields = parent::baseFieldDefinitions($entity_type);

    // 2. Vous pouvez surcharger les labels des champs standard ici si nécessaire
    $fields['id']->setLabel(new TranslatableMarkup('ID'));
    $fields['uuid']->setLabel(new TranslatableMarkup('UUID'));

    // --- CHAMPS PERSONNALISÉS ---

    // Champ pour la rencontre (référence à l'entité Rencontre)
    $fields['rencontre'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Rencontre'))
      ->setDescription(new TranslatableMarkup('Référence à la rencontre'))
      ->setRequired(TRUE)
      ->setSettings([
        'target_type' => 'prono_rencontre', // Assurez-vous que l'ID de votre entité Rencontre est bien celui-ci
        'handler' => 'default',
      ])
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'entity_reference_label',
        'weight' => -5,
        'settings' => [
          'link' => TRUE,
        ],
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => -5,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => '60',
          'placeholder' => '',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Champ pour l'utilisateur (référence à l'entité User)
    $fields['utilisateur'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Utilisateur'))
      ->setDescription(new TranslatableMarkup('Référence à l\'utilisateur'))
      ->setRequired(TRUE)
      ->setSettings([
        'target_type' => 'user',
        'handler' => 'default',
      ])
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'entity_reference_label',
        'weight' => -4,
        'settings' => [
          'link' => TRUE,
        ],
      ])
      ->setDisplayOptions('form', [
        'type' => 'entity_reference_autocomplete',
        'weight' => -4,
        'settings' => [
          'match_operator' => 'CONTAINS',
          'size' => '60',
          'placeholder' => '',
        ],
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Score équipe domicile
    $fields['score_domicile'] = BaseFieldDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('Score équipe domicile'))
      ->setDescription(new TranslatableMarkup('Nombre de buts marqués par l\'équipe à domicile'))
      ->setSettings([
        'min' => 0,
        'max' => 99,
      ])
      ->setDefaultValue(0)
      ->setRequired(FALSE)
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'number_integer',
        'weight' => -1,
      ])
      ->setDisplayOptions('form', [
        'type' => 'number',
        'weight' => -1,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    // Score équipe adverse
    $fields['score_adverse'] = BaseFieldDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('Score équipe adverse'))
      ->setDescription(new TranslatableMarkup('Nombre de buts marqués par l\'équipe adverse'))
      ->setSettings([
        'min' => 0,
        'max' => 99,
      ])
      ->setDefaultValue(0)
      ->setRequired(FALSE)
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'number_integer',
        'weight' => 0,
      ])
      ->setDisplayOptions('form', [
        'type' => 'number',
        'weight' => 0,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    
    // Points obtenus (calculés quand le score réel du match est connu).
    $fields['points'] = BaseFieldDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('Points'))
      ->setDescription(new TranslatableMarkup('Points obtenus pour ce pronostic'))
      ->setDefaultValue(0)
      ->setSetting('unsigned', TRUE)
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'number_integer',
        'weight' => 20,
      ])
      ->setDisplayOptions('form', [
        'type' => 'number',
        'weight' => 20,
      ])
      ->setDisplayConfigurable('form', FALSE)
      ->setDisplayConfigurable('view', TRUE);


    return $fields;
  }
}