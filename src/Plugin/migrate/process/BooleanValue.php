<?php

namespace Drupal\meal_planner\Plugin\migrate\process;

use Drupal\migrate\MigrateException;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Converts common source boolean values to Drupal boolean field values.
 *
 * @MigrateProcessPlugin(
 *   id = "meal_planner_boolean_value"
 * )
 */
class BooleanValue extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    $normalized = strtolower(trim((string) $value));
    if (in_array($normalized, ['1', 'true', 'yes', 'y'], TRUE)) {
      return 1;
    }
    if (in_array($normalized, ['', '0', 'false', 'no', 'n'], TRUE)) {
      return 0;
    }

    throw new MigrateException(sprintf('Unrecognized boolean value "%s".', $value));
  }

}
