<?php

declare(strict_types=1);

namespace Drupal\prono_rencontre;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;

/**
 * Provides a list controller for the rencontre entity type.
 */
final class RencontreListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   */
  public function buildHeader(): array {
    $header['id'] = $this->t('ID');
    $header['label'] = $this->t('Match'); // On affiche le nom du match
    $header['date'] = $this->t('Date');
    $header['journee'] = $this->t('Journée');
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\prono_rencontre\RencontreInterface $entity */
    $row['id'] = $entity->id();
    $row['label'] = $entity->label(); // Affiche "Equipe A vs Equipe B"
    $row['date'] = $entity->get('date_debut')->value;
    
    // Récupère le nom de la journée si elle existe
    $journee = $entity->get('journee')->entity;
    $row['journee'] = $journee ? $journee->label() : '';

    return $row + parent::buildRow($entity);
  }
}