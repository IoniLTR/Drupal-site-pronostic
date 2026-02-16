<?php

namespace Drupal\my_first_module\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Formulaire pour ajouter un pronostic de foot.
 */
class PronosticForm extends FormBase {

  /**
   * {@inheritdoc}
   */
  public function getFormId() {
    return 'my_first_module_pronostic_form';
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {

    $form['league_name'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Nom de la Ligue'),
      '#required' => TRUE,
      '#placeholder' => $this->t('Ex : Ligue 1, Premier League...'),
    ];

    $form['team_1'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Équipe 1'),
      '#required' => TRUE,
      '#placeholder' => $this->t('Ex : PSG'),
    ];

    $form['team_2'] = [
      '#type' => 'textfield',
      '#title' => $this->t('Équipe 2'),
      '#required' => TRUE,
      '#placeholder' => $this->t('Ex : Marseille'),
    ];

    $form['score_team_1'] = [
      '#type' => 'number',
      '#title' => $this->t('Score équipe 1'),
      '#min' => 0,
      '#default_value' => 0,
      '#required' => TRUE,
    ];

    $form['score_team_2'] = [
      '#type' => 'number',
      '#title' => $this->t('Score équipe 2'),
      '#min' => 0,
      '#default_value' => 0,
      '#required' => TRUE,
    ];

    $form['submit'] = [
      '#type' => 'submit',
      '#value' => $this->t('Enregistrer le pronostic'),
      '#button_type' => 'primary',
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function validateForm(array &$form, FormStateInterface $form_state) {
    // Simple validation : éviter que les deux équipes soient identiques.
    if (strtolower($form_state->getValue('team_1')) === strtolower($form_state->getValue('team_2'))) {
      $form_state->setErrorByName('team_2', $this->t('Les deux équipes doivent être différentes.'));
    }
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state) {
    $league = $form_state->getValue('league_name');
    $team1 = $form_state->getValue('team_1');
    $team2 = $form_state->getValue('team_2');
    $score1 = $form_state->getValue('score_team_1');
    $score2 = $form_state->getValue('score_team_2');

    $message = $this->t(
      'Pronostic enregistré : @team1 @score1 - @score2 @team2 (@league)',
      [
        '@team1' => $team1,
        '@score1' => $score1,
        '@score2' => $score2,
        '@team2' => $team2,
        '@league' => $league,
      ]
    );

    // Affiche le message à l’utilisateur.
    $this->messenger()->addStatus($message);

    // Ici tu pourrais ensuite : sauvegarder en base, envoyer un mail, etc.
  }

}
