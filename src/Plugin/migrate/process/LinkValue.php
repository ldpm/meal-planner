<?php

namespace Drupal\meal_planner\Plugin\migrate\process;

use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Converts a source URL string to a Drupal link field item.
 *
 * @MigrateProcessPlugin(
 *   id = "meal_planner_link_value"
 * )
 */
class LinkValue extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    $value = trim((string) $value);
    return $value === '' ? NULL : ['uri' => $value];
  }

}
