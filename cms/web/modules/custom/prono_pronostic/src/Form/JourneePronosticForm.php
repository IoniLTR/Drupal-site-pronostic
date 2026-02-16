<?php

declare(strict_types=1);

namespace Drupal\prono_pronostic\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\node\NodeInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

final class JourneePronosticForm extends FormBase {

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {}

  public static function create(ContainerInterface $container): self {
    return new self(
      $container->get('entity_type.manager'),
    );
  }

  public function getFormId(): string {
    return 'prono_pronostic_journee_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state, ?NodeInterface $node = NULL): array {
    if (!$node || $node->bundle() !== 'journee') {
      $form['#markup'] = $this->t('Formulaire indisponible.');
      return $form;
    }

    $uid = (int) $this->currentUser()->id();
    $journee_id = (int) $node->id();

    // Load rencontres of the journee.
    $rencontres = $this->entityTypeManager->getStorage('prono_rencontre')->loadByProperties([
      'journee' => $journee_id,
    ]);

    // Sort by date.
    usort($rencontres, function($a, $b) {
      return strcmp((string) $a->get('date_debut')->value, (string) $b->get('date_debut')->value);
    });

    $form['#tree'] = TRUE;
    $form['journee_id'] = ['#type' => 'hidden', '#value' => $journee_id];

    $form['matches'] = [
      '#type' => 'container',
    ];

    $now = new \DateTimeImmutable('now', new \DateTimeZone(date_default_timezone_get()));

    foreach ($rencontres as $rencontre) {
      $rid = (int) $rencontre->id();
      $date_str = (string) $rencontre->get('date_debut')->value;
      $date = new \DateTimeImmutable($date_str ?: 'now');
      $started = $date <= $now;

      $dom = (string) $rencontre->get('equipe_domicile')->value;
      $adv = (string) $rencontre->get('equipe_adverse')->value;

      // Existing pronostic for this user + match (if any).
      $existing = $this->entityTypeManager->getStorage('prono_pronostic')->loadByProperties([
        'rencontre' => $rid,
        'utilisateur' => $uid,
      ]);
      $existing = $existing ? reset($existing) : NULL;

      $default_home = $existing ? (int) $existing->get('score_domicile')->value : '';
      $default_away = $existing ? (int) $existing->get('score_adverse')->value : '';

      $form['matches'][$rid] = [
        '#type' => 'details',
        '#title' => $this->t('@dom vs @adv — @date', [
          '@dom' => $dom,
          '@adv' => $adv,
          '@date' => $date->format('d/m/Y H:i'),
        ]),
        '#open' => TRUE,
      ];

      $form['matches'][$rid]['rencontre_id'] = ['#type' => 'hidden', '#value' => $rid];

      // If match started: lock inputs (but still show values).
      $form['matches'][$rid]['score_domicile'] = [
        '#type' => 'number',
        '#title' => $this->t('Score @team', ['@team' => $dom]),
        '#min' => 0,
        '#max' => 99,
        '#default_value' => $default_home,
        '#disabled' => $started,
      ];

      $form['matches'][$rid]['score_adverse'] = [
        '#type' => 'number',
        '#title' => $this->t('Score @team', ['@team' => $adv]),
        '#min' => 0,
        '#max' => 99,
        '#default_value' => $default_away,
        '#disabled' => $started,
      ];

      if ($started) {
        $form['matches'][$rid]['locked'] = [
          '#type' => 'item',
          '#markup' => $this->t('Match commencé : pronostic verrouillé.'),
        ];
      }
    }

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Enregistrer mes pronostics'),
    ];

    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $matches = $form_state->getValue('matches') ?? [];
    $now = new \DateTimeImmutable('now', new \DateTimeZone(date_default_timezone_get()));

    foreach ($matches as $rid => $values) {
      $rencontre = $this->entityTypeManager->getStorage('prono_rencontre')->load((int) $rid);
      if (!$rencontre) {
        continue;
      }

      $date_str = (string) $rencontre->get('date_debut')->value;
      $date = new \DateTimeImmutable($date_str ?: 'now');
      $started = $date <= $now;

      // If started: block saving if user tries to change anything.
      if ($started) {
        // Nothing to validate (fields disabled), but keep the rule strict.
        continue;
      }

      // Optional: force both scores if one is filled.
      $h = $values['score_domicile'] ?? NULL;
      $a = $values['score_adverse'] ?? NULL;
      if (($h === '' && $a !== '') || ($h !== '' && $a === '')) {
        $form_state->setErrorByName("matches][$rid", $this->t('Renseigne les 2 scores pour ce match.'));
      }
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $uid = (int) $this->currentUser()->id();
    $matches = $form_state->getValue('matches') ?? [];

    $now = new \DateTimeImmutable('now', new \DateTimeZone(date_default_timezone_get()));
    $storage = $this->entityTypeManager->getStorage('prono_pronostic');

    foreach ($matches as $rid => $values) {
      $rid = (int) $rid;

      $rencontre = $this->entityTypeManager->getStorage('prono_rencontre')->load($rid);
      if (!$rencontre) {
        continue;
      }

      $date_str = (string) $rencontre->get('date_debut')->value;
      $date = new \DateTimeImmutable($date_str ?: 'now');
      if ($date <= $now) {
        continue; // match started => forbidden
      }

      $home = $values['score_domicile'] ?? '';
      $away = $values['score_adverse'] ?? '';
      if ($home === '' || $away === '') {
        continue; // skip empty pronos
      }

      // One pronostic per user per match.
      $existing = $storage->loadByProperties([
        'rencontre' => $rid,
        'utilisateur' => $uid,
      ]);
      $pronostic = $existing ? reset($existing) : $storage->create([
        'rencontre' => $rid,
        'utilisateur' => $uid,
      ]);

      $pronostic->set('score_domicile', (int) $home);
      $pronostic->set('score_adverse', (int) $away);
      $pronostic->save();
    }

    $this->messenger()->addStatus($this->t('Pronostics enregistrés.'));
  }
}
