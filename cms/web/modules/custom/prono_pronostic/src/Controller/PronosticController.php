<?php

declare(strict_types=1);

namespace Drupal\prono_pronostic\Controller;

use Drupal\Core\Controller\ControllerBase;
use Drupal\Core\Entity\EntityFormBuilderInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\RequestStack; // NOUVEAU

/**
 * Returns responses for Pronostic routes.
 */
class PronosticController extends ControllerBase {

  protected $entityTypeManager;
  protected $entityFormBuilder;
  protected $requestStack; // NOUVEAU

  // Mise à jour du constructeur pour récupérer la requête (URL)
  public function __construct(EntityTypeManagerInterface $entity_type_manager, EntityFormBuilderInterface $entity_form_builder, RequestStack $request_stack) {
    $this->entityTypeManager = $entity_type_manager;
    $this->entityFormBuilder = $entity_form_builder;
    $this->requestStack = $request_stack;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('entity_type.manager'),
      $container->get('entity.form_builder'),
      $container->get('request_stack') // NOUVEAU
    );
  }

  /**
   * Affiche le formulaire d'ajout de pronostic.
   */
  public function addPronosticPage() {
    // 1. Récupérer l'ID de la rencontre depuis l'URL (?rencontre=12)
    $rencontre_id = $this->requestStack->getCurrentRequest()->query->get('rencontre');

    // 2. Préparer les valeurs par défaut
    $default_values = [
      'utilisateur' => $this->currentUser()->id(),
    ];

    // Si on a un ID de rencontre dans l'URL, on le pré-remplit
    if ($rencontre_id) {
      $default_values['rencontre'] = $rencontre_id;
    }

    // 3. Créer l'entité avec ces valeurs
    $pronostic = $this->entityTypeManager->getStorage('prono_pronostic')->create($default_values);

    $form = $this->entityFormBuilder->getForm($pronostic);

    return [
      '#type' => 'markup',
      'form' => $form,
    ];
  }
}