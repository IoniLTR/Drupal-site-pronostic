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
 *   id = "prono_classement_competition",
 *   admin_label = @Translation("Classement - Compétition"),
 *   category = @Translation("Pronostics")
 * )
 */
final class ClassementCompetitionBlock extends BlockBase implements ContainerFactoryPluginInterface {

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

    // Trouver la compétition liée à cette journée.
    $comp = $this->extractCompetitionRef($node);
    if (!$comp) {
      return ['#markup' => '<em>Champ compétition introuvable sur cette journée (vérifie le nom machine).</em>'];
    }

    $field = $comp['field_name'];         // ex: field_competition
    $competition_id = (int) $comp['target_id'];

    // Table Drupal standard pour un champ node : node__{field}
    $table_node_comp = 'node__' . $field;
    $col_target = $field . '_target_id';

    // Sécurité : si la table n'existe pas, on n'explose pas la page.
    $schema = $this->database->schema();
    if (!$schema->tableExists($table_node_comp) || !$schema->fieldExists($table_node_comp, $col_target)) {
      return ['#markup' => '<em>Table de champ compétition introuvable (nom machine du champ incorrect).</em>'];
    }

    /**
     * Tables :
     * - prono_pronostic (utilisateur, rencontre, points)
     * - prono_rencontre (id, journee)
     * - node__{field_competition} (entity_id = id journée, {field}_target_id = id compétition)
     */
    $query = $this->database->select('prono_pronostic', 'p');
    $query->addField('p', 'utilisateur', 'uid');
    $query->addExpression('SUM(p.points)', 'total_points');

    $query->join('prono_rencontre', 'r', 'r.id = p.rencontre');
    $query->join($table_node_comp, 'nc', 'nc.entity_id = r.journee');
    $query->condition('nc.' . $col_target, $competition_id);

    $query->groupBy('uid');
    $query->orderBy('total_points', 'DESC');

    $rows = $query->execute()->fetchAllAssoc('uid');

    if (!$rows) {
      return ['#markup' => '<em>Aucun pronostic enregistré pour cette compétition.</em>'];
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
      'title' => ['#markup' => '<h3>Classement de la compétition</h3>'],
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

  /**
   * Trouve le champ de référence compétition sur le node "journee".
   * 👉 Mets TON champ en 1er dès que tu connais son nom.
   */
  private function extractCompetitionRef(NodeInterface $journee): ?array {
    $candidates = [
      // ✅ TON champ réel (vu dans Manage fields)
      'field_journee_2_ligue_2',

      // Fallbacks éventuels
      'field_competition',
      'field_ligue',
      'field_competition_ref',
      'field_ligue_ref',
    ];

    foreach ($candidates as $field) {
      if ($journee->hasField($field) && !$journee->get($field)->isEmpty()) {
        return [
          'field_name' => $field,
          'target_id' => (int) $journee->get($field)->target_id,
        ];
      }
    }

    return NULL;
  }


}
