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
 * Creates recipe ingredient nodes from structured ingredient values.
 *
 * @MigrateProcessPlugin(
 *   id = "meal_planner_ingredient_components",
 *   handle_multiples = TRUE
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
   * Normalizes a source unit using the configured aliases.
   */
  protected function normalizeUnit(string $unit): string {
    foreach (self::UNITS as $canonical => $aliases) {
      if (in_array(mb_strtolower(trim($unit)), $aliases, TRUE)) {
        return $canonical;
      }
    }

    return mb_strtolower(trim($unit));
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
    if (!is_array($value)) {
      throw new MigrateException('The ingredient source value must be an array.');
    }

    $source_ids = $row->getSourceIdValues();
    if (!$source_ids) {
      throw new MigrateException('The source row must have a stable ID to create recipe ingredient nodes.');
    }

    $references = [];
    $node_storage = $this->entityTypeManager->getStorage('node');
    foreach ($value as $delta => $ingredient) {
      if (!is_array($ingredient) || !isset($ingredient['name'])) {
        throw new MigrateException('Each ingredient source item must have a name.');
      }

      $name = trim((string) $ingredient['name']);
      if ($name === '') {
        continue;
      }
      $amount = trim((string) ($ingredient['amount'] ?? ''));
      $unit = trim((string) ($ingredient['unit'] ?? ''));
      $description = trim((string) ($ingredient['description'] ?? ''));
      $quantity = $this->parseQuantity($amount);
      $note = $description;
      if ($amount !== '' && $quantity === NULL) {
        $note = trim('Amount: ' . $amount . ($note === '' ? '' : '; ' . $note));
      }

      $ingredient_term = $this->findOrCreateTerm($name, 'meal_planner_ingredient');
      $title = trim(implode(' ', array_filter(
        [$amount, $unit, $name],
        static function ($part) {
          return $part !== '';
        }
      )));
      if ($description !== '') {
        $title .= ', ' . $description;
      }
      $fields = [
        'type' => 'recipe_ingredient',
        'uuid' => $this->componentUuid($source_ids, $delta),
        'title' => mb_substr($title, 0, 255),
        'status' => 1,
        'field_component_ingredient' => ['target_id' => $ingredient_term->id()],
        'field_component_quantity' => $quantity ?? [],
        'field_component_unit' => [],
        'field_component_note' => [],
      ];
      if ($unit !== '') {
        $unit_term = $this->findOrCreateTerm($this->normalizeUnit($unit), 'meal_planner_unit');
        $fields['field_component_unit'] = ['target_id' => $unit_term->id()];
      }
      if ($note !== '') {
        $fields['field_component_note'] = mb_substr($note, 0, 255);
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
