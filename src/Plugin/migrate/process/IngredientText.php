<?php

namespace Drupal\meal_planner\Plugin\migrate\process;

use Drupal\migrate\MigrateException;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Converts structured recipe ingredients to readable source text.
 *
 * @MigrateProcessPlugin(
 *   id = "meal_planner_ingredient_text",
 *   handle_multiples = TRUE
 * )
 */
class IngredientText extends ProcessPluginBase {

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    if (!is_array($value)) {
      throw new MigrateException('The ingredient source value must be an array.');
    }

    $lines = [];
    foreach ($value as $ingredient) {
      if (!is_array($ingredient) || !isset($ingredient['name'])) {
        throw new MigrateException('Each ingredient source item must have a name.');
      }

      $parts = array_filter([
        trim((string) ($ingredient['amount'] ?? '')),
        trim((string) ($ingredient['unit'] ?? '')),
        trim((string) $ingredient['name']),
      ], static function ($part) {
        return $part !== '';
      });
      $line = implode(' ', $parts);
      $description = trim((string) ($ingredient['description'] ?? ''));
      if ($description !== '') {
        $line .= ', ' . $description;
      }
      $lines[] = $line;
    }

    return implode("\n", $lines);
  }

}
