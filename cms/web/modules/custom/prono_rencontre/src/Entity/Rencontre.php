<?php

declare(strict_types=1);

namespace Drupal\prono_rencontre\Entity;

use Drupal\Core\Entity\Attribute\ContentEntityType;
use Drupal\Core\Entity\ContentEntityBase;
use Drupal\Core\Entity\ContentEntityDeleteForm;
use Drupal\Core\Entity\Form\DeleteMultipleForm;
use Drupal\Core\Entity\EntityStorageInterface; // Ajout nécessaire pour preSave
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\prono_rencontre\Form\RencontreForm;
use Drupal\prono_rencontre\RencontreAccessControlHandler;
use Drupal\prono_rencontre\RencontreInterface;
use Drupal\prono_rencontre\RencontreListBuilder;
use Drupal\prono_rencontre\Routing\RencontreHtmlRouteProvider;
use Drupal\views\EntityViewsData;
use Drupal\Core\Entity\EntityTypeInterface;
use Drupal\Core\Field\BaseFieldDefinition;

/**
 * Defines the rencontre entity class.
 */
#[ContentEntityType(
  id: 'prono_rencontre',
  label: new TranslatableMarkup('Rencontre'),
  label_collection: new TranslatableMarkup('Rencontres'),
  label_singular: new TranslatableMarkup('rencontre'),
  label_plural: new TranslatableMarkup('rencontres'),
  entity_keys: [
    'id' => 'id',
    'label' => 'label', // CORRECTION : On utilise le champ label, pas l'id
    'uuid' => 'uuid',
  ],
  handlers: [
    'list_builder' => RencontreListBuilder::class,
    'views_data' => EntityViewsData::class,
    'access' => RencontreAccessControlHandler::class,
    'form' => [
      'add' => RencontreForm::class,
      'edit' => RencontreForm::class,
      'delete' => ContentEntityDeleteForm::class,
      'delete-multiple-confirm' => DeleteMultipleForm::class,
    ],
    'route_provider' => [
      'html' => RencontreHtmlRouteProvider::class,
    ],
  ],
  links: [
    'collection' => '/admin/content/prono-rencontre',
    'add-form' => '/prono-rencontre/add',
    'canonical' => '/prono-rencontre/{prono_rencontre}',
    'edit-form' => '/prono-rencontre/{prono_rencontre}/edit', // Ajout de /edit par sécurité
    'delete-form' => '/prono-rencontre/{prono_rencontre}/delete',
    'delete-multiple-form' => '/admin/content/prono-rencontre/delete-multiple',
  ],
  admin_permission: 'administer prono_rencontre',
  base_table: 'prono_rencontre',
  label_count: [
    'singular' => '@count rencontres',
    'plural' => '@count rencontres',
  ],
  field_ui_base_route: 'entity.prono_rencontre.settings',
)]
class Rencontre extends ContentEntityBase implements RencontreInterface {

  /**
   * {@inheritdoc}
   * Cette fonction génère automatiquement le titre du match avant la sauvegarde.
   */
  public function preSave(EntityStorageInterface $storage) {
    parent::preSave($storage);

    // On crée automatiquement le titre : "Domicile vs Extérieur"
    $titre = $this->get('equipe_domicile')->value . ' vs ' . $this->get('equipe_adverse')->value;
    $this->set('label', $titre);
  }
  
  /**
   * {@inheritdoc}
   */
  public static function baseFieldDefinitions(EntityTypeInterface $entity_type) {
    // Toujours appeler le parent
    $fields = parent::baseFieldDefinitions($entity_type);
      
    // Le champ Label (sera rempli automatiquement par preSave)
    $fields['label'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Label'))
      ->setDescription(new TranslatableMarkup('Le nom de la rencontre (auto)'))
      ->setRequired(FALSE) // On le met non requis car on le remplit auto
      ->setSetting('max_length', 255)
      ->setDisplayConfigurable('view', TRUE);
      // On cache le label du formulaire car il est automatique

    // Champ pour la journée
    $fields['journee'] = BaseFieldDefinition::create('entity_reference')
      ->setLabel(new TranslatableMarkup('Journée'))
      ->setDescription(new TranslatableMarkup('Référence à la journée'))
      ->setRequired(TRUE)
      ->setSettings([
      'target_type' => 'node',
      'handler' => 'default',
      'handler_settings' => [
        'target_bundles' => [
        'journee' => 'journee',
        ],
      ],
      ])
      ->setDisplayOptions('view', [
      'label' => 'above',
      'type' => 'entity_reference_label',
      'weight' => -5,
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

    $fields['equipe_domicile'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Équipe à domicile'))
      ->setSettings([
        'max_length' => 255,
        'text_processing' => 0,
      ])
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'string',
        'weight' => -4,
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -4,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);

    $fields['equipe_adverse'] = BaseFieldDefinition::create('string')
      ->setLabel(new TranslatableMarkup('Équipe adverse'))
      ->setSettings([
        'max_length' => 255,
        'text_processing' => 0,
      ])
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'label' => 'inline',
        'type' => 'string',
        'weight' => -3,
      ])
      ->setDisplayOptions('form', [
        'type' => 'string_textfield',
        'weight' => -3,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);
    
    // Date de début
    $fields['date_debut'] = BaseFieldDefinition::create('datetime')
      ->setLabel(new TranslatableMarkup('Date de début'))
      ->setSettings([
        'datetime_type' => 'datetime',
      ])
      ->setRequired(TRUE)
      ->setDisplayOptions('view', [
        'label' => 'above',
        'type' => 'datetime_default',
        'weight' => -2,
      ])
      ->setDisplayOptions('form', [
        'type' => 'datetime_default',
        'weight' => -2,
      ])
      ->setDisplayConfigurable('form', TRUE)
      ->setDisplayConfigurable('view', TRUE);
    
    // Statut du match
$fields['statut'] = BaseFieldDefinition::create('list_string')
  ->setLabel(new TranslatableMarkup('Statut'))
  ->setRequired(TRUE)
  ->setSettings([
    'allowed_values' => [
      'a_venir' => 'À venir',
      'en_cours' => 'En cours',
      'termine' => 'Terminé',
    ],
  ])
  ->setDefaultValue('a_venir')
  ->setDisplayOptions('view', [
    'label' => 'inline',
    'type' => 'list_default',
    'weight' => -1,
  ])
  ->setDisplayOptions('form', [
    'type' => 'options_select',
    'weight' => -1,
  ])
  ->setDisplayConfigurable('form', TRUE)
  ->setDisplayConfigurable('view', TRUE);

    // Score équipe domicile
    $fields['score_domicile'] = BaseFieldDefinition::create('integer')
      ->setLabel(new TranslatableMarkup('Score Dom.'))
      ->setSettings(['min' => 0, 'max' => 99])
      ->setDefaultValue(null) // Null par défaut tant que le match n'est pas joué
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
      ->setLabel(new TranslatableMarkup('Score Ext.'))
      ->setSettings(['min' => 0, 'max' => 99])
      ->setDefaultValue(null)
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
      
    return $fields;
  }
}