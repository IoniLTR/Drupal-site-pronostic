<?php

declare(strict_types=1);

namespace Drupal\prono_pronostic\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Database\Database;

/**
 * Classement des pronostiqueurs.
 */
final class LeaderboardController extends ControllerBase {

  public function page(): array {
    $connection = Database::getConnection();

    $query = $connection->select('prono_pronostic', 'p');
    $query->addExpression('SUM(p.points)', 'total_points');
    $query->addField('p', 'utilisateur_target_id', 'uid');
    $query->condition('p.utilisateur_target_id', 0, '>');
    $query->groupBy('p.utilisateur_target_id');
    $query->orderBy('total_points', 'DESC');
    $query->range(0, 50);

    $results = $query->execute()->fetchAll();

    $rows = [];
    $rank = 1;

    foreach ($results as $row) {
      $account = $this->entityTypeManager()->getStorage('user')->load((int) $row->uid);
      $rows[] = [
        $rank,
        $account ? $account->getDisplayName() : $this->t('Utilisateur supprimé'),
        (int) $row->total_points,
      ];
      $rank++;
    }

    return [
      '#theme' => 'table',
      '#header' => ['#', $this->t('Pronostiqueur'), $this->t('Points')],
      '#rows' => $rows,
      '#empty' => $this->t('Aucun pronostic pour le moment.'),
    ];
  }

}
