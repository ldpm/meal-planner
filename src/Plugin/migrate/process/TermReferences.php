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
 * Finds or creates taxonomy terms and returns their entity reference values.
 *
 * @MigrateProcessPlugin(
 *   id = "meal_planner_term_references"
 * )
 */
class TermReferences extends ProcessPluginBase implements ContainerFactoryPluginInterface {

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
    if (!isset($this->configuration['vocabulary'])) {
      throw new MigrateException('The vocabulary configuration is required.');
    }
    if (!is_scalar($value)) {
      throw new MigrateException('A taxonomy term source value must be scalar.');
    }

    $names = !empty($this->configuration['multiple'])
      ? explode(',', (string) $value)
      : [(string) $value];
    $references = [];
    foreach ($names as $name) {
      $name = trim($name);
      if ($name === '') {
        continue;
      }

      $name = preg_replace('/\s+/u', ' ', $name);
      $storage = $this->entityTypeManager->getStorage('taxonomy_term');
      $terms = $storage->loadByProperties([
        'vid' => $this->configuration['vocabulary'],
        'name' => $name,
      ]);
      $term = $terms ? reset($terms) : $storage->create([
        'vid' => $this->configuration['vocabulary'],
        'name' => $name,
      ]);
      if (!$terms) {
        $term->save();
      }
      $references[] = ['target_id' => $term->id()];
    }

    return $references;
  }

}
