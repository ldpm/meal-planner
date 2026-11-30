<?php

namespace Drupal\meal_planner\Plugin\migrate\process;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\migrate\MigrateException;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Creates recipe ingredient nodes from a multiline ingredients value.
 *
 * @MigrateProcessPlugin(
 *   id = "meal_planner_ingredient_components"
 * )
 */
class IngredientComponents extends ProcessPluginBase implements ContainerFactoryPluginInterface {

  /**
   * Known unit names and their aliases.
   *
   * @var string[][]
   */
  private const UNITS = [
    'teaspoon' => ['teaspoon', 'teaspoons', 'tsp', 'tsps', 'ts', 't'],
    'tablespoon' => ['tablespoon', 'tablespoons', 'tbsp', 'tbsps', 'tbs', 'tbl', 'tbls'],
    'cup' => ['cup', 'cups', 'c'],
    'fluid ounce' => ['fluid ounce', 'fluid ounces', 'fl oz'],
    'pint' => ['pint', 'pints', 'pt'],
    'quart' => ['quart', 'quarts', 'qt'],
    'gallon' => ['gallon', 'gallons', 'gal'],
    'ounce' => ['ounce', 'ounces', 'oz'],
    'pound' => ['pound', 'pounds', 'lb', 'lbs'],
    'milligram' => ['milligram', 'milligrams', 'mg'],
    'gram' => ['gram', 'grams', 'g'],
    'kilogram' => ['kilogram', 'kilograms', 'kg'],
    'milliliter' => ['milliliter', 'milliliters', 'ml'],
    'liter' => ['liter', 'liters', 'l'],
    'package' => ['package', 'packages', 'pkg'],
    'can' => ['can', 'cans'],
    'clove' => ['clove', 'cloves'],
    'slice' => ['slice', 'slices'],
    'piece' => ['piece', 'pieces'],
    'dash' => ['dash', 'dashes'],
    'pinch' => ['pinch', 'pinches'],
    'bunch' => ['bunch', 'bunches'],
    'leaf' => ['leaf', 'leaves'],
    'sprig' => ['sprig', 'sprigs'],
    'stalk' => ['stalk', 'stalks'],
    'head' => ['head', 'heads'],
    'jar' => ['jar', 'jars'],
    'bottle' => ['bottle', 'bottles'],
    'bag' => ['bag', 'bags'],
    'stick' => ['stick', 'sticks'],
    'rib' => ['rib', 'ribs'],
    'packet' => ['packet', 'packets'],
    'box' => ['box', 'boxes'],
    'sheet' => ['sheet', 'sheets'],
    'inch' => ['inch', 'inches'],
    'recipe' => ['recipe'],
  ];

  /**
   * Unicode fractions.
   *
   * @var float[]
   */
  private const FRACTIONS = [
    '¼' => 0.25,
    '½' => 0.5,
    '¾' => 0.75,
    '⅓' => 1 / 3,
    '⅔' => 2 / 3,
    '⅛' => 0.125,
    '⅜' => 0.375,
    '⅝' => 0.625,
    '⅞' => 0.875,
  ];

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * Constructs the plugin.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManagerInterface $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    if (!is_string($value)) {
      throw new MigrateException('The ingredient source value must be a string.');
    }

    $source_ids = $row->getSourceIdValues();
    if (!$source_ids) {
      throw new MigrateException('The source row must have a stable ID to create recipe ingredient nodes.');
    }

    $references = [];
    $node_storage = $this->entityTypeManager->getStorage('node');
    foreach (preg_split('/\R/u', $value) as $delta => $line) {
      $line = trim($line);
      if ($line === '' || preg_match('/^(?:ingredients(?:\s+for\b.*)?\s*:?|.+\bingredients\s*[-:]?)$/iu', $line)) {
        continue;
      }

      $ingredient = $this->parseLine($line);
      if ($ingredient['name'] === '') {
        $ingredient['name'] = $line;
      }
      $ingredient_term = $this->findOrCreateTerm($ingredient['name'], 'meal_planner_ingredient');
      $fields = [
        'type' => 'recipe_ingredient',
        'uuid' => $this->componentUuid($source_ids, $delta),
        'title' => mb_substr($line, 0, 255),
        'status' => 1,
        'field_component_ingredient' => ['target_id' => $ingredient_term->id()],
        'field_component_quantity' => $ingredient['quantity'] ?? [],
        'field_component_unit' => [],
        'field_component_note' => [],
      ];
      if ($ingredient['unit'] !== NULL) {
        $unit_term = $this->findOrCreateTerm($ingredient['unit'], 'meal_planner_unit');
        $fields['field_component_unit'] = ['target_id' => $unit_term->id()];
      }
      if ($ingredient['note'] !== '') {
        $fields['field_component_note'] = mb_substr($ingredient['note'], 0, 255);
      }

      $existing = $node_storage->loadByProperties(['uuid' => $fields['uuid']]);
      $component = $existing ? reset($existing) : $node_storage->create($fields);
      if ($existing) {
        foreach (array_diff_key($fields, ['type' => TRUE, 'uuid' => TRUE]) as $field => $field_value) {
          $component->set($field, $field_value);
        }
      }
      $component->save();
      $references[] = ['target_id' => $component->id()];
    }

    return $references;
  }

  /**
   * Parses a single source line without guessing unknown units or amounts.
   *
   * @return array
   *   Parsed ingredient name, quantity, unit, and note.
   */
  protected function parseLine(string $line): array {
    $quantity = NULL;
    $unit = NULL;
    $name = $line;
    $note = '';
    $has_quantity = FALSE;

    if (preg_match('/^((?:\d+\s+\d+\/\d+|\d+\/\d+|\d+(?:\.\d+)?[¼½¾⅓⅔⅛⅜⅝⅞]?|[¼½¾⅓⅔⅛⅜⅝⅞]))\s+(.+)$/u', $line, $matches)) {
      $parsed_quantity = $this->parseQuantity($matches[1]);
      if ($parsed_quantity !== NULL) {
        $quantity = $parsed_quantity;
        $name = $matches[2];
        $has_quantity = TRUE;
      }
    }

    if ($has_quantity && preg_match('/^(rounded|heaping|level|scant)\s+(.+)$/iu', $name, $matches)) {
      $note = strtolower($matches[1]);
      $name = $matches[2];
    }
    if ($has_quantity && preg_match('/^\(([^)]+)\)\s+(.+)$/u', $name, $matches)) {
      $note = trim($note . '; ' . $matches[1], '; ');
      $name = $matches[2];
    }

    $aliases = [];
    if ($has_quantity) {
      foreach (self::UNITS as $canonical => $unit_aliases) {
        foreach ($unit_aliases as $alias) {
          $aliases[$alias] = $canonical;
        }
      }
    }
    uksort($aliases, static function ($a, $b) {
      return strlen($b) <=> strlen($a);
    });
    foreach ($aliases as $alias => $canonical) {
      if (preg_match('/^' . preg_quote($alias, '/') . '\b\.?\s+(.+)$/iu', $name, $matches)) {
        $unit = $canonical;
        $name = $matches[1];
        break;
      }
    }

    if (preg_match('/^(.+?),\s*(.+)$/u', $name, $matches)) {
      $name = $matches[1];
      $note = trim($note . '; ' . $matches[2], '; ');
    }
    elseif (preg_match('/^(.+?)\s+(to taste|as needed|for garnish)$/iu', $name, $matches)) {
      $name = $matches[1];
      $note = trim($note . '; ' . $matches[2], '; ');
    }

    return [
      'name' => trim($name),
      'quantity' => $quantity,
      'unit' => $unit,
      'note' => trim($note),
    ];
  }

  /**
   * Converts supported quantity formats to a decimal.
   */
  protected function parseQuantity(string $value): ?float {
    $value = trim($value);
    foreach (self::FRACTIONS as $character => $fraction) {
      if (substr($value, -strlen($character)) === $character) {
        $whole = trim(substr($value, 0, -strlen($character)));
        return round(($whole === '' ? 0 : (float) $whole) + $fraction, 4);
      }
    }

    if (preg_match('/^(\d+)\s+(\d+)\/(\d+)$/', $value, $matches)) {
      return (int) $matches[3] === 0
        ? NULL
        : round((int) $matches[1] + (int) $matches[2] / (int) $matches[3], 4);
    }
    if (preg_match('/^(\d+)\/(\d+)$/', $value, $matches)) {
      return (int) $matches[2] === 0
        ? NULL
        : round((int) $matches[1] / (int) $matches[2], 4);
    }
    return is_numeric($value) ? round((float) $value, 4) : NULL;
  }

  /**
   * Finds or creates a term in the requested vocabulary.
   */
  protected function findOrCreateTerm(string $name, string $vocabulary) {
    $name = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $name)));
    $storage = $this->entityTypeManager->getStorage('taxonomy_term');
    $terms = $storage->loadByProperties([
      'vid' => $vocabulary,
      'name' => $name,
    ]);
    if ($terms) {
      return reset($terms);
    }

    $term = $storage->create([
      'vid' => $vocabulary,
      'name' => $name,
    ]);
    $term->save();
    return $term;
  }

  /**
   * Builds a stable UUID for one ingredient line in a source row.
   */
  protected function componentUuid(array $source_ids, int $delta): string {
    $hash = sha1('meal-planner-ingredient:' . serialize($source_ids) . ':' . $delta);
    $variant = dechex((hexdec($hash[16]) & 0x3) | 0x8);
    return substr($hash, 0, 8) . '-' .
      substr($hash, 8, 4) . '-5' .
      substr($hash, 13, 3) . '-' . $variant .
      substr($hash, 17, 3) . '-' . substr($hash, 20, 12);
  }

}
