<?php

namespace Drupal\my_first_module\Plugin\Block;

use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;

/**
 * Block d’exemple "Match info".
 */
#[Block(
  id: "matchinfo_block",
  admin_label: new \Drupal\Core\StringTranslation\TranslatableMarkup("Module Form example"),
  category: new \Drupal\Core\StringTranslation\TranslatableMarkup("Custom")
)]
class Matchinfo extends BlockBase {

  /**
   * {@inheritdoc}
   */
  public function build() {
    return [
      '#markup' => $this->t("This block's title is changed to uppercase. Any block title which contains 'uppercase' will also be changed to uppercase."),
    ];
  }

}
