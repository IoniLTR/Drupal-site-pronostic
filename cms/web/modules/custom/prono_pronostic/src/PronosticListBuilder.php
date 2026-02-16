<?php

declare(strict_types=1);

namespace Drupal\prono_pronostic;

use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityListBuilder;

/**
 * Provides a list controller for the pronostic entity type.
 */
final class PronosticListBuilder extends EntityListBuilder {

  /**
   * {@inheritdoc}
   * Définit les titres des colonnes du tableau.
   */
  public function buildHeader(): array {
    $header['id'] = $this->t('ID');
    $header['rencontre'] = $this->t('Rencontre');
    $header['utilisateur'] = $this->t('Parieur');
    $header['score_domicile'] = $this->t('Score Dom.');
    $header['score_adverse'] = $this->t('Score Adv.');
    // Ajoute les colonnes par défaut (Opérations : Modifier, Supprimer)
    return $header + parent::buildHeader();
  }

  /**
   * {@inheritdoc}
   * Définit les données pour chaque ligne.
   */
  public function buildRow(EntityInterface $entity): array {
    /** @var \Drupal\prono_pronostic\PronosticInterface $entity */

    $row['id'] = $entity->id();

    // Récupérer le nom de la rencontre liée (si elle existe)
    // On utilise ->entity pour charger l'entité référencée, puis ->label() pour son nom.
    $rencontre = $entity->get('rencontre')->entity;
    $row['rencontre'] = $rencontre ? $rencontre->label() : $this->t('Non défini');

    // Récupérer le nom de l'utilisateur (si il existe)
    $user = $entity->get('utilisateur')->entity;
    $row['utilisateur'] = $user ? $user->getDisplayName() : $this->t('Anonyme');

    // Afficher les scores
    $row['score_domicile'] = $entity->get('score_domicile')->value;
    $row['score_adverse'] = $entity->get('score_adverse')->value;

    return $row + parent::buildRow($entity);
  }

}