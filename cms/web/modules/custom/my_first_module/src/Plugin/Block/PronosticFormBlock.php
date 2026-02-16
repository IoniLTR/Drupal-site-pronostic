<?php

namespace Drupal\my_first_module\Plugin\Block;

use Drupal\Core\Block\BlockBase;
use Drupal\Core\Form\FormBuilderInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\my_first_module\Form\PronosticForm;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Bloc qui affiche le formulaire de pronostic foot.
 */
#[\Drupal\Core\Block\Attribute\Block(
  id: "my_first_module_pronostic_block",
  admin_label: new \Drupal\Core\StringTranslation\TranslatableMarkup("Pronostic Foot Form"),
  category: new \Drupal\Core\StringTranslation\TranslatableMarkup("Custom")
)]
class PronosticBlock extends BlockBase implements ContainerFactoryPluginInterface {

  protected FormBuilderInterface $formBuilder;

  public function __construct(array $configuration, $plugin_id, $plugin_definition, FormBuilderInterface $form_builder) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->formBuilder = $form_builder;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): self {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('form_builder')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    return [
      '#markup' => '<h3>' . $this->t('Ajoutez votre pronostic de foot') . '</h3>',
      'form' => $this->formBuilder->getForm(PronosticForm::class),
    ];
  }

}
