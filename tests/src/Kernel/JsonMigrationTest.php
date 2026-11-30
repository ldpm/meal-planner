<?php

namespace Drupal\Tests\meal_planner\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\migrate\MigrateException;
use Drupal\migrate\MigrateExecutable;
use Drupal\migrate\MigrateMessage;
use Drupal\migrate\Plugin\MigrationInterface;
use Drupal\migrate\Row;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Exercises the JSON source and its recipe and ingredient destinations.
 */
#[Group('meal_planner')]
#[RunTestsInSeparateProcesses]
class JsonMigrationTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system', 'user', 'field', 'text', 'filter', 'node', 'taxonomy',
    'datetime', 'link', 'migrate', 'migrate_plus', 'meal_planner',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('taxonomy_term');
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['system', 'node', 'taxonomy', 'meal_planner']);
  }

  /**
   * Imports every JSON recipe, including ordered ingredient references.
   */
  public function testFullImport(): void {
    $migration = $this->container->get('plugin.manager.migration')->createInstance('meal_planner_recipes');
    $this->assertSame(438, $migration->getSourcePlugin()->count());
    $executable = new MigrateExecutable($migration, new MigrateMessage());
    $this->assertSame(MigrationInterface::RESULT_COMPLETED, $executable->import());
    $this->assertSame(438, $migration->getIdMap()->importedCount());
    $this->assertSame(0, $migration->getIdMap()->errorCount());

    $storage = $this->container->get('entity_type.manager')->getStorage('node');
    $recipes = $storage->loadByProperties(['type' => 'recipe']);
    $this->assertCount(438, $recipes);
    $this->assertCount(4257, $storage->getQuery()->accessCheck(FALSE)->condition('type', 'recipe_ingredient')->execute());
    $data = json_decode(file_get_contents('modules/meal-planner/recipes.json'), TRUE, 512, JSON_THROW_ON_ERROR);
    $recipe = reset($recipes);
    $this->assertSame($data[0]['Title'], $recipe->label());
    $this->assertSame($data[0]['Directions'], $recipe->field_recipe_directions->value);
    $this->assertSame($data[0]['Description'], $recipe->field_recipe_description->value);
    $this->assertSame($data[0]['Url'], $recipe->field_recipe_url->uri);
    $this->assertSame('2020-10-04T23:28:56', $recipe->field_recipe_created_at->value);
    $this->assertStringContainsString('1/2 pound hard pretzels, coarsely crushed (4 cups)', $recipe->field_recipe_ingredients->value);
    $this->assertCount(count($data[0]['Ingredients']), explode("\n", $recipe->field_recipe_ingredients->value));
    $this->assertSame('Main Course', $recipe->field_recipe_course->entity->label());
    $this->assertFalse($recipe->hasField('field_recipe_cost'));
    $components = $recipe->field_recipe_components->referencedEntities();
    $this->assertCount(count($data[0]['Ingredients']), $components);
    $this->assertSame('hard pretzels', $components[0]->field_component_ingredient->entity->label());
    $this->assertEquals(0.5, $components[0]->field_component_quantity->value);
    $this->assertSame('pound', $components[0]->field_component_unit->entity->label());
    $this->assertSame('coarsely crushed (4 cups)', $components[0]->field_component_note->value);

    $this->assertSame(MigrationInterface::RESULT_COMPLETED, $executable->import());
    $this->assertSame(438, $migration->getIdMap()->importedCount());
    $this->assertCount(4257, $storage->getQuery()->accessCheck(FALSE)->condition('type', 'recipe_ingredient')->execute());
  }

  /**
   * Preserves explicit JSON values and updates components without duplication.
   */
  public function testIngredientValuesAndUpdates(): void {
    $plugin = $this->container->get('plugin.manager.migrate.process')->createInstance('meal_planner_ingredient_components');
    $migration = $this->container->get('plugin.manager.migration')->createInstance('meal_planner_recipes');
    $executable = new MigrateExecutable($migration, new MigrateMessage());
    $row = new Row(['Title' => 'Test', 'Created At' => '2026-01-01 12:00:00'], $migration->getSourcePlugin()->getIds());
    $items = [
      ['amount' => '1 1/2', 'unit' => 'Tbsp', 'name' => 'Flour, sifted', 'description' => 'divided'],
      ['amount' => '1-2', 'unit' => 'scoops', 'name' => 'salt', 'description' => 'to taste'],
      ['amount' => '', 'unit' => '', 'name' => 'water', 'description' => 'as needed'],
    ];
    $references = $plugin->transform($items, $executable, $row, 'field_recipe_components');
    $storage = $this->container->get('entity_type.manager')->getStorage('node');
    $first = $storage->load($references[0]['target_id']);
    $this->assertSame('flour, sifted', $first->field_component_ingredient->entity->label());
    $this->assertSame('tablespoon', $first->field_component_unit->entity->label());
    $this->assertEquals(1.5, $first->field_component_quantity->value);
    $second = $storage->load($references[1]['target_id']);
    $this->assertSame('Amount: 1-2; to taste', $second->field_component_note->value);
    $this->assertTrue($second->field_component_quantity->isEmpty());
    $this->assertSame('scoops', $second->field_component_unit->entity->label());
    $third = $storage->load($references[2]['target_id']);
    $this->assertTrue($third->field_component_unit->isEmpty());
    $this->assertTrue($third->field_component_quantity->isEmpty());

    $items[0]['amount'] = '2';
    $this->assertSame($references, $plugin->transform($items, $executable, $row, 'field_recipe_components'));
    $storage->resetCache();
    $this->assertEquals(2, $storage->load($references[0]['target_id'])->field_component_quantity->value);
    $this->assertSame([], $plugin->transform([], $executable, $row, 'field_recipe_components'));
  }

  /**
   * Rejects malformed ingredient objects.
   */
  public function testMalformedIngredients(): void {
    $plugin = $this->container->get('plugin.manager.migrate.process')->createInstance('meal_planner_ingredient_components');
    $migration = $this->container->get('plugin.manager.migration')->createInstance('meal_planner_recipes');
    $executable = new MigrateExecutable($migration, new MigrateMessage());
    $row = new Row(['Title' => 'Test', 'Created At' => '2026-01-01 12:00:00'], $migration->getSourcePlugin()->getIds());
    $this->expectException(MigrateException::class);
    $this->expectExceptionMessage('Each ingredient source item must have a name.');
    $plugin->transform([['amount' => '1', 'unit' => 'cup', 'description' => '']], $executable, $row, 'field_recipe_components');
  }

}
