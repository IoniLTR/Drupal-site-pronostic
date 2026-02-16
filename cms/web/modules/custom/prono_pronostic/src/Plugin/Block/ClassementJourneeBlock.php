<?php

declare(strict_types=1);

namespace Drupal\prono_pronostic\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Database\Connection;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\node\NodeInterface;

/**
 * @Block(
 *   id = "prono_classement_journee",
 *   admin_label = @Translation("Classement - Journée"),
 *   category = @Translation("Pronostics")
 * )
 */
final class ClassementJourneeBlock extends BlockBase implements ContainerFactoryPluginInterface {

  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly Connection $database,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new self(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('database'),
      $container->get('entity_type.manager'),
    );
  }

  public function build(): array {
    $node = \Drupal::routeMatch()->getParameter('node');

    if (!$node instanceof NodeInterface || $node->bundle() !== 'journee') {
      return ['#markup' => '<em>Classement disponible sur une page journée.</em>'];
    }

    $journee_id = (int) $node->id();

    /**
     * Tables :
     * - prono_pronostic (utilisateur, rencontre, points)
     * - prono_rencontre (id, journee)
     */
    $query = $this->database->select('prono_pronostic', 'p');
    $query->addField('p', 'utilisateur', 'uid');
    $query->addExpression('SUM(p.points)', 'total_points');

    // Pronostic -> rencontre
    $query->join('prono_rencontre', 'r', 'r.id = p.rencontre');
    $query->condition('r.journee', $journee_id);

    $query->groupBy('uid');
    $query->orderBy('total_points', 'DESC');

    $rows = $query->execute()->fetchAllAssoc('uid');

    if (!$rows) {
      return ['#markup' => '<em>Aucun pronostic enregistré pour cette journée.</em>'];
    }

    $uids = array_map('intval', array_keys($rows));
    $users = $this->entityTypeManager->getStorage('user')->loadMultiple($uids);

    $header = [
      $this->t('#'),
      $this->t('Utilisateur'),
      $this->t('Points'),
    ];

    $table_rows = [];
    $rank = 1;

    foreach ($rows as $uid => $row) {
      $uid = (int) $uid;
      $name = isset($users[$uid]) ? $users[$uid]->label() : ('User ' . $uid);

      $table_rows[] = [
        $rank,
        $name,
        (int) $row->total_points,
      ];
      $rank++;
    }

    return [
      '#type' => 'container',
      'title' => ['#markup' => '<h3>Classement de la journée</h3>'],
      'table' => [
        '#type' => 'table',
        '#header' => $header,
        '#rows' => $table_rows,
      ],
      '#cache' => [
        'contexts' => ['route'],
        'max-age' => 0,
      ],
    ];
  }

}
