<?php

declare(strict_types=1);

namespace Drupal\prono_pronostic\Form;

use Drupal\Core\Entity\ContentEntityForm;
use Drupal\Core\Form\FormStateInterface;

/**
 * Form controller for the pronostic entity edit forms.
 */
final class PronosticForm extends ContentEntityForm {

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state) {
    $form = parent::buildForm($form, $form_state);

    // LOGIQUE DE SÉCURITÉ :
    // On cache le champ utilisateur pour les non-admins.
    // La valeur est déjà définie par le Controller (addPronosticPage) ou par l'entité existante.
    $current_user = \Drupal::currentUser();

    // Si l'utilisateur n'a pas la permission d'administrer les pronostics
    if (!$current_user->hasPermission('administer prono_pronostic')) {
      // On cache simplement le champ, Drupal utilisera la valeur par défaut définie dans l'entité.
      if (isset($form['utilisateur'])) {
        $form['utilisateur']['#access'] = FALSE;
      }
    }

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function save(array $form, FormStateInterface $form_state): int {
    $result = parent::save($form, $form_state);

    $message_args = ['%label' => $this->entity->label()];
    
    switch ($result) {
      case SAVED_NEW:
        $this->messenger()->addStatus($this->t('Votre pronostic pour %label a bien été enregistré !', $message_args));
        break;

      case SAVED_UPDATED:
        $this->messenger()->addStatus($this->t('Le pronostic pour %label a été mis à jour.', $message_args));
        break;

      default:
        throw new \LogicException('Could not save the entity.');
    }

    // Redirection vers la page d'accueil après avoir parié (ou ailleurs selon vos besoins)
    $form_state->setRedirect('<front>');

    return $result;
  }

}